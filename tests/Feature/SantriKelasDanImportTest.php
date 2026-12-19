<?php

namespace Tests\Feature;

use App\Exports\ArrayExport;
use App\Imports\SpreadsheetRows;
use App\Models\KegiatanPondok;
use App\Models\Santri;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

class SantriKelasDanImportTest extends TestCase
{
    use CreatesTestUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function xlsx(array $rows): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('data.xlsx', Excel::raw(new ArrayExport($rows), ExcelType::XLSX));
    }

    public function test_kelas_mengikuti_tingkatan_dan_putra_putri_wajib(): void
    {
        $admin = $this->createAdmin();
        $base = ['nama' => 'Ahmad', 'nis' => '3001', 'jenis_kelamin' => 'putra'];
        $store = fn (array $d) => $this->actingAs($admin)->post(route('admin.santri.store'), $d + $base);

        $store(['tingkatan' => 'tsanawiyah', 'kelas' => '10'])->assertSessionHasErrors('kelas');
        $store(['tingkatan' => 'aliyah', 'kelas' => '7'])->assertSessionHasErrors('kelas');
        $store(['tingkatan' => 'aliyah'])->assertSessionHasErrors('kelas');
        $store(['tingkatan' => 'tsanawiyah', 'kelas' => '9', 'jenis_kelamin' => ''])->assertSessionHasErrors('jenis_kelamin');
        $this->assertDatabaseCount('santri', 0);

        $store(['tingkatan' => 'mahasiswa', 'kelas' => '7'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('santri', ['nis' => '3001', 'tingkatan' => 'mahasiswa', 'kelas' => null, 'jenis_kelamin' => 'putra']);

        $santri = Santri::firstWhere('nis', '3001');
        $this->actingAs($admin)->put(route('admin.santri.update', $santri->id), ['tingkatan' => 'aliyah', 'kelas' => '12', 'jenis_kelamin' => 'putri'] + $base)
            ->assertSessionHasNoErrors();
        $this->assertSame('Kelas 12 Putri', $santri->fresh()->kelas_label);
    }

    public function test_kegiatan_mendukung_mahasiswa_dan_kelas_sesuai_tingkatan(): void
    {
        $admin = $this->createAdmin();
        $post = fn (array $d) => $this->actingAs($admin)->post(route('admin.kegiatan.store'), $d + ['nama_kegiatan' => 'Kajian']);

        $post(['tingkatan' => 'tsanawiyah', 'kelas' => '11'])->assertSessionHasErrors('kelas');
        $post(['tingkatan' => 'mahasiswa', 'kelas' => '7'])->assertSessionHasNoErrors();
        $post(['tingkatan' => 'aliyah', 'kelas' => '11'])->assertSessionHasNoErrors();

        $this->assertSame(['11', null], KegiatanPondok::orderByDesc('id')->limit(2)->pluck('kelas')->all());
    }

    public function test_import_santri_menyimpan_semua_baris_valid(): void
    {
        $admin = $this->createAdmin();
        $wali = $this->createWaliMurid(['email' => 'wali@contoh.test']);

        $this->actingAs($admin)->post(route('admin.santri.import'), ['file' => $this->xlsx([
            ['nama', 'nis', 'jenis_kelamin', 'tingkatan', 'kelas', 'tanggal_lahir', 'email_wali'],
            ['Ahmad Fauzi', 2026101, 'Putra', 'Tsanawiyah', 7, '2013-05-14', 'WALI@contoh.test'],
            ['Siti Aisyah', 2026102, 'putri', 'mahasiswa', '', '', ''],
        ])])->assertRedirect(route('admin.santri.index'))->assertSessionHas('success', '2 santri berhasil diimport.');

        $this->assertDatabaseHas('santri', ['nis' => '2026101', 'kelas' => '7', 'jenis_kelamin' => 'putra', 'wali_murid_id' => $wali->id, 'tanggal_lahir' => '2013-05-14']);
        $this->assertDatabaseHas('santri', ['nis' => '2026102', 'tingkatan' => 'mahasiswa', 'kelas' => null]);
    }

    public function test_import_santri_dibatalkan_jika_ada_baris_salah(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.santri.import'), ['file' => $this->xlsx([
            ['nama', 'nis', 'jenis_kelamin', 'tingkatan', 'kelas', 'tanggal_lahir', 'email_wali'],
            ['Ahmad Fauzi', '2026101', 'putra', 'tsanawiyah', '7', '', ''],
            ['Budi 2', 'A12', 'putra', 'aliyah', '7', '', 'tidak@ada.test'],
            ['Ahmad Lagi', '2026101', 'putra', 'tsanawiyah', '8', '', ''],
        ])])->assertSessionHas('import_errors', function (array $errors) {
            return count($errors) === 2
                && str_starts_with($errors[0], 'Baris 3:') && str_contains($errors[0], 'NIS wajib berupa angka')
                && str_contains($errors[0], 'Kelas tidak sesuai') && str_contains($errors[0], 'Wali santri tidak ditemukan')
                && str_contains($errors[1], 'Baris 4: NIS 2026101 muncul lebih dari sekali');
        });

        $this->assertDatabaseCount('santri', 0);
    }

    public function test_import_ustadz(): void
    {
        $admin = $this->createAdmin();
        $this->createUstadz(['email' => 'lama@contoh.test']);

        $this->actingAs($admin)->post(route('admin.ustadz.import'), ['file' => $this->xlsx([
            ['nama', 'email', 'password'],
            ['Ustadz Baru', 'baru@contoh.test', 'rahasia123'],
            ['Ustadz Lama', 'lama@contoh.test', 'rahasia123'],
        ])])->assertSessionHas('import_errors', fn ($e) => $e === ['Baris 3: Email sudah terdaftar.']);
        $this->assertNull(User::firstWhere('email', 'baru@contoh.test'));

        $this->actingAs($admin)->post(route('admin.ustadz.import'), ['file' => $this->xlsx([
            ['nama', 'email', 'password'],
            ['Ustadz Baru', 'baru@contoh.test', 'rahasia123'],
        ])])->assertSessionHas('success', '1 ustadz berhasil diimport.');

        $this->assertTrue(User::firstWhere('email', 'baru@contoh.test')->hasRole('ustadz'));
        $this->actingAs($admin)->get(route('admin.ustadz.import.template'))->assertOk()->assertDownload('template-import-ustadz.xlsx');
        $this->actingAs($admin)->get(route('admin.santri.import.template'))->assertOk()->assertDownload('template-import-santri.xlsx');
    }

    public function test_import_hanya_untuk_admin(): void
    {
        $this->actingAs($this->createUstadz())->post(route('admin.santri.import'))->assertForbidden();
        $this->actingAs($this->createWaliMurid())->post(route('admin.ustadz.import'))->assertForbidden();
    }

    public function test_non_iso_birth_date_is_normalized_and_invalid_excel_serial_rejected(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.santri.store'), [
            'nama' => 'Ahmad Tanggal',
            'nis' => '2026999',
            'jenis_kelamin' => 'putra',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
            'tanggal_lahir' => '14 May 2012',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('santri', [
            'nis' => '2026999',
            'tanggal_lahir' => '2012-05-14',
        ]);

        $this->assertSame('2013-05-14', SpreadsheetRows::date(41408));
        $this->assertSame('-10', SpreadsheetRows::date(-10));
        $this->assertSame('999999999999', SpreadsheetRows::date(999999999999));
    }
}
