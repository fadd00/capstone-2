<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class F03_SchemaIntegrityTest extends TestCase
{
    /**
     * 1. All 16 domain tables must exist in the database schema.
     */
    public function test_all_active_domain_tables_exist_and_legacy_tables_are_dropped(): void
    {
        $domainTables = [
            // CP1 Academic Tables (8)
            'users',
            'santri',
            'kegiatan_pondok',
            'ustadz_santri',
            'presensi_kegiatan',
            'presensi_santri',
            'setoran_hafalan',
            'murojaah',
        ];

        foreach ($domainTables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Database schema must contain domain table: '{$table}'"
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
                "Legacy PPDB/CMS table must be dropped: '{$legacyTable}'"
            );
        }
    }

    /**
     * 2. The 'users' and Spatie authorization tables must contain required columns.
     */
    public function test_users_and_spatie_tables_columns_exist(): void
    {
        $userColumns = ['id', 'name', 'email', 'password', 'created_at', 'updated_at'];
        foreach ($userColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('users', $column),
                "Table 'users' must contain column '{$column}'"
            );
        }

        $this->assertTrue(Schema::hasTable('roles'), "Spatie 'roles' table must exist.");
        $this->assertTrue(Schema::hasTable('model_has_roles'), "Spatie 'model_has_roles' table must exist.");
    }

    /**
     * 3. The 'santri' table must contain all domain columns including 'nis' and 'wali_murid_id'.
     */
    public function test_santri_table_columns_and_nis_column(): void
    {
        $santriColumns = [
            'id',
            'nama',
            'nis',
            'tingkatan',
            'kelas',
            'wali_murid_id',
            'tanggal_lahir',
            'created_at',
            'updated_at',
        ];

        foreach ($santriColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('santri', $column),
                "Table 'santri' must contain column '{$column}'"
            );
        }
    }

    /**
     * 4. Presensi and Tahfidz tables must contain necessary foreign keys and data columns.
     */
    public function test_presensi_and_tahfidz_tables_columns_exist(): void
    {
        // presensi_kegiatan
        $this->assertTrue(Schema::hasColumn('presensi_kegiatan', 'kegiatan_pondok_id'));
        $this->assertTrue(Schema::hasColumn('presensi_kegiatan', 'ustadz_id'));
        $this->assertTrue(Schema::hasColumn('presensi_kegiatan', 'tanggal'));
        $this->assertTrue(Schema::hasColumn('presensi_kegiatan', 'latitude'));
        $this->assertTrue(Schema::hasColumn('presensi_kegiatan', 'longitude'));
        $this->assertTrue(Schema::hasColumn('presensi_kegiatan', 'status'));

        // presensi_santri
        $this->assertTrue(Schema::hasColumn('presensi_santri', 'presensi_kegiatan_id'));
        $this->assertTrue(Schema::hasColumn('presensi_santri', 'santri_id'));
        $this->assertTrue(Schema::hasColumn('presensi_santri', 'status'));

        // setoran_hafalan
        $this->assertTrue(Schema::hasColumn('setoran_hafalan', 'santri_id'));
        $this->assertTrue(Schema::hasColumn('setoran_hafalan', 'ustadz_id'));
        $this->assertTrue(Schema::hasColumn('setoran_hafalan', 'juz'));
        $this->assertTrue(Schema::hasColumn('setoran_hafalan', 'surat'));
        $this->assertTrue(Schema::hasColumn('setoran_hafalan', 'ayat'));
        $this->assertTrue(Schema::hasColumn('setoran_hafalan', 'nilai'));
        $this->assertTrue(Schema::hasColumn('setoran_hafalan', 'jenis'));
        $this->assertTrue(Schema::hasColumn('setoran_hafalan', 'presensi_kegiatan_id'));

        // murojaah
        $this->assertTrue(Schema::hasColumn('murojaah', 'santri_id'));
        $this->assertTrue(Schema::hasColumn('murojaah', 'ustadz_id'));
        $this->assertTrue(Schema::hasColumn('murojaah', 'tanggal'));
        $this->assertTrue(Schema::hasColumn('murojaah', 'jumlah_juz'));
    }
}
