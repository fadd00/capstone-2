<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalKegiatan;
use App\Models\KegiatanPondok;
use App\Models\Santri;
use App\Models\User;
use App\Services\PenugasanKegiatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JadwalKegiatanController extends Controller
{
    public function __construct(private PenugasanKegiatanService $penugasan) {}

    public function index(Request $request): View
    {
        $filter = $request->validate(['ustadz_id' => ['nullable', 'integer']]);
        $ustadzList = User::role('ustadz')->orderBy('name')->get();
        $jadwalList = JadwalKegiatan::with(['ustadz', 'kegiatanPondok'])
            ->when($filter['ustadz_id'] ?? null, fn ($query, $id) => $query->where('ustadz_id', $id))
            ->orderByDesc('tanggal_selesai')
            ->orderBy('jam_mulai')
            ->paginate(20)->withQueryString();

        return view('admin.penugasan.jadwal.index', compact('jadwalList', 'ustadzList'));
    }

    public function create(): View
    {
        return $this->form(new JadwalKegiatan);
    }

    public function edit(JadwalKegiatan $jadwal): View
    {
        return $this->form($jadwal);
    }

    private function form(JadwalKegiatan $jadwal): View
    {
        $ustadzList = User::role('ustadz')->orderBy('name')->get();
        $kegiatanList = KegiatanPondok::orderBy('nama_kegiatan')->get();
        $sudahPresensi = $jadwal->exists && $jadwal->presensiKegiatan()->exists();

        return view('admin.penugasan.jadwal.form', compact('jadwal', 'ustadzList', 'kegiatanList', 'sudahPresensi'));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new JadwalKegiatan);
    }

    public function update(Request $request, JadwalKegiatan $jadwal): RedirectResponse
    {
        return $this->save($request, $jadwal);
    }

    private function save(Request $request, JadwalKegiatan $jadwal): RedirectResponse
    {
        if ($jadwal->exists && $jadwal->presensiKegiatan()->exists()) {
            $request->mergeIfMissing([
                'kegiatan_pondok_id' => $jadwal->kegiatan_pondok_id,
                'hari' => $jadwal->hari,
                'tanggal_mulai' => $jadwal->tanggal_mulai->toDateString(),
                'jam_mulai' => substr($jadwal->jam_mulai, 0, 5),
                'jam_selesai' => substr($jadwal->jam_selesai, 0, 5),
                'peserta' => $jadwal->peserta,
                'jenis_kelamin' => $jadwal->jenis_kelamin,
            ]);
        }

        $validated = $request->validate([
            'ustadz_id' => ['required', 'integer'],
            'kegiatan_pondok_id' => ['required', 'integer', 'exists:kegiatan_pondok,id'],
            'hari' => ['required', 'array', 'max:7'],
            'hari.*' => ['required', 'integer', 'distinct', 'between:1,7'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'peserta' => ['required', Rule::in(['kelas', 'binaan'])],
            'jenis_kelamin' => ['nullable', Rule::in(array_keys(Santri::JENIS_KELAMIN))],
        ]);

        $days = array_map('intval', $validated['hari']);
        sort($days);
        $validated['hari'] = $days;
        $validated['ustadz_id'] = (int) $validated['ustadz_id'];
        $validated['kegiatan_pondok_id'] = (int) $validated['kegiatan_pondok_id'];
        $validated['jam_mulai'] .= ':00';
        $validated['jam_selesai'] .= ':00';
        $validated['jenis_kelamin'] ??= null;

        DB::transaction(function () use ($jadwal, $validated): void {
            $ustadz = User::role('ustadz')->whereKey($validated['ustadz_id'])->lockForUpdate()->first();
            if (! $ustadz) {
                throw ValidationException::withMessages(['ustadz_id' => 'Pilih ustadz atau ustadzah yang terdaftar.']);
            }

            if ($jadwal->exists) {
                // Keep an existing schedule on its original account. A replacement can be assigned separately.
                if ($jadwal->ustadz_id !== $ustadz->id) {
                    throw ValidationException::withMessages(['ustadz_id' => 'Untuk mengganti pengajar, hentikan jadwal ini lalu buat jadwal baru.']);
                }
                $jadwal = JadwalKegiatan::query()->lockForUpdate()->findOrFail($jadwal->id);
            } else {
                $jadwal = new JadwalKegiatan;
            }

            $jadwal->fill($validated);
            if (! $this->penugasan->periodContainsDays($jadwal->tanggal_mulai, $jadwal->tanggal_selesai, $jadwal->hari)) {
                throw ValidationException::withMessages(['hari' => 'Pilih hari yang jatuh dalam periode jadwal.']);
            }
            $lastAttendanceDate = $jadwal->exists ? $jadwal->presensiKegiatan()->max('tanggal') : null;
            if ($lastAttendanceDate && ($jadwal->isDirty(array_diff(array_keys($validated), ['tanggal_selesai']))
                || $jadwal->tanggal_selesai->toDateString() < $lastAttendanceDate)) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => 'Jadwal yang sudah memiliki presensi hanya dapat diubah tanggal akhirnya, minimal tanggal presensi terakhir.',
                ]);
            }

            $otherSchedules = JadwalKegiatan::withTrashed()->with('kegiatanPondok')
                ->where('ustadz_id', $ustadz->id)
                ->when($jadwal->exists, fn ($query) => $query->whereKeyNot($jadwal->id))
                ->where('tanggal_mulai', '<=', $jadwal->tanggal_selesai->toDateString())
                ->where('tanggal_selesai', '>=', $jadwal->tanggal_mulai->toDateString())
                ->get();

            foreach ($otherSchedules as $other) {
                if (! $this->penugasan->overlapsSchedule($jadwal, $other)) {
                    continue;
                }

                if ($other->trashed() && ! $other->presensiKegiatan()
                    ->whereBetween('tanggal', [$jadwal->tanggal_mulai->toDateString(), $jadwal->tanggal_selesai->toDateString()])
                    ->get(['tanggal'])
                    ->contains(fn ($presensi) => $jadwal->berlangsungPada($presensi->tanggal->toImmutable()))) {
                    continue;
                }

                throw ValidationException::withMessages(['jam_mulai' => 'Jadwal bertabrakan dengan '.$other->kegiatanPondok->nama_kegiatan.'.']);
            }

            foreach ($this->penugasan->assignedActivities($ustadz) as $activity) {
                if ($this->penugasan->overlapsWindow($jadwal, $activity->waktu_mulai, $activity->waktu_selesai)) {
                    throw ValidationException::withMessages(['jam_mulai' => 'Jadwal bertabrakan dengan penugasan manual '.$activity->nama_kegiatan.'.']);
                }
            }

            $jadwal->save();
        }, 3);

        return redirect()->route('admin.jadwal-kegiatan.index', ['ustadz_id' => $validated['ustadz_id']])
            ->with('success', 'Jadwal kegiatan berhasil disimpan.');
    }

    public function destroy(JadwalKegiatan $jadwal): RedirectResponse
    {
        DB::transaction(function () use ($jadwal): void {
            User::query()->lockForUpdate()->findOrFail($jadwal->ustadz_id);
            $jadwal->delete();
        }, 3);

        return redirect()->route('admin.jadwal-kegiatan.index', ['ustadz_id' => $jadwal->ustadz_id])
            ->with('success', 'Jadwal dihentikan. Presensi yang sudah tercatat tetap tersimpan.');
    }
}
