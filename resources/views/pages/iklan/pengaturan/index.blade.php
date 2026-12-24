<x-app-layout>
    @php
        $totalPaketAktif = ($paketSummary['koran'] ?? 0) + ($paketSummary['online'] ?? 0) + ($paketSummary['tv'] ?? 0);
    @endphp

    <div class="space-y-5 max-w-7xl mx-auto">

        <!-- Ringkasan Pengaturan Terpadu (Mode Baca / View-Only untuk Divisi Iklan) -->
        <div class="space-y-5">

            <!-- Header Halaman Modern 60-30-10 -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-10 w-auto object-contain shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                                Pengaturan Iklan
                            </h1>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                Mode Baca (View-Only)
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $settings['is_past_cutoff'] ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">
                                {{ $settings['is_past_cutoff'] ? 'Cetak Tutup' : 'Cetak Buka' }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 truncate">
                            Parameter pajak PPN, jam cut-off operasional, dan batas cetak iklan.
                        </p>
                    </div>
                </div>

                <div class="flex items-center flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('jenis-iklan.index') }}"
                       class="inline-flex items-center gap-2 h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                        </svg>
                        <span>Master Jenis Iklan</span>
                        <span class="px-2 py-0.5 rounded-md text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            {{ $totalPaketAktif }}
                        </span>
                    </a>
                </div>
            </div>

            <div class="p-3.5 bg-kp-blue-50/70 border border-kp-blue-200 text-kp-blue-900 rounded-xl text-xs sm:text-sm flex items-center gap-2 shadow-2xs">
                <span><strong>Mode Baca Divisi Iklan:</strong> Pengaturan tarif iklan, PPN, minimal baris, batas karakter, dan jam cut-off dikelola terpusat oleh Divisi Akuntansi melalui menu <em>Tarif &amp; Cut-Off Divisi</em>.</span>
            </div>

            @if(session('error'))
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs sm:text-sm font-medium flex items-center gap-2.5 shadow-2xs">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- Pesan Notifikasi Sukses / Gagal -->
            @if(session('success'))
                <div class="p-4 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-900 rounded-xl text-xs sm:text-sm font-medium flex items-center gap-2.5 shadow-2xs">
                    <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (($errors ?? null)?->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs sm:text-sm font-medium shadow-2xs space-y-1">
                    <strong class="font-semibold block">Terdapat kesalahan pengisian data:</strong>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- 3 Kolom Kartu Pengaturan Bersih & Terstruktur -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-stretch">

                <!-- 1. Pajak & Operasional -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col justify-between space-y-5">
                    <div>
                        <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Pajak &amp; Operasional</h2>
                            <span class="text-xs font-semibold text-slate-600">Sistem</span>
                        </div>

                        <div class="space-y-4 pt-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Pajak PPN <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input type="number" step="0.1" min="0" max="100"
                                           value="{{ $settings['ppn_persen'] }}" disabled readonly
                                           class="w-full h-10 px-3.5 pr-9 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold font-mono text-slate-700 cursor-not-allowed">
                                    <span class="absolute right-3.5 text-xs text-slate-400 font-semibold pointer-events-none">%</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Jam Cut-Off Iklan (WIB) <span class="text-rose-500">*</span>
                                </label>
                                <input type="time"
                                       value="{{ $settings['jam_cutoff_iklan'] }}" disabled readonly
                                       class="w-full h-10 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold font-mono text-slate-700 cursor-not-allowed">
                                <p class="text-[11px] text-slate-500 mt-1.5">Batas jam harian penerimaan order &amp; penarikan Akuntansi (bebas atur format 24 jam, misal 00:00 untuk jam 12 malam).</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Ketentuan Iklan Baris -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col justify-between space-y-5">
                    <div>
                        <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Ketentuan Iklan Baris</h2>
                            <span class="text-xs font-semibold text-slate-600">Iklan Cetak</span>
                        </div>

                        <div class="space-y-4 pt-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Minimal Baris <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input type="number" min="1" max="50"
                                           value="{{ $settings['minimal_baris'] }}" disabled readonly
                                           class="w-full h-10 px-3.5 pr-14 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold font-mono text-slate-700 cursor-not-allowed">
                                    <span class="absolute right-3.5 text-xs text-slate-400 font-normal pointer-events-none">baris</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Batas Karakter per Baris <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input type="number" min="10" max="200"
                                           value="{{ $settings['maksimal_karakter_per_baris'] }}" disabled readonly
                                           class="w-full h-10 px-3.5 pr-16 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold font-mono text-slate-700 cursor-not-allowed">
                                    <span class="absolute right-3.5 text-xs text-slate-400 font-normal pointer-events-none">karakter</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Shortcut Kelola Tarif Baris di Master -->
                    <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-slate-800 block">Tarif &amp; Paket Baris</span>
                            <span class="text-[11px] text-slate-500 block truncate">Dikelola di Master Jenis Iklan</span>
                        </div>
                        <a href="{{ route('jenis-iklan.index') }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-semibold rounded-lg transition shrink-0">
                            <span>Kelola</span>
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- 3. Tarif Acuan Display & Portal -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col justify-between space-y-5">
                    <div>
                        <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Tarif Acuan Display &amp; Portal</h2>
                            <span class="text-xs font-semibold text-slate-600">Lintas Media</span>
                        </div>

                        <div class="space-y-4 pt-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Display Hitam Putih (BW)
                                </label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                    <input type="text"
                                           value="{{ number_format((int) $settings['tarif_mmk_bw'], 0, ',', '.') }}"
                                           disabled readonly
                                           class="w-full h-10 pl-9 pr-14 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold font-mono text-slate-700 cursor-not-allowed">
                                    <span class="absolute right-3.5 text-xs text-slate-400 font-normal pointer-events-none">/ mmk</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Display Berwarna (FC)
                                </label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                    <input type="text"
                                           value="{{ number_format((int) $settings['tarif_mmk_fc'], 0, ',', '.') }}"
                                           disabled readonly
                                           class="w-full h-10 pl-9 pr-14 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold font-mono text-slate-700 cursor-not-allowed">
                                    <span class="absolute right-3.5 text-xs text-slate-400 font-normal pointer-events-none">/ mmk</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Publikasi Portal Berita
                                </label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                    <input type="text"
                                           value="{{ number_format((int) $settings['tarif_portal_berita'], 0, ',', '.') }}"
                                           disabled readonly
                                           class="w-full h-10 pl-9 pr-16 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold font-mono text-slate-700 cursor-not-allowed">
                                    <span class="absolute right-3.5 text-xs text-slate-400 font-normal pointer-events-none">/ portal</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>
</x-app-layout>