<?php

namespace App\Http\Controllers;

use App\Helpers\TahunHelper;
use App\Models\NotaDinas;
use App\Models\Pegawai;
use App\Models\Spt;
use App\Models\SubKegiatan;
use App\Models\Uraian;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function switchTahun(Request $request)
    {
        $validated = $request->validate([
            'tahun' => ['required', function ($attr, $value, $fail) {
                if ($value !== 'all' && (!is_numeric($value) || (int) $value < 2020 || (int) $value > 2099)) {
                    $fail('Tahun anggaran tidak valid.');
                }
            }],
        ]);

        if ($validated['tahun'] !== 'all') {
            TahunHelper::registerYear((int) $validated['tahun']);
        }
        TahunHelper::setActiveYear((string) $validated['tahun']);

        $prev = url()->previous();
        $parsed = parse_url($prev);
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $params);
            unset($params['tahun'], $params['tahun_anggaran'], $params['sub_kegiatan_id'], $params['page'], $params['nota_page'], $params['spt_page']);
            $base = ($parsed['scheme'] ?? 'http') . '://' . ($parsed['host'] ?? '') . (isset($parsed['port']) ? ':' . $parsed['port'] : '') . ($parsed['path'] ?? '/');
            $cleanUrl = !empty($params) ? $base . '?' . http_build_query($params) : $base;
            return redirect()->to($cleanUrl);
        }

        return redirect()->back();
    }

    public function destroyTahun(int $tahun)
    {
        $result = TahunHelper::removeYear($tahun);

        $prev = url()->previous();
        $parsed = parse_url($prev);
        $redirect = redirect()->back();

        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $params);
            unset($params['tahun'], $params['tahun_anggaran'], $params['sub_kegiatan_id'], $params['page'], $params['nota_page'], $params['spt_page']);
            $base = ($parsed['scheme'] ?? 'http') . '://' . ($parsed['host'] ?? '') . (isset($parsed['port']) ? ':' . $parsed['port'] : '') . ($parsed['path'] ?? '/');
            $cleanUrl = !empty($params) ? $base . '?' . http_build_query($params) : $base;
            $redirect = redirect()->to($cleanUrl);
        }

        return $redirect->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function index(Request $request)
    {
        $now = Carbon::now();
        $user = auth()->user();

        if ($request->has('tahun')) {
            TahunHelper::setActiveYear((string) $request->query('tahun'));
        }

        $selectedTahun = TahunHelper::activeYear();
        $availableYears = TahunHelper::availableYears();

        $subKegiatanQuery = SubKegiatan::query();
        if ($selectedTahun !== 'all') {
            $subKegiatanQuery->where('tahun_anggaran', (int) $selectedTahun);
        }
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                $subKegiatanQuery->where('sub_bidang_id', $user->sub_bidang_id);
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $subKegiatanQuery->where('bidang_id', $user->bidang_id);
                }
            }
        }
        $totalSubKegiatan = $subKegiatanQuery->count();

        // 2. Total PPTK
        $pptkQuery = Pegawai::query();
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                $pptkQuery->whereHas('subKegiatans', function ($q) use ($user) {
                    $q->where('sub_bidang_id', $user->sub_bidang_id);
                });
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $pptkQuery->where('bidang_id', $user->bidang_id);
                } else {
                    $pptkQuery->whereHas('subKegiatans');
                }
            } else {
                $pptkQuery->whereHas('subKegiatans');
            }
        } else {
            $pptkQuery->whereHas('subKegiatans');
        }
        $totalPptk = $pptkQuery->count();

        // 3. Scope Uraian berdasarkan user & tahun anggaran
        $scopeUraian = function () use ($user, $selectedTahun) {
            $q = Uraian::query();
            $q->whereHas('subKegiatan', function ($subQ) use ($user, $selectedTahun) {
                if ($selectedTahun !== 'all') {
                    $subQ->where('tahun_anggaran', (int) $selectedTahun);
                }
                if ($user) {
                    if ($user->role->name === 'kepala_sub_bidang') {
                        $subQ->where('sub_bidang_id', $user->sub_bidang_id);
                    } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                        if ($user->bidang_id) {
                            $subQ->where('bidang_id', $user->bidang_id);
                        }
                    }
                }
            });
            return $q;
        };

        $totalPaguMurni = (int) $scopeUraian()->sum('pagu_murni');
        $totalPagu = (int) $scopeUraian()->sum('total_anggaran');
        $selisihPerubahan = $totalPagu - $totalPaguMurni;

        // 4. Total Realisasi (Anggaran Terpakai Uraian)
        $totalRealisasi = (int) $scopeUraian()->sum('anggaran_terpakai');

        // 5. Sisa Anggaran
        $sisaAnggaran = $totalPagu - $totalRealisasi;

        // 6. Persentase Realisasi Anggaran
        $persenRealisasi = $totalPagu > 0 ? round(($totalRealisasi / $totalPagu) * 100) : 0;

        // 7. Total OK Target & Terpakai
        $okTotal = (int) $scopeUraian()->sum('ok_total');
        $okTerpakai = (int) $scopeUraian()->sum('ok_terpakai');
        $persenOk = $okTotal > 0 ? round(($okTerpakai / $okTotal) * 100) : 0;

        // 8. Total SPT
        $sptQuery = Spt::query();
        if ($selectedTahun !== 'all') {
            $sptQuery->where('tahun_anggaran', (int) $selectedTahun);
        }
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                $sptQuery->where('sub_bidang_id', $user->sub_bidang_id);
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $sptQuery->where('bidang_id', $user->bidang_id);
                }
            }
        }
        $totalSpt = $sptQuery->count();

        // 9. Sub Kegiatan Budget Breakdown
        $querySub = SubKegiatan::with(['pegawai', 'uraians']);
        if ($selectedTahun !== 'all') {
            $querySub->where('tahun_anggaran', (int) $selectedTahun);
        }
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                $querySub->where('sub_bidang_id', $user->sub_bidang_id);
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $querySub->where('bidang_id', $user->bidang_id);
                }
            }
        }

        $subKegiatans = $querySub->get()
            ->map(function ($sub) {
                $paguMurni = $sub->uraians->sum('pagu_murni');
                $pagu = $sub->uraians->sum('total_anggaran');
                $realisasi = $sub->uraians->sum('anggaran_terpakai');
                $sisa = $pagu - $realisasi;
                $persen = $pagu > 0 ? round(($realisasi / $pagu) * 100) : 0;

                return [
                    'id'                => $sub->id,
                    'nomor_rekening'    => $sub->nomor_rekening,
                    'nama_kegiatan'     => $sub->nama_kegiatan,
                    'tahun_anggaran'    => $sub->tahun_anggaran,
                    'pptk_nama'         => $sub->pptk_nama ?? $sub->pegawai->nama ?? '-',
                    'pagu_murni'        => $paguMurni,
                    'pagu'              => $pagu,
                    'selisih_perubahan' => $pagu - $paguMurni,
                    'realisasi'         => $realisasi,
                    'sisa'              => $sisa,
                    'persen'            => $persen,
                ];
            })
            ->sortByDesc('pagu')
            ->take(5);

        // 10. Aktivitas Terbaru (Nota Dinas)
        $recentQuery = NotaDinas::with(['subKegiatan', 'kepada', 'spt']);
        TahunHelper::filterNotaDinas($recentQuery, $selectedTahun);
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                $recentQuery->where('sub_bidang_id', $user->sub_bidang_id);
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $recentQuery->where('bidang_id', $user->bidang_id);
                }
            }
        }
        $recentActivities = $recentQuery->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('pages.dashboard.index', compact(
            'totalSubKegiatan',
            'totalPptk',
            'totalPaguMurni',
            'totalPagu',
            'selisihPerubahan',
            'totalRealisasi',
            'sisaAnggaran',
            'persenRealisasi',
            'okTotal',
            'okTerpakai',
            'persenOk',
            'totalSpt',
            'subKegiatans',
            'recentActivities',
            'availableYears',
            'selectedTahun'
        ));
    }

    /**
     * Halaman Rekap Perjalanan Pegawai (dipindah dari Dashboard ke Monev)
     */
    public function rekapPegawaiPage(Request $request)
    {
        $tahun = (int) $request->input('tahun', TahunHelper::activeYearInt());
        $availableYears = TahunHelper::availableYears();

        $user = auth()->user();
        $queryPeg = Pegawai::where('dinas_id', $user?->dinas_id);
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                $queryPeg->whereHas('subKegiatans', function ($q) use ($user) {
                    $q->where('sub_bidang_id', $user->sub_bidang_id);
                });
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $queryPeg->where('bidang_id', $user->bidang_id);
                }
            }
        }

        $filterNota = function($month) use ($user, $tahun) {
            return function ($q) use ($user, $tahun, $month) {
                $q->whereYear('nota_dinas.tanggal_mulai', $tahun)->whereMonth('nota_dinas.tanggal_mulai', $month);
                if ($user) {
                    if ($user->role->name === 'kepala_sub_bidang') {
                        $q->where('nota_dinas.sub_bidang_id', $user->sub_bidang_id);
                    } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                        if ($user->bidang_id) {
                            $q->where('nota_dinas.bidang_id', $user->bidang_id);
                        }
                    }
                }
            };
        };

        $rekapPegawai = $queryPeg
            ->withCount([
                'notaDinas as jan' => $filterNota(1),
                'notaDinas as feb' => $filterNota(2),
                'notaDinas as mar' => $filterNota(3),
                'notaDinas as apr' => $filterNota(4),
                'notaDinas as mei' => $filterNota(5),
                'notaDinas as jun' => $filterNota(6),
                'notaDinas as jul' => $filterNota(7),
                'notaDinas as ags' => $filterNota(8),
                'notaDinas as sep' => $filterNota(9),
                'notaDinas as okt' => $filterNota(10),
                'notaDinas as nov' => $filterNota(11),
                'notaDinas as des' => $filterNota(12),
                'notaDinas as total' => function ($q) use ($user, $tahun) {
                    $q->whereYear('nota_dinas.tanggal_mulai', $tahun);
                    if ($user) {
                        if ($user->role->name === 'kepala_sub_bidang') {
                            $q->where('nota_dinas.sub_bidang_id', $user->sub_bidang_id);
                        } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                            if ($user->bidang_id) {
                                $q->where('nota_dinas.bidang_id', $user->bidang_id);
                            }
                        }
                    }
                },
            ])
            ->orderBy('total', 'desc')
            ->get();

        return view('pages.monev.rekap-pegawai', compact('rekapPegawai', 'tahun', 'availableYears'));
    }

    /**
     * AJAX endpoint: rekap perjalanan pegawai per tahun (breakdown bulanan)
     * GET /dashboard/rekap-pegawai-tahunan?tahun=2026
     */
    public function rekapByTahun(Request $request)
    {
        $tahun = (int) $request->input('tahun', TahunHelper::activeYearInt());

        $user = auth()->user();
        $queryPeg = Pegawai::where('dinas_id', $user?->dinas_id);
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                $queryPeg->whereHas('subKegiatans', function ($q) use ($user) {
                    $q->where('sub_bidang_id', $user->sub_bidang_id);
                });
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $queryPeg->where('bidang_id', $user->bidang_id);
                }
            }
        }

        $filterNota = function($month) use ($user, $tahun) {
            return function ($q) use ($user, $tahun, $month) {
                $q->whereYear('nota_dinas.tanggal_mulai', $tahun)->whereMonth('nota_dinas.tanggal_mulai', $month);
                if ($user) {
                    if ($user->role->name === 'kepala_sub_bidang') {
                        $q->where('nota_dinas.sub_bidang_id', $user->sub_bidang_id);
                    } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                        if ($user->bidang_id) {
                            $q->where('nota_dinas.bidang_id', $user->bidang_id);
                        }
                    }
                }
            };
        };

        $pegawais = $queryPeg
            ->withCount([
                'notaDinas as jan' => $filterNota(1),
                'notaDinas as feb' => $filterNota(2),
                'notaDinas as mar' => $filterNota(3),
                'notaDinas as apr' => $filterNota(4),
                'notaDinas as mei' => $filterNota(5),
                'notaDinas as jun' => $filterNota(6),
                'notaDinas as jul' => $filterNota(7),
                'notaDinas as ags' => $filterNota(8),
                'notaDinas as sep' => $filterNota(9),
                'notaDinas as okt' => $filterNota(10),
                'notaDinas as nov' => $filterNota(11),
                'notaDinas as des' => $filterNota(12),
                'notaDinas as total' => function ($q) use ($user, $tahun) {
                    $q->whereYear('nota_dinas.tanggal_mulai', $tahun);
                    if ($user) {
                        if ($user->role->name === 'kepala_sub_bidang') {
                            $q->where('nota_dinas.sub_bidang_id', $user->sub_bidang_id);
                        } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                            if ($user->bidang_id) {
                                $q->where('nota_dinas.bidang_id', $user->bidang_id);
                            }
                        }
                    }
                },
            ])
            ->orderBy('total', 'desc')
            ->get()
            ->map(fn($p) => [
                'nama'  => $p->nama,
                'nip'   => $p->nip ?? '-',
                'jan'   => $p->jan,
                'feb'   => $p->feb,
                'mar'   => $p->mar,
                'apr'   => $p->apr,
                'mei'   => $p->mei,
                'jun'   => $p->jun,
                'jul'   => $p->jul,
                'ags'   => $p->ags,
                'sep'   => $p->sep,
                'okt'   => $p->okt,
                'nov'   => $p->nov,
                'des'   => $p->des,
                'total' => $p->total,
            ]);

        return response()->json([
            'tahun'    => $tahun,
            'pegawais' => $pegawais,
        ]);
    }

    /**
     * AJAX endpoint: rekap perjalanan pegawai per bulan & tahun
     * GET /dashboard/rekap-pegawai?bulan=5&tahun=2026
     */
    public function rekapByBulan(Request $request)
    {
        $user = auth()->user();
        $bulanAwal  = (int) $request->input('bulan_awal', $request->input('bulan', now()->month));
        $bulanAkhir = (int) $request->input('bulan_akhir', $request->input('bulan', now()->month));
        $tahun      = (int) $request->input('tahun', TahunHelper::activeYearInt());

        if ($bulanAwal > $bulanAkhir) {
            $temp = $bulanAwal;
            $bulanAwal = $bulanAkhir;
            $bulanAkhir = $temp;
        }

        $tanggalAwal = Carbon::createFromDate($tahun, $bulanAwal, 1)->startOfMonth();
        $tanggalAkhir = Carbon::createFromDate($tahun, $bulanAkhir, 1)->endOfMonth();

        $awalBulan = $tanggalAwal->toDateString();
        $akhirBulan = $tanggalAkhir->toDateString();

        if ($bulanAwal === $bulanAkhir) {
            $namaBulan = $tanggalAwal->translatedFormat('F Y');
        } else {
            $namaBulan = $tanggalAwal->translatedFormat('F') . ' - ' . $tanggalAkhir->translatedFormat('F Y');
        }

        $queryPeg = Pegawai::query();
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                $queryPeg->whereHas('subKegiatans', function ($q) use ($user) {
                    $q->where('sub_bidang_id', $user->sub_bidang_id);
                });
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $queryPeg->where('bidang_id', $user->bidang_id);
                }
            }
        }

        $pegawais = $queryPeg->withCount([
            'notaDinas' => function ($query) use ($awalBulan, $akhirBulan, $user) {
                $query->whereBetween('nota_dinas.tanggal_mulai', [$awalBulan, $akhirBulan]);
                if ($user) {
                    if ($user->role->name === 'kepala_sub_bidang') {
                        $query->where('nota_dinas.sub_bidang_id', $user->sub_bidang_id);
                    } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                        if ($user->bidang_id) {
                            $query->where('nota_dinas.bidang_id', $user->bidang_id);
                        }
                    }
                }
            }
        ])
            ->orderBy('nota_dinas_count', 'desc')
            ->take(10)
            ->get()
            ->map(fn($p) => [
                'nama'             => $p->nama,
                'nip'              => $p->nip ?? '-',
                'jabatan'          => $p->jabatan ?? '-',
                'nota_dinas_count' => $p->nota_dinas_count,
            ]);

        return response()->json([
            'namaBulan' => $namaBulan,
            'pegawais'  => $pegawais,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $bulanAwal  = (int) $request->input('bulan_awal', now()->month);
        $bulanAkhir = (int) $request->input('bulan_akhir', now()->month);
        $tahun      = (int) $request->input('tahun', TahunHelper::activeYearInt());

        if ($bulanAwal > $bulanAkhir) {
            $temp = $bulanAwal;
            $bulanAwal = $bulanAkhir;
            $bulanAkhir = $temp;
        }

        $tanggalAwal = Carbon::createFromDate($tahun, $bulanAwal, 1)->startOfMonth();
        $tanggalAkhir = Carbon::createFromDate($tahun, $bulanAkhir, 1)->endOfMonth();

        $awalBulan = $tanggalAwal->toDateString();
        $akhirBulan = $tanggalAkhir->toDateString();

        $user = auth()->user();
        $queryNota = NotaDinas::with('pegawais')
            ->whereBetween('tanggal_mulai', [$awalBulan, $akhirBulan])
            ->orderBy('tanggal_mulai', 'asc');

        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if (!$user->sub_bidang_id) {
                    $queryNota->whereRaw('1 = 0');
                } else {
                    $queryNota->where('sub_bidang_id', $user->sub_bidang_id);
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $queryNota->where('bidang_id', $user->bidang_id);
                }
            }
        }

        $notaDinasList = $queryNota->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Perjalanan Dinas');

        // Headers
        $headers = ['Tanggal Berangkat', 'Nama Pegawai', 'NIP', 'Keperluan', 'Tujuan'];
        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
            
            $sheet->getStyle($colLetter . '1')->getFont()->setBold(true);
            $sheet->getStyle($colLetter . '1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE2EFDA'); // Subtle light green background
        }

        $rowNum = 2;
        foreach ($notaDinasList as $nota) {
            foreach ($nota->pegawais as $pegawai) {
                $sheet->setCellValue('A' . $rowNum, Carbon::parse($nota->tanggal_mulai)->format('d-m-Y'));
                $sheet->setCellValue('B' . $rowNum, $pegawai->nama);
                $sheet->setCellValue('C' . $rowNum, $pegawai->nip ?? '-');
                $sheet->setCellValue('D' . $rowNum, $nota->kegiatan ?? $nota->perihal ?? '-');
                $sheet->setCellValue('E' . $rowNum, $nota->lokasi ?? '-');
                $rowNum++;
            }
        }

        foreach (range(1, 5) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $styleArray = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ];
        if ($rowNum > 2) {
            $sheet->getStyle('A1:E' . ($rowNum - 1))->applyFromArray($styleArray);
        }

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');

        if ($bulanAwal === $bulanAkhir) {
            $namaBulanFile = $tanggalAwal->translatedFormat('F_Y');
        } else {
            $namaBulanFile = $tanggalAwal->translatedFormat('F') . '_s.d_' . $tanggalAkhir->translatedFormat('F_Y');
        }
        $filename = 'Rekap_Perjalanan_Pegawai_' . $namaBulanFile . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
