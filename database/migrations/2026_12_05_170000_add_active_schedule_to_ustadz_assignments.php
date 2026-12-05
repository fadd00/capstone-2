<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ustadz_kegiatan', function (Blueprint $table): void {
            $table->dateTime('waktu_mulai')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
        });

        Schema::table('riwayat_penugasan_kegiatan', function (Blueprint $table): void {
            $table->dateTime('waktu_mulai')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_penugasan_kegiatan', function (Blueprint $table): void {
            $table->dropColumn(['waktu_mulai', 'waktu_selesai']);
        });

        Schema::table('ustadz_kegiatan', function (Blueprint $table): void {
            $table->dropColumn(['waktu_mulai', 'waktu_selesai']);
        });
    }
};
