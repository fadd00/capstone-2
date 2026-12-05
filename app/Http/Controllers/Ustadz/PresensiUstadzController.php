<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\PresensiKegiatan;
use App\Models\KegiatanPondok;
use App\Models\User;
use App\Services\GeolocationService;
use App\Services\PenugasanKegiatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class PresensiUstadzController extends Controller
{
    public function __construct(
        protected GeolocationService $geoService,
        protected PenugasanKegiatanService $penugasanService
    ) {}

    public function dashboard(Request $request): View
    {
        /** @var User $ustadz */
        $ustadz = $request->user();
        $kegiatanList = $this->penugasanService->assignedActivities($ustadz);
        $scheduleDates = $kegiatanList->flatMap(fn (KegiatanPondok $kegiatan): array => [
            $kegiatan->waktu_mulai->toDateString(),
            $kegiatan->waktu_selesai->toDateString(),
        ]);
        $sessions = $kegiatanList->isEmpty()
            ? collect()
            : PresensiKegiatan::withCount('presensiSantri')
                ->where('ustadz_id', $ustadz->id)
                ->whereIn('kegiatan_pondok_id', $kegiatanList->modelKeys())
                ->whereDate('tanggal', '>=', $scheduleDates->min())
                ->whereDate('tanggal', '<=', $scheduleDates->max())
                ->get()
                ->groupBy('kegiatan_pondok_id');
        $now = now();
        $kegiatanList->each(function (KegiatanPondok $kegiatan) use ($sessions, $now): void {
            $matchingSessions = $sessions->get($kegiatan->id, collect())
                ->filter(fn (PresensiKegiatan $session): bool => $session->tanggal->toDateString() >= $kegiatan->waktu_mulai->toDateString()
                    && $session->tanggal->toDateString() <= $kegiatan->waktu_selesai->toDateString());
            $sessionWithSantriAttendance = $matchingSessions->first(
                fn (PresensiKegiatan $session): bool => $session->presensi_santri_count > 0
            );

            $kegiatan->setAttribute('today_attendance', $matchingSessions->first());
            $isComplete = $sessionWithSantriAttendance !== null;
            $isScheduled = $now->lt($kegiatan->waktu_mulai);
            $isOverdue = $now->gt($kegiatan->waktu_selesai);
            $kegiatan->setAttribute(
                'execution_status',
                $isComplete ? 'terlaksana' : ($isScheduled ? 'terjadwal' : ($isOverdue ? 'tidak_terlaksana' : 'menunggu'))
            );
        });

        return view('ustadz.dashboard', compact('kegiatanList'));
    }

    public function kegiatan(Request $request, int $id): View
    {
        /** @var User $ustadz */
        $ustadz = $request->user();
        $kegiatan = $this->penugasanService->assignedActivities($ustadz)->firstWhere('id', $id);

        abort_if(! $kegiatan, 404);

        $waktuMulai = $kegiatan->waktu_mulai;
        $waktuSelesai = $kegiatan->waktu_selesai;
        $assignmentLocked = $kegiatan->assignment_locked;
        $todaySession = PresensiKegiatan::with('presensiSantri')
            ->where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $kegiatan->id)
            ->whereDate('tanggal', '>=', $waktuMulai->toDateString())
            ->whereDate('tanggal', '<=', $waktuSelesai->toDateString())
            ->latest('tanggal')
            ->latest('id')
            ->first();

        $santriList = collect();
        $existingAttendance = [];
        if ($todaySession?->status === 'valid') {
            $santriList = $kegiatan->santriPeserta()->orderBy('nama')->get();
            $existingAttendance = $todaySession->presensiSantri->pluck('status', 'santri_id')->all();
        }

        return view('ustadz.kegiatan.show', compact(
            'kegiatan',
            'todaySession',
            'santriList',
            'existingAttendance',
            'waktuMulai',
            'waktuSelesai',
            'assignmentLocked'
        ));
    }

    public function index(Request $request): View
    {
        $sessions = PresensiKegiatan::with('kegiatanPondok')
            ->where('ustadz_id', $request->user()->id)
            ->latest('tanggal')
            ->get();

        return view('ustadz.presensi.index', compact('sessions'));
    }

    public function create(Request $request): View
    {
        /** @var User $ustadz */
        $ustadz = $request->user();
        $kegiatanList = $this->penugasanService->assignedActivities($ustadz);
        $scheduleDates = $kegiatanList->flatMap(fn (KegiatanPondok $kegiatan): array => [
            $kegiatan->waktu_mulai->toDateString(),
            $kegiatan->waktu_selesai->toDateString(),
        ]);
        $sessions = $kegiatanList->isEmpty()
            ? collect()
            : PresensiKegiatan::where('ustadz_id', $ustadz->id)
                ->whereIn('kegiatan_pondok_id', $kegiatanList->modelKeys())
                ->whereDate('tanggal', '>=', $scheduleDates->min())
                ->whereDate('tanggal', '<=', $scheduleDates->max())
                ->latest('tanggal')
                ->latest('id')
                ->get()
                ->groupBy('kegiatan_pondok_id');
        $todaySessions = collect();
        foreach ($kegiatanList as $kegiatan) {
            $session = $sessions->get($kegiatan->id, collect())->first(
                fn (PresensiKegiatan $candidate): bool => $candidate->tanggal->toDateString() >= $kegiatan->waktu_mulai->toDateString()
                    && $candidate->tanggal->toDateString() <= $kegiatan->waktu_selesai->toDateString()
            );
            if ($session) {
                $todaySessions->put($kegiatan->id, $session);
            }
        }
        $lockedKegiatanList = $kegiatanList->filter(
            fn (KegiatanPondok $kegiatan): bool => $kegiatan->assignment_locked
        )->values();
        $availableKegiatanList = $kegiatanList->reject(
            fn (KegiatanPondok $kegiatan): bool => $kegiatan->assignment_locked || $todaySessions->has($kegiatan->id)
        );

        return view('ustadz.presensi.create', compact(
            'kegiatanList',
            'todaySessions',
            'availableKegiatanList',
            'lockedKegiatanList'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $checkInTime = now();

        $validated = $request->validate([
            'kegiatan_pondok_id' => ['required', 'exists:kegiatan_pondok,id'],
            'jam_selesai' => ['nullable', 'date_format:H:i'],
            'materi' => ['nullable', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'foto_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        /** @var User $ustadz */
        $ustadz = $request->user();
        $kegiatan = $this->penugasanService->assignedActivities($ustadz)
            ->firstWhere('id', (int) $validated['kegiatan_pondok_id']);
        if (! $kegiatan) {
            abort(403, 'Kegiatan tidak ditugaskan kepada Anda.');
        }

        if ($kegiatan->assignment_locked) {
            $message = now()->lt($kegiatan->waktu_mulai)
                ? 'Presensi belum dibuka. Jadwal mulai pada '.$kegiatan->waktu_mulai->format('d M Y, H:i').'.'
                : 'Waktu aktif penugasan berakhir pada '.$kegiatan->waktu_selesai->format('d M Y, H:i').'.';

            return back()->withErrors([
                'kegiatan_pondok_id' => $message,
            ]);
        }

        $existingCheckIn = PresensiKegiatan::where('kegiatan_pondok_id', $validated['kegiatan_pondok_id'])
            ->where('ustadz_id', $ustadz->id)
            ->whereDate('tanggal', '>=', $kegiatan->waktu_mulai->toDateString())
            ->whereDate('tanggal', '<=', $kegiatan->waktu_selesai->toDateString())
            ->first();

        if ($existingCheckIn) {
            return back()->withErrors([
                'kegiatan_pondok_id' => 'Presensi kegiatan ini sudah tercatat selama jadwal aktif pada pukul '.$existingCheckIn->jam_mulai.'. Check-in ulang tidak diperbolehkan.',
            ]);
        }

        if (config('services.pesantren.bypass_gps') === true) {
            $distance = 0.0;
            $status = 'valid';
        } else {
            $distance = $this->geoService->nearestDistance(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                (float) config('services.pesantren.lat', GeolocationService::PESANTREN_LAT),
                (float) config('services.pesantren.lng', GeolocationService::PESANTREN_LNG)
            );

            $status = $this->geoService->determineStatus(
                $distance,
                (float) config('services.pesantren.radius', GeolocationService::DEFAULT_RADIUS_METERS)
            );
        }

        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ][$checkInTime->format('l')];

        $fotoPath = Storage::disk('local')->putFile('presensi-kegiatan', $validated['foto_bukti']);
        if ($fotoPath === false) {
            throw new RuntimeException('Gagal menyimpan foto bukti presensi.');
        }

        try {
            $attendanceData = [
                'kegiatan_pondok_id' => $validated['kegiatan_pondok_id'],
                'ustadz_id' => $ustadz->id,
                'tanggal' => $checkInTime->toDateString(),
                'hari' => $hari,
                'jam_mulai' => $checkInTime->format('H:i:s'),
                'jam_selesai' => $validated['jam_selesai'] ?? null,
                'materi' => $validated['materi'] ?? null,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'foto_bukti' => $fotoPath,
                'status' => $status,
            ];
            PresensiKegiatan::create($attendanceData);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($fotoPath);
            throw $exception;
        }

        return redirect()->route('ustadz.kegiatan.show', $validated['kegiatan_pondok_id'])
            ->with('success', $status === 'valid'
                ? 'Presensi GPS valid. Absensi santri untuk kegiatan ini sudah terbuka.'
                : 'Lokasi berada di luar radius pesantren. Presensi telah tercatat dan tidak dapat diulang hari ini.');
    }

    public function show(Request $request, int $id): View
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'presensiSantri.santri'])->findOrFail($id);

        /** @var User $user */
        $user = $request->user();
        if ($session->ustadz_id !== $user->id && ! $user->hasRole('admin')) {
            abort(403, 'Akses tidak sah ke sesi presensi ustadz lain.');
        }

        return view('ustadz.presensi.show', compact('session'));
    }

    public function photo(Request $request, int $id): BinaryFileResponse
    {
        $session = PresensiKegiatan::findOrFail($id);

        /** @var User $user */
        $user = $request->user();
        if (! $user->hasRole('admin') && (! $user->hasRole('ustadz') || $session->ustadz_id !== $user->id)) {
            abort(403, 'Akses tidak sah ke foto bukti presensi.');
        }

        abort_unless($session->foto_bukti, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($session->foto_bukti), 404);

        return response()->file($disk->path($session->foto_bukti), [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}