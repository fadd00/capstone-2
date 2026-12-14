<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\KegiatanPondok;
use App\Models\Murojaah;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Models\Santri;
use App\Models\SetoranHafalan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Feature 41: Dashboard Wali Murid (F41)
 *
 * Source: dokum-cp1 §5.4 Q-WAL-01, Build Plan §10.1
 * Minimum 5 test methods covering:
 * - Viewing wali murid dashboard
 * - Displaying enrolled children and summary statistics (setoran/murojaah)
 * - Strict multi-tenant isolation (cannot see other parents' children)
 * - Displaying multiple children under the same guardian
 * - Graceful handling when no children are currently linked
 * - Role-based authorization guard (403 for non-wali)
 */
class F41_WaliMuridDashboardTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_wali_murid_can_access_dashboard(): void
    {
        $wali = $this->createWaliMurid();

        $response = $this->actingAs($wali)->get(route('wali-murid.dashboard'));

        $response->assertOk();
    }

    public function test_dashboard_displays_wali_children_and_hafalan_progress(): void
    {
        $wali = $this->createWaliMurid(['name' => 'Bapak Sulaiman']);
        $ustadz = $this->createUstadz();

        $santri = Santri::create([
            'nama' => 'Muhammad Hafizh',
            'nis' => '2026090',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
            'wali_murid_id' => $wali->id,
        ]);

        SetoranHafalan::create([
            'santri_id' => $santri->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-11-12',
            'juz' => 30,
            'surat' => 'An-Naba',
            'ayat' => '1-40',
            'nilai' => 95.00,
            'status_selesai' => 1,
        ]);

        $response = $this->actingAs($wali)->get(route('wali-murid.dashboard'));

        $response->assertOk();
        $response->assertSee('Muhammad Hafizh');
        $response->assertSee('An-Naba');
    }

    public function test_strict_isolation_prevents_viewing_other_parents_children(): void
    {
        $waliSelf = $this->createWaliMurid(['name' => 'Wali Pertama']);
        $waliOther = $this->createWaliMurid(['name' => 'Wali Kedua']);

        $santriSelf = Santri::create([
            'nama' => 'Anak Kandungku',
            'nis' => '2026091',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
            'wali_murid_id' => $waliSelf->id,
        ]);

        $santriOther = Santri::create([
            'nama' => 'Anak Orang Lain',
            'nis' => '2026092',
            'tingkatan' => 'aliyah',
            'kelas' => '10',
            'wali_murid_id' => $waliOther->id,
        ]);

        $response = $this->actingAs($waliSelf)->get(route('wali-murid.dashboard'));

        $response->assertOk();
        $response->assertSee('Anak Kandungku');
        $response->assertDontSee('Anak Orang Lain');
    }

    public function test_dashboard_displays_multiple_children_under_same_guardian(): void
    {
        $wali = $this->createWaliMurid();

        $anak1 = Santri::create([
            'nama' => 'Anak Pertama',
            'nis' => '2026093',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
            'wali_murid_id' => $wali->id,
        ]);

        $anak2 = Santri::create([
            'nama' => 'Anak Kedua',
            'nis' => '2026094',
            'tingkatan' => 'aliyah',
            'kelas' => '10',
            'wali_murid_id' => $wali->id,
        ]);

        $response = $this->actingAs($wali)->get(route('wali-murid.dashboard'));

        $response->assertOk();
        $response->assertSee('Anak Pertama');
        $response->assertSee('Anak Kedua');
        $response->assertDontSee('Semua Anak');
        $response->assertDontSee('Semua Santri');
    }

    public function test_dashboard_handles_empty_children_list_gracefully(): void
    {
        $waliTanpaAnak = $this->createWaliMurid();

        $response = $this->actingAs($waliTanpaAnak)->get(route('wali-murid.dashboard'));

        $response->assertOk();
    }

    public function test_non_wali_roles_cannot_access_wali_dashboard(): void
    {
        $ustadz = $this->createUstadz();
        $calon = $this->createCalonSantri();

        $this->actingAs($ustadz)->get(route('wali-murid.dashboard'))->assertForbidden();
        $this->actingAs($calon)->get(route('wali-murid.dashboard'))->assertForbidden();
    }

    public function test_wali_dashboard_has_no_sidebar_keeps_profile_dropdown_and_links_to_subpages(): void
    {
        $wali = $this->createWaliMurid();

        $response = $this->actingAs($wali)->get(route('wali-murid.dashboard'));

        $response->assertOk();
        $response->assertDontSee('id="app-sidebar"', false);
        $response->assertDontSee('id="sidebar-open-btn"', false);
        $response->assertSee('id="user-account-menu"', false);
        $response->assertSee('Perkembangan Harian (Hari Ini)');
        $response->assertSee('Laporan Mingguan Tahfidz');
        $response->assertSee('Riwayat Kehadiran Santri');
        $response->assertSee(route('wali-murid.laporan-mingguan.index'), false);
        $response->assertSee(route('wali-murid.riwayat-kegiatan.index'), false);
    }

    public function test_wali_dashboard_shows_today_recap_for_hafalan_murojaah_and_attendance(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:00:00', 'Asia/Jakarta'));

        $wali = $this->createWaliMurid();
        $ustadz = $this->createUstadz(['name' => 'Ustadz Fauzan']);
        $santri = Santri::create([
            'nama' => 'Ahmad Zaki',
            'nis' => '2026095',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
            'wali_murid_id' => $wali->id,
        ]);

        SetoranHafalan::create([
            'santri_id' => $santri->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-12-14',
            'juz' => 30,
            'surat' => 'An-Naba',
            'ayat' => '1-20',
            'nilai' => 92,
            'status_selesai' => 1,
        ]);

        SetoranHafalan::create([
            'santri_id' => $santri->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-12-13',
            'juz' => 1,
            'surat' => 'Al-Fatihah',
            'ayat' => '1-7',
            'nilai' => 90,
            'status_selesai' => 1,
        ]);

        Murojaah::create([
            'santri_id' => $santri->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-12-14',
            'juz' => 29,
            'surat' => 'Al-Mulk',
            'ayat' => '1-30',
            'nilai' => 95,
            'status_selesai' => 1,
        ]);

        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Tahfidz Shubuh',
            'tingkatan' => 'tsanawiyah',
        ]);
        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-12-14',
            'hari' => 'Senin',
            'jam_mulai' => '05:00:00',
            'status' => 'valid',
        ]);
        PresensiSantri::create([
            'presensi_kegiatan_id' => $session->id,
            'santri_id' => $santri->id,
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($wali)->get(route('wali-murid.dashboard'));

        $response->assertOk();
        $response->assertSee('1 Setoran');
        $response->assertSee('1 Murojaah');
        $response->assertSee('1 Hadir');
        $response->assertSee('An-Naba');
        $response->assertSee('Al-Mulk');
        $response->assertSee('Tahfidz Shubuh');
        $response->assertDontSee('Al-Fatihah');
    }

    public function test_wali_dashboard_switches_child_orders_ringkasan_before_daily_and_blocks_idor(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:00:00', 'Asia/Jakarta'));

        $wali = $this->createWaliMurid();
        $otherWali = $this->createWaliMurid();
        $ustadz = $this->createUstadz();

        $child1 = Santri::create([
            'nama' => 'Anak Satu',
            'nis' => '2026096',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
            'wali_murid_id' => $wali->id,
        ]);
        $child2 = Santri::create([
            'nama' => 'Anak Dua',
            'nis' => '2026097',
            'tingkatan' => 'aliyah',
            'kelas' => '10',
            'wali_murid_id' => $wali->id,
        ]);
        $otherChild = Santri::create([
            'nama' => 'Anak Orang Lain',
            'nis' => '2026098',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '8',
            'wali_murid_id' => $otherWali->id,
        ]);

        SetoranHafalan::create([
            'santri_id' => $child1->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-12-14',
            'juz' => 30,
            'surat' => 'An-Nas',
            'ayat' => '1-6',
            'nilai' => 90,
        ]);
        SetoranHafalan::create([
            'santri_id' => $child2->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-12-14',
            'juz' => 30,
            'surat' => 'Al-Ikhlas',
            'ayat' => '1-4',
            'nilai' => 92,
        ]);

        $defaultView = $this->actingAs($wali)->get(route('wali-murid.dashboard'));
        $defaultView->assertOk();
        $defaultView->assertSeeInOrder([
            'Pilih Santri:',
            'Ringkasan Perkembangan Santri',
            'Laporan Mingguan Tahfidz',
            'Riwayat Kehadiran Santri',
            'Perkembangan Harian (Hari Ini)',
        ]);
        $defaultView->assertDontSee('Semua Anak');
        $defaultView->assertDontSee('Semua Santri');
        $defaultView->assertSee('Al-Ikhlas');
        $defaultView->assertDontSee('An-Nas');

        $switched = $this->actingAs($wali)->get(route('wali-murid.dashboard', ['santri_id' => $child1->id]));
        $switched->assertOk();
        $switched->assertSee('An-Nas');
        $switched->assertDontSee('Al-Ikhlas');

        $this->actingAs($wali)->get(route('wali-murid.dashboard', ['santri_id' => $otherChild->id]))
            ->assertForbidden();
    }
}
