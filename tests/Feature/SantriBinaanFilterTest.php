<?php

namespace Tests\Feature;

use App\Models\Santri;
use Database\Seeders\RoleSeeder;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

class SantriBinaanFilterTest extends TestCase
{
    use CreatesTestUsers;

    public function test_pilih_ustadz_lalu_filter_cari_dan_urut(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz(['name' => 'Ustadz Hasan']);
        $lain = $this->createUstadz(['name' => 'Ustadz Lain']);
        $zaid = Santri::create(['nama' => 'Zaid', 'nis' => '2026001', 'tingkatan' => 'takhassus']);
        $ahmad = Santri::create(['nama' => 'Ahmad', 'nis' => '2026009', 'tingkatan' => 'aliyah']);
        $bilal = Santri::create(['nama' => 'Bilal', 'nis' => '2026005', 'tingkatan' => 'aliyah']);
        $ustadz->santriBinaan()->attach($zaid->id);
        $lain->santriBinaan()->attach($bilal->id);
        $url = fn (array $q = []) => route('admin.santri-binaan.index', ['ustadz' => $ustadz->id] + $q);

        $this->actingAs($admin)->get(route('admin.santri-binaan.index'))->assertOk()
            ->assertSee('Ustadz Hasan (1 santri binaan)')->assertSee('id="pilih-ustadz" data-auto-submit', false)->assertViewHas('santriList', fn ($l) => $l->isEmpty());

        $ids = fn ($q) => fn ($l) => $l->pluck('id')->all() === $q;
        $this->get($url())->assertViewHas('santriList', $ids([$ahmad->id, $zaid->id, $bilal->id]))
            ->assertSee('Dibina Ustadz Lain');
        $this->get($url(['urut' => 'nis']))->assertViewHas('santriList', $ids([$zaid->id, $ahmad->id, $bilal->id]));
        $this->get($url(['tampil' => 'binaan']))->assertViewHas('santriList', $ids([$zaid->id]));
        $this->get($url(['tampil' => 'bukan']))->assertViewHas('santriList', $ids([$ahmad->id]));
        $this->get($url(['cari' => '009']))->assertViewHas('santriList', $ids([$ahmad->id]));
        $this->get($url(['tingkatan' => 'takhassus']))->assertViewHas('santriList', $ids([$zaid->id]));
        $this->get($url(['tingkatan' => 'aliyah', 'urut' => 'nis']))->assertViewHas('santriList', $ids([$ahmad->id, $bilal->id]));
        $this->get($url(['tingkatan' => 'smp']))->assertSessionHasErrors('tingkatan');
        $this->get($url(['cari' => 'bil']))->assertViewHas('santriList', $ids([$bilal->id]));
    }

    public function test_simpan_daftar_terfilter_tidak_menghapus_yang_tersembunyi_dan_santri_ustadz_lain_ditolak(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $lain = $this->createUstadz(['name' => 'Ustadz Lain']);
        [$a, $b, $c] = collect(['Ahmad', 'Bakr', 'Umar'])->map(fn ($n, $i) => Santri::create(['nama' => $n, 'nis' => '20260'.$i, 'tingkatan' => 'aliyah']))->all();
        $ustadz->santriBinaan()->attach([$a->id, $b->id]);
        $lain->santriBinaan()->attach($c->id);
        $update = route('admin.santri-binaan.update', $ustadz->id);

        // Hanya Bakr yang tampil dan dicentang dihapus; Ahmad (tersembunyi) tetap.
        $this->actingAs($admin)->put($update, ['visible_ids' => [$b->id]])->assertSessionHasNoErrors();
        $this->assertSame([$a->id], $ustadz->santriBinaan()->pluck('santri.id')->all());

        $this->put($update, ['visible_ids' => [$c->id], 'santri_ids' => [$c->id]])
            ->assertSessionHasErrors(['santri_ids' => 'Santri sudah dibina ustadz lain: Umar (Ustadz Lain).']);
        $this->put($update, ['santri_ids' => [$a->id, $c->id]])->assertSessionHasErrors('santri_ids');
        $this->assertSame([$a->id], $ustadz->santriBinaan()->pluck('santri.id')->all());
        $this->assertSame([$c->id], $lain->santriBinaan()->pluck('santri.id')->all());
    }
}
