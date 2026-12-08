<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalKegiatan;
use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\RiwayatPenugasanKegiatan;
use App\Models\User;
use App\Services\PenugasanKegiatanService;
use Carbon\CarbonImmutable;
use App\Exports\LaporanExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class PenugasanKegiatanController extends Controller
{
    public function __construct(private PenugasanKegiatanService $penugasanService) {}

    public function index(Request $request): View
    {
        $request->validate([
            'ustadz_id' => ['nullable', 'integer'],
            'riwayat_id' => ['nullable', 'integer', 'exists:riwayat_penugasan_kegiatan,id'],
        ]);

        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $editHistory = $request->filled('riwayat_id')
            ? RiwayatPenugasanKegiatan::with('kegiatanPondok')->findOrFail($request->integer('riwayat_id'))
            : null;
        if ($editHistory && $editHistory->status !== RiwayatPenugasanKegiatan::STATUS_ACTIVE) {
            abort(404, 'Jadwal yang sudah ditarik tidak dapat diedit.');
        }

        $updatedUstadzId = $request->input(
            'ustadz_id',
            $editHistory?->ustadz_id ?? $request->session()->get('updated_ustadz_id')
        );
        if ($editHistory && (int) $updatedUstadzId !== $editHistory->ustadz_id) {
            abort(404);
        }
        $ustadzList = User::role('ustadz')
            ->with([
                'kegiatanPondok',
                'riwayatPenugasanKegiatan' => fn ($query) => $query
                    ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                    ->with('kegiatanPondok')
                    ->orderBy('waktu_mulai')
                    ->orderBy('id'),
            ])
            ->when($updatedUstadzId, fn ($query) => $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$updatedUstadzId]))
            ->orderBy('name')
            ->get();
        $kegiatanList = KegiatanPondok::orderBy('nama_kegiatan')->get();

        return view('admin.penugasan.kegiatan', compact('ustadzList', 'kegiatanList', 'updatedUstadzId', 'editHistory'));
    }

    public function historyIndex(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,ditarik'],
            'pelaksanaan' => ['nullable', 'in:terlaksana,terjadwal,menunggu,tidak_terlaksana'],
            'dari_tanggal' => ['nullable', 'date'],
            'sampai_tanggal' => ['nullable', 'date', 'after_or_equal:dari_tanggal'],
        ]);

        $this->penugasanService->backfillMissingHistoryFromPivot();

        $historyQuery = $this->historyQuery($request);
        if ($request->filled('pelaksanaan')) {
            $records = $historyQuery->get();
            $this->attachExecutionStatus($records);
            $records = $records
                ->where('execution_status', $request->input('pelaksanaan'))
                ->values();
            $perPage = 15;
            $page = LengthAwarePaginator::resolveCurrentPage();
            $riwayatPenugasan = new LengthAwarePaginator(
                $records->forPage($page, $perPage)->values(),
                $records->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $riwayatPenugasan = $historyQuery->paginate(15)->withQueryString();
            $this->attachExecutionStatus($riwayatPenugasan->getCollection());
        }

        return view('admin.log-penugasan.index', compact('riwayatPenugasan'));
    }

    public function exportHistory(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,ditarik'],
            'pelaksanaan' => ['nullable', 'in:terlaksana,terjadwal,menunggu,tidak_terlaksana'],
            'dari_tanggal' => ['nullable', 'date'],
            'sampai_tanggal' => ['nullable', 'date', 'after_or_equal:dari_tanggal'],
            'format' => ['required', 'in:pdf,excel,print'],
        ]);

        $records = $this->historyQuery($request)->get();
        $this->attachExecutionStatus($records);
        if ($request->filled('pelaksanaan')) {
            $records = $records
                ->where('execution_status', $request->input('pelaksanaan'))
                ->values();
        }

        if ($request->input('format') === 'excel') {
            $content = Excel::raw(new LaporanExport($records, 'log-penugasan'), \Maatwebsite\Excel\Excel::XLSX);

            return response($content, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="log-penugasan.xlsx"',
            ]);
        }

        $pdf = Pdf::loadView('admin.log-penugasan.pdf', [
            'records' => $records,
        ])->setPaper('a4', 'landscape');

        return $request->input('format') === 'print'
            ? $pdf->stream('log-penugasan.pdf')
            : $pdf->download('log-penugasan.pdf');
    }

    private function historyQuery(Request $request): Builder
    {
        $query = RiwayatPenugasanKegiatan::with(['ustadz', 'kegiatanPondok', 'admin'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->input('search');
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('ustadz', function ($ustadzQuery) use ($search): void {
                        $ustadzQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('kegiatanPondok', function ($kegiatanQuery) use ($search): void {
                        $kegiatanQuery->where('nama_kegiatan', 'like', "%{$search}%")
                            ->orWhere('tingkatan', 'like', "%{$search}%")
                            ->orWhere('kelas', 'like', "%{$search}%");
                    });
                });
            });

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('waktu_mulai', '>=', $request->input('dari_tanggal'));
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('waktu_mulai', '<=', $request->input('sampai_tanggal'));
        }

        return $query->orderByDesc('waktu_mulai')->orderByDesc('id');
    }

    private function attachExecutionStatus(EloquentCollection $records): void
    {
        if ($records->isEmpty()) {
            return;
        }

        $rows = $records->map(function (RiwayatPenugasanKegiatan $record): array {
            [, $start, $end] = $this->penugasanService->assignmentWindow(
                $record->waktu_mulai,
                $record->waktu_selesai,
                $record->updated_at ?? $record->created_at
            );

            return [
                'record' => $record,
                'start' => $start,
                'end' => $end,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ];
        });
        $ustadzIds = $rows->pluck('record.ustadz_id')->unique()->values();
        $activityIds = $rows->pluck('record.kegiatan_pondok_id')->unique()->values();
        $firstDate = $rows->min('start_date');
        $lastDate = $rows->max('end_date');
        $sessions = PresensiKegiatan::query()
            ->withCount('presensiSantri')
            ->where('slot_presensi', 0)
            ->whereIn('ustadz_id', $ustadzIds)
            ->whereIn('kegiatan_pondok_id', $activityIds)
            ->whereBetween('tanggal', [$firstDate, $lastDate])
            ->get();

        foreach ($rows as $row) {
            /** @var RiwayatPenugasanKegiatan $record */
            $record = $row['record'];
            $matchingSessions = $sessions->filter(function (PresensiKegiatan $session) use ($record, $row): bool {
                $sessionStart = CarbonImmutable::parse(
                    $session->tanggal->toDateString().' '.$session->jam_mulai,
                    config('app.timezone')
                );

                return $session->ustadz_id === $record->ustadz_id
                    && $session->kegiatan_pondok_id === $record->kegiatan_pondok_id
                    && $sessionStart->betweenIncluded($row['start'], $row['end']);
            });
            $hasUstadzAttendance = $matchingSessions->isNotEmpty();
            $hasSantriAttendance = $matchingSessions->contains(
                fn (PresensiKegiatan $session): bool => $session->presensi_santri_count > 0
            );
            $isComplete = $this->penugasanService->isExecutionComplete(
                $hasUstadzAttendance,
                $hasSantriAttendance
            );
            $executionStatus = $this->penugasanService->executionStatus(
                $row['start'],
                $row['end'],
                $hasUstadzAttendance,
                $hasSantriAttendance
            );

            $record->setAttribute('execution_date', $row['start_date']);
            $record->setAttribute('execution_start', $row['start']);
            $record->setAttribute('execution_end', $row['end']);
            $record->setAttribute('execution_completed', $isComplete);
            $record->setAttribute('execution_status', $executionStatus);
            $record->setAttribute('execution_reason', match ($executionStatus) {
                'terlaksana' => 'Absen Ustadz & Santri Lengkap',
                'terjadwal' => 'Waktu penugasan belum dimulai',
                'menunggu' => 'Menunggu kelengkapan absen',
                default => 'Waktu penugasan telah berakhir',
            });
        }
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'kegiatan_ids' => ['nullable', 'array'],
            'kegiatan_ids.*' => ['required', 'integer', 'distinct', 'exists:kegiatan_pondok,id'],
            'waktu_mulai' => ['nullable', 'date'],
            'waktu_selesai' => ['nullable', 'date'],
            'riwayat_id' => ['nullable', 'integer', 'exists:riwayat_penugasan_kegiatan,id'],
        ]);

        $waktuMulai = CarbonImmutable::parse($validated['waktu_mulai'] ?? now(), config('app.timezone'));
        $waktuSelesai = CarbonImmutable::parse(
            $validated['waktu_selesai'] ?? $waktuMulai->endOfDay(),
            config('app.timezone')
        );
        if ($waktuSelesai->lte($waktuMulai)) {
            throw ValidationException::withMessages([
                'waktu_selesai' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            ]);
        }
        $riwayatId = isset($validated['riwayat_id']) ? (int) $validated['riwayat_id'] : null;
        $kegiatanIds = array_map('intval', $validated['kegiatan_ids'] ?? []);

        if ($riwayatId) {
            $editingHistory = RiwayatPenugasanKegiatan::query()
                ->where('ustadz_id', $id)
                ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                ->find($riwayatId);
            if (! $editingHistory) {
                throw ValidationException::withMessages([
                    'riwayat_id' => 'Penugasan aktif yang akan diedit tidak ditemukan.',
                ]);
            }
            if ($kegiatanIds !== [] && $kegiatanIds !== [(int) $editingHistory->kegiatan_pondok_id]) {
                throw ValidationException::withMessages([
                    'kegiatan_ids' => 'Saat mengedit, hanya kegiatan pada log penugasan yang dipilih yang dapat diperbarui.',
                ]);
            }
            $kegiatanIds = [(int) $editingHistory->kegiatan_pondok_id];
        }

        $ustadz = User::role('ustadz')->findOrFail($id);
        $schedule = [
            'waktu_mulai' => $waktuMulai->toDateTimeString(),
            'waktu_selesai' => $waktuSelesai->toDateTimeString(),
        ];

        DB::transaction(function () use ($ustadz, $kegiatanIds, $schedule, $waktuMulai, $waktuSelesai, $riwayatId): void {
            User::query()->lockForUpdate()->findOrFail($ustadz->id);
            $editingHistory = $riwayatId
                ? RiwayatPenugasanKegiatan::query()->lockForUpdate()->findOrFail($riwayatId)
                : null;
            if ($editingHistory && (
                $editingHistory->ustadz_id !== $ustadz->id
                || $editingHistory->status !== RiwayatPenugasanKegiatan::STATUS_ACTIVE
            )) {
                throw ValidationException::withMessages([
                    'riwayat_id' => 'Penugasan aktif yang akan diedit tidak ditemukan.',
                ]);
            }

            if ($kegiatanIds !== []) {
                $jadwalList = JadwalKegiatan::with('kegiatanPondok')
                    ->where('ustadz_id', $ustadz->id)
                    ->where('tanggal_mulai', '<=', $waktuSelesai->toDateString())
                    ->where('tanggal_selesai', '>=', $waktuMulai->toDateString())
                    ->get();
                foreach ($jadwalList as $jadwal) {
                    if ($this->penugasanService->overlapsWindow($jadwal, $waktuMulai, $waktuSelesai)) {
                        throw ValidationException::withMessages(['waktu_mulai' => 'Penugasan bertabrakan dengan jadwal '.$jadwal->kegiatanPondok->nama_kegiatan.'.']);
                    }
                }
            }

            foreach ($kegiatanIds as $kegiatanId) {
                $this->penugasanService->assertNoDoubleJob(
                    $ustadz->id,
                    $waktuMulai,
                    $waktuSelesai,
                    $riwayatId
                );

                if ($riwayatId && $editingHistory) {
                    $editingHistory->update([
                        'admin_id' => Auth::id(),
                        'aksi' => RiwayatPenugasanKegiatan::ACTION_UPDATED,
                        ...$schedule,
                    ]);
                } else {
                    RiwayatPenugasanKegiatan::create([
                        'ustadz_id' => $ustadz->id,
                        'kegiatan_pondok_id' => $kegiatanId,
                        'admin_id' => Auth::id(),
                        'aksi' => RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
                        'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
                        ...$schedule,
                    ]);
                }

                $this->penugasanService->syncPivotToLatestActiveAssignment($ustadz, $kegiatanId);
            }
        }, 3);

        $kegiatanNames = KegiatanPondok::whereIn('id', $kegiatanIds)->orderBy('nama_kegiatan')->pluck('nama_kegiatan');
        $activitySummary = $kegiatanNames->isEmpty()
            ? 'tidak ada penugasan baru yang ditambahkan'
            : 'kegiatan yang ditugaskan: '. $kegiatanNames->implode(', ');

        $redirect = $riwayatId
            ? redirect()->route('admin.log-penugasan.index')
            : redirect()->route('admin.penugasan-kegiatan.index')->with('updated_ustadz_id', $ustadz->id);

        return $redirect
            ->with('success', "Penugasan untuk {$ustadz->name} berhasil ".($riwayatId ? 'diperbarui' : 'ditambahkan')."; {$activitySummary}.")
            ->with('assignment_ustadz_name', $ustadz->name)
            ->with('assignment_kegiatan_names', $kegiatanNames->all());
    }

    public function revokeHistory(RiwayatPenugasanKegiatan $riwayat): RedirectResponse
    {
        DB::transaction(function () use ($riwayat): void {
            $history = RiwayatPenugasanKegiatan::query()->findOrFail($riwayat->id);
            $ustadz = User::query()->lockForUpdate()->findOrFail($history->ustadz_id);
            $history = RiwayatPenugasanKegiatan::query()
                ->lockForUpdate()
                ->findOrFail($riwayat->id);

            abort_unless(
                $history->status === RiwayatPenugasanKegiatan::STATUS_ACTIVE,
                409,
                'Penugasan ini sudah ditarik.'
            );

            $history->update([
                'admin_id' => Auth::id(),
                'aksi' => RiwayatPenugasanKegiatan::ACTION_REVOKED,
                'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
            ]);

            $this->penugasanService->syncPivotToLatestActiveAssignment(
                $ustadz,
                (int) $history->kegiatan_pondok_id
            );
        });

        return redirect()->route('admin.log-penugasan.index')
            ->with('success', 'Penugasan kegiatan berhasil ditarik dan riwayatnya tetap tersimpan.');
    }

    public function deleteHistory(RiwayatPenugasanKegiatan $riwayat): RedirectResponse
    {
        DB::transaction(function () use ($riwayat): void {
            $history = RiwayatPenugasanKegiatan::query()->findOrFail($riwayat->id);
            $ustadz = User::query()->lockForUpdate()->findOrFail($history->ustadz_id);
            $history = RiwayatPenugasanKegiatan::query()
                ->lockForUpdate()
                ->findOrFail($riwayat->id);
            $kegiatanId = (int) $history->kegiatan_pondok_id;
            $history->delete();
            $this->penugasanService->syncPivotToLatestActiveAssignment($ustadz, $kegiatanId);
        });

        return redirect()->route('admin.log-penugasan.index')
            ->with('success', 'Log penugasan berhasil dihapus.');
    }
}
