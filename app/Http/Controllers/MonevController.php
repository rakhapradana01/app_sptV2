<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\SubKegiatan;
use App\Models\Uraian;
use App\Models\UraianHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonevController extends Controller
{
    /**
     * Helper untuk validasi akses bidang (Don't Repeat Yourself)
     */
    private function checkBidangAuthorization($modelBidangId, $modelSubBidangId = null)
    {
        $user = auth()->user();
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if (!$user->sub_bidang_id || $modelSubBidangId != $user->sub_bidang_id) {
                    abort(403, 'Unauthorized action.');
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id && $modelBidangId != $user->bidang_id) {
                    abort(403, 'Unauthorized action.');
                }
            }
        }
    }

    /**
     * Scope query SubKegiatan sesuai hierarki user
     */
    private function scopedSubKegiatanQuery()
    {
        $user = auth()->user();
        $dinasId = $user?->dinas_id;

        $query = SubKegiatan::with(['owner', 'pegawai', 'uraians']);
        if ($dinasId) {
            $query->where(function ($q) use ($dinasId) {
                $q->where('dinas_id', $dinasId)->orWhereNull('dinas_id');
            });
        }

        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if ($user->sub_bidang_id) {
                    $query->where('sub_bidang_id', $user->sub_bidang_id);
                } else {
                    $query->whereRaw('1 = 0');
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $query->where('bidang_id', $user->bidang_id);
                }
            }
        }

        return $query;
    }

    /**
     * Halaman Utama Monitoring Uraian & OK Tujuan Perjalanan Dinas
     */
    public function uraianIndex(Request $request)
    {
        $availableYears = $this->scopedSubKegiatanQuery()
            ->select('tahun_anggaran')
            ->distinct()
            ->pluck('tahun_anggaran')
            ->filter()
            ->push((int) date('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        $selectedSubId = $request->query('sub_kegiatan_id');
        $selectedTahun = $request->query('tahun');

        // Jika datang dari link langsung ?sub_kegiatan_id=X tanpa parameter tahun, sinkronkan tahunnya
        if (!$selectedTahun && $selectedSubId) {
            $targetSub = SubKegiatan::find($selectedSubId);
            if ($targetSub && $targetSub->tahun_anggaran) {
                $selectedTahun = (string) $targetSub->tahun_anggaran;
            }
        }

        if (!$selectedTahun) {
            $selectedTahun = (string) date('Y');
        }

        $subKegiatanQuery = $this->scopedSubKegiatanQuery();
        if ($selectedTahun !== 'all') {
            $subKegiatanQuery->where('tahun_anggaran', (int) $selectedTahun);
        }

        $allSubKegiatans = $subKegiatanQuery->orderBy('nomor_rekening')->get();

        if (!$selectedSubId && $request->query('pptk_id')) {
            $pptkSub = $allSubKegiatans->where('pegawai_kasubid_id', $request->query('pptk_id'))->first();
            if ($pptkSub) {
                $selectedSubId = $pptkSub->id;
            }
        }

        if ((!$selectedSubId || !$allSubKegiatans->firstWhere('id', $selectedSubId)) && $allSubKegiatans->isNotEmpty()) {
            $selectedSubId = $allSubKegiatans->first()->id;
        }

        $selectedSubKegiatan = $allSubKegiatans->firstWhere('id', $selectedSubId);

        return view('pages.monev.uraian', compact(
            'allSubKegiatans',
            'selectedSubKegiatan',
            'selectedSubId',
            'availableYears',
            'selectedTahun'
        ));
    }

    public function pptkRekap($id)
    {
        return redirect()->route('monev.uraian.index', ['pptk_id' => $id]);
    }

    public function subKegiatanShow($id)
    {
        return redirect()->route('monev.uraian.index', ['sub_kegiatan_id' => $id]);
    }

    public function getBySubActivityId($id)
    {
        $sub = SubKegiatan::with(['owner', 'pegawai'])->findOrFail($id);

        $user = auth()->user();
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if (!$user->sub_bidang_id || $sub->sub_bidang_id != $user->sub_bidang_id) {
                    return response()->json(['sub_kegiatan' => null, 'uraians' => []]);
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id && $sub->bidang_id != $user->bidang_id) {
                    return response()->json(['sub_kegiatan' => null, 'uraians' => []]);
                }
            }
        }

        $uraians = Uraian::with([
            'spjRincians.pegawai',
            'spjRincians.notaDinas.spt',
            'spjRincians.spt',
            'histories.user',
        ])
            ->where('sub_kegiatan_id', $id)
            ->get();

        // Hitung rincian realisasi berdasarkan jenis_anggaran SPT (DPA vs DPPA)
        $realisasiDpa = 0;
        $realisasiDppa = 0;
        foreach ($uraians as $u) {
            $uDpa = 0;
            $uDppa = 0;
            foreach ($u->spjRincians as $r) {
                $sptRef = $r->spt ?? $r->notaDinas?->spt;
                $jenis = $sptRef?->jenis_anggaran ?? 'DPA';
                if (strtoupper((string) $jenis) === 'DPPA') {
                    $uDppa += (float) $r->total;
                } else {
                    $uDpa += (float) $r->total;
                }
            }
            $u->setAttribute('realisasi_dpa', $uDpa);
            $u->setAttribute('realisasi_dppa', $uDppa);
            $realisasiDpa += $uDpa;
            $realisasiDppa += $uDppa;
        }

        $paguMurni = (float) $uraians->sum('pagu_murni');
        $paguAktif = (float) ($sub->pagu ?? $uraians->sum('total_anggaran'));
        $okMurni = (int) $uraians->sum('ok_murni');
        $okAktif = (int) $uraians->sum('ok_total');

        return response()->json([
            'sub_kegiatan' => [
                'id'                => $sub->id,
                'nomor_rekening'    => $sub->nomor_rekening,
                'nama_kegiatan'     => $sub->nama_kegiatan,
                'tahun_anggaran'    => (int) ($sub->tahun_anggaran ?? date('Y')),
                'pagu_murni'        => $paguMurni,
                'pagu'              => $paguAktif,
                'selisih_perubahan' => $paguAktif - $paguMurni,
                'ok_murni'          => $okMurni,
                'ok_total'          => $okAktif,
                'realisasi'         => (float) ($sub->realisasi ?? $uraians->sum('anggaran_terpakai')),
                'realisasi_dpa'     => $realisasiDpa,
                'realisasi_dppa'    => $realisasiDppa,
                'pptk_nama'         => $sub->pptk_nama ?? $sub->pegawai?->nama ?? $sub->owner?->name ?? '-',
                'pptk_jabatan'      => $sub->pegawai?->jabatan ?? 'Penanggung Jawab Sub Kegiatan',
            ],
            'uraians' => $uraians,
        ]);
    }

    public function storeUraian(Request $request)
    {
        $validated = $request->validate([
            'sub_kegiatan_id'   => 'required|exists:sub_kegiatans,id',
            'uraian'            => 'required|string',
            'sumber_anggaran'   => 'nullable|in:DPA,DPPA',
            'ok_total'          => 'required|integer|min:0',
            'ok_terpakai'       => 'nullable|numeric|min:0',
            'harga_satuan'      => 'required|numeric|min:0',
            'total_anggaran'    => 'required|numeric|min:0',
            'anggaran_terpakai' => 'nullable|numeric|min:0',
            'nomor_dokumen'     => 'nullable|string|max:100',
            'tanggal_penetapan' => 'nullable|date',
            'keterangan'        => 'nullable|string',
        ]);

        // PROTEKSI: Cek apakah sub kegiatan target sesuai dengan bidang user
        $sub = SubKegiatan::findOrFail($request->sub_kegiatan_id);
        $this->checkBidangAuthorization($sub->bidang_id, $sub->sub_bidang_id);

        $sumber = $validated['sumber_anggaran'] ?? 'DPA';
        $isDpaMurni = $sumber === 'DPA';
        $okTotal = (int) $validated['ok_total'];
        $hargaSatuan = (float) $validated['harga_satuan'];
        $totalAnggaran = (int) round((float) $validated['total_anggaran']);

        DB::transaction(function () use ($sub, $validated, $sumber, $isDpaMurni, $okTotal, $hargaSatuan, $totalAnggaran) {
            $uraian = Uraian::create([
                'sub_kegiatan_id'    => $sub->id,
                'uraian'             => $validated['uraian'],
                'sumber_anggaran'    => $sumber,
                'status_anggaran'    => $sumber,
                'ok_murni'           => $isDpaMurni ? $okTotal : 0,
                'harga_satuan_murni' => $isDpaMurni ? $hargaSatuan : 0,
                'pagu_murni'         => $isDpaMurni ? $totalAnggaran : 0,
                'ok_total'           => $okTotal,
                'ok_terpakai'        => 0,
                'harga_satuan'       => $hargaSatuan,
                'total_anggaran'     => $totalAnggaran,
                'anggaran_terpakai'  => 0,
            ]);

            UraianHistory::create([
                'uraian_id'            => $uraian->id,
                'sub_kegiatan_id'      => $sub->id,
                'tahun_anggaran'       => (int) ($sub->tahun_anggaran ?? date('Y')),
                'tahap'                => $sumber,
                'nomor_dokumen'        => $validated['nomor_dokumen'] ?? null,
                'tanggal_penetapan'    => $validated['tanggal_penetapan'] ?? now()->toDateString(),
                'ok_sebelum'           => 0,
                'ok_sesudah'           => $okTotal,
                'harga_satuan_sebelum' => 0,
                'harga_satuan_sesudah' => $hargaSatuan,
                'pagu_sebelum'         => 0,
                'pagu_sesudah'         => $totalAnggaran,
                'ok_terpakai_saat_itu' => 0,
                'realisasi_saat_itu'   => 0,
                'sisa_sebelum'         => 0,
                'sisa_sesudah'         => $totalAnggaran,
                'keterangan'           => $validated['keterangan'] ?: ($isDpaMurni
                    ? 'Penetapan awal anggaran murni (DPA)'
                    : 'Penambahan uraian baru pada anggaran perubahan (DPPA)'),
                'user_id'              => auth()->id(),
            ]);
        });

        return redirect()->back()->with('success', 'Uraian berhasil ditambahkan');
    }

    public function updateUraian(Request $request, $id)
    {
        $validated = $request->validate([
            'sub_kegiatan_id' => 'required|exists:sub_kegiatans,id',
            'uraian'          => 'required|string',
            'ok_total'        => 'required|integer|min:0',
            'harga_satuan'    => 'required|numeric|min:0',
            'total_anggaran'  => 'required|numeric|min:0',
        ]);

        $uraian = Uraian::findOrFail($id);

        // PROTEKSI: Cek bidang dari Uraian yang lama dan Sub Kegiatan yang baru
        $this->checkBidangAuthorization($uraian->subKegiatan->bidang_id ?? null, $uraian->subKegiatan->sub_bidang_id ?? null);
        $subTarget = SubKegiatan::findOrFail($request->sub_kegiatan_id);
        $this->checkBidangAuthorization($subTarget->bidang_id, $subTarget->sub_bidang_id);

        $newOk = (int) $validated['ok_total'];
        $newHarga = (float) $validated['harga_satuan'];
        $newTotal = (int) round((float) $validated['total_anggaran']);

        DB::transaction(function () use ($uraian, $subTarget, $validated, $newOk, $newHarga, $newTotal) {
            $hasRevisi = $uraian->histories()
                ->whereIn('tahap', ['Pergeseran', 'DPPA'])
                ->exists();

            $oldOk = (int) $uraian->ok_total;
            $oldHarga = (float) $uraian->harga_satuan;
            $oldTotal = (int) $uraian->total_anggaran;

            $updateData = [
                'sub_kegiatan_id' => $subTarget->id,
                'uraian'          => $validated['uraian'],
                'ok_total'        => $newOk,
                'harga_satuan'    => $newHarga,
                'total_anggaran'  => $newTotal,
            ];

            // Jika masih murni DPA awal (belum ada revisi DPPA/Pergeseran), sinkronkan nilai murni & log DPA awal
            if ($uraian->sumber_anggaran === 'DPA' && !$hasRevisi) {
                $updateData['ok_murni'] = $newOk;
                $updateData['harga_satuan_murni'] = $newHarga;
                $updateData['pagu_murni'] = $newTotal;

                $initialDpa = $uraian->histories()->where('tahap', 'DPA')->first();
                if ($initialDpa) {
                    $initialDpa->update([
                        'sub_kegiatan_id'      => $subTarget->id,
                        'tahun_anggaran'       => (int) ($subTarget->tahun_anggaran ?? date('Y')),
                        'ok_sesudah'           => $newOk,
                        'harga_satuan_sesudah' => $newHarga,
                        'pagu_sesudah'         => $newTotal,
                        'sisa_sesudah'         => $newTotal - (float) $initialDpa->realisasi_saat_itu,
                    ]);
                }
            } elseif ($oldTotal !== $newTotal || $oldOk !== $newOk) {
                // Jika sudah pernah ada pergeseran/DPPA dan angka berubah via Edit, catat sebagai Koreksi agar history tetap akurat
                $realisasiSaatIni = (float) $uraian->anggaran_terpakai;
                $okTerpakaiSaatIni = (float) $uraian->ok_terpakai;

                UraianHistory::create([
                    'uraian_id'            => $uraian->id,
                    'sub_kegiatan_id'      => $subTarget->id,
                    'tahun_anggaran'       => (int) ($subTarget->tahun_anggaran ?? date('Y')),
                    'tahap'                => 'Koreksi',
                    'tanggal_penetapan'    => now()->toDateString(),
                    'ok_sebelum'           => $oldOk,
                    'ok_sesudah'           => $newOk,
                    'harga_satuan_sebelum' => $oldHarga,
                    'harga_satuan_sesudah' => $newHarga,
                    'pagu_sebelum'         => $oldTotal,
                    'pagu_sesudah'         => $newTotal,
                    'ok_terpakai_saat_itu' => $okTerpakaiSaatIni,
                    'realisasi_saat_itu'   => $realisasiSaatIni,
                    'sisa_sebelum'         => $oldTotal - $realisasiSaatIni,
                    'sisa_sesudah'         => $newTotal - $realisasiSaatIni,
                    'keterangan'           => 'Koreksi data uraian',
                    'user_id'              => auth()->id(),
                ]);
            }

            $uraian->update($updateData);
        });

        return redirect()->back()->with('success', 'Uraian berhasil diperbarui');
    }

    /**
     * Tetapkan Perubahan / Pergeseran Anggaran (DPPA) pada Uraian sambil mencatat snapshot histori
     */
    public function perubahanUraian(Request $request, $id)
    {
        $validated = $request->validate([
            'tahap'             => 'required|in:Pergeseran,DPPA',
            'ok_total'          => 'required|integer|min:0',
            'harga_satuan'      => 'required|numeric|min:0',
            'total_anggaran'    => 'required|numeric|min:0',
            'nomor_dokumen'     => 'nullable|string|max:100',
            'tanggal_penetapan' => 'required|date',
            'keterangan'        => 'nullable|string',
        ]);

        $uraian = Uraian::with('subKegiatan')->findOrFail($id);
        $this->checkBidangAuthorization($uraian->subKegiatan->bidang_id ?? null, $uraian->subKegiatan->sub_bidang_id ?? null);

        $newOk = (int) $validated['ok_total'];
        $newHarga = (float) $validated['harga_satuan'];
        $newTotal = (int) round((float) $validated['total_anggaran']);

        DB::transaction(function () use ($uraian, $validated, $newOk, $newHarga, $newTotal) {
            $oldOk = (int) $uraian->ok_total;
            $oldHarga = (float) $uraian->harga_satuan;
            $oldTotal = (int) $uraian->total_anggaran;
            $realisasiSaatIni = (float) $uraian->anggaran_terpakai;
            $okTerpakaiSaatIni = (float) $uraian->ok_terpakai;

            UraianHistory::create([
                'uraian_id'            => $uraian->id,
                'sub_kegiatan_id'      => $uraian->sub_kegiatan_id,
                'tahun_anggaran'       => (int) ($uraian->subKegiatan->tahun_anggaran ?? date('Y')),
                'tahap'                => $validated['tahap'],
                'nomor_dokumen'        => $validated['nomor_dokumen'] ?? null,
                'tanggal_penetapan'    => $validated['tanggal_penetapan'],
                'ok_sebelum'           => $oldOk,
                'ok_sesudah'           => $newOk,
                'harga_satuan_sebelum' => $oldHarga,
                'harga_satuan_sesudah' => $newHarga,
                'pagu_sebelum'         => $oldTotal,
                'pagu_sesudah'         => $newTotal,
                'ok_terpakai_saat_itu' => $okTerpakaiSaatIni,
                'realisasi_saat_itu'   => $realisasiSaatIni,
                'sisa_sebelum'         => $oldTotal - $realisasiSaatIni,
                'sisa_sesudah'         => $newTotal - $realisasiSaatIni,
                'keterangan'           => $validated['keterangan'] ?: ('Penetapan ' . $validated['tahap'] . ' anggaran'),
                'user_id'              => auth()->id(),
            ]);

            $statusBaru = $validated['tahap'] === 'DPPA'
                ? 'DPPA'
                : ($uraian->status_anggaran === 'DPPA' ? 'DPPA' : 'Pergeseran');

            $uraian->update([
                'status_anggaran' => $statusBaru,
                'ok_total'        => $newOk,
                'harga_satuan'    => $newHarga,
                'total_anggaran'  => $newTotal,
            ]);
        });

        return redirect()->back()->with('success', 'Perubahan anggaran (' . $validated['tahap'] . ') berhasil disimpan dan dicatat dalam histori.');
    }

    public function destroyUraian($id)
    {
        $uraian = Uraian::findOrFail($id);

        // PROTEKSI: Cek bidang sebelum menghapus
        $this->checkBidangAuthorization($uraian->subKegiatan->bidang_id ?? null, $uraian->subKegiatan->sub_bidang_id ?? null);

        $uraian->delete();

        return redirect()->back()->with('success', 'Uraian berhasil dihapus');
    }
}
