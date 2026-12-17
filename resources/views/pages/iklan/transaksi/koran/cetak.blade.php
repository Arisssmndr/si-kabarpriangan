<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Transaksi Iklan - {{ $transaksi->nofakturkoran }}</title>
    <style>
        @page {
            size: 215mm 95mm;
            margin: 3mm 5mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 8pt;
            line-height: 1.25;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 16px 10px;
        }

        .screen-actions {
            width: 215mm;
            max-width: 100%;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            font-family: sans-serif;
            font-size: 12px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .btn-print {
            background: #0284c7;
            color: white;
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-print:hover { background: #0369a1; }

        .btn-back {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-back:hover { background: #f8fafc; }

        /* Continuous Form Dot-Matrix 215mm x 95mm */
        .paper-container {
            width: 215mm;
            height: 95mm;
            margin: 0 auto;
            background: #fff;
            padding: 3.5mm 5mm;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
        }

        /* Decorative tractor holes top & bottom (continuous form 215x95mm, screen only) */
        .paper-container::before, .paper-container::after {
            content: "";
            position: absolute;
            left: 12px;
            right: 12px;
            height: 6px;
            background-image: radial-gradient(circle, #94a3b8 38%, transparent 42%);
            background-size: 12px 6px;
            opacity: 0.35;
        }
        .paper-container::before { top: 2px; }
        .paper-container::after { bottom: 2px; }

        .paper-content {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        /* Header / Kop Compact */
        .kop-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 1.5px dashed #000;
            padding-bottom: 3px;
            margin-bottom: 4px;
            gap: 10px;
            flex-shrink: 0;
        }

        .kop-left h1 {
            margin: 0;
            font-size: 10.5pt;
            font-weight: 900;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            line-height: 1.1;
        }

        .kop-left p {
            margin: 1.5px 0 0 0;
            font-size: 7pt;
            line-height: 1.1;
        }

        .kop-right {
            text-align: right;
            font-size: 7.8pt;
            line-height: 1.2;
            white-space: nowrap;
        }

        .kop-right .faktur-no {
            font-size: 9pt;
            font-weight: 900;
        }

        /* 3-Column Dot Matrix Body */
        .oti-grid {
            flex: 1;
            display: grid;
            grid-template-columns: 1.32fr 1.02fr 0.9fr;
            gap: 10px;
            align-items: stretch;
            min-height: 0;
        }

        .col-box {
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .col-divider {
            border-right: 1px dashed #000;
            padding-right: 10px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 1px 0;
            vertical-align: top;
            font-size: 7.8pt;
            line-height: 1.22;
        }

        .info-table td.lbl {
            width: 68px;
            white-space: nowrap;
        }

        .info-table td.colon {
            width: 8px;
            text-align: center;
            font-weight: bold;
        }

        .info-table td.val {
            font-weight: 600;
            word-break: break-word;
        }

        /* Finance Table */
        .finance-table {
            width: 100%;
            border-collapse: collapse;
        }

        .finance-table td {
            padding: 1px 0;
            font-size: 8pt;
            line-height: 1.22;
        }

        .finance-table td.f-lbl {
            white-space: nowrap;
        }

        .finance-table td.f-colon {
            width: 8px;
            text-align: center;
            font-weight: bold;
        }

        .finance-table td.f-curr {
            width: 18px;
            text-align: left;
        }

        .finance-table td.f-val {
            text-align: right;
            font-weight: bold;
            white-space: nowrap;
        }

        .row-total td {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            font-weight: 900 !important;
            padding: 2.5px 0 !important;
            font-size: 8.6pt !important;
        }

        /* Signatures Compact */
        .signature-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: auto;
            padding-top: 4px;
            border-top: 1px dashed #000;
        }

        .signature-box {
            text-align: center;
            font-size: 7.2pt;
            line-height: 1.15;
        }

        .signature-box .role-title {
            font-weight: bold;
            margin-bottom: 22px;
        }

        .signature-box .person-name {
            font-weight: bold;
            text-decoration: underline;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* QR Code Besar Utama (Kolom Kanan) */
        .qr-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            height: 100%;
        }

        .qr-title {
            font-size: 8.2pt;
            font-weight: 900;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .qr-box {
            width: 44mm;
            height: 44mm;
            padding: 2.5px;
            border: 1.5px solid #000;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 3px auto;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

        .qr-box svg {
            width: 100%;
            height: 100%;
            display: block;
            shape-rendering: crispEdges;
        }

        .qr-meta {
            width: 100%;
            font-size: 7.3pt;
            line-height: 1.22;
            text-align: left;
            border-top: 1px dashed #000;
            padding-top: 3px;
        }

        .qr-meta div {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        @media print {
            html, body {
                width: 215mm;
                height: 95mm;
                background: #fff;
                padding: 0;
                margin: 0;
            }
            .screen-actions { display: none !important; }
            .paper-container {
                width: 100%;
                min-height: 0;
                height: auto;
                box-shadow: none;
                border: none;
                padding: 0;
                margin: 0;
            }
            .paper-container::before, .paper-container::after { display: none; }
        }
    </style>
</head>
<body>

    <div class="screen-actions">
        <a href="{{ route('transaksikoran.index') }}" class="btn-action btn-back">
            <span>&larr;</span> Kembali ke Daftar Transaksi
        </a>
        <div style="display: flex; gap: 8px;">
            <button onclick="window.print()" class="btn-action btn-print">
                <span>&#128424;</span> Cetak OTI (Dot Matrix 215&times;95 mm)
            </button>
        </div>
    </div>

    @php
        $qty = max(1, (int) ($transaksi->total_muatkoran ?? 1));
        $tarifSatuan = (int) ($transaksi->harga_transaksikoran ?? 0);
        $brutto = (int) ($transaksi->nilai_brutto ?? ($tarifSatuan * $qty));
        $diskon = (int) ($transaksi->nilai_diskon ?? ($transaksi->diskon_transaksikoran ?? 0));
        $persenDiskon = (float) ($transaksi->diskon_persen ?? ($brutto > 0 && $diskon > 0 ? round(($diskon / $brutto) * 100, 2) : 0));
        $netto = max(0, $brutto - $diskon);
        $ppnPersen = $transaksi->ppn_persen ?: \App\Models\SistemConfig::getPpnPersen();
        $ppn = (int) ($transaksi->nilai_ppn ?? round($netto * ($ppnPersen / 100)));
        $totalTagihan = (int) ($transaksi->totaltagihan_transaksikoran ?? ($netto + $ppn));
        $bayar = (int) ($transaksi->jumlahbayar_transaksikoran ?? 0);
        $piutang = max(0, $totalTagihan - $bayar);
        $isLunas = ($piutang <= 0 && $totalTagihan > 0);

        $datesList = $transaksi->tanggal_muat_list;
        if (is_string($datesList)) {
            $datesList = array_filter(array_map('trim', explode(',', $datesList)));
        } elseif (!is_array($datesList)) {
            $datesList = [$transaksi->tanggal_muatkoran];
        }
        $formattedDates = array_map(fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('d-m-y'), $datesList);
        $datesString = implode(', ', $formattedDates);
    @endphp

    <div class="paper-container">
        <div class="paper-content">

            <!-- 1. KOP SURAT COMPACT -->
            <div class="kop-row">
                <div class="kop-left">
                    <h1>ORDER TRANSAKSI IKLAN (OTI) &mdash; HU. KABAR PRIANGAN</h1>
                    <p>JL. DINDINGARI RAYA NO.12 TLP.(0265)335300, FAX.335677 TASIKMALAYA 46134 | DIVISI IKLAN CETAK</p>
                </div>
                <div class="kop-right">
                    <div class="faktur-no">{{ $transaksi->nofakturkoran }}</div>
                    <div>Order: {{ $transaksi->id ? (2026100000 + $transaksi->id) : $transaksi->nofakturkoran }} &bull; {{ \Carbon\Carbon::parse($transaksi->tanggal_transaksikoran)->format('d-m-Y') }}</div>
                </div>
            </div>

            <!-- 2. BODY 3 KOLOM (LENGKAP + QR BESAR) -->
            <div class="oti-grid">

                <!-- KOLOM 1: PEMASANG & SPESIFIKASI IKLAN -->
                <div class="col-box col-divider">
                    <table class="info-table">
                        <tr>
                            <td class="lbl">Identitas</td>
                            <td class="colon">:</td>
                            <td class="val">{{ $transaksi->pelanggan?->kode_pelanggan ?: ($transaksi->pelanggan?->npwp_nik ?: '1.00.04.01.01.' . str_pad($transaksi->pelanggan_id ?? 1, 5, '0', STR_PAD_LEFT)) }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Nama</td>
                            <td class="colon">:</td>
                            <td class="val">{{ strtoupper($transaksi->nama_pemasangkoran) }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Alamat</td>
                            <td class="colon">:</td>
                            <td class="val">{{ strtoupper($transaksi->alamat_pemasangkoran ?: '-') }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Kota / Telp</td>
                            <td class="colon">:</td>
                            <td class="val">{{ strtoupper($transaksi->pelanggan?->kota ?: 'TASIKMALAYA') }}{{ $transaksi->pelanggan?->no_telp ? ' / ' . $transaksi->pelanggan->no_telp : '' }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Sales / AE</td>
                            <td class="colon">:</td>
                            <td class="val">{{ strtoupper($transaksi->salesAe?->nama_ae ?: ($transaksi->sales_iklankoran ?: 'FRONT OFFICE')) }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Jenis Iklan</td>
                            <td class="colon">:</td>
                            <td class="val">{{ strtoupper($transaksi->kategori_form . ' - ' . ($transaksi->iklankoran->nama_jenis ?? 'IKLAN CETAK')) }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Kop / Hal</td>
                            <td class="colon">:</td>
                            <td class="val">{{ $transaksi->kopIklan->nama_kop ?? '-' }} / {{ $transaksi->kopKota->nama_penempatan ?? ($transaksi->halaman_iklan ?: 'HAL. DALAM') }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Ukuran/Wrn</td>
                            <td class="colon">:</td>
                            <td class="val">
                                @if($transaksi->kategori_form === 'BARIS')
                                    {{ $transaksi->jumlah_baris ?: 2 }} Baris
                                @else
                                    {{ $transaksi->lebar_kolom ?? 1 }}x{{ $transaksi->tinggi_mm ?? 1 }}mm ({{ ($transaksi->lebar_kolom ?? 1) * ($transaksi->tinggi_mm ?? 1) }}mmk)
                                @endif
                                &bull; {{ $transaksi->warna_iklan ?: 'BW' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="lbl">Tgl Muat</td>
                            <td class="colon">:</td>
                            <td class="val">
                                @if(count($datesList) > 1)
                                    {{ $datesString }} ({{ count($datesList) }}x: 1 Bernilai + {{ count($datesList) - 1 }} Bonus)
                                @else
                                    {{ \Carbon\Carbon::parse($transaksi->tanggal_muatkoran)->format('d-m-Y') }}
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="lbl">Materi</td>
                            <td class="colon">:</td>
                            <td class="val">
                                @if($transaksi->kategori_form === 'BARIS')
                                    {{ \Illuminate\Support\Str::limit($transaksi->naskah_iklan_baris ?: '-', 65) }}
                                @else
                                    {{ \Illuminate\Support\Str::limit($transaksi->keterangan_materi ?: ($transaksi->produk_jasa ?: 'Materi terlampir'), 65) }}
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- KOLOM 2: RINCIAN KEUANGAN & TANDA TANGAN -->
                <div class="col-box col-divider">
                    <table class="finance-table">
                        <tr>
                            <td class="f-lbl">Tarif Satuan</td>
                            <td class="f-colon">:</td>
                            <td class="f-curr">Rp</td>
                            <td class="f-val">{{ number_format($tarifSatuan, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="f-lbl">Brutto</td>
                            <td class="f-colon">:</td>
                            <td class="f-curr">Rp</td>
                            <td class="f-val">{{ number_format($brutto, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="f-lbl">Diskon {{ $persenDiskon > 0 ? $persenDiskon . '%' : '' }}</td>
                            <td class="f-colon">:</td>
                            <td class="f-curr">Rp</td>
                            <td class="f-val">{{ number_format($diskon, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="f-lbl">Netto (DPP)</td>
                            <td class="f-colon">:</td>
                            <td class="f-curr">Rp</td>
                            <td class="f-val">{{ number_format($netto, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="f-lbl">PPn {{ $ppnPersen }}%</td>
                            <td class="f-colon">:</td>
                            <td class="f-curr">Rp</td>
                            <td class="f-val">{{ number_format($ppn, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="row-total">
                            <td class="f-lbl">TOTAL</td>
                            <td class="f-colon">:</td>
                            <td class="f-curr">Rp</td>
                            <td class="f-val">{{ number_format($totalTagihan, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="f-lbl">Dibayar</td>
                            <td class="f-colon">:</td>
                            <td class="f-curr">Rp</td>
                            <td class="f-val">{{ number_format($bayar, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="f-lbl">Skema</td>
                            <td class="f-colon">:</td>
                            <td class="f-curr"></td>
                            <td class="f-val">{{ $isLunas ? 'TUNAI' : 'KREDIT' }}</td>
                        </tr>
                    </table>

                    <div class="signature-grid">
                        <div class="signature-box">
                            <div class="role-title">Pemasang,</div>
                            <div class="person-name">( {{ strtoupper($transaksi->nama_pic ?: $transaksi->nama_pemasangkoran) }} )</div>
                        </div>
                        <div class="signature-box">
                            <div class="role-title">Front Office,</div>
                            <div class="person-name">( {{ strtoupper($transaksi->inputOleh?->name ?: 'FRONT OFFICE') }} )</div>
                        </div>
                    </div>
                </div>

                <!-- KOLOM 3: QR CODE BESAR UTAMA (SCAN DI KASIR) -->
                <div class="col-box">
                    <div class="qr-panel">
                        <div class="qr-title">SCAN QR DI KASIR</div>
                        @if(!empty($qrFaktur) && !empty($qrSvg))
                            <div class="qr-box" title="Scan QR ini di Loket Kasir">
                                {!! $qrSvg !!}
                            </div>
                            <div class="qr-meta">
                                <div><strong>Faktur:</strong> {{ $qrFaktur->no_faktur }}</div>
                                <div><strong>Setor :</strong> Rp {{ number_format((float) $qrFaktur->nominal_bayar, 0, ',', '.') }} ({{ $isLunas ? 'TUNAI' : 'KREDIT' }})</div>
                                <div><strong>Kode  :</strong> {{ $qrFaktur->kode_manual }}</div>
                                @if($qrFaktur->status === 'DISETOR')
                                    <div><strong>Status:</strong> SUDAH DISETOR KASIR</div>
                                @endif
                            </div>
                        @else
                            <div class="qr-box" style="font-size: 7pt; border-style: dashed;">
                                QR BELUM TERSEDIA
                            </div>
                            <div class="qr-meta">
                                <div><strong>Faktur:</strong> {{ $transaksi->nofakturkoran }}</div>
                                <div><strong>Total :</strong> Rp {{ number_format($totalTagihan, 0, ',', '.') }}</div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

        </div>
    </div>

</body>
</html>
