<?php

namespace App\Http\Controllers\WaliMurid;

use App\Http\Controllers\Controller;
use App\Models\Murojaah;
use App\Models\PresensiSantri;
use App\Models\Santri;
use App\Models\SetoranHafalan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliMuridDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'santri_id' => ['nullable', 'integer'],
        ]);

        // shortcut: eager-loads full child history for latest card summaries; switch to latestOfMany/subquery if a santri exceeds thousands of rows.
        $children = Santri::where('wali_murid_id', auth()->id())
            ->with([
                'setoranHafalan' => fn ($q) => $q->with(['ustadz', 'presensiKegiatan.kegiatanPondok'])->latest('tanggal')->latest('id'),
                'murojaah' => fn ($q) => $q->with('ustadz')->latest('tanggal')->latest('id'),
                'presensiSantri' => fn ($q) => $q->with(['presensiKegiatan.kegiatanPondok'])->latest('id'),
            ])
            ->orderBy('nama')
            ->get();

        $mySantriIds = $children->pluck('id')->all();
        $selectedChild = $children->first();

        if ($request->filled('santri_id')) {
            $santriId = (int) $validated['santri_id'];
            if (! in_array($santriId, $mySantriIds, true)) {
                abort(403, 'Anda hanya dapat melihat data santri yang terhubung dengan akun wali murid Anda.');
            }

            $selectedChild = $children->firstWhere('id', $santriId);
        }

        $today = now()->toDateString();
        $todayLabel = now()->locale('id')->translatedFormat('l, d F Y');

        if (! $selectedChild) {
            $todaySetoran = collect();
            $todayMurojaah = collect();
            $todayPresensi = collect();
        } else {
            $todaySetoran = SetoranHafalan::with(['santri', 'ustadz', 'presensiKegiatan.kegiatanPondok'])
                ->where('santri_id', $selectedChild->id)
                ->whereDate('tanggal', $today)
                ->latest('id')
                ->get();

            $todayMurojaah = Murojaah::with(['santri', 'ustadz'])
                ->where('santri_id', $selectedChild->id)
                ->whereDate('tanggal', $today)
                ->latest('id')
                ->get();

            $todayPresensi = PresensiSantri::with(['santri', 'presensiKegiatan.kegiatanPondok', 'presensiKegiatan.ustadz'])
                ->where('santri_id', $selectedChild->id)
                ->whereHas('presensiKegiatan', fn ($q) => $q->whereDate('tanggal', $today))
                ->latest('id')
                ->get();
        }

        $todayAttendanceCounts = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
        foreach ($todayPresensi as $record) {
            $status = strtolower((string) $record->status);
            if (array_key_exists($status, $todayAttendanceCounts)) {
                $todayAttendanceCounts[$status]++;
            }
        }

        return view('wali.dashboard', compact(
            'children',
            'selectedChild',
            'todayLabel',
            'todaySetoran',
            'todayMurojaah',
            'todayPresensi',
            'todayAttendanceCounts'
        ));
    }
}
