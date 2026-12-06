<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\Murojaah;
use App\Models\Santri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Feature 37: Murojaah Hafalan (F37)
 *
 * Source: dokum-cp1 §5.3 Q-UST-05, Build Plan §9.2
 * Minimum 5 test methods covering:
 * - Viewing murojaah index and create forms
 * - Recording valid murojaah session for assigned santri and rejecting unassigned santri
 * - Validation on invalid juz range and missing fields
 * - Viewing murojaah detail
 * - Role-based authorization guard (403 for non-ustadz)
 */
class F37_MurojaahHafalanTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    public function test_ustadz_can_view_murojaah_index_and_create_form(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create([
            'nama' => 'Santri Aliyah',
            'nis' => '2026059',
            'tingkatan' => 'aliyah',
        ]);
        $ustadz->santriBinaan()->attach($santri->id);
        $unassigned = Santri::create([
            'nama' => 'Santri Bukan Binaan',
            'nis' => '2026058',
            'tingkatan' => 'aliyah',
        ]);

        $responseIndex = $this->actingAs($ustadz)->get(route('ustadz.murojaah.index'));
        $responseIndex->assertOk();

        $responseCreate = $this->actingAs($ustadz)->get(route('ustadz.murojaah.create'));
        $responseCreate->assertOk()
            ->assertViewHas('santris', fn ($santris) => $santris->contains('id', $santri->id))
            ->assertViewHas('santris', fn ($santris) => ! $santris->pluck('id')->contains($unassigned->id))
            ->assertDontSee($unassigned->nama)
            ->assertSee('id="select-santri-binaan"', false)
            ->assertDontSee('select-tingkatan')
            ->assertDontSee('filterSantriBinaan')
            ->assertSee('Santri Aliyah — ALIYAH (NIS: 2026059)')
            ->assertViewHas('surahList', function ($surahList) {
                return count($surahList) === 114
                    && $surahList[0] === 'Al-Fatihah'
                    && $surahList[77] === 'An-Naba'
                    && $surahList[113] === 'An-Nas';
            })
            ->assertSee('<option value="Al-Fatihah"', false)
            ->assertSee('1. Al-Fatihah')
            ->assertSee('<option value="An-Naba"', false)
            ->assertSee('78. An-Naba')
            ->assertSee('<option value="An-Nas"', false)
            ->assertSee('114. An-Nas');
    }

    public function test_ustadz_can_record_valid_murojaah_for_santri_binaan(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create([
            'nama' => 'Muhammad Hafizh',
            'nis' => '2026060',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
        ]);
        $ustadz->santriBinaan()->attach($santri->id);

        $payload = [
            'santri_id' => $santri->id,
            'tanggal' => '2026-11-12',
            'surat' => 'An-Nazi\'at',
            'ayat_mulai' => 1,
            'ayat_selesai' => 46,
            'nilai' => 95.00,
            'status_selesai' => 1,
        ];

        $response = $this->actingAs($ustadz)->post(route('ustadz.murojaah.store'), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('murojaah', [
            'santri_id' => $santri->id,
            'ustadz_id' => $ustadz->id,
            'juz' => 30,
            'surat' => 'An-Nazi\'at',
            'ayat' => '1-46',
            'nilai' => 95.00,
            'status_selesai' => 1,
        ]);
    }

    public function test_ustadz_cannot_record_murojaah_for_unassigned_santri(): void
    {
        $ustadz = $this->createUstadz();
        $unassignedSantri = Santri::create([
            'nama' => 'Santri Lain',
            'nis' => '2026061',
            'tingkatan' => 'aliyah',
        ]);

        $payload = [
            'santri_id' => $unassignedSantri->id,
            'tanggal' => '2026-11-12',
            'surat' => 'Abasa',
            'ayat_mulai' => 1,
            'ayat_selesai' => 42,
            'nilai' => 90.00,
        ];

        $response = $this->actingAs($ustadz)->post(route('ustadz.murojaah.store'), $payload);

        $response->assertSessionHasErrors(['santri_id']);
        $this->assertDatabaseMissing('murojaah', ['santri_id' => $unassignedSantri->id]);
    }

    public function test_murojaah_validation_fails_on_invalid_ayat_or_missing_surat(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create(['nama' => 'Santri Murojaah Test', 'nis' => '2026062', 'tingkatan' => 'tsanawiyah']);
        $ustadz->santriBinaan()->attach($santri->id);

        $response = $this->actingAs($ustadz)->post(route('ustadz.murojaah.store'), [
            'santri_id' => $santri->id,
            'tanggal' => '2026-11-12',
            'surat' => '',
            'ayat_mulai' => '',
        ]);

        $response->assertSessionHasErrors(['surat', 'ayat_mulai']);

        // An-Nas hanya 6 ayat
        $this->actingAs($ustadz)->post(route('ustadz.murojaah.store'), [
            'santri_id' => $santri->id,
            'tanggal' => '2026-11-12',
            'surat' => 'An-Nas',
            'ayat_mulai' => 7,
        ])->assertSessionHasErrors(['ayat_mulai']);

        $responseInvalidSurah = $this->actingAs($ustadz)->post(route('ustadz.murojaah.store'), [
            'santri_id' => $santri->id,
            'tanggal' => '2026-11-12',
            'surat' => 'Surat Tidak Valid',
            'ayat_mulai' => 1,
            'ayat_selesai' => 10,
        ]);

        $responseInvalidSurah->assertSessionHasErrors(['surat']);
    }

    public function test_ustadz_can_view_murojaah_detail(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create(['nama' => 'Santri Detail Murojaah', 'nis' => '2026063', 'tingkatan' => 'tsanawiyah']);
        $ustadz->santriBinaan()->attach($santri->id);

        $murojaah = Murojaah::create([
            'santri_id' => $santri->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-11-12',
            'juz' => 29,
            'surat' => 'Al-Qalam',
            'ayat' => '1-52',
            'nilai' => 94.00,
            'status_selesai' => 1,
        ]);

        $response = $this->actingAs($ustadz)->get(route('ustadz.murojaah.show', $murojaah->id));

        $response->assertOk();
        $response->assertSee('Al-Qalam');
        $response->assertSee('Santri Detail Murojaah');
    }

    public function test_non_ustadz_cannot_access_murojaah(): void
    {
        $wali = $this->createWaliMurid();
        $calon = $this->createCalonSantri();

        $this->actingAs($wali)->get(route('ustadz.murojaah.index'))->assertForbidden();
        $this->actingAs($calon)->get(route('ustadz.murojaah.index'))->assertForbidden();

        $this->actingAs($wali)->post(route('ustadz.murojaah.store'), [
            'santri_id' => 1,
            'juz' => 1,
        ])->assertForbidden();
    }
}
