<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kegiatan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ustadz_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kegiatan_pondok_id')->constrained('kegiatan_pondok')->cascadeOnDelete();
            $table->json('hari');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->enum('peserta', ['kelas', 'binaan']);
            $table->enum('jenis_kelamin', ['putra', 'putri'])->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('presensi_kegiatan', function (Blueprint $table): void {
            // Manual check-ins use slot 0. Recurring check-ins use the schedule's ID.
            $table->unsignedBigInteger('slot_presensi')->default(0);
            $table->unique(['kegiatan_pondok_id', 'ustadz_id', 'tanggal', 'slot_presensi'], 'presensi_kegiatan_per_slot_unique');
        });

        Schema::table('presensi_kegiatan', function (Blueprint $table): void {
            $table->dropUnique('presensi_kegiatan_kegiatan_pondok_id_ustadz_id_tanggal_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('presensi_kegiatan')->where('slot_presensi', '<>', 0)->exists()) {
            throw new RuntimeException('Presensi terjadwal sudah tersimpan dan tidak bisa dikembalikan ke skema presensi harian.');
        }

        Schema::table('presensi_kegiatan', function (Blueprint $table): void {
            $table->unique(['kegiatan_pondok_id', 'ustadz_id', 'tanggal']);
        });

        Schema::table('presensi_kegiatan', function (Blueprint $table): void {
            $table->dropUnique('presensi_kegiatan_per_slot_unique');
            $table->dropColumn('slot_presensi');
        });

        Schema::dropIfExists('jadwal_kegiatan');
    }
};
