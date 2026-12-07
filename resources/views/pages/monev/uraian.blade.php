@extends('layouts.app')
@section('title', 'Uraian & OK Tujuan Perjalanan Dinas')

@section('content')
    <x-common.page-breadcrumb pageTitle="Uraian & OK Perjalanan Dinas" />

    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
                {{ session('error') }}
            </div>
        @endif

        <!-- Filter & Header Card -->
        <x-common.component-card>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="w-full md:w-44">
                    <label for="select-tahun" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-2">
                        Tahun Anggaran:
                    </label>
                    <select id="select-tahun" class="w-full text-sm rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-200 px-3 py-2.5 focus:ring-2 focus:ring-blue-500 focus:outline-none transition font-semibold">
                        @foreach ($availableYears as $yr)
                            <option value="{{ $yr }}" {{ (string) $selectedTahun === (string) $yr ? 'selected' : '' }}>
                                {{ $yr }}
                            </option>
                        @endforeach
                        <option value="all" {{ $selectedTahun === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                    </select>
                </div>

                <div class="flex-1">
                    <label for="select-sub-kegiatan" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-2">
                        Pilih Sub Kegiatan:
                    </label>
                    <select id="select-sub-kegiatan" class="w-full text-sm rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-200 px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
                        @forelse ($allSubKegiatans as $sub)
                            <option value="{{ $sub->id }}" {{ $selectedSubId == $sub->id ? 'selected' : '' }}>
                                [TA {{ $sub->tahun_anggaran ?? date('Y') }}] {{ $sub->nomor_rekening }} - {{ $sub->nama_kegiatan }} (PPTK: {{ $sub->pptk_nama }})
                            </option>
                        @empty
                            <option value="">-- Tidak ada Sub Kegiatan pada tahun ini --</option>
                        @endforelse
                    </select>
                </div>

                @if ($selectedSubKegiatan)
                    <div class="flex items-end">
                        <x-ui.button id="btn-tambah" @click="$dispatch('open-uraian-modal')" variant="primary" class="flex items-center gap-2 whitespace-nowrap">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Tambah Uraian
                        </x-ui.button>
                    </div>
                @endif
            </div>
        </x-common.component-card>

        @if ($selectedSubKegiatan)
            @php
                $totalKoefisien = $selectedSubKegiatan->uraians->sum('ok_total');
                $totalOkMurni = $selectedSubKegiatan->uraians->sum('ok_murni');
                $totalOkTerpakai = $selectedSubKegiatan->uraians->sum('ok_terpakai');
                $sisaOk = $totalKoefisien - $totalOkTerpakai;

                $totalPaguMurni = $selectedSubKegiatan->uraians->sum('pagu_murni');
                $totalPagu = $selectedSubKegiatan->pagu ?? $selectedSubKegiatan->uraians->sum('total_anggaran');
                $selisihPaguTotal = $totalPagu - $totalPaguMurni;
                $totalRealisasi = $selectedSubKegiatan->realisasi ?? $selectedSubKegiatan->uraians->sum('anggaran_terpakai');
                $sisaPagu = $totalPagu - $totalRealisasi;
            @endphp

            <!-- Summary KPI Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="bg-white dark:bg-gray-800 rounded-xl p-5 border border-gray-100 dark:border-gray-700/60 shadow-sm flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pagu Berjalan &amp; Realisasi</span>
                        <div id="kpi-pagu-total" class="text-xl font-bold text-gray-900 dark:text-white mt-0.5">
                            Rp {{ number_format($totalPagu, 0, ',', '.') }}
                        </div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 flex flex-wrap items-center gap-x-2">
                            <span id="kpi-pagu-murni">Murni (DPA): Rp {{ number_format($totalPaguMurni, 0, ',', '.') }}</span>
                            <span id="kpi-pagu-perubahan" class="font-semibold {{ $selisihPaguTotal > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($selisihPaguTotal < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-400') }}">
                                {{ $selisihPaguTotal != 0 ? (($selisihPaguTotal > 0 ? '(+' : '(') . 'Rp ' . number_format($selisihPaguTotal, 0, ',', '.') . ')') : '' }}
                            </span>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1.5 flex flex-wrap items-center gap-x-2">
                            <span id="kpi-pagu-realisasi" class="text-emerald-600 dark:text-emerald-400 font-semibold">Realisasi: Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</span>
                            <span>•</span>
                            <span id="kpi-pagu-sisa" class="font-semibold">Sisa: Rp {{ number_format($sisaPagu, 0, ',', '.') }}</span>
                        </div>
                        <div id="kpi-realisasi-split" class="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5"></div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-5 border border-gray-100 dark:border-gray-700/60 shadow-sm flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Monitoring OK (Orang / Kali)</span>
                        <div id="kpi-ok-total" class="text-xl font-bold text-gray-900 dark:text-white mt-0.5">
                            {{ $totalKoefisien }} <span class="text-sm font-medium text-gray-500">OK Aktif</span>
                        </div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            <span id="kpi-ok-murni">Murni (DPA): {{ $totalOkMurni }} OK</span>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-2">
                            <span id="kpi-ok-terpakai" class="text-blue-600 dark:text-blue-400 font-semibold">Terpakai: {{ $totalOkTerpakai }} OK</span>
                            <span>•</span>
                            <span id="kpi-ok-sisa" class="font-semibold {{ $sisaOk < 0 ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400' }}">Sisa: {{ $sisaOk }} OK</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-5 border border-gray-100 dark:border-gray-700/60 shadow-sm flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">PPTK / Penanggung Jawab</span>
                            <span id="kpi-tahun-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                TA {{ $selectedSubKegiatan->tahun_anggaran ?? date('Y') }}
                            </span>
                        </div>
                        <div id="kpi-pptk-nama" class="text-base font-bold text-gray-900 dark:text-white mt-0.5">
                            {{ $selectedSubKegiatan->pptk_nama }}
                        </div>
                        <div id="kpi-pptk-jabatan" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            {{ $selectedSubKegiatan->pegawai?->jabatan ?? 'Penanggung Jawab Sub Kegiatan' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Main Uraian -->
            <x-common.component-card title="Daftar Uraian & OK Tujuan Perjalanan Dinas">
                <div id="container-uraian" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-sm font-semibold text-gray-600 dark:text-gray-400" id="nama-sub-kegiatan">
                            [TA {{ $selectedSubKegiatan->tahun_anggaran ?? date('Y') }}] {{ $selectedSubKegiatan->nomor_rekening }} — {{ $selectedSubKegiatan->nama_kegiatan }}
                        </h4>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            Gunakan tombol <b class="text-indigo-600 dark:text-indigo-400">Perubahan / DPPA</b> untuk mencatat revisi pagu tanpa menghapus histori DPA Murni.
                        </span>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="w-full text-sm text-left border-collapse" id="table-uraian">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-semibold border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="px-3 py-3.5 text-center w-12">No</th>
                                    <th class="px-4 py-3.5">Uraian / Tujuan Perjalanan</th>
                                    <th class="px-3 py-3.5 text-center">OK (Aktif / Pakai / Sisa)</th>
                                    <th class="px-4 py-3.5 text-right">Harga Satuan</th>
                                    <th class="px-4 py-3.5 text-right">Pagu Murni (DPA)</th>
                                    <th class="px-4 py-3.5 text-right">Perubahan (+/-)</th>
                                    <th class="px-4 py-3.5 text-right">Pagu Aktif (Berjalan)</th>
                                    <th class="px-4 py-3.5 text-right">Realisasi SPJ</th>
                                    <th class="px-4 py-3.5 text-right">Sisa Pagu</th>
                                    <th class="px-3 py-3.5 text-center w-28">Progres</th>
                                    <th class="px-3 py-3.5 text-center w-40">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <!-- Loaded via JS Ajax for dynamic update -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </x-common.component-card>
        @else
            <div class="bg-white dark:bg-gray-800 rounded-xl p-12 text-center text-gray-500 border border-gray-100 dark:border-gray-700">
                <svg class="w-12 h-12 mx-auto text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-base font-medium">Belum ada Sub Kegiatan pada tahun anggaran ini.</p>
                <a href="{{ route('sub-kegiatan.index', ['tahun' => $selectedTahun !== 'all' ? $selectedTahun : date('Y')]) }}"
                    class="inline-flex items-center gap-2 mt-4 px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                    Kelola / Tambah Sub Kegiatan di Master
                </a>
            </div>
        @endif
    </div>

    @if ($selectedSubKegiatan)
        <!-- Modal Form Uraian (Tambah / Edit) -->
        <x-ui.modal @open-uraian-modal.window="
                open = true;
                const data = $event.detail || {};
                $nextTick(() => {
                    const form = document.getElementById('form-uraian');
                    const title = document.getElementById('modal-title');
                    const methodField = document.getElementById('form-method');
                    const createOnlyFields = document.getElementById('uraian-create-only-fields');

                    if (data.id) {
                        title.innerText = 'Edit Uraian';
                        form.action = `/monev/uraian/${data.id}`;
                        methodField.value = 'PUT';
                        if (createOnlyFields) createOnlyFields.classList.add('hidden');

                        document.getElementById('modal-uraian-id').value = data.id;
                        document.getElementById('modal-sub-id').value = data.sub_kegiatan_id;
                        document.getElementById('input-uraian').value = data.uraian;
                        document.getElementById('input-ok-total').value = data.ok_total;
                        document.getElementById('input-ok-terpakai').value = data.ok_terpakai;
                        document.getElementById('input-harga-satuan').value = data.harga_satuan;
                        document.getElementById('input-total-anggaran').value = data.total_anggaran;
                        document.getElementById('input-anggaran-terpakai').value = data.anggaran_terpakai;
                    } else {
                        title.innerText = 'Tambah Uraian Baru';
                        form.action = '{{ route('uraian.store') }}';
                        methodField.value = 'POST';
                        form.reset();
                        if (createOnlyFields) createOnlyFields.classList.remove('hidden');
                        document.getElementById('modal-sub-id').value = $('#select-sub-kegiatan').val() || '{{ $selectedSubKegiatan->id }}';
                        document.getElementById('modal-uraian-id').value = '';
                        document.getElementById('input-ok-terpakai').value = 0;
                        document.getElementById('input-anggaran-terpakai').value = 0;
                        document.getElementById('input-sumber-anggaran').value = 'DPA';
                        document.getElementById('input-tanggal-penetapan-create').value = '{{ now()->format('Y-m-d') }}';
                    }
                });
            " class="max-w-[620px]">
            <div class="p-6">
                <h3 class="mb-4 text-xl font-bold text-gray-800 dark:text-white" id="modal-title">Tambah Uraian</h3>
                <form id="form-uraian" action="{{ route('uraian.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="_method" id="form-method" value="POST">
                    <input type="hidden" name="id" id="modal-uraian-id">
                    <input type="hidden" name="sub_kegiatan_id" id="modal-sub-id" value="{{ $selectedSubKegiatan->id }}">

                    <div class="space-y-4">
                        <div>
                            <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Uraian / Tujuan Perjalanan Dinas</label>
                            <input type="text" name="uraian" id="input-uraian"
                                class="w-full px-4 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white"
                                required placeholder="Contoh: Monitoring dan Evaluasi Pelaksanaan Program Kebidangan ke Kab/Kota">
                        </div>

                        <div id="uraian-create-only-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-3.5 rounded-xl bg-blue-50/60 dark:bg-blue-950/20 border border-blue-100 dark:border-blue-900">
                            <div>
                                <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Sumber Anggaran Awal</label>
                                <select name="sumber_anggaran" id="input-sumber-anggaran"
                                    class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                                    <option value="DPA">DPA (Anggaran Murni)</option>
                                    <option value="DPPA">DPPA (Baru Ditambah di Perubahan)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Tanggal Penetapan</label>
                                <input type="date" name="tanggal_penetapan" id="input-tanggal-penetapan-create"
                                    value="{{ now()->format('Y-m-d') }}"
                                    class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                            </div>
                            <div>
                                <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Nomor Dokumen DPA/DPPA (Opsional)</label>
                                <input type="text" name="nomor_dokumen"
                                    class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white"
                                    placeholder="Misal: DPA/A.1/2026">
                            </div>
                            <div>
                                <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Catatan (Opsional)</label>
                                <input type="text" name="keterangan"
                                    class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white"
                                    placeholder="Penetapan anggaran awal...">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">OK Total (Target Perjalanan)</label>
                                <input type="number" name="ok_total" id="input-ok-total"
                                    class="w-full px-4 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white"
                                    required min="0" step="1" placeholder="Misal: 10">
                            </div>
                            <div>
                                <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">OK Terpakai (Realisasi)</label>
                                <input type="number" name="ok_terpakai" id="input-ok-terpakai"
                                    class="w-full px-4 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white"
                                    value="0" required min="0" step="1" disabled>
                            </div>
                        </div>

                        <div>
                            <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Harga Satuan (Rp per OK)</label>
                            <input type="number" name="harga_satuan" id="input-harga-satuan"
                                class="w-full px-4 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white"
                                required min="0" placeholder="Misal: 1500000">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Total Anggaran</label>
                                <input type="number" name="total_anggaran" id="input-total-anggaran"
                                    class="w-full px-4 py-2 text-sm border rounded-lg bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                    required min="0">
                            </div>
                            <div>
                                <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Anggaran Terpakai (Otomatis)</label>
                                <input type="number" name="anggaran_terpakai" id="input-anggaran-terpakai"
                                    class="w-full px-4 py-2 text-sm border rounded-lg bg-gray-100 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                    readonly required value="0">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 mt-6">
                        <x-ui.button type="button" @click="open = false" variant="outline">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="submit" variant="primary">
                            Simpan Uraian
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </x-ui.modal>

        <!-- Modal Perubahan / Pergeseran Anggaran (DPPA) -->
        <x-ui.modal @open-perubahan-modal.window="
                open = true;
                const d = $event.detail || {};
                $nextTick(() => {
                    const form = document.getElementById('form-perubahan');
                    form.action = `/monev/uraian/${d.id}/perubahan`;
                    document.getElementById('perubahan-uraian-nama').innerText = d.uraian || '-';
                    document.getElementById('perubahan-pagu-murni-txt').innerText = formatCurrencyGlobal(d.pagu_murni || 0) + ' (' + (d.ok_murni || 0) + ' OK)';
                    document.getElementById('perubahan-pagu-sekarang-txt').innerText = formatCurrencyGlobal(d.total_anggaran || 0) + ' (' + (d.ok_total || 0) + ' OK)';
                    document.getElementById('perubahan-realisasi-txt').innerText = formatCurrencyGlobal(d.anggaran_terpakai || 0) + ' (' + (d.ok_terpakai || 0) + ' OK)';
                    const sisaSekarang = (parseFloat(d.total_anggaran) || 0) - (parseFloat(d.anggaran_terpakai) || 0);
                    document.getElementById('perubahan-sisa-sekarang-txt').innerText = formatCurrencyGlobal(sisaSekarang);

                    document.getElementById('perubahan-prev-total').value = d.total_anggaran || 0;
                    document.getElementById('perubahan-realisasi-val').value = d.anggaran_terpakai || 0;
                    document.getElementById('perubahan-ok-total').value = d.ok_total || 0;
                    document.getElementById('perubahan-harga-satuan').value = d.harga_satuan || 0;
                    document.getElementById('perubahan-total-anggaran').value = d.total_anggaran || 0;
                    document.getElementById('perubahan-tanggal').value = '{{ now()->format('Y-m-d') }}';
                    document.getElementById('perubahan-nomor-dok').value = '';
                    document.getElementById('perubahan-keterangan').value = '';
                    updatePerubahanPreview();
                });
            " class="max-w-[650px]">
            <div class="p-6">
                <div class="mb-4 pb-3 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white flex items-center gap-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600 dark:bg-indigo-900/40 dark:text-indigo-300">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        </span>
                        Penetapan Perubahan / Pergeseran Anggaran (DPPA)
                    </h3>
                    <p id="perubahan-uraian-nama" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 mt-1"></p>
                </div>

                <!-- Ringkasan Posisi Saat Ini -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5 p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 text-xs">
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Pagu Murni (DPA)</span>
                        <span id="perubahan-pagu-murni-txt" class="font-bold text-gray-800 dark:text-gray-200"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Pagu Saat Ini</span>
                        <span id="perubahan-pagu-sekarang-txt" class="font-bold text-blue-700 dark:text-blue-300"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Realisasi SPJ</span>
                        <span id="perubahan-realisasi-txt" class="font-bold text-emerald-600 dark:text-emerald-400"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Sisa Saat Ini</span>
                        <span id="perubahan-sisa-sekarang-txt" class="font-bold text-amber-600 dark:text-amber-400"></span>
                    </div>
                </div>

                <form id="form-perubahan" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" id="perubahan-prev-total">
                    <input type="hidden" id="perubahan-realisasi-val">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Tahap Anggaran</label>
                            <select name="tahap" required
                                class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                                <option value="DPPA">DPPA (Perubahan)</option>
                                <option value="Pergeseran">Pergeseran Anggaran</option>
                            </select>
                        </div>
                        <div>
                            <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Tanggal Penetapan</label>
                            <input type="date" name="tanggal_penetapan" id="perubahan-tanggal" required
                                class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">No. Dokumen (Opsional)</label>
                            <input type="text" name="nomor_dokumen" id="perubahan-nomor-dok"
                                placeholder="No. DPPA / SK"
                                class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">OK Total Sesudah Perubahan</label>
                            <input type="number" name="ok_total" id="perubahan-ok-total" required min="0" step="1"
                                class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Harga Satuan (Rp / OK)</label>
                            <input type="number" name="harga_satuan" id="perubahan-harga-satuan" required min="0"
                                class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Total Pagu Sesudah Perubahan (Rp)</label>
                            <input type="number" name="total_anggaran" id="perubahan-total-anggaran" required min="0"
                                class="w-full px-3 py-2 text-sm font-bold border rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                        </div>
                    </div>

                    <!-- Live Preview Dampak Perubahan -->
                    <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900 text-xs">
                        <div>
                            <span class="text-indigo-700 dark:text-indigo-300 block">Selisih dari Pagu Sebelumnya:</span>
                            <span id="perubahan-selisih-preview" class="text-sm font-bold">-</span>
                        </div>
                        <div>
                            <span class="text-indigo-700 dark:text-indigo-300 block">Sisa Anggaran Setelah Perubahan:</span>
                            <span id="perubahan-sisa-baru-preview" class="text-sm font-bold">-</span>
                        </div>
                    </div>

                    <div>
                        <label class="block mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">Keterangan / Alasan Perubahan</label>
                        <input type="text" name="keterangan" id="perubahan-keterangan"
                            placeholder="Contoh: Penambahan pagu perjalanan dinas pada DPPA TA {{ $selectedSubKegiatan->tahun_anggaran ?? date('Y') }}"
                            class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <x-ui.button type="button" @click="open = false" variant="outline">Batal</x-ui.button>
                        <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">
                            Simpan Perubahan (DPPA)
                        </button>
                    </div>
                </form>
            </div>
        </x-ui.modal>

        <!-- Modal Riwayat (Tab 1: History Perubahan Anggaran DPA->DPPA, Tab 2: Riwayat SPJ) -->
        <x-ui.modal @open-history-modal.window="
                open = true;
                const data = $event.detail || {};
                $nextTick(() => {
                    document.getElementById('history-title').innerText = 'Riwayat Anggaran & SPJ: ' + (data.uraian || '');
                    renderHistoryModalContent(data);
                });
            " class="max-w-[920px]">
            <div class="p-6" x-data="{ tab: 'anggaran' }" @open-history-modal.window="tab = 'anggaran'">
                <div class="flex flex-wrap justify-between items-center gap-3 mb-4 border-b border-gray-100 dark:border-gray-800 pb-3">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white flex items-center gap-2" id="history-title">
                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Riwayat Anggaran &amp; SPJ
                    </h3>
                    <div class="flex gap-2">
                        <button type="button" @click="tab = 'anggaran'"
                            :class="tab === 'anggaran' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            History Perubahan Anggaran (DPA/DPPA)
                        </button>
                        <button type="button" @click="tab = 'spj'"
                            :class="tab === 'spj' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            Riwayat Perjalanan &amp; SPJ
                        </button>
                    </div>
                </div>

                <!-- Tab 1: History Perubahan Anggaran -->
                <div x-show="tab === 'anggaran'" class="overflow-x-auto max-h-[420px]">
                    <table class="w-full text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-800 sticky top-0">
                            <tr class="text-gray-500 font-semibold uppercase tracking-wider border-b border-gray-100 dark:border-gray-800">
                                <th class="px-3 py-2.5 text-left">Tanggal</th>
                                <th class="px-3 py-2.5 text-center">Tahap</th>
                                <th class="px-3 py-2.5 text-right">Pagu Sebelum</th>
                                <th class="px-3 py-2.5 text-right">Pagu Sesudah</th>
                                <th class="px-3 py-2.5 text-right">Selisih (+/-)</th>
                                <th class="px-3 py-2.5 text-right">Realisasi Saat Itu</th>
                                <th class="px-3 py-2.5 text-right">Sisa Sebelum &rarr; Sesudah</th>
                                <th class="px-3 py-2.5 text-left">Keterangan / Dokumen</th>
                            </tr>
                        </thead>
                        <tbody id="history-anggaran-body" class="divide-y divide-gray-100 dark:divide-gray-800">
                            <!-- Filled dynamically -->
                        </tbody>
                    </table>
                </div>

                <!-- Tab 2: Riwayat SPJ -->
                <div x-show="tab === 'spj'" x-cloak class="overflow-x-auto max-h-[420px]">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800 sticky top-0">
                            <tr class="text-gray-500 font-semibold uppercase tracking-wider text-xs border-b border-gray-100 dark:border-gray-800">
                                <th class="px-4 py-3 text-center w-12">No</th>
                                <th class="px-4 py-3 text-left">Pegawai</th>
                                <th class="px-4 py-3 text-left">No. SPT &amp; Sumber</th>
                                <th class="px-4 py-3 text-right">Total SPJ</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="history-table-body">
                            <!-- Filled dynamically -->
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end mt-6">
                    <x-ui.button type="button" @click="open = false" variant="outline">
                        Tutup
                    </x-ui.button>
                </div>
            </div>
        </x-ui.modal>
    @endif
@endsection

@push('scripts')
    <script>
        window._uraianItemsMap = {};

        function formatCurrencyGlobal(value) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(value || 0);
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function updatePerubahanPreview() {
            const prevTotal = parseFloat(document.getElementById('perubahan-prev-total')?.value) || 0;
            const realisasi = parseFloat(document.getElementById('perubahan-realisasi-val')?.value) || 0;
            const newTotal = parseFloat(document.getElementById('perubahan-total-anggaran')?.value) || 0;

            const selisih = newTotal - prevTotal;
            const sisaBaru = newTotal - realisasi;

            const selisihEl = document.getElementById('perubahan-selisih-preview');
            const sisaEl = document.getElementById('perubahan-sisa-baru-preview');

            if (selisihEl) {
                const sign = selisih > 0 ? '+' : '';
                selisihEl.innerText = sign + formatCurrencyGlobal(selisih);
                selisihEl.className = 'text-sm font-bold ' + (selisih > 0 ? 'text-emerald-600 dark:text-emerald-400' : (selisih < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-600'));
            }
            if (sisaEl) {
                sisaEl.innerText = formatCurrencyGlobal(sisaBaru) + (sisaBaru < 0 ? ' (Melebihi realisasi!)' : '');
                sisaEl.className = 'text-sm font-bold ' + (sisaBaru < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-indigo-700 dark:text-indigo-300');
            }
        }

        function renderHistoryModalContent(data) {
            // Render Tab 1: History Perubahan Anggaran
            const tbodyAnggaran = document.getElementById('history-anggaran-body');
            if (tbodyAnggaran) {
                tbodyAnggaran.innerHTML = '';
                const histories = data.histories || [];
                if (histories.length > 0) {
                    histories.forEach(h => {
                        const tgl = h.tanggal_penetapan ? String(h.tanggal_penetapan).substring(0, 10) : (h.created_at ? String(h.created_at).substring(0, 10) : '-');
                        const paguSebelum = parseFloat(h.pagu_sebelum) || 0;
                        const paguSesudah = parseFloat(h.pagu_sesudah) || 0;
                        const selisih = paguSesudah - paguSebelum;
                        const realisasiSaatItu = parseFloat(h.realisasi_saat_itu) || 0;
                        const sisaSebelum = parseFloat(h.sisa_sebelum) || 0;
                        const sisaSesudah = parseFloat(h.sisa_sesudah) || 0;

                        let badgeClass = 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300';
                        if (h.tahap === 'DPPA') badgeClass = 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300';
                        else if (h.tahap === 'Pergeseran') badgeClass = 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300';
                        else if (h.tahap === 'Koreksi') badgeClass = 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300';

                        const selisihSign = selisih > 0 ? '+' : '';
                        const selisihClass = selisih > 0 ? 'text-emerald-600 dark:text-emerald-400' : (selisih < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500');
                        const dokHtml = h.nomor_dokumen ? `<div class="font-mono text-[11px] text-gray-500">Dok: ${escapeHtml(h.nomor_dokumen)}</div>` : '';
                        const userHtml = h.user?.name ? `<div class="text-[10px] text-gray-400">Oleh: ${escapeHtml(h.user.name)}</div>` : '';

                        tbodyAnggaran.innerHTML += `
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
                                <td class="px-3 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">${escapeHtml(tgl)}</td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ${badgeClass}">${escapeHtml(h.tahap)}</span>
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-gray-600 dark:text-gray-400">
                                    ${formatCurrencyGlobal(paguSebelum)}
                                    <div class="text-[10px] text-gray-400">${h.ok_sebelum || 0} OK</div>
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold text-gray-900 dark:text-white">
                                    ${formatCurrencyGlobal(paguSesudah)}
                                    <div class="text-[10px] text-gray-400">${h.ok_sesudah || 0} OK</div>
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold ${selisihClass}">
                                    ${selisihSign}${formatCurrencyGlobal(selisih)}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-emerald-600 dark:text-emerald-400">
                                    ${formatCurrencyGlobal(realisasiSaatItu)}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-gray-700 dark:text-gray-300">
                                    ${formatCurrencyGlobal(sisaSebelum)} &rarr; <b>${formatCurrencyGlobal(sisaSesudah)}</b>
                                </td>
                                <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                    <div>${escapeHtml(h.keterangan || '-')}</div>
                                    ${dokHtml}${userHtml}
                                </td>
                            </tr>
                        `;
                    });
                } else {
                    tbodyAnggaran.innerHTML = `
                        <tr>
                            <td colspan="8" class="py-8 text-center text-gray-500 italic">
                                Belum ada riwayat perubahan anggaran tercatat.
                            </td>
                        </tr>
                    `;
                }
            }

            // Render Tab 2: Riwayat Perjalanan Dinas & SPJ
            const tbody = document.getElementById('history-table-body');
            if (tbody) {
                tbody.innerHTML = '';
                const rincians = data.spj_rincians || [];
                if (rincians.length > 0) {
                    rincians.forEach((rincian, index) => {
                        const sptObj = rincian.spt || rincian.nota_dinas?.spt;
                        const sptNomor = sptObj?.nomor_spt || '-';
                        const sptJenis = sptObj?.jenis_anggaran || 'DPA';
                        const sptId = sptObj?.id;
                        const pegawaiNama = rincian.pegawai?.nama || '-';
                        const pegawaiNip = rincian.pegawai?.nip || '-';
                        const pegawaiJabatan = rincian.pegawai?.jabatan || '-';
                        const totalBiaya = formatCurrencyGlobal(rincian.total || 0);

                        const jenisBadge = sptJenis === 'DPPA'
                            ? `<span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">DPPA</span>`
                            : `<span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">DPA</span>`;

                        let actionHtml = '-';
                        if (sptId) {
                            actionHtml = `<a href='/spj/${sptId}' class='px-3 py-1 bg-blue-100 hover:bg-blue-200 text-blue-800 text-xs font-semibold rounded-lg transition inline-flex items-center gap-1'>
                                <svg class='w-3.5 h-3.5' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M15 12a3 3 0 11-6 0 3 3 0 016 0z'></path><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z'></path></svg>
                                Detail SPJ
                            </a>`;
                        }

                        tbody.innerHTML += `
                            <tr class='border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50/50 dark:hover:bg-gray-800/50'>
                                <td class='px-4 py-3 text-center'>${index + 1}</td>
                                <td class='px-4 py-3'>
                                    <div class='font-medium text-gray-900 dark:text-white'>${escapeHtml(pegawaiNama)}</div>
                                    <div class='text-xs text-gray-400'>NIP. ${escapeHtml(pegawaiNip)} &bull; ${escapeHtml(pegawaiJabatan)}</div>
                                </td>
                                <td class='px-4 py-3 text-xs text-gray-600 dark:text-gray-300 font-mono'>
                                    ${escapeHtml(sptNomor)} ${jenisBadge}
                                </td>
                                <td class='px-4 py-3 text-right font-semibold text-blue-600 dark:text-blue-400'>${totalBiaya}</td>
                                <td class='px-4 py-3 text-center'>${actionHtml}</td>
                            </tr>
                        `;
                    });
                } else {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan='5' class='py-8 text-center text-gray-500 italic'>
                                Belum ada SPJ atau perjalanan dinas yang tercatat menggunakan pagu uraian ini.
                            </td>
                        </tr>
                    `;
                }
            }
        }

        $(function () {
            const $tahunSelect = $('#select-tahun');
            const $subKegiatanSelect = $('#select-sub-kegiatan');
            const $tableBody = $('#table-uraian tbody');

            function fetchUraian(id) {
                if (!id) return;

                $tableBody.html('<tr><td colspan="11" class="py-10 text-center text-gray-500">Memuat data uraian...</td></tr>');

                $.ajax({
                    url: `/monev/${id}`,
                    method: 'GET',
                    success: function (response) {
                        let uraians = [];
                        let subMeta = null;

                        if (Array.isArray(response)) {
                            uraians = response;
                        } else if (response && response.uraians) {
                            uraians = response.uraians;
                            subMeta = response.sub_kegiatan;
                        }

                        window._uraianItemsMap = {};

                        let totalKoefisien = 0;
                        let totalOkMurni = 0;
                        let totalOkTerpakai = 0;
                        let totalAnggaranSum = 0;
                        let totalMurniSum = 0;
                        let totalRealisasiSum = 0;

                        uraians.forEach(item => {
                            window._uraianItemsMap[item.id] = item;
                            totalKoefisien += (parseFloat(item.ok_total) || 0);
                            totalOkMurni += (parseFloat(item.ok_murni) || 0);
                            totalOkTerpakai += (parseFloat(item.ok_terpakai) || 0);
                            totalAnggaranSum += (parseFloat(item.total_anggaran) || 0);
                            totalMurniSum += (parseFloat(item.pagu_murni) || 0);
                            totalRealisasiSum += (parseFloat(item.anggaran_terpakai) || 0);
                        });

                        const sisaOk = totalKoefisien - totalOkTerpakai;
                        const totalPagu = subMeta ? subMeta.pagu : totalAnggaranSum;
                        const paguMurni = subMeta ? subMeta.pagu_murni : totalMurniSum;
                        const selisihPaguTotal = totalPagu - paguMurni;
                        const totalRealisasi = subMeta ? subMeta.realisasi : totalRealisasiSum;
                        const sisaPagu = totalPagu - totalRealisasi;

                        // Update KPI cards
                        $('#kpi-pagu-total').text(formatCurrencyGlobal(totalPagu));
                        $('#kpi-pagu-murni').text('Murni (DPA): ' + formatCurrencyGlobal(paguMurni));
                        if (selisihPaguTotal !== 0) {
                            const sign = selisihPaguTotal > 0 ? '+' : '';
                            $('#kpi-pagu-perubahan')
                                .text(`(${sign}${formatCurrencyGlobal(selisihPaguTotal)})`)
                                .attr('class', 'font-semibold ' + (selisihPaguTotal > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'));
                        } else {
                            $('#kpi-pagu-perubahan').text('');
                        }

                        $('#kpi-pagu-realisasi').text('Realisasi: ' + formatCurrencyGlobal(totalRealisasi));
                        $('#kpi-pagu-sisa').text('Sisa: ' + formatCurrencyGlobal(sisaPagu));

                        if (subMeta && (subMeta.realisasi_dpa > 0 || subMeta.realisasi_dppa > 0)) {
                            $('#kpi-realisasi-split').text(`Realisasi DPA: ${formatCurrencyGlobal(subMeta.realisasi_dpa)} • DPPA: ${formatCurrencyGlobal(subMeta.realisasi_dppa)}`);
                        } else {
                            $('#kpi-realisasi-split').text('');
                        }

                        $('#kpi-ok-total').html(`${Math.round(totalKoefisien)} <span class="text-sm font-medium text-gray-500">OK Aktif</span>`);
                        $('#kpi-ok-murni').text(`Murni (DPA): ${Math.round(subMeta ? subMeta.ok_murni : totalOkMurni)} OK`);
                        $('#kpi-ok-terpakai').text(`Terpakai: ${Math.round(totalOkTerpakai)} OK`);
                        $('#kpi-ok-sisa').text(`Sisa: ${Math.round(sisaOk)} OK`)
                            .attr('class', 'font-semibold ' + (sisaOk < 0 ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400'));

                        if (subMeta) {
                            $('#kpi-pptk-nama').text(subMeta.pptk_nama || '-');
                            $('#kpi-pptk-jabatan').text(subMeta.pptk_jabatan || 'Penanggung Jawab Sub Kegiatan');
                            $('#kpi-tahun-badge').text('TA ' + (subMeta.tahun_anggaran || '{{ date('Y') }}'));
                            $('#nama-sub-kegiatan').text(`[TA ${subMeta.tahun_anggaran || '{{ date('Y') }}'}] ${subMeta.nomor_rekening} — ${subMeta.nama_kegiatan}`);
                        }

                        $('#modal-sub-id').val(id);

                        let html = '';
                        if (uraians.length > 0) {
                            uraians.forEach((item, index) => {
                                const okMurni = Math.round(parseFloat(item.ok_murni)) || 0;
                                const okTotal = Math.round(parseFloat(item.ok_total)) || 0;
                                const okTerpakai = Math.round(parseFloat(item.ok_terpakai)) || 0;
                                const paguMurniItem = Math.round(parseFloat(item.pagu_murni)) || 0;
                                const totalAnggaran = Math.round(parseFloat(item.total_anggaran)) || 0;
                                const selisihItem = totalAnggaran - paguMurniItem;
                                const selisihOkItem = okTotal - okMurni;
                                const anggaranTerpakai = Math.round(parseFloat(item.anggaran_terpakai)) || 0;

                                const sisaKoefisien = okTotal - okTerpakai;
                                const sisaAnggaran = totalAnggaran - anggaranTerpakai;
                                const persen = totalAnggaran > 0
                                    ? Math.min(100, Math.round((anggaranTerpakai / totalAnggaran) * 100))
                                    : (okTotal > 0 ? Math.min(100, Math.round((okTerpakai / okTotal) * 100)) : 0);

                                const statusAnggaran = item.status_anggaran || 'DPA';
                                let statusBadge = `<span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">DPA Murni</span>`;
                                if (statusAnggaran === 'DPPA') {
                                    statusBadge = `<span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">DPPA Perubahan</span>`;
                                } else if (statusAnggaran === 'Pergeseran') {
                                    statusBadge = `<span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">Pergeseran</span>`;
                                }

                                let perubahanHtml = '<span class="text-gray-400">-</span>';
                                if (selisihItem !== 0 || selisihOkItem !== 0) {
                                    const signRp = selisihItem > 0 ? '+' : '';
                                    const signOk = selisihOkItem > 0 ? '+' : '';
                                    const cls = selisihItem >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400';
                                    perubahanHtml = `
                                        <div class="font-semibold ${cls}">${signRp}${formatCurrencyGlobal(selisihItem)}</div>
                                        <div class="text-[11px] ${cls}">${signOk}${selisihOkItem} OK</div>
                                    `;
                                }

                                html += `
                                    <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50/60 dark:hover:bg-gray-800/60 transition">
                                        <td class="px-3 py-3.5 text-center font-medium text-gray-500">${index + 1}</td>
                                        <td class="px-4 py-3.5 font-medium text-gray-900 dark:text-white max-w-xs">
                                            <div>${escapeHtml(item.uraian)}</div>
                                            ${statusBadge}
                                        </td>
                                        <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                            <div class="font-bold text-gray-800 dark:text-gray-200">${okTotal} OK</div>
                                            <div class="text-[11px] text-gray-500">
                                                Pakai: <span class="text-blue-600 dark:text-blue-400 font-semibold">${okTerpakai}</span> |
                                                Sisa: <span class="${sisaKoefisien < 0 ? 'text-red-600 font-semibold' : 'text-emerald-600 dark:text-emerald-400 font-semibold'}">${sisaKoefisien}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-right font-mono text-gray-600 dark:text-gray-400">${formatCurrencyGlobal(item.harga_satuan || 0)}</td>
                                        <td class="px-4 py-3.5 text-right font-mono text-gray-600 dark:text-gray-400">
                                            <div>${formatCurrencyGlobal(paguMurniItem)}</div>
                                            <div class="text-[11px] text-gray-400">${okMurni} OK</div>
                                        </td>
                                        <td class="px-4 py-3.5 text-right font-mono">${perubahanHtml}</td>
                                        <td class="px-4 py-3.5 text-right font-semibold font-mono text-gray-900 dark:text-white">${formatCurrencyGlobal(totalAnggaran)}</td>
                                        <td class="px-4 py-3.5 text-right font-semibold font-mono text-emerald-600 dark:text-emerald-400">${formatCurrencyGlobal(anggaranTerpakai)}</td>
                                        <td class="px-4 py-3.5 text-right font-semibold font-mono ${sisaAnggaran < 0 ? 'text-red-600' : 'text-gray-700 dark:text-gray-300'}">${formatCurrencyGlobal(sisaAnggaran)}</td>
                                        <td class="px-3 py-3.5 text-center">
                                            <div class="flex items-center gap-2 justify-center">
                                                <div class="w-14 bg-gray-200 dark:bg-gray-700 h-2 rounded-full overflow-hidden">
                                                    <div class="bg-blue-600 h-full rounded-full" style="width: ${persen}%"></div>
                                                </div>
                                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">${persen}%</span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3.5 text-center">
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" class="btn-perubahan-uraian p-1.5 text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-md transition"
                                                    title="Tetapkan Perubahan / Pergeseran (DPPA)" data-id="${item.id}">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                                </button>
                                                <button type="button" class="btn-history p-1.5 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-md transition"
                                                    title="Lihat History Anggaran & SPJ" data-id="${item.id}">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                </button>
                                                <button type="button" class="btn-edit-uraian p-1.5 text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/30 rounded-md transition"
                                                    title="Edit Uraian" data-id="${item.id}">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                </button>
                                                <form action="/monev/uraian/${item.id}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus uraian ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-md transition" title="Hapus Uraian">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                `;
                            });
                        } else {
                            html = '<tr><td colspan="11" class="py-10 text-center italic text-gray-500">Belum ada data uraian untuk sub kegiatan ini. Klik tombol "+ Tambah Uraian" untuk menambahkan.</td></tr>';
                        }
                        $tableBody.html(html);
                    },
                    error: function () {
                        $tableBody.html('<tr><td colspan="11" class="py-10 text-center text-red-500">Gagal mengambil data uraian.</td></tr>');
                    }
                });
            }

            // Filter Tahun change
            $tahunSelect.on('change', function () {
                const yr = $(this).val();
                window.location.href = '{{ route('monev.uraian.index') }}?tahun=' + encodeURIComponent(yr);
            });

            // Sub Kegiatan Select Change Event
            $subKegiatanSelect.on('change', function () {
                const subId = $(this).val();
                const yr = $tahunSelect.val();
                if (subId) {
                    const newUrl = window.location.pathname + '?tahun=' + encodeURIComponent(yr) + '&sub_kegiatan_id=' + subId;
                    window.history.pushState({ path: newUrl }, '', newUrl);
                    fetchUraian(subId);
                }
            });

            // Initial load
            const currentSubId = '{{ $selectedSubId }}';
            if (currentSubId) {
                fetchUraian(currentSubId);
            }

            // Click Perubahan / DPPA
            $(document).on('click', '.btn-perubahan-uraian', function () {
                const id = $(this).data('id');
                const item = window._uraianItemsMap[id];
                if (item) {
                    window.dispatchEvent(new CustomEvent('open-perubahan-modal', { detail: item }));
                }
            });

            // Click Edit Uraian
            $(document).on('click', '.btn-edit-uraian', function () {
                const id = $(this).data('id');
                const item = window._uraianItemsMap[id];
                if (item) {
                    window.dispatchEvent(new CustomEvent('open-uraian-modal', { detail: item }));
                }
            });

            // Click History
            $(document).on('click', '.btn-history', function () {
                const id = $(this).data('id');
                const item = window._uraianItemsMap[id];
                if (item) {
                    window.dispatchEvent(new CustomEvent('open-history-modal', { detail: item }));
                }
            });

            // Auto Calculate Total Anggaran & Anggaran Terpakai (Modal Tambah/Edit)
            $(document).on('input', '#input-ok-total, #input-ok-terpakai, #input-harga-satuan', function () {
                const harga = parseFloat($('#input-harga-satuan').val()) || 0;
                const okTotal = parseFloat($('#input-ok-total').val()) || 0;
                const okTerpakai = parseFloat($('#input-ok-terpakai').val()) || 0;

                $('#input-total-anggaran').val(okTotal * harga);
                $('#input-anggaran-terpakai').val(okTerpakai * harga);
            });

            // Auto Calculate Total Anggaran & Live Preview (Modal Perubahan / DPPA)
            $(document).on('input', '#perubahan-ok-total, #perubahan-harga-satuan', function () {
                const harga = parseFloat($('#perubahan-harga-satuan').val()) || 0;
                const okTotal = parseFloat($('#perubahan-ok-total').val()) || 0;
                $('#perubahan-total-anggaran').val(okTotal * harga);
                updatePerubahanPreview();
            });

            $(document).on('input', '#perubahan-total-anggaran', function () {
                updatePerubahanPreview();
            });
        });
    </script>
@endpush
