<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KegiatanPondok;
use App\Models\RiwayatPenugasanKegiatan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $riwayatPenugasan = $historyQuery->paginate(15)->withQueryString();

        return view('admin.log-penugasan.index', compact('riwayatPenugasan'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'kegiatan_ids' => ['nullable', 'array'],
            'kegiatan_ids.*' => ['required', 'integer', 'distinct', 'exists:kegiatan_pondok,id'],
        ]);

        $ustadz = User::role('ustadz')->findOrFail($id);
        $kegiatanIds = $request->input('kegiatan_ids') ?? [];
        $kegiatanIds = array_map('intval', $kegiatanIds);

        DB::transaction(function () use ($ustadz, $kegiatanIds): void {
            $currentIds = $ustadz->kegiatanPondok()
                ->pluck('kegiatan_pondok.id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $removedIds = array_diff($currentIds, $kegiatanIds);

            $ustadz->kegiatanPondok()->sync($kegiatanIds);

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
        });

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
