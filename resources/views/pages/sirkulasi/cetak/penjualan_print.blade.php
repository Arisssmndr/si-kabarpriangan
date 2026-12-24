<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $periodeHeader = strtoupper(\Carbon\Carbon::parse($bulanPilihan . '-01')->translatedFormat('F Y'));
    @endphp
    <title>LAPORAN PENJUALAN KORAN BULANAN HU. KABAR PRIANGAN - {{ $periodeHeader }}</title>
    <link rel="icon" href="{{ asset('kabarpriangan.png') }}" type="image/png">
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: letter portrait;
            margin: 8.5mm 4.5mm 5mm 4.5mm;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead {
            display: table-header-group;
        }
        tfoot {
            display: table-row-group;
        }
        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .signature-block {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        @media print {
            .no-print { display: none !important; }
            html, body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                color: #000000 !important;
                width: 100% !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .sheet-wrapper {
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .sheet-box {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-black font-mono antialiased">

    <!-- Toolbar Non-Cetak -->
    <div class="no-print sticky top-0 z-40 bg-white border-b border-slate-200 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3 shadow-xs font-sans">
        <div class="flex items-center gap-3">
            <a href="{{ route('sirkulasi.cetak.penjualan', ['bulan' => $bulanPilihan]) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                &larr; Kembali ke Laporan Penjualan
            </a>
            <span class="text-xs text-slate-500 hidden md:inline">
                Dicetak sesuai periode: <strong class="text-slate-800">{{ \Carbon\Carbon::parse($bulanPilihan . '-01')->translatedFormat('F Y') }}</strong>
            </span>
        </div>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 h-9 px-4 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
            <span>Cetak Continuous Form</span>
        </button>
    </div>

    <!-- Lembar Dokumen Cetak Continuous Form Dot-Matrix (Letter Portrait 8.5" x 11") -->
    <div class="sheet-wrapper mx-auto p-4 sm:p-6" style="max-width: 215.9mm;">
        <div class="sheet-box bg-white border border-slate-200 rounded-xl shadow-sm p-5 sm:p-6 font-mono text-black">

            <div class="mb-3">
                <div class="text-xs font-bold uppercase tracking-wide">
                    LAPORAN PENJUALAN KORAN BULANAN HU. KABAR PRIANGAN
                </div>
                <div class="text-[11px] uppercase mt-0.5">
                    PERIODE : {{ $periodeHeader }}
                </div>
            </div>

            <table class="w-full text-left text-[10.5px] leading-tight border-collapse font-mono text-black">
                <thead>
                    <tr class="border-y-2 border-dashed border-black uppercase font-bold">
                        <th class="py-1 px-1.5 w-8 text-center">NO.</th>
                        <th class="py-1 px-1.5 w-24">KODE AGEN</th>
                        <th class="py-1 px-1.5">NAMA AGEN</th>
                        <th class="py-1 px-1.5">WILAYAH</th>
                        <th class="py-1 px-1.5">RUTE JURUSAN</th>
                        <th class="py-1 px-1.5 text-right w-14">LANGG.</th>
                        <th class="py-1 px-1.5 text-right w-14">KONS.</th>
                        <th class="py-1 px-1.5 text-right w-14">PERK.</th>
                        <th class="py-1 px-1.5 text-right w-14">GRATIS</th>
                        <th class="py-1 px-1.5 text-right w-16">JUMLAH</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rekapPenjualan as $idx => $rp)
                        <tr>
                            <td class="py-0.5 px-1.5 text-center">{{ $idx + 1 }}</td>
                            <td class="py-0.5 px-1.5">{{ $rp->kode_agen }}</td>
                            <td class="py-0.5 px-1.5 uppercase">{{ $rp->nama_agen }}</td>
                            <td class="py-0.5 px-1.5 uppercase">{{ $rp->wilayah }}</td>
                            <td class="py-0.5 px-1.5 uppercase">{{ $rp->jurusan }}</td>
                            <td class="py-0.5 px-1.5 text-right tabular-nums">{{ number_format($rp->langganan, 0, ',', '.') }}</td>
                            <td class="py-0.5 px-1.5 text-right tabular-nums">{{ number_format($rp->konsinyasi, 0, ',', '.') }}</td>
                            <td class="py-0.5 px-1.5 text-right tabular-nums">{{ number_format($rp->pengenalan, 0, ',', '.') }}</td>
                            <td class="py-0.5 px-1.5 text-right tabular-nums">{{ number_format($rp->gratis, 0, ',', '.') }}</td>
                            <td class="py-0.5 px-1.5 text-right font-bold tabular-nums">{{ number_format($rp->kirim, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-3 px-2 text-center text-slate-500">- Tidak ada data penjualan koran pada periode ini -</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="border-t border-b-2 border-dashed border-black font-bold">
                        <td colspan="5" class="py-1 px-1.5 text-right uppercase">TOTAL AKUMULASI :</td>
                        <td class="py-1 px-1.5 text-right tabular-nums">{{ number_format($totalLangganan, 0, ',', '.') }}</td>
                        <td class="py-1 px-1.5 text-right tabular-nums">{{ number_format($totalKonsinyasi, 0, ',', '.') }}</td>
                        <td class="py-1 px-1.5 text-right tabular-nums">{{ number_format($totalPengenalan, 0, ',', '.') }}</td>
                        <td class="py-1 px-1.5 text-right tabular-nums">{{ number_format($totalGratis, 0, ',', '.') }}</td>
                        <td class="py-1 px-1.5 text-right tabular-nums">{{ number_format($totalKirim, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>

            <!-- Timestamp & Blok Pengesahan Dot-Matrix -->
            <div class="signature-block mt-3 pt-1.5">
                <div class="text-[10.5px] leading-tight">
                    Tasikmalaya, {{ now('Asia/Jakarta')->format('d-m-Y  H:i:s') }}
                </div>
                <div class="grid grid-cols-3 gap-6 mt-2.5 text-[11px] leading-tight">
                    <div>
                        <div>Adm. Sirkulasi,</div>
                        <div class="h-10"></div>
                        <div class="font-bold">YANA SUPRIATNA</div>
                    </div>
                    <div>
                        <div>Asbid. Sirkulasi,</div>
                        <div class="h-10"></div>
                        <div class="font-bold">A. SANUSI</div>
                    </div>
                    <div>
                        <div>Mengetahui,</div>
                        <div>Manager Pemasaran &amp; Promosi,</div>
                        <div class="h-8"></div>
                        <div class="font-bold">MOCH. AI NURDIN</div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>
