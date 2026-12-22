<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Memo Internal — {{ $memo->nomor_memo }}</title>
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

        .memo-title {
            text-align: center;
            margin: 0 0 10px 0;
        }

        .memo-title .judul {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            text-decoration: underline;
        }

        .memo-title .nomor {
            font-size: 10.5pt;
            margin-top: 2px;
        }

        .memo-head-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5pt;
            margin-bottom: 6px;
        }

        .memo-head-table td {
            border: none;
            padding: 1.5px 0;
            vertical-align: top;
        }

        .head-rule {
            border-bottom: 1.5px solid #000000;
            margin: 4px 0 10px 0;
        }

        .kv-list {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 8px 16px;
            font-size: 10.5pt;
        }

        .kv-list td {
            border: none;
            padding: 1.5px 0;
            vertical-align: top;
        }

        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 10.5pt;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .sig-table td {
            border: none;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
        }

        .sig-space {
            height: 40px;
        }

        .tembusan {
            margin-top: 12px;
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

    @php
        $st = strtoupper((string) ($memo->status_akuntansi ?? ''));
        $isApproved = in_array($st, ['APPROVED', 'OPEN', 'DISETUJUI'], true);
        $isRejected = in_array($st, ['REJECTED', 'DITOLAK'], true);
        $statusTitle = $isApproved ? 'DISETUJUI' : ($isRejected ? 'DITOLAK' : 'MENUNGGU OTORISASI');

        $tujuanDiv = strtolower((string) ($memo->tujuan_divisi ?? ''));
        $noMemoStr = strtoupper((string) ($memo->nomor_memo ?? ''));
        $isSirkulasi = str_contains($tujuanDiv, 'sirkulasi') || str_contains($noMemoStr, 'SRK') || str_contains($noMemoStr, 'SIRK');
        $isKasir = str_contains($tujuanDiv, 'kasir') || str_contains($noMemoStr, 'KAS');

        $divisiAsal = $isKasir
            ? 'Divisi Kasir & Penerimaan'
            : ($isSirkulasi ? 'Divisi Sirkulasi & Distribusi' : 'Divisi Iklan & Promosi');

        $judulToolbar = $isKasir
            ? 'Berita Acara & Memo Buka Kembali Shift Kasir'
            : ($isSirkulasi ? 'Memo Otorisasi Pembukaan Kunci Oplah Sirkulasi' : 'Memo Otorisasi Pembukaan Kunci Data Iklan');

        $perihalText = $isKasir
            ? 'Berita Acara Permohonan Buka Kembali Shift Kasir'
            : ($isSirkulasi ? 'Permohonan Pembukaan Kunci Oplah & Jatah Sirkulasi' : 'Permohonan Pembukaan Kunci Data (Cut-Off Iklan)');

        $paragrafPembuka = $isKasir
            ? 'Sehubungan dengan adanya kebutuhan koreksi atau penyesuaian transaksi penerimaan/pengeluaran kas pada ' . $divisiAsal . ', bersama ini kami mengajukan permohonan pembukaan kembali shift kasir dengan rincian sebagai berikut:'
            : ($isSirkulasi
                ? 'Sehubungan dengan adanya kebutuhan penyesuaian data oplah, jatah harian, atau distribusi koran pada ' . $divisiAsal . ', bersama ini kami mengajukan permohonan pembukaan kunci data dengan rincian sebagai berikut:'
                : 'Sehubungan dengan adanya kebutuhan penyesuaian atau pemuatan transaksi susulan pada ' . $divisiAsal . ', bersama ini kami mengajukan permohonan pembukaan kunci data (cut-off) dengan rincian sebagai berikut:');

        $labelPartner = $isKasir ? 'Referensi Shift' : ($isSirkulasi ? 'Pihak / Agen' : 'Pemasang / Agen');
        $labelSpek = $isSirkulasi ? 'Keterangan Oplah' : ($isKasir ? 'Rincian Kas' : 'Spesifikasi Iklan');
        $labelTanggalTarget = $isKasir ? 'Tanggal Shift Kasir' : ($isSirkulasi ? 'Tanggal Edisi / Oplah' : 'Tanggal Edisi Target');
        $jabatanMengetahui = $isKasir ? 'Asman Keuangan' : ($isSirkulasi ? 'Kabag Sirkulasi' : 'Asmen Iklan');

        $pengajuNama = $memo->diketahui_oleh ?: ($memo->dibukaOleh->name ?? ($isKasir ? 'Petugas Kasir' : ($isSirkulasi ? 'Staf Sirkulasi' : 'Front Office')));
        $tglSurat = ($memo->created_at ?? now())->locale('id')->translatedFormat('d F Y');
        $tglEdisi = $memo->tanggal_target ? $memo->tanggal_target->locale('id')->translatedFormat('l, d F Y') : '-';
        $waktuPengajuan = ($memo->dibuka_pada ?? $memo->created_at ?? now())->locale('id')->translatedFormat('d F Y, H:i') . ' WIB';
        $catatanAkuntansi = $memo->catatan_akuntansi ?: ($isApproved
            ? 'Permohonan disetujui. Kunci data dibuka sementara untuk penyesuaian dan wajib ditutup kembali setelah selesai.'
            : ($isRejected ? 'Permohonan ditolak oleh Divisi Akuntansi.' : 'Menunggu verifikasi otorisasi dari Divisi Akuntansi.'));

        $fallbackUrl = $fallbackBackUrl ?? ($isKasir
            ? route('accounting.memo.history')
            : ($isSirkulasi ? route('sirkulasi.jatah.tutup', ['mode' => 'harian', 'tanggal' => $memo->tanggal_target?->toDateString()]) : route('accounting.iklan.buka-data')));
    @endphp

    <!-- Toolbar Layar -->
    <div class="mx-auto mb-5 flex items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-xs no-print" style="max-width: 210mm;">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-mono">
                {{ $memo->nomor_memo }}
            </span>
            <span class="text-sm font-semibold text-slate-800 truncate">
                {{ $judulToolbar }}
            </span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : $fallbackUrl }}"
               class="h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center transition">
                Kembali
            </a>
            <button type="button" onclick="window.print()"
                    class="h-9 px-4 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold inline-flex items-center shadow-xs transition cursor-pointer">
                Cetak Memo
            </button>
        </div>
    </div>

    <!-- Lembar Memo Internal Standar Korporat / BUMN (A4, Arial 11pt, Margin 15mm 20mm 20mm 20mm) -->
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

        <!-- Judul Memo Internal -->
        <div class="memo-title">
            <div class="judul">MEMO INTERNAL</div>
            <div class="nomor">Nomor: {{ $memo->nomor_memo }}</div>
        </div>

        <!-- Blok Kepala Memo Standar Tata Naskah Dinas (Tanpa Tabel Kotak) -->
        <table class="memo-head-table">
            <tr>
                <td style="width: 120px;">Kepada Yth.</td>
                <td style="width: 16px;">:</td>
                <td><strong>Divisi Akuntansi &amp; Keuangan</strong></td>
            </tr>
            <tr>
                <td>Dari</td>
                <td>:</td>
                <td>{{ $divisiAsal }}</td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td>:</td>
                <td>Tasikmalaya, {{ $tglSurat }}</td>
            </tr>
            <tr>
                <td>Sifat</td>
                <td>:</td>
                <td>Segera (Otorisasi Sistem)</td>
            </tr>
            <tr>
                <td>Perihal</td>
                <td>:</td>
                <td><strong>{{ $perihalText }}</strong></td>
            </tr>
        </table>
        <div class="head-rule"></div>

        <!-- Isi Memo (Narasi Formal + Daftar Tanpa Kotak) -->
        <div style="margin-bottom: 8px;">Dengan hormat,</div>
        <p style="margin: 0 0 10px 0; text-align: justify;">
            {{ $paragrafPembuka }}
        </p>

        <table class="kv-list">
            <tr>
                <td style="width: 165px;">Nama Pemohon</td>
                <td style="width: 14px;">:</td>
                <td>{{ $pengajuNama }}</td>
            </tr>
            <tr>
                <td>{{ $labelTanggalTarget }}</td>
                <td>:</td>
                <td><strong>{{ $tglEdisi }}</strong></td>
            </tr>
            <tr>
                <td>Waktu Pengajuan</td>
                <td>:</td>
                <td>{{ $waktuPengajuan }}</td>
            </tr>
            <tr>
                <td>Kategori Alasan</td>
                <td>:</td>
                <td>{{ $memo->kategori_urgensi ?: 'Koreksi Data Operasional' }}</td>
            </tr>
            @if($memo->nama_pemasang)
            <tr>
                <td>{{ $labelPartner }}</td>
                <td>:</td>
                <td>{{ $memo->nama_pemasang }}</td>
            </tr>
            @endif
            @if($memo->estimasi_nominal > 0)
            <tr>
                <td>Estimasi Nilai</td>
                <td>:</td>
                <td>Rp {{ number_format($memo->estimasi_nominal, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($memo->spesifikasi_iklan)
            <tr>
                <td>{{ $labelSpek }}</td>
                <td>:</td>
                <td>{{ $memo->spesifikasi_iklan }}</td>
            </tr>
            @endif
            <tr>
                <td>Alasan Permohonan</td>
                <td>:</td>
                <td>{{ trim((string) $memo->alasan) !== '' ? $memo->alasan : '-' }}</td>
            </tr>
        </table>

        <p style="margin: 0 0 10px 0; text-align: justify;">
            <strong>Keputusan &amp; Verifikasi Divisi Akuntansi:</strong><br>
            Berdasarkan hasil pemeriksaan kelayakan audit internal, permohonan tersebut dinyatakan <strong>{{ $statusTitle }}</strong>@if($memo->diterima_akuntansi_pada || $memo->ditolak_pada) pada tanggal {{ ($memo->diterima_akuntansi_pada ?? $memo->ditolak_pada)->locale('id')->translatedFormat('d F Y, H:i') }} WIB @endif.
            Catatan: {{ $catatanAkuntansi }}
        </p>

        <p style="margin: 0 0 10px 0; text-align: justify;">
            Demikian memo internal ini kami sampaikan untuk digunakan sebagaimana mestinya dan menjadi dasar pencatatan audit internal perusahaan. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
        </p>

        <!-- Blok Tanda Tangan Standar Korporat -->
        <table class="sig-table">
            <tr>
                <td style="width: 50%;">
                    <div>Pemohon,</div>
                    <div class="sig-space"></div>
                    <div><strong><u>{{ $pengajuNama }}</u></strong></div>
                    <div>{{ $divisiAsal }}</div>
                </td>
                <td style="width: 50%;">
                    <div>Otorisasi Resmi,</div>
                    <div class="sig-space"></div>
                    <div><strong><u>{{ $memo->diresponOleh->name ?? 'Divisi Akuntansi' }}</u></strong></div>
                    <div>Verifikator Akuntansi</div>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top: 12px;">
                    <div>Mengetahui,</div>
                    <div>{{ $jabatanMengetahui }}</div>
                    <div class="sig-space"></div>
                    <div><strong><u>( ......................................... )</u></strong></div>
                </td>
            </tr>
        </table>

        <div class="tembusan">
            <strong>Tembusan:</strong><br>
            1. Arsip Divisi Akuntansi &amp; Keuangan<br>
            2. Arsip {{ $divisiAsal }}
        </div>

    </div>

</body>
</html>
