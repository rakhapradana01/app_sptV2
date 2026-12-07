<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uraians', function (Blueprint $table) {
            $table->string('sumber_anggaran', 20)->default('DPA')->after('uraian');
            $table->string('status_anggaran', 20)->default('DPA')->after('sumber_anggaran');
            $table->integer('ok_murni')->default(0)->after('status_anggaran');
            $table->decimal('harga_satuan_murni', 15, 2)->default(0)->after('ok_murni');
            $table->bigInteger('pagu_murni')->default(0)->after('harga_satuan_murni');
        });

        Schema::create('uraian_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uraian_id')->constrained('uraians')->cascadeOnDelete();
            $table->integer('sub_kegiatan_id')->index();
            $table->integer('tahun_anggaran')->index();
            $table->string('tahap', 30); // DPA, Pergeseran, DPPA
            $table->string('nomor_dokumen', 100)->nullable();
            $table->date('tanggal_penetapan')->nullable();
            $table->integer('ok_sebelum')->default(0);
            $table->integer('ok_sesudah')->default(0);
            $table->decimal('harga_satuan_sebelum', 15, 2)->default(0);
            $table->decimal('harga_satuan_sesudah', 15, 2)->default(0);
            $table->bigInteger('pagu_sebelum')->default(0);
            $table->bigInteger('pagu_sesudah')->default(0);
            $table->decimal('ok_terpakai_saat_itu', 15, 2)->default(0);
            $table->decimal('realisasi_saat_itu', 15, 2)->default(0);
            $table->decimal('sisa_sebelum', 15, 2)->default(0);
            $table->decimal('sisa_sesudah', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Backfill data uraian eksisting sebagai DPA Murni + catat snapshot awal di history
        $uraians = DB::table('uraians')->get();
        $now = now();
        $currentYear = (int) date('Y');

        foreach ($uraians as $u) {
            DB::table('uraians')->where('id', $u->id)->update([
                'sumber_anggaran'    => 'DPA',
                'status_anggaran'    => 'DPA',
                'ok_murni'           => (int) ($u->ok_total ?? 0),
                'harga_satuan_murni' => (float) ($u->harga_satuan ?? 0),
                'pagu_murni'         => (int) ($u->total_anggaran ?? 0),
            ]);

            $sub = DB::table('sub_kegiatans')->where('id', $u->sub_kegiatan_id)->first();
            $tahun = $sub?->tahun_anggaran ?? $currentYear;
            $paguSesudah = (int) ($u->total_anggaran ?? 0);
            $realisasi = (float) ($u->anggaran_terpakai ?? 0);

            DB::table('uraian_histories')->insert([
                'uraian_id'            => $u->id,
                'sub_kegiatan_id'      => $u->sub_kegiatan_id,
                'tahun_anggaran'       => $tahun,
                'tahap'                => 'DPA',
                'nomor_dokumen'        => null,
                'tanggal_penetapan'    => $u->created_at ? substr((string) $u->created_at, 0, 10) : $now->toDateString(),
                'ok_sebelum'           => 0,
                'ok_sesudah'           => (int) ($u->ok_total ?? 0),
                'harga_satuan_sebelum' => 0,
                'harga_satuan_sesudah' => (float) ($u->harga_satuan ?? 0),
                'pagu_sebelum'         => 0,
                'pagu_sesudah'         => $paguSesudah,
                'ok_terpakai_saat_itu' => 0,
                'realisasi_saat_itu'   => 0,
                'sisa_sebelum'         => 0,
                'sisa_sesudah'         => $paguSesudah,
                'keterangan'           => 'Penetapan awal anggaran murni (DPA)',
                'user_id'              => null,
                'created_at'           => $u->created_at ?? $now,
                'updated_at'           => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('uraian_histories');

        Schema::table('uraians', function (Blueprint $table) {
            $table->dropColumn([
                'sumber_anggaran',
                'status_anggaran',
                'ok_murni',
                'harga_satuan_murni',
                'pagu_murni',
            ]);
        });
    }
};
