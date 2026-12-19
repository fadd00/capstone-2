<?php

namespace Tests\Feature;

use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_active_domain_tables_exist_and_legacy_ppdb_cms_tables_are_dropped(): void
    {
        $expectedTables = [
            // Academic tables (8)
            'users',
            'santri',
            'kegiatan_pondok',
            'ustadz_santri',
            'presensi_kegiatan',
            'presensi_santri',
            'setoran_hafalan',
            'murojaah',
            // Spatie tables
            'roles',
            'permissions',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Failed asserting that table [{$table}] exists."
            );
        }

        foreach ([
            'pendaftarans',
            'status_forms',
            'informasis',
            'kontaks',
            'statistiks',
            'carousels',
            'keunggulans',
        ] as $legacyTable) {
            $this->assertFalse(
                Schema::hasTable($legacyTable),
                "Failed asserting that legacy table [{$legacyTable}] was dropped."
            );
        }
    }

    public function test_santri_table_columns_and_nis_string_compatibility(): void
    {
        $this->assertTrue(Schema::hasColumns('santri', [
            'id', 'nama', 'nis', 'tingkatan', 'kelas', 'wali_murid_id', 'tanggal_lahir', 'created_at', 'updated_at',
        ]));

        $wali = User::create([
            'name' => 'Wali Test',
            'email' => 'wali_schema@test.com',
            'password' => Hash::make('password'),
        ]);

        $santri = Santri::create([
            'nama' => 'Santri Alphanumeric NIS',
            'nis' => '2026001',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
            'wali_murid_id' => $wali->id,
            'tanggal_lahir' => '2012-01-01',
        ]);

        $this->assertDatabaseHas('santri', [
            'id' => $santri->id,
            'nis' => '2026001',
        ]);

        // Assert duplicate NIS throws QueryException
        $this->expectException(QueryException::class);
        Santri::create([
            'nama' => 'Santri Duplicate NIS',
            'nis' => '2026001',
            'tingkatan' => 'tsanawiyah',
        ]);
    }

    public function test_composite_unique_constraints_enforced(): void
    {
        $ustadz = User::create([
            'name' => 'Ustadz Test',
            'email' => 'ustadz_schema@test.com',
            'password' => Hash::make('password'),
        ]);

        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Tahfidz Sore',
            'tingkatan' => 'semua',
        ]);

        $santri = Santri::create([
            'nama' => 'Santri Pivot Test',
            'nis' => 'NIS-TEST-01',
            'tingkatan' => 'tsanawiyah',
        ]);

        // 2. Test ustadz_santri composite unique
        DB::table('ustadz_santri')->insert([
            'user_id' => $ustadz->id,
            'santri_id' => $santri->id,
            'created_at' => now(),
        ]);

        try {
            DB::table('ustadz_santri')->insert([
                'user_id' => $ustadz->id,
                'santri_id' => $santri->id,
                'created_at' => now(),
            ]);
            $this->fail('Expected QueryException for duplicate ustadz_santri');
        } catch (QueryException $e) {
            $this->assertTrue(true);
        }

        // 3. Test presensi_kegiatan composite unique (kegiatan, ustadz, tanggal)
        PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => '2026-11-12',
            'hari' => 'Kamis',
            'jam_mulai' => '06:00:00',
            'status' => 'valid',
        ]);

        try {
            PresensiKegiatan::create([
                'kegiatan_pondok_id' => $kegiatan->id,
                'ustadz_id' => $ustadz->id,
                'tanggal' => '2026-11-12',
                'hari' => 'Kamis',
                'jam_mulai' => '07:00:00',
                'status' => 'valid',
            ]);
            $this->fail('Expected QueryException for duplicate presensi_kegiatan on same date');
        } catch (QueryException $e) {
            $this->assertTrue(true);
        }
    }

    public function test_foreign_key_delete_behaviors(): void
    {
        $wali = User::create([
            'name' => 'Wali Delete Test',
            'email' => 'wali_delete@test.com',
            'password' => Hash::make('password'),
        ]);

        $santri = Santri::create([
            'nama' => 'Santri Wali Delete',
            'nis' => 'NIS-WALI-DEL',
            'tingkatan' => 'tsanawiyah',
            'wali_murid_id' => $wali->id,
        ]);

        // When Wali is deleted, santri.wali_murid_id should become NULL
        $wali->delete();
        $this->assertDatabaseHas('santri', [
            'id' => $santri->id,
            'wali_murid_id' => null,
        ]);
    }
}
