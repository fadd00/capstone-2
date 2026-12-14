<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\Santri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/** Feature 37: Murojaah harian mandiri (tanggal + jumlah juz) untuk santri binaan. */
class F37_MurojaahHafalanTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    public function test_ustadz_records_murojaah_mandiri_for_santri_binaan(): void
    {
        $ustadz = $this->createUstadz();
        $binaan = Santri::create(['nama' => 'Santri Binaan', 'nis' => '2026060', 'tingkatan' => 'aliyah']);
        $lain = Santri::create(['nama' => 'Santri Lain', 'nis' => '2026061', 'tingkatan' => 'aliyah']);
        $ustadz->santriBinaan()->attach($binaan->id);

        $this->actingAs($ustadz)->get(route('ustadz.murojaah.create'))->assertOk()
            ->assertSee('Santri Binaan')->assertDontSee('Santri Lain')->assertSee('Jumlah Juz');

        $this->post(route('ustadz.murojaah.store'), ['santri_id' => $binaan->id, 'tanggal' => today()->toDateString(), 'jumlah_juz' => 3])
            ->assertSessionHasNoErrors()->assertRedirect(route('ustadz.murojaah.index'));
        $this->assertDatabaseHas('murojaah', ['santri_id' => $binaan->id, 'ustadz_id' => $ustadz->id, 'jumlah_juz' => 3]);

        $this->get(route('ustadz.murojaah.index'))->assertOk()->assertSee('3 juz');
    }

    public function test_validation_rejects_bad_input(): void
    {
        $ustadz = $this->createUstadz();
        $binaan = Santri::create(['nama' => 'Santri Binaan', 'nis' => '2026062', 'tingkatan' => 'aliyah']);
        $lain = Santri::create(['nama' => 'Santri Lain', 'nis' => '2026063', 'tingkatan' => 'aliyah']);
        $ustadz->santriBinaan()->attach($binaan->id);
        $this->actingAs($ustadz);

        $this->post(route('ustadz.murojaah.store'), ['santri_id' => $lain->id, 'tanggal' => today()->toDateString(), 'jumlah_juz' => 1])
            ->assertSessionHasErrors(['santri_id' => 'Pilih santri binaan Anda.']);
        $this->post(route('ustadz.murojaah.store'), ['santri_id' => $binaan->id, 'tanggal' => today()->addDay()->toDateString(), 'jumlah_juz' => 0])
            ->assertSessionHasErrors(['tanggal', 'jumlah_juz']);
        $this->post(route('ustadz.murojaah.store'), ['santri_id' => $binaan->id, 'tanggal' => today()->toDateString(), 'jumlah_juz' => 31])
            ->assertSessionHasErrors(['jumlah_juz']);
        $this->post(route('ustadz.murojaah.store'), ['santri_id' => $binaan->id, 'tanggal' => today()->toDateString(), 'jumlah_juz' => 30])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('murojaah', 1);
    }

    public function test_index_only_lists_own_records_and_non_ustadz_forbidden(): void
    {
        $ustadz = $this->createUstadz();
        $santri = Santri::create(['nama' => 'Santri Orang Lain', 'nis' => '2026064', 'tingkatan' => 'aliyah']);
        $this->createMurojaah($this->createUstadz(), $santri);

        $this->actingAs($ustadz)->get(route('ustadz.murojaah.index'))->assertOk()->assertDontSee('Santri Orang Lain');
        $this->actingAs($this->createWaliMurid())->get(route('ustadz.murojaah.index'))->assertForbidden();
    }
}
