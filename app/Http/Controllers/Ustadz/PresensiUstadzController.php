<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\JadwalKegiatan;
use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\User;
use App\Services\GeolocationService;
use App\Services\PenugasanKegiatanService;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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
        $kegiatanList = $this->activitiesForToday($request->user());
        foreach ($kegiatanList as $kegiatan) {
            $kegiatan->execution_status = $this->penugasanService->executionStatus(
                $kegiatan->waktu_mulai,
                $kegiatan->waktu_selesai,
                (bool) $kegiatan->today_attendance,
                $kegiatan->execution_complete
            );
        }

        return view('ustadz.dashboard', compact('kegiatanList'));
    }

    private function activitiesForToday(User $ustadz): Collection
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        $manual = $this->penugasanService->assignedActivities($ustadz);
        $jadwalList = $this->penugasanService->jadwalHariIni($ustadz, $now);
        $scheduled = $jadwalList->map(fn (JadwalKegiatan $jadwal) => $this->penugasanService->aktivitasTerjadwal($jadwal, $now));

        $manualSessions = $manual->isEmpty() ? collect() : $ustadz->presensiKegiatan()
            ->withCount('presensiSantri')
            ->where('slot_presensi', 0)
            ->whereIn('kegiatan_pondok_id', $manual->pluck('id'))
            ->whereBetween('tanggal', [
                $manual->min('waktu_mulai')->toDateString(),
                $manual->max('waktu_selesai')->toDateString(),
            ])
            ->latest('tanggal')
            ->latest('id')
            ->get()
            ->groupBy('kegiatan_pondok_id');

        $scheduledSessions = $jadwalList->isEmpty() ? collect() : $ustadz->presensiKegiatan()
            ->withCount('presensiSantri')
            ->whereIn('slot_presensi', $jadwalList->modelKeys())
            ->where('tanggal', $now->toDateString())
            ->get()
            ->keyBy('slot_presensi');

        foreach ($manual as $activity) {
            $matching = $manualSessions->get($activity->id, collect())
                ->filter(fn (PresensiKegiatan $session) => $this->inAssignmentDates($session, $activity));
            $activity->today_attendance = $matching->first(
                fn (PresensiKegiatan $session): bool => $session->presensi_santri_count > 0
            ) ?? $matching->first();
            $activity->execution_complete = $matching->contains(
                fn (PresensiKegiatan $session): bool => $this->penugasanService->isExecutionComplete(
                    true,
                    $session->presensi_santri_count > 0
                )
            );
        }
        foreach ($scheduled as $activity) {
            $activity->today_attendance = $scheduledSessions->get($activity->jadwal->id);
            $activity->execution_complete = $this->penugasanService->isExecutionComplete(
                (bool) $activity->today_attendance,
                ($activity->today_attendance?->presensi_santri_count ?? 0) > 0
            );
        }

        return $manual->toBase()->concat($scheduled)->sortBy('waktu_mulai')->values();
    }

    private function inAssignmentDates(PresensiKegiatan $session, KegiatanPondok $activity): bool
    {
        $sessionStart = CarbonImmutable::parse(
            $session->tanggal->toDateString().' '.$session->jam_mulai,
            config('app.timezone')
        );

        return $sessionStart->betweenIncluded($activity->waktu_mulai, $activity->waktu_selesai);
    }

    public function kegiatan(Request $request, int $id): View
    {
        $validated = $request->validate([
            'jadwal' => ['nullable', 'integer', 'min:1'],
            'penugasan' => ['nullable', 'integer', 'min:1'],
        ]);
        $slot = (int) ($validated['jadwal'] ?? 0);
        $historyId = isset($validated['penugasan']) ? (int) $validated['penugasan'] : null;
        $kegiatan = $this->activitiesForToday($request->user())->first(
            fn (KegiatanPondok $activity) => $activity->id === $id
                && ($activity->jadwal?->id ?? 0) === $slot
                && (! $historyId || $activity->assignment_history_id === $historyId)
        );

        abort_if(! $kegiatan, 404);

        $waktuMulai = $kegiatan->waktu_mulai;
        $waktuSelesai = $kegiatan->waktu_selesai;
        $now = CarbonImmutable::now(config('app.timezone'));
        $isExpired = $now->gt($waktuSelesai);
        $isBeforeStart = $now->lt($waktuMulai);
        $assignmentLocked = $kegiatan->assignment_locked;
        $todaySession = $kegiatan->today_attendance;
        $isTerlaksana = $this->penugasanService->isExecutionComplete(
            (bool) $todaySession,
            ($todaySession?->presensi_santri_count ?? 0) > 0
        );
        $lockSantriAttendance = $isExpired && ! $isTerlaksana;
        $santriList = collect();
        $existingAttendance = [];
        if ($todaySession?->status === 'valid') {
            $todaySession->setRelation('kegiatanPondok', $kegiatan);
            $todaySession->setRelation('jadwalKegiatan', $kegiatan->jadwal);
            $santriList = $todaySession->santriPeserta()->orderBy('nama')->get();
            $existingAttendance = $todaySession->presensiSantri->pluck('status', 'santri_id')->all();
        }

        return view('ustadz.kegiatan.show', compact(
            'kegiatan', 'todaySession', 'santriList', 'existingAttendance',
            'waktuMulai', 'waktuSelesai', 'assignmentLocked', 'isTerlaksana',
            'lockSantriAttendance', 'isExpired', 'isBeforeStart'
        ));
    }

    public function index(Request $request): View
    {
        $sessions = PresensiKegiatan::with(['kegiatanPondok', 'jadwalKegiatan'])
            ->where('ustadz_id', $request->user()->id)
            ->latest('tanggal')
            ->latest('jam_mulai')
            ->get();

        return view('ustadz.presensi.index', compact('sessions'));
    }

    public function create(Request $request): View
    {
        $kegiatanList = $this->activitiesForToday($request->user());
        $lockedKegiatanList = $kegiatanList->filter(
            fn (KegiatanPondok $kegiatan): bool => $kegiatan->assignment_locked && ! $kegiatan->today_attendance
        );
        $availableKegiatanList = $kegiatanList->reject(
            fn (KegiatanPondok $kegiatan): bool => $kegiatan->assignment_locked || $kegiatan->today_attendance
        );

        return view('ustadz.presensi.create', compact('kegiatanList', 'availableKegiatanList', 'lockedKegiatanList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $checkInTime = CarbonImmutable::now(config('app.timezone'));
        $validated = $request->validate([
            'kegiatan_pondok_id' => ['required', 'regex:/^(?:[1-9][0-9]{0,17}|jadwal:[1-9][0-9]{0,17}:\d{4}-\d{2}-\d{2}|penugasan:[1-9][0-9]{0,17})$/D'],
            'jam_selesai' => ['nullable', 'date_format:H:i'],
            'materi' => ['nullable', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'foto_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $ustadz = $request->user();
        [$selection, $slotId, $date] = array_pad(explode(':', (string) $validated['kegiatan_pondok_id']), 3, null);
        $isScheduled = $selection === 'jadwal';
        $isHistorySelection = $selection === 'penugasan';
        $selectionId = (int) (($isScheduled || $isHistorySelection) ? $slotId : $selection);
        if ($isScheduled && $date !== $checkInTime->toDateString()) {
            throw ValidationException::withMessages(['kegiatan_pondok_id' => 'Tanggal sesi sudah berubah. Pilih kembali jadwal hari ini.']);
        }
        if (! $isScheduled && ! $isHistorySelection) {
            $request->validate(['kegiatan_pondok_id' => ['exists:kegiatan_pondok,id']]);
        }

        // Validate before saving a photo, then recheck under the user lock before writing attendance.
        $kegiatan = $this->validateCheckIn($ustadz, $selectionId, $isScheduled, $isHistorySelection, $checkInTime);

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
                'kegiatan_pondok_id' => $kegiatan->id,
                'slot_presensi' => $kegiatan->jadwal?->id ?? 0,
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
            DB::transaction(function () use ($ustadz, $selectionId, $isScheduled, $isHistorySelection, $attendanceData): void {
                User::query()->lockForUpdate()->findOrFail($ustadz->id);
                $activity = $this->validateCheckIn(
                    $ustadz,
                    $selectionId,
                    $isScheduled,
                    $isHistorySelection,
                    CarbonImmutable::now(config('app.timezone'))
                );
                if ($activity->id !== $attendanceData['kegiatan_pondok_id']) {
                    throw ValidationException::withMessages(['kegiatan_pondok_id' => 'Jadwal berubah. Pilih kembali kegiatan untuk check-in.']);
                }
                PresensiKegiatan::create($attendanceData);
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($fotoPath);
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['kegiatan_pondok_id' => 'Presensi sesi ini sudah tercatat.']);
            }
            throw $exception;
        }

        return redirect()->route('ustadz.kegiatan.show', $kegiatan->attendance_route_parameters)
            ->with('success', $status === 'valid'
                ? 'Presensi GPS valid. Absensi santri untuk kegiatan ini sudah terbuka.'
                : 'Lokasi berada di luar radius pesantren. Presensi telah tercatat dan tidak dapat diulang untuk sesi ini.');
    }

    private function validateCheckIn(
        User $ustadz,
        int $selectionId,
        bool $isScheduled,
        bool $isHistorySelection,
        CarbonImmutable $now
    ): KegiatanPondok
    {
        if ($isScheduled) {
            $jadwal = JadwalKegiatan::with('kegiatanPondok')->where('ustadz_id', $ustadz->id)->find($selectionId);
            abort_unless($jadwal, 403, 'Jadwal tidak ditugaskan kepada Anda.');
            if (! $jadwal->berlangsungPada($now)) {
                throw ValidationException::withMessages(['kegiatan_pondok_id' => 'Jadwal ini tidak berlangsung hari ini.']);
            }
            $kegiatan = $this->penugasanService->aktivitasTerjadwal($jadwal, $now);
        } else {
            $activities = $this->penugasanService->assignedActivities($ustadz);
            $kegiatan = $isHistorySelection
                ? $activities->first(fn (KegiatanPondok $activity) => $activity->assignment_history_id === $selectionId)
                : $activities->firstWhere('id', $selectionId);
            abort_unless($kegiatan, 403, 'Kegiatan tidak ditugaskan kepada Anda.');
        }

        if ($kegiatan->assignment_locked) {
            $message = $now->lt($kegiatan->waktu_mulai)
                ? 'Presensi belum dibuka. Jadwal mulai pada '.$kegiatan->waktu_mulai->format('d M Y, H:i').'.'
                : 'Waktu aktif penugasan berakhir pada '.$kegiatan->waktu_selesai->format('d M Y, H:i').'.';

            throw ValidationException::withMessages(['kegiatan_pondok_id' => $message]);
        }

        $existingCheckIns = $ustadz->presensiKegiatan()
            ->where('kegiatan_pondok_id', $kegiatan->id)
            ->where('slot_presensi', $kegiatan->jadwal?->id ?? 0)
            ->whereBetween('tanggal', [$kegiatan->waktu_mulai->toDateString(), $kegiatan->waktu_selesai->toDateString()])
            ->get();
        $existingCheckIn = $existingCheckIns->first(function (PresensiKegiatan $session) use ($kegiatan): bool {
            $sessionStart = CarbonImmutable::parse(
                $session->tanggal->toDateString().' '.$session->jam_mulai,
                config('app.timezone')
            );

            return $sessionStart->betweenIncluded($kegiatan->waktu_mulai, $kegiatan->waktu_selesai);
        });

        if ($existingCheckIn) {
            throw ValidationException::withMessages([
                'kegiatan_pondok_id' => 'Presensi kegiatan ini sudah tercatat selama jadwal aktif pada pukul '.$existingCheckIn->jam_mulai.'. Check-in ulang tidak diperbolehkan.',
            ]);
        }

        return $kegiatan;
    }

    public function show(Request $request, int $id): View
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'jadwalKegiatan', 'presensiSantri.santri'])->findOrFail($id);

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
