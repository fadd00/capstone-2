<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Portal PPDB & CMS publik sudah dilepas; bersihkan 7 tabel dan view pendaftaran yang tidak terpakai.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS pendaftaran');
        Schema::dropIfExists('pendaftarans');
        Schema::dropIfExists('keunggulans');
        Schema::dropIfExists('carousels');
        Schema::dropIfExists('statistiks');
        Schema::dropIfExists('kontaks');
        Schema::dropIfExists('informasis');
        Schema::dropIfExists('status_forms');
    }

    public function down(): void
    {
        // Tabel PPDB/CMS tidak dipulihkan; jalankan ulang migrasi lama bila benar-benar perlu.
    }
};
