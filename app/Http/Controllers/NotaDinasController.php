<?php

namespace App\Http\Controllers;

use App\Helpers\TahunHelper;
use App\Models\NotaDinas;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\Spt;
use App\Models\SubKegiatan;
use App\Models\User;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class NotaDinasController extends Controller
{
    public function cetakNotaDinas(NotaDinas $nota)
    {
        $pdf = Pdf::loadView('pages.nota_dinas.pdf', compact('nota'))
            ->setPaper('A4', 'portrait');

        return $pdf->stream('nota_dinas.pdf');
    }

    public function arsip(Request $request)
    {
        $user = auth()->user();
        $activeTahun = TahunHelper::activeYear();
        $query = NotaDinas::with(['spt', 'sppd']);
        TahunHelper::filterNotaDinas($query, $activeTahun);

        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if (!$user->sub_bidang_id) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where('sub_bidang_id', $user->sub_bidang_id);
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin', 'user'])) {
                if ($user->bidang_id) {
                    $query->where('bidang_id', $user->bidang_id);
                }
            }
            // kepala_badan & sekretaris_badan: lihat semua tanpa filter unit
            // karena dinas_id bisa null di user maupun di nota_dinas
        }

        $notaDinas = $query->latest()->paginate(10, ['*'], 'nota_page')->withQueryString();

        $sptQuery = Spt::with(['pegawais', 'subKegiatan', 'notaDinas']);
        TahunHelper::filterSpt($sptQuery, $activeTahun);

        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if (!$user->sub_bidang_id) {
                    $sptQuery->whereRaw('1 = 0');
                } else {
                    $sptQuery->where('sub_bidang_id', $user->sub_bidang_id);
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin', 'user'])) {
                if ($user->bidang_id) {
                    $sptQuery->where('bidang_id', $user->bidang_id);
                }
            }
            // kepala_badan & sekretaris_badan: lihat semua tanpa filter unit
        }

        $spts = $sptQuery->latest()->paginate(10, ['*'], 'spt_page')->withQueryString();

        return view('pages.arsip.index', compact('notaDinas', 'spts'));
    }


    public function index()
    {
        $user = auth()->user();
        $activeTahun = TahunHelper::activeYear();
        $query = NotaDinas::with([
            'subKegiatan',
            'kepada',
            'melalui'
        ]);
        TahunHelper::filterNotaDinas($query, $activeTahun);

        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if (!$user->sub_bidang_id) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where('sub_bidang_id', $user->sub_bidang_id);
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin', 'user'])) {
                if ($user->bidang_id) {
                    $query->where('bidang_id', $user->bidang_id);
                }
            } elseif (in_array($user->role->name, ['kepala_badan', 'sekretaris_badan'])) {
                if ($user->dinas_id) {
                    $query->where('dinas_id', $user->dinas_id);
                }
            }
        }

        $notaDinas = $query->latest()->paginate(10);

        $querySub = SubKegiatan::query();
        if (!TahunHelper::isAll()) {
            $querySub->where('tahun_anggaran', TahunHelper::activeYearInt());
        }
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if ($user->sub_bidang_id) {
                    $querySub->where('sub_bidang_id', $user->sub_bidang_id);
                } else {
                    $querySub->whereRaw('1 = 0');
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $querySub->where('bidang_id', $user->bidang_id);
                }
            }
        }
        $subKegiatans = $querySub
            ->orderByRaw('CASE WHEN tahun_anggaran = ? THEN 0 ELSE 1 END, tahun_anggaran DESC, nomor_rekening ASC', [TahunHelper::activeYearInt()])
            ->get();
        $queryPeg = Pegawai::query();
        if ($user && $user->bidang_id) {
            $queryPeg->where('bidang_id', $user->bidang_id);
        }
        $pegawais = $queryPeg->get();

        return view('pages.nota_dinas.index', compact(
            'notaDinas',
            'subKegiatans',
            'pegawais'
        ));
    }

    public function createPegawai($notaId)
    {
        $nota = NotaDinas::findOrFail($notaId);
        $user = auth()->user();
        $queryPeg = Pegawai::query();
        if ($user && $user->bidang_id) {
            $queryPeg->where('bidang_id', $user->bidang_id);
        }
        $pegawai = $queryPeg->get();

        return view('nota-dinas.pegawai.create', compact('nota', 'pegawai'));
    }
    public function storePegawai(Request $request, $notaId)
    {
        $nota = NotaDinas::findOrFail($notaId);

        $nota->pegawais()->syncWithoutDetaching($request->pegawai_ids);

        return back()->with('success', 'Pegawai ditambahkan');
    }
    public function destroyPegawai($notaId, $pegawaiId)
    {
        $nota = NotaDinas::findOrFail($notaId);

        $nota->pegawais()->detach($pegawaiId);

        return back()->with('success', 'Pegawai dihapus');
    }

    public function create()
    {
        $querySub = SubKegiatan::query();
        $user = auth()->user();
        if ($user) {
            if ($user->role->name === 'kepala_sub_bidang') {
                if ($user->sub_bidang_id) {
                    $querySub->where('sub_bidang_id', $user->sub_bidang_id);
                } else {
                    $querySub->whereRaw('1 = 0');
                }
            } elseif (in_array($user->role->name, ['kepala_bidang', 'admin'])) {
                if ($user->bidang_id) {
                    $querySub->where('bidang_id', $user->bidang_id);
                }
            }
        }
        $subKegiatans = $querySub
            ->orderByRaw('CASE WHEN tahun_anggaran = ? THEN 0 ELSE 1 END, tahun_anggaran DESC, nomor_rekening ASC', [(int) date('Y')])
            ->get();

        $kepalaBadan = Pegawai::where('jabatan', 'like', 'Kepala Badan%')->get();

        // Filter kepala bidang: ambil pegawai dari user yang punya role kepala_bidang
        // dan bidang_id yang sama dengan user yang sedang login
        $kepalaBidangUserIds = User::whereHas('role', fn($q) => $q->where('name', 'kepala_bidang'))
            ->where('bidang_id', $user->bidang_id)
            ->whereNotNull('pegawai_id')
            ->pluck('pegawai_id');

        $kepalaBidang = Pegawai::whereIn('id', $kepalaBidangUserIds)->get();

        // Jika tidak ada kepala bidang via relasi user, fallback ke semua kepala bidang
        if ($kepalaBidang->isEmpty()) {
            $kepalaBidang = Pegawai::where('jabatan', 'like', 'Kepala Bidang%')->get();
        }

        // "Dari" = user yang sedang login (bukan dari jabatan di tabel pegawai)
        // dari_id diisi dari $user->pegawai_id (relasi user -> pegawai)
        $userLogin = $user->load('pegawai');

        $queryStaff = Pegawai::query();
        if ($user && $user->bidang_id) {
            $queryStaff->where('bidang_id', $user->bidang_id);
        }
        $staff = $queryStaff->get();

        return view('pages.nota_dinas.create', compact(
            'kepalaBadan',
            'kepalaBidang',
            'userLogin',
            'staff',
            'subKegiatans'
        ));
    }

    public function edit(NotaDinas $nota)
    {
        $user = auth()->user();

        // Hanya kasubid (pemilik sub_bidang yang sama) atau super_admin yang boleh edit
        if ($user->role->name === 'kepala_sub_bidang') {
            if ((int) $nota->sub_bidang_id !== (int) $user->sub_bidang_id) {
                abort(403, 'Anda tidak berhak mengedit nota dinas ini.');
            }
        } elseif (!in_array($user->role->name, ['super_admin', 'admin', 'kepala_bidang'])) {
            abort(403);
        }

        $querySub = SubKegiatan::query();
        if (!TahunHelper::isAll()) {
            $tahunAktif = TahunHelper::activeYearInt();
            $querySub->where(function ($q) use ($tahunAktif, $nota) {
                $q->where('tahun_anggaran', $tahunAktif)
                  ->orWhere('id', $nota->sub_kegiatan_id);
            });
        }
        if ($user->role->name === 'kepala_sub_bidang') {
            if ($user->sub_bidang_id) {
                $querySub->where('sub_bidang_id', $user->sub_bidang_id);
            } else {
                $querySub->whereRaw('1 = 0');
            }
        } elseif ($user->role->name !== 'super_admin') {
            if ($user->bidang_id) {
                $querySub->where('bidang_id', $user->bidang_id);
            }
        }
        $subKegiatans = $querySub
            ->orderByRaw('CASE WHEN tahun_anggaran = ? THEN 0 ELSE 1 END, tahun_anggaran DESC, nomor_rekening ASC', [TahunHelper::activeYearInt()])
            ->get();

        $kepalaBadan = Pegawai::where('jabatan', 'like', 'Kepala Badan%')->get();

        $kepalaBidangUserIds = User::whereHas('role', fn($q) => $q->where('name', 'kepala_bidang'))
            ->where('bidang_id', $user->bidang_id)
            ->whereNotNull('pegawai_id')
            ->pluck('pegawai_id');
        $kepalaBidang = Pegawai::whereIn('id', $kepalaBidangUserIds)->get();
        if ($kepalaBidang->isEmpty()) {
            $kepalaBidang = Pegawai::where('jabatan', 'like', 'Kepala Bidang%')->get();
        }

        $userLogin = $user->load('pegawai');

        $queryStaff = Pegawai::query();
        if ($user && $user->bidang_id) {
            $queryStaff->where('bidang_id', $user->bidang_id);
        }
        $staff = $queryStaff->get();

        $nota->load('pegawais');

        return view('pages.nota_dinas.edit', compact(
            'nota',
            'kepalaBadan',
            'kepalaBidang',
            'userLogin',
            'staff',
            'subKegiatans'
        ));
    }

    public function update(Request $request, NotaDinas $nota)
    {
        $user = auth()->user();

        if ($user->role->name === 'kepala_sub_bidang') {
            if ((int) $nota->sub_bidang_id !== (int) $user->sub_bidang_id) {
                abort(403, 'Anda tidak berhak mengubah nota dinas ini.');
            }
        } elseif (!in_array($user->role->name, ['super_admin', 'admin', 'kepala_bidang'])) {
            abort(403);
        }

        $validated = $request->validate([
            'sub_kegiatan_id'  => 'required|exists:sub_kegiatans,id',
            'tanggal'          => 'required|date',
            'kepada_id'        => 'required|exists:pegawais,id',
            'dari_id'          => 'required|exists:pegawais,id',
            'melalui_id'       => 'nullable|exists:pegawais,id',
            'tembusan'         => 'nullable|string',
            'perihal'          => 'required|string',
            'lokasi'           => 'required|string',
            'jenis_perjalanan' => 'required|in:dalam_daerah,luar_daerah',
            'tanggal_mulai'    => 'required|date',
            'tanggal_selesai'  => 'nullable|date',
            'pegawai_ids'      => 'nullable|array',
            'pegawai_ids.*'    => 'exists:pegawais,id',
            'kegiatan'         => 'required|string',
            'asal_undangan'    => 'nullable|string',
            'sifat'            => 'nullable|string',
            'lampiran'         => 'nullable|string',
        ]);

        $nota->update([
            'sub_kegiatan_id'  => $validated['sub_kegiatan_id'],
            'tanggal'          => $validated['tanggal'],
            'kepada_id'        => $validated['kepada_id'],
            'dari_id'          => $validated['dari_id'],
            'melalui_id'       => $validated['melalui_id'] ?? null,
            'tembusan'         => $validated['tembusan'] ?? null,
            'perihal'          => $validated['perihal'],
            'lokasi'           => $validated['lokasi'],
            'jenis_perjalanan' => $validated['jenis_perjalanan'],
            'tanggal_mulai'    => $validated['tanggal_mulai'],
            'tanggal_selesai'  => $validated['tanggal_selesai'] ?? null,
            'kegiatan'         => $validated['kegiatan'],
            'asal_undangan'    => $validated['asal_undangan'],
            'sifat'            => $validated['sifat'] ?? null,
            'lampiran'         => $validated['lampiran'] ?? null,
            'status'           => NotaDinas::STATUS_TERSIMPAN,
            'revisi'           => null,
        ]);

        if (isset($validated['pegawai_ids'])) {
            $nota->pegawais()->sync($validated['pegawai_ids']);
        }

        return redirect()->route('nota-dinas.index')
            ->with('success', 'Nota dinas berhasil diperbarui.');
    }

    public function destroy(NotaDinas $nota)
    {
        $user = auth()->user();

        if ($user->role->name === 'kepala_sub_bidang') {
            if ((int) $nota->sub_bidang_id !== (int) $user->sub_bidang_id) {
                abort(403, 'Anda tidak berhak menghapus nota dinas ini.');
            }
        } elseif (!in_array($user->role->name, ['super_admin', 'admin', 'kepala_bidang'])) {
            abort(403);
        }

        $nota->pegawais()->detach();
        $nota->delete();

        return redirect()->route('nota-dinas.index')
            ->with('success', 'Nota dinas berhasil dihapus.');
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'sub_kegiatan_id' => 'required|exists:sub_kegiatans,id',
            'tanggal' => 'required|date',
            'kepada_id' => 'required|exists:pegawais,id',
            'dari_id' => 'required|exists:pegawais,id',
            'melalui_id' => 'nullable|exists:pegawais,id',
            'tembusan' => 'nullable|string',
            'perihal' => 'required|string',
            'lokasi' => 'required|string',
            'jenis_perjalanan' => 'required|in:dalam_daerah,luar_daerah',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'nullable|date',
            'pegawai_ids' => 'nullable|array',
            'pegawai_ids.*' => 'exists:pegawais,id',
            'kegiatan' => 'required|string',
            'asal_undangan'    => 'nullable|string',
            'sifat' => 'nullable|string',
            'lampiran' => 'nullable|string'
        ]);

        $user = auth()->user();
        $nota = NotaDinas::create([
            'nomor_urut' => $request->nomor_urut ?? null,
            'asal_undangan' => $validated['asal_undangan'],
            'sub_kegiatan_id' => $validated['sub_kegiatan_id'],
            'tanggal' => $validated['tanggal'],
            'kepada_id' => $validated['kepada_id'],
            'dari_id' => $validated['dari_id'],
            'melalui_id' => $validated['melalui_id'] ?? null,
            'tembusan' => $validated['tembusan'] ?? null,
            'perihal' => $validated['perihal'],
            'lokasi' => $validated['lokasi'],
            'jenis_perjalanan' => $validated['jenis_perjalanan'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
            'kegiatan' => $validated['kegiatan'],
            'status' => NotaDinas::STATUS_TERSIMPAN,
            'sifat' => $validated['sifat'],
            'lampiran' => $validated['lampiran'],
            'dinas_id' => $user->dinas_id ?? null,
            'bidang_id' => $user->bidang_id ?? null,
            'sub_bidang_id' => $user->sub_bidang_id ?? null,
        ]);

        if (!empty($validated['pegawai_ids'])) {
            $nota->pegawais()->syncWithoutDetaching($validated['pegawai_ids']);
        }

        return redirect()->route('nota-dinas.index')
            ->with('success', 'Nota dinas berhasil disimpan.');
    }

    public function preview(NotaDinas $nota)
    {
        $nota->load('pegawais');

        $grouped = $nota->pegawais
            ->groupBy('jabatan')
            ->map(function ($items) {
                return $items->count();
            });

        $user = auth()->user();
        $queryPeg = Pegawai::query();
        if ($user && $user->bidang_id) {
            $queryPeg->where('bidang_id', $user->bidang_id);
        }
        $pegawais = $queryPeg->get();

        return view('pages.nota_dinas.preview', [
            'nota' => $nota,
            'groupedPegawai' => $grouped,
            'pegawais' => $pegawais
        ]);
    }
}
