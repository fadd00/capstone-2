<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Services\PenugasanKegiatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PresensiSantriController extends Controller
{
    public function __construct(
        protected PenugasanKegiatanService $penugasanService
    ) {}

    public function create(int $session_id): View
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'ustadz.kegiatanPondok'])->findOrFail($session_id);

        if ($session->ustadz_id !== Auth::id() && ! Auth::user()->hasRole('admin')) {
            abort(403, 'Akses tidak sah ke sesi presensi ustadz lain.');
        }

        $assignedActivity = $session->ustadz?->kegiatanPondok
            ->firstWhere('id', $session->kegiatan_pondok_id);
        $assignmentDate = $this->penugasanService->assignmentDate(
            $session->ustadz_id,
            $session->kegiatan_pondok_id,
            $assignedActivity?->pivot?->created_at ?? $session->tanggal ?? $session->created_at
        );
        $assignmentLocked = $this->penugasanService->isExpired($assignmentDate);
        $canTakeAttendance = ! $assignmentLocked && $this->hasValidCheckInToday($session);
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
            'canTakeAttendance',
            'assignmentDate',
            'assignmentLocked'
        ));
    }

    public function store(Request $request, int $session_id): RedirectResponse
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'ustadz.kegiatanPondok'])->findOrFail($session_id);

        if ($session->ustadz_id !== Auth::id() && ! Auth::user()->hasRole('admin')) {
            abort(403, 'Akses tidak sah ke sesi presensi ustadz lain.');
        }

        $assignedActivity = $session->ustadz?->kegiatanPondok
            ->firstWhere('id', $session->kegiatan_pondok_id);
        $assignmentDate = $this->penugasanService->assignmentDate(
            $session->ustadz_id,
            $session->kegiatan_pondok_id,
            $assignedActivity?->pivot?->created_at ?? $session->tanggal ?? $session->created_at
        );
        if ($this->penugasanService->isExpired($assignmentDate)) {
            throw ValidationException::withMessages([
                'presensi' => 'Penugasan kegiatan terkunci otomatis karena tanggal penugasan '
                    .$assignmentDate->format('d M Y').' telah lewat.',
            ]);
        }

        if (! $this->hasValidCheckInToday($session)) {
            throw ValidationException::withMessages([
                'presensi' => 'Anda wajib menyelesaikan check-in GPS valid di lokasi pesantren untuk kegiatan ini hari ini sebelum mengabsen santri.',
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

    private function hasValidCheckInToday(PresensiKegiatan $session): bool
    {
        return $session->tanggal?->toDateString() === now()->toDateString()
            && $session->status === 'valid'
            && PresensiKegiatan::where('ustadz_id', Auth::id())
                ->where('kegiatan_pondok_id', $session->kegiatan_pondok_id)
                ->whereDate('tanggal', now()->toDateString())
                ->where('status', 'valid')
                ->exists();
    }
}
