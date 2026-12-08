@php
    $oldCoaItems = old('coa_items');
    if (is_array($oldCoaItems) && count($oldCoaItems) > 0) {
        $initialCoaRows = collect($oldCoaItems)->map(fn ($r) => [
            'kode'    => (string) ($r['kode'] ?? ''),
            'nama'    => (string) ($r['nama'] ?? ''),
            'nominal' => $r['nominal'] ?? '',
            'rincian' => (string) ($r['rincian'] ?? ''),
        ])->values()->all();
    } else {
        $initialCoaRows = [[
            'kode'    => (string) old('kode_perkiraan', ''),
            'nama'    => (string) old('nama_perkiraan', ''),
            'nominal' => old('nominal_diajukan', ''),
            'rincian' => '',
        ]];
    }
@endphp

<x-app-layout>
    <div x-data="{
            selectedDivisi: '{{ old('divisi', $selectedDivisi) }}',
            allCoaByBidang: @js($allCoaByBidang),
            plafonByBidang: @js($plafonByBidang),
            metodePencairan: '{{ old('metode_pencairan', 'tunai') }}',
            nominal: @js(old('nominal_diajukan', '')),
            selectedKodePerkiraan: '{{ old('kode_perkiraan', '') }}',
            coaRows: @js($initialCoaRows),
            get currentCoas() {
                return this.allCoaByBidang[this.selectedDivisi] || [];
            },
            get currentPlafon() {
                return this.plafonByBidang[this.selectedDivisi] || { plafon: 0, realisasi: 0, pending_reserved: 0, sisa: 0, sisa_efektif: 0 };
            },
            get effectiveNominal() {
                if (this.coaRows.length > 1) {
                    const sum = this.coaRows.reduce((acc, r) => acc + (Number(r.nominal) || 0), 0);
                    return sum > 0 ? sum : (Number(this.nominal) || 0);
                }
                return Number(this.nominal) || 0;
            },
            get isExceedPlafon() {
                return this.currentPlafon.sisa <= 0 || this.effectiveNominal > this.currentPlafon.sisa;
            },
            get exceedWarningMessage() {
                if (this.currentPlafon.sisa <= 0) {
                    return 'Sisa plafon RAB bidang ini untuk bulan berjalan sudah habis (Rp 0). Hubungi Divisi Anggaran jika perlu penyesuaian RAB.';
                }
                return 'Total usulan (' + this.formatRupiah(this.effectiveNominal) + ') melebihi sisa plafon bidang (' + this.formatRupiah(this.currentPlafon.sisa) + ').';
            },
            formatRupiah(val) {
                const n = Number(val) || 0;
                return 'Rp ' + Math.round(n).toLocaleString('id-ID');
            },
            getCoaDetail(kode) {
                if (!kode) return null;
                return this.currentCoas.find(c => c.kode === kode) || null;
            },
            syncRowCoa(idx) {
                const row = this.coaRows[idx];
                const found = this.getCoaDetail(row.kode);
                row.nama = found ? found.nama : '';
                if (idx === 0) {
                    this.selectedKodePerkiraan = row.kode;
                }
            },
            syncNominalFromRows() {
                if (this.coaRows.length > 1) {
                    const sum = this.coaRows.reduce((acc, r) => acc + (Number(r.nominal) || 0), 0);
                    this.nominal = sum;
                }
            },
            addRow() {
                this.coaRows.push({ kode: '', nama: '', nominal: 0, rincian: '' });
                this.syncNominalFromRows();
            },
            removeRow(idx) {
                if (this.coaRows.length > 1) {
                    this.coaRows.splice(idx, 1);
                    this.syncNominalFromRows();
                }
            }
        }"
        class="space-y-6">

        <!-- 1. Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Form Pengajuan Anggaran {{ $user->role_label }}
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-2xl">
                        Isi rincian kebutuhan anggaran unit Anda. Usulan otomatis masuk ke antrean verifikasi Divisi Anggaran &amp; Manajer Keuangan.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('pengajuan-anggaran.index') }}"
                   class="inline-flex items-center justify-center gap-1.5 h-10 px-3.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-2xs transition whitespace-nowrap">
                    ← Daftar Pengajuan
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 shadow-2xs space-y-1">
                <div class="text-xs font-bold uppercase tracking-wider text-rose-700">Mohon periksa isian formulir:</div>
                <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-xs">
            <form action="{{ route('pengajuan-anggaran.store') }}" method="POST" class="space-y-6">
                @csrf

                <!-- BAGIAN 1: IDENTITAS DOKUMEN & BIDANG -->
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-200">
                        1. Identitas Pengajuan &amp; Bidang Anggaran
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Pengajuan <span class="text-rose-500">*</span></label>
                            <input type="text" name="no_pengajuan" value="{{ old('no_pengajuan', $noPengajuanSuggested) }}" required readonly
                                   class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 bg-slate-100 text-slate-800 shadow-2xs">
                            <span class="text-xs text-slate-500 mt-1 block">Nomor registrasi otomatis</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Bukti Pengeluaran (BP)</label>
                            <input type="text" name="no_bp" value="{{ old('no_bp', $noBpSuggested) }}" readonly
                                   class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 bg-slate-100 text-slate-800 shadow-2xs">
                            <span class="text-xs text-slate-500 mt-1 block">Format resmi BP Priangan</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Pengajuan <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', date('Y-m-d')) }}" required
                                   class="w-full h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                            <span class="text-xs text-slate-500 mt-1 block">Tanggal buku pengajuan</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bidang / Unit Pengusul <span class="text-rose-500">*</span></label>
                            @if($isSingleBidang)
                                @php $onlyInfo = reset($master21); @endphp
                                <input type="hidden" name="divisi" value="{{ $selectedDivisi }}">
                                <div class="w-full h-11 flex items-center text-sm font-bold rounded-xl border border-kp-blue-200 bg-kp-blue-50 px-3.5 text-kp-blue-700">
                                    {{ $onlyInfo['nama_lengkap'] ?? $user->role_label }}
                                </div>
                                <span class="text-xs text-slate-500 mt-1 block">Terkunci otomatis sesuai divisi</span>
                            @else
                                <select name="divisi" x-model="selectedDivisi"
                                        @change="coaRows = [{ kode: '', nama: '', nominal: nominal, rincian: '' }]; selectedKodePerkiraan = '';"
                                        required
                                        class="w-full h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                    @foreach($daftarDivisi as $kode => $label)
                                        <option value="{{ $kode }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <span class="text-xs text-slate-500 mt-1 block">Pilih bidang di bawah kewenangan unit</span>
                            @endif
                        </div>
                    </div>

                    <!-- Indikator Plafon Real-Time -->
                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-50 border border-slate-200 rounded-xl p-4">
                        <div>
                            <span class="text-xs font-semibold text-slate-500 block uppercase tracking-wider">Plafon RAB Bulan Ini</span>
                            <span class="font-mono tabular-nums font-bold text-slate-900 text-base mt-1 block" x-text="formatRupiah(currentPlafon.plafon)"></span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-500 block uppercase tracking-wider">Sudah Disetujui / Cair</span>
                            <span class="font-mono tabular-nums font-bold text-slate-700 text-base mt-1 block" x-text="formatRupiah(currentPlafon.realisasi)"></span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-500 block uppercase tracking-wider">Sisa Plafon Tersedia</span>
                            <span class="font-mono tabular-nums font-bold text-kp-blue-700 text-base mt-1 block" x-text="formatRupiah(currentPlafon.sisa)"></span>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 2: AKUN PERKIRAAN (COA) -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">
                                2. Akun Perkiraan Anggaran (COA)
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pilih 1 atau lebih akun perkiraan (COA) sesuai rincian kebutuhan biaya bidang.
                            </p>
                        </div>
                        <button type="button" @click="addRow()"
                                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold transition shadow-2xs cursor-pointer">
                            + Tambah Baris COA
                        </button>
                    </div>

                    <input type="hidden" name="kode_perkiraan" :value="coaRows[0]?.kode || selectedKodePerkiraan">
                    <input type="hidden" name="nama_perkiraan" :value="coaRows[0]?.nama || ''">

                    <div class="space-y-3 mt-4">
                        <template x-for="(row, idx) in coaRows" :key="idx">
                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-kp-blue-700 uppercase tracking-wider"
                                          x-text="coaRows.length > 1 ? ('Rincian Perkiraan #' + (idx + 1)) : 'Akun Perkiraan Utama (COA)'"></span>
                                    <button type="button" x-show="coaRows.length > 1" @click="removeRow(idx)"
                                            class="px-3 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer transition">
                                        Hapus Baris
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                            Pilih Akun Perkiraan (COA) <span class="text-slate-400 font-normal">(opsional, default pos beban utama bidang)</span>
                                        </label>
                                        <select :name="'coa_items[' + idx + '][kode]'" x-model="row.kode" @change="syncRowCoa(idx)"
                                                class="w-full h-11 px-3.5 text-sm font-mono rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                            <option value="">-- Gunakan Pos Beban Utama Bidang --</option>
                                            <template x-for="coa in currentCoas" :key="coa.kode">
                                                <option :value="coa.kode" x-text="coa.kode + ' — ' + coa.nama + ' (Sisa: ' + formatRupiah(coa.sisa) + ')'"></option>
                                            </template>
                                        </select>
                                        <input type="hidden" :name="'coa_items[' + idx + '][nama]'" x-model="row.nama">
                                    </div>

                                    <div x-show="coaRows.length > 1">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nominal Baris (Rp) <span class="text-rose-500">*</span></label>
                                        <input type="number" :name="'coa_items[' + idx + '][nominal]'" x-model="row.nominal" @input="syncNominalFromRows()"
                                               :min="coaRows.length > 1 ? 1000 : 0" :required="coaRows.length > 1" step="1000"
                                               placeholder="Contoh: 500000"
                                               class="w-full h-11 px-3.5 text-sm font-mono tabular-nums font-bold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                    </div>

                                    <div x-show="coaRows.length > 1">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Rincian Item</label>
                                        <input type="text" :name="'coa_items[' + idx + '][rincian]'" x-model="row.rincian"
                                               placeholder="Detail singkat penggunaan pos ini..."
                                               class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                    </div>
                                </div>

                                <template x-if="getCoaDetail(row.kode)">
                                    <div class="pt-2.5 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-700">
                                        <div>
                                            <span class="font-semibold text-kp-blue-700">Akun Terpilih:</span>
                                            <span class="font-mono font-bold text-slate-900" x-text="row.kode"></span> &mdash; <span x-text="row.nama"></span>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0">
                                            <span>Alokasi: <strong class="font-mono tabular-nums text-slate-900" x-text="formatRupiah(getCoaDetail(row.kode).alokasi)"></strong></span>
                                            <span class="text-kp-blue-700">Sisa Pos: <strong class="font-mono tabular-nums font-bold" x-text="formatRupiah(getCoaDetail(row.kode).sisa)"></strong></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- BAGIAN 3: NOMINAL & PENCAIRAN -->
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-200">
                        3. Nominal Usulan &amp; Rencana Pencairan
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Total Nominal Usulan (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number" name="nominal_diajukan" x-model="nominal" min="1000" step="1000" required
                                   :readonly="coaRows.length > 1"
                                   placeholder="Contoh: 1500000"
                                   :class="isExceedPlafon ? 'border-rose-500 text-rose-800 bg-rose-50/40' : (coaRows.length > 1 ? 'border-slate-300 bg-slate-100 text-slate-900' : 'border-slate-300 bg-white text-slate-900')"
                                   class="w-full h-11 px-3.5 text-base font-mono tabular-nums font-bold rounded-xl border focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                            <div class="flex items-center justify-between mt-1.5 text-xs">
                                <span class="text-slate-500">Terbaca:</span>
                                <span class="font-mono tabular-nums font-bold" :class="isExceedPlafon ? 'text-rose-600' : 'text-kp-blue-700'" x-text="formatRupiah(effectiveNominal)"></span>
                            </div>

                            <div x-show="isExceedPlafon" x-cloak class="mt-2 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs leading-snug">
                                <strong class="block font-bold">Melebihi Sisa Plafon:</strong>
                                <span x-text="exceedWarningMessage"></span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Pemohon / Penanggung Jawab <span class="text-rose-500">*</span></label>
                            <input type="text" name="pemohon" value="{{ old('pemohon', Auth::user()->name ?? '') }}" required
                                   class="w-full h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                            <span class="text-xs text-slate-500 mt-1.5 block">Staf atau penanggung jawab penggunaan anggaran</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metode Pencairan yang Diusulkan <span class="text-rose-500">*</span></label>
                            <select name="metode_pencairan" x-model="metodePencairan" required
                                    class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                <option value="tunai">Tunai via Kasir Keuangan</option>
                                <option value="transfer">Transfer Rekening Bank</option>
                            </select>
                        </div>

                        <div x-show="metodePencairan === 'tunai'" class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 flex items-center text-xs text-slate-600">
                            Dana dicairkan melalui meja Kasir Kabar Priangan setelah pengajuan disetujui &amp; terbit Register PR.
                        </div>

                        <div x-show="metodePencairan === 'transfer'" x-cloak class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bank Tujuan <span class="text-rose-500">*</span></label>
                                <select name="bank_penerima" :required="metodePencairan === 'transfer'"
                                        class="w-full h-11 px-3 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                    <option value="">-- Pilih Bank --</option>
                                    @foreach($bankList as $bank)
                                        <option value="{{ $bank['bank_nama'] }}" {{ old('bank_penerima') === $bank['bank_nama'] ? 'selected' : '' }}>
                                            {{ $bank['bank_nama'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Rekening <span class="text-rose-500">*</span></label>
                                <input type="text" name="no_rekening" :required="metodePencairan === 'transfer'" value="{{ old('no_rekening') }}" placeholder="No. rekening..."
                                       class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 4: RINCIAN KEPERLUAN -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Keterangan / Rincian Keperluan Dana <span class="text-rose-500">*</span></label>
                    <textarea name="keterangan" rows="3" required
                              placeholder="Jelaskan rincian kebutuhan anggaran unit Anda secara jelas untuk proses verifikasi Divisi Anggaran &amp; Keuangan..."
                              class="w-full text-sm rounded-xl border border-slate-300 p-3.5 text-slate-900 leading-relaxed focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">{{ old('keterangan') }}</textarea>
                </div>

                <div class="bg-kp-blue-50 border border-kp-blue-200 rounded-xl p-3.5 text-xs sm:text-sm text-kp-blue-800 font-medium">
                    Setelah dikirim, pengajuan berstatus <strong>Pending (Menunggu ACC)</strong> dan masuk langsung ke antrean verifikasi Divisi Anggaran &amp; Manajer Keuangan.
                </div>

                <div class="flex flex-col sm:flex-row items-end sm:items-center justify-between gap-3 pt-3 border-t border-slate-200">
                    <div x-show="isExceedPlafon" x-cloak class="text-xs sm:text-sm font-semibold text-rose-600">
                        Nominal pengajuan melebihi sisa plafon RAB.
                    </div>
                    <div x-show="!isExceedPlafon"></div>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('pengajuan-anggaran.index') }}"
                           class="inline-flex items-center justify-center h-10 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs sm:text-sm font-semibold text-slate-700 transition shadow-2xs">
                            Batal
                        </a>
                        <button type="submit"
                                :disabled="isExceedPlafon"
                                :class="isExceedPlafon ? 'bg-slate-200 text-slate-400 border-slate-300 cursor-not-allowed' : 'bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white border-kp-blue-600 cursor-pointer shadow-xs'"
                                class="inline-flex items-center justify-center h-10 px-5 rounded-xl text-xs sm:text-sm font-bold transition border whitespace-nowrap">
                            Kirim Pengajuan
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
