<x-app-layout>
    <div class="space-y-5">

        <!-- Header Halaman (Standar 60-30-10) -->
        <div class="print:hidden bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                        Laporan Penjualan Koran (Eksemplar)
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Rekapitulasi distribusi bulanan per agen (Langganan, Konsinyasi, Perkenalan, dan Gratis).
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('sirkulasi.cetak.penjualan.print', request()->query()) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Laporan</span>
                </a>
            </div>
        </div>

        <!-- KPI Ringkasan Eksemplar Sirkulasi -->
        <div class="print:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Langganan</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalLangganan, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">eks</span></p>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Konsinyasi / Eceran</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">{{ number_format($totalKonsinyasi, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">eks</span></p>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Perkenalan</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalPengenalan, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">eks</span></p>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Gratis</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalGratis, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">eks</span></p>
            </div>
            <div class="bg-kp-blue-50 border border-kp-blue-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-kp-blue-700 uppercase tracking-wider block">Total Koran Dikirim</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">{{ number_format($totalKirim, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-kp-blue-600">eks</span></p>
            </div>
        </div>

        <!-- Bar Filter Lengkap (Periode, Wilayah, Jurusan, Status Pengiriman, Pencarian Agen) -->
        <form method="GET"
              action="{{ route('sirkulasi.cetak.penjualan') }}"
              x-data="{ mode: '{{ $modePeriode }}' }"
              class="print:hidden bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
            <!-- Baris 1: Periode, Wilayah, Rute Jurusan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Mode Periode</label>
                    <select name="mode_periode" x-model="mode" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                        <option value="bulanan">Bulanan</option>
                        <option value="harian">Harian</option>
                        <option value="rentang">Rentang Tanggal</option>
                    </select>
                </div>

                <div x-show="mode === 'bulanan'" x-cloak class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Bulan</label>
                    <input type="month" name="bulan" value="{{ $bulanPilihan }}" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                </div>

                <div x-show="mode === 'harian'" x-cloak class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ $tanggalPilihan }}" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                </div>

                <div x-show="mode === 'rentang'" x-cloak class="sm:col-span-2 lg:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari - Sampai</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="date" name="tanggal_awal" value="{{ $tanggalAwal }}" class="w-full h-10 px-2.5 bg-white border border-slate-300 rounded-xl text-xs font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600">
                        <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="w-full h-10 px-2.5 bg-white border border-slate-300 rounded-xl text-xs font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600">
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Wilayah</label>
                    <select name="wilayah" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                        <option value="">Semua Wilayah</option>
                        @foreach($daftarWilayah as $w)
                            <option value="{{ $w }}" @selected($wilayahFilter === $w)>{{ $w }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-4">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Rute Jurusan</label>
                    <select name="jurusan" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                        <option value="">Semua Jurusan</option>
                        @foreach($daftarJurusan as $j)
                            <option value="{{ $j }}" @selected($jurusanFilter === $j)>{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Baris 2: Status Kirim, Cari Agen, Tombol Aksi -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status Kirim</label>
                    <select name="status_kirim" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                        <option value="semua" @selected($statusKirim === 'semua')>Semua Agen</option>
                        <option value="ada" @selected($statusKirim === 'ada')>Ada Kirim (&gt; 0)</option>
                        <option value="kosong" @selected($statusKirim === 'kosong')>Belum Kirim (0)</option>
                    </select>
                </div>

                <div class="lg:col-span-6">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari Agen</label>
                    <input type="text" name="q" value="{{ $searchQuery }}" placeholder="Ketik kode agen atau nama agen..." class="w-full h-10 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex items-center justify-end gap-2">
                    <button type="submit" class="flex-1 lg:flex-none h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap shrink-0">
                        Filter
                    </button>
                    @if($wilayahFilter !== '' || $jurusanFilter !== '' || $statusKirim !== 'semua' || $searchQuery !== '' || $modePeriode !== 'bulanan')
                        <a href="{{ route('sirkulasi.cetak.penjualan') }}" class="h-10 px-4 inline-flex items-center justify-center bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl transition whitespace-nowrap shrink-0">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <!-- Header Khusus Cetak Continuous Form -->
        <div class="hidden print:block font-mono text-black mb-2">
            <div class="text-xs font-bold uppercase tracking-wide">LAPORAN PENJUALAN KORAN HU. KABAR PRIANGAN</div>
            <div class="text-[11px] uppercase mt-0.5">PERIODE : {{ strtoupper($periodeLabel) }}</div>
        </div>

        <!-- Tabel Rekapitulasi Eksemplar per Agen -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden printable-area print:border-none print:shadow-none print:p-0 print:rounded-none">
            <div class="overflow-x-auto min-h-[300px] print:overflow-visible print:min-h-0">
                <table class="w-full text-left text-sm border-collapse print:min-w-0 print:w-full table-penjualan-print">
                    <thead class="border-b border-slate-200 font-bold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-10">No</th>
                            <th class="py-3 px-3.5">Kode Agen</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">Wilayah</th>
                            <th class="py-3 px-3.5">Rute Jurusan</th>
                            <th class="py-3 px-3.5 text-right">Langg.</th>
                            <th class="py-3 px-3.5 text-right">Kons.</th>
                            <th class="py-3 px-3.5 text-right">Perk.</th>
                            <th class="py-3 px-3.5 text-right">Gratis</th>
                            <th class="py-3 px-3.5 text-right">Jumlah</th>
                            <th class="print:hidden py-3 px-3.5 text-center w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @foreach($rekapPenjualan as $idx => $rp)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-mono print:py-1 print:px-1">{{ $idx + 1 }}</td>
                                <td class="py-3.5 px-3.5 font-mono text-kp-blue-700 font-bold print:text-black print:py-1 print:px-1">{{ $rp->kode_agen }}</td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900 print:py-1 print:px-1">{{ $rp->nama_agen }}</td>
                                <td class="py-3.5 px-3.5 text-slate-600 print:py-1 print:px-1">{{ $rp->wilayah }}</td>
                                <td class="py-3.5 px-3.5 text-slate-600 print:py-1 print:px-1">{{ $rp->jurusan }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums print:py-1 print:px-1">{{ number_format($rp->langganan, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-kp-blue-700 tabular-nums print:text-black print:py-1 print:px-1">{{ number_format($rp->konsinyasi, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums print:py-1 print:px-1">{{ number_format($rp->pengenalan, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums print:py-1 print:px-1">{{ number_format($rp->gratis, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-bold text-slate-900 tabular-nums print:py-1 print:px-1">{{ number_format($rp->kirim, 0, ',', '.') }}</td>
                                <td class="print:hidden py-3.5 px-3.5 text-center" x-data="{ open: false }" :class="{ 'relative z-50': open }">
                                    <div class="relative inline-block text-left" @click.outside="open = false">
                                        <button type="button" @click="open = !open" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.5" /><circle cx="12" cy="12" r="1.5" /><circle cx="12" cy="19" r="1.5" /></svg>
                                        </button>
                                        <div x-cloak x-show="open" class="absolute right-0 top-full mt-1.5 w-44 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 text-left">
                                            <a href="{{ route('sirkulasi.tabel.agen', ['search' => $rp->kode_agen]) }}" class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <span>Detail Agen</span>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold text-slate-900 border-t-2 border-slate-200 print:bg-white">
                        <tr>
                            <td colspan="5" class="py-3.5 px-3.5 text-right uppercase text-xs font-bold text-slate-700 print:py-1 print:px-1">Total Akumulasi:</td>
                            <td class="py-3.5 px-3.5 text-right font-mono tabular-nums print:py-1 print:px-1">{{ number_format($totalLangganan, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3.5 text-right font-mono font-bold text-kp-blue-700 tabular-nums print:text-black print:py-1 print:px-1">{{ number_format($totalKonsinyasi, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3.5 text-right font-mono tabular-nums print:py-1 print:px-1">{{ number_format($totalPengenalan, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3.5 text-right font-mono tabular-nums print:py-1 print:px-1">{{ number_format($totalGratis, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3.5 text-right font-mono font-bold text-slate-900 tabular-nums print:py-1 print:px-1">{{ number_format($totalKirim, 0, ',', '.') }}</td>
                            <td class="print:hidden"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Tanda Tangan Resmi Sirkulasi (Hanya Tampil Saat Print) -->
        <div class="hidden print:block mt-4 font-mono text-[10px] text-black break-inside-avoid">
            <div class="text-[10px] mb-3">
                Tasikmalaya, {{ now('Asia/Jakarta')->format('d-m-Y  H:i:s') }}
            </div>
            <div class="grid grid-cols-3 gap-6">
                <div>
                    <div>Adm. Sirkulasi,</div>
                    <div class="h-12"></div>
                    <div class="font-bold">YANA SUPRIATNA</div>
                </div>
                <div>
                    <div>Asbid. Sirkulasi,</div>
                    <div class="h-12"></div>
                    <div class="font-bold">A. SANUSI</div>
                </div>
                <div>
                    <div>Mengetahui,</div>
                    <div>Manager Pemasaran &amp; Promosi,</div>
                    <div class="h-10"></div>
                    <div class="font-bold">MOCH. AI NURDIN</div>
                </div>
            </div>
        </div>

    </div>

    <style>
        @media print {
            header, footer, nav, aside, .print\:hidden, .no-print, [x-cloak] { display: none !important; }
            @page { size: letter portrait; margin: 8mm 8mm; }
            body, html, main, .printable-area {
                background: #ffffff !important;
                background-color: #ffffff !important;
                color: #000000 !important;
                font-family: Consolas, "Courier New", monospace !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow: visible !important;
            }
            table.table-penjualan-print {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 8.5px !important;
                line-height: 1.25 !important;
                table-layout: auto !important;
            }
            html body main table.table-penjualan-print thead,
            html body main table.table-penjualan-print thead tr,
            html body main table.table-penjualan-print thead th,
            html body.is-sirkulasi-view main.is-sirkulasi-view table.table-penjualan-print > thead,
            html body.is-sirkulasi-view main.is-sirkulasi-view table.table-penjualan-print > thead tr,
            html body.is-sirkulasi-view main.is-sirkulasi-view table.table-penjualan-print > thead th,
            html body.is-sirkulasi-view main.is-sirkulasi-view table.table-penjualan-print > thead th *,
            html body main table.table-penjualan-print tfoot,
            html body main table.table-penjualan-print tfoot tr,
            html body main table.table-penjualan-print tfoot td {
                background: #ffffff !important;
                background-color: #ffffff !important;
                background-image: none !important;
                color: #000000 !important;
                box-shadow: none !important;
            }
            html body.is-sirkulasi-view main.is-sirkulasi-view table.table-penjualan-print th,
            html body.is-sirkulasi-view main.is-sirkulasi-view table.table-penjualan-print td {
                background: transparent !important;
                background-color: transparent !important;
                border-bottom: none !important;
                padding: 2px 3px !important;
                color: #000000 !important;
                white-space: normal !important;
                word-break: break-word !important;
            }
            html body.is-sirkulasi-view main.is-sirkulasi-view table.table-penjualan-print > thead th {
                border-top: 2px dashed #000000 !important;
                border-bottom: 2px dashed #000000 !important;
                font-weight: 800 !important;
                padding: 4px 3px !important;
                white-space: nowrap !important;
            }
            html body.is-sirkulasi-view main.is-sirkulasi-view table.table-penjualan-print > tfoot td {
                border-top: 1px solid #000000 !important;
                border-bottom: 2px dashed #000000 !important;
                font-weight: 800 !important;
                padding: 4px 3px !important;
            }
        }
    </style>
</x-app-layout>
