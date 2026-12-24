<x-app-layout>
    <div x-data="{
            selectedDivisi: '{{ old('divisi', $selectedDivisi) }}',
            allCoaByBidang: @js($allCoaByBidang),
            plafonByBidang: @js($plafonByBidang),
            metodePencairan: '{{ old('metode_pencairan', 'tunai') }}',
            nominal: @js(old('nominal_diajukan', '')),
            selectedKodePerkiraan: '{{ old('kode_perkiraan', '') }}',
            coaRows: [{ kode: '{{ old('kode_perkiraan', '') }}', nama: '{{ old('nama_perkiraan', '') }}', nominal: @js(old('nominal_diajukan', '')), rincian: '' }],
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
            get coaExceedError() {
                const totalsByKode = {};
                if (this.coaRows.length > 1) {
                    const fallbackSlice = (Number(this.nominal) || 0) / Math.max(1, this.coaRows.length);
                    for (const r of this.coaRows) {
                        if (!r.kode) continue;
                        const nom = Number(r.nominal) > 0 ? Number(r.nominal) : fallbackSlice;
                        totalsByKode[r.kode] = (totalsByKode[r.kode] || 0) + nom;
                    }
                } else {
                    const k = this.coaRows[0]?.kode || this.selectedKodePerkiraan;
                    if (k) {
                        totalsByKode[k] = Number(this.nominal) || 0;
                    }
                }

                for (const [kode, reqNom] of Object.entries(totalsByKode)) {
                    const detail = this.getCoaDetail(kode);
                    if (!detail) continue;
                    const plafon = Number(detail.alokasi) || 0;
                    const realisasi = Number(detail.realisasi) || 0;
                    const sisa = Number(detail.sisa) || 0;
                    if (plafon > 0 || detail.rab_ditetapkan) {
                        if (sisa <= 0) {
                            return 'Sisa plafon perkiraan ' + kode + ' (' + detail.nama + ') sudah habis (Plafon: ' + this.formatRupiah(plafon) + ', Realisasi: ' + this.formatRupiah(realisasi) + ', Sisa: Rp 0).';
                        }
                        if (reqNom > sisa) {
                            return 'Nominal perkiraan ' + kode + ' (' + detail.nama + ') sebesar ' + this.formatRupiah(reqNom) + ' melebihi sisa plafon perkiraan (' + this.formatRupiah(sisa) + ' dari plafon ' + this.formatRupiah(plafon) + ').';
                        }
                    }
                }
                return null;
            },
            get isExceedPlafon() {
                return this.currentPlafon.sisa <= 0 || this.effectiveNominal > this.currentPlafon.sisa || this.coaExceedError !== null;
            },
            get exceedWarningMessage() {
                if (this.coaExceedError) {
                    return this.coaExceedError;
                }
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
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-2xl bg-[#0E527B] text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                        Form Pengajuan Anggaran {{ $user->role_label }}
                    </h1>
                    <p class="text-xs text-slate-600 mt-1">
                        Isi rincian kebutuhan anggaran divisi Anda. Usulan otomatis masuk ke antrean verifikasi Divisi Anggaran &amp; Manajer Keuangan.
                    </p>
                </div>
            </div>
            <a href="{{ route('pengajuan-anggaran.index') }}"
               class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition shrink-0 whitespace-nowrap">
                ← Kembali ke Daftar
            </a>
        </div>

        @if($errors->any())
            <div class="bg-slate-50 border border-slate-200 text-slate-900 rounded-2xl p-4 shadow-2xs space-y-1">
                <div class="text-xs font-black uppercase tracking-wider text-slate-700">Mohon periksa isian formulir:</div>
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
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Pengajuan <span class="text-slate-500">*</span></label>
                            <input type="text" name="no_pengajuan" value="{{ old('no_pengajuan', $noPengajuanSuggested) }}" required readonly
                                   class="w-full h-10 text-xs font-mono font-bold rounded-xl border border-slate-300 bg-slate-100 px-3 text-slate-800">
                            <span class="text-[10px] text-slate-400 mt-1 block">Nomor registrasi otomatis</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Bukti Pengeluaran (BP)</label>
                            <input type="text" name="no_bp" value="{{ old('no_bp', $noBpSuggested) }}" readonly
                                   class="w-full h-10 text-xs font-mono font-bold rounded-xl border border-slate-300 bg-slate-100 px-3 text-slate-800">
                            <span class="text-[10px] text-slate-400 mt-1 block">Format resmi BP Priangan</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pengajuan <span class="text-slate-500">*</span></label>
                            <input type="date" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', date('Y-m-d')) }}" required
                                   class="w-full h-10 text-xs font-bold rounded-xl border border-slate-300 px-3 text-slate-800 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500">
                            <span class="text-[10px] text-slate-400 mt-1 block">Tanggal buku pengajuan</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Bidang / Unit Pengusul <span class="text-slate-500">*</span></label>
                            @if($isSingleBidang)
                                @php $onlyInfo = reset($master21); @endphp
                                <input type="hidden" name="divisi" value="{{ $selectedDivisi }}">
                                <div class="w-full h-10 flex items-center text-xs font-black rounded-xl border border-kp-blue-200 bg-kp-blue-50 px-3 text-[#0E527B]">
                                    {{ $onlyInfo['nama_lengkap'] ?? $user->role_label }}
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1 block">Terkunci otomatis sesuai divisi</span>
                            @else
                                <select name="divisi" x-model="selectedDivisi"
                                        @change="coaRows = [{ kode: '', nama: '', nominal: nominal, rincian: '' }]; selectedKodePerkiraan = '';"
                                        required
                                        class="w-full h-10 text-xs font-bold rounded-xl border border-slate-300 px-3 text-slate-900 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500">
                                    @foreach($daftarDivisi as $kode => $label)
                                        <option value="{{ $kode }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <span class="text-[10px] text-slate-400 mt-1 block">Pilih bidang di bawah kewenangan unit</span>
                            @endif
                        </div>
                    </div>

                    <!-- Indikator Plafon Real-Time -->
                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs">
                        <div>
                            <span class="text-[11px] font-bold text-slate-500 block uppercase tracking-wide">Plafon RAB Bulan Ini</span>
                            <span class="font-mono font-black text-slate-900 text-sm mt-0.5 block" x-text="formatRupiah(currentPlafon.plafon)"></span>
                        </div>
                        <div>
                            <span class="text-[11px] font-bold text-slate-500 block uppercase tracking-wide">Sudah Disetujui / Cair</span>
                            <span class="font-mono font-bold text-slate-700 text-sm mt-0.5 block" x-text="formatRupiah(currentPlafon.realisasi)"></span>
                        </div>
                        <div>
                            <span class="text-[11px] font-bold text-slate-500 block uppercase tracking-wide">Sisa Plafon Tersedia</span>
                            <span class="font-mono font-black text-sm mt-0.5 block" :class="currentPlafon.sisa > 0 ? 'text-kp-blue-700' : 'text-slate-600'" x-text="formatRupiah(currentPlafon.sisa)"></span>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 2: AKUN PERKIRAAN (COA) -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
                        <div>
                            <h2 class="text-xs font-black text-[#0E527B] uppercase tracking-wider">
                                2. Akun Perkiraan Anggaran (COA)
                            </h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Pilih 1 atau lebih akun perkiraan (COA) sesuai rincian kebutuhan biaya bidang.
                            </p>
                        </div>
                        <button type="button" @click="addRow()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0E527B] hover:bg-[#07334F] text-white text-[11px] font-bold transition shadow-2xs cursor-pointer whitespace-nowrap">
                            <span>+ Tambah Baris COA</span>
                        </button>
                    </div>

                    <input type="hidden" name="kode_perkiraan" :value="coaRows[0]?.kode || selectedKodePerkiraan">
                    <input type="hidden" name="nama_perkiraan" :value="coaRows[0]?.nama || ''">

                    <div class="space-y-3 mt-4">
                        <template x-for="(row, idx) in coaRows" :key="idx">
                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-extrabold text-[#0E527B] uppercase tracking-wider"
                                          x-text="coaRows.length > 1 ? ('Rincian Perkiraan #' + (idx + 1)) : 'Akun Perkiraan Utama (COA)'"></span>
                                    <button type="button" x-show="coaRows.length > 1" @click="removeRow(idx)"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-[11px] font-bold cursor-pointer transition">
                                        Hapus Baris
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">
                                            Pilih Akun Perkiraan (COA) <span class="text-slate-400 font-normal">(opsional, default beban utama bidang)</span>
                                        </label>
                                        <select :name="'coa_items[' + idx + '][kode]'" x-model="row.kode" @change="syncRowCoa(idx)"
                                                class="w-full h-10 text-xs font-mono font-semibold rounded-xl border border-slate-300 bg-white px-3 text-slate-800 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500">
                                            <option value="">-- Gunakan Pos Beban Utama Bidang --</option>
                                            <template x-for="coa in currentCoas" :key="coa.kode">
                                                <option :value="coa.kode" :selected="row.kode === coa.kode" x-text="coa.kode + ' — ' + coa.nama + ' (Plafon: ' + formatRupiah(coa.alokasi) + ' | Sisa: ' + formatRupiah(coa.sisa) + ')'"></option>
                                            </template>
                                        </select>
                                        <input type="hidden" :name="'coa_items[' + idx + '][nama]'" x-model="row.nama">

                                        <!-- Info Plafon, Realisasi & Sisa Per Perkiraan (COA) -->
                                        <template x-if="row.kode && getCoaDetail(row.kode)">
                                            <div class="mt-2.5 grid grid-cols-1 sm:grid-cols-3 gap-2.5 rounded-xl border p-3 text-xs"
                                                 :class="(Number(getCoaDetail(row.kode).sisa) || 0) > 0 ? 'bg-kp-blue-50 border-kp-blue-200' : 'bg-slate-50 border-slate-200'">
                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-500 block">Plafon Perkiraan (Maks)</span>
                                                    <span class="font-mono font-black text-slate-900" x-text="formatRupiah(getCoaDetail(row.kode).alokasi)"></span>
                                                </div>
                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-500 block">Sudah Terealisasi</span>
                                                    <span class="font-mono font-bold text-slate-700" x-text="formatRupiah(getCoaDetail(row.kode).realisasi)"></span>
                                                </div>
                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-500 block">Sisa Bisa Diajukan</span>
                                                    <span class="font-mono font-black"
                                                          :class="(Number(getCoaDetail(row.kode).sisa) || 0) > 0 ? 'text-kp-blue-700' : 'text-slate-600'"
                                                          x-text="formatRupiah(getCoaDetail(row.kode).sisa)"></span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <div x-show="coaRows.length > 1">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Baris (Rp) <span class="text-slate-500">*</span></label>
                                        <input type="number" :name="'coa_items[' + idx + '][nominal]'" x-model="row.nominal" @input="syncNominalFromRows()" min="0" step="1000"
                                               placeholder="Contoh: 500000"
                                               class="w-full h-10 text-xs font-mono font-bold rounded-xl border border-slate-300 bg-white px-3 text-slate-900 focus:ring-2 focus:ring-kp-blue-500">
                                    </div>

                                    <div x-show="coaRows.length > 1">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Rincian Item</label>
                                        <input type="text" :name="'coa_items[' + idx + '][rincian]'" x-model="row.rincian"
                                               placeholder="Detail singkat penggunaan pos ini..."
                                               class="w-full h-10 text-xs rounded-xl border border-slate-300 bg-white px-3 text-slate-800 focus:ring-2 focus:ring-kp-blue-500">
                                    </div>
                                </div>

                                <template x-if="getCoaDetail(row.kode)">
                                    <div class="pt-2.5 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-slate-700">
                                        <div>
                                            <span class="font-bold text-[#0E527B]">Akun Terpilih:</span>
                                            <span class="font-mono font-bold text-slate-900" x-text="row.kode"></span> &mdash; <span x-text="row.nama"></span>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0">
                                            <span>Alokasi: <strong class="font-mono text-slate-900" x-text="formatRupiah(getCoaDetail(row.kode).alokasi)"></strong></span>
                                            <span class="text-kp-blue-700">Sisa Pos: <strong class="font-mono font-black" x-text="formatRupiah(getCoaDetail(row.kode).sisa)"></strong></span>
                                        </div>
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
                            <label class="block text-xs font-bold text-slate-700 mb-1">Total Nominal Usulan (Rp) <span class="text-slate-500">*</span></label>
                            <input type="number" name="nominal_diajukan" x-model="nominal" min="1000" step="1000" required
                                   placeholder="Contoh: 1500000"
                                   :class="isExceedPlafon ? 'border-slate-500 text-slate-900 bg-slate-50' : 'border-kp-blue-300 text-slate-900 bg-kp-blue-50'"
                                   class="w-full h-11 text-base font-mono font-black rounded-xl border px-3.5 focus:ring-2 focus:ring-kp-blue-500">
                            <div class="flex items-center justify-between mt-1.5 text-[11px]">
                                <span class="text-slate-500">Terbaca:</span>
                                <span class="font-mono font-bold" :class="isExceedPlafon ? 'text-slate-600' : 'text-[#0E527B]'" x-text="formatRupiah(effectiveNominal)"></span>
                            </div>

                            <div x-show="isExceedPlafon" x-cloak class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 text-[11px] leading-snug">
                                <strong class="block font-bold">Melebihi Sisa Plafon:</strong>
                                <span x-text="exceedWarningMessage"></span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemohon / Penanggung Jawab <span class="text-slate-500">*</span></label>
                            <input type="text" name="pemohon" value="{{ old('pemohon', Auth::user()->name ?? '') }}" required
                                   class="w-full h-11 text-xs font-bold rounded-xl border border-slate-300 px-3.5 text-slate-800 focus:ring-2 focus:ring-kp-blue-500">
                            <span class="text-[11px] text-slate-400 mt-1.5 block">Staf atau penanggung jawab penggunaan anggaran</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pencairan yang Diusulkan <span class="text-slate-500">*</span></label>
                            <select name="metode_pencairan" x-model="metodePencairan" required
                                    class="w-full h-10 text-xs font-semibold rounded-xl border border-slate-300 px-3 text-slate-800 focus:ring-2 focus:ring-kp-blue-500">
                                <option value="tunai">Tunai via Kasir Keuangan</option>
                                <option value="transfer">Transfer Rekening Bank</option>
                            </select>
                        </div>

                        <div x-show="metodePencairan === 'tunai'" class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 flex items-center text-[11px] text-slate-600">
                            Dana dicairkan melalui meja Kasir Kabar Priangan setelah pengajuan disetujui &amp; terbit Register PR.
                        </div>

                        <div x-show="metodePencairan === 'transfer'" x-cloak class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Bank Tujuan</label>
                                <select name="bank_penerima" class="w-full h-10 text-xs font-semibold rounded-xl border border-slate-300 px-2.5">
                                    <option value="BCA">BCA</option>
                                    <option value="BJB">BJB</option>
                                    <option value="Mandiri">Mandiri</option>
                                    <option value="BRI">BRI</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">No. Rekening</label>
                                <input type="text" name="no_rekening" value="{{ old('no_rekening') }}" placeholder="No. rekening..."
                                       class="w-full h-10 text-xs font-mono font-bold rounded-xl border border-slate-300 px-2.5">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 4: RINCIAN KEPERLUAN -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Rincian Keperluan Dana <span class="text-slate-500">*</span></label>
                    <textarea name="keterangan" rows="3" required
                              placeholder="Jelaskan rincian kebutuhan anggaran divisi Anda secara jelas untuk proses verifikasi Divisi Anggaran &amp; Keuangan..."
                              class="w-full text-xs rounded-xl border border-slate-300 p-3 text-slate-800 leading-relaxed focus:ring-2 focus:ring-kp-blue-500">{{ old('keterangan') }}</textarea>
                </div>

                <div class="bg-kp-blue-50 border border-kp-blue-200 rounded-xl p-3.5 text-xs text-[#0E527B] font-semibold">
                    Setelah dikirim, pengajuan berstatus <strong>Pending (Menunggu ACC)</strong> dan masuk langsung ke antrean verifikasi Divisi Anggaran &amp; Manajer Keuangan.
                </div>

                <div class="flex flex-col sm:flex-row items-end sm:items-center justify-between gap-3 pt-3 border-t border-slate-200">
                    <div x-show="isExceedPlafon" x-cloak class="text-xs font-bold text-slate-600">
                        Nominal pengajuan melebihi sisa plafon RAB.
                    </div>
                    <div x-show="!isExceedPlafon"></div>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('pengajuan-anggaran.index') }}"
                           class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition whitespace-nowrap">
                            Batal
                        </a>
                        <button type="submit"
                                :disabled="isExceedPlafon"
                                :class="isExceedPlafon ? 'bg-slate-200 text-slate-400 border-slate-300 cursor-not-allowed' : 'bg-kp-blue-600 hover:bg-kp-blue-700 text-white border-slate-500 cursor-pointer shadow-xs'"
                                class="px-6 py-2.5 rounded-xl text-xs font-black transition border whitespace-nowrap">
                            Kirim Pengajuan Anggaran
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
