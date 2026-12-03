<x-app-layout>
    <div x-data="{
            selectedDivisi: '{{ old('divisi', $selectedDivisi) }}',
            allCoaByBidang: @js($allCoaByBidang),
            plafonByBidang: @js($plafonByBidang),
            metodePencairan: '{{ old('metode_pencairan', 'tunai') }}',
            nominal: {{ (float) old('nominal_diajukan', 0) }},
            selectedKodePerkiraan: '{{ old('kode_perkiraan', '') }}',
            coaRows: [{ kode: '{{ old('kode_perkiraan', '') }}', nama: '{{ old('nama_perkiraan', '') }}', nominal: {{ (float) old('nominal_diajukan', 0) }}, rincian: '' }],
            get currentCoas() {
                return this.allCoaByBidang[this.selectedDivisi] || [];
            },
            get currentPlafon() {
                return this.plafonByBidang[this.selectedDivisi] || { plafon: 0, realisasi: 0, sisa: 0 };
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
            syncSingleCoa(kode) {
                const found = this.currentCoas.find(c => c.kode === kode);
                this.selectedKodePerkiraan = kode;
                if (this.coaRows.length > 0) {
                    this.coaRows[0].kode = kode;
                    this.coaRows[0].nama = found ? found.nama : '';
                }
            },
            syncRowCoa(idx) {
                const row = this.coaRows[idx];
                const found = this.currentCoas.find(c => c.kode === row.kode);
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
            },
            removeRow(idx) {
                if (this.coaRows.length > 1) {
                    this.coaRows.splice(idx, 1);
                    this.syncNominalFromRows();
                }
            }
        }"
        class="space-y-6">

        <!-- Header -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                    Form Pengajuan Anggaran {{ $user->role_label }}
                </h1>
                <p class="text-xs text-slate-600 mt-1">
                    Isi rincian kebutuhan anggaran divisi Anda. Usulan otomatis masuk ke antrean verifikasi Divisi Anggaran &amp; Manajer Keuangan.
                </p>
            </div>
            <a href="{{ route('pengajuan-anggaran.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition shrink-0">
                ← Kembali ke Daftar
            </a>
        </div>

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-900 rounded-2xl p-4 shadow-2xs space-y-1">
                <div class="text-xs font-black uppercase tracking-wider text-rose-700">Mohon periksa isian formulir:</div>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 shadow-xs">
            <form action="{{ route('pengajuan-anggaran.store') }}" method="POST" class="space-y-6">
                @csrf

                <!-- BAGIAN 1: IDENTITAS DOKUMEN & BIDANG -->
                <div>
                    <h2 class="text-xs font-black text-[#0E527B] uppercase tracking-wider pb-2 border-b border-slate-200">
                        1. Identitas Pengajuan &amp; Bidang Anggaran
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Pengajuan <span class="text-rose-500">*</span></label>
                            <input type="text" name="no_pengajuan" value="{{ old('no_pengajuan', $noPengajuanSuggested) }}" required readonly
                                   class="w-full text-xs font-mono font-bold rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-slate-800">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Bukti Pengeluaran (BP)</label>
                            <input type="text" name="no_bp" value="{{ old('no_bp', $noBpSuggested) }}" readonly
                                   class="w-full text-xs font-mono font-bold rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-slate-800">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pengajuan <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', date('Y-m-d')) }}" required
                                   class="w-full text-xs font-bold rounded-xl border border-slate-300 px-3 py-2.5 text-slate-800 focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Bidang / Unit Pengusul <span class="text-rose-500">*</span></label>
                            @if($isSingleBidang)
                                @php $onlyInfo = reset($master21); @endphp
                                <input type="hidden" name="divisi" value="{{ $selectedDivisi }}">
                                <div class="w-full text-xs font-black rounded-xl border border-sky-200 bg-sky-50 px-3 py-2.5 text-[#0E527B]">
                                    {{ $onlyInfo['nama_lengkap'] ?? $user->role_label }}
                                </div>
                            @else
                                <select name="divisi" x-model="selectedDivisi"
                                        @change="coaRows = [{ kode: '', nama: '', nominal: nominal, rincian: '' }]; selectedKodePerkiraan = '';"
                                        required
                                        class="w-full text-xs font-bold rounded-xl border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-2 focus:ring-blue-500">
                                    @foreach($daftarDivisi as $kode => $label)
                                        <option value="{{ $kode }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    </div>

                    <!-- Indikator Plafon Real-Time -->
                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-xs">
                        <div>
                            <span class="text-[11px] font-bold text-slate-500 block">Plafon RAB Bulan Ini</span>
                            <span class="font-mono font-black text-slate-900 text-sm" x-text="formatRupiah(currentPlafon.plafon)"></span>
                        </div>
                        <div>
                            <span class="text-[11px] font-bold text-slate-500 block">Sudah Disetujui / Cair</span>
                            <span class="font-mono font-bold text-amber-700 text-sm" x-text="formatRupiah(currentPlafon.realisasi)"></span>
                        </div>
                        <div>
                            <span class="text-[11px] font-bold text-slate-500 block">Sisa Plafon Tersedia</span>
                            <span class="font-mono font-black text-sm" :class="currentPlafon.sisa > 0 ? 'text-emerald-700' : 'text-rose-600'" x-text="formatRupiah(currentPlafon.sisa)"></span>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 2: AKUN PERKIRAAN (COA) -->
                <div>
                    <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                        <h2 class="text-xs font-black text-[#0E527B] uppercase tracking-wider">
                            2. Akun Perkiraan Anggaran (COA)
                        </h2>
                        <button type="button" @click="addRow()"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700 transition cursor-pointer">
                            + Tambah Baris COA
                        </button>
                    </div>

                    <input type="hidden" name="kode_perkiraan" :value="coaRows[0]?.kode || selectedKodePerkiraan">
                    <input type="hidden" name="nama_perkiraan" :value="coaRows[0]?.nama || ''">

                    <div class="space-y-3 mt-4">
                        <template x-for="(row, idx) in coaRows" :key="idx">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/50 items-end">
                                <div :class="coaRows.length > 1 ? 'md:col-span-5' : 'md:col-span-12'">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                        Pilih Akun Perkiraan (COA) <span class="text-slate-400 font-normal">(opsional, default beban bidang)</span>
                                    </label>
                                    <select :name="'coa_items[' + idx + '][kode]'" x-model="row.kode" @change="syncRowCoa(idx)"
                                            class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-white px-3 py-2 text-slate-800">
                                        <option value="">-- Gunakan Pos Beban Utama Bidang --</option>
                                        <template x-for="coa in currentCoas" :key="coa.kode">
                                            <option :value="coa.kode" x-text="coa.kode + ' — ' + coa.nama + ' (Sisa: ' + formatRupiah(coa.sisa) + ')'"></option>
                                        </template>
                                    </select>
                                    <input type="hidden" :name="'coa_items[' + idx + '][nama]'" x-model="row.nama">
                                </div>

                                <template x-if="coaRows.length > 1">
                                    <div class="md:col-span-3">
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nominal Baris (Rp)</label>
                                        <input type="number" :name="'coa_items[' + idx + '][nominal]'" x-model="row.nominal" @input="syncNominalFromRows()" min="0" step="1000"
                                               class="w-full text-xs font-mono font-bold rounded-xl border border-slate-300 bg-white px-3 py-2">
                                    </div>
                                </template>

                                <template x-if="coaRows.length > 1">
                                    <div class="md:col-span-3">
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Rincian Item</label>
                                        <input type="text" :name="'coa_items[' + idx + '][rincian]'" x-model="row.rincian" placeholder="Detail singkat..."
                                               class="w-full text-xs rounded-xl border border-slate-300 bg-white px-3 py-2">
                                    </div>
                                </template>

                                <template x-if="coaRows.length > 1">
                                    <div class="md:col-span-1 flex justify-end">
                                        <button type="button" @click="removeRow(idx)"
                                                class="px-2.5 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">
                                            Hapus
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- BAGIAN 3: NOMINAL & PENCAIRAN -->
                <div>
                    <h2 class="text-xs font-black text-[#0E527B] uppercase tracking-wider pb-2 border-b border-slate-200">
                        3. Nominal Usulan &amp; Rencana Pencairan
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Total Nominal Usulan (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number" name="nominal_diajukan" x-model="nominal" min="1000" step="1000" required
                                   placeholder="Contoh: 1500000"
                                   :class="isExceedPlafon ? 'border-rose-500 text-rose-900 bg-rose-50/40' : 'border-blue-300 text-slate-900 bg-blue-50/20'"
                                   class="w-full text-base font-mono font-black rounded-xl border px-3 py-2.5 focus:ring-2 focus:ring-blue-500">
                            <div class="flex items-center justify-between mt-1 text-[11px]">
                                <span class="text-slate-500">Terbaca:</span>
                                <span class="font-mono font-bold" :class="isExceedPlafon ? 'text-rose-600' : 'text-[#0E527B]'" x-text="formatRupiah(effectiveNominal)"></span>
                            </div>

                            <div x-show="isExceedPlafon" x-cloak class="mt-2 p-2.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-[11px] leading-snug">
                                <strong class="block font-bold">Melebihi Sisa Plafon:</strong>
                                <span x-text="exceedWarningMessage"></span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemohon / Penanggung Jawab <span class="text-rose-500">*</span></label>
                            <input type="text" name="pemohon" value="{{ old('pemohon', Auth::user()->name ?? '') }}" required
                                   class="w-full text-xs font-bold rounded-xl border border-slate-300 px-3 py-2.5 text-slate-800 focus:ring-2 focus:ring-blue-500">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Staf atau penanggung jawab penggunaan anggaran</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pencairan yang Diusulkan <span class="text-rose-500">*</span></label>
                            <select name="metode_pencairan" x-model="metodePencairan" required
                                    class="w-full text-xs font-semibold rounded-xl border border-slate-300 px-3 py-2.5 text-slate-800">
                                <option value="tunai">Tunai via Kasir Keuangan</option>
                                <option value="transfer">Transfer Rekening Bank</option>
                            </select>
                        </div>

                        <div x-show="metodePencairan === 'transfer'" x-cloak class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Bank</label>
                                <select name="bank_penerima" class="w-full text-xs font-semibold rounded-xl border border-slate-300 px-2 py-2.5">
                                    <option value="BCA">BCA</option>
                                    <option value="BJB">BJB</option>
                                    <option value="Mandiri">Mandiri</option>
                                    <option value="BRI">BRI</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">No. Rekening</label>
                                <input type="text" name="no_rekening" value="{{ old('no_rekening') }}" placeholder="No. rekening..."
                                       class="w-full text-xs font-mono font-bold rounded-xl border border-slate-300 px-2 py-2.5">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 4: RINCIAN KEPERLUAN -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Rincian Keperluan Dana <span class="text-rose-500">*</span></label>
                    <textarea name="keterangan" rows="3" required
                              placeholder="Jelaskan rincian kebutuhan anggaran divisi Anda secara jelas untuk proses verifikasi Divisi Anggaran &amp; Keuangan..."
                              class="w-full text-xs rounded-xl border border-slate-300 p-3 text-slate-800 leading-relaxed focus:ring-2 focus:ring-blue-500">{{ old('keterangan') }}</textarea>
                </div>

                <div class="bg-sky-50 border border-sky-200 rounded-xl p-3.5 text-xs text-[#0E527B] font-semibold">
                    Setelah dikirim, pengajuan berstatus <strong>Pending (Menunggu ACC)</strong> dan masuk langsung ke antrean verifikasi Divisi Anggaran &amp; Manajer Keuangan.
                </div>

                <div class="flex flex-col sm:flex-row items-end sm:items-center justify-between gap-3 pt-3 border-t border-slate-200">
                    <div x-show="isExceedPlafon" x-cloak class="text-xs font-bold text-rose-600">
                        Nominal pengajuan melebihi sisa plafon RAB.
                    </div>
                    <div x-show="!isExceedPlafon"></div>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('pengajuan-anggaran.index') }}"
                           class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            Batal
                        </a>
                        <button type="submit"
                                :disabled="isExceedPlafon"
                                :class="isExceedPlafon ? 'bg-slate-200 text-slate-400 border-slate-300 cursor-not-allowed' : 'bg-[#FFB900] hover:bg-amber-300 text-amber-950 border-amber-500 cursor-pointer shadow-xs'"
                                class="px-6 py-2.5 rounded-xl text-xs font-black transition border">
                            Kirim Pengajuan Anggaran
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
