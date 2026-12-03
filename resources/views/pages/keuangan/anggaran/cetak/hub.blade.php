<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="{{ route('keuangan.anggaran.index') }}"
                   class="w-10 h-10 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-700 transition font-bold text-sm shrink-0"
                   title="Kembali ke Anggaran">
                    ←
                </a>
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0 hidden sm:block"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Pusat Cetak Laporan Anggaran &amp; Realisasi BP
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            ANGGARAN.EXE &bull; MENU CETAK
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        7 Modul Laporan Resmi Sistem DOS ANGGARAN.EXE HU. Kabar Priangan Tasikmalaya.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 flex-wrap shrink-0">
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-left">
                    <span class="text-xs font-semibold text-slate-500 uppercase block">Periode Aktif</span>
                    <span class="text-sm font-bold text-slate-900 font-mono">{{ \Carbon\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}</span>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-left">
                    <span class="text-xs font-semibold text-kp-blue-700 uppercase block">Total BP Cair</span>
                    <span class="text-sm font-bold text-kp-blue-700 font-mono tabular-nums">Rp {{ number_format($totalNominalCair, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- 2. 7 Menu Cetak Resmi -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">

            <!-- 1. Realisasi Anggaran Seluruh Bidang Priangan -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs hover:border-kp-blue-600 transition group flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 flex items-center justify-center font-bold text-sm font-mono border border-kp-blue-200">
                            01
                        </span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold">
                            Rekapitulasi 17 Bidang
                        </span>
                    </div>
                    <h2 class="text-base font-bold text-slate-900 group-hover:text-kp-blue-700 transition">
                        Realisasi Seluruh Bidang Priangan
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Laporan matriks plafon RAB, penyerapan anggaran, sisa dana, dan persentase untuk seluruh bidang kerja HU. Kabar Priangan.
                    </p>
                </div>
                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-mono font-semibold text-slate-500">Bulanan</span>
                    <a href="{{ route('keuangan.anggaran.cetak.seluruh-bidang') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition">
                        <span>Buka Laporan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <!-- 2. Realisasi Anggaran Per Bidang Priangan -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs hover:border-kp-blue-600 transition group flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 flex items-center justify-center font-bold text-sm font-mono border border-kp-blue-200">
                            02
                        </span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold">
                            Rincian Per Divisi
                        </span>
                    </div>
                    <h2 class="text-base font-bold text-slate-900 group-hover:text-kp-blue-700 transition">
                        Realisasi Per Bidang Priangan
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Detail pengeluaran dan rincian transaksi BP per divisi serta realisasi masing-masing akun perkiraan (COA).
                    </p>
                </div>
                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-mono font-semibold text-slate-500">Filter Bidang</span>
                    <a href="{{ route('keuangan.anggaran.cetak.per-bidang') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition">
                        <span>Buka Laporan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <!-- 3. Rekap BP Priangan Per Tanggal -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs hover:border-kp-blue-600 transition group flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 flex items-center justify-center font-bold text-sm font-mono border border-kp-blue-200">
                            03
                        </span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold">
                            Rentang Tanggal
                        </span>
                    </div>
                    <h2 class="text-base font-bold text-slate-900 group-hover:text-kp-blue-700 transition">
                        Rekap BP Priangan Per Tanggal
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Rekapitulasi bukti pengeluaran berdasarkan rentang tanggal penerbitan, status persetujuan, dan pencairan kasir.
                    </p>
                </div>
                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-mono font-semibold text-slate-500">Harian / Range</span>
                    <a href="{{ route('keuangan.anggaran.cetak.bp-tanggal') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition">
                        <span>Buka Laporan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <!-- 4. Rekap BP Priangan Per Bulan -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs hover:border-kp-blue-600 transition group flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 flex items-center justify-center font-bold text-sm font-mono border border-kp-blue-200">
                            04
                        </span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold">
                            Buku Bulanan
                        </span>
                    </div>
                    <h2 class="text-base font-bold text-slate-900 group-hover:text-kp-blue-700 transition">
                        Rekap BP Priangan Per Bulan
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Arsip komprehensif buku pengeluaran kas bulanan beserta register anggaran dan bukti nomor kas keluar (BKK).
                    </p>
                </div>
                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-mono font-semibold text-slate-500">Per Bulan</span>
                    <a href="{{ route('keuangan.anggaran.cetak.bp-bulan') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition">
                        <span>Buka Laporan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <!-- 5. Rekap Realisasi Anggaran Per Bidang (COA) -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs hover:border-kp-blue-600 transition group flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 flex items-center justify-center font-bold text-sm font-mono border border-kp-blue-200">
                            05
                        </span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold">
                            Bagan Akun COA
                        </span>
                    </div>
                    <h2 class="text-base font-bold text-slate-900 group-hover:text-kp-blue-700 transition">
                        Rekap Realisasi Per Akun (COA)
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Rekapitulasi akun buku besar akuntansi beban operasional seluruh bidang kerja HU. Kabar Priangan.
                    </p>
                </div>
                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-mono font-semibold text-slate-500">Klasifikasi COA</span>
                    <a href="{{ route('keuangan.anggaran.cetak.rekap-bidang-coa') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition">
                        <span>Buka Laporan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <!-- 6. Cetak Ulang BP Per Tanggal -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs hover:border-kp-blue-600 transition group flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 flex items-center justify-center font-bold text-sm font-mono border border-kp-blue-200">
                            06
                        </span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold">
                            Reprint Voucher
                        </span>
                    </div>
                    <h2 class="text-base font-bold text-slate-900 group-hover:text-kp-blue-700 transition">
                        Cetak Ulang BP Per Tanggal
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Cari cepat dokumen Bukti Pengeluaran berdasarkan tanggal untuk mencetak ulang Voucher Kasir / Lembar Pengajuan resmi.
                    </p>
                </div>
                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-mono font-semibold text-slate-500">Voucher Fisik</span>
                    <a href="{{ route('keuangan.anggaran.cetak.cetak-ulang-bp') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition">
                        <span>Buka Laporan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <!-- 7. Rekap Realisasi Anggaran Per Tahun (12 Bulan Komparasi) -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs hover:border-kp-blue-600 transition group flex flex-col justify-between md:col-span-2 lg:col-span-3">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2.5 mb-2">
                            <span class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 flex items-center justify-center font-bold text-sm font-mono border border-kp-blue-200">
                                07
                            </span>
                            <span class="px-2.5 py-0.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 text-xs font-semibold">
                                Matriks Tahunan (Januari - Desember)
                            </span>
                        </div>
                        <h2 class="text-base font-bold text-slate-900 group-hover:text-kp-blue-700 transition">
                            Rekap Realisasi Anggaran Per Tahun (12 Bulan Komparasi)
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-2xl leading-relaxed">
                            Matriks komparasi tahunan menyeluruh menampilkan penyerapan anggaran per bulan (Jan s.d Des) untuk seluruh bidang kerja HU. Kabar Priangan beserta grand total per bulan dan per tahun.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <a href="{{ route('keuangan.anggaran.cetak.tahunan') }}" class="inline-flex items-center gap-2 h-10 px-5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs transition">
                            <span>Buka Matriks Tahunan</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <!-- 3. Footer Identitas Surat Resmi -->
        <div class="p-4 rounded-xl bg-slate-800 text-white flex flex-col sm:flex-row items-center justify-between gap-3 text-xs sm:text-sm">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-white/15 flex items-center justify-center font-bold text-xs text-white shrink-0">
                    KP
                </div>
                <div>
                    <span class="font-bold text-white block">HU. Kabar Priangan Tasikmalaya</span>
                    <span class="text-slate-300 text-xs">Jl. Dindingari Raya No.12, Perum Bumi Resik Panglayungan, Tasikmalaya 46134 | Tlp. (0265)-335300</span>
                </div>
            </div>
            <div class="text-right shrink-0">
                <span class="text-sky-200 font-mono text-xs font-semibold">Standar Sistem DOS ANGGARAN.EXE</span>
            </div>
        </div>

    </div>
</x-app-layout>
