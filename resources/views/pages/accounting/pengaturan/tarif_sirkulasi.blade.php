<x-app-layout>
    <div class="space-y-5">

        <form method="POST" action="{{ route('accounting.pengaturan.tarif-sirkulasi.update') }}" class="space-y-5">
            @csrf

            <!-- Header Halaman (Palet 60-30-10) -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                                Tarif Harga &amp; Kebijakan Sirkulasi
                            </h1>
                            <span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                Otoritas Akuntansi
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                            Konfigurasi harga per eksemplar (Langganan &amp; Eceran) untuk Faktur, Hitung Penjualan, dan Retur CN-SIR (Sirkulasi hanya Mode Baca).
                        </p>
                    </div>
                </div>

                <div class="flex items-center flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('accounting.sirkulasi.koreksi') }}"
                       class="inline-flex items-center gap-1.5 h-11 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-2xs transition whitespace-nowrap">
                        Retur Sirkulasi (CN)
                    </a>
                    <button type="submit"
                            class="inline-flex items-center gap-2 h-11 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Tarif Sirkulasi</span>
                    </button>
                </div>
            </div>

            @if(session('success'))
                <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-800 rounded-xl text-sm font-semibold flex items-center gap-2 shadow-2xs">
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm font-medium shadow-2xs space-y-1">
                    <strong class="font-semibold block">Periksa kembali input tarif:</strong>
                    <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Info Kebijakan PSAK / Kabar Priangan -->
            <div class="bg-kp-blue-50/70 border border-kp-blue-200 rounded-xl p-4 text-xs sm:text-sm text-kp-blue-900 leading-relaxed">
                <strong>Aturan Pengakuan Nilai Sirkulasi Kabar Priangan:</strong> Hanya koran berstatus <strong>Langganan</strong> dan <strong>Eceran / Konsinyasi</strong> yang dihitung nilai tagihan dan nilai retur Nota Kredit (CN-SIR) berdasarkan tarif aktif di halaman ini. Jatah <strong>Insidentil</strong>, <strong>Perkenalan</strong>, dan <strong>Gratis</strong> diklasifikasikan non-komersial (bernilai <strong>Rp 0</strong>) agar pencatatan omset dan GL akurat.
            </div>

            <!-- 3 Kartu Pengaturan (60-30-10) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

                <!-- 1. Tarif Harga Koran Per Eksemplar -->
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-sm font-bold text-slate-900">1. Tarif Harga Per Eksemplar</h2>
                        <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">Aktif</span>
                    </div>

                    <div class="space-y-3.5">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Harga Langganan <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                <input type="text" name="sirkulasi_harga_langganan"
                                       value="{{ number_format((int) old('sirkulasi_harga_langganan', $settings['harga_langganan']), 0, ',', '.') }}"
                                       onkeyup="formatTarifRp(this)" required
                                       class="w-full h-11 pl-10 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-kp-blue-700 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">/ eks</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Harga Eceran / Konsinyasi <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                <input type="text" name="sirkulasi_harga_eceran"
                                       value="{{ number_format((int) old('sirkulasi_harga_eceran', $settings['harga_eceran']), 0, ',', '.') }}"
                                       onkeyup="formatTarifRp(this)" required
                                       class="w-full h-11 pl-10 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-kp-blue-700 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">/ eks</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Harga Agen Besar (Kat. 11) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                <input type="text" name="sirkulasi_harga_agen_besar"
                                       value="{{ number_format((int) old('sirkulasi_harga_agen_besar', $settings['harga_agen_besar']), 0, ',', '.') }}"
                                       onkeyup="formatTarifRp(this)" required
                                       class="w-full h-11 pl-10 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">/ eks</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                HET Cover <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                <input type="text" name="sirkulasi_harga_cover_het"
                                       value="{{ number_format((int) old('sirkulasi_harga_cover_het', $settings['harga_cover_het']), 0, ',', '.') }}"
                                       onkeyup="formatTarifRp(this)" required
                                       class="w-full h-11 pl-10 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">/ eks</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Operasional, Retur & Cut-Off -->
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-sm font-bold text-slate-900">2. Operasional &amp; Retur</h2>
                        <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $isPastCutoff ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">
                            {{ $isPastCutoff ? 'Cut-Off Lewat' : 'Bisa Input' }}
                        </span>
                    </div>

                    <div class="space-y-3.5">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Jam Cut-Off Harian <span class="text-rose-500">*</span>
                            </label>
                            <input type="time" name="sirkulasi_jam_cutoff"
                                   value="{{ old('sirkulasi_jam_cutoff', $settings['jam_cutoff']) }}" required
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Isi per Ikat (Bendel) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <input type="number" min="10" max="500" name="sirkulasi_isi_bendel"
                                       value="{{ old('sirkulasi_isi_bendel', $settings['isi_bendel']) }}" required
                                       class="w-full h-11 px-3.5 pr-20 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">eks / ikat</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Batas Toleransi Retur (%) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <input type="number" step="0.5" min="0" max="100" name="sirkulasi_batas_retur_persen"
                                       value="{{ old('sirkulasi_batas_retur_persen', $settings['batas_retur_persen']) }}" required
                                       class="w-full h-11 px-3.5 pr-9 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Rasio Default Oplah -->
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-sm font-bold text-slate-900">3. Rasio Default Oplah</h2>
                        <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">Total 100%</span>
                    </div>

                    <div class="space-y-3.5">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Langganan (%) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" step="1" min="0" max="100" name="sirkulasi_rasio_langganan"
                                   value="{{ old('sirkulasi_rasio_langganan', $settings['rasio_langganan']) }}" required
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Eceran / Konsinyasi (%) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" step="1" min="0" max="100" name="sirkulasi_rasio_konsinyasi"
                                   value="{{ old('sirkulasi_rasio_konsinyasi', $settings['rasio_konsinyasi']) }}" required
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-kp-blue-700 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Gratis / Insidentil / Perkenalan (%) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" step="1" min="0" max="100" name="sirkulasi_rasio_gratis"
                                   value="{{ old('sirkulasi_rasio_gratis', $settings['rasio_gratis']) }}" required
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between gap-3">
                <span class="text-xs sm:text-sm text-slate-500">
                    Perubahan tarif otomatis tersinkron ke Hitung Penjualan Sirkulasi, Faktur Bulanan, Retur CN-SIR, dan tampilan baca Divisi Sirkulasi.
                </span>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 h-11 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer shrink-0">
                    <span>Simpan Tarif Sirkulasi</span>
                </button>
            </div>
        </form>

    </div>

    @push('scripts')
    <script>
        function formatTarifRp(el) {
            const raw = (el.value || '').replace(/[^0-9]/g, '');
            el.value = raw ? new Intl.NumberFormat('id-ID').format(parseInt(raw, 10)) : '0';
        }
    </script>
    @endpush
</x-app-layout>
