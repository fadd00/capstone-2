<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Services\PenugasanKegiatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PresensiSantriController extends Controller
{
    public function __construct(private PenugasanKegiatanService $penugasanService) {}

    public function create(int $session_id): View
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'jadwalKegiatan', 'ustadz'])->findOrFail($session_id);

        if ($session->ustadz_id !== Auth::id()) {
            abort(403, 'Akses tidak sah ke sesi presensi ustadz lain.');
        }

        $assignedActivity = $session->jadwalKegiatan
            ? null
            : $this->penugasanService->activeAssignmentForSession($session);
        abort_unless($session->jadwalKegiatan || $assignedActivity, 403, 'Kegiatan tidak lagi ditugaskan kepada Anda.');

        $attendanceEndAt = $this->penugasanService->attendanceWindowEndsAt($session);
        $isTerlaksana = $this->penugasanService->isExecutionComplete(
            true,
            $session->presensiSantri()->exists()
        );
        $attendanceExpired = $attendanceEndAt !== null && now(config('app.timezone'))->gt($attendanceEndAt);
        $canTakeAttendance = $this->hasValidCheckIn($session) && (! $attendanceExpired || $isTerlaksana);
        $santriList = $canTakeAttendance
            ? $session->santriPeserta()->orderBy('nama')->get()
            : collect();

        $existingAttendance = $canTakeAttendance
            ? PresensiSantri::where('presensi_kegiatan_id', $session->id)->pluck('status', 'santri_id')->toArray()
            : [];

        return view('ustadz.presensi.santri', compact(
            'session',
            'santriList',
            'existingAttendance',
            'canTakeAttendance',
            'attendanceExpired',
            'attendanceEndAt',
            'isTerlaksana'
        ));
    }

    public function store(Request $request, int $session_id): RedirectResponse
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'jadwalKegiatan', 'ustadz'])->findOrFail($session_id);

        if ($session->ustadz_id !== Auth::id()) {
            abort(403, 'Akses tidak sah ke sesi presensi ustadz lain.');
        }

        $assignedActivity = $session->jadwalKegiatan
            ? null
            : $this->penugasanService->activeAssignmentForSession($session);
        abort_unless($session->jadwalKegiatan || $assignedActivity, 403, 'Kegiatan tidak lagi ditugaskan kepada Anda.');

        if (! $this->hasValidCheckIn($session)) {
            return back()->withErrors([
                'presensi' => 'Anda wajib memiliki check-in GPS valid pada tanggal kegiatan sebelum mengabsen santri.',
            ]);
        }

        $attendanceEndAt = $this->penugasanService->attendanceWindowEndsAt($session);
        $isTerlaksana = $this->penugasanService->isExecutionComplete(
            true,
            $session->presensiSantri()->exists()
        );
        if ($attendanceEndAt !== null && now(config('app.timezone'))->gt($attendanceEndAt) && ! $isTerlaksana) {
            return back()->withErrors([
                'presensi' => 'Waktu penugasan telah berakhir pada '.$attendanceEndAt->format('d M Y, H:i').' WIB. Presensi santri baru terkunci.',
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

        if ($session->santriPeserta()->whereIn('santri.id', $santriIds)->count() !== count(array_unique($santriIds))) {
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
        return $session->status === 'valid';
    }
}
