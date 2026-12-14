<?php

namespace Tests\Support;

use App\Models\KegiatanPondok;
use App\Models\Murojaah;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Models\Santri;
use App\Models\SetoranHafalan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

trait CreatesTestUsers
{
    /**
     * Create a user assigned to a specified Spatie role.
     */
    protected function createUserWithRole(string $roleName, array $attributes = []): User
    {
        // Ensure role exists in the database
        if (class_exists(Role::class)) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        $defaultName = match ($roleName) {
            'admin' => 'Admin Test User',
            'ustadz' => 'Ustadz Ahmad Fauzi',
            'wali_murid' => 'Wali Murid Bapak Budi',
            'calon_santri' => 'Calon Santri Muhammad',
            default => 'Test User',
        };

        $user = User::create(array_merge([
            'name' => $defaultName,
            'email' => $roleName.'_'.uniqid().'@ibnujuraimi.sch.id',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ], $attributes));

        if (method_exists($user, 'assignRole')) {
            $user->assignRole($roleName);
        }

        return $user;
    }

    /**
     * Create an admin user with 'admin' Spatie role.
     */
    protected function createAdmin(array $attributes = []): User
    {
        return $this->createUserWithRole('admin', $attributes);
    }

    /**
     * Create an ustadz user with 'ustadz' Spatie role.
     */
    protected function createUstadz(array $attributes = []): User
    {
        return $this->createUserWithRole('ustadz', $attributes);
    }

    /**
     * Create a wali murid user with 'wali_murid' Spatie role.
     */
    protected function createWaliMurid(array $attributes = []): User
    {
        return $this->createUserWithRole('wali_murid', $attributes);
    }

    /**
     * Create a calon santri user with 'calon_santri' Spatie role.
     */
    protected function createCalonSantri(array $attributes = []): User
    {
        return $this->createUserWithRole('calon_santri', $attributes);
    }

    /** Sesi tahfidz valid milik ustadz (satu per tanggal); santri yang diberikan diabsen hadir. */
    protected function createSesiTahfidz(User $ustadz, array $hadir = [], ?string $tanggal = null): PresensiKegiatan
    {
        $tanggal ??= today()->toDateString();
        $kegiatan = KegiatanPondok::firstOrCreate(['nama_kegiatan' => 'Tahfidz Pagi'], ['tingkatan' => 'semua']);
        $sesi = PresensiKegiatan::where(['kegiatan_pondok_id' => $kegiatan->id, 'ustadz_id' => $ustadz->id])
            ->whereDate('tanggal', $tanggal)->first()
            ?? PresensiKegiatan::create([
                'kegiatan_pondok_id' => $kegiatan->id,
                'ustadz_id' => $ustadz->id,
                'tanggal' => $tanggal,
                'hari' => 'Senin',
                'jam_mulai' => '05:00:00',
                'status' => 'valid',
            ]);

        foreach ($hadir as $santri) {
            PresensiSantri::updateOrCreate(['presensi_kegiatan_id' => $sesi->id, 'santri_id' => $santri->id], ['status' => 'hadir']);
        }

        return $sesi;
    }

    protected function createSetoran(User $ustadz, Santri $santri, array $attributes = []): SetoranHafalan
    {
        $tanggal = $attributes['tanggal'] ?? today()->toDateString();

        return SetoranHafalan::create(array_merge([
            'santri_id' => $santri->id,
            'ustadz_id' => $ustadz->id,
            'presensi_kegiatan_id' => $this->createSesiTahfidz($ustadz, [], $tanggal)->id,
            'jenis' => 'ziyadah',
            'tanggal' => $tanggal,
            'juz' => 30,
            'surat' => 'An-Naba',
            'ayat' => '1-10',
            'nilai' => 'A',
        ], $attributes));
    }

    protected function createMurojaah(User $ustadz, Santri $santri, array $attributes = []): Murojaah
    {
        return Murojaah::create(array_merge([
            'santri_id' => $santri->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => today()->toDateString(),
            'jumlah_juz' => 1,
        ], $attributes));
    }
}
