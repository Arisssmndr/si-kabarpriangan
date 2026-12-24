<x-app-layout>
    <div class="space-y-6" x-data="{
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
            if (this.selectedCoaDetail && Number(this.selectedCoaDetail.alokasi || 0) > 0) {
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

        <!-- Header Entry BP Priangan Sesuai Standar DOS ANGGARAN.EXE & Continuous Form -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('keuangan.anggaran.index') }}" class="w-9 h-9 rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition cursor-pointer font-bold text-sm">
                    ←
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                            ENTRY BP PRIANGAN (BUKTI PENGELUARAN ANGGARAN)
                        </h1>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pendaftaran dokumen BP operasional unit bidang &amp; pembebanan kode perkiraan (COA) terintegrasi ke buku kas
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-kp-blue-50 text-kp-blue-800 border border-kp-blue-200">
                    Standar DOS ANGGARAN.EXE
                </span>
            </div>
        </div>

        @if(isset($errors) && $errors->any())
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800">
                <div class="font-bold mb-1">Terdapat kesalahan pengisian formulir:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="max-w-4xl mx-auto">
            <form action="{{ route('keuangan.anggaran.store') }}" method="POST"
                  @submit="if (isExceedPlafon) { $event.preventDefault(); alert(exceedWarningMessage); return false; }"
                  class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
                @csrf

                <!-- BAGIAN 1: IDENTITAS DOKUMEN & BIDANG -->
                <div>
                    <h2 class="text-xs font-black text-kp-blue-950 uppercase tracking-wider pb-2 border-b border-slate-200 flex items-center justify-between">
                        <span>1. Identitas Dokumen &amp; Unit Bidang</span>
                        <span class="text-[10px] text-slate-400 font-normal normal-case">Nomor register otomatis diterbitkan saat disetujui</span>
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                        <!-- Nomor Pengajuan Dokumen -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Pengajuan Dokumen <span class="text-slate-500">*</span></label>
                            <input type="text" name="no_pengajuan" value="{{ old('no_pengajuan', $noPengajuanSuggested) }}" required readonly
                                   class="w-full text-xs font-mono font-bold rounded-xl border border-slate-300 px-3 py-2.5 bg-slate-50 text-slate-700 cursor-not-allowed">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Format: ANG-YYYYMM-XXX (Nomor antrean resmi pengajuan)</span>
                        </div>

                        <!-- Nomor BP Priangan (Sistem DOS) -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-700">Nomor BP Priangan (Sistem DOS) <span class="text-slate-500">*</span></label>
                                <span class="text-[10px] font-semibold text-kp-blue-700 bg-kp-blue-50 px-1.5 py-0.5 rounded border border-kp-blue-200">Auto / Bisa Diedit</span>
                            </div>
                            <input type="text" name="no_bp" value="{{ old('no_bp', $noBpSuggested ?? 'BP-' . date('Ym') . '-0001') }}" required
                                   class="w-full text-xs font-mono font-bold rounded-xl border border-kp-blue-300 px-3 py-2.5 bg-white text-kp-blue-950 focus:ring-2 focus:ring-kp-blue-500 shadow-2xs">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Format resmi DOS BP: BP-YYYYMM-XXXX (Dicetak pada continuous form)</span>
                        </div>

                        <!-- Bidang Priangan (Kode Bagian) -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Bidang Priangan (Kode Bagian) <span class="text-slate-500">*</span></label>
                            <select name="divisi" x-model="divisi" @change="onBidangChange()" required
                                    class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2.5 focus:ring-2 focus:ring-kp-blue-500 font-semibold text-slate-800">
                                <option value="">-- Pilih Bidang Priangan --</option>
                                @foreach($daftarDivisi as $key => $label)
                                    <option value="{{ $key }}" {{ old('divisi', $selectedDivisi ?? '') === $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Pilih unit kerja penanggung jawab anggaran operasional</span>
                        </div>

                        <!-- Tanggal Pengajuan -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pengajuan <span class="text-slate-500">*</span></label>
                            <input type="date" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', date('Y-m-d')) }}" required
                                   class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2.5 focus:ring-2 focus:ring-kp-blue-500 text-slate-800 font-semibold">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Tanggal buku pengajuan bukti pengeluaran</span>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 2: PEMBEBANAN KODE PERKIRAAN (COA) & SISA RAB -->
                <div class="pt-2">
                    <h2 class="text-xs font-black text-kp-blue-950 uppercase tracking-wider pb-2 border-b border-slate-200 flex items-center justify-between">
                        <span>2. Pembebanan Akun Perkiraan (COA Sesuai Printout Cetak)</span>
                        <span class="text-[10px] text-kp-blue-700 font-bold bg-kp-blue-50 px-2 py-0.5 rounded">Klasifikasi Biaya Otomatis</span>
                    </h2>

                    <!-- Panel Info Plafon Akun / Bidang Aktif -->
                    <div x-show="divisi" class="mt-4 p-3.5 bg-slate-50 border border-slate-200 rounded-xl grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 block uppercase" x-text="currentPlafon.isCoa ? 'Plafon RAB Akun' : 'Plafon Akumulasi Bidang'"></span>
                            <span class="font-mono font-bold text-slate-800 text-sm" x-text="formatRupiah(currentPlafon.plafon)"></span>
                            <span class="text-[10px] text-kp-blue-700 block truncate font-medium mt-0.5" x-text="currentPlafon.label"></span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 block uppercase" x-text="currentPlafon.isCoa ? 'Realisasi Akun' : 'Realisasi Bidang'"></span>
                            <span class="font-mono font-bold text-kp-blue-700 text-sm" x-text="formatRupiah(currentPlafon.realisasi)"></span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 block uppercase" x-text="currentPlafon.isCoa ? 'Sisa Plafon Akun' : 'Sisa Plafon Bidang'"></span>
                            <span class="font-mono font-black text-sm"
                                  :class="currentPlafon.sisa > 0 ? 'text-kp-blue-700' : 'text-slate-700'"
                                  x-text="formatRupiah(currentPlafon.sisa)"></span>
                        </div>
                    </div>

                    <!-- Alert Banner jika Plafon Habis / Terlampaui -->
                    <div x-show="divisi && currentPlafon.sisa <= 0" class="mt-2.5 p-3 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 flex items-start gap-2.5 text-xs shadow-2xs">
                        <span class="text-slate-600 text-base font-bold leading-none shrink-0">🚫</span>
                        <div>
                            <strong class="block font-bold" x-text="currentPlafon.isCoa ? 'Plafon Akun Perkiraan Telah Habis!' : 'Plafon RAB Bidang Telah Habis!'"></strong>
                            <span class="leading-relaxed">Sisa plafon saat ini adalah <strong class="font-mono text-slate-700" x-text="formatRupiah(currentPlafon.sisa)"></strong>. Pengajuan baru untuk <span x-text="currentPlafon.label"></span> tidak dapat diproses sebelum plafon disesuaikan pada menu RAB Priangan.</span>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-slate-700">
                                Daftar Kode Perkiraan &amp; Nama Akun (COA) <span class="text-slate-500">*</span>
                            </label>
                            <button type="button" @click="addCoaRow()"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-[11px] font-bold transition shadow-2xs cursor-pointer whitespace-nowrap">
                                <span>+ Tambah Kode Perkiraan (COA)</span>
                            </button>
                        </div>

                        <!-- Hidden utama untuk kompatibilitas 1 baris -->
                        <input type="hidden" name="kode_perkiraan" :value="coaRows[0]?.kode || ''">
                        <input type="hidden" name="nama_perkiraan" :value="coaRows[0]?.nama || ''">

                        <!-- Loop Baris Kode Perkiraan (Bisa 1 atau Lebih dari 1) -->
                        <template x-for="(row, idx) in coaRows" :key="idx">
                            <div class="p-3.5 rounded-xl border border-kp-blue-200 bg-kp-blue-50 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-extrabold text-kp-blue-950 uppercase tracking-wider" x-text="'Rincian Perkiraan #' + (idx + 1)"></span>
                                    <button type="button" x-show="coaRows.length > 1" @click="removeCoaRow(idx)"
                                            class="px-2 py-0.5 rounded bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-bold transition cursor-pointer">
                                        Hapus Baris
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <!-- Pilih Kode Perkiraan (Lebar Penuh) -->
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Akun Perkiraan (COA)</label>
                                        <select :name="'coa_items[' + idx + '][kode]'" x-model="row.kode" @change="onRowCoaChange(idx, $event)" required
                                                class="w-full text-xs font-mono font-semibold rounded-xl border border-kp-blue-300 px-3 py-2.5 bg-white text-slate-800 focus:ring-2 focus:ring-kp-blue-500 shadow-2xs">
                                            <option value="">-- Pilih Kode Perkiraan (COA) Sesuai Rincian Biaya --</option>
                                            <template x-for="item in currentCoaList" :key="item.kode">
                                                <option :value="item.kode" x-text="item.kode + ' - ' + item.nama"></option>
                                            </template>
                                        </select>
                                        <input type="hidden" :name="'coa_items[' + idx + '][nama]'" :value="row.nama">
                                    </div>

                                    <!-- Nominal Per Baris (Muncul saat lebih dari 1 perkiraan) -->
                                    <div x-show="coaRows.length > 1">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Pos Ini (Rp) *</label>
                                        <input type="number" :name="'coa_items[' + idx + '][nominal]'" x-model="row.nominal" @input="recalcTotal()" min="0" step="1000" placeholder="Contoh: 500000"
                                               class="w-full text-xs font-mono font-bold rounded-xl border border-kp-blue-300 px-3 py-2.5 bg-white text-kp-blue-950 focus:ring-2 focus:ring-kp-blue-500">
                                    </div>

                                    <!-- Keterangan Spesifik Per Baris -->
                                    <div x-show="coaRows.length > 1">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Pos (Opsional)</label>
                                        <input type="text" :name="'coa_items[' + idx + '][rincian]'" x-model="row.rincian" placeholder="Rincian penggunaan pos ini..."
                                               class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2.5 bg-white text-slate-800 focus:ring-2 focus:ring-kp-blue-500">
                                    </div>
                                </div>

                                <!-- Info Sisa Plafon per Baris COA -->
                                <template x-if="getCoaDetailByKode(row.kode)">
                                    <div class="pt-2 border-t border-kp-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-kp-blue-950">
                                        <div>
                                            <span class="font-bold text-kp-blue-700">Akun:</span>
                                            <span class="font-mono font-bold" x-text="row.kode"></span> &mdash; <span class="font-semibold" x-text="row.nama"></span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <template x-if="getCoaDetailByKode(row.kode).alokasi > 0">
                                                <div class="flex items-center gap-3">
                                                    <span>Plafon Pos: <strong class="font-mono" x-text="formatRupiah(getCoaDetailByKode(row.kode).alokasi)"></strong></span>
                                                    <span class="text-kp-blue-700">Sisa Pos: <strong class="font-mono font-black" x-text="formatRupiah(getCoaDetailByKode(row.kode).sisa)"></strong></span>
                                                </div>
                                            </template>
                                            <template x-if="getCoaDetailByKode(row.kode).alokasi <= 0">
                                                <span class="text-slate-500 italic">Mengikuti plafon umum bidang</span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <span class="text-[10px] text-slate-500 block">
                            Anda dapat memilih 1 Kode Perkiraan saja, atau klik <strong>"+ Tambah Kode Perkiraan (COA)"</strong> jika dalam 1 pengajuan bidang terdapat beberapa pos biaya sekaligus.
                        </span>
                    </div>
                </div>

                <!-- BAGIAN 3: NOMINAL PENGAJUAN & PENERIMA DANA -->
                <div class="pt-2">
                    <h2 class="text-xs font-black text-kp-blue-950 uppercase tracking-wider pb-2 border-b border-slate-200 flex items-center justify-between">
                        <span>3. Nominal Usulan &amp; Jalur Pencairan Dana</span>
                        <span class="text-[10px] text-slate-400 font-normal normal-case">Diverifikasi &amp; di-ACC Manajer Keuangan</span>
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                        <!-- Nominal Diajukan -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Usulan BP (Rp) <span class="text-slate-500">*</span></label>
                            <input type="number" name="nominal_diajukan" x-model="nominal" min="1000" step="1000" required placeholder="Contoh: 1500000"
                                   :class="isExceedPlafon ? 'border-slate-500 text-slate-900 bg-slate-50 focus:ring-slate-500 ring-1 ring-slate-500' : 'border-kp-blue-300 text-kp-blue-950 bg-kp-blue-50 focus:ring-kp-blue-500'"
                                   class="w-full text-base font-mono font-black rounded-xl border px-3 py-2.5 focus:ring-2">
                            <div class="flex items-center justify-between mt-1 text-[11px]">
                                <span class="text-slate-500">Terbaca:</span>
                                <span class="font-mono font-bold" :class="isExceedPlafon ? 'text-slate-600' : 'text-kp-blue-700'" x-text="formatRupiah(nominal)"></span>
                            </div>

                            <!-- Alert Banner Melebihi Plafon -->
                            <div x-show="isExceedPlafon" class="mt-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 flex items-start gap-2 text-[11px] leading-snug shadow-2xs">
                                <span class="text-slate-600 font-bold shrink-0">⛔</span>
                                <div>
                                    <strong class="block font-bold text-slate-950">Pengajuan Melebihi Sisa Plafon:</strong>
                                    <span class="text-slate-800" x-text="exceedWarningMessage"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Pemohon / Penerima -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemohon / Penerima Dana <span class="text-slate-500">*</span></label>
                            <input type="text" name="pemohon" value="{{ old('pemohon', Auth::user()->name ?? '') }}" required placeholder="Nama staf / penanggungjawab teknis..."
                                   class="w-full text-xs font-bold rounded-xl border border-slate-300 px-3 py-2.5 focus:ring-2 focus:ring-kp-blue-500 text-slate-800">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Nama orang yang menerima pencairan dana</span>
                        </div>

                        <!-- Metode Pencairan Kas -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pencairan Kas <span class="text-slate-500">*</span></label>
                            <select name="metode_pencairan" x-model="metodePencairan" required
                                    class="w-full text-xs font-semibold rounded-xl border border-slate-300 px-3 py-2.5 focus:ring-2 focus:ring-kp-blue-500 text-slate-800">
                                <option value="tunai">Kasir (Kas Tunai Priangan)</option>
                                <option value="transfer">Transfer Rekening Bank Priangan</option>
                            </select>
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Kasir akan mencairkan sesuai metode yang dipilih</span>
                        </div>

                        <!-- Form Tambahan Khusus Transfer Bank -->
                        <div x-show="metodePencairan === 'transfer'" class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Bank Priangan</label>
                                <select name="bank_penerima" class="w-full text-xs font-semibold rounded-xl border border-slate-300 px-2 py-2.5 focus:ring-2 focus:ring-kp-blue-500">
                                    <option value="BCA">BCA (Operasional)</option>
                                    <option value="BJB">BJB (Koran)</option>
                                    <option value="Mandiri">Mandiri (Iklan)</option>
                                    <option value="BRI">BRI (Sirkulasi)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">No. Rekening Tujuan</label>
                                <input type="text" name="no_rekening" value="{{ old('no_rekening') }}" placeholder="No. rekening..."
                                       class="w-full text-xs font-mono font-bold rounded-xl border border-slate-300 px-2 py-2.5 focus:ring-2 focus:ring-kp-blue-500">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 4: RINCIAN KEPERLUAN -->
                <div class="pt-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Rincian Keperluan Penggunaan Dana <span class="text-slate-500">*</span></label>
                    <textarea name="keterangan" rows="3" required placeholder="Jelaskan kebutuhan pengeluaran dana operasional secara spesifik (misal: Biaya peliputan liputan khusus Pilkada, pembelian kertas HVS &amp; tinta mesin cetak web, servis berkala armada distribusi, konsumsi rapat redaksi)..."
                              class="w-full text-xs rounded-xl border border-slate-300 p-3 focus:ring-2 focus:ring-kp-blue-500 leading-relaxed text-slate-800">{{ old('keterangan') }}</textarea>
                </div>

                <!-- Status Pengesahan Dokumen BP: Otomatis Pending (Wajib ACC Keuangan) -->
                <input type="hidden" name="status_persetujuan" value="pending">

                <!-- Tombol Aksi (Penerapan Warna 60-30-10) -->
                <div class="flex flex-col sm:flex-row items-end sm:items-center justify-between gap-3 pt-3 border-t border-slate-200">
                    <div x-show="isExceedPlafon" class="text-xs font-bold text-slate-600 flex items-center gap-1.5">
                        <span>⛔ Pengajuan melebihi sisa plafon, tombol simpan dinonaktifkan.</span>
                    </div>
                    <div x-show="!isExceedPlafon"></div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('keuangan.anggaran.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition cursor-pointer whitespace-nowrap">
                            Batal
                        </a>
                        <button type="submit"
                                :disabled="isExceedPlafon"
                                :class="isExceedPlafon ? 'bg-slate-200 text-slate-400 border-slate-300 cursor-not-allowed opacity-60 shadow-none' : 'bg-kp-blue-600 hover:bg-kp-blue-700 text-white border-slate-500 cursor-pointer shadow-xs'"
                                class="px-6 py-2.5 rounded-xl text-xs font-black transition border whitespace-nowrap">
                            Simpan &amp; Terbitkan BP Priangan
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
