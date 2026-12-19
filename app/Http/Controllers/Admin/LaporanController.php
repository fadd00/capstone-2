<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanExport;
use App\Http\Controllers\Controller;
use App\Models\KegiatanPondok;
use App\Models\Murojaah;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Models\Santri;
use App\Models\SetoranHafalan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public const PER_PAGE = 50;

    public const MAX_PDF_ROWS = 1000;

    public const MAX_EXCEL_ROWS = 10000;

    public function presensiUstadz(Request $request)
    {
        $this->validateFilters($request);

        $presensiList = $this->getPresensiUstadzQuery($request)->paginate(self::PER_PAGE)->withQueryString();
        $ustadzList = User::role('ustadz')->orderBy('name')->get();
        $kegiatanList = KegiatanPondok::orderBy('nama_kegiatan')->get();

        return view('admin.laporan.presensi-ustadz', compact('presensiList', 'ustadzList', 'kegiatanList'));
    }

    public function presensiSantri(Request $request)
    {
        $this->validateFilters($request);

        $presensiSantriList = $this->getPresensiSantriQuery($request)->paginate(self::PER_PAGE)->withQueryString();
        $santriList = Santri::orderBy('nama')->get();
        $kegiatanList = KegiatanPondok::orderBy('nama_kegiatan')->get();

        return view('admin.laporan.presensi-santri', compact('presensiSantriList', 'santriList', 'kegiatanList'));
    }

    public function hafalan(Request $request)
    {
        $this->validateFilters($request);

        $hafalanList = $this->getHafalanQuery($request)->paginate(self::PER_PAGE)->withQueryString();
        $santriList = Santri::orderBy('nama')->get();
        $ustadzList = User::role('ustadz')->orderBy('name')->get();

        return view('admin.laporan.hafalan', compact('hafalanList', 'santriList', 'ustadzList'));
    }

    public function murojaah(Request $request)
    {
        $this->validateFilters($request);

        $murojaahList = $this->getMurojaahQuery($request)->paginate(self::PER_PAGE)->withQueryString();
        $santriList = Santri::orderBy('nama')->get();
        $ustadzList = User::role('ustadz')->orderBy('name')->get();

        return view('admin.laporan.murojaah', compact('murojaahList', 'santriList', 'ustadzList'));
    }

    public function export(Request $request)
    {
        $this->validateFilters($request);

        $laporan = $request->query('laporan', 'presensi-ustadz');
        $format = $request->query('format', 'pdf');

        $query = $this->getFilteredQuery($laporan, $request);
        $total = $query ? $query->count() : 0;

        if ($format === 'excel' && $total > self::MAX_EXCEL_ROWS) {
            return back()->withErrors(['laporan' => 'Data terlalu banyak untuk ekspor Excel (maksimal 10.000 baris). Persempit filter tanggal terlebih dahulu.']);
        }

        if ($format !== 'excel' && $total > self::MAX_PDF_ROWS) {
            return back()->withErrors(['laporan' => 'Data terlalu banyak untuk ekspor PDF (maksimal 1.000 baris). Persempit filter bulan atau rentang tanggal terlebih dahulu, atau gunakan Ekspor Excel.']);
        }

        $records = $query ? $query->get() : collect();

        if ($format === 'excel') {
            $content = Excel::raw(new LaporanExport($records, $laporan), \Maatwebsite\Excel\Excel::XLSX);

            return response($content, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"laporan-{$laporan}.xlsx\"",
            ]);
        }

        $title = match ($laporan) {
            'presensi-ustadz' => 'Laporan Presensi Ustadz Global',
            'presensi-santri' => 'Laporan Presensi Santri Global',
            'hafalan' => 'Laporan Setoran Hafalan (Ziyadah & Murojaah Sabaqi)',
            'murojaah' => 'Laporan Murojaah Harian Mandiri',
            default => 'Laporan Akademik Pesantren',
        };

        $pdf = Pdf::loadView('admin.laporan.pdf', [
            'laporan' => $laporan,
            'title' => $title,
            'records' => $records,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("laporan-{$laporan}.pdf");
    }

    /** Validasi filter laporan; filter berbentuk array/teks acak sebelumnya memicu error 500. */
    protected function validateFilters(Request $request): void
    {
        $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'dari_tanggal' => ['nullable', 'date'],
            'sampai_tanggal' => ['nullable', 'date', 'after_or_equal:dari_tanggal'],
            'ustadz_id' => ['nullable', 'integer'],
            'nis' => ['nullable', 'string', 'max:50'],
            'santri_id' => ['nullable', 'integer'],
            'kegiatan_pondok_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:hadir,izin,sakit,alpha'],
            'tingkatan' => ['nullable', 'in:tsanawiyah,aliyah,takhassus,mahasiswa'],
            'laporan' => ['nullable', 'in:presensi-ustadz,presensi-santri,hafalan,murojaah'],
            'format' => ['nullable', 'in:pdf,excel'],
            'jenis' => ['nullable', 'in:ziyadah,murojaah_sabaqi'],
        ]);
    }

    protected function getPresensiUstadzQuery(Request $request)
    {
        $query = PresensiKegiatan::with(['ustadz', 'kegiatanPondok'])->latest('tanggal')->latest('id');
        $this->applyDateRange($query, 'tanggal', $request);

        if ($request->filled('ustadz_id')) {
            $query->where('ustadz_id', $request->ustadz_id);
        }
        if ($request->filled('kegiatan_pondok_id')) {
            $query->where('kegiatan_pondok_id', $request->kegiatan_pondok_id);
        }
        if ($request->filled('bulan')) {
            $this->applyMonthFilter($query, 'tanggal', $request->bulan);
        }

        return $query;
    }

    protected function getPresensiSantriQuery(Request $request)
    {
        $query = PresensiSantri::with(['santri', 'presensiKegiatan.kegiatanPondok', 'presensiKegiatan.ustadz'])
            ->orderByDesc(PresensiKegiatan::query()
                ->select('tanggal')
                ->whereColumn('presensi_kegiatan.id', 'presensi_santri.presensi_kegiatan_id')
                ->limit(1))
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('tingkatan')) {
            $query->whereHas('santri', function ($q) use ($request) {
                $q->where('tingkatan', $request->tingkatan);
            });
        }
        $this->applySantriFilter($query, $request);
        if ($request->filled('kegiatan_pondok_id')) {
            $query->whereHas('presensiKegiatan', function ($q) use ($request) {
                $q->where('kegiatan_pondok_id', $request->kegiatan_pondok_id);
            });
        }
        if ($request->filled('bulan')) {
            $query->whereHas('presensiKegiatan', function ($q) use ($request) {
                $this->applyMonthFilter($q, 'tanggal', $request->bulan);
            });
        }
        if ($request->filled('dari_tanggal') || $request->filled('sampai_tanggal')) {
            $query->whereHas('presensiKegiatan', function ($q) use ($request) {
                $this->applyDateRange($q, 'tanggal', $request);
            });
        }

        return $query;
    }

    protected function getHafalanQuery(Request $request)
    {
        $query = SetoranHafalan::with(['santri', 'ustadz', 'presensiKegiatan.kegiatanPondok'])->latest('tanggal')->latest('id');
        $this->applyDateRange($query, 'tanggal', $request);
        $query->when($request->filled('jenis'), fn ($q) => $q->where('jenis', $request->jenis));

        $this->applySantriFilter($query, $request);
        if ($request->filled('ustadz_id')) {
            $query->where('ustadz_id', $request->ustadz_id);
        }
        if ($request->filled('tingkatan')) {
            $query->whereHas('santri', function ($q) use ($request) {
                $q->where('tingkatan', $request->tingkatan);
            });
        }
        if ($request->filled('bulan')) {
            $this->applyMonthFilter($query, 'tanggal', $request->bulan);
        }

        return $query;
    }

    protected function getMurojaahQuery(Request $request)
    {
        $query = Murojaah::with(['santri', 'ustadz'])->latest('tanggal')->latest('id');
        $this->applyDateRange($query, 'tanggal', $request);

        $this->applySantriFilter($query, $request);
        if ($request->filled('ustadz_id')) {
            $query->where('ustadz_id', $request->ustadz_id);
        }
        if ($request->filled('tingkatan')) {
            $query->whereHas('santri', function ($q) use ($request) {
                $q->where('tingkatan', $request->tingkatan);
            });
        }
        if ($request->filled('bulan')) {
            $this->applyMonthFilter($query, 'tanggal', $request->bulan);
        }

        return $query;
    }

    protected function applyMonthFilter(Builder $query, string $column, string $bulan): void
    {
        $month = Carbon::createFromFormat('Y-m', $bulan);
        $query->whereBetween($column, [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
    }

    protected function applySantriFilter(Builder $query, Request $request): void
    {
        if ($request->filled('nis')) {
            $nis = $request->input('nis');
            $query->whereHas('santri', fn ($santriQuery) => $santriQuery->where('nis', 'like', "%{$nis}%"));
        } elseif ($request->filled('santri_id')) {
            $query->where('santri_id', $request->santri_id);
        }
    }

    protected function applyDateRange(Builder $query, string $column, Request $request): void
    {
        if ($request->filled('dari_tanggal')) {
            $query->whereDate($column, '>=', $request->input('dari_tanggal'));
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate($column, '<=', $request->input('sampai_tanggal'));
        }
    }

    protected function getFilteredQuery(string $type, Request $request): ?Builder
    {
        return match ($type) {
            'presensi-ustadz' => $this->getPresensiUstadzQuery($request),
            'presensi-santri' => $this->getPresensiSantriQuery($request),
            'hafalan' => $this->getHafalanQuery($request),
            'murojaah' => $this->getMurojaahQuery($request),
            default => null,
        };
    }
}
