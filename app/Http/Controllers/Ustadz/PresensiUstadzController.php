<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\PresensiKegiatan;
use App\Models\KegiatanPondok;
use App\Models\RiwayatPenugasanKegiatan;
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
        $kegiatanById = $ustadz->kegiatanPondok()->orderBy('nama_kegiatan')->get()->keyBy('id');
        $riwayatPenugasan = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadz->id)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->with('kegiatanPondok')
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->get()
            ->unique('kegiatan_pondok_id');

        foreach ($riwayatPenugasan as $riwayat) {
            $kegiatan = $kegiatanById->get($riwayat->kegiatan_pondok_id)
                ?? $riwayat->kegiatanPondok;

            if (! $kegiatan) {
                continue;
            }

            $kegiatanById->put($kegiatan->id, $kegiatan);
        }

        $kegiatanList = $kegiatanById->values()->sortBy('nama_kegiatan')->values();
        $this->penugasanService->annotateActivities($ustadz, $kegiatanList);
        $assignmentDates = $kegiatanList->mapWithKeys(fn (KegiatanPondok $kegiatan): array => [
            $kegiatan->id => $kegiatan->assignment_date->toDateString(),
        ]);
        $sessions = PresensiKegiatan::withCount('presensiSantri')
            ->where('ustadz_id', $ustadz->id)
            ->whereIn('kegiatan_pondok_id', $kegiatanList->modelKeys())
            ->whereIn('tanggal', $assignmentDates->values())
            ->get()
            ->groupBy(fn (PresensiKegiatan $session): string => $session->kegiatan_pondok_id.'|'.$session->tanggal->toDateString());
        $kegiatanList->each(function (KegiatanPondok $kegiatan) use ($assignmentDates, $sessions): void {
            $assignmentDate = $assignmentDates->get($kegiatan->id);
            $matchingSessions = $sessions->get($kegiatan->id.'|'.$assignmentDate, collect());
            $sessionWithSantriAttendance = $matchingSessions->first(
                fn (PresensiKegiatan $session): bool => $session->presensi_santri_count > 0
            );

            $kegiatan->setAttribute('today_attendance', $matchingSessions->first());
            $kegiatan->setAttribute(
                'execution_status',
                $sessionWithSantriAttendance ? 'terlaksana' : 'tidak_terlaksana'
            );
        });

        return view('ustadz.dashboard', compact('kegiatanList'));
    }

    public function kegiatan(Request $request, int $id): View
    {
        /** @var User $ustadz */
        $ustadz = $request->user();
        $riwayatPenugasan = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $id)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->with('kegiatanPondok')
            ->latest('updated_at')
            ->first();
        $kegiatan = $ustadz->kegiatanPondok()->where('kegiatan_pondok.id', $id)->first()
            ?? $riwayatPenugasan?->kegiatanPondok;

        abort_if(! $kegiatan, 404);

        $assignmentDate = $this->penugasanService->assignmentDate(
            $ustadz->id,
            $kegiatan->id,
            $kegiatan->pivot?->created_at
        );
        $assignmentLocked = $this->penugasanService->isExpired($assignmentDate);
        $todaySession = PresensiKegiatan::with('presensiSantri')
            ->where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $kegiatan->id)
            ->whereDate('tanggal', $assignmentDate->toDateString())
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
            'assignmentDate',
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
        $kegiatanList = $ustadz->kegiatanPondok()->orderBy('nama_kegiatan')->get();
        $this->penugasanService->annotateActivities($ustadz, $kegiatanList);
        $todaySessions = PresensiKegiatan::where('ustadz_id', $ustadz->id)
            ->whereDate('tanggal', now()->toDateString())
            ->get()
            ->keyBy('kegiatan_pondok_id');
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
        $kegiatan = $ustadz->kegiatanPondok()
            ->where('kegiatan_pondok.id', $validated['kegiatan_pondok_id'])
            ->first();
        if (! $kegiatan) {
            abort(403, 'Kegiatan tidak ditugaskan kepada Anda.');
        }

        $assignmentDate = $this->penugasanService->assignmentDate(
            $ustadz->id,
            $kegiatan->id,
            $kegiatan->pivot?->created_at
        );
        if ($this->penugasanService->isExpired($assignmentDate)) {
            return back()->withErrors([
                'kegiatan_pondok_id' => 'Penugasan kegiatan terkunci otomatis karena tanggalnya telah lewat ('
                    .$assignmentDate->format('d M Y').').',
            ]);
        }

        $existingCheckIn = PresensiKegiatan::where('kegiatan_pondok_id', $validated['kegiatan_pondok_id'])
            ->where('ustadz_id', $ustadz->id)
            ->where('tanggal', $checkInTime->toDateString())
            ->first();

        if ($existingCheckIn) {
            return back()->withErrors([
                'kegiatan_pondok_id' => 'Presensi kegiatan ini hari ini sudah tercatat pada pukul '.$existingCheckIn->jam_mulai.'. Check-in ulang tidak diperbolehkan.',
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