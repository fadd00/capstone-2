<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Alur: pilih ustadz -> filter santri (binaan / belum) -> cari NIS atau nama, urut abjad atau NIS.
 * Satu santri hanya boleh punya satu ustadz pembina.
 */
class PenugasanSantriController extends Controller
{
    public const TAMPIL = ['semua' => 'Semua santri', 'binaan' => 'Santri binaan', 'bukan' => 'Belum punya ustadz'];

    public const URUT = ['nama' => 'Abjad (A–Z)', 'nis' => 'NIS'];

    public function index(Request $request): View
    {
        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $filter = $request->validate([
            'ustadz' => ['nullable', 'integer'],
            'tampil' => ['nullable', 'in:'.implode(',', array_keys(self::TAMPIL))],
            'tingkatan' => ['nullable', 'in:'.implode(',', array_keys(Santri::TINGKATAN))],
            'cari' => ['nullable', 'string', 'max:100'],
            'urut' => ['nullable', 'in:'.implode(',', array_keys(self::URUT))],
        ]) + ['tampil' => 'semua', 'tingkatan' => null, 'cari' => null, 'urut' => 'nama'];

        $ustadzList = User::role('ustadz')->withCount('santriBinaan')->orderBy('name')->get();
        $ustadz = isset($filter['ustadz']) ? $ustadzList->firstWhere('id', (int) $filter['ustadz']) : null;
        $binaanIds = $ustadz ? $ustadz->santriBinaan()->pluck('santri.id')->all() : [];
        $pembinaLain = $ustadz ? $this->pembinaLain($ustadz) : collect();

        $santriList = ! $ustadz ? collect() : Santri::query()
            ->when($filter['tampil'] === 'binaan', fn ($q) => $q->whereIn('id', $binaanIds))
            ->when($filter['tampil'] === 'bukan', fn ($q) => $q->doesntHave('ustadzPembina'))
            ->when($filter['tingkatan'], fn ($q, $tingkatan) => $q->where('tingkatan', $tingkatan))
            ->when($filter['cari'], fn ($q, $cari) => $q->where(fn ($q) => $q
                ->where('nis', 'like', "%{$cari}%")
                ->orWhere('nama', 'like', "%{$cari}%")))
            ->orderBy($filter['urut'])
            ->get()
            // Santri yang masih bisa dipilih di awal, yang sudah dibina ustadz lain di akhir.
            ->sortBy(fn ($santri) => $pembinaLain->has($santri->id))
            ->values();

        return view('admin.penugasan.santri', compact('ustadzList', 'ustadz', 'binaanIds', 'pembinaLain', 'santriList', 'filter'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'santri_ids' => ['nullable', 'array'],
            'santri_ids.*' => ['exists:santri,id'],
            'visible_ids' => ['nullable', 'array'],
            'visible_ids.*' => ['integer'],
        ]);

        $ustadz = User::role('ustadz')->findOrFail($id);
        $checked = array_map('intval', $request->input('santri_ids', []));

        // ponytail: dicek di aplikasi, bukan unique index, karena data lama tim mungkin masih ganda.
        $bentrok = $this->pembinaLain($ustadz)->only($checked);
        if ($bentrok->isNotEmpty()) {
            throw ValidationException::withMessages([
                'santri_ids' => 'Santri sudah dibina ustadz lain: '.$bentrok->keys()
                    ->map(fn ($id) => Santri::find($id)?->nama.' ('.$bentrok[$id].')')->implode(', ').'.',
            ]);
        }

        DB::transaction(function () use ($request, $ustadz, $checked): void {
            if ($request->has('visible_ids')) {
                // Daftar sedang difilter: hanya santri yang tampil yang diubah, sisanya tetap.
                $visible = array_map('intval', $request->input('visible_ids'));
                $ustadz->santriBinaan()->detach(array_diff($visible, $checked));
                $ustadz->santriBinaan()->syncWithoutDetaching(array_intersect($checked, $visible));
            } else {
                $ustadz->santriBinaan()->sync($checked);
            }
        });

        return redirect()->back()->with('success', 'Penugasan santri binaan '.$ustadz->name.' berhasil disimpan.');
    }

    /** @return Collection<int, string> santri_id => nama ustadz lain yang membinanya */
    private function pembinaLain(User $ustadz)
    {
        return DB::table('ustadz_santri')
            ->join('users', 'users.id', '=', 'ustadz_santri.user_id')
            ->where('ustadz_santri.user_id', '!=', $ustadz->id)
            ->pluck('users.name', 'ustadz_santri.santri_id');
    }
}
