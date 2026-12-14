<?php

namespace App\Http\Controllers\Ustadz;

use App\Http\Controllers\Controller;
use App\Models\KegiatanPondok;
use App\Models\Murojaah;
use App\Models\PresensiKegiatan;
use App\Models\Santri;
use App\Models\SetoranHafalan;
use App\Models\User;
use App\Services\QuranService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Alur tahfidz: ustadz presensi sesi tahfidz -> absen santri -> setoran (ziyadah /
 * murojaah sabaqi) hanya untuk santri yang hadir di sesi itu. Murojaah harian
 * mandiri dicatat terpisah untuk santri binaan.
 */
class TahfidzController extends Controller
{
    // ponytail: setoran hanya untuk sesi 7 hari terakhir; longgarkan jika ustadz perlu input lebih lama.
    private const HARI_SESI = 7;

    public function __construct(
        protected QuranService $quran
    ) {}

    public function indexSetoran(Request $request): View
    {
        $ustadzId = $request->user()->id;

        // Detail satu pertemuan (?sesi=): daftar santri yang setor di sesi itu.
        if ($request->filled('sesi')) {
            $sesi = PresensiKegiatan::with('kegiatanPondok')->where('ustadz_id', $ustadzId)->findOrFail((int) $request->query('sesi'));
            $setoranList = $sesi->setoranHafalan()->with('santri')->latest('id')->get();

            return view('ustadz.tahfidz.setoran.index', compact('sesi', 'setoranList'));
        }

        // Halaman utama: satu baris per pertemuan (Tahfidz Pagi, Dhuha, Sore, Malam) yang punya setoran.
        $pertemuanList = PresensiKegiatan::with('kegiatanPondok')
            ->where('ustadz_id', $ustadzId)
            ->whereHas('setoranHafalan')
            ->withCount([
                'setoranHafalan as ziyadah_count' => fn ($q) => $q->where('jenis', 'ziyadah'),
                'setoranHafalan as sabaqi_count' => fn ($q) => $q->where('jenis', 'murojaah_sabaqi'),
            ])
            ->latest('tanggal')
            ->orderBy('kegiatan_pondok_id')
            ->paginate(20);

        return view('ustadz.tahfidz.setoran.index', compact('pertemuanList'));
    }

    public function createSetoran(Request $request): View
    {
        $sesiList = $this->sesiTahfidz($request->user())
            ->withCount(['presensiSantri as hadir_count' => fn ($q) => $q->where('status', 'hadir')])
            ->get();
        // Tampilan awal: kartu per sesi (Pagi, Dhuha, Sore, Malam) untuk hari ini.
        $sesiHariIni = $sesiList->filter(fn ($s) => $s->tanggal->isToday())->keyBy('kegiatan_pondok_id');
        $kegiatanList = KegiatanPondok::orderBy('id')->get()
            ->each(fn ($k) => $k->sesi_hari_ini = $sesiHariIni->get($k->id));
        $sesiLalu = $sesiList->reject(fn ($s) => $s->tanggal->isToday());

        $sesi = $request->filled('sesi') ? $this->sesiMilik($request->user(), $request->query('sesi')) : null;
        $santris = $sesi ? $this->santriHadir($sesi)->with('setoranTerakhir')->orderBy('nama')->get() : collect();
        $santri = $request->filled('santri') ? $santris->firstWhere('id', (int) $request->query('santri')) : null;
        // Riwayat: satu setoran terakhir untuk tiap jenis (Ziyadah, Murojaah Sabaqi).
        $riwayat = $santri
            ? collect(array_keys(SetoranHafalan::JENIS))
                ->map(fn ($jenis) => SetoranHafalan::where('santri_id', $santri->id)->where('jenis', $jenis)->latest('tanggal')->latest('id')->first())
                ->filter()
                ->values()
            : collect();
        $surahList = config('quran.surah');

        return view('ustadz.tahfidz.setoran.create', compact('kegiatanList', 'sesiLalu', 'sesi', 'santris', 'santri', 'riwayat', 'surahList'));
    }

