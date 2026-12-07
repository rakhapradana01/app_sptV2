<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->integer('tahun_anggaran')->default((int) date('Y'))->after('nama_kegiatan')->index();
        });

        // Pastikan data eksisting memiliki tahun_anggaran terisi
        DB::table('sub_kegiatans')->whereNull('tahun_anggaran')->update([
            'tahun_anggaran' => (int) date('Y'),
        ]);
    }

    public function down(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->dropIndex(['tahun_anggaran']);
            $table->dropColumn('tahun_anggaran');
        });
    }
};
