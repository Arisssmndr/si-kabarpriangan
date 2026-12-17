<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neraca Lajur (Worksheet) - {{ $periode ?? date('Y-m') }}</title>
    <style>
        @page {
            size: landscape;
            margin: 6mm 8mm;
        }
        body {
            font-family: 'Courier New', Courier, monospace, 'Lucida Console';
            font-size: 8.5pt;
            line-height: 1.25;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 20px 10px;
        }
        .screen-actions {
            max-width: 1400px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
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
            color: white;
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
            max-width: 1400px;
            margin: 0 auto;
            background: #fff;
            padding: 20px 28px;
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
        .header-kop { margin-bottom: 8px; }
        .header-kop .pt-name { font-size: 11pt; font-weight: bold; letter-spacing: 0.5px; margin: 0; }
        .header-kop .sub-name { font-size: 9pt; margin: 1px 0 4px 0; }
        .header-title {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            border-top: 2px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 5px 0;
            margin-bottom: 8px;
        }
        .header-title .title { font-size: 11.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; }
        .header-title .meta { font-size: 9pt; font-weight: bold; }
        table.dami-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
            margin-bottom: 12px;
        }
        table.dami-table th {
            font-weight: bold;
            padding: 4px 3px;
            border: 1px solid #000;
            text-align: center;
        }
        table.dami-table td {
            padding: 2.5px 3px;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        .grandtotal-row td {
            border-top: 2px solid #000;
            border-bottom: 3px double #000;
            font-weight: bold;
            font-size: 8.5pt;
            padding-top: 4px;
            padding-bottom: 4px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: 'Courier New', Courier, monospace; }
        .signature-grid {
            display: flex;
            justify-content: space-between;
            margin-top: 24px;
            text-align: center;
            font-size: 9pt;
        }
        .sig-box { width: 220px; }
        .sig-space { height: 45px; }
        .sig-name { font-weight: bold; border-top: 1px solid #000; padding-top: 4px; display: inline-block; min-width: 180px; }
        .sig-title { font-size: 8pt; margin-top: 2px; }
        @media print {
            body { background: #fff; padding: 0; margin: 0; font-size: 7.5pt; }
            .screen-actions { display: none !important; }
            .paper-container { max-width: 100%; border: none; box-shadow: none; padding: 0; }
            .paper-container::before, .paper-container::after { display: none; }
            .paper-inner { margin: 0; }
        }
    </style>
</head>
<body>

    <!-- Tombol Aksi Layar -->
    <div class="screen-actions">
        <a href="{{ route('accounting.gl.neraca-lajur', ['periode' => $periode]) }}" class="btn-action btn-back">
            &larr; Kembali ke Dashboard
        </a>
        <button onclick="window.print()" class="btn-action btn-print">
            🖨️ Cetak Dokumen Resmi
        </button>
    </div>

    <!-- Halaman Dokumen Cetak -->
    <div class="paper-container">
        <div class="paper-inner">
            
            <!-- Kop Kabar Priangan -->
            <div class="header-kop">
                <div class="pt-name">PT. BERKAH PIKIRAN RAKYAT</div>
                <div class="sub-name">HARIAN UMUM KABAR PRIANGAN - NERACA LAJUR 6 KOLOM (ACCOUNTING WORKSHEET)</div>
            </div>

            <!-- Judul Laporan -->
            <div class="header-title">
                <span class="title">NERACA LAJUR (WORKSHEET) PENUTUPAN BUKU</span>
                <span class="meta">PERIODE: {{ \Carbon\Carbon::parse(($periode ?? date('Y-m')) . '-01')->translatedFormat('F Y') }}</span>
            </div>

            <table class="dami-table">
                <thead>
                    <tr style="background: #f1f5f9;">
                        <th rowspan="2" style="width: 9%;">KODE REK</th>
                        <th rowspan="2" style="width: 4%;">LVL</th>
                        <th rowspan="2" style="width: 21%;">NAMA REKENING PERKIRAAN</th>
                        <th colspan="2" style="width: 22%;">NERACA SALDO</th>
                        <th colspan="2" style="width: 22%;">LABA / RUGI</th>
                        <th colspan="2" style="width: 22%;">NERACA AKHIR</th>
                    </tr>
                    <tr style="background: #f8fafc;">
                        <th class="text-right" style="width: 11%;">DEBET (RP)</th>
                        <th class="text-right" style="width: 11%;">KREDIT (RP)</th>
                        <th class="text-right" style="width: 11%;">DEBET (RP)</th>
                        <th class="text-right" style="width: 11%;">KREDIT (RP)</th>
                        <th class="text-right" style="width: 11%;">DEBET (RP)</th>
                        <th class="text-right" style="width: 11%;">KREDIT (RP)</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $lrDebetTotal = 0;
                        $lrKreditTotal = 0;
                        $nrDebetTotal = 0;
                        $nrKreditTotal = 0;
                    @endphp
                    @foreach($neracaLajur as $row)
                        @php
                            $kepalaRow = (int) ($row['kepala'] ?? \App\Models\AkunPerkiraan::deriveKepalaFromKode($row['kode']));
                            $lvlRow = (int) ($row['level'] ?? \App\Models\AkunPerkiraan::deriveLevelFromKode($row['kode']));
                            $isLabaRugi = $kepalaRow >= 4;
                            $lrD = $isLabaRugi && $row['debet'] > 0 ? $row['debet'] : 0;
                            $lrK = $isLabaRugi && $row['kredit'] > 0 ? $row['kredit'] : 0;
                            $nrD = !$isLabaRugi && $row['debet'] > 0 ? $row['debet'] : 0;
                            $nrK = !$isLabaRugi && $row['kredit'] > 0 ? $row['kredit'] : 0;
                            $lrDebetTotal += $lrD;
                            $lrKreditTotal += $lrK;
                            $nrDebetTotal += $nrD;
                            $nrKreditTotal += $nrK;
                        @endphp
                        <tr>
                            <td class="font-mono text-center font-bold">{{ $row['kode'] }}</td>
                            <td class="font-mono text-center">{{ $lvlRow }}</td>
                            <td>{{ $row['nama'] }}</td>
                            <td class="text-right font-mono">{{ $row['debet'] > 0 ? number_format($row['debet'], 0, ',', '.') : '-' }}</td>
                            <td class="text-right font-mono">{{ $row['kredit'] > 0 ? number_format($row['kredit'], 0, ',', '.') : '-' }}</td>
                            <td class="text-right font-mono">{{ $lrD > 0 ? number_format($lrD, 0, ',', '.') : '-' }}</td>
                            <td class="text-right font-mono">{{ $lrK > 0 ? number_format($lrK, 0, ',', '.') : '-' }}</td>
                            <td class="text-right font-mono">{{ $nrD > 0 ? number_format($nrD, 0, ',', '.') : '-' }}</td>
                            <td class="text-right font-mono">{{ $nrK > 0 ? number_format($nrK, 0, ',', '.') : '-' }}</td>
                        </tr>
                    @endforeach
                    @php
                        $labaBersihCetak = $lrKreditTotal - $lrDebetTotal;
                    @endphp
                    <tr style="background: #f8fafc; font-weight: bold;">
                        <td colspan="3" class="text-right">SUBTOTAL KOLOM</td>
                        <td class="text-right font-mono font-bold">{{ number_format($totalDebet, 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($totalKredit, 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($lrDebetTotal, 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($lrKreditTotal, 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($nrDebetTotal, 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($nrKreditTotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-right font-bold">{{ $labaBersihCetak >= 0 ? 'LABA BERSIH PERIODE' : 'RUGI BERSIH PERIODE' }}</td>
                        <td class="text-right font-mono">{{ $labaBersihCetak > 0 ? number_format($labaBersihCetak, 0, ',', '.') : '-' }}</td>
                        <td class="text-right font-mono">{{ $labaBersihCetak < 0 ? number_format(abs($labaBersihCetak), 0, ',', '.') : '-' }}</td>
                        <td class="text-right font-mono">{{ $labaBersihCetak < 0 ? number_format(abs($labaBersihCetak), 0, ',', '.') : '-' }}</td>
                        <td class="text-right font-mono">{{ $labaBersihCetak > 0 ? number_format($labaBersihCetak, 0, ',', '.') : '-' }}</td>
                    </tr>
                    <tr class="grandtotal-row" style="background: #f1f5f9;">
                        <td colspan="3" class="text-right">TOTAL AKHIR SEIMBANG</td>
                        <td class="text-right font-mono font-bold">{{ number_format($totalDebet, 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($totalKredit, 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format(max($lrDebetTotal, $lrKreditTotal), 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format(max($lrDebetTotal, $lrKreditTotal), 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($nrDebetTotal + ($labaBersihCetak < 0 ? abs($labaBersihCetak) : 0), 0, ',', '.') }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($nrKreditTotal + ($labaBersihCetak > 0 ? $labaBersihCetak : 0), 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Lembar Tanda Tangan Resmi 3 Kolom -->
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

            <div style="margin-top: 16px; font-size: 7.5pt; color: #555; text-align: right;">
                Dicetak pada: {{ now()->translatedFormat('d F Y, H:i') }} WIB | Sistem Informasi SIKAPRI
            </div>

        </div>
    </div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
