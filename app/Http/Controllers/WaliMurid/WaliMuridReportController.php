<?php

namespace App\Http\Controllers\WaliMurid;

use App\Http\Controllers\Controller;
use App\Models\Murojaah;
use App\Models\PresensiSantri;
use App\Models\Santri;
use App\Models\SetoranHafalan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliMuridReportController extends Controller
{
    public function laporanMingguan(Request $request): View
    {
        [$children, $targetSantriIds, $selectedChild] = $this->resolveAllowedSantri($request);

        $startDate = $request->filled('tanggal_mulai')
            ? Carbon::parse($request->tanggal_mulai)->startOfDay()
            : now()->startOfWeek(Carbon::MONDAY)->startOfDay();

        $endDate = $request->filled('tanggal_selesai')
            ? Carbon::parse($request->tanggal_selesai)->endOfDay()
            : now()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $setoranList = SetoranHafalan::with(['santri', 'ustadz', 'presensiKegiatan.kegiatanPondok'])
            ->whereIn('santri_id', $targetSantriIds)
            ->whereDate('tanggal', '>=', $startDate->toDateString())
            ->whereDate('tanggal', '<=', $endDate->toDateString())
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $murojaahList = Murojaah::with(['santri', 'ustadz'])
            ->whereIn('santri_id', $targetSantriIds)
            ->whereDate('tanggal', '>=', $startDate->toDateString())
            ->whereDate('tanggal', '<=', $endDate->toDateString())
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('wali.laporan-mingguan', compact(
            'setoranList',
            'murojaahList',
            'children',
            'selectedChild',
            'startDate',
            'endDate'
        ));
    }

    public function riwayatKehadiran(Request $request): View
    {
        [$children, $targetSantriIds, $selectedChild] = $this->resolveAllowedSantri($request);
        $selectedBulan = $request->filled('bulan') ? (string) $request->bulan : null;

        $query = PresensiSantri::with(['santri', 'presensiKegiatan.kegiatanPondok', 'presensiKegiatan.ustadz'])
            ->whereIn('santri_id', $targetSantriIds);

        if ($selectedBulan) {
            $query->whereHas('presensiKegiatan', function ($q) use ($selectedBulan) {
                $q->where('tanggal', 'like', $selectedBulan.'%');
            });
        }

        $presensiList = $query->latest('id')->get();

        $attendanceCounts = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
        foreach ($presensiList as $record) {
            $status = strtolower((string) $record->status);
            if (array_key_exists($status, $attendanceCounts)) {
                $attendanceCounts[$status]++;
            }
        }

        return view('wali.riwayat-kegiatan', compact(
            'presensiList',
            'children',
            'selectedChild',
            'selectedBulan',
            'attendanceCounts'
        ));
    }

    private function resolveAllowedSantri(Request $request): array
    {
        $request->validate([
            'santri_id' => ['nullable', 'integer'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'bulan' => ['nullable', 'date_format:Y-m'],
        ]);

        $children = Santri::where('wali_murid_id', auth()->id())->orderBy('nama')->get();
        $mySantriIds = $children->pluck('id')->all();

        if ($request->filled('santri_id')) {
            $santriId = (int) $request->santri_id;
            if (! in_array($santriId, $mySantriIds, true)) {
                abort(403, 'Anda hanya dapat melihat data santri yang terhubung dengan akun wali murid Anda.');
            }

            return [$children, [$santriId], $children->firstWhere('id', $santriId)];
        }

        return [$children, $mySantriIds, null];
    }
}
