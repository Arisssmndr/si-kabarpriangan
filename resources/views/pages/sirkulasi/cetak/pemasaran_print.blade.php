<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $modePrintKata = match ($modePeriode) {
            'harian'   => 'HARIAN ',
            'mingguan' => 'MINGGUAN ',
            'bulanan'  => 'BULANAN ',
            'tahunan'  => 'TAHUNAN ',
            default    => '',
        };
        $tabsPemasaran = [
            'distribusi-harian'  => "LAPORAN {$modePrintKata}DISTRIBUSI AGEN BESAR/LANGSUNG HU. KABAR PRIANGAN",
            'rekap-harian'       => "LAPORAN REKAPITULASI {$modePrintKata}DISTRIBUSI AGEN BESAR/LANGSUNG HU. KABAR PRIANGAN",
            'agen-besar'         => 'LAPORAN DISTRIBUSI AGEN BESAR HU. KABAR PRIANGAN',
            'sub-agen'           => 'LAPORAN DISTRIBUSI SUB AGEN & KIOS HU. KABAR PRIANGAN',
            'rekap-terbit-bulan' => 'LAPORAN REKAP DISTRIBUSI HARIAN HU. KABAR PRIANGAN',
            'rekap-jurusan'      => 'LAPORAN DISTRIBUSI PER RUTE JURUSAN HU. KABAR PRIANGAN',
            'oplah-tahun'        => 'LAPORAN OPLAH KORAN TAHUNAN HU. KABAR PRIANGAN',
            'rekap-bln-wilayah'  => 'LAPORAN BULANAN PER WILAYAH HU. KABAR PRIANGAN',
        ];
        $judulCetak = $tabsPemasaran[$tab] ?? 'LAPORAN PEMASARAN SIRKULASI HU. KABAR PRIANGAN';
        $wilayahLabel = $wilayahFilter === 'all'
            ? 'SEMUA WILAYAH'
            : strtoupper($wilayahList->firstWhere('kode', $wilayahFilter)->nama ?? $wilayahFilter);
        $jurusanLabel = $jurusanFilter === 'all'
            ? 'SEMUA JURUSAN'
            : strtoupper($jurusanList->firstWhere('kode', $jurusanFilter)->nama_jurusan ?? ('RUTE ' . $jurusanFilter));
    @endphp
    <title>{{ $judulCetak }} - {{ $periodeCetakHeader }}</title>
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
            <a href="{{ route('sirkulasi.cetak.pemasaran', request()->query()) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                &larr; Kembali ke Filter Laporan
            </a>
            <span class="text-xs text-slate-500 hidden md:inline">
                Dicetak sesuai filter: <strong class="text-slate-800">{{ $periodeLabel }}</strong>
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

            @if($tab !== 'distribusi-harian')
                <div class="mb-3">
                    <div class="text-xs font-bold uppercase tracking-wide">
                        {{ $judulCetak }}
                    </div>
                    <div class="text-[11px] uppercase mt-0.5">
                        {{ $modePeriode === 'harian' ? 'HARI/TANGGAL' : 'PERIODE' }} : {{ $periodeCetakHeader }}
                    </div>
                    @if($wilayahFilter !== 'all' || $jurusanFilter !== 'all' || $searchQ !== '')
                        <div class="text-[11px] uppercase mt-0.5">
                            FILTER : WILAYAH {{ $wilayahLabel }} | JURUSAN {{ $jurusanLabel }}
                            @if($searchQ !== '') | CARI "{{ strtoupper($searchQ) }}" @endif
                        </div>
                    @endif
                </div>
            @endif

            <!-- Konten Laporan Sesuai Filter Aktif -->
            @include('pages.sirkulasi.cetak.partials.pemasaran_content', ['isPrintMode' => true])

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
