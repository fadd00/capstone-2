<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\User;
use App\Services\GeolocationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Presensi ustadz tanpa penugasan/jadwal: semua sesi tahfidz bisa dipilih kapan saja,
 * tetapi tiap sesi hanya sekali per hari. Waktu check-in dicatat server untuk laporan admin.
 */
class PresensiUstadzController extends Controller
{
    private const HARI = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
    ];

    public function __construct(protected GeolocationService $geoService) {}

    public function dashboard(Request $request): View
    {
        $kegiatanList = $this->kegiatanHariIni($request->user());

        return view('ustadz.dashboard', compact('kegiatanList'));
    }

    /** Semua kegiatan, masing-masing dengan presensi ustadz hari ini (jika ada) di today_attendance. */
    private function kegiatanHariIni(User $ustadz): Collection
    {
        $sesiHariIni = $ustadz->presensiKegiatan()
            ->withCount('presensiSantri')
            ->whereDate('tanggal', today())
            ->get()
            ->keyBy('kegiatan_pondok_id');

        return KegiatanPondok::orderBy('id')->get()
            ->each(fn (KegiatanPondok $kegiatan) => $kegiatan->today_attendance = $sesiHariIni->get($kegiatan->id));
    }

    public function kegiatan(Request $request, int $id): View
    {
        $kegiatan = $this->kegiatanHariIni($request->user())->firstWhere('id', $id) ?? abort(404, 'Kegiatan pondok tidak ditemukan.');
        $todaySession = $kegiatan->today_attendance;
        $santriList = collect();
        $existingAttendance = [];
        if ($todaySession?->status === 'valid') {
            $todaySession->setRelation('kegiatanPondok', $kegiatan);
            $santriList = $todaySession->santriPeserta()->orderBy('nama')->get();
            $existingAttendance = $todaySession->presensiSantri()->pluck('status', 'santri_id')->all();
        }

        return view('ustadz.kegiatan.show', compact('kegiatan', 'todaySession', 'santriList', 'existingAttendance'));
    }

    public function index(Request $request): View
    {
        $sessions = PresensiKegiatan::with('kegiatanPondok')
            ->where('ustadz_id', $request->user()->id)
            ->latest('tanggal')
            ->latest('jam_mulai')
            ->get();

        return view('ustadz.presensi.index', compact('sessions'));
    }

    public function create(Request $request): View
    {
        $kegiatanList = $this->kegiatanHariIni($request->user());

        return view('ustadz.presensi.create', compact('kegiatanList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        $bypassGps = config('services.pesantren.bypass_gps') === true;
        $lokasi = $bypassGps ? 'nullable' : 'required'; // mode testing: lokasi boleh kosong
        $validated = $request->validate([
            'kegiatan_pondok_id' => ['required', 'integer', 'exists:kegiatan_pondok,id'],
            'materi' => ['nullable', 'string'],
            'latitude' => [$lokasi, 'numeric', 'between:-90,90'],
            'longitude' => [$lokasi, 'numeric', 'between:-180,180'],
            'foto_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $ustadz = $request->user();
        $kegiatan = KegiatanPondok::findOrFail($validated['kegiatan_pondok_id']);
        $this->tolakJikaSudahPresensi($ustadz, $kegiatan, $now);

        $status = 'valid';
        if (! $bypassGps) {
            $distance = $this->geoService->nearestDistance((float) $validated['latitude'], (float) $validated['longitude']);
            $status = $this->geoService->determineStatus(
                $distance,
                (float) config('services.pesantren.radius', GeolocationService::DEFAULT_RADIUS_METERS)
            );
        }

        $fotoPath = Storage::disk('local')->putFile('presensi-kegiatan', $validated['foto_bukti']);
        if ($fotoPath === false) {
            throw new RuntimeException('Foto bukti kehadiran gagal disimpan. Silakan coba lagi.');
        }

        try {
            PresensiKegiatan::create([
                'kegiatan_pondok_id' => $kegiatan->id,
                'slot_presensi' => 0,
                'ustadz_id' => $ustadz->id,
                'tanggal' => $now->toDateString(),
                'hari' => self::HARI[$now->format('l')],
                'jam_mulai' => $now->format('H:i:s'),
                'materi' => $validated['materi'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'foto_bukti' => $fotoPath,
                'status' => $status,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dua kiriman bersamaan: unique index (kegiatan, ustadz, tanggal, slot) menolak yang kedua.
            Storage::disk('local')->delete($fotoPath);
            $this->tolakJikaSudahPresensi($ustadz, $kegiatan, $now);
        }

        return redirect()->route('ustadz.kegiatan.show', $kegiatan->id)
            ->with('success', $status === 'valid'
                ? 'Presensi GPS valid. Absensi santri untuk kegiatan ini sudah terbuka.'
                : 'Lokasi berada di luar radius pesantren. Presensi telah tercatat dan tidak dapat diulang untuk sesi ini.');
    }

    private function tolakJikaSudahPresensi(User $ustadz, KegiatanPondok $kegiatan, CarbonImmutable $now): void
    {
        $sesi = $ustadz->presensiKegiatan()
            ->where('kegiatan_pondok_id', $kegiatan->id)
            ->whereDate('tanggal', $now->toDateString())
            ->first();

        if ($sesi) {
            throw ValidationException::withMessages([
                'kegiatan_pondok_id' => "Anda sudah presensi {$kegiatan->nama_kegiatan} hari ini pukul ".substr($sesi->jam_mulai, 0, 5).'. Presensi hanya sekali per sesi setiap hari.',
            ]);
        }
    }

    public function show(Request $request, int $id): View
    {
        $session = PresensiKegiatan::with(['kegiatanPondok', 'presensiSantri.santri'])->findOrFail($id);

        /** @var User $user */
        $user = $request->user();
        if ($session->ustadz_id !== $user->id && ! $user->hasRole('admin')) {
            abort(403, 'Anda tidak dapat melihat sesi presensi milik ustadz lain.');
        }

        return view('ustadz.presensi.show', compact('session'));
    }

    public function photo(Request $request, int $id): BinaryFileResponse
    {
        $session = PresensiKegiatan::findOrFail($id);

        /** @var User $user */
        $user = $request->user();
        if (! $user->hasRole('admin') && (! $user->hasRole('ustadz') || $session->ustadz_id !== $user->id)) {
            abort(403, 'Anda tidak memiliki izin untuk melihat foto bukti presensi ini.');
        }

        abort_unless($session->foto_bukti, 404, 'Foto bukti presensi tidak ditemukan.');

        $disk = Storage::disk('local');
        abort_unless($disk->exists($session->foto_bukti), 404, 'Foto bukti presensi tidak ditemukan.');

        return response()->file($disk->path($session->foto_bukti), [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
