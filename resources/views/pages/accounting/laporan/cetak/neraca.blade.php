<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Neraca - {{ $periode ?? date('Y-m') }}</title>
    <style>
        @page {
            size: auto;
            margin: 6mm 8mm;
        }
        body {
            font-family: 'Courier New', Courier, monospace, 'Lucida Console';
            font-size: 9.5pt;
            line-height: 1.28;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 20px 10px;
        }
        .screen-actions {
            max-width: 1000px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            flex-wrap: wrap;
            gap: 10px;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .btn-print {
            background: #0A72AC;
            color: #fff;
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.12);
        }
        .btn-print:hover { background: #085a88; }
        .btn-back {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-back:hover { background: #f8fafc; }
        .paper-container {
            max-width: 1000px;
            margin: 0 auto;
            background: #fff;
            padding: 24px 32px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            box-sizing: border-box;
            position: relative;
        }
        .paper-container::before {
            content: "";
            position: absolute;
            left: 8px; top: 0; bottom: 0; width: 10px;
            background-image: radial-gradient(circle, #94a3b8 2.5px, transparent 3px);
            background-size: 10px 20px;
            background-repeat: repeat-y;
            opacity: 0.35;
        }
        .paper-container::after {
            content: "";
            position: absolute;
            right: 8px; top: 0; bottom: 0; width: 10px;
            background-image: radial-gradient(circle, #94a3b8 2.5px, transparent 3px);
            background-size: 10px 20px;
            background-repeat: repeat-y;
            opacity: 0.35;
        }
        .paper-inner { margin: 0 16px; }
        .header-kop { margin-bottom: 10px; }
        .header-kop .pt-name { font-size: 11.5pt; font-weight: bold; letter-spacing: 0.5px; margin: 0; }
        .header-kop .sub-name { font-size: 9.5pt; margin: 1px 0 6px 0; }
        .header-title {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            border-top: 2px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 6px 0;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 8px;
        }
        .header-title .title { font-size: 12pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; }
        .header-title .meta { font-size: 9.5pt; font-weight: bold; text-transform: uppercase; }
        .section-block { break-inside: avoid; page-break-inside: avoid; }
        .section-title {
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #000;
            padding-bottom: 2px;
            margin: 12px 0 6px 0;
        }
        table.fin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            margin-bottom: 8px;
        }
        table.fin-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .sub-group td { font-weight: bold; padding-top: 5px; }
        .indent td:first-child { padding-left: 20px; }
        .subtotal-row td {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            font-weight: bold;
        }
        .grandtotal-row td {
            border-top: 2px solid #000;
            border-bottom: 3px double #000;
            font-weight: bold;
            font-size: 10pt;
            padding-top: 5px;
            padding-bottom: 5px;
        }
        .text-right { text-align: right; }
        .font-mono { font-family: 'Courier New', Courier, monospace; font-variant-numeric: tabular-nums; }
        .signature-grid {
            display: flex;
            justify-content: space-between;
            margin-top: 28px;
            text-align: center;
            font-size: 9.5pt;
            gap: 12px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sig-box { flex: 1; min-width: 150px; }
        .sig-space { height: 48px; }
        .sig-name { font-weight: bold; border-top: 1px solid #000; padding-top: 4px; display: inline-block; min-width: 160px; }
        .sig-title { font-size: 8.5pt; margin-top: 2px; }
        @media print {
            body { background: #fff; padding: 0; margin: 0; font-size: 8.5pt; }
            .screen-actions { display: none !important; }
            .paper-container { max-width: 100%; width: 100%; border: none; box-shadow: none; padding: 0; margin: 0; }
            .paper-container::before, .paper-container::after { display: none !important; }
            .paper-inner { margin: 0; }
            table.fin-table { font-size: 8.5pt; }
        }
    </style>
</head>
<body>
    @php
        $fmtCetak = fn (float $val, bool $isContra = false): string => abs($val) < 0.01
            ? 'Rp 0'
            : ($isContra || $val < 0
                ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
                : 'Rp ' . number_format($val, 0, ',', '.'));
    @endphp

    <div class="screen-actions">
        <a href="{{ route('accounting.laporan.neraca', ['periode' => $periode]) }}" class="btn-action btn-back">
            &larr; Kembali ke Laporan Neraca
        </a>
        <button type="button" onclick="window.print()" class="btn-action btn-print">
            Cetak Dokumen Resmi
        </button>
    </div>

    <div class="paper-container">
        <div class="paper-inner">

            <div class="header-kop">
                <div class="pt-name">PT. BERKAH PIKIRAN RAKYAT</div>
                <div class="sub-name">HARIAN UMUM KABAR PRIANGAN - DEPARTEMEN AKUNTANSI &amp; KEUANGAN</div>
            </div>

            <div class="header-title">
                <span class="title">LAPORAN POSISI KEUANGAN (NERACA)</span>
                <span class="meta">PERIODE: {{ strtoupper($bulanLaporanLabel ?? '') }} {{ $tahunLaporan ?? '' }}</span>
            </div>

            <!-- I. ASET LANCAR -->
            <div class="section-block">
                <div class="section-title">I. ASET LANCAR</div>
                <table class="fin-table">
                    <tbody>
                        <tr><td style="width: 65%;">Kas</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($kas) }}</td></tr>
                        <tr><td>Bank</td><td class="text-right font-mono">{{ $fmtCetak($bank) }}</td></tr>
                        <tr class="sub-group"><td colspan="2">Piutang Usaha :</td></tr>
                        <tr class="indent"><td>Piutang Sirkulasi</td><td class="text-right font-mono">{{ $fmtCetak($piutangSirkulasi) }}</td></tr>
                        <tr class="indent"><td>Piutang Iklan</td><td class="text-right font-mono">{{ $fmtCetak($piutangIklan) }}</td></tr>
                        <tr><td>Penyisihan Piutang Tak Tertagih</td><td class="text-right font-mono">{{ $fmtCetak($penyisihanPiutang, true) }}</td></tr>
                        <tr><td>Piutang Iklan Online PRMN</td><td class="text-right font-mono">{{ $fmtCetak($piutangIklanOnline) }}</td></tr>
                        <tr><td>Piutang Lain-lain</td><td class="text-right font-mono">{{ $fmtCetak($piutangLain) }}</td></tr>
                        <tr><td>Beban Operasional Dimuka</td><td class="text-right font-mono">{{ $fmtCetak($bebanDimuka) }}</td></tr>
                        <tr><td>Pajak-pajak</td><td class="text-right font-mono">{{ $fmtCetak($pajakDibayarDimuka) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH ASET LANCAR</td><td class="text-right font-mono">{{ $fmtCetak($totalAsetLancar) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- II. ASET TIDAK LANCAR -->
            <div class="section-block">
                <div class="section-title">II. ASET TIDAK LANCAR</div>
                <table class="fin-table">
                    <tbody>
                        <tr><td style="width: 65%;">Tanah dan Bangunan</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($tanahBangunan) }}</td></tr>
                        <tr><td>Kendaraan</td><td class="text-right font-mono">{{ $fmtCetak($kendaraan) }}</td></tr>
                        <tr><td>Peralatan Kantor</td><td class="text-right font-mono">{{ $fmtCetak($peralatanKantor) }}</td></tr>
                        <tr><td>Kendaraan Leasing</td><td class="text-right font-mono">{{ $fmtCetak($kendaraanLeasing) }}</td></tr>
                        <tr class="sub-group"><td colspan="2">Akumulasi Penyusutan :</td></tr>
                        <tr class="indent"><td>Kendaraan</td><td class="text-right font-mono">{{ $fmtCetak($akumKendaraan, true) }}</td></tr>
                        <tr class="indent"><td>Kendaraan Bermotor - Sewa Pembiayaan</td><td class="text-right font-mono">{{ $fmtCetak($akumKendaraanLeasing, true) }}</td></tr>
                        <tr class="indent"><td>Peralatan Kantor</td><td class="text-right font-mono">{{ $fmtCetak($akumPeralatan, true) }}</td></tr>
                        <tr><td>Aset Pajak Tangguhan</td><td class="text-right font-mono">{{ $fmtCetak($asetPajakTangguhan) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH ASET TIDAK LANCAR</td><td class="text-right font-mono">{{ $fmtCetak($totalAsetTidakLancar) }}</td></tr>
                        <tr class="grandtotal-row"><td>TOTAL ASET</td><td class="text-right font-mono">{{ $fmtCetak($totalAset) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- III. KEWAJIBAN LANCAR -->
            <div class="section-block">
                <div class="section-title" style="margin-top: 16px;">III. KEWAJIBAN LANCAR</div>
                <table class="fin-table">
                    <tbody>
                        <tr><td style="width: 65%;">Hutang Usaha</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($hutangUsaha) }}</td></tr>
                        <tr><td>Hutang Kepada Konsumen</td><td class="text-right font-mono">{{ $fmtCetak($hutangKonsumen) }}</td></tr>
                        <tr><td>Hutang Pajak</td><td class="text-right font-mono">{{ $fmtCetak($hutangPajak) }}</td></tr>
                        <tr><td>Kewajiban Lancar Lainnya</td><td class="text-right font-mono">{{ $fmtCetak($kewajibanLancarLain) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH KEWAJIBAN LANCAR</td><td class="text-right font-mono">{{ $fmtCetak($totalKewajibanLancar) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- IV. KEWAJIBAN TIDAK LANCAR -->
            <div class="section-block">
                <div class="section-title">IV. KEWAJIBAN TIDAK LANCAR</div>
                <table class="fin-table">
                    <tbody>
                        <tr><td style="width: 65%;">Hutang Usaha Afiliasi PRB</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($hutangAfiliasi) }}</td></tr>
                        <tr><td>Hutang Pembiayaan</td><td class="text-right font-mono">{{ $fmtCetak($hutangPembiayaan) }}</td></tr>
                        <tr><td>Hutang Imbalan Pasca Kerja</td><td class="text-right font-mono">{{ $fmtCetak($hutangPascaKerja) }}</td></tr>
                        <tr><td>Hutang Lain-lain</td><td class="text-right font-mono">{{ $fmtCetak($hutangTidakLancarLain) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH KEWAJIBAN TIDAK LANCAR</td><td class="text-right font-mono">{{ $fmtCetak($totalKewajibanTidakLancar) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- V. EKUITAS -->
            <div class="section-block">
                <div class="section-title">V. EKUITAS</div>
                <table class="fin-table">
                    <tbody>
                        <tr><td style="width: 65%;">Modal Saham</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($modalSaham) }}</td></tr>
                        <tr><td>Laba (Rugi) Ditahan</td><td class="text-right font-mono">{{ $fmtCetak($labaDitahanMurni) }}</td></tr>
                        <tr><td>Laba (Rugi) Periode Sebelumnya</td><td class="text-right font-mono">{{ $fmtCetak($labaPeriodeSebelumnya) }}</td></tr>
                        <tr><td>Laba (Rugi) Jan - {{ $bulanLaporanLabel }} {{ $tahunLaporan }}</td><td class="text-right font-mono">{{ $fmtCetak($labaTahunBerjalan) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH EKUITAS</td><td class="text-right font-mono">{{ $fmtCetak($totalEkuitas) }}</td></tr>
                        <tr class="grandtotal-row"><td>TOTAL KEWAJIBAN DAN EKUITAS</td><td class="text-right font-mono">{{ $fmtCetak($totalKewajiban + $totalEkuitas) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 6px; font-size: 8.5pt; text-align: right; font-weight: bold;">
                Status: {{ $isSeimbang ? '[ SEIMBANG ]' : '[ SELISIH: Rp ' . number_format(abs($selisihNeraca ?? 0), 0, ',', '.') . ' ]' }}
            </div>

            <div class="signature-grid">
                <div class="sig-box">
                    <div>Disusun Oleh,</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ auth()->user()->name ?? 'Staf Akuntansi & GL' }}</div>
                    <div class="sig-title">Staf Akuntansi &amp; GL</div>
                </div>
                <div class="sig-box">
                    <div>Diperiksa Oleh,</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">Manager Keuangan</div>
                    <div class="sig-title">Ka. Bagian Keuangan &amp; Akuntansi</div>
                </div>
                <div class="sig-box">
                    <div>Disetujui Oleh,</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">HELMA APRIYANTI</div>
                    <div class="sig-title">Sr.Mgr. Opr &amp; Business</div>
                </div>
            </div>

            <div style="margin-top: 14px; font-size: 7.5pt; color: #555; text-align: right;">
                Dicetak pada: {{ now()->translatedFormat('d F Y, H:i') }} WIB | Sistem Informasi SIKAPRI
            </div>

        </div>
    </div>

    <script>
        window.onload = function() { window.print(); };
    </script>
</body>
</html>
