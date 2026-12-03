<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_penugasan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ustadz_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('kegiatan_pondok_id')->constrained('kegiatan_pondok')->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 20);
            $table->string('status', 20)->index();
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index(['ustadz_id', 'kegiatan_pondok_id', 'status'], 'riwayat_penugasan_lookup_idx');
        });

        DB::table('ustadz_kegiatan')
            ->orderBy('user_id')
            ->orderBy('kegiatan_pondok_id')
            ->chunk(500, function ($assignments): void {
                $timestamp = now();
                $historyRows = $assignments->map(fn ($assignment) => [
                    'ustadz_id' => $assignment->user_id,
                    'kegiatan_pondok_id' => $assignment->kegiatan_pondok_id,
                    'admin_id' => null,
                    'aksi' => 'ditugaskan',
                    'status' => 'aktif',
                    'catatan' => null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])->all();

                DB::table('riwayat_penugasan_kegiatan')->insert($historyRows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_penugasan_kegiatan');
    }
};
