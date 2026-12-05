<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PresensiSantriController extends Controller
{
    public function create(int $session_id): View
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'ustadz.kegiatanPondok'])->findOrFail($session_id);

        if ($session->ustadz_id !== Auth::id()) {
            abort(403, 'Akses tidak sah ke sesi presensi ustadz lain.');
        }

        $assignedActivity = $session->ustadz?->kegiatanPondok
            ->firstWhere('id', $session->kegiatan_pondok_id);
        abort_unless($assignedActivity, 403, 'Kegiatan tidak lagi ditugaskan kepada Anda.');

        $canTakeAttendance = $this->hasValidCheckIn($session);
        $santriList = $canTakeAttendance
            ? $session->kegiatanPondok->santriPeserta()->orderBy('nama')->get()
            : collect();

        $existingAttendance = $canTakeAttendance
            ? PresensiSantri::where('presensi_kegiatan_id', $session->id)->pluck('status', 'santri_id')->toArray()
            : [];

        return view('ustadz.presensi.santri', compact(
            'session',
            'santriList',
            'existingAttendance',
            'canTakeAttendance'
        ));
    }

    public function store(Request $request, int $session_id): RedirectResponse
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'ustadz.kegiatanPondok'])->findOrFail($session_id);

        if ($session->ustadz_id !== Auth::id()) {
            abort(403, 'Akses tidak sah ke sesi presensi ustadz lain.');
        }

        $assignedActivity = $session->ustadz?->kegiatanPondok
            ->firstWhere('id', $session->kegiatan_pondok_id);
        abort_unless($assignedActivity, 403, 'Kegiatan tidak lagi ditugaskan kepada Anda.');

        if (! $this->hasValidCheckIn($session)) {
            return back()->withErrors([
                'presensi' => 'Anda wajib memiliki check-in GPS valid pada tanggal kegiatan sebelum mengabsen santri.',
            ]);
        }

        $rules = [];
        if ($request->has('presensi')) {
            $rules['presensi'] = ['required', 'array'];
            $rules['presensi.*'] = ['required', 'in:hadir,izin,sakit,alpha'];
        } elseif ($request->has('kehadiran')) {
            $rules['kehadiran'] = ['required', 'array'];
            $rules['kehadiran.*'] = ['required', 'in:hadir,izin,sakit,alpha'];
        } else {
            $rules['presensi'] = ['required', 'array'];
        }

        $request->validate($rules);

        $attendanceData = $request->input('presensi', $request->input('kehadiran', []));
        $santriIds = array_map('intval', array_keys($attendanceData));

        if ($session->kegiatanPondok->santriPeserta()->whereIn('id', $santriIds)->count() !== count(array_unique($santriIds))) {
            return back()->withErrors(['presensi' => 'Terdapat santri yang tidak valid atau bukan peserta kegiatan ini.']);
        }

        foreach ($attendanceData as $santriId => $status) {
            PresensiSantri::updateOrCreate(
                [
                    'presensi_kegiatan_id' => $session->id,
                    'santri_id' => $santriId,
                ],
                [
                    'status' => $status,
                ]
            );
        }

        return redirect()->back()->with('success', 'Presensi santri berhasil dicatat.');
    }

    private function hasValidCheckIn(PresensiKegiatan $session): bool
    {
        return $session->status === 'valid'
            && PresensiKegiatan::where('ustadz_id', Auth::id())
                ->where('kegiatan_pondok_id', $session->kegiatan_pondok_id)
                ->whereDate('tanggal', $session->tanggal?->toDateString())
                ->where('status', 'valid')
                ->exists();
    }
}
