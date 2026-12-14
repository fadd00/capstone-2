<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fokus pondok kini hanya tahfidz: kegiatan lama dihapus (beserta riwayat presensinya)
 * dan diganti 4 sesi tahfidz. Setoran mencatat ziyadah/murojaah sabaqi per sesi dengan
 * nilai A/B/C; tabel murojaah menjadi murojaah harian mandiri (tanggal + jumlah juz).
 */
return new class extends Migration
{
    public const KEGIATAN = [
        ['Tahfidz Pagi', 'Setelah subuh', 'semua'],
        ['Tahfidz Dhuha', 'Khusus santri takhassus', 'takhassus'],
        ['Tahfidz Sore', 'Setelah ashar', 'semua'],
        ['Tahfidz Malam', 'Setelah isya', 'semua'],
    ];

    public function up(): void
    {
        DB::table('riwayat_penugasan_kegiatan')->delete();
        DB::table('kegiatan_pondok')->delete(); // cascade: penugasan, jadwal, presensi ustadz & santri

        DB::table('kegiatan_pondok')->insert(array_map(fn ($k) => [
            'nama_kegiatan' => $k[0], 'deskripsi' => $k[1], 'tingkatan' => $k[2], 'kelas' => null,
            'created_at' => now(), 'updated_at' => now(),
        ], self::KEGIATAN));

        Schema::dropIfExists('setoran_hafalan');
        Schema::create('setoran_hafalan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->foreignId('ustadz_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('presensi_kegiatan_id')->constrained('presensi_kegiatan')->cascadeOnDelete();
            $table->enum('jenis', ['ziyadah', 'murojaah_sabaqi']);
            $table->date('tanggal');
            $table->unsignedTinyInteger('juz');
            $table->string('surat', 100);
            $table->string('ayat', 50);
            $table->enum('nilai', ['A', 'B', 'C']);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['santri_id', 'tanggal']);
            $table->index(['ustadz_id', 'tanggal']);
        });

        Schema::dropIfExists('murojaah');
        Schema::create('murojaah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->foreignId('ustadz_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedTinyInteger('jumlah_juz');
            $table->timestamps();

            $table->index(['santri_id', 'tanggal']);
            $table->index(['ustadz_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        // Data kegiatan lama tidak bisa dikembalikan; hanya bentuk tabel yang dipulihkan.
        foreach (['setoran_hafalan', 'murojaah'] as $name) {
            Schema::dropIfExists($name);
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
                $table->foreignId('ustadz_id')->constrained('users')->cascadeOnDelete();
                $table->date('tanggal');
                $table->integer('juz');
                $table->string('surat', 100);
                $table->string('ayat', 50);
                $table->decimal('nilai', 5, 2)->nullable();
                $table->boolean('status_selesai')->default(false);
                $table->text('catatan')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
            });
        }
    }
};
