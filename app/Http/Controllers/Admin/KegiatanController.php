<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KegiatanPondok;
use App\Models\Santri;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KegiatanController extends Controller
{
    public function index(): View
    {
        $kegiatanList = KegiatanPondok::latest('id')->get();
        $kegiatan = $kegiatanList;

        return view('admin.kegiatan.index', compact('kegiatanList', 'kegiatan'));
    }

    public function create(): View
    {
        return view('admin.kegiatan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateKegiatan($request);

        KegiatanPondok::create($validated);

        return redirect()->route('admin.kegiatan.index')->with('success', 'Kegiatan pondok berhasil ditambahkan.');
    }

    public function show(int $id): View
    {
        $kegiatan = KegiatanPondok::with('ustadz')->findOrFail($id);

        return view('admin.kegiatan.show', compact('kegiatan'));
    }

    public function edit(int $id): View
    {
        $kegiatan = KegiatanPondok::findOrFail($id);

        return view('admin.kegiatan.edit', compact('kegiatan'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $kegiatan = KegiatanPondok::findOrFail($id);

        $validated = $this->validateKegiatan($request);

        $kegiatan->update($validated);

        return redirect()->route('admin.kegiatan.index')->with('success', 'Kegiatan pondok berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $kegiatan = KegiatanPondok::findOrFail($id);

        if ($reason = $kegiatan->deletionBlockedReason()) {
            return redirect()->route('admin.kegiatan.index')->with('error', $reason);
        }

        $kegiatan->ustadz()->detach();
        $kegiatan->delete();

        return redirect()->route('admin.kegiatan.index')->with('success', 'Kegiatan pondok berhasil dihapus.');
    }

    /** Kelas opsional, tetapi harus sesuai tingkatan; tingkatan tanpa kelas (atau "semua") selalu tanpa kelas. */
    private function validateKegiatan(Request $request): array
    {
        $kelas = Santri::KELAS[$request->input('tingkatan')] ?? null;

        return $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'tingkatan' => ['required', Rule::in(['semua', ...array_keys(Santri::TINGKATAN)])],
            'kelas' => $kelas ? ['nullable', Rule::in($kelas)] : ['exclude'],
            'deskripsi' => ['nullable', 'string'],
        ], ['kelas.in' => 'Kelas tidak sesuai tingkatan.']) + ['kelas' => null];
    }
}
