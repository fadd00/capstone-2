<?php

namespace Tests\Feature;

use App\Models\Santri;
use Database\Seeders\RoleSeeder;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

class IndonesianErrorMessagesTest extends TestCase
{
    use CreatesTestUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_login_errors_are_in_indonesian(): void
    {
        $user = $this->createAdmin(['email' => 'admin@contoh.test']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'salah-banget',
        ]);

        $response->assertSessionHasErrors('email');
        $message = session('errors')->first('email');
        $this->assertStringContainsString('Email atau kata sandi tidak sesuai', $message);
        $this->assertStringNotContainsString('credentials', strtolower($message));
    }

    public function test_validation_errors_use_indonesian_messages_and_attributes(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('admin.ustadz.store'), [
            'name' => '',
            'email' => 'bukan-email',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $errors = session('errors');
        $this->assertSame('Nama wajib diisi.', $errors->first('name'));
        $this->assertSame('Email harus berupa alamat email yang valid.', $errors->first('email'));
        $this->assertStringContainsString('Konfirmasi kata sandi tidak cocok.', implode(' ', $errors->get('password')));
        $this->assertStringContainsString('Kata sandi minimal 6 karakter.', implode(' ', $errors->get('password')));
    }

    public function test_password_reset_unknown_email_error_is_in_indonesian(): void
    {
        $response = $this->post('/forgot-password', [
            'email' => 'tidak-ada@contoh.test',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertSame(
            'Akun dengan alamat email tersebut tidak ditemukan.',
            session('errors')->first('email')
        );
    }

    public function test_profile_wrong_current_password_error_is_in_indonesian(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->put('/password', [
            'current_password' => 'salah-sekali',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ]);

        $response->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $bag = session('errors')->getBag('updatePassword');
        $this->assertSame('Kata sandi saat ini tidak sesuai.', $bag->first('current_password'));
    }

    public function test_403_and_404_error_pages_are_in_indonesian(): void
    {
        $ustadz = $this->createUstadz();

        $forbidden = $this->actingAs($ustadz)->get(route('admin.santri.index'));
        $forbidden->assertForbidden();
        $forbidden->assertSee('Akses Tidak Diizinkan');
        $forbidden->assertSee('Maaf, akun Anda tidak memiliki izin untuk membuka halaman ini.');
        $forbidden->assertDontSee('User does not have the right roles.');

        $notFound = $this->actingAs($ustadz)->get('/halaman-yang-tidak-pernah-ada');
        $notFound->assertNotFound();
        $notFound->assertSee('Halaman Tidak Ditemukan');
        $notFound->assertDontSee('Not Found');
    }

    public function test_404_model_not_found_does_not_leak_english_eloquent_error(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.santri.show', 999999));
        $response->assertNotFound();
        $response->assertSee('Halaman Tidak Ditemukan');
        $response->assertDontSee('No query results for model');
    }

    public function test_wali_murid_forbidden_access_shows_clear_indonesian_message(): void
    {
        $wali1 = $this->createWaliMurid();
        $wali2 = $this->createWaliMurid();
        $santriLain = Santri::create([
            'nama' => 'Ahmad Lain',
            'nis' => '998877',
            'jenis_kelamin' => 'putra',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
            'wali_murid_id' => $wali2->id,
        ]);

        $response = $this->actingAs($wali1)->get(route('wali-murid.dashboard', ['santri_id' => $santriLain->id]));
        $response->assertForbidden();
        $response->assertSee('Anda hanya dapat melihat data santri yang terhubung dengan akun wali murid Anda.');
    }
}
