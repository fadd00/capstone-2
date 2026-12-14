<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\PresensiSantri;
use App\Models\Santri;
use App\Models\SetoranHafalan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Feature 36: Setoran Hafalan per sesi tahfidz.
 * Alur: presensi tahfidz ustadz -> absen santri -> setoran (ziyadah / murojaah sabaqi)
 * hanya untuk santri yang hadir, nilai A/B/C.
 */
class F36_SetoranHafalanBaruTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    private function payload(int $sesiId, int $santriId, array $override = []): array
    {
        return array_merge([
            'presensi_kegiatan_id' => $sesiId,
            'santri_id' => $santriId,
            'jenis' => 'ziyadah',
            'surat' => 'An-Naba',
            'ayat_mulai' => 1,
            'ayat_selesai' => 20,
            'nilai' => 'A',
            'catatan' => 'Makhraj sudah baik',
        ], $override);
    }

    public function test_create_form_lists_sessions_and_only_present_santri(): void
    {
        $ustadz = $this->createUstadz();
        $hadir = Santri::create(['nama' => 'Santri Hadir', 'nis' => '2026048', 'tingkatan' => 'aliyah']);
        $izin = Santri::create(['nama' => 'Santri Izin', 'nis' => '2026049', 'tingkatan' => 'aliyah']);
        $sesi = $this->createSesiTahfidz($ustadz, [$hadir]);
        PresensiSantri::create(['presensi_kegiatan_id' => $sesi->id, 'santri_id' => $izin->id, 'status' => 'izin']);

        $this->actingAs($ustadz)->get(route('ustadz.setoran-hafalan.index'))->assertOk();
        $this->get(route('ustadz.setoran-hafalan.create'))->assertOk()
            ->assertSeeInOrder(['Tahfidz Pagi', '1 santri hadir', 'Pilih sesi', 'Tahfidz Dhuha', 'Belum presensi', 'Presensi dulu', 'Tahfidz Sore', 'Tahfidz Malam'])
            ->assertDontSee('Santri Hadir');

        $this->get(route('ustadz.setoran-hafalan.create', ['sesi' => $sesi->id]))->assertOk()
            ->assertViewHas('santris', fn ($santris) => $santris->pluck('id')->all() === [$hadir->id])
            ->assertSee('Santri Hadir')->assertDontSee('Santri Izin')
            ->assertSee('Belum ada setoran')
            ->assertDontSee('114. An-Nas');

        $this->get(route('ustadz.setoran-hafalan.create', ['sesi' => $sesi->id, 'santri' => $hadir->id]))->assertOk()
            ->assertSee('Setoran terakhir per jenis')->assertSee('Belum ada setoran untuk santri ini.')
            ->assertSee('Murojaah Sabaqi')->assertSee('114. An-Nas');
        $this->get(route('ustadz.setoran-hafalan.create', ['sesi' => $sesi->id, 'santri' => $izin->id]))->assertOk()
            ->assertViewHas('santri', null)->assertDontSee('114. An-Nas');
    }

    public function test_session_without_attendance_asks_to_absen_first(): void
    {
        $ustadz = $this->createUstadz();
        $sesi = $this->createSesiTahfidz($ustadz);

        $this->actingAs($ustadz)->get(route('ustadz.setoran-hafalan.create'))
            ->assertSee('Absen santri dulu')
            ->assertSee(route('ustadz.presensi-santri.create', $sesi->id), false);
    }

    public function test_ustadz_records_ziyadah_and_murojaah_sabaqi(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create(['nama' => 'Muhammad Hafizh', 'nis' => '2026050', 'tingkatan' => 'tsanawiyah', 'kelas' => '7']);
        $sesi = $this->createSesiTahfidz($ustadz, [$santri], '2026-12-10');
        $this->travelTo('2026-12-12 08:00:00');

        $this->actingAs($ustadz)->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('ustadz.setoran-hafalan.create', ['sesi' => $sesi->id, 'santri' => $santri->id]));
        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id, ['jenis' => 'murojaah_sabaqi', 'surat' => 'Al-Mulk', 'ayat_mulai' => 1, 'ayat_selesai' => 30, 'nilai' => 'B']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('setoran_hafalan', ['santri_id' => $santri->id, 'presensi_kegiatan_id' => $sesi->id, 'jenis' => 'ziyadah', 'juz' => 30, 'ayat' => '1-20', 'nilai' => 'A']);
        $this->assertDatabaseHas('setoran_hafalan', ['jenis' => 'murojaah_sabaqi', 'surat' => 'Al-Mulk', 'juz' => 29, 'nilai' => 'B']);
        $this->assertSame('2026-12-10', SetoranHafalan::first()->tanggal->toDateString(), 'Tanggal setoran mengikuti tanggal sesi.');

        // Menu Setoran: tabel pertemuan (tanggal, sesi/jenis, detail); detail berisi daftar setoran.
        $this->get(route('ustadz.setoran-hafalan.index'))->assertOk()
            ->assertSeeInOrder(['10/12/2026', 'Tahfidz Pagi', '1 Ziyadah · 1 Murojaah Sabaqi', 'Detail'])
            ->assertSee(route('ustadz.setoran-hafalan.index', ['sesi' => $sesi->id]), false)
            ->assertDontSee('Muhammad Hafizh');
        $this->get(route('ustadz.setoran-hafalan.index', ['sesi' => $sesi->id]))->assertOk()
            ->assertSee('Tahfidz Pagi — ')->assertSee('Muhammad Hafizh')->assertSee('Al-Mulk (Juz 29, Ayat 1-30)')->assertSee('Kembali');
        $this->actingAs($this->createUstadz())->get(route('ustadz.setoran-hafalan.index', ['sesi' => $sesi->id]))->assertNotFound();
        $this->actingAs($ustadz);

        // Riwayat terakhir tampil untuk memudahkan pencatatan berikutnya.
        $this->get(route('ustadz.setoran-hafalan.create', ['sesi' => $sesi->id]))
            ->assertSee('Terakhir: Murojaah Sabaqi · Al-Mulk 1-30 · Nilai B · 10/12/2026');
        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id, ['surat' => 'An-Nas', 'ayat_mulai' => 1, 'ayat_selesai' => 6, 'catatan' => 'Lanjut']))
            ->assertSessionHasNoErrors();
        $this->get(route('ustadz.setoran-hafalan.create', ['sesi' => $sesi->id, 'santri' => $santri->id]))
            ->assertViewHas('riwayat', fn ($r) => $r->pluck('surat')->all() === ['An-Nas', 'Al-Mulk'])
            ->assertSeeInOrder(['Setoran terakhir per jenis', 'Ziyadah', 'An-Nas : 1-6', 'Murojaah Sabaqi', 'Al-Mulk : 1-30', 'Simpan Setoran'])
            ->assertDontSee('An-Naba : 1-20');
    }

    public function test_santri_not_present_or_foreign_session_is_rejected(): void
    {
        $ustadz = $this->createUstadz();
        $lain = $this->createUstadz();
        $hadir = Santri::create(['nama' => 'Santri Hadir', 'nis' => '2026051', 'tingkatan' => 'takhassus']);
        $absen = Santri::create(['nama' => 'Santri Absen', 'nis' => '2026052', 'tingkatan' => 'takhassus']);
        $sesi = $this->createSesiTahfidz($ustadz, [$hadir]);
        $sesiLain = $this->createSesiTahfidz($lain, [$hadir]);

        $this->actingAs($ustadz)->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $absen->id))
            ->assertSessionHasErrors(['santri_id' => 'Santri harus diabsen hadir pada sesi tahfidz ini.']);
        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesiLain->id, $hadir->id))->assertNotFound();

        $sesi->update(['status' => 'invalid']);
        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $hadir->id))->assertNotFound();

        $this->assertDatabaseCount('setoran_hafalan', 0);
    }

    public function test_session_older_than_seven_days_is_closed(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create(['nama' => 'Santri Lama', 'nis' => '2026053', 'tingkatan' => 'aliyah']);
        $sesi = $this->createSesiTahfidz($ustadz, [$santri], today()->subDays(7)->toDateString());

        $this->actingAs($ustadz)->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id))->assertNotFound();
        $this->get(route('ustadz.setoran-hafalan.create'))->assertViewHas('sesiLalu', fn ($s) => $s->isEmpty())->assertDontSee('santri hadir');
    }

    public function test_validation_for_nilai_jenis_and_ayat(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create(['nama' => 'Santri Uji', 'nis' => '2026054', 'tingkatan' => 'tsanawiyah']);
        $sesi = $this->createSesiTahfidz($ustadz, [$santri]);
        $this->actingAs($ustadz);

        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id, ['nilai' => '90']))
            ->assertSessionHasErrors(['nilai' => 'Nilai hanya A, B, atau C.']);
        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id, ['nilai' => 'D', 'jenis' => 'tilawah']))
            ->assertSessionHasErrors(['nilai', 'jenis']);
        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id, ['surat' => 'Al-Fatihah', 'ayat_mulai' => 1, 'ayat_selesai' => 8]))
            ->assertSessionHasErrors(['ayat_selesai' => 'Surat Al-Fatihah hanya memiliki 7 ayat.']);
        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id, ['ayat_mulai' => 10, 'ayat_selesai' => 5]))
            ->assertSessionHasErrors(['ayat_selesai']);
        $this->post(route('ustadz.setoran-hafalan.store'), $this->payload($sesi->id, $santri->id, ['surat' => ' ', 'ayat_mulai' => '']))
            ->assertSessionHasErrors(['surat', 'ayat_mulai']);

        $this->assertDatabaseCount('setoran_hafalan', 0);
    }

    public function test_ustadz_views_own_setoran_detail_only(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create(['nama' => 'Santri Detail', 'nis' => '2026055', 'tingkatan' => 'tsanawiyah']);
        $setoran = $this->createSetoran($ustadz, $santri, ['surat' => 'Al-Mulk', 'jenis' => 'murojaah_sabaqi', 'nilai' => 'C']);

        $this->actingAs($ustadz)->get(route('ustadz.setoran-hafalan.show', $setoran->id))
            ->assertOk()->assertSee('Al-Mulk')->assertSee('Murojaah Sabaqi')->assertSee('Tahfidz Pagi');
        $this->actingAs($this->createUstadz())->get(route('ustadz.setoran-hafalan.show', $setoran->id))->assertNotFound();
    }

    public function test_non_ustadz_cannot_manage_setoran_hafalan(): void
    {
        $wali = $this->createWaliMurid();

        $this->actingAs($wali)->get(route('ustadz.setoran-hafalan.index'))->assertForbidden();
        $this->actingAs($wali)->post(route('ustadz.setoran-hafalan.store'), ['santri_id' => 1])->assertForbidden();
    }
}
