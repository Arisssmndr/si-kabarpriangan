<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Kas Keluar (BKK / KO) - {{ $pengajuan->buktiPengeluaran?->kasKeluar?->no_bkk ?? $pengajuan->no_pengajuan }}</title>
    <link rel="icon" href="{{ asset('kabarpriangan.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .print-border { border: 2px solid #0f172a !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans p-4 sm:p-8 antialiased">

    <!-- Toolbar Navigasi & Cetak (Non-Printable) -->
    <div class="max-w-4xl mx-auto mb-5 bg-white border border-slate-200 rounded-xl p-3.5 shadow-xs flex items-center justify-between gap-3 no-print">
        <a href="{{ $backRoute ?? route('keuangan.anggaran.index') }}"
           class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold hover:bg-slate-50 transition shadow-2xs">
            {{ $backLabel ?? '← Kembali ke Modul Anggaran' }}
        </a>
        <button onclick="window.print()"
                class="inline-flex items-center gap-2 h-10 px-5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            <span>Cetak Bukti Kas Keluar (KO)</span>
        </button>
    </div>

    @php
        $bp = $pengajuan->buktiPengeluaran;
        $kk = $bp?->kasKeluar;
        $noBkk = $kk?->no_bkk ?: ('KO-' . date('Ym') . str_pad($pengajuan->id, 4, '0', STR_PAD_LEFT));
        $nominalDisetujui = (float) ($pengajuan->nominal_disetujui ?? $pengajuan->nominal_diajukan);
        $nominalDiajukan = (float) $pengajuan->nominal_diajukan;
        $tanggalCair = $pengajuan->tanggal_cair ? $pengajuan->tanggal_cair->translatedFormat('d F Y') : date('d F Y');
    @endphp

    <!-- Lembar Voucher Resmi Standar Akuntansi Perusahaan -->
    <div class="print-document-sheet max-w-4xl mx-auto bg-white p-8 sm:p-10 rounded-xl border-2 border-slate-900 shadow-lg print-border">

        <!-- Header / Kop Surat Resmi -->
        <div class="flex items-start justify-between border-b-2 border-slate-900 pb-4 mb-5 gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-12 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div>
                    <h1 class="text-base font-bold text-slate-900 uppercase tracking-tight">Harian Umum Kabar Priangan</h1>
                    <p class="text-xs font-bold text-slate-700">Divisi Keuangan &bull; Bagian Treasury &amp; Kasir</p>
                    <p class="text-xs text-slate-600">Jl. Dr. Sukardjo No. 51 Kota Tasikmalaya | Telp: (0265) 331234</p>
                </div>
            </div>

            <div class="text-right shrink-0">
                <span class="inline-block px-3 py-1 rounded-lg text-xs font-bold uppercase tracking-wider bg-slate-900 text-white mb-2">
                    Bukti Kas Keluar (KO)
                </span>
                <table class="no-brand-table text-xs font-mono text-right ml-auto border-separate border-spacing-y-0.5">
                    <tr>
                        <td class="text-slate-500 font-sans pr-2">No. BKK (KO) :</td>
                        <td class="font-bold text-slate-900">{{ $noBkk }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-sans pr-2">No. Register :</td>
                        <td class="font-bold text-kp-blue-700">{{ $bp?->no_register_anggaran ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-sans pr-2">No. Bukti BP :</td>
                        <td class="font-semibold text-slate-800">{{ $bp?->no_bp ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-sans pr-2">Tanggal Cair :</td>
                        <td class="font-medium text-slate-700">{{ $tanggalCair }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Judul Dokumen -->
        <div class="text-center mb-5">
            <h2 class="text-base font-bold text-slate-900 uppercase tracking-wider underline underline-offset-4">
                Bukti Pengeluaran Kas Keluar (Cash Out)
            </h2>
            <p class="text-xs text-slate-500 mt-1">
                Surat Perintah &amp; Realisasi Pembayaran Kas Operasional Kantor
            </p>
        </div>

        <!-- Tabel Rincian Pembayaran -->
        <table class="no-brand-table w-full text-sm border border-slate-300 mb-5">
            <tbody class="divide-y divide-slate-200">
                <tr class="bg-slate-50/70">
                    <td class="w-48 py-3 px-4 font-semibold text-slate-700 border-r border-slate-200">
                        Dibayarkan Kepada
                    </td>
                    <td class="py-3 px-4">
                        <strong class="text-slate-900 uppercase">{{ $bp?->pemohon ?: ($pengajuan->creator->name ?? 'Pemohon') }}</strong>
                        <span class="text-slate-600 ml-1.5 font-medium">({{ $pengajuan->nama_divisi }})</span>
                    </td>
                </tr>
                <tr>
                    <td class="py-3 px-4 font-semibold text-slate-700 border-r border-slate-200">
                        Kode Perkiraan (COA)
                    </td>
                    <td class="py-3 px-4 font-mono">
                        <span class="font-bold text-kp-blue-700">{{ $bp?->kode_perkiraan ?: '6.00.01.00.01.04' }}</span>
                        <span class="text-slate-700 font-sans ml-1.5">&mdash; {{ $bp?->nama_perkiraan ?: ('Beban Operasional ' . $pengajuan->nama_divisi) }}</span>
                    </td>
                </tr>
                <tr class="bg-slate-50/70">
                    <td class="py-3 px-4 font-semibold text-slate-700 border-r border-slate-200">
                        Untuk Keperluan
                    </td>
                    <td class="py-3 px-4 text-slate-900 leading-relaxed">
                        {{ $pengajuan->keterangan }}
                    </td>
                </tr>
                <tr>
                    <td class="py-3 px-4 font-semibold text-slate-700 border-r border-slate-200">
                        Metode Pembayaran
                    </td>
                    <td class="py-3 px-4 font-medium text-slate-800">
                        {{ $kk?->metode_bayar === 'transfer' ? 'Transfer Bank Operasional' : 'Kas Fisik / Kas Tunai Kasir' }}
                    </td>
                </tr>
                <tr class="bg-kp-blue-50 border-t-2 border-slate-300">
                    <td class="py-3.5 px-4 font-bold text-slate-900 border-r border-slate-300 uppercase">
                        Jumlah Uang Keluar
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-baseline gap-2 flex-wrap">
                            <span class="font-mono tabular-nums text-xl font-bold text-slate-900">
                                Rp {{ number_format($nominalDisetujui, 0, ',', '.') }}
                            </span>
                            @if($nominalDisetujui != $nominalDiajukan)
                                <span class="text-xs text-slate-600">
                                    (Semula diajukan: Rp {{ number_format($nominalDiajukan, 0, ',', '.') }})
                                </span>
                            @endif
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Status Pembukuan Terintegrasi -->
        <div class="p-3 rounded-lg bg-kp-blue-50 border border-kp-blue-200 flex items-center justify-between text-xs text-kp-blue-800 mb-6">
            <span class="font-semibold">
                Status: <strong>Telah Dicairkan &amp; Tercatat Pada Buku Kas (Treasury)</strong>
            </span>
            <span class="font-mono text-slate-600">Doc Ref: {{ $pengajuan->no_pengajuan }}</span>
        </div>

        <!-- Kolom Tanda Tangan 4 Pihak Resmi -->
        <div class="border-t-2 border-slate-900 pt-4">
            <div class="text-right text-xs text-slate-600 mb-4">
                Tasikmalaya, {{ $tanggalCair }}
            </div>
            <table class="no-brand-table w-full text-center text-xs">
                <thead>
                    <tr class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                        <th class="w-1/4 pb-16 font-semibold">Pemohon / Pengusul,</th>
                        <th class="w-1/4 pb-16 font-semibold">Disetujui Oleh,</th>
                        <th class="w-1/4 pb-16 font-semibold">Dibayarkan Kasir,</th>
                        <th class="w-1/4 pb-16 font-semibold">Penerima Uang,</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="px-2">
                            <div class="border-t border-slate-400 pt-1.5 font-bold text-slate-900 text-xs">
                                ( {{ $pengajuan->creator->name ?? 'Pemohon' }} )
                            </div>
                        </td>
                        <td class="px-2">
                            <div class="border-t border-slate-400 pt-1.5 font-bold text-slate-900 text-xs">
                                ( {{ $pengajuan->approver->name ?? 'H. Asep Ridwan, S.E.' }} )
                            </div>
                        </td>
                        <td class="px-2">
                            <div class="border-t border-slate-400 pt-1.5 font-bold text-slate-900 text-xs">
                                ( {{ $pengajuan->disburser->name ?? ($kk->kasir->name ?? 'Kasir Keuangan') }} )
                            </div>
                        </td>
                        <td class="px-2">
                            <div class="border-t border-slate-400 pt-1.5 font-bold text-slate-900 text-xs">
                                ( {{ $bp?->pemohon ?: '................................' }} )
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>
