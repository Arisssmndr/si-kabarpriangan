<x-app-layout>
    <div class="space-y-5" x-data="{
        divisi: '{{ old('divisi', $selectedDivisi ?? '') }}',
        allCoa: {{ json_encode($allCoaByBidang) }},
        plafonByBidang: {{ json_encode($plafonByBidang) }},
        selectedKode: '{{ old('kode_perkiraan', '') }}',
        selectedNama: '{{ old('nama_perkiraan', '') }}',
        metodePencairan: '{{ old('metode_pencairan', 'tunai') }}',
        nominal: '{{ old('nominal_diajukan', '') }}',
        coaRows: [
            { kode: '{{ old('kode_perkiraan', '') }}', nama: '{{ old('nama_perkiraan', '') }}', nominal: '{{ old('nominal_diajukan', '') }}', rincian: '' }
        ],

        get currentCoaList() {
            if (!this.divisi || !this.allCoa[this.divisi]) return [];
            return this.allCoa[this.divisi];
        },
        get currentPlafon() {
            if (this.selectedCoaDetail) {
                return {
                    plafon: Number(this.selectedCoaDetail.alokasi || 0),
                    realisasi: Number(this.selectedCoaDetail.realisasi || 0),
                    sisa: Number(this.selectedCoaDetail.sisa || 0),
                    label: this.selectedCoaDetail.nama + ' (' + this.selectedCoaDetail.kode + ')',
                    isCoa: true
                };
            }
            if (!this.divisi || !this.plafonByBidang[this.divisi]) {
                return { plafon: 0, realisasi: 0, sisa: 0, label: '', isCoa: false };
            }
            return {
                ...this.plafonByBidang[this.divisi],
                label: 'Akumulasi Bidang',
                isCoa: false
            };
        },
        get isExceedPlafon() {
            if (!this.divisi) return false;
            const sisa = Number(this.currentPlafon?.sisa || 0);
            const nom = Number(this.nominal || 0);
            if (sisa <= 0) return true;
            return nom > sisa;
        },
        get exceedWarningMessage() {
            if (!this.divisi) return '';
            const sisa = Number(this.currentPlafon?.sisa || 0);
            const nom = Number(this.nominal || 0);
            const targetName = this.currentPlafon.isCoa ? 'perkiraan ' + this.currentPlafon.label : 'bidang ini';
            if (sisa <= 0) {
                return 'Sisa plafon RAB ' + targetName + ' telah habis (' + this.formatRupiah(sisa) + '). Pengajuan baru tidak dapat diproses!';
            }
            if (nom > sisa) {
                const selisih = nom - sisa;
                return 'Nominal pengajuan (' + this.formatRupiah(nom) + ') melebihi sisa plafon ' + targetName + ' (' + this.formatRupiah(sisa) + '). Kelebihan: ' + this.formatRupiah(selisih) + '. Pengajuan tidak dapat disimpan!';
            }
            return '';
        },
        get selectedCoaDetail() {
            const firstKode = this.coaRows[0]?.kode || this.selectedKode;
            if (!firstKode) return null;
            return this.currentCoaList.find(c => c.kode === firstKode) || null;
        },
        getCoaDetailByKode(kode) {
            if (!kode) return null;
            return this.currentCoaList.find(c => c.kode === kode) || null;
        },
        onBidangChange() {
            this.selectedKode = '';
            this.selectedNama = '';
            this.coaRows = [{ kode: '', nama: '', nominal: '', rincian: '' }];
            this.recalcTotal();
        },
        onRowCoaChange(index, event) {
            const val = event.target.value;
            this.coaRows[index].kode = val;
            const item = this.currentCoaList.find(c => c.kode === val);
            this.coaRows[index].nama = item ? item.nama : '';
            if (index === 0) {
                this.selectedKode = val;
                this.selectedNama = this.coaRows[0].nama;
            }
        },
        addCoaRow() {
            this.coaRows.push({ kode: '', nama: '', nominal: '', rincian: '' });
        },
        removeCoaRow(index) {
            if (this.coaRows.length > 1) {
                this.coaRows.splice(index, 1);
                this.selectedKode = this.coaRows[0]?.kode || '';
                this.selectedNama = this.coaRows[0]?.nama || '';
                this.recalcTotal();
            }
        },
        recalcTotal() {
            const sum = this.coaRows.reduce((acc, r) => acc + (Number(r.nominal) || 0), 0);
            if (sum > 0) {
                this.nominal = sum;
            }
        },
        formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        }
    }">

        <!-- 1. Header Halaman (Standar Style Guide 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="{{ route('keuangan.anggaran.index') }}"
                   class="w-10 h-10 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-700 transition font-bold text-sm shrink-0">
                    ←
                </a>
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0 hidden sm:block"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Entry BP Priangan (Bukti Pengeluaran Anggaran)
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            Standar DOS ANGGARAN.EXE
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Pendaftaran dokumen BP operasional unit bidang &amp; pembebanan kode perkiraan (COA) terintegrasi ke buku kas.
                    </p>
                </div>
            </div>
        </div>

        @if(isset($errors) && $errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-700 shadow-2xs">
                <div class="font-bold mb-1">Terdapat kesalahan pengisian formulir:</div>
                <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="max-w-4xl mx-auto">
            <form action="{{ route('keuangan.anggaran.store') }}" method="POST"
                  @submit="if (isExceedPlafon) { $event.preventDefault(); alert(exceedWarningMessage); return false; }"
                  class="bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-xs space-y-6">
                @csrf

                <!-- BAGIAN 1: IDENTITAS DOKUMEN & BIDANG -->
                <div>
                    <div class="pb-2.5 border-b border-slate-200 flex items-center justify-between gap-2 flex-wrap">
                        <h2 class="text-sm font-bold text-slate-900">1. Identitas Dokumen &amp; Unit Bidang</h2>
                        <span class="text-xs text-slate-500">Nomor register otomatis diterbitkan saat disetujui</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Pengajuan Dokumen <span class="text-rose-500">*</span></label>
                            <input type="text" name="no_pengajuan" value="{{ old('no_pengajuan', $noPengajuanSuggested) }}" required readonly
                                   class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-100 text-sm font-mono font-bold text-slate-700 cursor-not-allowed">
                            <span class="text-xs text-slate-500 mt-1 block">Format: ANG-YYYYMM-XXX (Nomor antrean resmi pengajuan)</span>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-semibold text-slate-700">Nomor BP Priangan (Sistem DOS) <span class="text-rose-500">*</span></label>
                                <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 px-2 py-0.5 rounded-md border border-kp-blue-200">Auto / Bisa Diedit</span>
                            </div>
                            <input type="text" name="no_bp" value="{{ old('no_bp', $noBpSuggested ?? 'BP-' . date('Ym') . '-0001') }}" required
                                   class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                            <span class="text-xs text-slate-500 mt-1 block">Format resmi DOS BP: BP-YYYYMM-XXXX (Dicetak pada continuous form)</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bidang Priangan (Kode Bagian) <span class="text-rose-500">*</span></label>
                            <select name="divisi" x-model="divisi" @change="onBidangChange()" required
                                    class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <option value="">-- Pilih Bidang Priangan --</option>
                                @foreach($daftarDivisi as $key => $label)
                                    <option value="{{ $key }}" {{ old('divisi', $selectedDivisi ?? '') === $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="text-xs text-slate-500 mt-1 block">Pilih unit kerja penanggung jawab anggaran operasional</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Pengajuan <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', date('Y-m-d')) }}" required
                                   class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                            <span class="text-xs text-slate-500 mt-1 block">Tanggal buku pengajuan bukti pengeluaran</span>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 2: PEMBEBANAN KODE PERKIRAAN (COA) & SISA RAB -->
                <div class="pt-2">
                    <div class="pb-2.5 border-b border-slate-200 flex items-center justify-between gap-2 flex-wrap">
                        <h2 class="text-sm font-bold text-slate-900">2. Pembebanan Akun Perkiraan (COA)</h2>
                        <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-0.5 rounded-lg">Klasifikasi Biaya Otomatis</span>
                    </div>

                    <!-- Panel Info Plafon Akun / Bidang Aktif -->
                    <div x-show="divisi" class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-xl grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block" x-text="currentPlafon.isCoa ? 'Plafon RAB Akun' : 'Plafon Akumulasi Bidang'"></span>
                            <span class="font-mono tabular-nums font-bold text-slate-900 text-base mt-1 block" x-text="formatRupiah(currentPlafon.plafon)"></span>
                            <span class="text-xs text-kp-blue-700 block truncate font-medium mt-0.5" x-text="currentPlafon.label"></span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block" x-text="currentPlafon.isCoa ? 'Realisasi Akun' : 'Realisasi Bidang'"></span>
                            <span class="font-mono tabular-nums font-bold text-kp-blue-700 text-base mt-1 block" x-text="formatRupiah(currentPlafon.realisasi)"></span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block" x-text="currentPlafon.isCoa ? 'Sisa Plafon Akun' : 'Sisa Plafon Bidang'"></span>
                            <span class="font-mono tabular-nums font-bold text-base mt-1 block"
                                  :class="currentPlafon.sisa > 0 ? 'text-kp-blue-700' : 'text-rose-600'"
                                  x-text="formatRupiah(currentPlafon.sisa)"></span>
                        </div>
                    </div>

                    <div x-show="divisi && currentPlafon.sisa <= 0" class="mt-3 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm shadow-2xs">
                        <strong class="block font-bold" x-text="currentPlafon.isCoa ? 'Plafon Akun Perkiraan Telah Habis' : 'Plafon RAB Bidang Telah Habis'"></strong>
                        <span class="leading-relaxed block mt-0.5">Sisa plafon saat ini adalah <strong class="font-mono text-rose-700" x-text="formatRupiah(currentPlafon.sisa)"></strong>. Pengajuan baru untuk <span x-text="currentPlafon.label"></span> tidak dapat diproses sebelum plafon disesuaikan pada menu RAB Priangan.</span>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <label class="block text-xs font-semibold text-slate-700">
                                Daftar Kode Perkiraan &amp; Nama Akun (COA) <span class="text-rose-500">*</span>
                            </label>
                            <button type="button" @click="addCoaRow()"
                                    class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold transition shadow-xs cursor-pointer">
                                <span>+ Tambah Kode Perkiraan (COA)</span>
                            </button>
                        </div>

                        <input type="hidden" name="kode_perkiraan" :value="coaRows[0]?.kode || ''">
                        <input type="hidden" name="nama_perkiraan" :value="coaRows[0]?.nama || ''">

                        <template x-for="(row, idx) in coaRows" :key="idx">
                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-800 uppercase tracking-wider" x-text="'Rincian Perkiraan #' + (idx + 1)"></span>
                                    <button type="button" x-show="coaRows.length > 1" @click="removeCoaRow(idx)"
                                            class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition cursor-pointer">
                                        Hapus Baris
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Akun Perkiraan (COA)</label>
                                        <select :name="'coa_items[' + idx + '][kode]'" x-model="row.kode" @change="onRowCoaChange(idx, $event)" required
                                                class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                            <option value="">-- Pilih Kode Perkiraan (COA) Sesuai Rincian Biaya --</option>
                                            <template x-for="item in currentCoaList" :key="item.kode">
                                                <option :value="item.kode" x-text="item.kode + ' - ' + item.nama"></option>
                                            </template>
                                        </select>
                                        <input type="hidden" :name="'coa_items[' + idx + '][nama]'" :value="row.nama">
                                    </div>

                                    <div x-show="coaRows.length > 1">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nominal Pos Ini (Rp) <span class="text-rose-500">*</span></label>
                                        <input type="number" :name="'coa_items[' + idx + '][nominal]'" x-model="row.nominal" @input="recalcTotal()" min="0" step="1000" placeholder="Contoh: 500000"
                                               class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                    </div>

                                    <div x-show="coaRows.length > 1">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Pos (Opsional)</label>
                                        <input type="text" :name="'coa_items[' + idx + '][rincian]'" x-model="row.rincian" placeholder="Rincian penggunaan pos ini..."
                                               class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                    </div>
                                </div>

                                <template x-if="getCoaDetailByKode(row.kode)">
                                    <div class="pt-2.5 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-700">
                                        <div>
                                            <span class="font-semibold text-kp-blue-700">Akun:</span>
                                            <span class="font-mono font-bold text-slate-900" x-text="row.kode"></span> &mdash; <span class="font-semibold" x-text="row.nama"></span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <template x-if="getCoaDetailByKode(row.kode).alokasi > 0">
                                                <div class="flex items-center gap-3">
                                                    <span>Plafon Pos: <strong class="font-mono text-slate-900" x-text="formatRupiah(getCoaDetailByKode(row.kode).alokasi)"></strong></span>
                                                    <span :class="getCoaDetailByKode(row.kode).sisa > 0 ? 'text-kp-blue-700' : 'text-rose-600'">Sisa Pos: <strong class="font-mono font-bold" x-text="formatRupiah(getCoaDetailByKode(row.kode).sisa)"></strong></span>
                                                </div>
                                            </template>
                                            <template x-if="getCoaDetailByKode(row.kode).alokasi <= 0">
                                                <span class="text-slate-500">Mengikuti plafon umum bidang</span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <span class="text-xs text-slate-500 block">
                            Anda dapat memilih 1 Kode Perkiraan saja, atau klik <strong>"+ Tambah Kode Perkiraan (COA)"</strong> jika dalam 1 pengajuan bidang terdapat beberapa pos biaya sekaligus.
                        </span>
                    </div>
                </div>

                <!-- BAGIAN 3: NOMINAL PENGAJUAN & PENERIMA DANA -->
                <div class="pt-2">
                    <div class="pb-2.5 border-b border-slate-200 flex items-center justify-between gap-2 flex-wrap">
                        <h2 class="text-sm font-bold text-slate-900">3. Nominal Usulan &amp; Jalur Pencairan Dana</h2>
                        <span class="text-xs text-slate-500">Diverifikasi &amp; di-ACC Manajer Keuangan</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nominal Usulan BP (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number" name="nominal_diajukan" x-model="nominal" min="1000" step="1000" required placeholder="Contoh: 1500000"
                                   :class="isExceedPlafon ? 'border-rose-500 text-rose-900 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500' : 'border-slate-300 text-slate-900 bg-white focus:border-kp-blue-600 focus:ring-kp-blue-600'"
                                   class="w-full h-11 px-3.5 text-base font-mono font-bold rounded-xl border focus:outline-none focus:ring-1 transition shadow-2xs">
                            <div class="flex items-center justify-between mt-1.5 text-xs">
                                <span class="text-slate-500">Terbaca:</span>
                                <span class="font-mono font-bold" :class="isExceedPlafon ? 'text-rose-600' : 'text-kp-blue-700'" x-text="formatRupiah(nominal)"></span>
                            </div>

                            <div x-show="isExceedPlafon" class="mt-2.5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs leading-relaxed shadow-2xs">
                                <strong class="block font-bold text-rose-900">Pengajuan Melebihi Sisa Plafon:</strong>
                                <span x-text="exceedWarningMessage"></span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Pemohon / Penerima Dana <span class="text-rose-500">*</span></label>
                            <input type="text" name="pemohon" value="{{ old('pemohon', Auth::user()->name ?? '') }}" required placeholder="Nama staf / penanggungjawab teknis..."
                                   class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                            <span class="text-xs text-slate-500 mt-1 block">Nama orang yang menerima pencairan dana</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metode Pencairan Kas <span class="text-rose-500">*</span></label>
                            <select name="metode_pencairan" x-model="metodePencairan" required
                                    class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                                <option value="tunai">Kasir (Kas Tunai Priangan)</option>
                                <option value="transfer">Transfer Rekening Bank Priangan</option>
                            </select>
                            <span class="text-xs text-slate-500 mt-1 block">Kasir akan mencairkan sesuai metode yang dipilih</span>
                        </div>

                        <div x-show="metodePencairan === 'transfer'" class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bank Priangan</label>
                                <select name="bank_penerima" class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                    <option value="BCA">BCA (Operasional)</option>
                                    <option value="BJB">BJB (Koran)</option>
                                    <option value="Mandiri">Mandiri (Iklan)</option>
                                    <option value="BRI">BRI (Sirkulasi)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Rekening Tujuan</label>
                                <input type="text" name="no_rekening" value="{{ old('no_rekening') }}" placeholder="No. rekening..."
                                       class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-white text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 4: RINCIAN KEPERLUAN -->
                <div class="pt-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Keterangan / Rincian Keperluan Penggunaan Dana <span class="text-rose-500">*</span></label>
                    <textarea name="keterangan" rows="3" required placeholder="Jelaskan kebutuhan pengeluaran dana operasional secara spesifik (misal: Biaya peliputan khusus, pembelian kertas HVS &amp; tinta cetak web, servis berkala armada distribusi, konsumsi rapat redaksi)..."
                              class="w-full text-sm rounded-xl border border-slate-300 p-3.5 bg-white text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 leading-relaxed shadow-2xs">{{ old('keterangan') }}</textarea>
                </div>

                <input type="hidden" name="status_persetujuan" value="pending">

                <!-- Tombol Aksi -->
                <div class="flex flex-col sm:flex-row items-end sm:items-center justify-between gap-3 pt-4 border-t border-slate-200">
                    <div x-show="isExceedPlafon" class="text-xs sm:text-sm font-semibold text-rose-600">
                        Pengajuan melebihi sisa plafon, tombol simpan dinonaktifkan.
                    </div>
                    <div x-show="!isExceedPlafon"></div>
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('keuangan.anggaran.index') }}"
                           class="inline-flex items-center h-10 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 transition cursor-pointer">
                            Batal
                        </a>
                        <button type="submit"
                                :disabled="isExceedPlafon"
                                :class="isExceedPlafon ? 'bg-slate-200 text-slate-400 border-slate-300 cursor-not-allowed shadow-none' : 'bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white border-kp-blue-600 cursor-pointer shadow-xs'"
                                class="inline-flex items-center h-10 px-5 rounded-xl text-sm font-bold transition border">
                            Simpan &amp; Terbitkan BP Priangan
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
