<x-app-layout>
    <div class="space-y-5">

        <form id="tarifSirkulasiForm" method="POST" action="{{ route('accounting.pengaturan.tarif-sirkulasi.update') }}">
            @csrf

            <!-- Header Halaman (Palet 60-30-10) -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Tarif &amp; Kebijakan Sirkulasi
                        </h1>
                        <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                            Pengaturan tarif per eksemplar, cut-off, dan rasio oplah sirkulasi.
                        </p>
                    </div>
                </div>

                <div class="flex items-center flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('accounting.sirkulasi.koreksi') }}"
                       class="inline-flex items-center gap-1.5 h-11 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl shadow-2xs transition whitespace-nowrap">
                        Retur Sirkulasi (CN)
                    </a>
                    <button type="button" id="btnEditTarif" onclick="enterEditMode()"
                            class="inline-flex items-center gap-2 h-11 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Ubah Tarif</span>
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
                    <strong class="font-semibold block">Periksa kembali input tarif:</strong>
                    <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- 3 Kartu Pengaturan (60-30-10) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mt-5 items-start">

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
                        <h2 class="text-sm font-bold text-slate-900">Operasional &amp; Retur</h2>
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
                        <h2 class="text-sm font-bold text-slate-900">Rasio Default Oplah</h2>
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
        </form>

        <!-- Modal Konfirmasi Simpan -->
        <div id="confirmTarifModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-slate-900">Konfirmasi Simpan Tarif</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Apakah Anda yakin ingin menyimpan perubahan tarif &amp; kebijakan sirkulasi ini? Perubahan akan langsung berlaku untuk perhitungan penjualan, faktur bulanan, dan retur CN-SIR.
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
        const tarifForm = document.getElementById('tarifSirkulasiForm');
        const tarifInputs = tarifForm ? Array.from(tarifForm.querySelectorAll('input:not([type="hidden"])')) : [];
        const initialTarifValues = {};
        let isEditMode = @json($errors->any());

        tarifInputs.forEach(input => {
            initialTarifValues[input.name] = input.value;
            input.addEventListener('input', checkTarifDirty);
            input.addEventListener('change', checkTarifDirty);
        });

        function applyEditState() {
            const btnEdit = document.getElementById('btnEditTarif');
            const btnCancel = document.getElementById('btnCancelEdit');

            tarifInputs.forEach(input => {
                input.disabled = !isEditMode;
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
                    input.value = initialTarifValues[input.name];
                }
            });
            isEditMode = false;
            applyEditState();
        }

        function checkTarifDirty() {
            const hasChanges = isEditMode && tarifInputs.some(input => input.value !== initialTarifValues[input.name]);
            const btnSaveHeader = document.getElementById('btnSaveTarifHeader');
            const btnSaveFooter = document.getElementById('btnSaveTarifFooter');

            if (hasChanges) {
                btnSaveHeader?.classList.remove('hidden');
                btnSaveFooter?.classList.remove('hidden');
            } else {
                btnSaveHeader?.classList.add('hidden');
                btnSaveFooter?.classList.add('hidden');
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
