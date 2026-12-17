@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto bg-white p-10 shadow">

        <div class="text-center mb-8">
            <h2 class="font-bold text-lg">PEMERINTAH PROVINSI KALIMANTAN SELATAN</h2>
            <h3 class="font-bold">BADAN PENGELOLAAN KEUANGAN DAN ASET DAERAH</h3>
            <p>Banjarbaru</p>
        </div>

        <style>
            body {
                font-family: "Times New Roman";
                font-size: 12pt;
            }

            .info-table {
                width: 100%;
                margin-bottom: 20px;
            }

            .info-table td {
                vertical-align: top;
                padding: 2px 0;
            }

            .label {
                width: 110px;
            }

            .colon {
                width: 10px;
            }
        </style>

        <div class="text-center font-bold mb-6">
            NOTA DINAS
        </div>

        <table class="info-table">
            <tr>
                <td class="label">Yth</td>
                <td class="colon">:</td>
                <td>{{ $nota->kepada->jabatan }}</td>
            </tr>
            <tr>
                <td class="label">Dari</td>
                <td class="colon">:</td>
                <td>{{ $nota->dari->jabatan }}</td>
            </tr>
            <tr>
                <td class="label">Tembusan</td>
                <td class="colon">:</td>
                <td>{{ $nota->tembusan ?: ($nota->melalui->jabatan ?? '-') }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal</td>
                <td class="colon">:</td>
                <td>{{ \Carbon\Carbon::parse($nota->tanggal)->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td class="label">Nomor</td>
                <td class="colon">:</td>
                <td class="px-5 py-4 sm:px-6 whitespace-nowrap font-mono text-sm text-gray-600 dark:text-gray-400">
                    900.1 /
                    <span style="display:inline-block; min-width:60px; text-align:center;">
                        {{ $nota->nomor_urut ?: '     ' }}
                    </span>
                    / BPKAD / {{ date('Y') }}
                </td>
            </tr>
            <tr>
                <td class="label">Sifat</td>
                <td class="colon">:</td>
                <td>{{ $nota->sifat ?? 'Biasa' }}</td>
            </tr>
            <tr>
                <td class="label">Lampiran</td>
                <td class="colon">:</td>
                <td>{{ $nota->lampiran ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Hal</td>
                <td class="colon">:</td>
                <td>{{ $nota->perihal }}</td>
            </tr>
        </table>

        <div class="text-justify leading-relaxed mb-4 indent-8">
            @php
                $konteks = trim((string) $nota->asal_undangan);
                $konteks = preg_replace('/^sehubungan\s+dengan\s*/i', '', $konteks);
                $konteks = rtrim($konteks, " .,");
                if ($konteks === '') {
                    $konteks = $nota->perihal ?: 'pelaksanaan tugas';
                }
            @endphp
            Sehubungan dengan {{ $konteks }}, bersama ini disampaikan hal-hal sebagai berikut.
        </div>

        <div class="text-justify leading-relaxed mb-6 indent-8">
            Dengan hormat diusulkan
            <b>
                @foreach ($groupedPegawai as $jabatan => $jumlah)
                    {{ $jumlah }}
                    ({{ \Illuminate\Support\Str::ucfirst(terbilang($jumlah)) }})
                    orang {{ \Illuminate\Support\Str::title($jabatan) }}@if (!$loop->last)
                        ,
                    @endif
                @endforeach
            </b>
            {{ $nota->kegiatan }}
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-800">
                        <th class="px-5 py-3 text-left sm:px-6">No</th>
                        <th class="px-5 py-3 text-left sm:px-6">Nama</th>
                        <th class="px-5 py-3 text-left sm:px-6">Pangkat / Gol</th>
                        <th class="px-5 py-3 text-left sm:px-6">Jabatan</th>
                        <th class="px-5 py-3 text-left sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($nota->pegawais as $item)
                        <tr class="border-b border-gray-100 dark:border-gray-800 dark:text-white">
                            <td class="px-5 py-4 sm:px-6">
                                {{ $loop->iteration }}
                            </td>
                            <td class="px-5 py-4 sm:px-6">
                                {{ $item->nama }}
                            </td>
                            <td class="px-5 py-4 sm:px-6">
                                {{ $item->pangkat }}
                            </td>
                            <td class="px-5 py-4 sm:px-6">
                                {{ $item->jabatan }}
                            </td>
                            <td>
                                @if (auth()->user()->role->name == 'kepala_bidang')
                                    <form action="{{ route('nota-dinas.pegawai.destroy', [$nota->id, $item->id]) }}"
                                        method="POST" class="inline"
                                        data-confirm-title="Hapus Pegawai"
                                        data-confirm-delete="Apakah Anda yakin ingin menghapus pegawai ini dari nota dinas?">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="text-red-600 text-sm">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if (auth()->user()->role->name == 'kepala_bidang')
                <div x-data="{ open: false }" x-effect="document.body.style.overflow = open ? 'hidden' : ''" class="mt-4">

                    <button @click="open=true" class="px-4 py-2 bg-green-600 text-white rounded">
                        Tambah Pegawai
                    </button>

                    <!-- MODAL -->
                    <div x-show="open" x-cloak class="fixed inset-0 flex items-center justify-center bg-black/40">

                        <div class="bg-white w-96 p-6 rounded-lg shadow">

                            <h2 class="font-bold text-lg mb-4">
                                Tambah Pegawai
                            </h2>

                            <form action="{{ route('nota-dinas.pegawai.store', $nota->id) }}" method="POST">
                                @csrf

                                <select name="pegawai_ids[]" class="w-full border rounded-lg p-2 mb-4">

                                    <option value="">-- Pilih Pegawai --</option>

                                    @foreach ($pegawais as $pegawai)
                                        <option value="{{ $pegawai->id }}">
                                            {{ $pegawai->nama }} - {{ $pegawai->jabatan }}
                                        </option>
                                    @endforeach

                                </select>

                                <div class="flex justify-end gap-2">

                                    <button type="button" @click="open=false" class="px-3 py-2 border rounded">
                                        Batal
                                    </button>

                                    <button class="px-3 py-2 bg-blue-600 text-white rounded">
                                        Simpan
                                    </button>

                                </div>

                            </form>

                        </div>

                    </div>

                </div>
            @endif
        </div>

        <div class="text-justify leading-relaxed mb-6 indent-8">
            Pembebanan biaya perjalanan dinas menggunakan Sub Kegiatan pada
            DPA Badan Pengelolaan Keuangan dan Aset Daerah Provinsi Kalimantan Selatan
            Tahun Anggaran {{ date('Y') }} yaitu
            <b>
                {{ $nota->subKegiatan->nomor_rekening }}
                {{ $nota->subKegiatan->nama_kegiatan }}
            </b>.
        </div>

        <div class="text-justify leading-relaxed mb-8 indent-8">
            Demikian Nota Dinas ini disampaikan untuk menjadi perhatian dan sebagaimana mestinya.
        </div>

        <div class="mt-12 text-right">
            <p class="mt-16 font-bold">{{ optional($nota->dari)->jabatan }}</p>
            <p class="mt-16 font-bold">{{ optional($nota->dari)->nama }}</p>
        </div>

        <div class="mt-10 text-center print:hidden">
            <a href="{{ route('nota.cetakNotaDinas', $nota->id) }}" target="_blank">
                <x-ui.button size="sm">Cetak PDF</x-ui.button>
            </a>
        </div>

    </div>
@endsection
