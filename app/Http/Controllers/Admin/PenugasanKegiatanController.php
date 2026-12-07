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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class PenugasanKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['ustadz_id' => ['nullable', 'integer']]);

        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $updatedUstadzId = $request->input('ustadz_id', $request->session()->get('updated_ustadz_id'));
        $ustadzList = User::role('ustadz')
            ->with('kegiatanPondok')
            ->when($updatedUstadzId, fn ($query) => $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$updatedUstadzId]))
            ->orderBy('name')
            ->get();
        $kegiatanList = KegiatanPondok::orderBy('nama_kegiatan')->get();

        return view('admin.penugasan.kegiatan', compact('ustadzList', 'kegiatanList', 'updatedUstadzId'));
    }

    public function historyIndex(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,ditarik'],
            'pelaksanaan' => ['nullable', 'in:terlaksana,menunggu,tidak_terlaksana'],
        ]);

        $historyQuery = RiwayatPenugasanKegiatan::with(['ustadz', 'kegiatanPondok', 'admin'])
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
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
        if ($request->filled('pelaksanaan')) {
            $this->applyExecutionFilter($historyQuery, $request->input('pelaksanaan'));
        }

        $riwayatPenugasan = $historyQuery->paginate(15)->withQueryString();
        $this->attachExecutionStatus($riwayatPenugasan);

        return view('admin.log-penugasan.index', compact('riwayatPenugasan'));
    }

    private function applyExecutionFilter($query, string $execution): void
    {
        $hasUstadzAttendance = static function ($attendanceQuery): void {
            $attendanceQuery->selectRaw('1')
                ->from('presensi_kegiatan')
                ->where('presensi_kegiatan.slot_presensi', 0)
                ->whereColumn('presensi_kegiatan.ustadz_id', 'riwayat_penugasan_kegiatan.ustadz_id')
                ->whereColumn('presensi_kegiatan.kegiatan_pondok_id', 'riwayat_penugasan_kegiatan.kegiatan_pondok_id')
                ->whereRaw(
                    'DATE(presensi_kegiatan.tanggal) = DATE(COALESCE(riwayat_penugasan_kegiatan.updated_at, riwayat_penugasan_kegiatan.created_at))'
                );
        };
        $hasSantriAttendance = static function ($attendanceQuery): void {
            $attendanceQuery->selectRaw('1')
                ->from('presensi_santri')
                ->join('presensi_kegiatan', 'presensi_kegiatan.id', '=', 'presensi_santri.presensi_kegiatan_id')
                ->where('presensi_kegiatan.slot_presensi', 0)
                ->whereColumn('presensi_kegiatan.kegiatan_pondok_id', 'riwayat_penugasan_kegiatan.kegiatan_pondok_id')
                ->whereRaw(
                    'DATE(presensi_kegiatan.tanggal) = DATE(COALESCE(riwayat_penugasan_kegiatan.updated_at, riwayat_penugasan_kegiatan.created_at))'
                );
        };
        $incompleteAttendance = static function ($incompleteQuery) use ($hasUstadzAttendance, $hasSantriAttendance): void {
            $incompleteQuery->whereNotExists($hasUstadzAttendance)
                ->orWhereNotExists($hasSantriAttendance);
        };

        if ($execution === 'terlaksana') {
            $query->whereExists($hasUstadzAttendance)
                ->whereExists($hasSantriAttendance);

            return;
        }

        if ($execution === 'menunggu') {
            $query->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                ->whereRaw(
                    'DATE(COALESCE(riwayat_penugasan_kegiatan.updated_at, riwayat_penugasan_kegiatan.created_at)) >= ?',
                    [now()->toDateString()]
                )
                ->where($incompleteAttendance);

            return;
        }

        $query->where($incompleteAttendance)
            ->where(function ($expiredQuery): void {
                $expiredQuery->where('status', RiwayatPenugasanKegiatan::STATUS_REVOKED)
                    ->orWhereRaw(
                        'DATE(COALESCE(riwayat_penugasan_kegiatan.updated_at, riwayat_penugasan_kegiatan.created_at)) < ?',
                        [now()->toDateString()]
                    );
            });
    }

    private function attachExecutionStatus(LengthAwarePaginator $riwayatPenugasan): void
    {
        $records = $riwayatPenugasan->getCollection();
        if ($records->isEmpty()) {
            return;
        }

        $rows = $records->map(function (RiwayatPenugasanKegiatan $record): array {
            return [
                'record' => $record,
                'date' => ($record->updated_at ?? $record->created_at)->toDateString(),
            ];
        });
        $ustadzIds = $rows->pluck('record.ustadz_id')->unique()->values();
        $activityIds = $rows->pluck('record.kegiatan_pondok_id')->unique()->values();
        $dates = $rows->pluck('date')->unique()->values();

        $checkInKeys = PresensiKegiatan::query()
            ->where('slot_presensi', 0)
            ->whereIn('ustadz_id', $ustadzIds)
            ->whereIn('kegiatan_pondok_id', $activityIds)
            ->whereIn('tanggal', $dates)
            ->get(['ustadz_id', 'kegiatan_pondok_id', 'tanggal'])
            ->mapWithKeys(fn (PresensiKegiatan $session): array => [
                $this->checkInKey(
                    $session->ustadz_id,
                    $session->kegiatan_pondok_id,
                    $session->tanggal->toDateString()
                ) => true,
            ]);

        $santriAttendanceKeys = DB::table('presensi_santri')
            ->join('presensi_kegiatan', 'presensi_kegiatan.id', '=', 'presensi_santri.presensi_kegiatan_id')
            ->where('presensi_kegiatan.slot_presensi', 0)
            ->whereIn('presensi_kegiatan.kegiatan_pondok_id', $activityIds)
            ->whereIn('presensi_kegiatan.tanggal', $dates)
            ->distinct()
            ->get(['presensi_kegiatan.kegiatan_pondok_id', 'presensi_kegiatan.tanggal'])
            ->mapWithKeys(fn (object $attendance): array => [
                $this->santriAttendanceKey(
                    $attendance->kegiatan_pondok_id,
                    $attendance->tanggal
                ) => true,
            ]);

        foreach ($rows as $row) {
            /** @var RiwayatPenugasanKegiatan $record */
            $record = $row['record'];
            $hasUstadzAttendance = $checkInKeys->has($this->checkInKey(
                $record->ustadz_id,
                $record->kegiatan_pondok_id,
                $row['date']
            ));
            $hasSantriAttendance = $santriAttendanceKeys->has($this->santriAttendanceKey(
                $record->kegiatan_pondok_id,
                $row['date']
            ));
            $isComplete = $hasUstadzAttendance && $hasSantriAttendance;
            $isWithinActiveWindow = $record->status === RiwayatPenugasanKegiatan::STATUS_ACTIVE
                && $row['date'] >= now()->toDateString();

            $record->setAttribute('execution_date', $row['date']);
            $record->setAttribute('execution_completed', $isComplete);
            $record->setAttribute(
                'execution_status',
                $isComplete ? 'terlaksana' : ($isWithinActiveWindow ? 'menunggu' : 'tidak_terlaksana')
            );
            $record->setAttribute('execution_reason', match (true) {
                $isComplete => 'Absen Ustadz & Santri Lengkap',
                $isWithinActiveWindow && $row['date'] === now()->toDateString() => 'Berlaku hari ini',
                $isWithinActiveWindow => 'Tanggal penugasan belum tiba',
                ! $hasUstadzAttendance && ! $hasSantriAttendance => 'Belum ada absen ustadz & santri',
                ! $hasUstadzAttendance => 'Belum ada absen ustadz',
                default => 'Absen santri belum diisi',
            });
        }
    }

    private function checkInKey(int|string $ustadzId, int|string $activityId, string $date): string
    {
        return $ustadzId.'|'.$activityId.'|'.$date;
    }

    private function santriAttendanceKey(int|string $activityId, string $date): string
    {
        return $activityId.'|'.$date;
    }

    public function update(Request $request, int $id, PenugasanKegiatanService $penugasan): RedirectResponse
    {
        $validated = $request->validate([
            'kegiatan_ids' => ['nullable', 'array'],
            'kegiatan_ids.*' => ['required', 'integer', 'distinct', 'exists:kegiatan_pondok,id'],
            'waktu_mulai' => ['nullable', 'date'],
            'waktu_selesai' => ['nullable', 'date'],
        ]);

        $waktuMulai = CarbonImmutable::parse($validated['waktu_mulai'] ?? now());
        $waktuSelesai = CarbonImmutable::parse($validated['waktu_selesai'] ?? $waktuMulai->endOfDay());
        if ($waktuSelesai->lt($waktuMulai)) {
            return back()
                ->withErrors(['waktu_selesai' => 'Batas akhir aktif harus sama dengan atau setelah waktu mulai.'])
                ->withInput();
        }

        $ustadz = User::role('ustadz')->findOrFail($id);
        $kegiatanIds = $validated['kegiatan_ids'] ?? [];
        $kegiatanIds = array_map('intval', $kegiatanIds);
        $schedule = [
            'waktu_mulai' => $waktuMulai->toDateTimeString(),
            'waktu_selesai' => $waktuSelesai->toDateTimeString(),
        ];

        DB::transaction(function () use ($ustadz, $kegiatanIds, $schedule, $penugasan, $waktuMulai, $waktuSelesai): void {
            User::query()->lockForUpdate()->findOrFail($ustadz->id);
            if ($kegiatanIds !== []) {
                $jadwalList = JadwalKegiatan::with('kegiatanPondok')
                    ->where('ustadz_id', $ustadz->id)
                    ->where('tanggal_mulai', '<=', $waktuSelesai->toDateString())
                    ->where('tanggal_selesai', '>=', $waktuMulai->toDateString())
                    ->get();
                foreach ($jadwalList as $jadwal) {
                    if ($penugasan->overlapsWindow($jadwal, $waktuMulai, $waktuSelesai)) {
                        throw ValidationException::withMessages(['waktu_mulai' => 'Penugasan bertabrakan dengan jadwal '.$jadwal->kegiatanPondok->nama_kegiatan.'.']);
                    }
                }
            }

            $currentIds = $ustadz->kegiatanPondok()
                ->pluck('kegiatan_pondok.id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $removedIds = array_diff($currentIds, $kegiatanIds);

            $syncData = [];
            foreach ($kegiatanIds as $kegiatanId) {
                $syncData[$kegiatanId] = $schedule;
            }
            $ustadz->kegiatanPondok()->sync($syncData);

            foreach ($kegiatanIds as $kegiatanId) {
                $history = RiwayatPenugasanKegiatan::query()
                    ->where('ustadz_id', $ustadz->id)
                    ->where('kegiatan_pondok_id', $kegiatanId)
                    ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                    ->latest('id')
                    ->first();

                if ($history) {
                    $history->update([
                        'admin_id' => Auth::id(),
                        'aksi' => RiwayatPenugasanKegiatan::ACTION_UPDATED,
                        ...$schedule,
                    ]);

                    continue;
                }

                RiwayatPenugasanKegiatan::create([
                    'ustadz_id' => $ustadz->id,
                    'kegiatan_pondok_id' => $kegiatanId,
                    'admin_id' => Auth::id(),
                    'aksi' => in_array($kegiatanId, $currentIds, true)
                        ? RiwayatPenugasanKegiatan::ACTION_UPDATED
                        : RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
                    'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
                    ...$schedule,
                ]);
            }

            foreach ($removedIds as $kegiatanId) {
                $history = RiwayatPenugasanKegiatan::query()
                    ->where('ustadz_id', $ustadz->id)
                    ->where('kegiatan_pondok_id', $kegiatanId)
                    ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                    ->latest('id')
                    ->first();

                if ($history) {
                    $history->update([
                        'admin_id' => Auth::id(),
                        'aksi' => RiwayatPenugasanKegiatan::ACTION_REVOKED,
                        'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
                    ]);

                    continue;
                }

                RiwayatPenugasanKegiatan::create([
                    'ustadz_id' => $ustadz->id,
                    'kegiatan_pondok_id' => $kegiatanId,
                    'admin_id' => Auth::id(),
                    'aksi' => RiwayatPenugasanKegiatan::ACTION_REVOKED,
                    'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
                ]);
            }
        }, 3);

        $kegiatanNames = KegiatanPondok::whereIn('id', $kegiatanIds)->orderBy('nama_kegiatan')->pluck('nama_kegiatan');
        $activitySummary = $kegiatanNames->isEmpty()
            ? 'tidak ada kegiatan yang ditugaskan'
            : 'kegiatan yang ditugaskan: '. $kegiatanNames->implode(', ');

        return redirect()->route('admin.penugasan-kegiatan.index')
            ->with('updated_ustadz_id', $ustadz->id)
            ->with('success', "Penugasan untuk {$ustadz->name} berhasil diperbarui; {$activitySummary}.")
            ->with('assignment_ustadz_name', $ustadz->name)
            ->with('assignment_kegiatan_names', $kegiatanNames->all());
    }

    public function revokeHistory(RiwayatPenugasanKegiatan $riwayat): RedirectResponse
    {
        DB::transaction(function () use ($riwayat): void {
            $history = RiwayatPenugasanKegiatan::query()
                ->lockForUpdate()
                ->findOrFail($riwayat->id);

            abort_unless(
                $history->status === RiwayatPenugasanKegiatan::STATUS_ACTIVE,
                409,
                'Penugasan ini sudah ditarik.'
            );

            User::query()
                ->findOrFail($history->ustadz_id)
                ->kegiatanPondok()
                ->detach($history->kegiatan_pondok_id);

            $history->update([
                'admin_id' => Auth::id(),
                'aksi' => RiwayatPenugasanKegiatan::ACTION_REVOKED,
                'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
            ]);
        });

        return redirect()->route('admin.log-penugasan.index')
            ->with('success', 'Penugasan kegiatan berhasil ditarik dan riwayatnya tetap tersimpan.');
    }

    public function deleteHistory(RiwayatPenugasanKegiatan $riwayat): RedirectResponse
    {
        DB::transaction(function () use ($riwayat): void {
            $history = RiwayatPenugasanKegiatan::query()
                ->lockForUpdate()
                ->findOrFail($riwayat->id);

            if ($history->status === RiwayatPenugasanKegiatan::STATUS_ACTIVE) {
                User::query()
                    ->findOrFail($history->ustadz_id)
                    ->kegiatanPondok()
                    ->detach($history->kegiatan_pondok_id);
            }

            $history->delete();
        });

        return redirect()->route('admin.log-penugasan.index')
            ->with('success', 'Log penugasan berhasil dihapus.');
    }
}
