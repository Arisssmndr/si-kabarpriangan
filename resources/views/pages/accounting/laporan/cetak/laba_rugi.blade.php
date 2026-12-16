<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Laba Rugi - {{ $periode ?? date('Y-m') }}</title>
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
        $fmtCetak = fn (float $val): string => abs($val) < 0.01
            ? 'Rp 0'
            : ($val < 0 ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')' : 'Rp ' . number_format($val, 0, ',', '.'));
    @endphp

    <div class="screen-actions">
        <a href="{{ route('accounting.laporan.laba-rugi', ['periode' => $periode]) }}" class="btn-action btn-back">
            &larr; Kembali ke Laporan Laba Rugi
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
                <span class="title">LAPORAN LABA RUGI</span>
                <span class="meta">PERIODE: {{ strtoupper($bulanLaporanLabel ?? '') }} {{ $tahunLaporan ?? '' }}</span>
            </div>

            <!-- I. PENGHASILAN USAHA -->
            <div class="section-block">
                <div class="section-title">I. PENGHASILAN USAHA</div>
                <table class="fin-table">
                    <tbody>
                        <tr><td style="width: 65%;">Penjualan Koran KP</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($penjualanKoranNet) }}</td></tr>
                        <tr><td>Penjualan Iklan KP</td><td class="text-right font-mono">{{ $fmtCetak($penjualanIklanNet) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH PENGHASILAN</td><td class="text-right font-mono">{{ $fmtCetak($pendapatanBersih) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- II. BEBAN POKOK PENJUALAN -->
            <div class="section-block">
                <div class="section-title">II. BEBAN POKOK PENJUALAN</div>
                <table class="fin-table">
                    <tbody>
                        <tr><td style="width: 65%;">Biaya Cetak</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($biayaCetak) }}</td></tr>
                        <tr><td>Biaya Redaksi</td><td class="text-right font-mono">{{ $fmtCetak($biayaRedaksi) }}</td></tr>
                        <tr><td>Biaya Teknik Redaksi</td><td class="text-right font-mono">{{ $fmtCetak($biayaTeknikRedaksi) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH BEBAN POKOK</td><td class="text-right font-mono">{{ $fmtCetak($hppCetak) }}</td></tr>
                        <tr class="subtotal-row"><td>LABA (RUGI) KOTOR</td><td class="text-right font-mono">{{ $fmtCetak($labaKotor) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- III. BEBAN USAHA -->
            <div class="section-block">
                <div class="section-title">III. BEBAN USAHA</div>
                <table class="fin-table">
                    <tbody>
                        <tr class="sub-group"><td colspan="2">Beban Pemasaran :</td></tr>
                        <tr class="indent"><td style="width: 65%;">Beban Promosi</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($bebanPromosi) }}</td></tr>
                        <tr class="indent"><td>Beban Sirkulasi</td><td class="text-right font-mono">{{ $fmtCetak($bebanSirkulasi) }}</td></tr>
                        <tr class="indent"><td>Beban Iklan</td><td class="text-right font-mono">{{ $fmtCetak($bebanIklan) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH BEBAN PEMASARAN</td><td class="text-right font-mono">{{ $fmtCetak($totalBebanPemasaran) }}</td></tr>

                        <tr class="sub-group"><td colspan="2">Beban Administrasi :</td></tr>
                        <tr class="indent"><td>Beban Pimpinan</td><td class="text-right font-mono">{{ $fmtCetak($bebanPimpinan) }}</td></tr>
                        <tr class="indent"><td>Beban Keuangan</td><td class="text-right font-mono">{{ $fmtCetak($bebanKeuangan) }}</td></tr>
                        <tr class="indent"><td>Beban Akuntansi</td><td class="text-right font-mono">{{ $fmtCetak($bebanAkuntansi) }}</td></tr>
                        <tr class="indent"><td>Beban SDM dan Sekretariat Umum</td><td class="text-right font-mono">{{ $fmtCetak($bebanSdmSekretariat) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH BEBAN ADMINISTRASI</td><td class="text-right font-mono">{{ $fmtCetak($totalBebanAdministrasi) }}</td></tr>

                        <tr class="subtotal-row"><td>JUMLAH BEBAN USAHA KP</td><td class="text-right font-mono">{{ $fmtCetak($totalBebanOperasional) }}</td></tr>
                        <tr class="subtotal-row"><td>LABA (RUGI) USAHA</td><td class="text-right font-mono">{{ $fmtCetak($labaOperasional) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- IV. PENDAPATAN & BEBAN LAIN-LAIN -->
            <div class="section-block">
                <div class="section-title">IV. PENDAPATAN DAN BEBAN LAIN-LAIN</div>
                <table class="fin-table">
                    <tbody>
                        <tr class="sub-group"><td colspan="2">Pendapatan Lain-lain :</td></tr>
                        <tr class="indent"><td style="width: 65%;">Penjualan Koran Sisa</td><td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($pendapatanKoranSisa) }}</td></tr>
                        <tr class="indent"><td>Karyawan</td><td class="text-right font-mono">{{ $fmtCetak($pendapatanKaryawan) }}</td></tr>
                        <tr class="indent"><td>Jasa Iklan</td><td class="text-right font-mono">{{ $fmtCetak($pendapatanJasaIklan) }}</td></tr>
                        <tr class="indent"><td>Kabar Priangan Online</td><td class="text-right font-mono">{{ $fmtCetak($pendapatanOnlineLain) }}</td></tr>
                        <tr class="indent"><td>Pendapatan Portal Kabar Priangan Grup</td><td class="text-right font-mono">{{ $fmtCetak($pendapatanPortalGrup) }}</td></tr>
                        @if(abs($pendapatanLainLainnya ?? 0) >= 0.01)
                            <tr class="indent"><td>Pendapatan Lain-lain Lainnya</td><td class="text-right font-mono">{{ $fmtCetak($pendapatanLainLainnya) }}</td></tr>
                        @endif
                        <tr class="subtotal-row"><td>JUMLAH PENDAPATAN LAIN-LAIN</td><td class="text-right font-mono">{{ $fmtCetak($pendapatanLain) }}</td></tr>

                        <tr class="sub-group"><td colspan="2">Beban Lain-lain :</td></tr>
                        <tr class="indent"><td>Biaya Management PT. Berkah Pikiran Rakyat</td><td class="text-right font-mono">{{ $fmtCetak($bebanManajemenBpr) }}</td></tr>
                        <tr class="indent"><td>Pengeluaran Lain-lain</td><td class="text-right font-mono">{{ $fmtCetak($bebanPengeluaranLain) }}</td></tr>
                        <tr class="indent"><td>Setoran Pendapatan PT. BPR</td><td class="text-right font-mono">{{ $fmtCetak($bebanSetoranBpr) }}</td></tr>
                        <tr class="indent"><td>Pengeluaran Kabar Priangan Online</td><td class="text-right font-mono">{{ $fmtCetak($bebanPengeluaranOnline) }}</td></tr>
                        <tr class="subtotal-row"><td>JUMLAH BEBAN LAIN-LAIN</td><td class="text-right font-mono">{{ $fmtCetak($bebanLain) }}</td></tr>

                        <tr class="subtotal-row"><td>JUMLAH PENDAPATAN (BEBAN) LAIN-LAIN</td><td class="text-right font-mono">{{ $fmtCetak($jumlahPendapatanBebanLain) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- V. HASIL USAHA -->
            <div class="section-block">
                <table class="fin-table" style="margin-top: 10px;">
                    <tbody>
                        <tr class="grandtotal-row">
                            <td style="width: 65%;">LABA (RUGI)</td>
                            <td class="text-right font-mono" style="width: 35%;">{{ $fmtCetak($labaBersih) }}</td>
                        </tr>
                    </tbody>
                </table>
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
                    <div class="sig-name">Pimpinan Perusahaan</div>
                    <div class="sig-title">Direktur Utama</div>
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
