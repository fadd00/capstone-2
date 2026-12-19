<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Feature 38: Laporan Presensi Ustadz Global (F38)
 *
 * Source: dokum-cp1 §5.2 Q-ADM-11, Build Plan §10.2
 * Minimum 5 test methods covering:
 * - Viewing global ustadz presensi report
 * - Filtering by ustadz and kegiatan
 * - Filtering by month / date range
 * - Exporting report to PDF
 * - Exporting report to Excel
 * - Role-based authorization guard (403 for non-admin)
 */
class F38_LaporanPresensiUstadzTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    public function test_admin_can_view_presensi_ustadz_report_page(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz(['name' => 'Ustadz Laporan Test']);
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Tahfidz Al-Qur\'an', 'tingkatan' => 'semua']);

        PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-11-12',
            'hari' => 'Kamis',
            'jam_mulai' => '05:30:00',
            'latitude' => -7.797068,
            'longitude' => 110.370529,
            'status' => 'valid',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.presensi-ustadz'));

        $response->assertOk();
        $response->assertSee('Ustadz Laporan Test');
        $response->assertSee('Tahfidz Al-Qur\'an');
    }

    public function test_admin_can_filter_report_by_ustadz_and_activity(): void
    {
        $admin = $this->createAdmin();
        $ustadz1 = $this->createUstadz(['name' => 'Ustadz Alpha']);
        $ustadz2 = $this->createUstadz(['name' => 'Ustadz Beta']);

        $kegiatan1 = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Alpha', 'tingkatan' => 'semua']);
        $kegiatan2 = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Beta', 'tingkatan' => 'semua']);

        PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan1->id,
            'ustadz_id' => $ustadz1->id,
            'tanggal' => '2026-11-12',
            'hari' => 'Kamis',
            'jam_mulai' => '05:30:00',
            'status' => 'valid',
        ]);
        PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan2->id,
            'ustadz_id' => $ustadz2->id,
            'tanggal' => '2026-11-12',
            'hari' => 'Kamis',
            'jam_mulai' => '06:30:00',
            'status' => 'valid',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.presensi-ustadz', [
            'ustadz_id' => $ustadz1->id,
            'kegiatan_pondok_id' => $kegiatan1->id,
        ]));

        $response->assertOk();
        $response->assertSee('Ustadz Alpha');
        $response->assertViewHas('presensiList', fn ($records) => $records->count() === 1
            && $records->first()->ustadz_id === $ustadz1->id
            && $records->first()->kegiatan_pondok_id === $kegiatan1->id);
    }

    public function test_admin_can_filter_report_by_month(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Tahfidz Rutin', 'tingkatan' => 'semua']);

        PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-11-05',
            'hari' => 'Kamis',
            'jam_mulai' => '05:30:00',
            'status' => 'valid',
        ]);
        PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-10-15',
            'hari' => 'Kamis',
            'jam_mulai' => '05:30:00',
            'status' => 'valid',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.presensi-ustadz', [
            'bulan' => '2026-11',
        ]));

        $response->assertOk();
        $response->assertSee('2026-11-05');
        $response->assertDontSee('2026-10-15');
    }

    public function test_date_range_filters_report_and_excel_export(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Tahfidz Rentang Tanggal', 'tingkatan' => 'semua']);
        foreach (['2026-10-31', '2026-11-15', '2026-12-01'] as $date) {
            PresensiKegiatan::create([
                'kegiatan_pondok_id' => $kegiatan->id,
                'ustadz_id' => $ustadz->id,
                'tanggal' => $date,
                'hari' => 'Kamis',
                'jam_mulai' => '05:30:00',
                'status' => 'valid',
            ]);
        }

        $filters = ['dari_tanggal' => '2026-11-01', 'sampai_tanggal' => '2026-11-30'];
        $this->actingAs($admin)
            ->get(route('admin.laporan.presensi-ustadz', $filters))
            ->assertOk()
            ->assertViewHas('presensiList', fn ($records) => $records->count() === 1
                && $records->first()->tanggal->toDateString() === '2026-11-15');

        $response = $this->get(route('admin.laporan.export', [
            ...$filters,
            'laporan' => 'presensi-ustadz',
            'format' => 'excel',
        ]))->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $response->getContent());
        try {
            $sheet = IOFactory::load($path)->getActiveSheet();
            $this->assertSame(2, $sheet->getHighestRow());
            $this->assertSame('2026-11-15', $sheet->getCell('A2')->getValue());
        } finally {
            unlink($path);
        }
    }

    public function test_admin_can_export_presensi_ustadz_report_to_pdf(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.laporan.export', [
            'laporan' => 'presensi-ustadz',
            'format' => 'pdf',
        ]));

        $this->assertTrue(
            $response->status() === 200 || $response->isRedirection(),
            'Expected successful PDF export trigger'
        );
    }

    public function test_admin_can_export_presensi_ustadz_report_to_excel(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.laporan.export', [
            'laporan' => 'presensi-ustadz',
            'format' => 'excel',
        ]));

        $this->assertTrue(
            $response->status() === 200 || $response->isRedirection(),
            'Expected successful Excel export trigger'
        );
    }

    public function test_non_admin_cannot_access_or_export_presensi_ustadz_report(): void
    {
        $ustadz = $this->createUstadz();
        $wali = $this->createWaliMurid();
        $calon = $this->createCalonSantri();

        $this->actingAs($ustadz)->get(route('admin.laporan.presensi-ustadz'))->assertForbidden();
        $this->actingAs($wali)->get(route('admin.laporan.presensi-ustadz'))->assertForbidden();
        $this->actingAs($calon)->get(route('admin.laporan.presensi-ustadz'))->assertForbidden();

        $this->actingAs($ustadz)->get(route('admin.laporan.export', [
            'laporan' => 'presensi-ustadz',
            'format' => 'pdf',
        ]))->assertForbidden();
    }

    public function test_report_paginates_results_displays_filter_errors_and_caps_pdf_export(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Tahfidz Bulk', 'tingkatan' => 'semua']);

        $this->actingAs($admin)
            ->followingRedirects()
            ->from(route('admin.laporan.presensi-ustadz'))
            ->get(route('admin.laporan.presensi-ustadz', [
                'dari_tanggal' => '2026-12-20',
                'sampai_tanggal' => '2026-12-10',
            ]))
            ->assertOk()
            ->assertSee('role="alert"', false);

        $now = now()->toDateTimeString();
        $rows = [];
        for ($i = 1; $i <= 1001; $i++) {
            $rows[] = [
                'kegiatan_pondok_id' => $kegiatan->id,
                'ustadz_id' => $ustadz->id,
                'slot_presensi' => $i,
                'tanggal' => '2026-12-19',
                'hari' => 'Sabtu',
                'jam_mulai' => '05:30:00',
                'status' => 'valid',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('presensi_kegiatan')->insert($chunk);
        }

        $this->actingAs($admin)
            ->get(route('admin.laporan.presensi-ustadz'))
            ->assertOk()
            ->assertViewHas('presensiList', fn ($records) => $records->count() === 50);

        $this->actingAs($admin)
            ->from(route('admin.laporan.presensi-ustadz'))
            ->get(route('admin.laporan.export', [
                'laporan' => 'presensi-ustadz',
                'format' => 'pdf',
            ]))
            ->assertSessionHasErrors('laporan');
    }
}
