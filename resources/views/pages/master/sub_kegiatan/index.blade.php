@extends('layouts.app')
@section('title','Sub Kegiatan')
@section('content')
    <x-common.page-breadcrumb pageTitle="Sub Kegiatan" />
    <div class="space-y-6">
        <x-common.component-card title="Daftar Sub Kegiatan">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button size="sm" @click="$dispatch('open-profile-create-modal')">Tambah</x-ui.button>
                    <button type="button" @click="$dispatch('open-sub-kegiatan-import-modal')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-500 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400 dark:hover:bg-emerald-900/40">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        Import Excel
                    </button>
                    <a href="{{ route('sub-kegiatan.template') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Unduh Template
                    </a>
                    <button type="button" @click="$dispatch('open-copy-tahun-modal')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-500 bg-indigo-50 px-3 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100 dark:border-indigo-600 dark:bg-indigo-900/20 dark:text-indigo-400 dark:hover:bg-indigo-900/40">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                        Salin ke Tahun Baru
                    </button>
                </div>

                <form method="GET" action="{{ route('sub-kegiatan.index') }}" class="flex items-center gap-2">
                    <label for="filter-tahun-sub" class="text-xs font-semibold text-gray-500 dark:text-gray-400">Tahun Anggaran:</label>
                    <select id="filter-tahun-sub" name="tahun" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-700 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                        @foreach($availableYears ?? [date('Y')] as $yr)
                            <option value="{{ $yr }}" {{ (string) ($selectedTahun ?? date('Y')) === (string) $yr ? 'selected' : '' }}>
                                {{ $yr }}
                            </option>
                        @endforeach
                        <option value="all" {{ ($selectedTahun ?? '') === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                    </select>
                </form>
            </div>

            @if(session('success'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300">
                {{ session('success') }}
            </div>
            @endif
            @if(session('error'))
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
                {{ session('error') }}
            </div>
            @endif

            {{-- Flash: Import Result --}}
            @if(session('import_success'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-800 dark:bg-emerald-900/20">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div>
                        <p class="font-medium text-emerald-800 dark:text-emerald-300">{{ session('import_success') }}</p>
                        @if(session('import_errors'))
                        <ul class="mt-2 space-y-1 text-sm text-red-600 dark:text-red-400">
                            @foreach(session('import_errors') as $err)
                                <li>&bull; {{ $err }}</li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="max-w-full overflow-x-auto custom-scrollbar">
                    <table class="w-full min-w-[900px]">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-800 bg-gray-50/75 dark:bg-gray-900/50">
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-16">No</th>
                                <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-20">TA</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">PPTK</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nomor Rekening</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nama Program</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-24">OK</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pagu Murni (DPA)</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pagu Aktif</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Realisasi</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Sisa</th>
                                <th class="px-5 py-3.5 sm:px-6 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-44">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($subKegiatan as $item)
                                @php
                                    $paguMurni = $item->pagu_murni;
                                    $selisih = $item->pagu - $paguMurni;
                                @endphp
                                <tr class="border-b border-gray-100 dark:border-gray-800 dark:text-white hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition">
                                    <td class="px-5 py-4 sm:px-6 text-sm text-gray-500">{{ $subKegiatan->firstItem() + $loop->index }}</td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                            {{ $item->tahun_anggaran ?? date('Y') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="font-medium text-gray-900 dark:text-white">
                                            {{ $item->pptk_nama }}
                                        </div>
                                        @if($item->subBidang)
                                            <span class="inline-block mt-0.5 text-xs text-emerald-600 dark:text-emerald-400 font-normal">
                                                {{ $item->subBidang->nama_sub_bidang }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 sm:px-6 font-mono text-sm text-gray-600 dark:text-gray-300">{{ $item->nomor_rekening }}</td>
                                    <td class="px-5 py-4 sm:px-6 text-sm text-gray-700 dark:text-gray-300">{{ $item->nama_kegiatan }}</td>
                                    <td class="px-5 py-4 sm:px-6 text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $item->koefisien }}</td>
                                    <td class="px-5 py-4 sm:px-6 text-sm text-gray-600 dark:text-gray-400">Rp{{ number_format($paguMurni, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 sm:px-6 text-sm">
                                        <div class="font-semibold text-gray-900 dark:text-white">Rp{{ number_format($item->pagu, 0, ',', '.') }}</div>
                                        @if($selisih != 0)
                                            <span class="text-[11px] font-medium {{ $selisih > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                {{ $selisih > 0 ? '+' : '' }}Rp{{ number_format($selisih, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 sm:px-6 text-sm text-green-600 dark:text-green-400 font-semibold">Rp{{ number_format($item->realisasi ?? 0, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 sm:px-6 text-sm text-red-600 dark:text-red-400 font-semibold">Rp{{ number_format($item->pagu - ($item->realisasi ?? 0), 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('monev.uraian.index', ['sub_kegiatan_id' => $item->id, 'tahun' => $item->tahun_anggaran ?? date('Y')]) }}"
                                                class="px-2.5 py-1.5 text-xs font-medium rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-300">
                                                Uraian
                                            </a>
                                            <x-ui.button size="xs" type="button" onclick="editData({{ $item->id }})">
                                                Edit
                                            </x-ui.button>
                                            <form action="{{ Route('sub-kegiatan.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin hapus?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button variant="red" size="xs">Hapus</x-ui.button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-5 py-10 text-center text-sm text-gray-400 dark:text-gray-500">
                                        Belum ada data sub kegiatan pada tahun ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">
                <x-ui.pagination :paginator="$subKegiatan" />
            </div>

            {{-- Modal Tambah Sub Kegiatan (plain div, bukan x-ui.modal supaya x-data tidak bentrok) --}}
            <div
                x-data="{
                    open: false,
                    dinas_id: '', bidang_id: '', sub_bidang_id: '',
                    bidangs: [], subBidangs: [],
                    async fetchBidangs() {
                        this.bidang_id = '';
                        this.sub_bidang_id = '';
                        this.bidangs = [];
                        this.subBidangs = [];
                        if (!this.dinas_id) return;
                        try {
                            const res = await fetch(`${window.location.origin}/api/bidangs/${this.dinas_id}`);
                            this.bidangs = await res.json();
                        } catch(e) { console.error('fetch bidang gagal', e); }
                    },
                    async fetchSubBidangs() {
                        this.sub_bidang_id = '';
                        this.subBidangs = [];
                        if (!this.bidang_id) return;
                        try {
                            const res = await fetch(`${window.location.origin}/api/sub-bidangs/${this.bidang_id}`);
                            this.subBidangs = await res.json();
                        } catch(e) { console.error('fetch sub bidang gagal', e); }
                    }
                }"
                @open-profile-create-modal.window="open = true; dinas_id=''; bidang_id=''; sub_bidang_id=''; bidangs=[]; subBidangs=[];"
                x-effect="document.body.style.overflow = open ? 'hidden' : ''"
                x-show="open" x-cloak
                @keydown.escape.window="open = false"
                class="modal fixed inset-0 z-99999 flex items-center justify-center overflow-y-auto p-5"
            >
                {{-- Backdrop --}}
                <div @click="open = false"
                    class="fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-[32px]"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                ></div>

                {{-- Modal Content --}}
                <div @click.stop
                    class="relative w-full max-w-[500px] overflow-y-auto rounded-3xl bg-white p-4 dark:bg-gray-900 lg:p-11"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 transform scale-95"
                    x-transition:enter-end="opacity-100 transform scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 transform scale-100"
                    x-transition:leave-end="opacity-0 transform scale-95"
                >
                    {{-- Tombol Close --}}
                    <button @click="open = false"
                        class="absolute right-3 top-3 z-999 flex h-9.5 w-9.5 items-center justify-center rounded-full bg-gray-100 text-gray-400 transition-colors hover:bg-gray-200 hover:text-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white sm:right-6 sm:top-6 sm:h-11 sm:w-11">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd" clip-rule="evenodd"
                                d="M6.04289 16.5413C5.65237 16.9318 5.65237 17.565 6.04289 17.9555C6.43342 18.346 7.06658 18.346 7.45711 17.9555L11.9987 13.4139L16.5408 17.956C16.9313 18.3466 17.5645 18.3466 17.955 17.956C18.3455 17.5655 18.3455 16.9323 17.955 16.5418L13.4129 11.9997L17.955 7.4576C18.3455 7.06707 18.3455 6.43391 17.955 6.04338C17.5645 5.65286 16.9313 5.65286 16.5408 6.04338L11.9987 10.5855L7.45711 6.0439C7.06658 5.65338 6.43342 5.65338 6.04289 6.0439C5.65237 6.43442 5.65237 7.06759 6.04289 7.45811L10.5845 11.9997L6.04289 16.5413Z"
                                fill="currentColor" />
                        </svg>
                    </button>

                    <h4 class="mb-4 text-2xl font-semibold text-gray-800 dark:text-white/90">Tambah Sub Kegiatan</h4>
                    <form method="POST" action="{{ route('sub-kegiatan.store') }}" class="space-y-4">
                        @csrf

                        @if(!auth()->user()->dinas_id || !auth()->user()->bidang_id)
                        {{-- Kasus khusus: Super Admin global (belum diset dinas & bidang di profil) --}}
                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-400">Dinas <span class="text-red-500">*</span></label>
                            <select name="dinas_id" x-model="dinas_id" @change="fetchBidangs"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white" required>
                                <option value="">-- Pilih Dinas --</option>
                                @foreach($dinas as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama_dinas }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="bidangs.length > 0">
                            <label class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-400">Bidang <span class="text-red-500">*</span></label>
                            <select name="bidang_id" x-model="bidang_id" @change="fetchSubBidangs"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white" :required="bidangs.length > 0">
                                <option value="">-- Pilih Bidang --</option>
                                <template x-for="b in bidangs" :key="b.id">
                                    <option :value="b.id" x-text="b.nama_bidang"></option>
                                </template>
                            </select>
                        </div>
                        <div x-show="subBidangs.length > 0">
                            <label class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-400">Sub Bidang</label>
                            <select name="sub_bidang_id" x-model="sub_bidang_id"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="">-- Pilih Sub Bidang --</option>
                                <template x-for="s in subBidangs" :key="s.id">
                                    <option :value="s.id" x-text="s.nama_sub_bidang"></option>
                                </template>
                            </select>
                        </div>
                        @elseif(!auth()->user()->sub_bidang_id && count($subBidangs) > 0)
                        {{-- Admin Bidang / Kabid: Dinas & Bidang otomatis dari profil. Pilih Sub Bidang jika ada --}}
                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-400">Sub Bidang</label>
                            <select name="sub_bidang_id"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="">-- Pilih Sub Bidang (Opsional) --</option>
                                @foreach($subBidangs as $sb)
                                    <option value="{{ $sb->id }}">{{ $sb->nama_sub_bidang }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif

                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-400">Tahun Anggaran <span class="text-red-500">*</span></label>
                            <input type="number" name="tahun_anggaran" min="2020" max="2099"
                                value="{{ ($selectedTahun ?? '') !== 'all' ? ($selectedTahun ?? date('Y')) : date('Y') }}"
                                class="h-11 w-full rounded-lg border px-4 text-sm dark:bg-gray-800 dark:text-white" required>
                        </div>
                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-400">Nomor Rekening <span class="text-red-500">*</span></label>
                            <input type="text" name="nomor_rekening"
                                class="h-11 w-full rounded-lg border px-4 text-sm dark:bg-gray-800 dark:text-white"
                                placeholder="Masukkan nomor rekening" required>
                        </div>
                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-400">Nama Program <span class="text-red-500">*</span></label>
                            <input type="text" name="nama_kegiatan"
                                class="h-11 w-full rounded-lg border px-4 text-sm dark:bg-gray-800 dark:text-white"
                                placeholder="Masukkan nama program" required>
                        </div>

                        <div class="flex justify-end gap-2 mt-4">
                            <button type="button" @click="open = false" class="px-4 py-2 border rounded-lg dark:text-white dark:border-gray-700">Batal</button>
                            <x-ui.button type="submit" variant="primary">Simpan</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Import Sub Kegiatan --}}
            <div
                x-data="{
                    open: false,
                    dinas_id: '', bidang_id: '', sub_bidang_id: '',
                    bidangs: [], subBidangs: [],
                    async fetchBidangs() {
                        this.bidang_id = '';
                        this.sub_bidang_id = '';
                        this.bidangs = [];
                        this.subBidangs = [];
                        if (!this.dinas_id) return;
                        try {
                            const res = await fetch(`${window.location.origin}/api/bidangs/${this.dinas_id}`);
                            this.bidangs = await res.json();
                        } catch(e) { console.error('fetch bidang gagal', e); }
                    },
                    async fetchSubBidangs() {
                        this.sub_bidang_id = '';
                        this.subBidangs = [];
                        if (!this.bidang_id) return;
                        try {
                            const res = await fetch(`${window.location.origin}/api/sub-bidangs/${this.bidang_id}`);
                            this.subBidangs = await res.json();
                        } catch(e) { console.error('fetch sub bidang gagal', e); }
                    }
                }"
                @open-sub-kegiatan-import-modal.window="open = true; dinas_id=''; bidang_id=''; sub_bidang_id=''; bidangs=[]; subBidangs=[];"
                x-effect="document.body.style.overflow = open ? 'hidden' : ''"
                x-show="open" x-cloak
                @keydown.escape.window="open = false"
                class="modal fixed inset-0 z-99999 flex items-center justify-center overflow-y-auto p-5"
            >
                {{-- Backdrop --}}
                <div @click="open = false"
                    class="fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-[32px]"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                ></div>

                {{-- Modal Content --}}
                <div @click.stop
                    class="relative w-full max-w-[520px] overflow-y-auto rounded-3xl bg-white p-6 dark:bg-gray-900 lg:p-8"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 transform scale-95"
                    x-transition:enter-end="opacity-100 transform scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 transform scale-100"
                    x-transition:leave-end="opacity-0 transform scale-95"
                >
                    {{-- Tombol Close --}}
                    <button @click="open = false"
                        class="absolute right-3 top-3 z-999 flex h-9.5 w-9.5 items-center justify-center rounded-full bg-gray-100 text-gray-400 transition-colors hover:bg-gray-200 hover:text-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white sm:right-6 sm:top-6 sm:h-11 sm:w-11">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd" clip-rule="evenodd"
                                d="M6.04289 16.5413C5.65237 16.9318 5.65237 17.565 6.04289 17.9555C6.43342 18.346 7.06658 18.346 7.45711 17.9555L11.9987 13.4139L16.5408 17.956C16.9313 18.3466 17.5645 18.3466 17.955 17.956C18.3455 17.5655 18.3455 16.9323 17.955 16.5418L13.4129 11.9997L17.955 7.4576C18.3455 7.06707 18.3455 6.43391 17.955 6.04338C17.5645 5.65286 16.9313 5.65286 16.5408 6.04338L11.9987 10.5855L7.45711 6.0439C7.06658 5.65338 6.43342 5.65338 6.04289 6.0439C5.65237 6.43442 5.65237 7.06759 6.04289 7.45811L10.5845 11.9997L6.04289 16.5413Z"
                                fill="currentColor" />
                        </svg>
                    </button>

                    <div class="mb-5 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 dark:bg-emerald-900/30">
                            <svg class="h-5 w-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">Import Data Sub Kegiatan</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Unggah file Excel (.xlsx / .xls) untuk import banyak Sub Kegiatan sekaligus</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('sub-kegiatan.import') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Tahun Anggaran Target <span class="text-red-500">*</span></label>
                            <input type="number" name="tahun_anggaran" min="2020" max="2099"
                                value="{{ ($selectedTahun ?? '') !== 'all' ? ($selectedTahun ?? date('Y')) : date('Y') }}"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white" required>
                        </div>

                        @if(!auth()->user()->dinas_id || !auth()->user()->bidang_id)
                        {{-- Kasus khusus: Super Admin global (bisa tentukan target Dinas & Bidang jika seragam) --}}
                        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 space-y-3 dark:border-gray-800 dark:bg-gray-800/40">
                            <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">Target Dinas & Bidang (Opsional):</p>
                            <div>
                                <label class="block mb-1 text-xs font-medium text-gray-600 dark:text-gray-400">Dinas</label>
                                <select name="dinas_id" x-model="dinas_id" @change="fetchBidangs"
                                    class="h-9.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="">-- Pilih Dinas (Opsional) --</option>
                                    @foreach($dinas as $d)
                                        <option value="{{ $d->id }}">{{ $d->nama_dinas }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div x-show="bidangs.length > 0">
                                <label class="block mb-1 text-xs font-medium text-gray-600 dark:text-gray-400">Bidang</label>
                                <select name="bidang_id" x-model="bidang_id" @change="fetchSubBidangs"
                                    class="h-9.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="">-- Pilih Bidang (Opsional) --</option>
                                    <template x-for="b in bidangs" :key="b.id">
                                        <option :value="b.id" x-text="b.nama_bidang"></option>
                                    </template>
                                </select>
                            </div>
                            <div x-show="subBidangs.length > 0">
                                <label class="block mb-1 text-xs font-medium text-gray-600 dark:text-gray-400">Sub Bidang</label>
                                <select name="sub_bidang_id" x-model="sub_bidang_id"
                                    class="h-9.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="">-- Pilih Sub Bidang (Opsional) --</option>
                                    <template x-for="s in subBidangs" :key="s.id">
                                        <option :value="s.id" x-text="s.nama_sub_bidang"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                        @elseif(!auth()->user()->sub_bidang_id && count($subBidangs) > 0)
                        <div>
                            <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Sub Bidang / PPTK Target (Opsional)</label>
                            <select name="sub_bidang_id"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="">-- Berdasarkan Kolom di Excel / Pilih Sub Bidang --</option>
                                @foreach($subBidangs as $sb)
                                    <option value="{{ $sb->id }}">{{ $sb->nama_sub_bidang }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                Jika file Excel tidak memuat kolom Sub Bidang, semua baris akan otomatis diarahkan ke Sub Bidang ini dan PPTK disesuaikan dengan Kasubid-nya.
                            </p>
                        </div>
                        @endif

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Pilih File Excel <span class="text-red-500">*</span></label>
                            <input type="file" name="file_excel" accept=".xlsx,.xls" required
                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 dark:file:bg-emerald-950/30 dark:file:text-emerald-400 dark:text-gray-400 border border-gray-300 dark:border-gray-700 rounded-lg p-1 bg-gray-50 dark:bg-gray-900" />
                            @error('file_excel')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Gunakan template Excel resmi agar format kolom sesuai. <a href="{{ route('sub-kegiatan.template') }}" class="text-emerald-600 font-medium hover:underline dark:text-emerald-400">Unduh Template Excel</a>.
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                            <button type="button" @click="open = false"
                                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                Batal
                            </button>
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                </svg>
                                Mulai Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>


            <x-ui.modal x-data="{ open: false }" @open-edit-modal.window="open = true" :isOpen="false"
                class="max-w-[500px]">
                <div class="relative w-full max-w-[500px] rounded-3xl bg-white p-4 dark:bg-gray-900 lg:p-11">

                    <h4 class="mb-4 text-2xl font-semibold text-gray-800 dark:text-white/90">
                        Edit Sub Kegiatan
                    </h4>

                    <form id="formEdit" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <input type="hidden" id="edit_id">


                        <div>
                            <label class="block mb-1 text-sm font-medium dark:text-gray-400">Sub Bidang</label>
                            <select id="edit_sub_bidang_id"
                                class="h-11 w-full rounded-lg border px-4 text-sm dark:bg-gray-800 dark:text-white">
                                <option value="">-- Pilih Sub Bidang --</option>
                                @foreach($subBidangs as $sb)
                                    <option value="{{ $sb->id }}">{{ $sb->nama_sub_bidang }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block mb-1 text-sm font-medium dark:text-gray-400">Tahun Anggaran</label>
                            <input type="number" id="edit_tahun_anggaran" min="2020" max="2099"
                                class="h-11 w-full rounded-lg border px-4 text-sm dark:bg-gray-800 dark:text-white" required>
                        </div>

                        <div>
                            <label class="block mb-1 text-sm font-medium dark:text-gray-400">Nomor Rekening</label>
                            <input type="text" id="edit_nomor_rekening"
                                class="h-11 w-full rounded-lg border px-4 text-sm dark:bg-gray-800 dark:text-white"
                                placeholder="Masukkan nomor rekening">
                        </div>

                        <div>
                            <label class="block mb-1 text-sm font-medium dark:text-gray-400">Nama Program</label>
                            <input type="text" id="edit_nama_kegiatan"
                                class="h-11 w-full rounded-lg border px-4 text-sm dark:bg-gray-800 dark:text-white">
                        </div>

                        <div class="flex justify-end gap-2 mt-4">
                            <button type="button" @click="open = false" class="px-4 py-2 border rounded-lg dark:text-white dark:border-gray-700">
                                Batal
                            </button>

                            <x-ui.button type="submit" variant="primary">
                                Update
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </x-ui.modal>

            {{-- Modal Salin Sub Kegiatan & Uraian ke Tahun Berikutnya --}}
            <div x-data="{ open: false }"
                @open-copy-tahun-modal.window="open = true"
                x-effect="document.body.style.overflow = open ? 'hidden' : ''"
                x-show="open" x-cloak
                @keydown.escape.window="open = false"
                class="modal fixed inset-0 z-99999 flex items-center justify-center overflow-y-auto p-5">
                <div @click="open = false" class="fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-[32px]"></div>
                <div @click.stop class="relative w-full max-w-[480px] rounded-3xl bg-white p-6 dark:bg-gray-900 lg:p-8">
                    <h4 class="mb-2 text-xl font-semibold text-gray-800 dark:text-white">Salin Anggaran ke Tahun Baru</h4>
                    <p class="mb-5 text-xs text-gray-500 dark:text-gray-400">
                        Menyalin daftar Sub Kegiatan &amp; Uraian ke tahun anggaran baru sebagai <b>DPA Murni</b> (dengan realisasi &amp; OK terpakai dimulai dari 0). Data tahun lama tetap tersimpan utuh sebagai history.
                    </p>
                    <form method="POST" action="{{ route('sub-kegiatan.copy-tahun') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Dari Tahun</label>
                                <input type="number" name="tahun_asal" min="2020" max="2099"
                                    value="{{ ($selectedTahun ?? '') !== 'all' ? ($selectedTahun ?? date('Y')) : date('Y') }}"
                                    class="h-10 w-full rounded-lg border px-3 text-sm dark:bg-gray-800 dark:border-gray-700 dark:text-white" required>
                            </div>
                            <div>
                                <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Ke Tahun Baru</label>
                                <input type="number" name="tahun_tujuan" min="2020" max="2099"
                                    value="{{ ((int) (($selectedTahun ?? '') !== 'all' ? ($selectedTahun ?? date('Y')) : date('Y'))) + 1 }}"
                                    class="h-10 w-full rounded-lg border px-3 text-sm dark:bg-gray-800 dark:border-gray-700 dark:text-white" required>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                            <button type="button" @click="open = false" class="px-4 py-2 text-sm border rounded-lg dark:text-white dark:border-gray-700">Batal</button>
                            <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700">Salin Struktur</button>
                        </div>
                    </form>
                </div>
            </div>
        </x-common.component-card>
    </div>
    <script>
        function editData(id) {
            fetch(`/sub-kegiatan/${id}`)
                .then(res => res.json())
                .then(data => {
                    document.getElementById('edit_id').value = data.id;
                    document.getElementById('edit_tahun_anggaran').value = data.tahun_anggaran ?? '{{ date('Y') }}';
                    document.getElementById('edit_nomor_rekening').value = data.nomor_rekening ?? '';
                    document.getElementById('edit_nama_kegiatan').value = data.nama_kegiatan;
                    if (document.getElementById('edit_sub_bidang_id')) {
                        document.getElementById('edit_sub_bidang_id').value = data.sub_bidang_id ?? '';
                    }

                    window.dispatchEvent(new CustomEvent('open-edit-modal'));
                });
        }

        document.getElementById('formEdit').addEventListener('submit', function(e) {
            e.preventDefault();

            let id = document.getElementById('edit_id').value;

            fetch(`/sub-kegiatan/${id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        tahun_anggaran: document.getElementById('edit_tahun_anggaran').value,
                        nomor_rekening: document.getElementById('edit_nomor_rekening').value,
                        nama_kegiatan:  document.getElementById('edit_nama_kegiatan').value,
                        sub_bidang_id:  document.getElementById('edit_sub_bidang_id') ? document.getElementById('edit_sub_bidang_id').value : null,
                    })
                })
                .then(res => res.json())
                .then(data => {
                    alert(data.success);
                    location.reload();
                });
        });
    </script>
@endsection