    public function storeSetoran(Request $request): RedirectResponse
    {
        $request->validate(['presensi_kegiatan_id' => ['required', 'integer']]);
        $sesi = $this->sesiMilik($request->user(), $request->input('presensi_kegiatan_id'));

        $validated = $request->validate([
            'santri_id' => ['required', 'integer', Rule::in($this->santriHadir($sesi)->pluck('id')->all())],
            'jenis' => ['required', Rule::in(array_keys(SetoranHafalan::JENIS))],
            'surat' => ['required', 'string', Rule::in(config('quran.surah'))],
            'ayat_mulai' => ['required', 'integer', 'min:1'],
            'ayat_selesai' => ['nullable', 'integer', 'gte:ayat_mulai'],
            'nilai' => ['required', Rule::in(SetoranHafalan::NILAI)],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'santri_id.in' => 'Santri harus diabsen hadir pada sesi tahfidz ini.',
            'nilai.in' => 'Nilai hanya A, B, atau C.',
        ]);

        $surahNumber = $this->quran->surahNumber($validated['surat']);
        $jumlahAyat = $this->quran->ayatCount($surahNumber);
        $mulai = (int) $validated['ayat_mulai'];
        $selesai = (int) ($validated['ayat_selesai'] ?? $mulai);

        foreach (['ayat_mulai' => $mulai, 'ayat_selesai' => $selesai] as $field => $ayat) {
            if ($ayat > $jumlahAyat) {
                throw ValidationException::withMessages([
                    $field => "Surat {$validated['surat']} hanya memiliki {$jumlahAyat} ayat.",
                ]);
            }
        }

        SetoranHafalan::create([
            'santri_id' => $validated['santri_id'],
            'ustadz_id' => $request->user()->id,
            'presensi_kegiatan_id' => $sesi->id,
            'jenis' => $validated['jenis'],
            'tanggal' => $sesi->tanggal,
            'juz' => $this->quran->juzOf($surahNumber, $mulai),
            'surat' => $validated['surat'],
            'ayat' => $mulai === $selesai ? (string) $mulai : "{$mulai}-{$selesai}",
            'nilai' => $validated['nilai'],
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('ustadz.setoran-hafalan.create', ['sesi' => $sesi->id, 'santri' => $validated['santri_id']])
            ->with('success', SetoranHafalan::JENIS[$validated['jenis']].' berhasil dicatat.');
    }

    public function showSetoran(Request $request, int $id): View
    {
        $setoran = SetoranHafalan::with(['santri', 'ustadz', 'presensiKegiatan.kegiatanPondok'])
            ->where('ustadz_id', $request->user()->id)
            ->findOrFail($id);

        return view('ustadz.tahfidz.setoran.show', compact('setoran'));
    }

    public function indexMurojaah(Request $request): View
    {
        $murojaahList = Murojaah::with('santri')
            ->where('ustadz_id', $request->user()->id)
            ->latest('tanggal')
            ->latest('id')
            ->paginate(15);

        return view('ustadz.tahfidz.murojaah.index', compact('murojaahList'));
    }

    public function createMurojaah(Request $request): View
    {
        $santris = $this->santriBinaan($request->user());

        return view('ustadz.tahfidz.murojaah.create', compact('santris'));
    }

    public function storeMurojaah(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'santri_id' => ['required', 'integer', Rule::in($this->santriBinaan($request->user())->pluck('id')->all())],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jumlah_juz' => ['required', 'integer', 'min:1', 'max:30'],
        ], [
            'santri_id.in' => 'Pilih santri binaan Anda.',
        ]);

        Murojaah::create($validated + ['ustadz_id' => $request->user()->id]);

        return redirect()->route('ustadz.murojaah.index')->with('success', 'Murojaah harian mandiri berhasil dicatat.');
    }

    private function sesiTahfidz(User $ustadz): Builder
    {
        return PresensiKegiatan::with(['kegiatanPondok'])
            ->where('ustadz_id', $ustadz->id)
            ->where('status', 'valid')
            ->whereDate('tanggal', '>=', today()->subDays(self::HARI_SESI - 1))
            ->latest('tanggal')
            ->latest('id');
    }

    private function sesiMilik(User $ustadz, mixed $id): PresensiKegiatan
    {
        return $this->sesiTahfidz($ustadz)->findOrFail((int) $id);
    }

    private function santriHadir(PresensiKegiatan $sesi): Builder
    {
        return Santri::whereHas('presensiSantri', fn ($q) => $q
            ->where('presensi_kegiatan_id', $sesi->id)
            ->where('status', 'hadir'));
    }

    private function santriBinaan(User $ustadz): Collection
    {
        return $ustadz->santriBinaan()
            ->select(['santri.id', 'santri.nis', 'santri.nama', 'santri.tingkatan', 'santri.kelas'])
            ->orderBy('nama')
            ->get();
    }
}
