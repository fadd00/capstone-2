<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('santri', function (Blueprint $table) {
            $table->enum('tingkatan', ['tsanawiyah', 'aliyah', 'takhassus', 'mahasiswa'])->default('tsanawiyah')->change();
            $table->enum('jenis_kelamin', ['putra', 'putri'])->nullable()->after('kelas');
        });

        Schema::table('kegiatan_pondok', function (Blueprint $table) {
            $table->enum('tingkatan', ['semua', 'tsanawiyah', 'aliyah', 'takhassus', 'mahasiswa'])->default('semua')->change();
        });

        // Kelas lama bebas teks ("7A", "10 IPA") dinormalkan ke angka 7-12; tingkatan tanpa kelas dikosongkan.
        foreach (['santri', 'kegiatan_pondok'] as $tabel) {
            foreach (DB::table($tabel)->whereNotNull('kelas')->get(['id', 'tingkatan', 'kelas']) as $row) {
                preg_match('/\d+/', $row->kelas, $m);
                $valid = ['tsanawiyah' => ['7', '8', '9'], 'aliyah' => ['10', '11', '12']][$row->tingkatan] ?? ['7', '8', '9', '10', '11', '12'];
                $kelas = in_array($m[0] ?? null, $valid, true) && ! in_array($row->tingkatan, ['takhassus', 'mahasiswa'], true) ? $m[0] : null;
                DB::table($tabel)->where('id', $row->id)->update(['kelas' => $kelas]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('santri', function (Blueprint $table) {
            $table->dropColumn('jenis_kelamin');
        });
    }
};
