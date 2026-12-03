<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Penugasan Penagihan Lapangan (Inkaso) - {{ $penugasan->no_tugas ?? $faktur->no_faktur }}</title>
    <link rel="icon" href="{{ asset('kabarpriangan.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 12mm 15mm;
        }
        @media print {
            .no-print { display: none !important; }
            html, body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                color: #000000 !important;
                font-family: 'Times New Roman', Times, serif, system-ui, -apple-system, sans-serif !important;
            }
            .print-shadow, .max-w-4xl {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans p-4 sm:p-8">

    @php
        $listFakturs = isset($fakturs) && $fakturs->count() > 0 ? $fakturs : collect([$faktur]);
        $totalTagihanInkaso = (float) $listFakturs->sum('total_tagihan');
        $totalTerbayarInkaso = (float) $listFakturs->sum('total_terbayar');
        $totalSisaPiutangInkaso = (float) $listFakturs->sum('sisa_piutang');
        $selectedIdsArr = isset($selectedIds) ? $selectedIds->toArray() : [$faktur->id];

        if (!function_exists('terbilangIndonesia')) {
            function terbilangIndonesia($nilai) {
                $nilai = abs((float) $nilai);
                $huruf = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
                if ($nilai < 12) {
                    return " " . $huruf[$nilai];
                } else if ($nilai < 20) {
                    return terbilangIndonesia($nilai - 10) . " Belas";
                } else if ($nilai < 100) {
                    return terbilangIndonesia(intdiv($nilai, 10)) . " Puluh" . terbilangIndonesia($nilai % 10);
                } else if ($nilai < 200) {
                    return " Seratus" . terbilangIndonesia($nilai - 100);
                } else if ($nilai < 1000) {
                    return terbilangIndonesia(intdiv($nilai, 100)) . " Ratus" . terbilangIndonesia($nilai % 100);
                } else if ($nilai < 2000) {
                    return " Seribu" . terbilangIndonesia($nilai - 1000);
                } else if ($nilai < 1000000) {
                    return terbilangIndonesia(intdiv($nilai, 1000)) . " Ribu" . terbilangIndonesia($nilai % 1000);
                } else if ($nilai < 1000000000) {
                    return terbilangIndonesia(intdiv($nilai, 1000000)) . " Juta" . terbilangIndonesia($nilai % 1000000);
                } else if ($nilai < 1000000000000) {
                    return terbilangIndonesia(intdiv($nilai, 1000000000)) . " Miliar" . terbilangIndonesia(fmod($nilai, 1000000000));
                } else {
                    return " " . number_format($nilai, 0, ',', '.');
                }
            }
        }
        $terbilangTagihanCetak = trim(terbilangIndonesia($totalTagihanInkaso)) . ' Rupiah';
        $terbilangSisaCetak = trim(terbilangIndonesia($totalSisaPiutangInkaso)) . ' Rupiah';
        $noSuratCetak = $penugasan->no_surat_grup ?: ($penugasan->no_tugas ?? ('ST-INK/' . date('Ymd-His')));
        $tanggalTugasFormatted = \Carbon\Carbon::parse($penugasan->tanggal_tugas ?? now())->translatedFormat('d F Y');
    @endphp

    <!-- Kontrol Cetak, Pilih Petugas & Pilih Maks 10 Faktur (Non-Printable Bar) -->
    <div class="max-w-4xl mx-auto mb-6 no-print bg-white p-4 rounded-2xl border border-slate-200 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-wrap">
                <a href="{{ route('keuangan.inkaso.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Kembali</span>
                </a>
                <div class="flex items-center gap-2 flex-wrap">
                    <label for="selectPetugasTop" class="text-xs font-bold text-slate-700 whitespace-nowrap flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <span>Pilih Petugas:</span>
                    </label>
                    <select id="selectPetugasTop" 
                            class="h-9 px-3 rounded-xl border border-amber-300 bg-amber-50/40 text-xs text-slate-900 font-bold focus:bg-white focus:ring-2 focus:ring-amber-500 focus:outline-hidden shadow-2xs cursor-pointer">
                        <option value="">-- Format Tulis Tangan (Titik-titik) --</option>
                        <option value="Ahmad Supardi" {{ $namaPetugas === 'Ahmad Supardi' ? 'selected' : '' }}>Ahmad Supardi (Kota Tasikmalaya)</option>
                        <option value="Rudi Hermawan" {{ $namaPetugas === 'Rudi Hermawan' ? 'selected' : '' }}>Rudi Hermawan (Ciamis &amp; Singaparna)</option>
                        <option value="Dadan Ramdani" {{ $namaPetugas === 'Dadan Ramdani' ? 'selected' : '' }}>Dadan Ramdani (Banjar &amp; Pangandaran)</option>
                        <option value="Yudi Permana" {{ $namaPetugas === 'Yudi Permana' ? 'selected' : '' }}>Yudi Permana (Garut &amp; Priangan)</option>
                        <option value="__custom__" {{ !in_array($namaPetugas, ['', 'Ahmad Supardi', 'Rudi Hermawan', 'Dadan Ramdani', 'Yudi Permana']) ? 'selected' : '' }}>️ Ketik Nama Lainnya...</option>
                    </select>

                    <input type="text" 
                           id="petugasInput" 
                           value="{{ $namaPetugas }}" 
                           placeholder="Ketik nama petugas..." 
                           autocomplete="off"
                           class="h-9 px-3 rounded-xl border border-amber-300 bg-white text-xs text-slate-900 font-bold focus:ring-2 focus:ring-amber-500 focus:outline-hidden w-56 shadow-2xs {{ in_array($namaPetugas, ['Ahmad Supardi', 'Rudi Hermawan', 'Dadan Ramdani', 'Yudi Permana', '']) ? 'hidden' : '' }}">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="togglePanelPilihFaktur()" class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 text-xs font-bold transition cursor-pointer">
                    <span>+ Pilih Faktur Inkaso (<span id="badgeCountTop">{{ $listFakturs->count() }}</span>/10)</span>
                </button>
                <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-md transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Surat Tugas</span>
                </button>
            </div>
        </div>

        <!-- Panel Collapsible: Pilih s/d 10 Faktur Piutang -->
        <div id="panelPilihFaktur" style="display: none;" class="pt-4 border-t border-slate-200 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h4 class="text-xs font-bold text-slate-900">Pilih Faktur yang Dibawa Petugas (Maksimal 10 Faktur)</h4>
                    <p class="text-[11px] text-slate-500">Centang faktur piutang yang ingin digabungkan dalam 1 lembar Surat Penugasan Inkaso.</p>
                </div>
                <div class="flex items-center gap-2">
                    <input type="text" id="searchFakturInkaso" oninput="filterFakturInkasoList(this.value)" placeholder="Cari No. Faktur / Pelanggan..."
                           class="h-8 px-3 rounded-lg border border-slate-300 text-xs text-slate-800 focus:border-blue-500">
                    <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-950 border border-amber-300 text-xs font-black whitespace-nowrap">
                        Terpilih: <span id="selectedCountLabel">{{ $listFakturs->count() }}</span> / 10 Faktur
                    </span>
                </div>
            </div>

            <div id="warningMaxFaktur" style="display: none;" class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                Maksimal 10 faktur yang dapat diambil dalam 1 Surat Penugasan Inkaso.
            </div>

            <div class="border border-slate-200 rounded-xl overflow-y-auto bg-slate-50/50 p-2 grid grid-cols-1 sm:grid-cols-2 gap-2" style="max-height: 240px;">
                @foreach($daftarFakturPiutang ?? [] as $fp)
                    @php $isChecked = in_array($fp->id, $selectedIdsArr); @endphp
                    <label class="faktur-inkaso-option flex items-start gap-2.5 p-2.5 rounded-xl border {{ $isChecked ? 'bg-blue-50/80 border-blue-300' : 'bg-white border-slate-200' }} hover:border-blue-300 cursor-pointer transition text-xs"
                           data-search="{{ strtolower($fp->no_faktur . ' ' . ($fp->customer->nama_customer ?? '')) }}">
                        <input type="checkbox"
                               name="pilih_faktur_id"
                               value="{{ $fp->id }}"
                               {{ $isChecked ? 'checked' : '' }}
                               onchange="handleCheckboxFakturInkaso(this)"
                               class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-blue-700">{{ $fp->no_faktur }}</span>
                                <span class="font-mono font-black text-rose-600 text-[11px]">Rp {{ number_format($fp->sisa_piutang, 0, ',', '.') }}</span>
                            </div>
                            <div class="font-bold text-slate-900 truncate">{{ $fp->customer->nama_customer ?? 'UMUM' }}</div>
                            <div class="text-[10px] text-slate-400 truncate">{{ $fp->customer->alamat ?? '-' }}</div>
                        </div>
                    </label>
                @endforeach
            </div>

            <div class="flex items-center justify-end gap-2">
                <button type="button" onclick="togglePanelPilihFaktur()" class="px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold cursor-pointer">
                    Tutup
                </button>
                <button type="button" onclick="terapkanPilihanFakturInkaso()" class="px-4 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                    Terapkan ke Surat Tugas
                </button>
            </div>
        </div>
    </div>

    <!-- Lembar Surat Tugas Resmi (Format Standar Surat Resmi Nasional ala LP3I / Perusahaan Media) -->
    <div class="max-w-4xl mx-auto bg-white p-6 sm:p-10 rounded-xl border border-slate-200 shadow-sm print-shadow print:p-0 print:border-none print:shadow-none print:rounded-none print:m-0">
        
        <!-- Kop Surat Resmi HU Kabar Priangan -->
        <div class="pb-2 print:pb-1.5">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('kabarpriangan.png') }}"
                         alt="Kabar Priangan"
                         class="h-12 sm:h-14 w-auto object-contain shrink-0 print:h-12"
                         onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                    <div>
                        <h1 class="text-sm sm:text-base print:text-[13pt] font-black text-slate-900 uppercase tracking-tight leading-tight">
                            HARIAN UMUM KABAR PRIANGAN
                        </h1>
                        <h2 class="text-xs sm:text-sm print:text-[10pt] font-bold text-slate-800 uppercase tracking-wide leading-tight">
                            DIVISI KEUANGAN &bull; BAGIAN FAKTUR &amp; PENAGIHAN PIUTANG (INKASO)
                        </h2>
                        <p class="text-[10.5px] sm:text-xs print:text-[8.5pt] text-slate-600 leading-tight mt-0.5">
                            Sekretariat: Jl. Dr. Sukardjo No. 51 Kota Tasikmalaya 46112 | Telp: (0265) 331234
                        </p>
                        <p class="text-[10px] sm:text-xs print:text-[8pt] text-slate-500 leading-tight">
                            E-mail: surat@kabarpriangan.co.id &bull; Website: www.kabarpriangan.co.id
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Garis Ganda Standar Kop Surat Resmi (Tebal di atas, Tipis di bawah) -->
        <div class="border-b-[2.5px] border-slate-900 mb-[1.5px]"></div>
        <div class="border-b-[0.75px] border-slate-900 mb-3.5 print:mb-2.5"></div>

        <!-- Informasi Nomor, Lampiran, Perihal & Tanggal Surat (Sesuai Referensi LP3I) -->
        <div class="flex justify-between items-start text-xs sm:text-sm print:text-[9.5pt] mb-3 print:mb-2 leading-snug">
            <div class="space-y-0.5">
                <div class="flex">
                    <span class="w-20 text-slate-700 font-medium">Nomor</span>
                    <span class="mr-2">:</span>
                    <span class="font-bold font-mono text-slate-900">{{ $noSuratCetak }}</span>
                </div>
                <div class="flex">
                    <span class="w-20 text-slate-700 font-medium">Lampiran</span>
                    <span class="mr-2">:</span>
                    <span>-</span>
                </div>
                <div class="flex">
                    <span class="w-20 text-slate-700 font-medium">Perihal</span>
                    <span class="mr-2">:</span>
                    <span class="font-bold text-slate-900 underline">SURAT PENUGASAN PENAGIHAN LAPANGAN (INKASO)</span>
                </div>
            </div>
            <div class="text-right">
                <span class="font-medium text-slate-900">Tasikmalaya, {{ $tanggalTugasFormatted }}</span>
            </div>
        </div>

        <!-- Tujuan Surat -->
        <div class="text-xs sm:text-sm print:text-[9.5pt] mb-3 print:mb-2 leading-snug">
            <p class="text-slate-700">Kepada Yth.</p>
            <p class="font-bold text-slate-900">
                Petugas Penagihan Lapangan (<span id="previewNamaPetugas">{{ !empty($namaPetugas) ? strtoupper($namaPetugas) : '...................................................' }}</span>)
            </p>
            <p class="text-slate-600">di Tempat</p>
        </div>

        <!-- Paragraf Pengantar & Identitas Penugasan (Format Indentasi Rapi Standar LP3I) -->
        <div class="text-xs sm:text-sm print:text-[9.5pt] leading-normal text-slate-800 space-y-2 mb-3 print:mb-2">
            <p>
                Dengan hormat,<br>
                Sehubungan dengan pelaksanaan penagihan piutang pelanggan dan agen Harian Umum Kabar Priangan yang telah memasuki masa jatuh tempo, Bagian Faktur &amp; Keuangan memberikan penugasan resmi penagihan lapangan kepada:
            </p>
            <div class="pl-4 space-y-0.5 text-xs sm:text-sm print:text-[9pt]">
                <div class="flex">
                    <span class="w-32 text-slate-600">Nama Petugas</span>
                    <span class="mr-2">:</span>
                    <span class="font-bold text-slate-900 uppercase" id="previewNamaPetugasDetail">{{ !empty($namaPetugas) ? strtoupper($namaPetugas) : '...................................................' }}</span>
                </div>
                <div class="flex">
                    <span class="w-32 text-slate-600">Jabatan</span>
                    <span class="mr-2">:</span>
                    <span>Petugas Penagihan Lapangan (Inkaso)</span>
                </div>
                <div class="flex">
                    <span class="w-32 text-slate-600">Tanggal Tugas</span>
                    <span class="mr-2">:</span>
                    <span class="font-mono">{{ $tanggalTugasFormatted }}</span>
                </div>
                <div class="flex">
                    <span class="w-32 text-slate-600">Jumlah Faktur</span>
                    <span class="mr-2">:</span>
                    <span>{{ $listFakturs->count() }} Dokumen Faktur (Maksimal 10 Faktur)</span>
                </div>
                <div class="flex">
                    <span class="w-32 text-slate-600">Total Piutang</span>
                    <span class="mr-2">:</span>
                    <span class="font-bold font-mono text-slate-900">Rp {{ number_format($totalTagihanInkaso, 0, ',', '.') }}</span>
                </div>
                <div class="flex">
                    <span class="w-32 text-slate-600">Terbilang</span>
                    <span class="mr-2">:</span>
                    <span class="italic text-slate-700">{{ $terbilangTagihanCetak }}</span>
                </div>
            </div>
            <p class="pt-0.5">
                Adapun rincian faktur piutang yang wajib ditagihkan adalah sebagai berikut:
            </p>
        </div>

        <!-- Tabel Rincian Piutang Faktur (1 s/d 10 Faktur) Border 1px Hitam Rapat Standar Dokumen Cetak -->
        <div class="mb-3 print:mb-2">
            <table class="w-full text-xs print:text-[9pt] border-collapse border border-slate-900">
                <thead>
                    <tr class="bg-slate-100 print:bg-slate-100 text-slate-900 font-bold border-b border-slate-900">
                        <th class="border border-slate-900 py-1.5 px-2 text-center w-8 print:py-1">No.</th>
                        <th class="border border-slate-900 py-1.5 px-2 text-left print:py-1">No. Faktur</th>
                        <th class="border border-slate-900 py-1.5 px-2.5 text-left print:py-1">Pelanggan / Agen</th>
                        <th class="border border-slate-900 py-1.5 px-2 text-right print:py-1">Tagihan</th>
                        <th class="border border-slate-900 py-1.5 px-2 text-right print:py-1">Terbayar</th>
                        <th class="border border-slate-900 py-1.5 px-2 text-right print:py-1">Sisa Piutang</th>
                        <th class="border border-slate-900 py-1.5 px-2 text-center print:py-1">Status / Paraf</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($listFakturs as $idx => $itemFaktur)
                        <tr class="border-b border-slate-900">
                            <td class="border border-slate-900 py-1 px-2 text-center font-mono">{{ $idx + 1 }}</td>
                            <td class="border border-slate-900 py-1 px-2 whitespace-nowrap">
                                <div class="font-mono font-bold">{{ $itemFaktur->no_faktur }}</div>
                                @if($itemFaktur->tanggal_faktur)
                                    <div class="text-[10px] print:text-[7.5pt] text-slate-500">{{ $itemFaktur->tanggal_faktur->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td class="border border-slate-900 py-1 px-2.5">
                                <div class="font-bold text-slate-900">{{ $itemFaktur->customer->nama_customer ?? 'UMUM' }}</div>
                                <div class="text-[10px] print:text-[7.5pt] text-slate-600">
                                    {{ $itemFaktur->customer->alamat ?? ($itemFaktur->customer->kota ?? 'Tasikmalaya') }}
                                    @if(!empty($itemFaktur->customer->no_telepon))
                                        &bull; {{ $itemFaktur->customer->no_telepon }}
                                    @endif
                                </div>
                            </td>
                            <td class="border border-slate-900 py-1 px-2 text-right font-mono tabular-nums whitespace-nowrap">
                                Rp {{ number_format($itemFaktur->total_tagihan, 0, ',', '.') }}
                            </td>
                            <td class="border border-slate-900 py-1 px-2 text-right font-mono tabular-nums whitespace-nowrap">
                                Rp {{ number_format($itemFaktur->total_terbayar, 0, ',', '.') }}
                            </td>
                            <td class="border border-slate-900 py-1 px-2 text-right font-mono tabular-nums font-bold whitespace-nowrap">
                                Rp {{ number_format($itemFaktur->sisa_piutang, 0, ',', '.') }}
                            </td>
                            <td class="border border-slate-900 py-1 px-2 text-center whitespace-nowrap text-[11px] print:text-[8pt] font-medium">
                                {{ (float)$itemFaktur->sisa_piutang <= 0 ? 'Lunas' : 'Belum Bayar' }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-100 print:bg-slate-100 font-bold border-t-2 border-slate-900">
                        <td colspan="3" class="border border-slate-900 py-1.5 px-2 text-right uppercase text-[11px] print:text-[8.5pt]">
                            Total Keseluruhan ({{ $listFakturs->count() }} Faktur):
                        </td>
                        <td class="border border-slate-900 py-1.5 px-2 text-right font-mono tabular-nums whitespace-nowrap">
                            Rp {{ number_format($totalTagihanInkaso, 0, ',', '.') }}
                        </td>
                        <td class="border border-slate-900 py-1.5 px-2 text-right font-mono tabular-nums whitespace-nowrap">
                            Rp {{ number_format($totalTerbayarInkaso, 0, ',', '.') }}
                        </td>
                        <td class="border border-slate-900 py-1.5 px-2 text-right font-mono tabular-nums font-bold whitespace-nowrap">
                            Rp {{ number_format($totalSisaPiutangInkaso, 0, ',', '.') }}
                        </td>
                        <td class="border border-slate-900 py-1.5 px-2"></td>
                    </tr>
                    @if($totalSisaPiutangInkaso > 0)
                    <tr class="bg-slate-50 print:bg-slate-50 text-[10.5px] print:text-[8pt]">
                        <td colspan="7" class="border border-slate-900 py-1 px-2.5">
                            <span class="font-bold">Terbilang Sisa Piutang:</span>
                            <span class="italic text-slate-800">{{ $terbilangSisaCetak }}</span>
                        </td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @php
            $catatanList = $listFakturs->filter(fn ($f) => !empty($f->catatan));
        @endphp
        @if($catatanList->isNotEmpty())
            <div class="mb-3 text-[10.5px] print:text-[8pt] text-slate-700 italic">
                <span class="font-bold not-italic">Catatan:</span>
                @foreach($catatanList as $cf)
                    <span>[{{ $cf->no_faktur }}] {{ $cf->catatan }}</span>{{ !$loop->last ? ' &bull; ' : '' }}
                @endforeach
            </div>
        @endif

        <!-- Paragraf Penutup Resmi -->
        <div class="text-xs sm:text-sm print:text-[9.5pt] leading-normal text-slate-800 space-y-1 mb-3 print:mb-2">
            <p>
                Rincian penagihan secara mendetail terlampir pada dokumen penagihan ini. Hasil penagihan wajib disetorkan ke Bagian Kasir / Keuangan melalui bukti setoran (BSK) sesuai ketentuan perusahaan.
            </p>
            <p>
                Demikian surat penugasan penagihan ini kami sampaikan untuk dilaksanakan dengan sebaik-baiknya dan penuh tanggung jawab. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
            </p>
        </div>

        <!-- Tanda Tangan Resmi Pengesahan Berdampingan (Format Panitia LP3I) -->
        <div class="grid grid-cols-2 gap-8 text-center text-xs sm:text-sm print:text-[9.5pt] pt-2 print:pt-1">
            <div>
                <p class="text-slate-700 font-medium mb-12 print:mb-9">Petugas Penagih (Inkaso),</p>
                <p class="font-bold text-slate-900 uppercase underline underline-offset-2" id="previewTandaTangan">{{ !empty($namaPetugas) ? strtoupper($namaPetugas) : '...................................................' }}</p>
                <p class="text-slate-500 text-[10.5px] print:text-[7.5pt]">Petugas Lapangan</p>
            </div>
            <div>
                <p class="text-slate-700 font-medium">Tasikmalaya, {{ $tanggalTugasFormatted }}</p>
                <p class="text-slate-700 font-medium mb-12 print:mb-9">Bagian Faktur &amp; Keuangan,</p>
                <p class="font-bold text-slate-900 underline underline-offset-2">Kepala Divisi Keuangan</p>
                <p class="text-slate-500 text-[10.5px] print:text-[7.5pt]">Harian Umum Kabar Priangan</p>
            </div>
        </div>

    </div>

    <!-- Script Reaktif Vanilla JS -->
    <script>
        function togglePanelPilihFaktur() {
            const panel = document.getElementById('panelPilihFaktur');
            if (!panel) return;
            panel.style.display = (panel.style.display === 'none' || !panel.style.display) ? 'block' : 'none';
        }

        function handleCheckboxFakturInkaso(cb) {
            const checked = document.querySelectorAll('input[name="pilih_faktur_id"]:checked');
            const warning = document.getElementById('warningMaxFaktur');
            if (checked.length > 10) {
                cb.checked = false;
                if (warning) warning.style.display = 'block';
                return;
            }
            if (warning) warning.style.display = 'none';
            const count = document.querySelectorAll('input[name="pilih_faktur_id"]:checked').length;
            const lbl = document.getElementById('selectedCountLabel');
            const badgeTop = document.getElementById('badgeCountTop');
            if (lbl) lbl.textContent = count;
            if (badgeTop) badgeTop.textContent = count;
        }

        function filterFakturInkasoList(q) {
            const term = (q || '').toLowerCase().trim();
            document.querySelectorAll('.faktur-inkaso-option').forEach(function(el) {
                const hay = el.getAttribute('data-search') || '';
                el.style.display = (!term || hay.indexOf(term) !== -1) ? 'flex' : 'none';
            });
        }

        function terapkanPilihanFakturInkaso() {
            const checked = Array.from(document.querySelectorAll('input[name="pilih_faktur_id"]:checked')).map(el => el.value);
            if (checked.length === 0) {
                alert('Pilih minimal 1 faktur piutang untuk Surat Tugas Inkaso.');
                return;
            }
            const selectEl = document.getElementById('selectPetugasTop');
            let petugasVal = selectEl.value;
            if (petugasVal === '__custom__') {
                petugasVal = document.getElementById('petugasInput').value.trim();
            }

            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('faktur_ids', checked.join(','));
            if (petugasVal) {
                currentUrl.searchParams.set('petugas', petugasVal);
            } else {
                currentUrl.searchParams.delete('petugas');
            }
            window.location.href = currentUrl.toString();
        }

        document.addEventListener('DOMContentLoaded', function () {
            const selectEl = document.getElementById('selectPetugasTop');
            const inputEl = document.getElementById('petugasInput');
            const previewEl = document.getElementById('previewNamaPetugas');
            const previewDetailEl = document.getElementById('previewNamaPetugasDetail');
            const ttdEl = document.getElementById('previewTandaTangan');

            function syncPetugas(nama) {
                const clean = (nama || '').trim();
                const display = clean.toUpperCase();
                if (previewEl) {
                    previewEl.textContent = clean ? display : '................................................... (PETUGAS PENAGIH LAPANGAN)';
                }
                if (previewDetailEl) {
                    previewDetailEl.textContent = clean ? display : '................................................... (PETUGAS PENAGIH LAPANGAN)';
                }
                if (ttdEl) {
                    ttdEl.textContent = clean ? display : '...............................................';
                }
            }

            if (selectEl) {
                selectEl.addEventListener('change', function () {
                    const val = this.value;
                    if (val === '__custom__') {
                        inputEl.classList.remove('hidden');
                        inputEl.focus();
                        syncPetugas(inputEl.value);
                    } else if (val === '') {
                        inputEl.classList.add('hidden');
                        inputEl.value = '';
                        syncPetugas('');
                    } else {
                        inputEl.classList.add('hidden');
                        inputEl.value = val;
                        syncPetugas(val);
                    }
                });
            }

            if (inputEl) {
                inputEl.addEventListener('input', function () {
                    syncPetugas(this.value);
                });
            }
        });
    </script>
</body>
</html>