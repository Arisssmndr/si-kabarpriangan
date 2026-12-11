<x-app-layout>
    @push('styles')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            .num,
            .font-mono-num {
                font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                font-variant-numeric: tabular-nums;
            }
        </style>
    @endpush

    <script>
    function kasirSirkulasiApp() {
        return {
            showSetorModal: false,
            showBskModal: false,
            showRejectBskModal: false,
            showScanModal: false,
            showCetakModal: false,
            isLoadingTable: false,
            isSubmitting: false,
            riwayatFilter: 'semua',

            // Antrean Hasil Scan BSK Inkaso (Scan dulu semua -> Cek & Analisis -> Approve di halaman)
            scannedQueue: @json($scannedPendingBsk ?? []),
            selectedBskIds: @json(collect($scannedPendingBsk ?? [])->pluck('id')->values()),
            batchConfirmChecked: false,
            batchCatatanKasir: 'Fisik uang seluruh BSK hasil scan cocok dan telah diverifikasi oleh Kasir.',
            scanToast: '',
            scanToastType: 'success',
            rejectBskData: { id: null, noBsk: '', customer: '' },

            // State Lookup Manual berdasarkan Kode Agen
            manualKodeAgen: '',
            isLookingUpAgen: false,
            lookupError: '',
            agenCandidates: [],
            lookupDebounceTimer: null,
            lookupAbortController: null,

            // State Scanner Barcode/QR
            scanInput: '',
            isScanning: false,
            scanError: '',
            scanErrorTitle: '',
            setoranFilter: 'semua',
            ...(window.createQrCameraScannerMixin ? window.createQrCameraScannerMixin({
                readerId: 'reader-camera-sirkulasi',
                tempReaderId: 'temp-reader-sirkulasi',
                manualInputLabel: 'Kode Agen / No. BSK',
            }) : {}),
            autoProcess: false,
            isAutoSubmitting: false,
            autoSubmitInfo: { agen: '', kode: '', nominal: 0 },

            // State Modal BSK Inkaso
            bskModalData: {
                id: null,
                noBsk: '',
                petugas: '',
                noFaktur: '',
                kodeAgen: '',
                wilayah: '',
                kategori: 'sirkulasi',
                customer: '',
                nominal: 0,
                keterangan: '',
                metode: '',
                sisaPiutang: 0,
            },

            activeAgen: {
                id: null,
                kode: '',
                nama: '',
                kategoriLabel: '',
                ruteKode: '',
                wilayah: '',
                piutang: 0,
                bulan: '{{ $periodeLabel }}',
                nominal: '',
                metode: 'tunai',
                bankTujuan: 'Bank BJB Sirkulasi',
                noRef: '',
                penagih: '{{ Auth::user()->name }}',
                keterangan: '',
                no_faktur: '',
                pendingUnpulledTotal: 0,
                pendingUnpulledCount: 0,
                nextPembayaranKe: 1,
                riwayatTerakhir: [],
            },

            init() {
                window.addEventListener('open-cetak-modal', () => {
                    this.showCetakModal = true;
                });

                // Shortcut global (F2 kamera) & listener scanner barcode fisik (USB/Bluetooth)
                let barcodeBuffer = '';
                let lastKeyTime = 0;
                window.addEventListener('keydown', (e) => {
                    if (e.key === 'F2') {
                        e.preventDefault();
                        if (this.showScanModal) {
                            if (this.cameraActive) {
                                this.closeScanModal();
                            } else {
                                this.startCamera();
                            }
                        } else {
                            this.showSetorModal = false;
                            this.showBskModal = false;
                            this.openScanModal(true);
                        }
                        return;
                    }
                    if (e.key === 'Escape') {
                        if (this.showScanModal) {
                            e.preventDefault();
                            this.closeScanModal();
                            return;
                        }
                        if (this.showBskModal) {
                            e.preventDefault();
                            this.showBskModal = false;
                            return;
                        }
                        if (this.showSetorModal) {
                            e.preventDefault();
                            this.closeSetorModal();
                            return;
                        }
                    }

                    const tag = (e.target.tagName || '').toLowerCase();
                    const isBarcodeField = e.target.getAttribute('x-ref') === 'barcodeInput' || e.target.name === 'scanInput';
                    if (!isBarcodeField && (tag === 'input' || tag === 'textarea' || tag === 'select')) {
                        return;
                    }

                    const now = Date.now();
                    if (now - lastKeyTime > 150) {
                        barcodeBuffer = '';
                    }
                    lastKeyTime = now;

                    if (e.key === 'Enter') {
                        if (barcodeBuffer.trim().length >= 3) {
                            e.preventDefault();
                            const code = barcodeBuffer.trim();
                            barcodeBuffer = '';
                            this.processBarcode(code);
                        }
                    } else if (e.key.length === 1) {
                        barcodeBuffer += e.key;
                    }
                });
            },

            resetActiveAgen() {
                this.activeAgen = {
                    id: null,
                    kode: '',
                    nama: '',
                    kategoriLabel: '',
                    ruteKode: '',
                    wilayah: '',
                    piutang: 0,
                    bulan: '{{ $periodeLabel }}',
                    nominal: '',
                    metode: 'tunai',
                    bankTujuan: 'Bank BJB Sirkulasi',
                    noRef: '',
                    penagih: '{{ Auth::user()->name }}',
                    keterangan: '',
                    no_faktur: '',
                    pendingUnpulledTotal: 0,
                    pendingUnpulledCount: 0,
                    nextPembayaranKe: 1,
                    riwayatTerakhir: [],
                };
            },

            openManualModal() {
                this.resetActiveAgen();
                this.manualKodeAgen = '';
                this.lookupError = '';
                this.agenCandidates = [];
                this.isLookingUpAgen = false;
                this.showSetorModal = true;
                this.$nextTick(() => {
                    if (this.$refs.manualKodeInput) {
                        this.$refs.manualKodeInput.focus();
                    }
                });
            },

            closeSetorModal() {
                this.showSetorModal = false;
                this.lookupError = '';
                this.agenCandidates = [];
            },

            applyMatchedAgen(d, prefillNominal = false) {
                const piutang = Number(d.saldo_piutang) || 0;
                this.manualKodeAgen = d.kode_agen || this.manualKodeAgen;
                this.agenCandidates = [];
                this.lookupError = '';
                this.activeAgen = {
                    id: d.id,
                    kode: d.kode_agen,
                    nama: d.nama_agen,
                    kategoriLabel: d.kategori_label || 'Agen Sirkulasi',
                    ruteKode: d.rute_kode || 'R-01',
                    wilayah: d.wilayah || '-',
                    piutang: piutang,
                    bulan: d.bulan || '{{ $periodeLabel }}',
                    nominal: prefillNominal && piutang > 0 ? piutang : '',
                    metode: 'tunai',
                    bankTujuan: 'Bank BJB Sirkulasi',
                    noRef: '',
                    penagih: '{{ Auth::user()->name }}',
                    keterangan: d.default_keterangan || (`Setoran koran ${d.nama_agen} (${d.kode_agen}) Periode ${d.bulan || '{{ $periodeLabel }}'}` + (d.no_faktur ? ` [Faktur: ${d.no_faktur}]` : '')),
                    no_faktur: d.no_faktur || '',
                    pendingUnpulledTotal: Number(d.pending_unpulled_total) || 0,
                    pendingUnpulledCount: Number(d.pending_unpulled_count) || 0,
                    nextPembayaranKe: Number(d.next_pembayaran_ke) || 1,
                    riwayatTerakhir: Array.isArray(d.riwayat_terakhir) ? d.riwayat_terakhir : [],
                };
            },

            onManualKodeInput() {
                clearTimeout(this.lookupDebounceTimer);
                const code = (this.manualKodeAgen || '').trim();
                this.lookupError = '';

                if (this.activeAgen.id && this.activeAgen.kode.toLowerCase() !== code.toLowerCase()) {
                    this.resetActiveAgen();
                }

                if (code.length < 3) {
                    this.agenCandidates = [];
                    return;
                }

                this.lookupDebounceTimer = setTimeout(() => {
                    this.lookupAgenManual(code, false);
                }, 320);
            },

            async lookupAgenManual(overrideCode = null, focusNominal = true) {
                const code = (overrideCode !== null ? overrideCode : this.manualKodeAgen || '').trim();
                if (!code) {
                    this.lookupError = 'Masukkan kode agen terlebih dahulu.';
                    this.resetActiveAgen();
                    this.agenCandidates = [];
                    return;
                }

                if (this.lookupAbortController) {
                    this.lookupAbortController.abort();
                }
                this.lookupAbortController = new AbortController();

                this.isLookingUpAgen = true;
                this.lookupError = '';
                this.agenCandidates = [];

                try {
                    const url = `{{ route('kasir.api.scan-sirkulasi') }}?barcode=${encodeURIComponent(code)}&mode=manual&periode={{ $bulanPilihan }}`;
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                        signal: this.lookupAbortController.signal,
                    });
                    const json = await res.json();

                    if (json.success && json.data) {
                        this.applyMatchedAgen(json.data, false);
                        if (focusNominal) {
                            this.$nextTick(() => {
                                if (this.$refs.nominalSetoranInput) {
                                    this.$refs.nominalSetoranInput.focus();
                                }
                            });
                        }
                    } else if (json.multiple && Array.isArray(json.candidates)) {
                        this.resetActiveAgen();
                        this.agenCandidates = json.candidates;
                        this.lookupError = json.message || 'Ditemukan beberapa agen yang cocok. Pilih salah satu agen.';
                    } else {
                        this.resetActiveAgen();
                        this.lookupError = json.message || `Agen dengan kode '${code}' tidak ditemukan.`;
                    }
                } catch (err) {
                    if (err.name === 'AbortError') return;
                    this.resetActiveAgen();
                    this.lookupError = 'Gagal mencari data agen: ' + (err.message || 'kesalahan jaringan');
                } finally {
                    this.isLookingUpAgen = false;
                }
            },

            selectCandidate(kodeAgen) {
                this.manualKodeAgen = kodeAgen;
                this.lookupAgenManual(kodeAgen, true);
            },

            fillFullPiutang() {
                if (this.activeAgen.piutang > 0) {
                    this.activeAgen.nominal = this.activeAgen.piutang;
                }
            },

            openScanModal(autoStartCamera = true) {
                this.showScanModal = true;
                this.scanInput = '';
                this.scanError = '';
                this.scanErrorTitle = '';
                this.$nextTick(() => {
                    if (this.$refs.barcodeInput) {
                        this.$refs.barcodeInput.focus();
                    }
                    if (autoStartCamera) {
                        this.startCamera();
                    }
                });
                if (!window._pasteBarcodeHandlerSirkulasi) {
                    window._pasteBarcodeHandlerSirkulasi = (e) => {
                        if (!this.showScanModal) return;
                        const items = (e.clipboardData || e.originalEvent.clipboardData).items;
                        for (let index in items) {
                            const item = items[index];
                            if (item.kind === 'file') {
                                const blob = item.getAsFile();
                                this.scanUploadedImage({ target: { files: [blob], value: '' } });
                                break;
                            }
                        }
                    };
                    window.addEventListener('paste', window._pasteBarcodeHandlerSirkulasi);
                }
            },

            closeScanModal() {
                this.showScanModal = false;
                this.stopCamera();
            },

            playBeep() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(1400, ctx.currentTime);
                    gain.gain.setValueAtTime(0.2, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.15);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.15);
                } catch (e) {}
            },

            async processBarcode(code) {
                code = (code || this.scanInput || '').trim();
                if (!code) {
                    this.scanError = 'Masukkan atau tembak barcode agen / barcode BSK Inkaso!';
                    return;
                }
                this.isScanning = true;
                this.scanError = '';
                this.scanErrorTitle = '';

                try {
                    // Ekstrak kode BSK jika hasil scan berupa JSON atau URL dari layar BSK Inkaso
                    let bskToken = '';
                    if (code.startsWith('{') && code.endsWith('}')) {
                        try {
                            const parsed = JSON.parse(code);
                            bskToken = (parsed.no_bsk || parsed.barcode_token || '').trim();
                            if (!bskToken && parsed.kode_agen) {
                                code = String(parsed.kode_agen).trim();
                            } else if (!bskToken && parsed.no_faktur) {
                                code = String(parsed.no_faktur).trim();
                            }
                        } catch (e) {}
                    }
                    if (!bskToken) {
                        const bskMatch = code.match(/(BSK-[A-Z0-9_-]+)/i);
                        if (bskMatch) {
                            bskToken = bskMatch[1].toUpperCase();
                        }
                    }

                    // Cara 1: Jika barcode berasal dari Bukti Setoran Koleksi (BSK) Petugas Inkaso Lapangan
                    // Scan dulu semua ke dalam tabel antrean di halaman (TANPA langsung buka modal approve!)
                    if (bskToken) {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                        const resStage = await fetch(`{{ route('kasir.penerimaan.inkaso.scan-queue') }}`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ token: bskToken }),
                        });
                        const jsonStage = await resStage.json().catch(() => ({}));
                        if (resStage.ok && jsonStage.success && jsonStage.data) {
                            this.playBeep();
                            const d = jsonStage.data;
                            const existsIdx = this.scannedQueue.findIndex((item) => Number(item.id) === Number(d.id));
                            if (existsIdx >= 0) {
                                this.scannedQueue.splice(existsIdx, 1, d);
                            } else {
                                this.scannedQueue.unshift(d);
                            }
                            if (!this.selectedBskIds.includes(d.id)) {
                                this.selectedBskIds.push(d.id);
                            }
                            this.scanToastType = jsonStage.already_staged ? 'info' : 'success';
                            this.scanToast = jsonStage.already_staged
                                ? `${d.no_bsk} (${d.nama_pembayar}) sudah ada di tabel hasil scan.`
                                : `${d.no_bsk} — ${d.nama_pembayar} (Rp ${this.formatRp(d.nominal_titipan)}) berhasil masuk tabel hasil scan. Lanjut scan BSK berikutnya atau cek & approve di bawah.`;

                            this.closeScanModal();
                            this.scanInput = '';
                            this.$nextTick(() => {
                                if (this.$refs.mainScanInput) {
                                    this.$refs.mainScanInput.focus();
                                }
                            });
                        } else {
                            this.scanToast = '';
                            this.scanErrorTitle = (resStage.status === 409 || jsonStage.already_scanned)
                                ? 'Validasi Double-Scan BSK Ditolak'
                                : 'Barcode BSK Tidak Ditemukan';
                            this.scanError = jsonStage.message || 'Kode BSK inkaso tidak ditemukan.';
                        }
                        return;
                    }

                    // Cara 2 (Via Scan Barcode/QR Agen atau Faktur Bulanan Sirkulasi)
                    const res = await fetch(`{{ route('kasir.api.scan-sirkulasi') }}?barcode=${encodeURIComponent(code)}&periode={{ $bulanPilihan }}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const json = await res.json();
                    if (json.success && json.data) {
                        this.playBeep();
                        const d = json.data;
                        const piutang = Number(d.saldo_piutang) || 0;

                        this.applyMatchedAgen(d, true);
                        this.closeScanModal();
                        this.scanInput = '';

                        if (this.autoProcess && piutang > 0) {
                            this.isAutoSubmitting = true;
                            this.autoSubmitInfo = {
                                kode: d.kode_agen,
                                agen: d.nama_agen,
                                nominal: piutang,
                            };

                            this.$nextTick(() => {
                                const form = document.getElementById('form-setor-sirkulasi');
                                if (form) {
                                    const agenIdInput = form.querySelector('[name="agen_id"]');
                                    const kodeInput = form.querySelector('[name="kode_agen"]');
                                    const nominalInput = form.querySelector('[name="nominal_setoran"]');
                                    const metodeInput = form.querySelector('[name="metode_pembayaran"]');
                                    const penagihInput = form.querySelector('[name="penagih_inkaso"]');
                                    const keteranganInput = form.querySelector('[name="keterangan"]');

                                    if (agenIdInput) agenIdInput.value = d.id;
                                    if (kodeInput) kodeInput.value = d.kode_agen;
                                    if (nominalInput) nominalInput.value = piutang;
                                    if (metodeInput) metodeInput.value = 'tunai';
                                    if (penagihInput) penagihInput.value = '{{ Auth::user()->name }}';
                                    if (keteranganInput) keteranganInput.value = this.activeAgen.keterangan;

                                    form.submit();
                                }
                            });
                        } else {
                            this.showSetorModal = true;
                            this.$nextTick(() => {
                                if (this.$refs.nominalSetoranInput) {
                                    this.$refs.nominalSetoranInput.focus();
                                    this.$refs.nominalSetoranInput.select();
                                }
                            });
                        }
                    } else {
                        this.scanErrorTitle = 'Barcode Agen Tidak Ditemukan';
                        this.scanError = json.message || 'Agen sirkulasi tidak ditemukan.';
                    }
                } catch (err) {
                    this.scanErrorTitle = 'Kesalahan Pemindaian';
                    this.scanError = 'Terjadi kesalahan jaringan saat memproses barcode: ' + (err.message || err);
                } finally {
                    this.isScanning = false;
                }
            },

            get sisaPiutangEstimasi() {
                const piutang = Number(this.activeAgen.piutang) || 0;
                const pendingBefore = Number(this.activeAgen.pendingUnpulledTotal) || 0;
                const setoran = Number(this.activeAgen.nominal) || 0;
                return Math.max(0, piutang - pendingBefore - setoran);
            },

            formatRp(val) {
                return new Intl.NumberFormat('id-ID').format(Number(val) || 0);
            },

            get isAllScannedSelected() {
                return this.scannedQueue.length > 0 && this.selectedBskIds.length === this.scannedQueue.length;
            },

            toggleSelectAllScanned() {
                if (this.isAllScannedSelected) {
                    this.selectedBskIds = [];
                } else {
                    this.selectedBskIds = this.scannedQueue.map((item) => item.id);
                }
            },

            get selectedScannedItems() {
                const set = new Set(this.selectedBskIds.map(Number));
                return this.scannedQueue.filter((item) => set.has(Number(item.id)));
            },

            get selectedTotalNominal() {
                return this.selectedScannedItems.reduce((sum, item) => sum + (Number(item.nominal_titipan) || 0), 0);
            },

            get selectedTunaiNominal() {
                return this.selectedScannedItems
                    .filter((item) => String(item.metode_bayar || '').toLowerCase() === 'tunai')
                    .reduce((sum, item) => sum + (Number(item.nominal_titipan) || 0), 0);
            },

            get selectedTransferNominal() {
                return this.selectedScannedItems
                    .filter((item) => String(item.metode_bayar || '').toLowerCase() !== 'tunai')
                    .reduce((sum, item) => sum + (Number(item.nominal_titipan) || 0), 0);
            },

            get scannedTotalNominalAll() {
                return this.scannedQueue.reduce((sum, item) => sum + (Number(item.nominal_titipan) || 0), 0);
            },

            openSingleBskApprove(item) {
                this.bskModalData = {
                    id: item.id,
                    noBsk: item.no_bsk,
                    petugas: item.petugas_nama,
                    noFaktur: item.no_faktur,
                    kodeAgen: item.kode_agen || '-',
                    wilayah: item.wilayah || '-',
                    kategori: item.kategori || 'sirkulasi',
                    customer: item.nama_pembayar,
                    nominal: parseFloat(item.nominal_titipan) || 0,
                    keterangan: item.keterangan_angsuran,
                    metode: item.metode_bayar,
                    sisaPiutang: parseFloat(item.sisa_piutang_faktur) || 0,
                };
                this.showBskModal = true;
            },

            openRejectBskModal(item) {
                this.rejectBskData = {
                    id: item.id,
                    noBsk: item.no_bsk,
                    customer: item.nama_pembayar,
                };
                this.showRejectBskModal = true;
            },

            async removeScannedItem(item) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                try {
                    const res = await fetch(item.unstage_url || `{{ url('kasir/penerimaan/inkaso') }}/${item.id}/scan-queue`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    if (res.ok) {
                        this.scannedQueue = this.scannedQueue.filter((q) => Number(q.id) !== Number(item.id));
                        this.selectedBskIds = this.selectedBskIds.filter((id) => Number(id) !== Number(item.id));
                        this.scanToastType = 'info';
                        this.scanToast = `${item.no_bsk} dikeluarkan dari daftar hasil scan.`;
                    }
                } catch (e) {
                    this.scanErrorTitle = 'Gagal Mengeluarkan BSK';
                    this.scanError = 'Terjadi kesalahan saat mengeluarkan BSK dari daftar scan.';
                }
            },
        };
    }
    </script>
    <script>
        if (typeof Html5Qrcode === 'undefined') {
            document.write('<script src="{{ asset('js/html5-qrcode.min.js') }}"><\/script>');
        }
    </script>

    <div class="space-y-5 pb-10" x-data="kasirSirkulasiApp()">

        <!-- Konten Halaman Kasir (Disembunyikan saat modal cetak aktif) -->
        <div class="space-y-5" :class="{ 'print:hidden no-print': showCetakModal }">

        <!-- Alert Flash Message & Validation Errors -->
        @if(session('success'))
            <div class="p-4 bg-kp-blue-50 border border-kp-blue-200 rounded-lg text-xs font-semibold text-kp-blue-800 flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-kp-blue-500 hover:text-kp-blue-800 text-sm font-bold cursor-pointer">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 bg-rose-50 border border-rose-200 rounded-lg text-xs font-semibold text-rose-800 flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-800 text-sm font-bold cursor-pointer">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-800 space-y-1 shadow-xs">
                <p class="font-bold">Validasi input kas masuk gagal:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 1. Header Page + Tombol Input Kas Masuk & Scan Inkaso di Atas -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Input Setoran Koran Agen Sirkulasi
                        </h1>
                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            Kas Masuk (KI-02)
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-2xl">
                        Input kas masuk via barcode inkaso atau langsung kasir. Tabel piutang hanya view dan terbarui saat ditarik Akuntansi.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <!-- Cara 1: Input Kas Masuk Manual oleh Kasir (Tombol dipindah ke atas) -->
                <button type="button"
                        @click="openManualModal()"
                        class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-kp-blue-600 focus-visible:ring-offset-2 text-white text-xs sm:text-sm font-bold rounded-lg shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Input Kas Masuk</span>
                </button>

                <!-- Cara 2: Scan Barcode Setoran Inkaso langsung di halaman ini -->
                <button type="button"
                        @click="openScanModal()"
                        class="inline-flex items-center gap-1.5 h-10 px-3.5 bg-slate-900 hover:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-900 focus-visible:ring-offset-2 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-amber-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span>Scan Setoran Inkaso</span>
                    @if(($pendingInkasoSirkulasiCount ?? 0) > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-amber-400 text-slate-900 leading-none">{{ $pendingInkasoSirkulasiCount }}</span>
                    @endif
                </button>

                @if(session('cetak_sirkulasi'))
                    <button type="button" @click="showCetakModal = true" class="inline-flex items-center gap-2 h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Bukti Terakhir</span>
                    </button>
                @endif

                <!-- Pager Navigasi Periode Bulan -->
                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-lg border border-slate-200 text-xs">
                    <a href="{{ route('kasir.penerimaan.sirkulasi', array_merge(request()->query(), ['bulan' => $prevMonth])) }}"
                       @click="isLoadingTable = true"
                       title="Bulan Sebelumnya ({{ Carbon\Carbon::parse($prevMonth . '-01')->translatedFormat('M Y') }})"
                       class="p-2 text-slate-600 hover:text-slate-900 hover:bg-white rounded-md transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                    <span class="px-2.5 py-1 font-bold text-slate-800 flex items-center gap-1.5">
                        <span>Periode: {{ $periodeLabel }}</span>
                        @if(!$isCurrentMonth)
                            <span class="px-1.5 py-0.5 text-[10px] font-bold uppercase rounded bg-slate-200 text-slate-700">Arsip</span>
                        @endif
                    </span>
                    <a href="{{ route('kasir.penerimaan.sirkulasi', array_merge(request()->query(), ['bulan' => $nextMonth])) }}"
                       @click="isLoadingTable = true"
                       title="Bulan Selanjutnya ({{ Carbon\Carbon::parse($nextMonth . '-01')->translatedFormat('M Y') }})"
                       class="p-2 text-slate-600 hover:text-slate-900 hover:bg-white rounded-md transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. Ringkasan Metrik (4 Kolom Padat Informasi) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Plafon Kredit</span>
                <p class="text-xl font-bold text-slate-900 mt-1 num">
                    Rp {{ number_format($totalPlafon, 0, ',', '.') }}
                </p>
                <span class="text-xs text-slate-500 mt-1 block">Batas toleransi jatah agen</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Saldo Piutang di Tabel</span>
                <p class="text-xl font-bold text-slate-900 mt-1 num">
                    Rp {{ number_format($totalPiutangBulan, 0, ',', '.') }}
                </p>
                <span class="text-xs text-slate-500 mt-1 block">Update resmi setelah tarik Akuntansi</span>
            </div>

            <div class="bg-white border border-amber-200 rounded-lg p-4 shadow-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-amber-800 uppercase tracking-wider">Kas Masuk Belum Ditarik</span>
                    <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold num">{{ $totalBelumDitarikCount }}x</span>
                </div>
                <p class="text-xl font-bold text-slate-900 mt-1 num">
                    Rp {{ number_format($totalBelumDitarikNominal, 0, ',', '.') }}
                </p>
                <span class="text-xs text-slate-500 mt-1 block">Menunggu penarikan Divisi Akuntansi</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Oplah &amp; Setoran Ditarik</span>
                <p class="text-xl font-bold text-kp-blue-700 mt-1 num">
                    {{ number_format($totalJatah, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500 font-sans">Eks</span>
                </p>
                <span class="text-xs text-slate-500 mt-1 block">Sudah ditarik: <strong class="num text-slate-700">Rp {{ number_format($totalSudahDitarikNominal, 0, ',', '.') }}</strong></span>
            </div>
        </div>

        <!-- 3. Bar Pemindai Barcode / QR Code (Mendukung Barcode Inkaso BSK & Barcode Agen) -->
        <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                </div>
                <div>
                    <span class="text-sm font-semibold text-slate-900 block">Scan Barcode Inkaso (BSK) / QR Agen Sirkulasi</span>
                    <span class="text-xs text-slate-500 block">Tembak semua BSK dari Inkaso terlebih dahulu agar masuk ke tabel hasil scan, lalu cek analisis dan approve sekaligus</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative flex-1 sm:w-72">
                    <input type="text"
                           x-ref="mainScanInput"
                           x-model="scanInput"
                           @keydown.enter.prevent="processBarcode(scanInput)"
                           placeholder="Scan BSK-INK-... / kode agen..."
                           class="w-full h-10 px-3.5 pl-9 bg-white border border-slate-300 rounded-lg text-sm num text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-600/20 transition shadow-2xs">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                </div>

                <label class="inline-flex items-center gap-2 h-10 px-3 bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-300 text-xs text-slate-700 font-medium cursor-pointer transition select-none" title="Jika dicentang, scan QR kode agen langsung mencatat lunas penuh; untuk BSK Inkaso tetap masuk tabel hasil scan agar bisa dicek dulu">
                    <input type="checkbox" x-model="autoProcess" class="rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-600 w-4 h-4">
                    <span>Auto-Proses QR Agen</span>
                </label>

                <button type="button"
                        @click="processBarcode(scanInput)"
                        :disabled="isScanning"
                        class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-kp-blue-600 focus-visible:ring-offset-2 text-white text-xs sm:text-sm font-bold rounded-lg transition cursor-pointer shadow-xs disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-show="!isScanning">Scan</span>
                    <span x-show="isScanning" x-cloak>Mencari...</span>
                </button>

                <button type="button"
                        @click="openScanModal()"
                        class="h-10 px-3.5 bg-white hover:bg-slate-50 active:bg-slate-100 text-slate-700 text-xs sm:text-sm font-semibold rounded-lg border border-slate-300 transition flex items-center gap-1.5 cursor-pointer shadow-2xs"
                        title="Buka Kamera Scanner (F2)">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Kamera (F2)</span>
                </button>
            </div>
        </div>

        <!-- Inline toast saat hasil scan BSK masuk ke tabel antrean -->
        <div x-show="scanToast" x-cloak
             :class="scanToastType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-kp-blue-50 border-kp-blue-200 text-kp-blue-900'"
             class="p-3.5 border rounded-lg text-xs flex items-center justify-between gap-2 shadow-2xs">
            <div class="flex items-center gap-2 font-semibold">
                <svg class="w-4 h-4 shrink-0" :class="scanToastType === 'success' ? 'text-emerald-600' : 'text-kp-blue-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-text="scanToast"></span>
            </div>
            <button type="button" @click="scanToast = ''" class="font-bold text-sm cursor-pointer">&times;</button>
        </div>

        <!-- Inline alert jika scan barcode di bar utama gagal -->
        <div x-show="scanError && !showScanModal" x-cloak class="p-3.5 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-900 flex items-center justify-between gap-2 shadow-2xs">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span><strong x-text="scanErrorTitle ? scanErrorTitle + ': ' : ''"></strong><span x-text="scanError"></span></span>
            </div>
            <button type="button" @click="scanError = ''" class="text-amber-700 hover:text-amber-950 font-bold text-sm cursor-pointer">&times;</button>
        </div>

        <!-- 3b. TABEL ANTREAN HASIL SCAN BSK INKASO (SCAN SEMUA DULU -> CEK & ANALISIS -> APPROVE) -->
        <div id="tabel-antrean-scan-bsk" class="bg-white border-2 border-kp-blue-200 rounded-xl shadow-xs overflow-hidden scroll-mt-6">
            <div class="px-4 py-3.5 border-b border-kp-blue-100 bg-kp-blue-50/50 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="w-2.5 h-2.5 rounded-full" :class="scannedQueue.length > 0 ? 'bg-amber-500 animate-pulse' : 'bg-slate-300'"></span>
                        <h2 class="text-sm font-bold text-slate-900">Antrean Hasil Scan BSK Inkaso (Menunggu Cek &amp; Approve)</h2>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-200 num"
                              x-text="scannedQueue.length + ' BSK Di-scan'"></span>
                        <span x-show="scannedQueue.length > 0" x-cloak class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-white text-kp-blue-700 border border-kp-blue-200 num">
                            Total: Rp <span x-text="formatRp(scannedTotalNominalAll)"></span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Scan semua barcode BSK dari petugas inkaso terlebih dahulu, cek rincian &amp; kecocokan uang fisik di tabel ini, lalu klik Approve (satuan atau sekaligus).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if(($pendingInkasoSirkulasiCount ?? 0) > 0)
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white border border-amber-200 text-amber-800">
                            {{ $pendingInkasoSirkulasiCount }} BSK Sirkulasi dari Inkaso siap scan
                        </span>
                    @endif
                    <button type="button" @click="openScanModal()" class="h-9 px-3.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        <span>Scan BSK Lagi</span>
                    </button>
                </div>
            </div>

            <!-- Panel Analisis & Batch Approve (Tampil saat ada minimal 1 BSK di tabel scan) -->
            <div x-show="scannedQueue.length > 0" x-cloak class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <div class="px-3 py-1.5 rounded-lg bg-white border border-slate-200">
                        <span class="text-slate-500">Terpilih:</span>
                        <strong class="text-slate-900 num ml-1"><span x-text="selectedBskIds.length"></span> / <span x-text="scannedQueue.length"></span> BSK</strong>
                    </div>
                    <div class="px-3 py-1.5 rounded-lg bg-white border border-kp-blue-200">
                        <span class="text-slate-500">Total Nominal Terpilih:</span>
                        <strong class="text-kp-blue-700 num ml-1">Rp <span x-text="formatRp(selectedTotalNominal)"></span></strong>
                    </div>
                    <div class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px]">
                        <span class="text-slate-500">Tunai:</span>
                        <strong class="text-slate-800 num">Rp <span x-text="formatRp(selectedTunaiNominal)"></span></strong>
                        <span class="text-slate-300 mx-1.5">|</span>
                        <span class="text-slate-500">Transfer:</span>
                        <strong class="text-slate-800 num">Rp <span x-text="formatRp(selectedTransferNominal)"></span></strong>
                    </div>
                </div>

                <form id="form-batch-approve" method="POST" action="{{ route('kasir.penerimaan.inkaso.approve-batch') }}" @submit="isSubmitting = true" class="flex flex-wrap items-center gap-2.5">
                    @csrf
                    <template x-for="selId in selectedBskIds" :key="selId">
                        <input type="hidden" name="setoran_ids[]" :value="selId">
                    </template>
                    <input type="hidden" name="catatan_kasir" :value="batchCatatanKasir">
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs text-slate-800 font-medium cursor-pointer select-none">
                        <input type="checkbox" x-model="batchConfirmChecked" class="rounded text-kp-blue-600 focus:ring-kp-blue-600 w-4 h-4">
                        <span>Uang fisik &amp; bukti transfer telah dicek cocok</span>
                    </label>
                    <button type="submit"
                            :disabled="selectedBskIds.length === 0 || !batchConfirmChecked || isSubmitting"
                            class="h-9 px-4 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Approve Terpilih (<span x-text="selectedBskIds.length"></span>)</span>
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3 text-center w-10">
                                <input type="checkbox"
                                       :checked="isAllScannedSelected"
                                       :disabled="scannedQueue.length === 0"
                                       @change="toggleSelectAllScanned()"
                                       class="rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-600 w-4 h-4 cursor-pointer"
                                       title="Pilih semua BSK hasil scan">
                            </th>
                            <th class="py-3 px-3 text-center w-10">No</th>
                            <th class="py-3 px-3.5">No. BSK</th>
                            <th class="py-3 px-3.5">Waktu Scan</th>
                            <th class="py-3 px-3.5">Petugas Inkaso</th>
                            <th class="py-3 px-3.5">Kode Agen</th>
                            <th class="py-3 px-3.5">Nama Agen / Pelanggan</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5 text-center">Metode</th>
                            <th class="py-3 px-3.5 text-right w-36">Nominal Setor</th>
                            <th class="py-3 px-3.5 text-right w-36">Sisa Piutang Faktur</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        <template x-for="(item, idx) in scannedQueue" :key="item.id">
                            <tr class="hover:bg-kp-blue-50/40 transition"
                                :class="selectedBskIds.includes(item.id) ? 'bg-kp-blue-50/20' : ''">
                                <td class="py-3 px-3 text-center">
                                    <input type="checkbox"
                                           :value="item.id"
                                           x-model.number="selectedBskIds"
                                           class="rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-600 w-4 h-4 cursor-pointer">
                                </td>
                                <td class="py-3 px-3 text-center text-slate-500 font-normal" x-text="idx + 1"></td>
                                <td class="py-3 px-3.5 font-mono font-bold text-kp-blue-700 text-xs sm:text-sm">
                                    <span x-text="item.no_bsk"></span>
                                    <span x-show="item.kategori && item.kategori !== 'sirkulasi'" class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800 border border-amber-200" x-text="item.kategori"></span>
                                </td>
                                <td class="py-3 px-3.5 font-mono text-xs text-slate-600" x-text="item.scanned_at || item.waktu_terima"></td>
                                <td class="py-3 px-3.5 text-slate-700 text-xs sm:text-sm" x-text="item.petugas_nama"></td>
                                <td class="py-3 px-3.5 font-mono font-bold text-xs text-kp-blue-700" x-text="item.kode_agen || '-'"></td>
                                <td class="py-3 px-3.5 font-semibold text-slate-900" x-text="item.nama_pembayar"></td>
                                <td class="py-3 px-3.5 font-mono text-xs text-slate-600" x-text="item.no_faktur"></td>
                                <td class="py-3 px-3.5 text-center">
                                    <span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold uppercase bg-slate-100 text-slate-700 border border-slate-200 font-mono" x-text="item.metode_bayar"></span>
                                </td>
                                <td class="py-3 px-3.5 whitespace-nowrap">
                                    <div class="flex justify-between items-center gap-2 max-w-[135px] ml-auto font-mono text-sm">
                                        <span class="text-slate-400 font-normal select-none">Rp</span>
                                        <span class="font-bold text-slate-900 tabular-nums" x-text="formatRp(item.nominal_titipan)"></span>
                                    </div>
                                </td>
                                <td class="py-3 px-3.5 whitespace-nowrap">
                                    <div class="flex justify-between items-center gap-2 max-w-[135px] ml-auto font-mono text-xs">
                                        <span class="text-slate-400 font-normal select-none">Rp</span>
                                        <span class="font-semibold text-slate-600 tabular-nums" x-text="formatRp(item.sisa_piutang_faktur)"></span>
                                    </div>
                                </td>
                                <td class="py-3 px-3.5 text-xs text-slate-600 max-w-[200px] truncate" :title="item.keterangan_angsuran" x-text="item.keterangan_angsuran || '-'"></td>
                                <td class="py-3 px-3.5 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button"
                                                @click="openSingleBskApprove(item)"
                                                class="px-2.5 py-1 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs cursor-pointer transition">
                                            Cek &amp; Approve
                                        </button>
                                        <button type="button"
                                                @click="openRejectBskModal(item)"
                                                class="px-2 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold text-xs cursor-pointer transition"
                                                title="Tolak BSK ini">
                                            Tolak
                                        </button>
                                        <button type="button"
                                                @click="removeScannedItem(item)"
                                                class="px-2 py-1 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 font-semibold text-xs cursor-pointer transition"
                                                title="Keluarkan dari daftar hasil scan (tanpa menolak)">
                                            Keluarkan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="scannedQueue.length === 0">
                            <td colspan="13" class="py-7 text-center text-slate-400 text-xs">
                                Belum ada BSK Inkaso yang di-scan ke antrean. Tembak barcode/QR BSK di kolom scan atas &mdash; semua BSK yang di-scan akan terkumpul di sini untuk dicek sebelum di-approve.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. Filter Toolbar Mandiri -->
        <div class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5 shadow-xs space-y-4">
            <form method="GET" action="{{ route('kasir.penerimaan.sirkulasi') }}" @submit="isLoadingTable = true" class="space-y-4">
                <!-- Baris 1: Filter Status Tagihan -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-slate-700 uppercase tracking-wider mr-1">
                            Status Tagihan:
                        </span>
                        <div class="inline-flex rounded-lg p-1 bg-slate-100 border border-slate-200 text-xs">
                            <label class="cursor-pointer px-3.5 py-1.5 rounded-md font-medium transition-all {{ ($statusPiutang ?? 'belum_lunas') === 'belum_lunas' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                <input type="radio" name="status_piutang" value="belum_lunas" {{ ($statusPiutang ?? 'belum_lunas') === 'belum_lunas' ? 'checked' : '' }} onchange="this.form.submit()" class="sr-only">
                                <span>Belum Lunas (Piutang)</span>
                            </label>
                            <label class="cursor-pointer px-3.5 py-1.5 rounded-md font-medium transition-all {{ ($statusPiutang ?? '') === 'lunas' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                <input type="radio" name="status_piutang" value="lunas" {{ ($statusPiutang ?? '') === 'lunas' ? 'checked' : '' }} onchange="this.form.submit()" class="sr-only">
                                <span>Sudah Lunas</span>
                            </label>
                            <label class="cursor-pointer px-3.5 py-1.5 rounded-md font-medium transition-all {{ ($statusPiutang ?? '') === 'semua' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                <input type="radio" name="status_piutang" value="semua" {{ ($statusPiutang ?? '') === 'semua' ? 'checked' : '' }} onchange="this.form.submit()" class="sr-only">
                                <span>Semua Status</span>
                            </label>
                        </div>
                    </div>

                    @if(($statusPiutang ?? 'belum_lunas') !== 'belum_lunas' || ($bulanPilihan ?? Carbon\Carbon::now()->format('Y-m')) !== Carbon\Carbon::now()->format('Y-m') || request('search') || request('kode_agen'))
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-medium flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-kp-blue-600"></span>
                                Filter Aktif ({{ $periodeLabel }})
                            </span>
                            <a href="{{ route('kasir.penerimaan.sirkulasi') }}" @click="isLoadingTable = true" class="text-xs text-slate-500 hover:text-slate-800 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Reset Filter
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Baris 2: Kontrol Filter Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Pilih Bulan</label>
                        <input type="month" name="bulan" value="{{ $bulanPilihan }}" onchange="this.form.submit()"
                               class="w-full h-10 px-3.5 text-sm num rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-600/20 text-slate-900 shadow-2xs">
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Kode Agen</label>
                        <input type="text" name="kode_agen" value="{{ request('kode_agen') }}" placeholder="Contoh: AG-11-001, 001..."
                               class="w-full h-10 px-3.5 text-sm num rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-600/20 text-slate-900 placeholder-slate-400 shadow-2xs">
                    </div>

                    <div class="sm:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Cari Nama / Wilayah</label>
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama agen atau wilayah..."
                                   class="w-full h-10 pl-9 pr-3 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-600/20 text-slate-900 placeholder-slate-400 shadow-2xs">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <button type="submit"
                                :disabled="isLoadingTable"
                                class="w-full h-10 px-5 inline-flex items-center justify-center gap-1.5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-semibold text-sm rounded-lg transition shadow-xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                            <span x-show="!isLoadingTable">Filter</span>
                            <span x-show="isLoadingTable" x-cloak>Memuat...</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- 4b. Tabel Data Setoran Masuk (Sudah Di-Approve / Input Kasir) -->
        @php
            $inkasoSetoranCount = $riwayatPembayaran->filter(fn ($km) => !empty($km->no_kuitansi_sementara) && str_starts_with(strtoupper((string) $km->no_kuitansi_sementara), 'BSK-'))->count();
            $kasirDirectCount = $riwayatPembayaran->count() - $inkasoSetoranCount;
            $highlightKasMasukIds = collect(session('highlight_kas_masuk_ids', []))
                ->when(session('highlight_kas_masuk_id'), fn ($c) => $c->push(session('highlight_kas_masuk_id')))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();
        @endphp
        <div id="tabel-setoran-masuk-inkaso" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden scroll-mt-6">
            <div class="px-4 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-sm font-bold text-slate-900">Data Setoran Masuk &amp; Hasil Scan Inkaso</h2>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 num">
                            {{ $riwayatPembayaran->count() }} Transaksi
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar setoran BSK Inkaso yang sudah disetujui dan kas masuk langsung kasir pada periode {{ $periodeLabel }}.</p>
                </div>

                <div class="inline-flex flex-wrap rounded-lg p-1 bg-slate-100 border border-slate-200 text-xs self-start lg:self-auto">
                    <button type="button"
                            @click="setoranFilter = 'semua'"
                            :class="setoranFilter === 'semua' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-md font-medium transition cursor-pointer">
                        Semua ({{ $riwayatPembayaran->count() }})
                    </button>
                    <button type="button"
                            @click="setoranFilter = 'inkaso'"
                            :class="setoranFilter === 'inkaso' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-md font-medium transition cursor-pointer">
                        Scan Inkaso ({{ $inkasoSetoranCount }})
                    </button>
                    <button type="button"
                            @click="setoranFilter = 'kasir'"
                            :class="setoranFilter === 'kasir' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-md font-medium transition cursor-pointer">
                        Input Kasir ({{ $kasirDirectCount }})
                    </button>
                    <button type="button"
                            @click="setoranFilter = 'belum'"
                            :class="setoranFilter === 'belum' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-md font-medium transition cursor-pointer">
                        Belum Ditarik ({{ $totalBelumDitarikCount }})
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. BKM</th>
                            <th class="py-3 px-3.5">Sumber / Ref BSK</th>
                            <th class="py-3 px-3.5">Tanggal &amp; Jam</th>
                            <th class="py-3 px-3.5">Kode Agen</th>
                            <th class="py-3 px-3.5">Nama Agen / Pembayar</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Petugas Inkaso</th>
                            <th class="py-3 px-3.5 text-center">Metode</th>
                            <th class="py-3 px-3.5 text-right w-36">Nominal</th>
                            <th class="py-3 px-3.5 text-center">Status Akuntansi</th>
                            <th class="py-3 px-3.5 text-center">Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($riwayatPembayaran as $idx => $km)
                            @php
                                $nominalSetorRow = (float) ($km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
                                $isPulledRow = (bool) $km->is_pulled_accounting;
                                $refBsk = trim((string) ($km->no_kuitansi_sementara ?? ''));
                                $isInkasoBsk = $refBsk !== '' && str_starts_with(strtoupper($refBsk), 'BSK-');
                                $kodeAgenRow = $km->kode_agen_ref ?: ($km->agen?->kode_agen ?: '');
                                $namaAgenRow = $km->agen?->nama_agen ?: ($km->nama_pembayar ?: ($km->terima_dari ?: '-'));
                                $tglRow = $km->tanggal_terima ?? $km->tgl_transaksi ?? $km->created_at;
                                $isHighlighted = in_array((int) $km->id, $highlightKasMasukIds, true);
                            @endphp
                            <tr x-show="setoranFilter === 'semua' || (setoranFilter === 'inkaso' && {{ $isInkasoBsk ? 'true' : 'false' }}) || (setoranFilter === 'kasir' && {{ $isInkasoBsk ? 'false' : 'true' }}) || (setoranFilter === 'belum' && {{ $isPulledRow ? 'false' : 'true' }})"
                                class="{{ $isHighlighted ? 'bg-kp-blue-50/70 ring-1 ring-inset ring-kp-blue-300' : 'hover:bg-slate-50/80' }} transition">
                                <td class="py-3 px-3.5 text-center text-slate-500 font-normal">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3 px-3.5 font-mono font-bold text-kp-blue-700 text-xs sm:text-sm">
                                    <div class="flex items-center gap-1.5">
                                        <span>{{ $km->no_kuitansi ?? $km->no_bkm }}</span>
                                        @if($isHighlighted)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-kp-blue-600 text-white">BARU</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3.5">
                                    @if($isInkasoBsk)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-mono font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            <span>{{ $refBsk }}</span>
                                        </span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Input Kasir
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3.5 text-slate-600 font-mono text-xs">
                                    {{ $tglRow ? $tglRow->format('d/m/Y') : '-' }}
                                    <span class="text-slate-400">{{ $km->created_at ? $km->created_at->format('H:i') : '' }}</span>
                                </td>
                                <td class="py-3 px-3.5 font-mono font-bold text-xs sm:text-sm">
                                    @if($kodeAgenRow !== '')
                                        <a href="{{ route('kasir.penerimaan.sirkulasi.riwayat', ['kodeAgen' => $kodeAgenRow, 'bulan' => $bulanPilihan]) }}"
                                           class="text-kp-blue-700 hover:underline">
                                            {{ $kodeAgenRow }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3.5 font-semibold text-slate-900">
                                    {{ $namaAgenRow }}
                                </td>
                                <td class="py-3 px-3.5 font-mono text-xs text-slate-600">
                                    {{ $km->no_faktur_ref ?: '-' }}
                                </td>
                                <td class="py-3 px-3.5 text-slate-700 text-xs sm:text-sm">
                                    {{ $km->penagih_inkaso ?: ($km->kasir->name ?? 'Kasir') }}
                                </td>
                                <td class="py-3 px-3.5 text-center">
                                    <span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold uppercase bg-slate-100 text-slate-700 border border-slate-200 font-mono">
                                        {{ $km->metode_bayar ?? 'tunai' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3.5 whitespace-nowrap">
                                    <div class="flex justify-between items-center gap-2 max-w-[135px] ml-auto font-mono text-sm">
                                        <span class="text-slate-400 font-normal select-none">Rp</span>
                                        <span class="font-bold text-slate-900 tabular-nums">{{ number_format($nominalSetorRow, 0, ',', '.') }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3.5 text-center">
                                    @if($isPulledRow)
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Sudah Ditarik Akuntansi
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                            Belum Ditarik Akuntansi
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3.5 text-center">
                                    <a href="{{ route('kasir.penerimaan.cetak', $km->id) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1 h-8 px-2.5 rounded-md bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold transition">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="py-8 text-center text-slate-400 text-xs">
                                    Belum ada data setoran masuk atau hasil scan inkaso pada periode {{ $periodeLabel }}. Scan BSK Inkaso atau klik Input Kas Masuk di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 5. Tabel Data Piutang Agen Sirkulasi (VIEW-ONLY — 1 Kolom 1 Data Selaras Gaya Iklan) -->
        <div id="tabel-agen-sirkulasi" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden scroll-mt-6">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Saldo Piutang Agen Sirkulasi</h2>
                    <p class="text-xs text-slate-500">Klik <strong>Kode Agen</strong> untuk melihat riwayat pembayaran agen tersebut. Saldo piutang berubah setelah data kas masuk ditarik Akuntansi.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-white text-slate-700 border border-slate-200 shrink-0 self-start sm:self-auto">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Hanya View ({{ $agenList->count() }} Agen)</span>
                </span>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">Kode Agen</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5 text-center">Kategori</th>
                            <th class="py-3 px-3.5 text-center">Rute</th>
                            <th class="py-3 px-3.5">Wilayah</th>
                            <th class="py-3 px-3.5 text-right">Jatah Eks</th>
                            <th class="py-3 px-3.5 text-right w-36">Plafon Piutang</th>
                            <th class="py-3 px-3.5 text-right w-36">Terbayar (Ditarik)</th>
                            <th class="py-3 px-3.5 text-right w-40">Saldo Piutang Koran</th>
                            <th class="py-3 px-3.5 text-center">Status Piutang</th>
                        </tr>
                    </thead>

                    <x-table-skeleton x-show="isLoadingTable" x-cloak :cols="12" :rows="5" />

                    <tbody x-show="!isLoadingTable" class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($agenList->values() as $idx => $agen)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700 text-sm">
                                <a href="{{ route('kasir.penerimaan.sirkulasi.riwayat', ['kodeAgen' => $agen->kode_agen, 'bulan' => $bulanPilihan]) }}"
                                   class="hover:underline"
                                   title="Klik untuk melihat riwayat pembayaran {{ $agen->kode_agen }}">
                                    {{ $agen->kode_agen }}
                                </a>
                            </td>
                            <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                {{ $agen->nama_agen }}
                            </td>
                            <td class="py-3.5 px-3.5 font-mono text-slate-600 font-normal">
                                {{ $agen->no_faktur_bulanan ?: '-' }}
                            </td>
                            <td class="py-3.5 px-3.5 text-center">
                                <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $agen->kategori === '11' ? 'Agen Besar' : 'Sub-Agen' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3.5 text-center font-mono text-slate-600 font-normal">
                                {{ $agen->rute_kode ?? 'R-01' }}
                            </td>
                            <td class="py-3.5 px-3.5 text-slate-600 font-normal">
                                {{ $agen->wilayah ?? '-' }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right font-mono text-slate-700 font-normal">
                                {{ number_format($agen->jatah_default) }} eks
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <div class="flex justify-between items-center gap-2 max-w-[135px] ml-auto font-mono text-sm">
                                    <span class="text-slate-400 font-normal select-none">Rp</span>
                                    <span class="font-normal text-slate-700 tabular-nums">{{ number_format($agen->plafon_piutang, 0, ',', '.') }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <div class="flex justify-between items-center gap-2 max-w-[135px] ml-auto font-mono text-sm">
                                    <span class="text-slate-400 font-normal select-none">Rp</span>
                                    <span class="font-semibold {{ $agen->total_setoran_bulan > 0 ? 'text-kp-blue-700' : 'text-slate-400' }} tabular-nums">{{ number_format($agen->total_setoran_bulan, 0, ',', '.') }}</span>
                                </div>
                                @if(($agen->belum_ditarik_nominal ?? 0) > 0)
                                    <div class="text-[11px] font-mono font-semibold text-amber-700 text-right mt-0.5">
                                        + Rp {{ number_format($agen->belum_ditarik_nominal, 0, ',', '.') }} (Belum ditarik)
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <div class="flex justify-between items-center gap-2 max-w-[140px] ml-auto font-mono text-sm">
                                    <span class="text-slate-400 font-normal select-none">Rp</span>
                                    <span class="font-semibold {{ $agen->saldo_piutang_bulan > 0 ? 'text-slate-900' : 'text-slate-400' }} tabular-nums">{{ number_format($agen->saldo_piutang_bulan, 0, ',', '.') }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-3.5 text-center">
                                @if($agen->saldo_piutang_bulan > 0)
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                        Belum Lunas
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                        Lunas
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12">
                                <x-empty-state
                                    title="Belum ada data piutang agen"
                                    description="Tidak ditemukan agen sirkulasi yang memenuhi kriteria filter atau status piutang periode ini."
                                >
                                    <x-slot:action>
                                        <button type="button" @click="openManualModal()" class="inline-flex items-center gap-1.5 h-9 px-3.5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-semibold rounded-lg transition cursor-pointer">
                                            <span>Input Kas Masuk</span>
                                        </button>
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Input Kas Masuk Agen Sirkulasi (Manual Kode Agen -> Nama Agen & Keterangan -> Nominal Bayar) -->
        <div x-cloak x-show="showSetorModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="closeSetorModal()" class="bg-white rounded-xl max-w-xl w-full max-h-[92vh] flex flex-col shadow-xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 shrink-0 bg-slate-50">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-kp-blue-600 text-white flex items-center justify-center shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Input Kas Masuk Setoran Agen</h4>
                            <p class="text-xs text-slate-500">Masukkan kode agen untuk menampilkan nama agen &amp; keterangan, lalu isi nominal bayar</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="closeSetorModal(); openScanModal()" class="px-2.5 py-1 text-xs bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-md border border-slate-300 transition flex items-center gap-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            <span>Scan QR</span>
                        </button>
                        <button type="button" @click="closeSetorModal()" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none cursor-pointer">&times;</button>
                    </div>
                </div>

                <form id="form-setor-sirkulasi"
                      method="POST"
                      action="{{ route('kasir.penerimaan.sirkulasi.store') }}"
                      @submit="isSubmitting = true"
                      class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    <input type="hidden" name="agen_id" :value="activeAgen.id || ''">
                    <input type="hidden" name="kode_agen" :value="activeAgen.kode || manualKodeAgen">
                    <input type="hidden" name="no_faktur" :value="activeAgen.no_faktur || ''">
                    <input type="hidden" name="periode" value="{{ $bulanPilihan }}">
                    <input type="hidden" name="status_piutang" value="{{ $statusPiutang }}">

                    <div class="flex-1 overflow-y-auto px-5 py-4 space-y-4 text-xs">
                        <!-- Step 1: Input Kode Agen -->
                        <div class="space-y-1.5">
                            <label for="input-kode-agen-manual" class="block text-xs font-semibold text-slate-700">
                                1. Kode Agen Sirkulasi <span class="text-rose-600">*</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <input id="input-kode-agen-manual"
                                       type="text"
                                       x-ref="manualKodeInput"
                                       x-model="manualKodeAgen"
                                       @input="onManualKodeInput()"
                                       @keydown.enter.prevent="lookupAgenManual()"
                                       placeholder="Masukkan kode agen, contoh: AG-11-001"
                                       autocomplete="off"
                                       class="flex-1 h-10 px-3 text-sm num font-semibold rounded-lg border border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 placeholder:font-sans placeholder:font-normal focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-600/20 transition">
                                <button type="button"
                                        @click="lookupAgenManual()"
                                        :disabled="isLookingUpAgen"
                                        class="h-10 px-3.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed shrink-0">
                                    <span x-show="!isLookingUpAgen">Cari Kode</span>
                                    <span x-show="isLookingUpAgen" x-cloak>Mencari...</span>
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-500">Ketik kode agen lalu tekan Enter atau klik Cari Kode untuk memuat identitas agen.</p>
                            <p x-show="lookupError" x-cloak class="text-xs font-medium text-rose-600" x-text="lookupError"></p>

                            <!-- Daftar Kandidat Jika Kode Parsial Cocok Lebih dari 1 Agen -->
                            <div x-show="agenCandidates.length > 0" x-cloak class="mt-2 border border-slate-200 rounded-lg divide-y divide-slate-100 bg-slate-50 max-h-40 overflow-y-auto">
                                <template x-for="cand in agenCandidates" :key="cand.id">
                                    <button type="button"
                                            @click="selectCandidate(cand.kode_agen)"
                                            class="w-full px-3 py-2 text-left hover:bg-kp-blue-50 flex items-center justify-between gap-2 transition cursor-pointer">
                                        <div>
                                            <span class="font-bold text-slate-900 block" x-text="cand.nama_agen"></span>
                                            <span class="text-[11px] text-slate-500" x-text="cand.wilayah"></span>
                                        </div>
                                        <span class="num text-xs font-semibold text-kp-blue-700" x-text="cand.kode_agen"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Skeleton Loading Saat Mencari Agen -->
                        <div x-show="isLookingUpAgen" x-cloak class="bg-slate-50 p-3.5 rounded-lg border border-slate-200 space-y-2 animate-pulse">
                            <div class="h-3.5 w-48 bg-slate-200 rounded"></div>
                            <div class="h-3 w-36 bg-slate-200 rounded"></div>
                            <div class="h-4 w-32 bg-slate-200 rounded"></div>
                        </div>

                        <!-- Step 2: Identitas Agen & Riwayat Singkat (Tampil Otomatis Sesuai Kode Agen) -->
                        <div x-show="activeAgen.id && !isLookingUpAgen" x-cloak class="bg-slate-50 p-3.5 rounded-lg border border-slate-200 space-y-2">
                            <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-200">
                                <div>
                                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Agen Terpilih</span>
                                    <span class="text-sm font-bold text-slate-900" x-text="activeAgen.nama"></span>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span class="num text-xs font-semibold text-kp-blue-700" x-text="activeAgen.kode"></span>
                                        <span class="text-slate-400">&bull;</span>
                                        <span class="text-xs text-slate-600" x-text="activeAgen.kategoriLabel + ' (' + activeAgen.ruteKode + ')'"></span>
                                        <span class="text-slate-400">&bull;</span>
                                        <span class="text-xs text-slate-600" x-text="activeAgen.wilayah"></span>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 font-semibold text-[11px] num"
                                      x-text="'Pembayaran ke-' + activeAgen.nextPembayaranKe"></span>
                            </div>

                            <template x-if="activeAgen.no_faktur">
                                <div class="flex justify-between items-center bg-white px-2.5 py-1.5 rounded-md border border-slate-200">
                                    <span class="text-slate-600 font-medium">No. Faktur Bulanan:</span>
                                    <span class="font-bold num text-kp-blue-700" x-text="activeAgen.no_faktur"></span>
                                </div>
                            </template>

                            <div class="flex justify-between items-center">
                                <span class="text-slate-600">Saldo Piutang di Tabel Saat Ini:</span>
                                <span class="font-bold num text-slate-900">Rp <span x-text="formatRp(activeAgen.piutang)"></span></span>
                            </div>

                            <template x-if="activeAgen.pendingUnpulledCount > 0">
                                <div class="p-2.5 rounded-md bg-amber-50 border border-amber-200 text-amber-900 space-y-1">
                                    <div class="flex justify-between items-center font-semibold">
                                        <span>Sudah Diinput Kasir (<span class="num" x-text="activeAgen.pendingUnpulledCount"></span>x, Belum Ditarik Akuntansi):</span>
                                        <span class="num font-bold">Rp <span x-text="formatRp(activeAgen.pendingUnpulledTotal)"></span></span>
                                    </div>
                                    <template x-for="rw in activeAgen.riwayatTerakhir.filter(r => !r.is_pulled_accounting)" :key="rw.id">
                                        <div class="flex justify-between text-[11px] text-amber-800 border-t border-amber-200/70 pt-1">
                                            <span class="num" x-text="rw.no_kuitansi + ' (' + rw.tanggal + ')'"></span>
                                            <span class="num font-semibold" x-text="'Rp ' + formatRp(rw.nominal)"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <!-- Step 3: Form Nominal & Keterangan Pembayaran (Aktif setelah Kode Agen ditemukan) -->
                        <div x-show="activeAgen.id && !isLookingUpAgen" x-cloak class="space-y-3.5">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="input-nominal-setoran" class="block text-xs font-semibold text-slate-700">
                                        2. Nominal Bayar (Rp) <span class="text-rose-600">*</span>
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                                x-show="activeAgen.piutang > 0"
                                                @click="fillFullPiutang()"
                                                class="text-[11px] font-semibold text-kp-blue-700 hover:underline cursor-pointer">
                                            Isi Sesuai Saldo
                                        </button>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded"
                                              :class="sisaPiutangEstimasi > 0 ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200'"
                                              x-text="sisaPiutangEstimasi > 0 ? 'CICILAN SEBAGIAN' : 'PELUNASAN / UANG MUKA'"></span>
                                    </div>
                                </div>
                                <input id="input-nominal-setoran"
                                       type="number"
                                       name="nominal_setoran"
                                       x-ref="nominalSetoranInput"
                                       x-model="activeAgen.nominal"
                                       required
                                       min="1"
                                       placeholder="Masukkan nominal bayar, contoh: 400000"
                                       class="w-full h-11 px-3.5 text-base num font-bold rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-600/20 text-slate-900 bg-white placeholder:text-slate-400 placeholder:font-sans placeholder:text-xs placeholder:font-normal">
                            </div>

                            <div>
                                <label for="input-keterangan-setoran" class="block text-xs font-semibold text-slate-700 mb-1">
                                    3. Keterangan Pembayaran
                                </label>
                                <input id="input-keterangan-setoran"
                                       type="text"
                                       name="keterangan"
                                       x-model="activeAgen.keterangan"
                                       placeholder="Keterangan pembayaran agen..."
                                       class="w-full h-10 px-3 rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 focus:ring-2 focus:ring-kp-blue-600/20 text-xs text-slate-900 bg-white">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Setoran</label>
                                    <select name="metode_pembayaran" x-model="activeAgen.metode" class="w-full h-10 px-3 rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 bg-white">
                                        <option value="tunai">Tunai Meja Kasir (BKM)</option>
                                        <option value="transfer">Transfer Bank (BBM + KO-09)</option>
                                        <option value="qris">QRIS Resmi (BBM + KO-09)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Petugas Inkaso / Penyetor</label>
                                    <select name="penagih_inkaso" x-model="activeAgen.penagih" class="w-full h-10 px-3 rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 bg-white">
                                        @foreach($petugasInkasoList as $petugas)
                                            <option value="{{ $petugas->name }}">{{ $petugas->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Blanko (Opsional)</label>
                                    <input type="text" name="no_blanko" placeholder="BLK-02881"
                                           class="w-full h-10 px-3 rounded-lg border border-slate-300 num text-xs text-slate-800 focus:outline-none focus:border-kp-blue-600 bg-white">
                                </div>
                            </div>

                            <!-- Input Khusus Transfer / QRIS -->
                            <div x-show="activeAgen.metode === 'transfer' || activeAgen.metode === 'qris'" x-cloak class="p-3 bg-slate-50 rounded-lg border border-slate-200 space-y-2.5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Tujuan Rekening</label>
                                        <select name="bank_tujuan" x-model="activeAgen.bankTujuan" class="w-full h-9 px-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 bg-white">
                                            <option value="Bank BJB Sirkulasi">Bank BJB Sirkulasi (Giro: 0012-0034-5678)</option>
                                            <option value="Bank BCA Tasikmalaya">Bank BCA (Giro: 054-8899-771)</option>
                                            <option value="Bank Mandiri Sirkulasi">Bank Mandiri (Giro: 131-00-9876543-2)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Bukti Transfer</label>
                                        <input type="text" name="no_referensi_transfer" x-model="activeAgen.noRef" placeholder="TRF-BJB-984128"
                                               class="w-full h-9 px-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 num bg-white">
                                    </div>
                                </div>
                                <div class="text-[11px] text-slate-600 bg-white p-2 rounded-md border border-slate-200">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-800 num font-bold text-[10px] mr-1">KO-09</span>
                                    Transfer Bank otomatis mencatat KO-09 penyeimbang setor bank agar kas fisik tetap seimbang.
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div x-show="sisaPiutangEstimasi > 0">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Kuitansi Sementara (Opsional)</label>
                                    <input type="text" name="no_kuitansi_sementara" placeholder="KS-SRK-..."
                                           class="w-full h-9 px-3 rounded-lg border border-slate-300 num text-xs text-slate-900 bg-white focus:outline-none focus:border-kp-blue-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Otorisasi Manajer</label>
                                    <input type="text" name="manager_otorisasi" value="Manajer Keuangan" required
                                           class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 bg-white font-medium">
                                </div>
                            </div>

                            <input type="hidden" name="kode_perkiraan" value="1.00.04.01.01.00">

                            <!-- Ringkasan Dampak Data -->
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs space-y-1.5">
                                <div class="flex justify-between items-center text-slate-700">
                                    <span>Nominal Kas Masuk Dicatat:</span>
                                    <span class="font-bold num text-slate-900">Rp <span x-text="formatRp(activeAgen.nominal)"></span></span>
                                </div>
                                <div class="flex justify-between items-center text-slate-600">
                                    <span>Saldo Piutang Tabel Sebelum Ditarik Akuntansi:</span>
                                    <span class="font-semibold num text-slate-800">Rp <span x-text="formatRp(activeAgen.piutang)"></span> (Tetap)</span>
                                </div>
                                <div class="flex justify-between items-center text-slate-600 border-t border-slate-200 pt-1.5">
                                    <span>Proyeksi Sisa Piutang Setelah Ditarik Akuntansi:</span>
                                    <span class="font-bold num text-slate-900">Rp <span x-text="formatRp(sisaPiutangEstimasi)"></span></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Action Buttons -->
                    <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2 shrink-0">
                        <button type="button" @click="closeSetorModal()" class="h-10 px-4 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs rounded-lg transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="!activeAgen.id || !(Number(activeAgen.nominal) > 0) || isSubmitting"
                                class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-xs rounded-lg transition shadow-xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-show="!isSubmitting">Simpan Kas Masuk</span>
                            <span x-show="isSubmitting" x-cloak>Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Verifikasi & Approval Barcode BSK Inkaso (Cara 2 langsung dari halaman ini) -->
        <div x-cloak x-show="showBskModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showBskModal = false" class="bg-white rounded-xl max-w-lg w-full p-5 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Verifikasi Setoran Barcode Inkaso (BSK)</h3>
                        <p class="text-xs text-slate-500">Pastikan fisik uang dari kolektor sesuai dengan nominal BSK</p>
                    </div>
                    <button type="button" @click="showBskModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                </div>

                <form id="form-bsk-approve" :action="'{{ url('kasir/penerimaan/inkaso') }}/' + bskModalData.id + '/approve'" method="POST" @submit="isSubmitting = true" class="space-y-3.5 text-xs">
                    @csrf
                    <div x-show="bskModalData.kategori && bskModalData.kategori !== 'sirkulasi'" x-cloak class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 font-medium">
                        Perhatian: Faktur BSK ini berkategori <strong class="uppercase" x-text="bskModalData.kategori"></strong>. Setelah di-approve, kas masuk tercatat di bagian terkait.
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3.5 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. BSK Koleksi:</span>
                            <span class="num font-bold text-kp-blue-700" x-text="bskModalData.noBsk"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Kolektor Penyetor:</span>
                            <span class="font-semibold text-slate-900" x-text="bskModalData.petugas"></span>
                        </div>
                        <div class="flex justify-between" x-show="bskModalData.kodeAgen && bskModalData.kodeAgen !== '-'">
                            <span class="text-slate-500">Kode Agen:</span>
                            <span class="num font-bold text-kp-blue-700" x-text="bskModalData.kodeAgen"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Agen / Pelanggan:</span>
                            <span class="font-bold text-slate-900" x-text="bskModalData.customer"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Faktur:</span>
                            <span class="num font-semibold text-slate-800" x-text="bskModalData.noFaktur"></span>
                        </div>
                        <div class="flex justify-between" x-show="bskModalData.keterangan">
                            <span class="text-slate-500">Keterangan:</span>
                            <span class="text-slate-700 text-right max-w-[260px]" x-text="bskModalData.keterangan"></span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2">
                            <span class="text-slate-600 font-semibold">Nominal Setoran:</span>
                            <span class="num text-base font-bold text-slate-900">Rp <span x-text="formatRp(bskModalData.nominal)"></span></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikasi Kasir</label>
                        <input type="text" name="catatan_kasir" value="Fisik uang cocok dan telah diverifikasi oleh Kasir."
                               class="w-full h-9 px-3 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                    </div>

                    <label class="flex items-center gap-2 p-2.5 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="checkbox" required class="rounded text-kp-blue-600 focus:ring-kp-blue-600 w-4 h-4">
                        <span class="text-xs font-medium text-slate-800">Uang fisik sebesar Rp <strong class="num" x-text="formatRp(bskModalData.nominal)"></strong> telah diterima kasir.</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showBskModal = false" class="h-9 px-4 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="isSubmitting" class="h-9 px-4 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold cursor-pointer disabled:opacity-50">
                            Approve &amp; Catat Kas Masuk
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tolak BSK Inkaso dari Antrean Hasil Scan -->
        <div x-cloak x-show="showRejectBskModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showRejectBskModal = false" class="bg-white rounded-xl max-w-md w-full p-5 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <div>
                        <h3 class="text-sm font-bold text-rose-900">Tolak Setoran BSK Inkaso</h3>
                        <p class="text-xs text-slate-500">Kembalikan BSK ke petugas inkaso jika uang fisik tidak sesuai</p>
                    </div>
                    <button type="button" @click="showRejectBskModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                </div>

                <form :action="'{{ url('kasir/penerimaan/inkaso') }}/' + rejectBskData.id + '/reject'" method="POST" @submit="isSubmitting = true" class="space-y-3.5 text-xs">
                    @csrf
                    <p class="text-slate-600">
                        Tolak BSK <strong class="num text-slate-900" x-text="rejectBskData.noBsk"></strong> (<strong class="text-slate-900" x-text="rejectBskData.customer"></strong>)?
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Penolakan <span class="text-rose-600">*</span></label>
                        <textarea name="alasan_penolakan" required rows="3" placeholder="Contoh: Uang fisik kurang / bukti transfer belum masuk..."
                                  class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-rose-600"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="showRejectBskModal = false" class="h-9 px-4 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="isSubmitting" class="h-9 px-4 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer disabled:opacity-50">
                            Konfirmasi Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div>

        <!-- Modal Cetak Tanda Terima Setoran Koran - Format Continuous Form Dot Matrix -->
        @if(session('cetak_sirkulasi'))
        @php $srk = session('cetak_sirkulasi'); @endphp
        <div x-cloak x-show="showCetakModal" class="modal-print-overlay fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showCetakModal = false" class="max-w-4xl w-full max-h-[92vh] flex flex-col">
                <div class="mb-3 flex items-center justify-between print:hidden no-print">
                    <button type="button" @click="showCetakModal = false" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition shadow-2xs font-sans cursor-pointer">
                        &larr; Kembali ke Daftar Setoran Sirkulasi
                    </button>
                    <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-md transition cursor-pointer font-sans">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Lembar Faktur / Kuitansi Sirkulasi (Print / PDF)</span>
                    </button>
                </div>

                <div class="print-document-sheet dot-matrix-container bg-white rounded-lg shadow-2xl overflow-y-auto border border-slate-300 flex font-dot-matrix text-black">
                    <div class="w-8 bg-slate-50 border-r border-dashed border-slate-300 py-6 flex flex-col items-center justify-between gap-4 select-none shrink-0 tractor-feed print:hidden">
                        @for ($i = 0; $i < 14; $i++)
                            <div class="w-2.5 h-2.5 rounded-full bg-slate-200 border border-slate-300"></div>
                        @endfor
                    </div>

                    <div class="print-document-body flex-1 p-6 sm:p-8 text-[12px] leading-relaxed text-black">
                        <div class="text-left mb-3">
                            <h1 class="text-base sm:text-lg font-black tracking-wider uppercase font-dot-matrix text-black">
                                FAKTUR &amp; KUITANSI SIRKULASI KORAN HU. PRIANGAN
                            </h1>
                            <p class="text-[11px] font-bold text-neutral-700 tracking-tight leading-tight">
                                JL. DINDINGARI RAYA NO.12 TLP. (0265)-335300, FAX. 335677 PERUM BUMI RESIK PANGLAYUNGAN TASIKMALAYA 46134
                            </p>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-3"></div>

                        <div class="grid grid-cols-12 gap-x-4 gap-y-1 mb-3">
                            <div class="col-span-7 space-y-0.5">
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Identitas</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold">1.00.04.01.01.01.{{ $srk['kode_agen'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Nama</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold uppercase">{{ $srk['nama_agen'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Wilayah</span>
                                    <span class="mr-2">:</span>
                                    <span class="uppercase font-bold">{{ $srk['wilayah'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Kota</span>
                                    <span class="mr-2">:</span>
                                    <span class="uppercase font-bold">TASIKMALAYA</span>
                                </div>
                            </div>

                            <div class="col-span-5 space-y-0.5">
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">No. Kuitansi</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold font-mono text-blue-900">{{ $srk['no_bkm'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">Petugas</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold uppercase">{{ $srk['penagih'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">Metode Bayar</span>
                                    <span class="mr-2">:</span>
                                    <span class="uppercase font-bold">SETORAN ({{ $srk['metode'] }})</span>
                                </div>
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">Tanggal</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold">{{ $srk['tanggal'] }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-3"></div>

                        <div class="grid grid-cols-12 gap-x-3 gap-y-1 mb-3">
                            <div class="col-span-4 flex">
                                <span class="w-20 shrink-0 font-bold whitespace-nowrap">Kategori</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase">SIRKULASI KORAN</span>
                            </div>
                            <div class="col-span-3 flex">
                                <span class="w-12 shrink-0 font-bold whitespace-nowrap">Tipe</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase">{{ ($srk['jenis_dokumen'] ?? 'BKM') }} (KI-02)</span>
                            </div>
                            <div class="col-span-5 flex">
                                <span class="w-24 shrink-0 font-bold whitespace-nowrap">Keterangan</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase text-[11px] leading-tight">
                                    SETORAN KORAN AGEN {{ $srk['nama_agen'] }}
                                    @if(!empty($srk['no_bapr']) && $srk['no_bapr'] !== '-') (RETUR BAPR: {{ $srk['no_bapr'] }}) @endif
                                </span>
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-3"></div>

                        <div class="space-y-1 max-w-lg mb-4 font-bold">
                            <div class="flex justify-between">
                                <span>Brutto Setoran</span>
                                <span>Rp. {{ number_format(($srk['nominal'] ?? 0) + ($srk['nilai_retur'] ?? 0), 2, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Retur Koran ({{ $srk['retur_eks'] ?? 0 }} Eks)</span>
                                <span>Rp. {{ number_format($srk['nilai_retur'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Netto Setoran</span>
                                <span>Rp. {{ number_format($srk['nominal'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>PPn 11 %</span>
                                <span>Rp. 0,00</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Materai</span>
                                <span>Rp. 0,00</span>
                            </div>
                            <div class="border-t border-dashed border-black pt-1 flex justify-between text-sm font-black">
                                <span>Jumlah Total Disetor</span>
                                <span>Rp. {{ number_format($srk['nominal'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                            <div class="pt-1 text-[11px] italic font-bold">
                                <span class="not-italic">Terbilang :</span> # {{ $srk['terbilang'] }} #
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-6"></div>

                        <div class="grid grid-cols-2 gap-4 items-end pt-2">
                            <div class="pl-4">
                                <div class="inline-block border-2 border-emerald-600 text-emerald-700 px-5 py-2 rounded-full font-black text-center rotate-[-4deg] opacity-90">
                                    <div class="text-[9px] uppercase tracking-widest">SETORAN SIRKULASI</div>
                                    <div class="text-sm tracking-wider border-t border-b border-emerald-600 my-0.5 py-0.5">T E R C A T A T</div>
                                    <div class="text-[8px] font-mono">DIVISI KEUANGAN</div>
                                </div>
                            </div>

                            <div class="text-right flex flex-col gap-5">
                                <div>
                                    <p class="text-[11px] font-bold">Tasikmalaya, {{ date('d-m-Y') }}</p>
                                    <p class="text-[11px] font-semibold mt-0.5">Bagian Sirkulasi / Kasir,</p>
                                    <div class="h-10"></div>
                                    <p class="font-bold underline text-[11px] uppercase">{{ $srk['kasir'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold">Agen / Pelanggan Sirkulasi,</p>
                                    <div class="h-10"></div>
                                    <p class="font-bold underline text-[11px] uppercase">{{ $srk['nama_agen'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-8 bg-slate-50 border-l border-dashed border-slate-300 py-6 flex flex-col items-center justify-between gap-4 select-none shrink-0 tractor-feed print:hidden">
                        @for ($i = 0; $i < 14; $i++)
                            <div class="w-2.5 h-2.5 rounded-full bg-slate-200 border border-slate-300"></div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Modal Aksi Scan QR Code Agen / BSK Inkaso (Gaya Sederhana & Selaras Standar Iklan) -->
        <div x-cloak x-show="showScanModal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="closeScanModal()" class="bg-white rounded-2xl max-w-lg w-full shadow-xl border border-slate-200 flex flex-col max-h-[92vh] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-slate-900">Scan QR / Barcode Sirkulasi &amp; Inkaso</h3>
                    <button type="button"
                            @click="closeScanModal()"
                            class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer"
                            title="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode BSK Inkaso / Kode Agen / Nama Agen</label>
                        <div class="relative">
                            <input type="text"
                                   x-ref="barcodeInput"
                                   x-model="scanInput"
                                   @keydown.enter.prevent="processBarcode(scanInput)"
                                   placeholder="Scan barcode atau ketik kode..."
                                   class="w-full h-11 text-sm font-mono font-bold pl-10 pr-24 rounded-xl border border-slate-300 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 text-slate-900 placeholder:text-slate-400 bg-white transition">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            <button type="button"
                                    @click="processBarcode(scanInput)"
                                    :disabled="isScanning"
                                    class="absolute right-1.5 top-1.5 h-8 px-3.5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-lg transition disabled:opacity-50 cursor-pointer">
                                <span x-show="!isScanning">Proses</span>
                                <span x-show="isScanning" x-cloak>Mencari...</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="scanError" x-transition class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2 font-bold text-rose-800 text-xs sm:text-sm">
                                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span x-text="scanErrorTitle || 'Perhatian Pemindai'"></span>
                            </div>
                            <button type="button" @click="scanError = ''" class="text-rose-500 hover:text-rose-800 font-bold text-base leading-none cursor-pointer">&times;</button>
                        </div>
                        <div class="text-xs leading-relaxed text-slate-700" x-html="scanError"></div>
                    </div>

                    @include('pages.kasir.penerimaan.partials.qr-camera-panel', [
                        'readerId' => 'reader-camera-sirkulasi',
                        'tempReaderId' => 'temp-reader-sirkulasi',
                    ])
                </div>

                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end shrink-0">
                    <button type="button" @click="closeScanModal()" class="h-10 px-4 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Overlay Loading Saat Auto-Submit -->
        <div x-cloak x-show="isAutoSubmitting" class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-xl p-6 max-w-sm w-full shadow-2xl border border-slate-200 flex flex-col items-center text-center space-y-4">
                <div class="w-12 h-12 rounded-lg bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-600 flex items-center justify-center shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">QR Code Berhasil Dipindai!</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Memproses setoran agen koran otomatis ke Kas Masuk...</p>
                </div>
                <div class="w-full bg-slate-50 p-3 rounded-lg border border-slate-200 text-xs space-y-1 num text-left">
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-sans">Kode Agen:</span>
                        <span class="font-bold text-kp-blue-700" x-text="autoSubmitInfo.kode"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-sans">Nama Agen:</span>
                        <span class="font-bold text-slate-800 truncate max-w-[180px]" x-text="autoSubmitInfo.agen"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-1">
                        <span class="text-slate-500 font-sans">Nominal:</span>
                        <span class="font-bold text-slate-900">Rp <span x-text="formatRp(autoSubmitInfo.nominal)"></span></span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
