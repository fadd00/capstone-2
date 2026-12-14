<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Penugasan & jadwal kegiatan dihapus: ustadz bebas presensi sesi tahfidz mana pun,
 * sekali per sesi per hari (dijaga unique index presensi_kegiatan_per_slot_unique).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('riwayat_penugasan_kegiatan');
        Schema::dropIfExists('jadwal_kegiatan');
        Schema::dropIfExists('ustadz_kegiatan');
    }

    public function down(): void
    {
        // Fitur penugasan tidak dipulihkan; jalankan ulang migrasi lama bila benar-benar perlu.
    }
};
