<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KegiatanPondok;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class PenugasanKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        Role::firstOrCreate(['name' => 'ustadz', 'guard_name' => 'web']);
        $updatedUstadzId = $request->session()->get('updated_ustadz_id');
        $ustadzList = User::role('ustadz')
            ->with('kegiatanPondok')
            ->when($updatedUstadzId, fn ($query) => $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$updatedUstadzId]))
            ->orderBy('name')
            ->get();
        $kegiatanList = KegiatanPondok::orderBy('nama_kegiatan')->get();

        return view('admin.penugasan.kegiatan', compact('ustadzList', 'kegiatanList', 'updatedUstadzId'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'kegiatan_ids' => ['nullable', 'array'],
            'kegiatan_ids.*' => ['required', 'integer', 'distinct', 'exists:kegiatan_pondok,id'],
        ]);

        $ustadz = User::role('ustadz')->findOrFail($id);
        $kegiatanIds = $request->input('kegiatan_ids') ?? [];
        $ustadz->kegiatanPondok()->sync($kegiatanIds);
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
}
