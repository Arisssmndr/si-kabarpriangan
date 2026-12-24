<x-app-layout>
    @php
        $tabMeta = [
            'kasir' => [
                'label'  => 'Kasir',
                'title'  => 'Pengaturan Cut-Off & Operasional Kasir',
                'desc'   => 'Pengaturan jam cut-off kas harian, modal awal shift, dan bank setoran utama (Mode Baca di Divisi Kasir).',
                'action' => route('accounting.pengaturan.tarif-kasir.update'),
            ],
            'sirkulasi' => [
                'label'  => 'Sirkulasi',
                'title'  => 'Tarif & Kebijakan Sirkulasi',
                'desc'   => 'Pengaturan tarif per eksemplar dan jam cut-off sirkulasi (Mode Baca di Divisi Sirkulasi).',
                'action' => route('accounting.pengaturan.tarif-sirkulasi.update'),
            ],
            'iklan' => [
                'label'  => 'Iklan',
                'title'  => 'Tarif, PPN, & Cut-Off Iklan',
                'desc'   => 'Pengaturan PPN, jam cut-off iklan, ketentuan iklan baris, dan tarif acuan media (Mode Baca di Divisi Iklan).',
                'action' => route('accounting.pengaturan.tarif-iklan.update'),
            ],
        ];
        $currentMeta = $tabMeta[$activeTab] ?? $tabMeta['sirkulasi'];
    @endphp

    <div class="space-y-5">

        <!-- Top Navbar Pengaturan Terpusat (Kasir | Sirkulasi | Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-2 shadow-xs flex flex-wrap items-center gap-1.5">
            @foreach($tabMeta as $tabKey => $meta)
                <a href="{{ route('accounting.pengaturan.tarif-sirkulasi', ['tab' => $tabKey]) }}"
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-lg text-xs sm:text-sm font-semibold transition {{ $activeTab === $tabKey ? 'bg-[#0E527B] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    <span>{{ $meta['label'] }}</span>
                </a>
            @endforeach
        </div>

        <form id="tarifDivisiForm" method="POST" action="{{ $currentMeta['action'] }}" class="space-y-5">
            @csrf

            <!-- Header Halaman (Palet 60-30-10) -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            {{ $currentMeta['title'] }}
                        </h1>
                        <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                            {{ $currentMeta['desc'] }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center flex-wrap gap-2.5 shrink-0">
                    @if($activeTab === 'sirkulasi')
                        <a href="{{ route('accounting.sirkulasi.koreksi') }}"
                           class="inline-flex items-center gap-1.5 h-11 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-2xs transition whitespace-nowrap">
                            Retur Sirkulasi (CN)
                        </a>
                    @elseif($activeTab === 'iklan')
                        <a href="{{ route('jenis-iklan.index') }}"
                           class="inline-flex items-center gap-1.5 h-11 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-2xs transition whitespace-nowrap">
                            Master Jenis Iklan
                        </a>
                    @endif

                    <button type="button" id="btnEditTarif" onclick="enterEditMode()"
                            class="inline-flex items-center gap-2 h-11 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Ubah Pengaturan</span>
                    </button>
                    <button type="button" id="btnCancelEdit" onclick="cancelEditMode()"
                            class="hidden inline-flex items-center gap-1.5 h-11 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                        Batal
                    </button>
                    <button type="button" id="btnSaveTarifHeader" onclick="openConfirmTarifModal()"
                            class="hidden inline-flex items-center gap-2 h-11 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Perubahan</span>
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
                    <strong class="font-semibold block">Periksa kembali input pengaturan:</strong>
                    <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($activeTab === 'kasir')
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h2 class="text-sm font-bold text-slate-900">Cut-Off &amp; Shift Kasir</h2>
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $kasirSettings['is_past_cutoff'] ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">
                                {{ $kasirSettings['is_past_cutoff'] ? 'Cut-Off Lewat' : 'Shift Aktif' }}
                            </span>
                        </div>
                        <div class="space-y-3.5">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Jam Cut-Off Tutup Kas Harian (WIB) <span class="text-rose-500">*</span>
                                </label>
                                <input type="time" name="kasir_jam_cutoff"
                                       value="{{ old('kasir_jam_cutoff', $kasirSettings['kasir_jam_cutoff']) }}" required
                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <p class="text-[11px] text-slate-500 mt-1.5">Batas jam operasional penerimaan kasir sebelum tutup kas harian (format 24 jam, misal 00:00 untuk jam 12 malam).</p>
                            </div>
                            <label class="flex items-center gap-2.5 pt-1 cursor-pointer">
                                <input type="hidden" name="kasir_wajib_tutup_shift" value="0">
                                <input type="checkbox" name="kasir_wajib_tutup_shift" value="1"
                                       {{ old('kasir_wajib_tutup_shift', $kasirSettings['kasir_wajib_tutup_shift']) ? 'checked' : '' }}
                                       class="w-4 h-4 rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-500">
                                <span class="text-xs sm:text-sm font-medium text-slate-700">Wajib tutup shift harian kasir sebelum penarikan kas Akuntansi</span>
                            </label>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h2 class="text-sm font-bold text-slate-900">Modal &amp; Bank Setoran</h2>
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">Treasury</span>
                        </div>
                        <div class="space-y-3.5">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Modal Awal Shift Default <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                    <input type="text" name="kasir_saldo_awal_default"
                                           value="{{ number_format((int) old('kasir_saldo_awal_default', $kasirSettings['kasir_saldo_awal_default']), 0, ',', '.') }}"
                                           onkeyup="formatTarifRp(this)" required
                                           class="w-full h-11 pl-10 pr-4 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-kp-blue-700 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Bank Setoran Utama <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="bank_utama_nama"
                                       value="{{ old('bank_utama_nama', $kasirSettings['bank_utama_nama']) }}" required
                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                            </div>
                        </div>
                    </div>
                </div>

            @elseif($activeTab === 'iklan')
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-stretch">
                    <!-- 1. Pajak & Cut-Off Iklan -->
                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h2 class="text-sm font-bold text-slate-900">Pajak &amp; Cut-Off Iklan</h2>
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $iklanSettings['is_past_cutoff'] ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">
                                {{ $iklanSettings['is_past_cutoff'] ? 'Cetak Tutup' : 'Cetak Buka' }}
                            </span>
                        </div>
                        <div class="space-y-3.5">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Pajak PPN (%) <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input type="number" step="0.1" min="0" max="100" name="ppn_persen"
                                           value="{{ old('ppn_persen', $iklanSettings['ppn_persen']) }}" required
                                           class="w-full h-11 px-3.5 pr-9 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs">
                                    <span class="absolute right-3.5 text-xs text-slate-400 font-semibold pointer-events-none">%</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Jam Cut-Off Iklan (WIB) <span class="text-rose-500">*</span>
                                </label>
                                <input type="time" name="jam_cutoff_iklan"
                                       value="{{ old('jam_cutoff_iklan', $iklanSettings['jam_cutoff_iklan']) }}" required
                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs">
                                <p class="text-[11px] text-slate-500 mt-1.5">Batas jam harian penerimaan order iklan &amp; penarikan Akuntansi (00:00 = jam 12 malam).</p>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Ketentuan Iklan Baris -->
                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h2 class="text-sm font-bold text-slate-900">Ketentuan Iklan Baris</h2>
                            <span class="text-xs font-semibold text-slate-600">Iklan Cetak</span>
                        </div>
                        <div class="space-y-3.5">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Minimal Baris <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input type="number" min="1" max="50" name="minimal_baris"
                                           value="{{ old('minimal_baris', $iklanSettings['minimal_baris']) }}" required
                                           class="w-full h-11 px-3.5 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs">
                                    <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">baris</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Batas Karakter per Baris <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input type="number" min="10" max="200" name="maksimal_karakter_per_baris"
                                           value="{{ old('maksimal_karakter_per_baris', $iklanSettings['maksimal_karakter_per_baris']) }}" required
                                           class="w-full h-11 px-3.5 pr-16 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs">
                                    <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">karakter</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Tarif Per Baris
                                </label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                    <input type="text" name="tarif_per_baris"
                                           value="{{ number_format((int) old('tarif_per_baris', $iklanSettings['tarif_per_baris']), 0, ',', '.') }}"
                                           onkeyup="formatTarifRp(this)"
                                           class="w-full h-11 pl-10 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-kp-blue-700 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs">
                                    <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">/ baris</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Tarif Acuan Display & Portal -->
                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h2 class="text-sm font-bold text-slate-900">Tarif Acuan Display &amp; Portal</h2>
                            <span class="text-xs font-semibold text-slate-600">Lintas Media</span>
                        </div>
                        <div class="space-y-3.5">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Display Hitam Putih (BW)</label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                    <input type="text" name="tarif_mmk_bw"
                                           value="{{ number_format((int) old('tarif_mmk_bw', $iklanSettings['tarif_mmk_bw']), 0, ',', '.') }}"
                                           onkeyup="formatTarifRp(this)"
                                           class="w-full h-11 pl-10 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs">
                                    <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">/ mmk</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Display Berwarna (FC)</label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                    <input type="text" name="tarif_mmk_fc"
                                           value="{{ number_format((int) old('tarif_mmk_fc', $iklanSettings['tarif_mmk_fc']), 0, ',', '.') }}"
                                           onkeyup="formatTarifRp(this)"
                                           class="w-full h-11 pl-10 pr-14 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs">
                                    <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">/ mmk</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Publikasi Portal Berita</label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-xs text-slate-400 font-mono pointer-events-none">Rp</span>
                                    <input type="text" name="tarif_portal_berita"
                                           value="{{ number_format((int) old('tarif_portal_berita', $iklanSettings['tarif_portal_berita']), 0, ',', '.') }}"
                                           onkeyup="formatTarifRp(this)"
                                           class="w-full h-11 pl-10 pr-16 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs">
                                    <span class="absolute right-3.5 text-xs text-slate-400 pointer-events-none">/ portal</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            @else
                <!-- 2 Kartu Pengaturan Sirkulasi (60-30-10) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">

                    <!-- 1. Tarif Harga Koran Per Eksemplar -->
                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h2 class="text-sm font-bold text-slate-900">Tarif Per Eksemplar</h2>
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
                        </div>
                    </div>

                    <!-- 2. Operasional & Cut-Off -->
                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h2 class="text-sm font-bold text-slate-900">Operasional &amp; Cut-Off</h2>
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $isPastCutoff ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">
                                {{ $isPastCutoff ? 'Cut-Off Lewat' : 'Bisa Input' }}
                            </span>
                        </div>

                        <div class="space-y-3.5">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Jam Cut-Off Harian (WIB) <span class="text-rose-500">*</span>
                                </label>
                                <input type="time" name="sirkulasi_jam_cutoff"
                                       value="{{ old('sirkulasi_jam_cutoff', $settings['jam_cutoff']) }}" required
                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <p class="text-[11px] text-slate-500 mt-1.5">Bebas atur jam berapa saja (format 24 jam, misal 00:00 untuk jam 12 malam / akhir hari).</p>
                            </div>
                        </div>
                    </div>

                </div>
            @endif
        </form>

        <!-- Modal Konfirmasi Simpan -->
        <div id="confirmTarifModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-slate-900">Konfirmasi Simpan Pengaturan</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Apakah Anda yakin ingin menyimpan perubahan pengaturan <strong>{{ $currentMeta['label'] }}</strong> ini? Perubahan akan langsung berlaku di seluruh modul terkait.
                    </p>
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeConfirmTarifModal()"
                            class="h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" onclick="submitTarifForm()"
                            class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer">
                        Ya, Simpan
                    </button>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        const tarifForm = document.getElementById('tarifDivisiForm');
        const tarifInputs = tarifForm ? Array.from(tarifForm.querySelectorAll('input:not([type="hidden"])')) : [];
        const initialTarifValues = {};
        let isEditMode = @json($errors->any());

        tarifInputs.forEach(input => {
            initialTarifValues[input.name] = input.type === 'checkbox' ? input.checked : input.value;
            input.addEventListener('input', checkTarifDirty);
            input.addEventListener('change', checkTarifDirty);
        });

        function applyEditState() {
            const btnEdit = document.getElementById('btnEditTarif');
            const btnCancel = document.getElementById('btnCancelEdit');

            tarifInputs.forEach(input => {
                input.disabled = !isEditMode;
                if (input.type === 'checkbox') {
                    return;
                }
                if (isEditMode) {
                    input.classList.remove('bg-slate-50', 'cursor-not-allowed', 'opacity-80');
                    input.classList.add('bg-white');
                } else {
                    input.classList.remove('bg-white');
                    input.classList.add('bg-slate-50', 'cursor-not-allowed', 'opacity-80');
                }
            });

            if (isEditMode) {
                btnEdit?.classList.add('hidden');
                btnCancel?.classList.remove('hidden');
            } else {
                btnEdit?.classList.remove('hidden');
                btnCancel?.classList.add('hidden');
            }

            checkTarifDirty();
        }

        function enterEditMode() {
            isEditMode = true;
            applyEditState();
        }

        function cancelEditMode() {
            tarifInputs.forEach(input => {
                if (Object.prototype.hasOwnProperty.call(initialTarifValues, input.name)) {
                    if (input.type === 'checkbox') {
                        input.checked = initialTarifValues[input.name];
                    } else {
                        input.value = initialTarifValues[input.name];
                    }
                }
            });
            isEditMode = false;
            applyEditState();
        }

        function checkTarifDirty() {
            const hasChanges = isEditMode && tarifInputs.some(input => {
                const cur = input.type === 'checkbox' ? input.checked : input.value;
                return cur !== initialTarifValues[input.name];
            });
            const btnSaveHeader = document.getElementById('btnSaveTarifHeader');

            if (hasChanges) {
                btnSaveHeader?.classList.remove('hidden');
            } else {
                btnSaveHeader?.classList.add('hidden');
            }
        }

        function openConfirmTarifModal() {
            const modal = document.getElementById('confirmTarifModal');
            modal?.classList.remove('hidden');
            modal?.classList.add('flex');
        }

        function closeConfirmTarifModal() {
            const modal = document.getElementById('confirmTarifModal');
            modal?.classList.add('hidden');
            modal?.classList.remove('flex');
        }

        function submitTarifForm() {
            tarifInputs.forEach(input => input.disabled = false);
            tarifForm?.submit();
        }

        function formatTarifRp(el) {
            const raw = (el.value || '').replace(/[^0-9]/g, '');
            el.value = raw ? new Intl.NumberFormat('id-ID').format(parseInt(raw, 10)) : '0';
            checkTarifDirty();
        }

        document.addEventListener('DOMContentLoaded', applyEditState);
    </script>
    @endpush
</x-app-layout>
