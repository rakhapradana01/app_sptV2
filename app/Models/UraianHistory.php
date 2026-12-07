<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UraianHistory extends Model
{
    protected $fillable = [
        'uraian_id',
        'sub_kegiatan_id',
        'tahun_anggaran',
        'tahap',
        'nomor_dokumen',
        'tanggal_penetapan',
        'ok_sebelum',
        'ok_sesudah',
        'harga_satuan_sebelum',
        'harga_satuan_sesudah',
        'pagu_sebelum',
        'pagu_sesudah',
        'ok_terpakai_saat_itu',
        'realisasi_saat_itu',
        'sisa_sebelum',
        'sisa_sesudah',
        'keterangan',
        'user_id',
    ];

    protected $casts = [
        'tahun_anggaran'       => 'integer',
        'tanggal_penetapan'    => 'date',
        'ok_sebelum'           => 'integer',
        'ok_sesudah'           => 'integer',
        'harga_satuan_sebelum' => 'float',
        'harga_satuan_sesudah' => 'float',
        'pagu_sebelum'         => 'integer',
        'pagu_sesudah'         => 'integer',
        'ok_terpakai_saat_itu' => 'float',
        'realisasi_saat_itu'   => 'float',
        'sisa_sebelum'         => 'float',
        'sisa_sesudah'         => 'float',
    ];

    public function uraian()
    {
        return $this->belongsTo(Uraian::class, 'uraian_id');
    }

    public function subKegiatan()
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
