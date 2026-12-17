<x-app-layout>
    @php
        $initialTab = old('_tab', request('tab', 'manual'));
        $oldLines = old('lines');
        $defaultRows = [];
        if (is_array($oldLines) && count($oldLines) >= 2) {
            foreach ($oldLines as $i => $row) {
                $defaultRows[] = [
                    'uid'              => $i + 1,
                    'akun'             => (string) ($row['akun'] ?? ''),
                    'keterangan_baris' => (string) ($row['keterangan_baris'] ?? ''),
                    'debet'            => ($row['debet'] ?? '') !== '' ? (float) $row['debet'] : '',
                    'kredit'           => ($row['kredit'] ?? '') !== '' ? (float) $row['kredit'] : '',
                ];
            }
        } else {
            $defaultRows = [
                ['uid' => 1, 'akun' => '', 'keterangan_baris' => '', 'debet' => '', 'kredit' => ''],
                ['uid' => 2, 'akun' => '', 'keterangan_baris' => '', 'debet' => '', 'kredit' => ''],
            ];
        }
    @endphp

    <div class="space-y-5" x-data="{
        activeTab: @js($initialTab),
        nextUid: {{ count($defaultRows) + 1 }},
        rows: @js($defaultRows),
        umFaktur: @js(old('no_faktur', '')),
        umNominal: @js(old('nominal', '')),
        addRow() {
            this.rows.push({ uid: this.nextUid++, akun: '', keterangan_baris: '', debet: '', kredit: '' });
        },
        removeRow(idx) {
            if (this.rows.length <= 2) return;
            this.rows.splice(idx, 1);
        },
        clearOpposite(idx, side) {
            const val = parseFloat(this.rows[idx][side] || 0);
            if (val > 0) {
                this.rows[idx][side === 'debet' ? 'kredit' : 'debet'] = '';
            }
        },
        totalDebet() {
            return this.rows.reduce((sum, r) => sum + (parseFloat(r.debet) || 0), 0);
        },
        totalKredit() {
            return this.rows.reduce((sum, r) => sum + (parseFloat(r.kredit) || 0), 0);
        },
        isBalanced() {
            const d = this.totalDebet();
            const k = this.totalKredit();
            return d > 0 && Math.abs(d - k) < 0.01;
        },
        formatRp(n) {
            return new Intl.NumberFormat('id-ID').format(Math.round(n || 0));
        },
        pilihFakturUm(noFaktur, sisaNominal) {
            this.umFaktur = noFaktur;
            this.umNominal = Math.round(parseFloat(sisaNominal || 0));
            this.$nextTick(() => {
                const inputFaktur = document.getElementById('inputUmNoFaktur');
                if (inputFaktur) inputFaktur.focus();
            });
        }
    }">

        <!-- Header Halaman (Standar Role Iklan & Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Jurnal Memorial
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Pencatatan jurnal penyesuaian dan realisasi uang muka iklan.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('accounting.gl.jurnal') }}"
                   class="inline-flex items-center gap-1.5 h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                    <span>Kembali</span>
                </a>
                <a href="{{ route('accounting.gl.buku-besar') }}"
                   class="inline-flex items-center gap-1.5 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <span>Buku Besar</span>
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 rounded-xl text-xs sm:text-sm font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs sm:text-sm font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs sm:text-sm font-semibold shadow-2xs">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Ringkasan KPI (Standar Iklan: 4 Kolom) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Jurnal</span>
                <span class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums block">{{ number_format($stats['total_memorial'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Transaksi</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Nominal</span>
                <span class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums block">Rp {{ number_format($stats['total_nominal'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Posted</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Menunggu Persetujuan</span>
                <span class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums block">{{ number_format($stats['draft_count'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Draf</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Saldo Uang Muka</span>
                <span class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums block">Rp {{ number_format($stats['saldo_um_aktif'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 mt-1 block">{{ $daftarUangMuka->count() }} Faktur</span>
            </div>
        </div>

        <!-- Card Menu Utama (Tab Tanpa Penomoran) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="flex items-center gap-1 px-4 pt-2 border-b border-slate-200 bg-slate-50">
                <button type="button"
                        @click="activeTab = 'manual'"
                        :class="activeTab === 'manual' ? 'border-kp-blue-600 text-kp-blue-700 font-bold bg-white rounded-t-lg' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-4 py-2.5 text-sm border-b-2 transition cursor-pointer whitespace-nowrap">
                    Jurnal Memorial
                </button>
                <button type="button"
                        @click="activeTab = 'realisasi'"
                        :class="activeTab === 'realisasi' ? 'border-kp-blue-600 text-kp-blue-700 font-bold bg-white rounded-t-lg' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-4 py-2.5 text-sm border-b-2 transition cursor-pointer inline-flex items-center gap-2 whitespace-nowrap">
                    <span>Realisasi Uang Muka</span>
                    @if($daftarUangMuka->count() > 0)
                        <span class="px-2 py-0.5 text-xs font-mono font-bold rounded-full bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            {{ $daftarUangMuka->count() }}
                        </span>
                    @endif
                </button>
            </div>

            <!-- Halaman Tab: Jurnal Memorial -->
            <div x-show="activeTab === 'manual'" class="p-4 sm:p-5">
                <form method="POST" action="{{ route('accounting.gl.memorial.store') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="_tab" value="manual">

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal <span class="text-rose-500">*</span></label>
                            <input type="date"
                                   name="tanggal"
                                   value="{{ old('tanggal', date('Y-m-d')) }}"
                                   required
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                        </div>

                        <div class="md:col-span-3">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">No. Bukti</label>
                            <input type="text"
                                   name="referensi"
                                   value="{{ old('referensi') }}"
                                   placeholder="Otomatis"
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                        </div>

                        <div class="md:col-span-3">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pihak Terkait</label>
                            <input type="text"
                                   name="partner_nama"
                                   value="{{ old('partner_nama') }}"
                                   placeholder="Nama pemasang / agen / vendor"
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                        </div>

                        <div class="md:col-span-4">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Keterangan <span class="text-rose-500">*</span></label>
                            <input type="text"
                                   name="keterangan"
                                   value="{{ old('keterangan') }}"
                                   required
                                   placeholder="Uraian transaksi..."
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                        </div>
                    </div>

                    <!-- Daftar Akun Debet & Kredit -->
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                            <h2 class="text-sm font-bold text-slate-900">Daftar Akun</h2>
                            <button type="button"
                                    @click="addRow()"
                                    class="inline-flex items-center gap-1.5 h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                                <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                <span>Tambah Baris</span>
                            </button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm no-brand-table border-collapse">
                                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 uppercase text-xs font-semibold">
                                    <tr>
                                        <th class="py-3 px-3.5 w-12 text-center">No</th>
                                        <th class="py-3 px-3.5 min-w-[300px]">Akun Perkiraan <span class="text-rose-500">*</span></th>
                                        <th class="py-3 px-3.5 min-w-[180px]">Catatan</th>
                                        <th class="py-3 px-3.5 w-44 text-right">Debet (Rp)</th>
                                        <th class="py-3 px-3.5 w-44 text-right">Kredit (Rp)</th>
                                        <th class="py-3 px-3.5 w-16 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <template x-for="(row, idx) in rows" :key="row.uid">
                                        <tr class="hover:bg-slate-50/80 transition"
                                            x-init="$nextTick(() => { if (typeof window.initCoaSearchSelects === 'function') window.initCoaSearchSelects($el); })">
                                            <td class="py-2.5 px-3.5 text-center font-mono text-sm text-slate-500" x-text="idx + 1"></td>
                                            <td class="py-2.5 px-3.5">
                                                <select :name="'lines[' + idx + '][akun]'"
                                                        x-model="row.akun"
                                                        required
                                                        data-placeholder="Cari kode atau nama akun..."
                                                        class="js-coa-select w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900">
                                                    <option value="">-- Pilih Akun --</option>
                                                    @foreach($daftarAkun as $akun)
                                                        @php $valOpt = $akun->kode_bidang . '|' . $akun->kode_perkiraan; @endphp
                                                        <option value="{{ $valOpt }}"
                                                                data-code="{{ $akun->kode_perkiraan }}"
                                                                data-name="{{ $akun->nama_perkiraan }}"
                                                                data-bidang="{{ $akun->bidang_singkat }}">
                                                            {{ $akun->kode_perkiraan }} - {{ $akun->nama_perkiraan }} ({{ $akun->bidang_singkat }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="py-2.5 px-3.5">
                                                <input type="text"
                                                       :name="'lines[' + idx + '][keterangan_baris]'"
                                                       x-model="row.keterangan_baris"
                                                       placeholder="Opsional"
                                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                                            </td>
                                            <td class="py-2.5 px-3.5">
                                                <input type="number"
                                                       :name="'lines[' + idx + '][debet]'"
                                                       x-model="row.debet"
                                                       @input="clearOpposite(idx, 'debet')"
                                                       min="0"
                                                       step="any"
                                                       placeholder="0"
                                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-right font-semibold text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                                            </td>
                                            <td class="py-2.5 px-3.5">
                                                <input type="number"
                                                       :name="'lines[' + idx + '][kredit]'"
                                                       x-model="row.kredit"
                                                       @input="clearOpposite(idx, 'kredit')"
                                                       min="0"
                                                       step="any"
                                                       placeholder="0"
                                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-right font-semibold text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                                            </td>
                                            <td class="py-2.5 px-3.5 text-center">
                                                <button type="button"
                                                        @click="removeRow(idx)"
                                                        :disabled="rows.length <= 2"
                                                        :class="rows.length <= 2 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-rose-50 hover:text-rose-600 cursor-pointer'"
                                                        class="w-8 h-8 rounded-lg inline-flex items-center justify-center text-slate-400 transition"
                                                        title="Hapus Baris">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Total & Aksi Simpan -->
                        <div class="px-4 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                            <div class="flex flex-wrap items-center gap-4 text-sm">
                                <div>
                                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Debet:</span>
                                    <span class="ml-1.5 font-mono tabular-nums font-bold text-slate-900" x-text="'Rp ' + formatRp(totalDebet())"></span>
                                </div>
                                <span class="text-slate-300">|</span>
                                <div>
                                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Kredit:</span>
                                    <span class="ml-1.5 font-mono tabular-nums font-bold text-slate-900" x-text="'Rp ' + formatRp(totalKredit())"></span>
                                </div>
                                <span x-show="isBalanced()"
                                      class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                    Seimbang
                                </span>
                                <span x-show="!isBalanced()"
                                      class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200"
                                      x-text="totalDebet() === 0 && totalKredit() === 0 ? 'Belum diisi' : 'Selisih Rp ' + formatRp(Math.abs(totalDebet() - totalKredit()))">
                                </span>
                            </div>

                            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                                <button type="submit" name="action_mode" value="draft"
                                        :disabled="!isBalanced()"
                                        :class="!isBalanced() ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-100 cursor-pointer'"
                                        class="h-11 px-5 bg-white border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl shadow-2xs transition flex items-center justify-center whitespace-nowrap">
                                    Simpan Draf
                                </button>
                                <button type="submit" name="action_mode" value="posted"
                                        :disabled="!isBalanced()"
                                        :class="!isBalanced() ? 'opacity-50 cursor-not-allowed' : 'hover:bg-kp-blue-700 active:bg-kp-blue-800 cursor-pointer'"
                                        class="h-11 px-6 bg-kp-blue-600 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center whitespace-nowrap">
                                    Simpan &amp; Posting
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Halaman Tab: Realisasi Uang Muka -->
            <div x-show="activeTab === 'realisasi'" x-cloak class="p-4 sm:p-5 space-y-5">
                <form method="POST" action="{{ route('accounting.gl.realisasi-uang-muka') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    @csrf
                    <input type="hidden" name="_tab" value="realisasi">

                    <div class="md:col-span-3">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal <span class="text-rose-500">*</span></label>
                        <input type="date"
                               name="tanggal"
                               value="{{ old('tanggal', date('Y-m-d')) }}"
                               required
                               class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    </div>

                    <div class="md:col-span-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">No. Faktur <span class="text-rose-500">*</span></label>
                        <input id="inputUmNoFaktur"
                               type="text"
                               name="no_faktur"
                               x-model="umFaktur"
                               required
                               placeholder="Pilih dari tabel atau ketik no faktur..."
                               class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nominal (Rp) <span class="text-rose-500">*</span></label>
                        <input type="number"
                               name="nominal"
                               x-model="umNominal"
                               placeholder="0"
                               min="1"
                               required
                               class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums font-bold text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    </div>

                    <div class="md:col-span-2">
                        <button type="submit"
                                class="w-full h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer whitespace-nowrap">
                            Posting
                        </button>
                    </div>
                </form>

                <!-- Tabel Saldo Uang Muka -->
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Daftar Saldo Uang Muka</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                            <thead>
                                <tr>
                                    <th class="py-3 px-3.5 w-12 text-center">No</th>
                                    <th class="py-3 px-3.5">No. Faktur</th>
                                    <th class="py-3 px-3.5">Pemasang</th>
                                    <th class="py-3 px-3.5">Tanggal</th>
                                    <th class="py-3 px-3.5 text-right">Uang Muka</th>
                                    <th class="py-3 px-3.5 text-right">Realisasi</th>
                                    <th class="py-3 px-3.5 text-right">Sisa Saldo</th>
                                    <th class="py-3 px-3.5 text-center w-24">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse($daftarUangMuka as $i => $um)
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-3.5 px-3.5 text-center font-mono text-slate-500">{{ $i + 1 }}</td>
                                        <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">{{ $um->no_faktur }}</td>
                                        <td class="py-3.5 px-3.5 font-medium text-slate-800">{{ $um->partner_nama }}</td>
                                        <td class="py-3.5 px-3.5 font-mono text-slate-600">{{ $um->tgl_terakhir ? \Carbon\Carbon::parse($um->tgl_terakhir)->format('d/m/Y') : '-' }}</td>
                                        <td class="py-3.5 px-3.5 text-right font-mono tabular-nums">Rp {{ number_format($um->total_um, 0, ',', '.') }}</td>
                                        <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-500">Rp {{ number_format($um->sudah_realisasi, 0, ',', '.') }}</td>
                                        <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">Rp {{ number_format($um->sisa_um, 0, ',', '.') }}</td>
                                        <td class="py-3.5 px-3.5 text-center">
                                            <button type="button"
                                                    @click="pilihFakturUm(@js($um->no_faktur), {{ (float) $um->sisa_um }})"
                                                    class="px-3 py-1.5 bg-kp-blue-50 hover:bg-kp-blue-600 text-kp-blue-700 hover:text-white border border-kp-blue-200 rounded-lg text-xs font-semibold transition cursor-pointer">
                                                Pilih
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-10 text-center text-slate-500 text-sm">
                                            Tidak ada saldo uang muka yang belum direalisasikan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Jurnal Memorial -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Jurnal Memorial</h2>
                <a href="{{ route('accounting.gl.jurnal', ['gab' => 'MEM', 'range' => 'month']) }}"
                   class="text-xs sm:text-sm font-semibold text-kp-blue-700 hover:underline whitespace-nowrap">
                    Lihat Semua
                </a>
            </div>
            <div class="overflow-x-auto min-h-[220px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5">No. Jurnal</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">No. Bukti</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-right">Nominal (Rp)</th>
                            <th class="py-3 px-3.5 text-center w-28">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($recentMemorial as $idx => $jm)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">{{ $jm->no_jurnal }}</td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">{{ \Carbon\Carbon::parse($jm->tanggal)->format('d/m/Y') }}</td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">{{ $jm->referensi ?: '-' }}</td>
                                <td class="py-3.5 px-3.5 max-w-md truncate text-slate-800" title="{{ $jm->keterangan }}">{{ $jm->keterangan }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                    Rp {{ number_format($jm->total_debet, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($jm->status === 'draft')
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200">Draf</span>
                                    @elseif($jm->reversed_by_jurnal_id)
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-300">Dibalik</span>
                                    @else
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">Posted</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-500 text-sm">
                                    Belum ada riwayat Jurnal Memorial.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
