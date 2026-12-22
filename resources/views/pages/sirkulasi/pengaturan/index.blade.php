<x-app-layout>
    <div class="space-y-5">

        @php $readOnlyTarif = empty($canManageTarif); @endphp
        <form method="POST" action="{{ route('sirkulasi.pengaturan.update') }}" class="space-y-5">
            @csrf

            <!-- Header Halaman -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                                Tarif &amp; Pengaturan Sirkulasi
                            </h1>
                            @if($readOnlyTarif)
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-slate-100 text-slate-700 border border-slate-300">
                                    Mode Baca (View-Only)
                                </span>
                            @endif
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5 truncate max-w-xl" title="Pengaturan tarif harga koran, operasional distribusi, dan jam cut-off harian.">
                            Pengaturan tarif harga koran, operasional distribusi, dan jam cut-off harian.
                        </p>
                    </div>
                </div>

                <div class="flex items-center flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('sirkulasi.jatah.edit') }}"
                       class="inline-flex items-center gap-1.5 h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition whitespace-nowrap">
                        Input Oplah Harian
                    </a>
                    @if(!$readOnlyTarif)
                        <button type="submit"
                                class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan Pengaturan</span>
                        </button>
                    @endif
                </div>
            </div>

            @if($readOnlyTarif)
                <div class="p-3.5 bg-kp-blue-50/70 border border-kp-blue-200 text-kp-blue-900 rounded-xl text-xs sm:text-sm flex items-center gap-2 shadow-2xs">
                    <span><strong>Mode Baca Divisi Sirkulasi:</strong> Pengaturan harga per eksemplar (Langganan &amp; Eceran) dan jam cut-off dikelola terpusat oleh Divisi Akuntansi melalui menu <em>Tarif Sirkulasi</em>.</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs sm:text-sm font-semibold flex items-center gap-2 shadow-2xs">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('success'))
                <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 rounded-xl text-xs sm:text-sm font-semibold flex items-center gap-2 shadow-2xs">
                    <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(($errors ?? null)?->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs sm:text-sm font-medium shadow-2xs space-y-1">
                    <strong class="font-semibold block">Terdapat data yang belum sesuai:</strong>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- 2 Kartu Pengaturan Bersih & Simpel (60-30-10) -->
            <fieldset {{ $readOnlyTarif ? 'disabled' : '' }} class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">

                <!-- 1. Tarif Koran -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-sm font-bold text-slate-900">Tarif Koran</h2>
                        <span class="inline-block px-2 py-0.5 rounded-md text-[11px] font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            Aktif
                        </span>
                    </div>

                    <div class="space-y-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Harga Eceran <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                <input type="text" name="sirkulasi_harga_eceran"
                                       value="{{ number_format((int) old('sirkulasi_harga_eceran', $settings['harga_eceran']), 0, ',', '.') }}"
                                       onkeyup="formatRupiahSirkulasi(this)" required
                                       class="w-full h-10 pl-9 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-kp-blue-700 focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-500/20 transition shadow-2xs">
                                <span class="absolute right-3.5 text-xs text-slate-400 font-normal pointer-events-none">/ eks</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Harga Langganan <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                <input type="text" name="sirkulasi_harga_langganan"
                                       value="{{ number_format((int) old('sirkulasi_harga_langganan', $settings['harga_langganan']), 0, ',', '.') }}"
                                       onkeyup="formatRupiahSirkulasi(this)" required
                                       class="w-full h-10 pl-9 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-500/20 transition shadow-2xs">
                                <span class="absolute right-3.5 text-xs text-slate-400 font-normal pointer-events-none">/ eks</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Operasional & Cut-Off -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-sm font-bold text-slate-900">Operasional &amp; Cut-Off</h2>
                        <span class="inline-block px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $isPastCutoff ? 'bg-slate-100 text-slate-600 border border-slate-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                            {{ $isPastCutoff ? 'Cut-Off Selesai' : 'Bisa Input' }}
                        </span>
                    </div>

                    <div class="space-y-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jam Cut-Off Harian (WIB) <span class="text-rose-500">*</span>
                            </label>
                            <input type="time"
                                   name="sirkulasi_jam_cutoff"
                                   value="{{ old('sirkulasi_jam_cutoff', $settings['jam_cutoff']) }}" required
                                   class="w-full h-10 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-500/20 transition shadow-2xs">
                            <p class="text-[11px] text-slate-500 mt-1.5">Bebas atur jam berapa saja (format 24 jam, misal 00:00 untuk jam 12 malam / akhir hari).</p>
                        </div>
                    </div>
                </div>

            </fieldset>

            @if(!$readOnlyTarif)
                <!-- Footer Simpan -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between gap-3">
                    <span class="text-xs text-slate-500">
                        Perubahan langsung berlaku untuk seluruh operasional sirkulasi.
                    </span>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer shrink-0">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Pengaturan</span>
                    </button>
                </div>
            @endif

        </form>

    </div>

    @push('scripts')
    <script>
        function formatRupiahSirkulasi(el) {
            const raw = (el.value || '').replace(/[^0-9]/g, '');
            el.value = raw ? new Intl.NumberFormat('id-ID').format(parseInt(raw, 10)) : '0';
        }
    </script>
    @endpush
</x-app-layout>
