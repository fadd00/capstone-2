<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PresensiSantriController extends Controller
{
    public function create(int $session_id): View
    {
        $session = $this->sesiMilik($session_id);
        $canTakeAttendance = $session->status === 'valid';
        $santriList = $canTakeAttendance ? $session->santriPeserta()->orderBy('nama')->get() : collect();
        $existingAttendance = $session->presensiSantri()->pluck('status', 'santri_id')->all();

        return view('ustadz.presensi.santri', compact('session', 'santriList', 'existingAttendance', 'canTakeAttendance'));
    }

    public function store(Request $request, int $session_id): RedirectResponse
    {
        $session = $this->sesiMilik($session_id);

        if ($session->status !== 'valid') {
            return back()->withErrors([
                'presensi' => 'Anda perlu melakukan check-in GPS yang valid terlebih dahulu pada sesi ini sebelum mengisi absensi santri.',
            ]);
        }

        $key = $request->has('kehadiran') && ! $request->has('presensi') ? 'kehadiran' : 'presensi';
        $request->validate([
            $key => ['required', 'array'],
            $key.'.*' => ['required', 'in:hadir,izin,sakit,alpha'],
        ]);

        $attendanceData = $request->input($key);
        $santriIds = array_map('intval', array_keys($attendanceData));

        if ($session->santriPeserta()->whereIn('santri.id', $santriIds)->count() !== count(array_unique($santriIds))) {
            return back()->withErrors(['presensi' => 'Ada santri yang tidak terdaftar sebagai peserta atau bukan santri binaan pada sesi ini.']);
        }

        DB::transaction(function () use ($attendanceData, $session): void {
            foreach ($attendanceData as $santriId => $status) {
                PresensiSantri::updateOrCreate(
                    ['presensi_kegiatan_id' => $session->id, 'santri_id' => $santriId],
                    ['status' => $status]
                );
            }
        });

        return redirect()->back()->with('success', 'Presensi santri berhasil dicatat.');
    }

    private function sesiMilik(int $id): PresensiKegiatan
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'ustadz'])->findOrFail($id);
        abort_if($session->ustadz_id !== Auth::id(), 403, 'Anda tidak dapat membuka sesi presensi milik ustadz lain.');

        return $session;
    }
}
