<?php

namespace Database\Seeders;

use App\Models\KegiatanPondok;
use App\Models\Murojaah;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Models\Santri;
use App\Models\SetoranHafalan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoPesantrenSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Demo Admin Accounts (hanya untuk local/testing, bukan production)
        foreach ([
            ['email' => 'admin@ibnujuraimi.sch.id', 'name' => 'Admin Pesantren'],
            ['email' => 'admin@pptq.test', 'name' => 'Administrator PPTQ'],
        ] as $adminData) {
            User::updateOrCreate(
                ['email' => $adminData['email']],
                [
                    'name' => $adminData['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            )->syncRoles(['admin']);
        }

        // 1. Asatidzah Accounts
        $asatidzahData = [
            ['name' => 'Ustadz Abdullah Faqih', 'email' => 'ustadz1@pptq.test'],
            ['name' => 'Ustadz Muhammad Ridwan', 'email' => 'ustadz2@pptq.test'],
            ['name' => 'Ustadz Hasan Al-Basri', 'email' => 'ustadz3@pptq.test'],
            ['name' => 'Ustadz Imam Syafi\'i', 'email' => 'ustadz4@pptq.test'],
            ['name' => 'Ustadz Zainul Arifin', 'email' => 'ustadz5@pptq.test'],
        ];

        $asatidzah = [];
        foreach ($asatidzahData as $data) {
            $u = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $u->syncRoles(['ustadz']);
            $asatidzah[$data['email']] = $u;
        }

        // 2. Wali Murid Accounts
        $waliData = [
            ['name' => 'Bapak Ahmad Sulaiman', 'email' => 'wali1@pptq.test'],
            ['name' => 'Ibu Siti Aminah', 'email' => 'wali2@pptq.test'],
        ];

        $walis = [];
        foreach ($waliData as $data) {
            $w = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $w->syncRoles(['wali_murid']);
            $walis[$data['email']] = $w;
        }

        // 3. Kegiatan Pondok: fokus tahfidz (4 sesi)
        $tahfidz = [];
        foreach ([
            ['Tahfidz Pagi', 'Setelah subuh', 'semua'],
            ['Tahfidz Dhuha', 'Khusus santri takhassus', 'takhassus'],
            ['Tahfidz Sore', 'Setelah ashar', 'semua'],
            ['Tahfidz Malam', 'Setelah isya', 'semua'],
        ] as [$nama, $deskripsi, $tingkatan]) {
            $tahfidz[$nama] = KegiatanPondok::updateOrCreate(
                ['nama_kegiatan' => $nama],
                ['deskripsi' => $deskripsi, 'tingkatan' => $tingkatan, 'kelas' => null]
            );
        }
        $kegiatanPagi = $tahfidz['Tahfidz Pagi'];

        // 4. Santri Master
        $santri1 = Santri::updateOrCreate(
            ['nis' => '2026001'],
            [
                'nama' => 'Muhammad Hafizh',
                'tingkatan' => 'tsanawiyah',
                'kelas' => '7',
                'jenis_kelamin' => 'putra',
                'wali_murid_id' => $walis['wali1@pptq.test']->id,
                'tanggal_lahir' => '2012-05-14',
            ]
        );

        $santri2 = Santri::updateOrCreate(
            ['nis' => '2026002'],
            [
                'nama' => 'Ahmad Fauzi',
                'tingkatan' => 'tsanawiyah',
                'kelas' => '7',
                'jenis_kelamin' => 'putra',
                'wali_murid_id' => $walis['wali1@pptq.test']->id,
                'tanggal_lahir' => '2012-08-20',
            ]
        );

        $santri3 = Santri::updateOrCreate(
            ['nis' => '2026003'],
            [
                'nama' => 'Fatimah Az-Zahra',
                'tingkatan' => 'aliyah',
                'kelas' => '10',
                'jenis_kelamin' => 'putri',
                'wali_murid_id' => $walis['wali2@pptq.test']->id,
                'tanggal_lahir' => '2009-03-12',
            ]
        );

        $santri4 = Santri::updateOrCreate(
            ['nis' => '2026004'],
            [
                'nama' => 'Zaid bin Tsabit',
                'tingkatan' => 'takhassus',
                'kelas' => null,
                'jenis_kelamin' => 'putra',
                'wali_murid_id' => $walis['wali2@pptq.test']->id,
                'tanggal_lahir' => '2008-01-05',
            ]
        );

        // 6. Penugasan Ustadz -> Santri (Mentorship)
        DB::table('ustadz_santri')->updateOrInsert(
            ['user_id' => $asatidzah['ustadz1@pptq.test']->id, 'santri_id' => $santri1->id],
            ['created_at' => now()]
        );
        DB::table('ustadz_santri')->updateOrInsert(
            ['user_id' => $asatidzah['ustadz1@pptq.test']->id, 'santri_id' => $santri2->id],
            ['created_at' => now()]
        );
        DB::table('ustadz_santri')->updateOrInsert(
            ['user_id' => $asatidzah['ustadz2@pptq.test']->id, 'santri_id' => $santri3->id],
            ['created_at' => now()]
        );
        DB::table('ustadz_santri')->updateOrInsert(
            ['user_id' => $asatidzah['ustadz3@pptq.test']->id, 'santri_id' => $santri4->id],
            ['created_at' => now()]
        );

        // 7. Sesi Presensi & Riwayat
        // Format tanggal 'Y-m-d' sama dengan check-in aplikasi agar unique index (sekali per sesi per hari) berlaku.
        $sesiKey = ['kegiatan_pondok_id' => $kegiatanPagi->id, 'ustadz_id' => $asatidzah['ustadz1@pptq.test']->id];
        $presensiSession = PresensiKegiatan::where($sesiKey)->whereDate('tanggal', Carbon::today())->oldest('id')->first()
            ?? new PresensiKegiatan($sesiKey + ['tanggal' => Carbon::today()->toDateString()]);
        $presensiSession->fill([
            'hari' => 'Kamis',
            'jam_mulai' => '05:30:00',
            'materi' => 'Setoran Hafalan Surat An-Naba',
            'latitude' => -7.7970680,
            'longitude' => 110.3705290,
            'status' => 'valid',
        ])->save();

        PresensiSantri::updateOrCreate(
            [
                'presensi_kegiatan_id' => $presensiSession->id,
                'santri_id' => $santri1->id,
            ],
            [
                'status' => 'hadir',
            ]
        );

        PresensiSantri::updateOrCreate(
            [
                'presensi_kegiatan_id' => $presensiSession->id,
                'santri_id' => $santri2->id,
            ],
            [
                'status' => 'hadir',
            ]
        );

        // 8. Setoran Hafalan (per sesi tahfidz) & Murojaah Harian Mandiri
        SetoranHafalan::updateOrCreate(
            [
                'santri_id' => $santri1->id,
                'presensi_kegiatan_id' => $presensiSession->id,
                'surat' => 'An-Naba',
            ],
            [
                'ustadz_id' => $asatidzah['ustadz1@pptq.test']->id,
                'jenis' => 'ziyadah',
                'tanggal' => $presensiSession->tanggal,
                'juz' => 30,
                'ayat' => '1-20',
                'nilai' => 'A',
                'catatan' => 'Makhraj huruf shad dan sin sudah sangat baik',
            ]
        );

        Murojaah::updateOrCreate(
            [
                'santri_id' => $santri1->id,
                'tanggal' => Carbon::today()->toDateString(),
            ],
            [
                'ustadz_id' => $asatidzah['ustadz1@pptq.test']->id,
                'jumlah_juz' => 2,
            ]
        );
    }
}
