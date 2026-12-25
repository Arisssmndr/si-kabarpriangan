<x-app-layout>
    <script>
    function kasirIklanApp() {
        return {
            showModal: false,
            showRiwayatModal: false,
            showScanModal: false,
            scanInput: '',
            isScanning: false,
            scanError: '',
            scanErrorTitle: '',
            scanToast: '',
            scanToastType: 'success',
            isSubmitting: false,
            unpaidOptions: @json($unpaidIklanSelect ?? []),
            selectedUnpaidKey: '',
            riwayatFaktur: {
                no_faktur: '', media: '', nama_klien: '', sales: '', tanggal_muat: '',
                total_tagihan: 0, sudah_dibayar: 0, belum_ditarik: 0, sisa_piutang: 0,
                is_pulled_akuntansi: false, riwayat_bayar: [],
            },
            pendingInkasoCount: {{ (int) ($pendingInkasoIklanCount ?? 0) }},
            scannedQueue: @json($scannedPendingBsk ?? []),
            selectedBskIds: @json(($scannedPendingBsk ?? collect())->pluck('id')->values()),
            showBskModal: false,
            showRejectBskModal: false,
            batchConfirmChecked: false,
            batchCatatanKasir: 'Fisik uang dan bukti transfer cocok serta telah diverifikasi oleh Kasir.',
            bskModalData: {
                id: null, noBsk: '', petugas: '', waktuTerima: '', scannedAt: '',
                noFaktur: '', tanggalFaktur: '-', jatuhTempo: '-',
                kodeAgen: '', wilayah: '-', alamat: '-', telepon: '-',
                kategori: 'iklan', customer: '', nominal: 0, keterangan: '-', metode: 'TUNAI',
                totalTagihan: 0, totalTerbayarResmi: 0, sisaPiutang: 0,
                unpulledPending: 0, sisaTersedia: 0, pembayaranKe: 1, riwayatPembayaran: [],
            },
            rejectBskData: { id: null, noBsk: '', customer: '' },
            ...(window.createQrCameraScannerMixin ? window.createQrCameraScannerMixin({
                readerId: 'reader-camera-iklan',
                tempReaderId: 'temp-reader-iklan',
                manualInputLabel: 'Nomor Faktur / No. BSK',
            }) : {}),
            autoProcess: true,
            isAutoSubmitting: false,
            autoSubmitInfo: { faktur: '', customer: '', nominal: 0 },
            showCetakModal: false,
            async refreshInkasoBadge() {
                try {
                    const res = await fetch(`{{ route('kasir.penerimaan.inkaso.badge-counts') }}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const json = await res.json();
                    this.pendingInkasoCount = Number(json.iklan_pending ?? 0);
                } catch (e) {}
            },
            init() {
                this.refreshInkasoBadge();
                setInterval(() => this.refreshInkasoBadge(), 8000);
                window.addEventListener('focus', () => this.refreshInkasoBadge());
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) this.refreshInkasoBadge();
                });
                window.addEventListener('open-cetak-modal', () => {
                    this.showCetakModal = true;
                });

                // Global shortcut (F2 untuk buka kamera) & physical barcode scanner listener (laser USB/Bluetooth)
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
                            this.showModal = false;
                            this.openScanModal(true);
                        }
                        return;
                    }
                    if (e.key === 'Escape' && this.showScanModal) {
                        e.preventDefault();
                        this.closeScanModal();
                        return;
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
            bayarForm: { 
                type: '', 
                id: '', 
                faktur: '', 
                customer: '', 
                tanggalMuat: '',
                totalTagihan: 0,
                sisa: 0, 
                nominal: 0, 
                isInstansiTax: false,
                potonganPajak: 0,
                dpp: 0,
                ppn11: 0,
                pph23: 0,
                metode: 'tunai',
                bankTujuan: 'Bank BJB Cabang Tasikmalaya',
                noRef: '',
                petugasInkaso: '{{ Auth::user()->name }}',
                keterangan: ''
            },
            openManualModal() {
                this.selectedUnpaidKey = '';
                this.bayarForm = {
                    type: '',
                    id: '',
                    faktur: '-',
                    customer: '-',
                    tanggalMuat: '-',
                    totalTagihan: 0,
                    sisa: 0,
                    nominal: 0,
                    isInstansiTax: false,
                    potonganPajak: 0,
                    dpp: 0,
                    ppn11: 0,
                    pph23: 0,
                    metode: 'tunai',
                    bankTujuan: 'Bank BJB Cabang Tasikmalaya',
                    noRef: '',
                    petugasInkaso: '{{ Auth::user()->name }}',
                    keterangan: ''
                };
                if (this.unpaidOptions.length > 0) {
                    this.selectedUnpaidKey = this.unpaidOptions[0].key;
                    this.selectManualFaktur(this.selectedUnpaidKey);
                }
                this.showModal = true;
            },
            selectManualFaktur(key) {
                const found = this.unpaidOptions.find((o) => o.key === key);
                if (!found) return;
                this.bayarForm.type = found.type;
                this.bayarForm.id = found.id;
                this.bayarForm.faktur = found.no_faktur;
                this.bayarForm.customer = found.customer;
                this.bayarForm.tanggalMuat = found.tanggal_muat || '-';
                this.bayarForm.totalTagihan = Number(found.total_tagihan) || 0;
                this.bayarForm.sisa = Number(found.sisa_piutang) || 0;
                this.bayarForm.nominal = Number(found.sisa_piutang) || 0;
                this.bayarForm.keterangan = 'Pelunasan Iklan ' + found.no_faktur;
                this.recalculateTax();
            },
            openRiwayatFaktur(item) {
                this.riwayatFaktur = item;
                this.showRiwayatModal = true;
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
                if (!window._pasteBarcodeHandlerIklan) {
                    window._pasteBarcodeHandlerIklan = (e) => {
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
                    window.addEventListener('paste', window._pasteBarcodeHandlerIklan);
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
                } catch(e) {}
            },
            formatRp(val) {
                return new Intl.NumberFormat('id-ID').format(Number(val) || 0);
            },
            get isAllScannedSelected() {
                return this.scannedQueue.length > 0 && this.selectedBskIds.length === this.scannedQueue.length;
            },
            toggleSelectAllScanned() {
                this.selectedBskIds = this.isAllScannedSelected ? [] : this.scannedQueue.map((item) => item.id);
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
                    petugas: item.petugas_nama || '-',
                    waktuTerima: item.waktu_terima || '-',
                    scannedAt: item.scanned_at || '-',
                    noFaktur: item.no_faktur || '-',
                    tanggalFaktur: item.tanggal_faktur || '-',
                    jatuhTempo: item.jatuh_tempo || '-',
                    kodeAgen: item.kode_agen || '-',
                    wilayah: item.wilayah || '-',
                    alamat: item.alamat_pembayar || '-',
                    telepon: item.telepon_pembayar || '-',
                    kategori: item.kategori || 'iklan',
                    customer: item.nama_pembayar || '-',
                    nominal: parseFloat(item.nominal_titipan) || 0,
                    keterangan: item.keterangan_angsuran || '-',
                    metode: item.metode_bayar || 'TUNAI',
                    totalTagihan: parseFloat(item.total_tagihan) || 0,
                    totalTerbayarResmi: parseFloat(item.total_terbayar_resmi) || 0,
                    sisaPiutang: parseFloat(item.sisa_piutang_faktur) || 0,
                    unpulledPending: parseFloat(item.unpulled_pending_faktur) || 0,
                    sisaTersedia: parseFloat(item.sisa_tersedia_faktur) || 0,
                    pembayaranKe: parseInt(item.pembayaran_ke || 1, 10),
                    riwayatPembayaran: Array.isArray(item.riwayat_pembayaran) ? item.riwayat_pembayaran : [],
                };
                this.showBskModal = true;
            },
            openRejectBskModal(item) {
                this.rejectBskData = { id: item.id, noBsk: item.no_bsk, customer: item.nama_pembayar };
                this.showRejectBskModal = true;
            },
            async removeScannedItem(item) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                try {
                    const res = await fetch(item.unstage_url || `{{ url('kasir/penerimaan/inkaso') }}/${item.id}/scan-queue`, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    });
                    if (res.ok) {
                        this.scannedQueue = this.scannedQueue.filter((q) => Number(q.id) !== Number(item.id));
                        this.selectedBskIds = this.selectedBskIds.filter((id) => Number(id) !== Number(item.id));
                        this.scanToastType = 'info';
                        this.scanToast = `BSK ${item.no_bsk} berhasil dikeluarkan dari daftar antrean.`;
                    }
                } catch (e) {}
            },
            async processBarcode(code) {
                code = (code || this.scanInput || '').trim();
                if (!code) {
                    this.scanErrorTitle = 'Input Kosong';
                    this.scanError = 'Silakan scan QR Code BSK Inkaso atau masukkan nomor faktur iklan terlebih dahulu.';
                    return;
                }
                this.isScanning = true;
                this.scanError = '';
                this.scanErrorTitle = '';
                try {
                    let bskToken = '';
                    if (code.startsWith('{') && code.endsWith('}')) {
                        try {
                            const parsed = JSON.parse(code);
                            bskToken = (parsed.no_bsk || parsed.barcode_token || '').trim();
                        } catch (e) {}
                    }
                    if (!bskToken) {
                        const bskMatch = code.match(/(BSK-[A-Z0-9_-]+)/i);
                        if (bskMatch) {
                            bskToken = bskMatch[1].toUpperCase();
                        }
                    }

                    // 1. Jika QR berasal dari BSK Inkaso -> masukkan ke antrean tabel untuk dicek & approve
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
                                : `${d.no_bsk} — ${d.nama_pembayar} (Rp ${this.formatRp(d.nominal_titipan)}) berhasil masuk antrean approve.`;
                            this.refreshInkasoBadge();
                            this.closeScanModal();
                            this.scanInput = '';
                        } else {
                            this.scanToast = '';
                            this.scanErrorTitle = (resStage.status === 409 || jsonStage.already_scanned)
                                ? 'QR Code Sudah Pernah Di-scan'
                                : 'Data Tidak Ditemukan';
                            this.scanError = jsonStage.message || `Data QR Code atau nomor BSK '${bskToken}' tidak ditemukan.`;
                        }
                        return;
                    }

                    // 2. Scan Faktur Iklan langsung (QR KP1 atau nomor faktur)
                    const res = await fetch(`{{ route('kasir.api.scan-iklan') }}?barcode=${encodeURIComponent(code)}`);
                    const json = await res.json();
                    if (res.ok && json.success && json.data) {
                        this.playBeep();
                        const d = json.data;
                        const sisaPiutang = Number(d.sisa_piutang) || 0;
                        const totalTagihan = Number(d.total_tagihan) || 0;
                        const nominal = sisaPiutang > 0 ? sisaPiutang : totalTagihan;

                        if (sisaPiutang <= 0) {
                            this.scanErrorTitle = 'Faktur Sudah Lunas / Sudah Dibayar';
                            this.scanError = `Faktur ${d.no_faktur} (${d.customer}) sudah lunas dan tidak perlu diinput 2 kali.`;
                            this.isScanning = false;
                            return;
                        }

                        this.bayarForm = {
                            type: d.type,
                            id: d.id,
                            faktur: d.no_faktur,
                            customer: d.customer,
                            tanggalMuat: d.tanggal_muat || 'Hari ini',
                            totalTagihan: totalTagihan,
                            sisa: sisaPiutang,
                            nominal: nominal,
                            isInstansiTax: false,
                            potonganPajak: 0,
                            dpp: 0,
                            ppn11: 0,
                            pph23: 0,
                            metode: 'tunai',
                            bankTujuan: 'Bank BJB Cabang Tasikmalaya',
                            noRef: '',
                            petugasInkaso: '{{ Auth::user()->name }}',
                            keterangan: `Pelunasan Iklan ${d.no_faktur} (${d.customer})`
                        };
                        this.recalculateTax();
                        this.closeScanModal();

                        if (this.autoProcess) {
                            // LANGSUNG PROSES OTOMATIS:
                            this.isAutoSubmitting = true;
                            this.autoSubmitInfo = {
                                faktur: d.no_faktur,
                                customer: d.customer,
                                nominal: nominal
                            };

                            this.$nextTick(() => {
                                const form = document.getElementById('form-bayar-iklan');
                                if (form) {
                                    const typeInput = form.querySelector('[name="type"]');
                                    const idInput = form.querySelector('[name="id"]');
                                    const nominalInput = form.querySelector('[name="nominal_bayar"]');
                                    const metodeInput = form.querySelector('[name="metode_pembayaran"]');
                                    const petugasInput = form.querySelector('[name="petugas_inkaso"]');
                                    const keteranganInput = form.querySelector('[name="keterangan"]');

                                    if (typeInput) typeInput.value = d.type;
                                    if (idInput) idInput.value = d.id;
                                    if (nominalInput) nominalInput.value = nominal;
                                    if (metodeInput) metodeInput.value = 'tunai';
                                    if (petugasInput) petugasInput.value = '{{ Auth::user()->name }}';
                                    if (keteranganInput) keteranganInput.value = `Pelunasan Iklan ${d.no_faktur} (${d.customer})`;

                                    form.submit();
                                }
                            });
                        } else {
                            this.showModal = true;
                            this.$nextTick(() => {
                                const nomInput = document.querySelector('input[name="nominal_bayar"]');
                                if (nomInput) { nomInput.focus(); nomInput.select(); }
                            });
                        }
                    } else {
                        this.scanErrorTitle = (res.status === 409 || json.already_scanned)
                            ? 'QR Code Sudah Pernah Di-scan'
                            : 'Data Tidak Ditemukan';
                        this.scanError = json.message || 'Data QR Code atau faktur iklan tidak ditemukan.';
                    }
                } catch (err) {
                    this.scanErrorTitle = 'Gagal Membaca QR Code';
                    this.scanError = 'Terjadi kendala koneksi saat memindai QR Code: ' + (err.message || err);
                } finally {
                    this.isScanning = false;
                }
            },
            recalculateTax() {
                const nominal = Number(this.bayarForm.nominal) || 0;
                if (this.bayarForm.isInstansiTax) {
                    const ppnRate = {{ (float) \App\Models\SistemConfig::getPpnPersen() / 100 }};
                    const dpp = Math.round(nominal / (1 + ppnRate));
                    const ppn = Math.round(dpp * ppnRate);
                    const pph = Math.round(dpp * 0.02);
                    this.bayarForm.dpp = dpp;
                    this.bayarForm.ppn11 = ppn;
                    this.bayarForm.pph23 = pph;
                    this.bayarForm.potonganPajak = ppn + pph;
                } else {
                    this.bayarForm.dpp = 0;
                    this.bayarForm.ppn11 = 0;
                    this.bayarForm.pph23 = 0;
                }
            },
            get uangFisikBersih() {
                const nominal = Number(this.bayarForm.nominal) || 0;
                const pajak = Number(this.bayarForm.potonganPajak) || 0;
                return Math.max(0, nominal - pajak);
            },
            get sisaSetelahBayar() {
                const sisa = Number(this.bayarForm.sisa) || 0;
                const nominal = Number(this.bayarForm.nominal) || 0;
                return Math.max(0, sisa - nominal);
            }
        };
    }
    </script>
    <script>
        if (typeof Html5Qrcode === 'undefined') {
            document.write('<script src="{{ asset('js/html5-qrcode.min.js') }}"><\/script>');
        }
    </script>

    <div class="space-y-5 pb-10" x-data="kasirIklanApp()">

        <!-- Konten Halaman Kasir (Disembunyikan saat modal cetak aktif) -->
        <div class="space-y-5" :class="{ 'print:hidden no-print': showCetakModal }">

        <!-- Alert Flash Message -->
        @if(session('success'))
            <div class="p-4 bg-kp-blue-50 border border-kp-blue-200 rounded-xl text-xs font-semibold text-kp-blue-800 flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-kp-blue-500 hover:text-kp-blue-800 text-sm font-bold">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 bg-slate-100 border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-slate-500 hover:text-slate-800 text-sm font-bold">&times;</button>
            </div>
        @endif

        <!-- 1. Header Halaman Setoran Iklan (Selaras Header Sirkulasi) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Input Setoran Faktur Iklan
                        </h1>
                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            Kas Masuk (KI-01)
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Input setoran kas faktur iklan &amp; scan QR BSK Inkaso.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 shrink-0">
                <button type="button"
                        @click="openManualModal()"
                        class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Input Kas Masuk</span>
                </button>
                <a href="{{ route('kasir.penerimaan.iklan.approve-inkaso') }}"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-white hover:bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 text-xs sm:text-sm font-semibold rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Approve Inkaso</span>
                    <span class="inline-flex items-center justify-center shrink-0 rounded-full text-[11px] font-bold font-mono leading-none tabular-nums transition"
                          :class="pendingInkasoCount > 0 ? 'bg-rose-600 text-white' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200'"
                          :style="pendingInkasoCount >= 100 ? 'min-width:22px;height:22px;padding:0 6px;border-radius:9999px;' : 'width:22px;height:22px;border-radius:9999px;'"
                          x-text="pendingInkasoCount">{{ (int) ($pendingInkasoIklanCount ?? 0) }}</span>
                </a>
                @if(session('cetak_bkm'))
                    <button type="button" @click="showCetakModal = true" class="inline-flex items-center gap-2 h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Ulang BKM Terakhir</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- 2. KPI Finansial & Operasional (Selaras KPI Sirkulasi) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Nilai Tagihan</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($stats['total_tagihan'] ?? 0, 0, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">
                    {{ number_format($stats['total_faktur'] ?? 0) }} Faktur ({{ $stats['faktur_piutang'] ?? 0 }} Piutang &bull; {{ $stats['faktur_lunas'] ?? 0 }} Lunas)
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sisa Piutang di Tabel</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($stats['total_piutang'] ?? 0, 0, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">
                    Update resmi setelah tarik Akuntansi
                </span>
            </div>

            <div class="bg-white border border-amber-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-amber-800 uppercase tracking-wider">Kas Masuk Belum Ditarik</span>
                    <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold font-mono">{{ $totalBelumDitarikCount ?? 0 }}x</span>
                </div>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalBelumDitarikNominal ?? 0, 0, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">
                    Menunggu penarikan Divisi Akuntansi
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Terbayar &amp; Ditarik</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($stats['total_dibayar'] ?? 0, 0, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">
                    Sudah ditarik Akuntansi: <strong class="font-mono text-slate-700">{{ $totalSudahDitarikCount ?? 0 }}x</strong>
                </span>
            </div>
        </div>

        <!-- 3. Barcode / QR Code Scanner Bar (Terpisah, 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                </div>
                <div>
                    <span class="text-sm font-semibold text-slate-900 block">Scan QR Faktur / BSK Inkaso</span>
                    <span class="text-xs text-slate-500 block">Scan QR faktur atau nomor BSK Inkaso</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative flex-1 sm:w-72">
                    <input type="text" 
                           x-model="scanInput" 
                           @keydown.enter.prevent="processBarcode(scanInput)" 
                           placeholder="Scan BSK-INK-... / no faktur..." 
                           class="w-full h-11 px-3.5 pl-9 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                </div>

                <label class="inline-flex items-center gap-2 h-11 px-3.5 bg-slate-50 hover:bg-slate-100 rounded-xl border border-slate-300 text-xs text-slate-700 font-medium cursor-pointer transition select-none">
                    <input type="checkbox" x-model="autoProcess" class="rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-600 w-4 h-4">
                    <span>Auto-Proses</span>
                </label>

                <button type="button" 
                        @click="processBarcode(scanInput)" 
                        :disabled="isScanning"
                        class="h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer shadow-xs disabled:opacity-50">
                    <span x-show="!isScanning">Scan</span>
                    <span x-show="isScanning">Mencari...</span>
                </button>

                <button type="button" 
                        @click="openScanModal()" 
                        class="h-11 px-4 bg-white hover:bg-slate-50 active:bg-slate-100 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-300 transition flex items-center gap-1.5 cursor-pointer shadow-2xs"
                        title="Buka Kamera Scanner (F2)">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Kamera (F2)</span>
                </button>
            </div>
        </div>

        <!-- Inline toast saat hasil scan BSK masuk antrean -->
        <div x-show="scanToast" x-cloak
             class="p-3 border bg-kp-blue-50 border-kp-blue-200 text-kp-blue-900 rounded-xl text-xs flex items-center justify-between gap-2 shadow-2xs">
            <div class="flex items-center gap-2 font-semibold">
                <svg class="w-4 h-4 shrink-0 text-kp-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-text="scanToast"></span>
                <a href="{{ route('kasir.penerimaan.iklan.approve-inkaso') }}"
                   class="ml-1 px-2.5 py-0.5 rounded-md bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold transition">
                    Buka Approve Inkaso &rarr;
                </a>
            </div>
            <button type="button" @click="scanToast = ''" class="font-bold text-sm cursor-pointer">&times;</button>
        </div>

        <!-- Inline alert jika scan bermasalah / sudah pernah di-scan -->
        <div x-show="scanError && !showScanModal" x-cloak class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900 flex items-center justify-between gap-2 shadow-2xs">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span><strong x-text="scanErrorTitle ? scanErrorTitle + ': ' : ''"></strong><span x-text="scanError"></span></span>
            </div>
            <button type="button" @click="scanError = ''" class="text-amber-700 hover:text-amber-950 font-bold text-sm cursor-pointer">&times;</button>
        </div>

        <!-- 4. Filter Toolbar Mandiri (60-30-10 Palette) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs space-y-4" x-data="{ 
            periode: '{{ $periodeTipe ?? 'semua' }}'
        }">
            <form method="GET" action="{{ route('kasir.penerimaan.iklan') }}" class="space-y-4">
                <!-- Baris 1: Filter Status Tagihan + Pager Periode (Selaras Sirkulasi) -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3.5 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-slate-700 uppercase tracking-wider mr-1">
                            Status Tagihan:
                        </span>
                        <div class="inline-flex rounded-xl p-1 bg-slate-100 border border-slate-200 text-xs">
                            <label class="cursor-pointer px-3.5 py-1.5 rounded-lg font-medium transition-all {{ ($statusPiutang ?? 'belum_lunas') === 'belum_lunas' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                <input type="radio" name="status_piutang" value="belum_lunas" {{ ($statusPiutang ?? 'belum_lunas') === 'belum_lunas' ? 'checked' : '' }} onchange="this.form.submit()" class="sr-only">
                                <span>Belum Lunas (Piutang)</span>
                            </label>
                            <label class="cursor-pointer px-3.5 py-1.5 rounded-lg font-medium transition-all {{ ($statusPiutang ?? '') === 'lunas' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                <input type="radio" name="status_piutang" value="lunas" {{ ($statusPiutang ?? '') === 'lunas' ? 'checked' : '' }} onchange="this.form.submit()" class="sr-only">
                                <span>Sudah Lunas</span>
                            </label>
                            <label class="cursor-pointer px-3.5 py-1.5 rounded-lg font-medium transition-all {{ ($statusPiutang ?? '') === 'semua' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                <input type="radio" name="status_piutang" value="semua" {{ ($statusPiutang ?? '') === 'semua' ? 'checked' : '' }} onchange="this.form.submit()" class="sr-only">
                                <span>Semua Status</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if(($statusPiutang ?? 'belum_lunas') !== 'belum_lunas' || ($periodeTipe ?? 'semua') !== 'semua' || (($saluranMedia ?? 'semua') !== 'semua' && ($saluranMedia ?? 'semua') !== 'all') || !empty($search))
                            <span class="text-xs text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-medium flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-kp-blue-600"></span>
                                Filter Aktif
                            </span>
                            <a href="{{ route('kasir.penerimaan.iklan') }}" class="text-xs text-slate-500 hover:text-slate-800 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Reset Filter
                            </a>
                        @endif

                        <!-- Pager Navigasi Periode Bulan (Selaras Sirkulasi) -->
                        <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200 text-xs">
                            <a href="{{ route('kasir.penerimaan.iklan', array_merge(request()->except(['periode_tipe','bulan','tahun']), ['bulan_periode' => $prevMonth])) }}"
                               title="Bulan Sebelumnya"
                               class="p-1.5 text-slate-600 hover:text-slate-900 hover:bg-white rounded-lg transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </a>
                            <span class="px-2.5 py-1 font-bold text-slate-800 whitespace-nowrap">{{ $periodeLabel ?? 'Semua Periode' }}</span>
                            <a href="{{ route('kasir.penerimaan.iklan', array_merge(request()->except(['periode_tipe','bulan','tahun']), ['bulan_periode' => $nextMonth])) }}"
                               title="Bulan Selanjutnya"
                               class="p-1.5 text-slate-600 hover:text-slate-900 hover:bg-white rounded-lg transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Baris 2: Kontrol Filter Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Data</label>
                        <div class="relative">
                            <input type="text" name="search" value="{{ $search ?? '' }}" 
                                   placeholder="No. Faktur, Klien, atau Tanggal..." 
                                   class="w-full h-11 pl-9 pr-3 text-sm rounded-xl border border-slate-300 bg-white focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 text-slate-900 placeholder-slate-400 transition-all shadow-2xs">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Saluran Media</label>
                        <select name="saluran_media" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-normal text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                            <option value="semua" {{ in_array(($saluranMedia ?? 'semua'), ['semua', 'all', '']) ? 'selected' : '' }}>Semua Saluran Media</option>
                            <option value="koran" {{ ($saluranMedia ?? '') === 'koran' ? 'selected' : '' }}>Koran Cetak</option>
                            <option value="online" {{ ($saluranMedia ?? '') === 'online' ? 'selected' : '' }}>Media Online</option>
                            <option value="tv" {{ ($saluranMedia ?? '') === 'tv' ? 'selected' : '' }}>Priangan TV</option>
                            <option value="paket" {{ ($saluranMedia ?? '') === 'paket' ? 'selected' : '' }}>Paket Media</option>
                            <option value="faktur" {{ ($saluranMedia ?? '') === 'faktur' ? 'selected' : '' }}>Faktur Iklan</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Periode Waktu</label>
                        <select name="periode_tipe" x-model="periode" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-normal text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                            <option value="semua">Semua Waktu</option>
                            <option value="hari">Per Hari (Tanggal)</option>
                            <option value="bulan">Per Bulan</option>
                            <option value="tahun">Per Tahun</option>
                        </select>
                    </div>

                    <div class="sm:col-span-3 flex items-center gap-2">
                        <div x-show="periode === 'hari'" class="w-full">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pilih Tanggal</label>
                            <input type="date" name="tanggal" value="{{ $tanggalFilter ?? date('Y-m-d') }}" :disabled="periode !== 'hari'" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-normal text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        </div>

                        <div x-show="periode === 'bulan'" class="w-full grid grid-cols-2 gap-1.5">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bulan</label>
                                <select name="bulan" :disabled="periode !== 'bulan'" class="w-full h-11 px-2.5 bg-white border border-slate-300 rounded-xl text-sm font-normal text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                    @foreach([
                                        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
                                        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
                                        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
                                    ] as $blnNum => $blnLabel)
                                        <option value="{{ $blnNum }}" {{ (string)($bulanFilter ?? '') === (string)$blnNum || (int)($bulanFilter ?? 0) === (int)$blnNum ? 'selected' : '' }}>
                                            {{ $blnLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tahun</label>
                                <select name="tahun" :disabled="periode !== 'bulan'" class="w-full h-11 px-2.5 bg-white border border-slate-300 rounded-xl text-sm font-normal text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                    @for($y = (int)date('Y') + 1; $y >= 2020; $y--)
                                        <option value="{{ $y }}" {{ (int)($tahunFilter ?? date('Y')) === $y ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <div x-show="periode === 'tahun'" class="w-full">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pilih Tahun</label>
                            <select name="tahun" :disabled="periode !== 'tahun'" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-normal text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                @for($y = (int)date('Y') + 1; $y >= 2020; $y--)
                                    <option value="{{ $y }}" {{ (int)($tahunFilter ?? date('Y')) === $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>

                        <div :class="periode === 'semua' ? 'w-full' : 'shrink-0'">
                            <label class="block text-sm font-semibold text-transparent mb-1.5 select-none">Aksi</label>
                            <button type="submit" class="w-full h-11 px-5 inline-flex items-center justify-center gap-1.5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-semibold text-sm rounded-xl transition shadow-xs cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                                <span>Terapkan</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- 5. Tabel View-Only Daftar Saldo Piutang Faktur Iklan (Selaras Sirkulasi) -->
        <div id="tabel-faktur-iklan" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden scroll-mt-6">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Saldo Piutang Faktur Iklan</h2>
                    <p class="text-xs text-slate-500">Klik No. Faktur untuk melihat rincian &amp; riwayat pembayaran. Data diperbarui sesuai tarikan Akuntansi.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-white text-slate-700 border border-slate-200 shrink-0 self-start sm:self-auto">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Hanya View ({{ $fakturList->count() }} Faktur)</span>
                </span>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-kp-blue-600 text-white font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Tgl Muat</th>
                            <th class="py-3 px-3.5">Saluran Media</th>
                            <th class="py-3 px-3.5">Kode Rekening</th>
                            <th class="py-3 px-3.5">Nama Pemasang</th>
                            <th class="py-3 px-3.5">Sales / AE</th>
                            <th class="py-3 px-3.5 text-right w-36">Total Tagihan</th>
                            <th class="py-3 px-3.5 text-right w-36">Terbayar (Ditarik)</th>
                            <th class="py-3 px-3.5 text-right w-36">Sisa Piutang</th>
                            <th class="py-3 px-3.5 text-center">Status Piutang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($fakturList as $idx => $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700 text-sm">
                                <button type="button"
                                        @click='openRiwayatFaktur(@json($item))'
                                        class="hover:underline text-left cursor-pointer"
                                        title="Klik untuk melihat riwayat pembayaran & status Akuntansi {{ $item->no_faktur }}">
                                    {{ $item->no_faktur }}
                                </button>
                            </td>
                            <td class="py-3.5 px-3.5 text-slate-600 font-mono font-normal">
                                {{ \Carbon\Carbon::parse($item->tanggal_muat)->format('d/m/Y') }}
                            </td>
                            <td class="py-3.5 px-3.5">
                                @if($item->type === 'koran')
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        Koran Cetak
                                    </span>
                                @elseif($item->type === 'online')
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                        Media Online
                                    </span>
                                @elseif($item->type === 'tv')
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        Priangan TV
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                        {{ $item->media }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3.5 font-mono text-slate-600 font-normal">
                                {{ $item->kode_rekening ?? 'AG-01-xxx' }}
                            </td>
                            <td class="py-3.5 px-3.5 font-semibold text-slate-900" title="{{ $item->deskripsi_tayang ?? '' }}">
                                {{ $item->nama_klien }}
                            </td>
                            <td class="py-3.5 px-3.5 text-slate-600 font-normal">
                                {{ $item->sales }}
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                    <span class="text-slate-400 font-normal select-none">Rp</span>
                                    <span class="font-normal text-slate-700 tabular-nums">{{ number_format($item->total_tagihan, 0, ',', '.') }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                    <span class="text-slate-400 font-normal select-none">Rp</span>
                                    <span class="font-semibold {{ $item->sudah_dibayar > 0 ? 'text-kp-blue-700' : 'text-slate-400' }} tabular-nums">{{ number_format($item->sudah_dibayar, 0, ',', '.') }}</span>
                                </div>
                                @if(($item->belum_ditarik ?? 0) > 0)
                                    <div class="text-[11px] font-mono font-semibold text-amber-700 text-right mt-0.5">
                                        + Rp {{ number_format($item->belum_ditarik, 0, ',', '.') }} (Belum ditarik)
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                    <span class="text-slate-400 font-normal select-none">Rp</span>
                                    <span class="font-semibold {{ $item->sisa_piutang > 0 ? 'text-slate-900' : 'text-slate-400' }} tabular-nums">{{ number_format($item->sisa_piutang, 0, ',', '.') }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-3.5 text-center">
                                @if($item->sisa_piutang > 0)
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
                            <td colspan="11" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data faktur iklan yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Input Setoran Kas / Terbitkan BKM -->
        <div x-cloak x-show="showModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showModal = false" class="bg-white rounded-2xl max-w-xl w-full max-h-[92vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 shrink-0 bg-slate-50">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-kp-blue-600 text-white flex items-center justify-center shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </span>
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Terbitkan Bukti Kas Masuk (BKM)</h4>
                            <p class="text-xs text-slate-500">Pencatatan kas masuk & pelunasan faktur piutang iklan</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="showModal = false; openScanModal()" class="px-2.5 py-1 text-xs bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-lg border border-slate-300 transition flex items-center gap-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            <span>Scan QR</span>
                        </button>
                        <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none cursor-pointer">&times;</button>
                    </div>
                </div>

                <form id="form-bayar-iklan" method="POST" action="{{ route('kasir.penerimaan.iklan.store') }}" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    <input type="hidden" name="type" :value="bayarForm.type">
                    <input type="hidden" name="id" :value="bayarForm.id">

                    <div class="flex-1 overflow-y-auto px-5 py-4 space-y-3.5">
                        <!-- Pilih Faktur Piutang Iklan bila input dari tombol + Input Kas Masuk -->
                        <div x-show="unpaidOptions.length > 0">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Faktur Piutang Iklan</label>
                            <select x-model="selectedUnpaidKey" @change="selectManualFaktur(selectedUnpaidKey)"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-xs text-slate-900 font-medium focus:outline-none focus:border-kp-blue-600">
                                <option value="">-- Pilih Faktur Iklan / Scan QR --</option>
                                <template x-for="opt in unpaidOptions" :key="opt.key">
                                    <option :value="opt.key" x-text="opt.no_faktur + ' — ' + opt.customer + ' (Sisa: Rp ' + formatRp(opt.sisa_piutang) + ')'"></option>
                                </template>
                            </select>
                        </div>

                        <!-- Info Tagihan -->
                        <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 text-xs space-y-1.5">
                            <div class="flex justify-between">
                                <span class="text-slate-500">No. Faktur:</span>
                                <span class="font-mono font-bold text-kp-blue-700" x-text="bayarForm.faktur"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Pemasang / Klien:</span>
                                <span class="font-semibold text-slate-900" x-text="bayarForm.customer"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Sisa Piutang Saat Ini:</span>
                                <span class="font-mono font-bold text-slate-900">Rp <span x-text="new Intl.NumberFormat('id-ID').format(bayarForm.sisa)"></span></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Tanggal Muat:</span>
                                <span class="font-medium text-slate-800" x-text="bayarForm.tanggalMuat"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Divisi & Dokumen</label>
                                <div class="h-9 px-3 bg-white rounded-lg border border-slate-200 font-semibold text-slate-800 flex items-center justify-between text-xs">
                                    <span>Divisi Iklan (KI-01)</span>
                                    <span class="text-[10px] px-1.5 py-0.5 rounded font-mono font-bold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200"
                                          x-text="(bayarForm.metode === 'transfer' || bayarForm.metode === 'qris') ? 'BBM' : 'BKM'"></span>
                                </div>
                            </div>
                            <div>
                                @php $akunPiutangIklanView = app(\App\Services\AccountingService::class)->getMappedAccount('piutang_iklan'); @endphp
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Perkiraan (COA)</label>
                                <input type="hidden" name="kode_perkiraan" value="{{ $akunPiutangIklanView['kode'] }}">
                                <input type="text" value="{{ $akunPiutangIklanView['kode'] }} ({{ $akunPiutangIklanView['nama'] }})" readonly
                                       class="w-full h-9 px-2.5 rounded-lg border border-slate-200 font-mono text-xs text-slate-600 bg-slate-100 cursor-not-allowed">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Blanko (Opsional)</label>
                                <input type="text" name="no_blanko" placeholder="BLK-01982" 
                                       class="w-full h-9 px-3 rounded-lg border border-slate-300 font-mono text-xs text-slate-800 focus:outline-none focus:border-kp-blue-600 bg-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Petugas Inkaso</label>
                                <select name="petugas_inkaso" x-model="bayarForm.petugasInkaso" class="w-full h-10 px-3 rounded-xl border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 bg-white">
                                    @foreach($petugasInkasoList as $petugas)
                                        <option value="{{ $petugas->name }}">{{ $petugas->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembayaran</label>
                                <select name="metode_pembayaran" x-model="bayarForm.metode" class="w-full h-10 px-3 rounded-xl border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 bg-white">
                                    <option value="tunai">Tunai Kasir (Fisik BKM)</option>
                                    <option value="transfer">Transfer Bank (BBM + KO-09)</option>
                                    <option value="qris">QRIS / E-Wallet Resmi (BBM + KO-09)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Otorisasi Manajer</label>
                                <input type="text" name="manager_otorisasi" value="Manajer Keuangan" required
                                       class="w-full h-10 px-3 rounded-xl border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 bg-white font-medium">
                            </div>
                        </div>

                        <!-- Input Khusus Transfer -->
                        <div x-show="bayarForm.metode === 'transfer' || bayarForm.metode === 'qris'" class="p-3.5 bg-slate-50 rounded-xl border border-slate-200 space-y-2.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Tujuan Rekening</label>
                                    @php $daftarBankCoa = app(\App\Services\AccountingService::class)->getBankAccountsFromCoa(); @endphp
                                    <select name="bank_tujuan" x-model="bayarForm.bankTujuan" class="w-full h-9 px-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 bg-white">
                                        @forelse($daftarBankCoa as $bCoa)
                                            <option value="{{ $bCoa->kode_perkiraan }} - {{ $bCoa->nama_perkiraan }}">{{ $bCoa->kode_perkiraan }} — {{ $bCoa->nama_perkiraan }}</option>
                                        @empty
                                            <option value="Bank BJB Cabang Tasikmalaya">Bank BJB</option>
                                            <option value="Bank BCA Cab Tasikmalaya">Bank BCA</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Bukti Transfer</label>
                                    <input type="text" name="no_referensi_transfer" x-model="bayarForm.noRef" placeholder="TRF-BJB-984128" 
                                           class="w-full h-9 px-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-800 font-mono bg-white">
                                </div>
                            </div>
                            <div class="text-xs text-slate-600 bg-white p-2.5 rounded-lg border border-slate-200 flex items-center gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-800 font-mono font-bold text-[10px] shrink-0">DOUBLE-ENTRY KO-09</span>
                                <span>Penerimaan KI-01 (BBM) otomatis mencatat Pengeluaran Penyeimbang Setor Bank (KO-09) agar kas fisik tetap seimbang.</span>
                            </div>
                        </div>

                        <!-- Nominal Tagihan Dibayar -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-semibold text-slate-700">Nilai Tagihan / Faktur yang Dibayar (Rp)</label>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md"
                                      :class="sisaSetelahBayar > 0 ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200'"
                                      x-text="sisaSetelahBayar > 0 ? 'CICILAN SEBAGIAN' : 'PELUNASAN PENUH'"></span>
                            </div>
                            <input type="number" name="nominal_bayar" x-model="bayarForm.nominal" @input="recalculateTax()" required min="1" 
                                   class="w-full h-11 px-3.5 text-base font-mono font-bold rounded-xl border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-slate-900 bg-white">
                            <span class="text-xs text-slate-500 mt-1 block">Otomatis menampilkan Sisa Piutang terbaru. Ubah nominal jika membayar cicilan sebagian.</span>
                        </div>

                        <!-- Kuitansi Sementara jika Cicilan Sebagian -->
                        <div x-show="sisaSetelahBayar > 0" x-transition class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700">Nomor Kuitansi Sementara (Cicilan)</label>
                            <input type="text" name="no_kuitansi_sementara" placeholder="Kosongkan untuk auto-generate (Contoh: KS-202611-0001)"
                                   class="w-full h-9 px-3 rounded-lg border border-slate-300 font-mono text-xs text-slate-900 bg-white focus:outline-none focus:border-kp-blue-600">
                            <p class="text-[11px] text-slate-500">SOP Penerimaan: Pembayaran cicilan menggunakan referensi Kuitansi Sementara (Faktur asli masih ditahan).</p>
                        </div>

                        <!-- Checkbox Toggle WAPU -->
                        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2.5">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" name="is_instansi_tax" value="1" x-model="bayarForm.isInstansiTax" @change="recalculateTax()" 
                                       class="mt-0.5 rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-600 w-4 h-4">
                                <div class="text-xs">
                                    <span class="font-semibold text-slate-900 block">Potong Pajak Dinas / Instansi Pemerintah (WAPU)</span>
                                    <span class="text-slate-500">DPRD, Pemkot, Setda, Diskominfo (Kewajiban potong PPN 11% & PPh 23 2% dari DPP)</span>
                                </div>
                            </label>

                            <div x-show="bayarForm.isInstansiTax" x-transition class="pt-2 border-t border-slate-200 space-y-2 text-xs">
                                <div class="grid grid-cols-3 gap-2 bg-white p-2.5 rounded-lg border border-slate-200 font-mono">
                                    <div>
                                        <span class="text-[10px] text-slate-500 block">DPP (Dasar Pajak)</span>
                                        <span class="font-bold text-slate-900">Rp <span x-text="new Intl.NumberFormat('id-ID').format(bayarForm.dpp)"></span></span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-slate-500 block">PPN 11%</span>
                                        <span class="font-bold text-slate-900">Rp <span x-text="new Intl.NumberFormat('id-ID').format(bayarForm.ppn11)"></span></span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-slate-500 block">PPh 23 (2%)</span>
                                        <span class="font-bold text-slate-900">Rp <span x-text="new Intl.NumberFormat('id-ID').format(bayarForm.pph23)"></span></span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between px-1 text-xs">
                                    <span class="text-slate-600 font-medium">Total Potongan Beban Pajak:</span>
                                    <span class="font-bold font-mono text-slate-900">Rp <span x-text="new Intl.NumberFormat('id-ID').format(bayarForm.potonganPajak)"></span></span>
                                </div>
                                <div class="p-2.5 bg-kp-blue-50 rounded-xl border border-kp-blue-200 flex items-center justify-between text-xs">
                                    <span class="font-semibold text-kp-blue-900">Uang Fisik Diterima Kasir:</span>
                                    <span class="font-mono font-bold text-sm text-kp-blue-700">Rp <span x-text="new Intl.NumberFormat('id-ID').format(uangFisikBersih)"></span></span>
                                </div>
                            </div>
                        </div>

                        <!-- Potongan Pajak Manual jika Non-Instansi -->
                        <div x-show="!bayarForm.isInstansiTax">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Potongan Pajak Lainnya / Manual (Rp)</label>
                            <input type="number" name="potongan_pajak" x-model="bayarForm.potonganPajak" min="0" placeholder="0" 
                                   class="w-full h-10 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-slate-900">
                        </div>

                        <!-- Live Calculation Preview -->
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                            <div class="flex justify-between items-center text-slate-600">
                                <span>Sisa Piutang Setelah Transaksi Ini:</span>
                                <span class="font-bold font-mono text-sm text-slate-900">
                                    Rp <span x-text="new Intl.NumberFormat('id-ID').format(sisaSetelahBayar)"></span>
                                    <span class="text-xs ml-1 font-semibold text-kp-blue-700" x-text="sisaSetelahBayar === 0 ? '(Lunas - Siap Cair Komisi)' : '(Sisa Piutang)'"></span>
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Tambahan (Opsional)</label>
                            <input type="text" name="keterangan" x-model="bayarForm.keterangan" placeholder="Catatan bukti kas masuk..." 
                                   class="w-full h-10 px-3 rounded-xl border border-slate-300 focus:outline-none focus:border-kp-blue-600 text-xs text-slate-900">
                        </div>
                    </div>

                    <!-- Footer Action Buttons -->
                    <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2 shrink-0">
                        <button type="button" @click="showModal = false" class="h-10 px-4 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" :disabled="!bayarForm.id" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs rounded-xl transition shadow-2xs disabled:opacity-50">
                            Simpan &amp; Terbitkan BKM
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div>

        <!-- Modal Read-Only Riwayat Pembayaran & Status Akuntansi Faktur -->
        <div x-cloak x-show="showRiwayatModal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showRiwayatModal = false" class="bg-white rounded-2xl max-w-xl w-full shadow-xl border border-slate-200 flex flex-col max-h-[92vh] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-slate-900">Rincian &amp; Riwayat Faktur Iklan</h3>
                    <button type="button" @click="showRiwayatModal = false" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4 overflow-y-auto flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">No. Faktur</label>
                            <input type="text" :value="riwayatFaktur.no_faktur" readonly tabindex="-1" class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono font-bold text-kp-blue-700">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Status Akuntansi</label>
                            <input type="text" :value="riwayatFaktur.is_pulled_akuntansi ? 'Sudah Ditarik Akuntansi' : 'Belum Ditarik Akuntansi'" readonly tabindex="-1" class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Nama Pemasang</label>
                        <input type="text" :value="riwayatFaktur.nama_klien" readonly tabindex="-1" class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-900">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <span class="text-xs text-slate-500 block">Total Tagihan</span>
                            <span class="text-sm font-mono font-bold text-slate-900">Rp <span x-text="formatRp(riwayatFaktur.total_tagihan)"></span></span>
                        </div>
                        <div class="p-3 bg-kp-blue-50 border border-kp-blue-200 rounded-xl">
                            <span class="text-xs text-kp-blue-800 block">Terbayar (Ditarik)</span>
                            <span class="text-sm font-mono font-bold text-kp-blue-700">Rp <span x-text="formatRp(riwayatFaktur.sudah_dibayar)"></span></span>
                        </div>
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <span class="text-xs text-slate-500 block">Sisa Piutang</span>
                            <span class="text-sm font-mono font-bold text-slate-900">Rp <span x-text="formatRp(riwayatFaktur.sisa_piutang)"></span></span>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Riwayat Setoran Kasir / Akuntansi</label>
                        <div class="border border-slate-200 rounded-xl overflow-hidden text-xs">
                            <template x-if="!riwayatFaktur.riwayat_bayar || riwayatFaktur.riwayat_bayar.length === 0">
                                <div class="p-4 text-center text-slate-400">Belum ada catatan setoran kasir untuk faktur ini.</div>
                            </template>
                            <template x-for="rw in (riwayatFaktur.riwayat_bayar || [])" :key="rw.no_bukti">
                                <div class="px-4 py-2.5 border-b last:border-b-0 border-slate-100 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-mono font-bold text-slate-900" x-text="rw.no_bukti"></span>
                                        <span class="text-slate-500 ml-1.5" x-text="rw.tanggal + ' • ' + rw.metode"></span>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-mono font-bold text-slate-900">Rp <span x-text="formatRp(rw.nominal)"></span></div>
                                        <div class="text-[10px] font-semibold" :class="rw.is_pulled ? 'text-kp-blue-700' : 'text-amber-700'" x-text="rw.is_pulled ? 'Ditarik Akuntansi' : 'Menunggu Tarik'"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end">
                    <button type="button" @click="showRiwayatModal = false" class="h-11 px-5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Cetak Kuitansi / Bukti Kas Masuk (BKM) - Format Continuous Form Dot Matrix -->
        @if(session('cetak_bkm'))
        @php
            $bkm = session('cetak_bkm');
            $metodeBkm = strtoupper((string) ($bkm['metode'] ?? 'TUNAI'));
            $bankBkm = trim((string) ($bkm['bank'] ?? '-'));
            $tampilBankBkm = ($metodeBkm !== 'TUNAI' && $bankBkm !== '' && $bankBkm !== '-');
            $refKsBkm = trim((string) ($bkm['no_kuitansi_sementara'] ?? ''));
            $tampilRefKs = ($refKsBkm !== '' && $refKsBkm !== '-');
        @endphp
        <div x-cloak x-show="showCetakModal" class="modal-print-overlay fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showCetakModal = false" class="max-w-4xl w-full max-h-[92vh] flex flex-col">
                <!-- Action Bar Atas (Persis Foto ke-1) -->
                <div class="mb-3 flex items-center justify-between print:hidden no-print">
                    <button type="button" @click="showCetakModal = false" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition shadow-2xs font-sans cursor-pointer">
                        ← Kembali ke Daftar Setoran Iklan
                    </button>
                    <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-md transition cursor-pointer font-sans">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Lembar Kuitansi Iklan (Print / PDF)</span>
                    </button>
                </div>

                <!-- Lembar Dokumen Slip Dot Matrix Continuous Form -->
                <div class="print-document-sheet dot-matrix-container bg-white rounded-lg shadow-2xl overflow-y-auto border border-slate-300 flex font-dot-matrix text-black">
                    <!-- Lubang Kertas Continuous Form (Tractor Feed Kiri) -->
                    <div class="w-8 bg-slate-50 border-r border-dashed border-slate-300 py-6 flex flex-col items-center justify-between gap-4 select-none shrink-0 tractor-feed print:hidden">
                        @for ($i = 0; $i < 14; $i++)
                            <div class="w-2.5 h-2.5 rounded-full bg-slate-200 border border-slate-300"></div>
                        @endfor
                    </div>

                    <!-- Isi Slip Kuitansi -->
                    <div class="print-document-body flex-1 p-6 sm:p-8 text-[12px] leading-relaxed text-black">
                        <div class="text-left mb-3">
                            <h1 class="text-base sm:text-lg font-black tracking-wider uppercase font-dot-matrix text-black">
                                {{ ($bkm['jenis_dokumen'] ?? 'BKM') === 'BBM' ? 'BUKTI BANK MASUK (BBM) IKLAN HU. PRIANGAN' : 'KUITANSI SETORAN IKLAN (BKM) HU. PRIANGAN' }}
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
                                    <span class="font-bold">{{ $bkm['kode_perkiraan'] ?? '1.00.04.01.01.01' }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Terima Dari</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold uppercase">{{ $bkm['customer'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Petugas</span>
                                    <span class="mr-2">:</span>
                                    <span class="uppercase font-bold">{{ $bkm['penagih'] ?? 'KASIR LANGSUNG' }}</span>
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
                                    <span class="font-bold font-mono">{{ $bkm['no_bkm'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">No. Faktur</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold font-mono text-blue-900">{{ $bkm['faktur'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">Metode Bayar</span>
                                    <span class="mr-2">:</span>
                                    <span class="uppercase font-bold">{{ $metodeBkm }}{{ $tampilBankBkm ? ' (' . $bankBkm . ')' : '' }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">Tanggal</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold">{{ $bkm['tanggal'] }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-3"></div>

                        <div class="grid grid-cols-12 gap-x-3 gap-y-1 mb-3">
                            <div class="col-span-4 flex">
                                <span class="w-20 shrink-0 font-bold whitespace-nowrap">Kategori</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase">SETORAN IKLAN</span>
                            </div>
                            <div class="col-span-3 flex">
                                <span class="w-12 shrink-0 font-bold whitespace-nowrap">Tipe</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase">{{ $bkm['status_bayar'] ?? 'LUNAS' }}</span>
                            </div>
                            <div class="col-span-5 flex">
                                <span class="w-24 shrink-0 font-bold whitespace-nowrap">Keterangan</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase text-[11px] leading-tight">
                                    PEMBAYARAN FAKTUR IKLAN {{ $bkm['faktur'] }}{{ $tampilRefKs ? ' (REF: ' . $refKsBkm . ')' : '' }}
                                </span>
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-3"></div>

                        <div class="space-y-1 max-w-lg mb-4 font-bold">
                            <div class="flex justify-between">
                                <span>Brutto / Nilai Tagihan</span>
                                <span>Rp. {{ number_format($bkm['nominal'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Potongan Pajak (PPN / PPh 23)</span>
                                <span>Rp. {{ number_format($bkm['pajak'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Netto Diterima Kasir</span>
                                <span>Rp. {{ number_format($bkm['nominal_fisik'] ?? $bkm['nominal'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Sisa Piutang Faktur</span>
                                <span>Rp. {{ number_format($bkm['sisa_piutang'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                            <div class="border-t border-dashed border-black pt-1 flex justify-between text-sm font-black">
                                <span>Jumlah Total Diterima</span>
                                <span>Rp. {{ number_format($bkm['nominal_fisik'] ?? $bkm['nominal'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                            <div class="pt-1 text-[11px] italic font-bold">
                                <span class="not-italic">Terbilang :</span> # {{ $bkm['terbilang'] }} #
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-6"></div>

                        <div class="grid grid-cols-2 gap-4 items-end pt-2">
                            <div class="pl-4">
                                @if(($bkm['sisa_piutang'] ?? 0) <= 0)
                                    <div class="inline-block border-2 border-emerald-600 text-emerald-700 px-5 py-2 rounded-full font-black text-center rotate-[-4deg] opacity-90">
                                        <div class="text-[9px] uppercase tracking-widest">KABAR PRIANGAN</div>
                                        <div class="text-sm tracking-wider border-t border-b border-emerald-600 my-0.5 py-0.5">L U N A S</div>
                                        <div class="text-[8px] font-mono">DIVISI KEUANGAN - KASIR</div>
                                    </div>
                                @else
                                    <div class="inline-block border-2 border-cyan-700 text-cyan-800 px-5 py-2.5 rounded-full font-black text-center rotate-[-6deg] opacity-90">
                                        <div class="text-[9px] uppercase tracking-widest text-cyan-900">ANGSURAN IKLAN</div>
                                        <div class="text-xs tracking-wider border-t border-b border-cyan-700 my-0.5 py-0.5">Kabar Priangan</div>
                                        <div class="text-[8px] font-mono">DIVISI KEUANGAN</div>
                                    </div>
                                @endif
                            </div>

                            <div class="text-right flex flex-col gap-5">
                                <div>
                                    <p class="text-[11px] font-bold">Tasikmalaya, {{ date('d-m-Y') }}</p>
                                    <p class="text-[11px] font-semibold mt-0.5">Bagian Kasir,</p>
                                    <div class="h-10"></div>
                                    <p class="font-bold underline text-[11px] uppercase">{{ $bkm['kasir'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold">Penyetor / Pelanggan,</p>
                                    <div class="h-10"></div>
                                    <p class="font-bold underline text-[11px] uppercase">{{ $bkm['customer'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Lubang Kertas Continuous Form (Tractor Feed Kanan) -->
                    <div class="w-8 bg-slate-50 border-l border-dashed border-slate-300 py-6 flex flex-col items-center justify-between gap-4 select-none shrink-0 tractor-feed print:hidden">
                        @for ($i = 0; $i < 14; $i++)
                            <div class="w-2.5 h-2.5 rounded-full bg-slate-200 border border-slate-300"></div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Modal Aksi Scan QR Code Faktur Iklan (Gaya Sederhana & Selaras Standar Iklan) -->
        <div x-cloak x-show="showScanModal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="closeScanModal()" class="bg-white rounded-2xl max-w-lg w-full shadow-xl border border-slate-200 flex flex-col max-h-[92vh] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-slate-900">Scan QR Code Faktur Iklan</h3>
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
                    <!-- Scanner Laser / Keyboard Input Area -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode QR / Nomor Faktur</label>
                        <div class="relative">
                            <input type="text"
                                   x-ref="barcodeInput"
                                   x-model="scanInput"
                                   @keydown.enter.prevent="processBarcode(scanInput)"
                                   placeholder="Arahkan scanner QR atau ketik nomor faktur..."
                                   class="w-full h-11 text-sm font-mono font-bold pl-10 pr-24 rounded-xl border border-slate-300 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 text-slate-900 placeholder:text-slate-400 bg-white transition">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            <button type="button"
                                    @click="processBarcode(scanInput)"
                                    :disabled="isScanning"
                                    class="absolute right-1.5 top-1.5 h-8 px-3.5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-lg transition disabled:opacity-50 cursor-pointer">
                                <span x-show="!isScanning">Proses</span>
                                <span x-show="isScanning">Mencari...</span>
                            </button>
                        </div>
                    </div>

                    <!-- Error Alert -->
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
                        'readerId' => 'reader-camera-iklan',
                        'tempReaderId' => 'temp-reader-iklan',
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
            <div class="bg-white rounded-2xl p-6 max-w-sm w-full shadow-2xl border border-slate-200 flex flex-col items-center text-center space-y-4">
                <div class="w-12 h-12 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-600 flex items-center justify-center shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">QR Code Berhasil Dipindai!</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Memproses input setoran secara otomatis ke Buku Kas...</p>
                </div>
                <div class="w-full bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs space-y-1 font-mono text-left">
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-sans">No. Faktur:</span>
                        <span class="font-bold text-kp-blue-700" x-text="autoSubmitInfo.faktur"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-sans">Klien:</span>
                        <span class="font-bold text-slate-800 truncate max-w-[180px]" x-text="autoSubmitInfo.customer"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-1">
                        <span class="text-slate-500 font-sans">Nominal:</span>
                        <span class="font-bold text-slate-900">Rp <span x-text="new Intl.NumberFormat('id-ID').format(autoSubmitInfo.nominal)"></span></span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>