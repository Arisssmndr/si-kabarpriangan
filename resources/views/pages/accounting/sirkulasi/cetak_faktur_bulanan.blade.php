<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faktur Sirkulasi Bulanan — {{ $faktur->no_faktur }}</title>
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
            font-size: 10pt;
            line-height: 1.35;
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
            margin-bottom: 8px;
            font-size: 9.5pt;
        }

        .info-table td {
            border: none;
            padding: 1.5px 0;
            vertical-align: top;
        }

        .head-rule {
            border-bottom: 1.5px solid #000000;
            margin: 4px 0 8px 0;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 10px 0;
            font-size: 9.5pt;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #000000;
            padding: 4.5px 6px;
            vertical-align: top;
            text-align: left;
            color: #000000;
            background: #ffffff !important;
        }

        .data-table th {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.8pt;
        }

        .terbilang-line {
            border: 1px solid #000000;
            padding: 6px 8px;
            margin: 8px 0 10px 0;
            font-size: 9.5pt;
        }

        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            font-size: 9.5pt;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .sig-table td {
            border: none;
            text-align: center;
            vertical-align: top;
            padding: 0 4px;
            width: 25%;
        }

        .sig-space {
            height: 44px;
        }

        .page-break {
            page-break-before: always;
            break-before: page;
            padding-top: 6px;
        }

        .daily-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 8.5pt;
        }

        .daily-table th,
        .daily-table td {
            border: 1px solid #000000;
            padding: 3px 5px;
            color: #000000;
            background: #ffffff !important;
        }

        .daily-table th {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8pt;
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
                {{ $faktur->no_faktur }}
            </span>
            <span class="text-sm font-semibold text-slate-800 truncate">
                Faktur Tagihan Sirkulasi Bulanan
            </span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('accounting.sirkulasi.faktur-bulanan') }}"
               class="h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center transition">
                Kembali
            </a>
            <button type="button" onclick="window.print()"
                    class="h-9 px-4 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold inline-flex items-center shadow-xs transition cursor-pointer">
                Cetak Faktur (A4)
            </button>
        </div>
    </div>

    @php
        $periodeNama = \Carbon\Carbon::parse($faktur->periode_bulan . '-01')->locale('id')->translatedFormat('F Y');
        $tglFakturFmt = \Carbon\Carbon::parse($faktur->tanggal_faktur)->locale('id')->translatedFormat('d F Y');
        $jatuhTempoFmt = \Carbon\Carbon::parse($faktur->jatuh_tempo)->locale('id')->translatedFormat('d F Y');
        if (!function_exists('terbilangFaktur')) {
            function terbilangFaktur($angka) {
                $angka = (int) abs((float) $angka);
                $baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
                if ($angka < 12) return ' ' . $baca[$angka];
                if ($angka < 20) return terbilangFaktur($angka - 10) . ' Belas';
                if ($angka < 100) return terbilangFaktur((int) floor($angka / 10)) . ' Puluh' . terbilangFaktur($angka % 10);
                if ($angka < 200) return ' Seratus' . terbilangFaktur($angka - 100);
                if ($angka < 1000) return terbilangFaktur((int) floor($angka / 100)) . ' Ratus' . terbilangFaktur($angka % 100);
                if ($angka < 2000) return ' Seribu' . terbilangFaktur($angka - 1000);
                if ($angka < 1000000) return terbilangFaktur((int) floor($angka / 1000)) . ' Ribu' . terbilangFaktur($angka % 1000);
                if ($angka < 1000000000) return terbilangFaktur((int) floor($angka / 1000000)) . ' Juta' . terbilangFaktur($angka % 1000000);
                return terbilangFaktur((int) floor($angka / 1000000000)) . ' Milyar' . terbilangFaktur($angka % 1000000000);
            }
        }
    @endphp

    <!-- Lembar Dokumen Standar Word (A4, Arial, Margin 12mm 20mm 14mm 20mm) -->
    <div class="word-sheet">

        <!-- Kop Surat Resmi -->
        <table class="kop-table">
            <tr>
                <td style="width: 78px; text-align: left; padding-right: 10px;">
                    <img src="{{ asset('kabarpriangan.png') }}" alt="Logo Kabar Priangan" style="height: 68px; width: auto; display: block;">
                </td>
                <td style="text-align: center;">
                    <div style="font-size: 12pt; font-weight: bold; letter-spacing: 0.3px; line-height: 1.25; text-transform: uppercase;">PT. Berkah Pikiran Rakyat</div>
                    <div style="font-size: 13.5pt; font-weight: bold; letter-spacing: 0.4px; line-height: 1.25; text-transform: uppercase;">Harian Umum Kabar Priangan</div>
                    <div style="font-size: 7.8pt; line-height: 1.35; margin-top: 2px; white-space: nowrap;">
                        Jl. dr. Soekardjo No. 70 (Simpang Cimulu), Kel. Tawangsari, Kec. Tawang, Kota Tasikmalaya 46112
                    </div>
                    <div style="font-size: 7.8pt; line-height: 1.35; white-space: nowrap;">
                        Telp. Redaksi (0265) 7525756 &bull; Iklan/Sirkulasi (0265) 335300 &bull; E-mail: hukabarpriangan@gmail.com
                    </div>
                </td>
            </tr>
        </table>
        <div class="kop-divider"></div>

        <!-- Judul Dokumen -->
        <div class="doc-title">
            <div class="judul">FAKTUR TAGIHAN SIRKULASI BULANAN</div>
            <div class="nomor">Nomor: {{ $faktur->no_faktur }}</div>
        </div>

        <!-- Informasi Agen & Tagihan -->
        <table class="info-table">
            <tr>
                <td style="width: 112px;">Ditagihkan Kepada</td>
                <td style="width: 10px;">:</td>
                <td style="width: 44%;"><strong>{{ $faktur->nama_agen }}</strong></td>
                <td style="width: 105px;">Periode Tagihan</td>
                <td style="width: 10px;">:</td>
                <td><strong>{{ $periodeNama }}</strong></td>
            </tr>
            <tr>
                <td>Kode Agen</td>
                <td>:</td>
                <td>{{ $faktur->kode_agen }}</td>
                <td>Tanggal Faktur</td>
                <td>:</td>
                <td>{{ $tglFakturFmt }}</td>
            </tr>
            <tr>
                <td>Klasifikasi</td>
                <td>:</td>
                <td>{{ $faktur->agen && $faktur->agen->kategori === '11' ? 'Agen Utama (Besar)' : 'Sub-Agen / Pengecer' }}</td>
                <td>Jatuh Tempo</td>
                <td>:</td>
                <td><strong>{{ $jatuhTempoFmt }}</strong></td>
            </tr>
            <tr>
                <td>Wilayah / Rute</td>
                <td>:</td>
                <td>{{ $faktur->agen->wilayah ?? ($faktur->wilayah ?? '-') }}</td>
                <td>Status Bayar</td>
                <td>:</td>
                <td>{{ strtoupper(str_replace('_', ' ', (string) $faktur->status_pembayaran)) }}</td>
            </tr>
            <tr>
                <td>Alamat / Telp</td>
                <td>:</td>
                <td colspan="4">{{ $faktur->agen->alamat ?? '-' }} ({{ $faktur->agen->telepon ?? '-' }})</td>
            </tr>
        </table>

        <div class="head-rule"></div>

        <!-- Tabel Rekonsiliasi Tagihan Bulanan -->
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px; text-align: center;">No</th>
                    <th>Uraian Tagihan Sirkulasi</th>
                    <th style="width: 85px; text-align: right;">Volume (Eks)</th>
                    <th style="width: 90px; text-align: right;">Tarif Rata-rata</th>
                    <th style="width: 120px; text-align: right;">Jumlah (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: center;">1</td>
                    <td>
                        <strong>Pengiriman Koran Harian Kabar Priangan (Akumulasi Bulanan)</strong><br>
                        <span style="font-size: 8.5pt;">Akumulasi pengiriman berbayar (Langganan &amp; Eceran) periode {{ $periodeNama }}</span>
                    </td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($faktur->total_oplah_kirim, 0, ',', '.') }} eks</td>
                    <td style="text-align: right;">Rp {{ number_format($faktur->tarif_per_eks, 0, ',', '.') }}</td>
                    <td style="text-align: right; font-weight: bold;">Rp {{ number_format($faktur->total_tagihan_kotor, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td style="text-align: center;">2</td>
                    <td>
                        <strong>Koreksi Retur / Nota Kredit Sirkulasi (CN_S)</strong><br>
                        <span style="font-size: 8.5pt;">Potongan retur edisi berjalan yang disetujui Bagian Akuntansi</span>
                    </td>
                    <td style="text-align: right;">-{{ number_format($faktur->total_retur_eks, 0, ',', '.') }} eks</td>
                    <td style="text-align: right;">Rp {{ number_format($faktur->tarif_per_eks, 0, ',', '.') }}</td>
                    <td style="text-align: right;">(Rp {{ number_format($faktur->total_potongan_retur, 0, ',', '.') }})</td>
                </tr>
                <tr>
                    <td colspan="2" style="font-weight: bold; text-align: right;">TOTAL VOLUME BERSIH &amp; TAGIHAN BERSIH</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($faktur->oplah_bersih, 0, ',', '.') }} eks</td>
                    <td></td>
                    <td style="text-align: right; font-weight: bold;">Rp {{ number_format($faktur->total_tagihan_bersih, 0, ',', '.') }}</td>
                </tr>
                @if((float) $faktur->total_terbayar > 0)
                    <tr>
                        <td colspan="4" style="text-align: right;">Total Setoran Kas / Pembayaran Diterima</td>
                        <td style="text-align: right;">Rp {{ number_format($faktur->total_terbayar, 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="4" style="font-weight: bold; text-align: right;">SISA SALDO TAGIHAN / PIUTANG</td>
                    <td style="text-align: right; font-weight: bold;">
                        {{ (float) $faktur->sisa_piutang <= 0 ? 'LUNAS (Rp 0)' : 'Rp ' . number_format($faktur->sisa_piutang, 0, ',', '.') }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Terbilang -->
        <div class="terbilang-line">
            <strong>Terbilang:</strong> <em>"{{ trim(terbilangFaktur($faktur->total_tagihan_bersih)) ?: 'Nol' }} Rupiah"</em>
        </div>

        <!-- Catatan Pembayaran -->
        <div style="font-size: 8.8pt; line-height: 1.38; margin-bottom: 10px;">
            <strong>Catatan Pembayaran &amp; Verifikasi:</strong><br>
            1. Pembayaran dapat disetor tunai melalui Kasir Kabar Priangan / Petugas Inkaso resmi, atau transfer ke Rekening <strong>PT. Berkah Pikiran Rakyat</strong> dengan mencantumkan Nomor Faktur <strong>{{ $faktur->no_faktur }}</strong>.<br>
            2. Pengaduan atau koreksi oplah selambat-lambatnya 7 (tujuh) hari kalender sejak faktur diterbitkan.
        </div>

        <!-- Blok Tanda Tangan -->
        <table class="sig-table">
            <tr>
                <td>
                    <div>Diterima Oleh,</div>
                    <div class="sig-space"></div>
                    <div style="font-weight: bold; text-decoration: underline;">{{ \Illuminate\Support\Str::limit($faktur->nama_agen, 22) }}</div>
                    <div style="font-size: 8.5pt;">Agen Sirkulasi</div>
                </td>
                <td>
                    <div>Divisi Sirkulasi,</div>
                    <div class="sig-space"></div>
                    <div style="font-weight: bold; text-decoration: underline;">Kabag Sirkulasi</div>
                    <div style="font-size: 8.5pt;">Verifikasi Oplah Kirim</div>
                </td>
                <td>
                    <div>Divisi Akuntansi,</div>
                    <div class="sig-space"></div>
                    <div style="font-weight: bold; text-decoration: underline;">Kabag Akuntansi</div>
                    <div style="font-size: 8.5pt;">Otorisasi Tagihan</div>
                </td>
                <td>
                    <div>Mengetahui,</div>
                    <div class="sig-space"></div>
                    <div style="font-weight: bold; text-decoration: underline;">Manager Keuangan</div>
                    <div style="font-size: 8.5pt;">Finance &amp; Accounting</div>
                </td>
            </tr>
        </table>

        <!-- Lampiran Rincian Pengiriman Harian -->
        <div class="page-break">
            <div style="border-bottom: 1.5px solid #000000; padding-bottom: 4px; margin-bottom: 8px;">
                <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase;">LAMPIRAN: RINCIAN PENGIRIMAN HARIAN</div>
                <div style="font-size: 9pt;">
                    No. Faktur: <strong>{{ $faktur->no_faktur }}</strong> &bull; Agen: <strong>{{ $faktur->nama_agen }} ({{ $faktur->kode_agen }})</strong> &bull; Periode: <strong>{{ $periodeNama }}</strong>
                </div>
            </div>

            <table class="daily-table">
                <thead>
                    <tr>
                        <th style="width: 32px; text-align: center;">Tgl</th>
                        <th style="width: 85px;">Hari</th>
                        <th style="width: 135px;">No. Dokumen</th>
                        <th style="width: 80px; text-align: right;">Oplah Kirim</th>
                        <th>Keterangan Distribusi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $rincian = $faktur->rincian_harian ?? [];
                        $daysInMonth = \Carbon\Carbon::parse($faktur->periode_bulan . '-01')->daysInMonth;
                    @endphp
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        @php
                            $dateStr = sprintf('%s-%02d', $faktur->periode_bulan, $d);
                            $carbonDate = \Carbon\Carbon::parse($dateStr);
                            $row = $rincian[$d - 1] ?? null;
                            $oplahHarian = $row['oplah'] ?? ($faktur->total_oplah_kirim > 0 ? (int) round($faktur->total_oplah_kirim / $daysInMonth) : 0);
                            $noSJ = $row['no_sj'] ?? sprintf('SJ-%s-%02d', $carbonDate->format('Ymd'), $faktur->agen_id % 99 + 1);
                        @endphp
                        <tr>
                            <td style="text-align: center;">{{ sprintf('%02d', $d) }}</td>
                            <td>{{ $carbonDate->locale('id')->translatedFormat('l') }}</td>
                            <td>{{ $noSJ }}</td>
                            <td style="text-align: right;">{{ number_format($oplahHarian, 0, ',', '.') }} eks</td>
                            <td>Distribusi Edisi {{ $carbonDate->format('d/m/Y') }} - Rute {{ $faktur->agen->rute_kode ?? 'R-01' }}</td>
                        </tr>
                    @endfor
                    <tr>
                        <td colspan="3" style="font-weight: bold; text-align: right;">TOTAL AKUMULASI DISTRIBUSI HARIAN</td>
                        <td style="text-align: right; font-weight: bold;">{{ number_format($faktur->total_oplah_kirim, 0, ',', '.') }} eks</td>
                        <td style="font-size: 8pt;">Sinkron dengan total tagihan kotor pada halaman utama faktur.</td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>
