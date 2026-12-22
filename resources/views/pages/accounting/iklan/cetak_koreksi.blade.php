<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Kredit — {{ $koreksi->no_bukti }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 20mm 14mm 20mm;
        }

        body {
            background: #e2e8f0;
            color: #000000;
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 24px 16px;
        }

        .word-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 12mm 20mm 14mm 20mm;
            box-sizing: border-box;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.12);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            line-height: 1.38;
            color: #000000;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }

        .kop-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }

        .kop-divider {
            border-top: 2.5px solid #000000;
            border-bottom: 1px solid #000000;
            height: 2px;
            margin: 6px 0 10px 0;
        }

        .doc-title {
            text-align: center;
            margin: 0 0 10px 0;
        }

        .doc-title .judul {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            text-decoration: underline;
        }

        .doc-title .nomor {
            font-size: 10.5pt;
            margin-top: 2px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 10pt;
        }

        .info-table td {
            border: none;
            padding: 1.5px 0;
            vertical-align: top;
        }

        .head-rule {
            border-bottom: 1.5px solid #000000;
            margin: 4px 0 10px 0;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 12px 0;
            font-size: 10pt;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #000000;
            padding: 5px 7px;
            vertical-align: top;
            text-align: left;
            color: #000000;
            background: #ffffff !important;
        }

        .data-table th {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9.5pt;
        }

        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
            font-size: 10pt;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .sig-table td {
            border: none;
            text-align: center;
            vertical-align: top;
            padding: 0 6px;
            width: 25%;
        }

        .sig-space {
            height: 46px;
        }

        .tembusan {
            margin-top: 16px;
            font-size: 9pt;
            line-height: 1.3;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            .word-sheet {
                width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- Toolbar Layar -->
    <div class="mx-auto mb-5 flex items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-xs no-print" style="max-width: 210mm;">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-mono">
                {{ $koreksi->no_bukti }}
            </span>
            <span class="text-sm font-semibold text-slate-800 truncate">
                Nota Kredit Iklan (Credit Note)
            </span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('accounting.iklan.koreksi') }}"
               class="h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center transition">
                Kembali
            </a>
            <button type="button" onclick="window.print()"
                    class="h-9 px-4 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold inline-flex items-center shadow-xs transition cursor-pointer">
                Cetak Nota Kredit (CN)
            </button>
        </div>
    </div>

    @php
        $acctService = app(\App\Services\AccountingService::class);
        $akunReturIklan = $acctService->getMappedAccount('retur_iklan');
        $akunPpnKeluaran = $acctService->getMappedAccount('ppn_keluaran');
        $akunPiutangIklan = $acctService->getMappedAccount('piutang_iklan');
        $dppVal = (float) ($koreksi->dpp_koreksi > 0 ? $koreksi->dpp_koreksi : ($koreksi->jumlah_koreksi - $koreksi->ppn_koreksi));
        $ppnVal = (float) $koreksi->ppn_koreksi;
        $tglSurat = \Carbon\Carbon::parse($koreksi->tanggal_koreksi)->locale('id')->translatedFormat('d F Y');
    @endphp

    <!-- Lembar Dokumen Standar Word (A4, Arial, Margin 12mm 20mm 14mm 20mm) -->
    <div class="word-sheet">

        <!-- Kop Surat Resmi -->
        <table class="kop-table">
            <tr>
                <td style="width: 78px; text-align: left; padding-right: 10px;">
                    <img src="{{ asset('kabarpriangan.png') }}" alt="Logo Kabar Priangan" style="height: 68px; width: auto; display: block;">
                </td>
                <td style="text-align: center; padding-right: 0;">
                    <div style="font-size: 12pt; font-weight: bold; letter-spacing: 0.3px; line-height: 1.25; text-transform: uppercase;">PT. Berkah Pikiran Rakyat</div>
                    <div style="font-size: 13.5pt; font-weight: bold; letter-spacing: 0.4px; line-height: 1.25; text-transform: uppercase;">Harian Umum Kabar Priangan</div>
                    <div style="font-size: 7.8pt; line-height: 1.35; margin-top: 2px; white-space: nowrap;">
                        Jl. dr. Soekardjo No. 70 (Simpang Cimulu), Kel. Tawangsari, Kec. Tawang, Kota Tasikmalaya 46112
                    </div>
                    <div style="font-size: 7.8pt; line-height: 1.35; white-space: nowrap;">
                        Telp. Redaksi (0265) 7525756 &bull; Iklan (0265) 335300 &bull; E-mail: hukabarpriangan@gmail.com
                    </div>
                </td>
            </tr>
        </table>
        <div class="kop-divider"></div>

        <!-- Judul Dokumen -->
        <div class="doc-title">
            <div class="judul">NOTA KREDIT (CREDIT NOTE)</div>
            <div class="nomor">Nomor: {{ $koreksi->no_bukti }}</div>
        </div>

        <!-- Informasi Faktur & Pemasang -->
        <table class="info-table">
            <tr>
                <td style="width: 115px;">Tanggal Dokumen</td>
                <td style="width: 12px;">:</td>
                <td style="width: 42%;">{{ $tglSurat }}</td>
                <td style="width: 115px;">Saluran Media</td>
                <td style="width: 12px;">:</td>
                <td>{{ $koreksi->media_label }}</td>
            </tr>
            <tr>
                <td>No. Faktur Ref</td>
                <td>:</td>
                <td><strong>{{ $koreksi->no_faktur }}</strong></td>
                <td>Kategori Alasan</td>
                <td>:</td>
                <td>{{ $koreksi->kategori_alasan_label }}</td>
            </tr>
            <tr>
                <td>Pemasang / Klien</td>
                <td>:</td>
                <td><strong>{{ $koreksi->nama_entitas ?: '-' }}</strong></td>
                <td>Jurnal GL</td>
                <td>:</td>
                <td>{{ $koreksi->jurnal->no_jurnal ?? 'Auto Posted GL' }}</td>
            </tr>
            <tr>
                <td>Alamat Klien</td>
                <td>:</td>
                <td>{{ $koreksi->alamat ?: '-' }}</td>
                <td>Nilai Faktur Awal</td>
                <td>:</td>
                <td>Rp {{ number_format($koreksi->nilai_penjualan, 0, ',', '.') }}</td>
            </tr>
        </table>
        <div class="head-rule"></div>

        <!-- Paragraf Pengantar -->
        <p style="margin: 0 0 8px 0; text-align: justify;">
            Dengan ini Divisi Akuntansi &amp; Keuangan menerbitkan Nota Kredit sebagai pengurang saldo piutang atas faktur <strong>{{ $koreksi->no_faktur }}</strong> ({{ $koreksi->nama_entitas ?: '-' }}) dengan rincian pembukuan sebagai berikut:
        </p>

        <!-- Tabel Rincian Pembalikan Piutang & PPN -->
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 32px; text-align: center;">No</th>
                    <th style="width: 138px;">Kode Akun (COA)</th>
                    <th>Uraian Akun &amp; Keterangan</th>
                    <th style="width: 68px; text-align: center;">Posisi</th>
                    <th style="width: 115px; text-align: right;">Jumlah (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: center;">1</td>
                    <td>{{ $akunReturIklan['kode'] }}</td>
                    <td>
                        <strong>Koreksi &amp; Diskon Penjualan Iklan (DPP)</strong><br>
                        <span style="font-size: 9pt;">{{ $koreksi->keterangan }}</span>
                    </td>
                    <td style="text-align: center;">DEBET</td>
                    <td style="text-align: right;">Rp {{ number_format($dppVal, 0, ',', '.') }}</td>
                </tr>
                @if($ppnVal > 0)
                    <tr>
                        <td style="text-align: center;">2</td>
                        <td>{{ $akunPpnKeluaran['kode'] }}</td>
                        <td>
                            <strong>Pembalikan Utang Pajak PPN Keluaran</strong><br>
                            <span style="font-size: 9pt;">Proporsi PPN faktur asal yang disesuaikan</span>
                        </td>
                        <td style="text-align: center;">DEBET</td>
                        <td style="text-align: right;">Rp {{ number_format($ppnVal, 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr>
                    <td style="text-align: center;">{{ $ppnVal > 0 ? 3 : 2 }}</td>
                    <td>{{ $koreksi->kode_perkiraan ?: $akunPiutangIklan['kode'] }}</td>
                    <td>
                        <strong>Piutang Usaha Iklan Umum</strong><br>
                        <span style="font-size: 9pt;">Pengurangan saldo piutang faktur {{ $koreksi->no_faktur }}</span>
                    </td>
                    <td style="text-align: center;">KREDIT</td>
                    <td style="text-align: right;">Rp {{ number_format($koreksi->jumlah_koreksi, 0, ',', '.') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align: right; font-weight: bold;">TOTAL NOTA KREDIT (PENGURANG PIUTANG)</td>
                    <td style="text-align: right; font-weight: bold;">Rp {{ number_format($koreksi->jumlah_koreksi, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td colspan="4" style="text-align: right;">SISA SALDO PIUTANG FAKTUR SETELAH KOREKSI</td>
                    <td style="text-align: right; font-weight: bold;">
                        @if($koreksi->saldo_setelah_koreksi <= 0)
                            LUNAS (Rp 0)
                        @else
                            Rp {{ number_format($koreksi->saldo_setelah_koreksi, 0, ',', '.') }}
                        @endif
                    </td>
                </tr>
            </tfoot>
        </table>

        <p style="margin: 0 0 8px 0; text-align: justify;">
            Demikian Nota Kredit ini diterbitkan sebagai bukti penyesuaian piutang yang sah dan menjadi dasar pencatatan pada Buku Besar serta Kartu Piutang Pemasang.
        </p>

        <!-- Blok Tanda Tangan Standar Korporat -->
        <table class="sig-table">
            <tr>
                <td>
                    <div>Dibuat Oleh,</div>
                    <div class="sig-space"></div>
                    <div><strong><u>{{ $koreksi->user->name ?? 'Staf Akuntansi' }}</u></strong></div>
                    <div style="font-size: 9pt;">Staf Akuntansi &amp; GL</div>
                </td>
                <td>
                    <div>Diperiksa Oleh,</div>
                    <div class="sig-space"></div>
                    <div><strong><u>Kabag Akuntansi &amp; Pajak</u></strong></div>
                    <div style="font-size: 9pt;">Supervisor Akuntansi</div>
                </td>
                <td>
                    <div>Disetujui Oleh,</div>
                    <div class="sig-space"></div>
                    <div><strong><u>Manager Keuangan</u></strong></div>
                    <div style="font-size: 9pt;">Finance &amp; Accounting Manager</div>
                </td>
                <td>
                    <div>Mengetahui / Menerima,</div>
                    <div class="sig-space"></div>
                    <div><strong><u>{{ $koreksi->nama_entitas ?: 'Pemasang / Sales' }}</u></strong></div>
                    <div style="font-size: 9pt;">Klien / Account Executive</div>
                </td>
            </tr>
        </table>

        <div class="tembusan">
            <strong>Tembusan:</strong><br>
            1. Arsip Divisi Akuntansi &amp; Keuangan<br>
            2. Arsip Divisi Iklan &amp; Promosi / Pemasang
        </div>

    </div>

</body>
</html>
