@php
    $initialCoaRows = collect($coaItems)->map(fn ($c) => [
        'kode_perkiraan'    => $c['kode_perkiraan'],
        'perkiraan'         => $c['perkiraan'],
        'pengajuan_awal'    => (float) ($c['pengajuan_awal'] ?? 0),
        'rab'               => (float) ($c['rab'] ?? 0),
        'rab_ditetapkan'    => (bool) ($c['rab_ditetapkan'] ?? false),
        'realisasi'         => (float) ($c['realisasi'] ?? 0),
        'usulan_keterangan' => $c['usulan_keterangan'] ?? '',
        'keterangan'        => $c['keterangan'] ?? '',
    ])->values()->all();
@endphp

<x-app-layout>
    <div x-data="{
        tab: '{{ $activeTab }}',
        editModal: false,
        inlineEditMode: false,
        initialCoaRows: @js($initialCoaRows),
        coaRows: @js($initialCoaRows),
        activeItem: { kode_bagian: '{{ $selectedBidang }}', kode_perkiraan: '', nama: '', pengajuan_awal: 0, usulan_keterangan: '', rab: 0, keterangan: '' },
        get totalRabLive() {
            return this.coaRows.reduce((sum, r) => sum + (Number(r.rab) || 0), 0);
        },
        get totalRealisasiLive() {
            return this.coaRows.reduce((sum, r) => sum + (Number(r.realisasi) || 0), 0);
        },
        get totalSisaLive() {
            return this.totalRabLive - this.totalRealisasiLive;
        },
        get totalPersenLive() {
            if (this.totalRabLive <= 0) return 0;
            return Math.min(100, Math.round((this.totalRealisasiLive / this.totalRabLive) * 1000) / 10);
        },
        rowPersen(row) {
            const rab = Number(row.rab) || 0;
            const realisasi = Number(row.realisasi) || 0;
            if (rab <= 0) return 0;
            return Math.min(100, Math.round((realisasi / rab) * 1000) / 10);
        },
        formatRupiah(val) {
            const n = Number(val) || 0;
            return n > 0 ? ('Rp ' + Math.round(n).toLocaleString('id-ID')) : '-';
        },
        formatRupiahAlways(val) {
            const n = Number(val) || 0;
            return 'Rp ' + Math.round(n).toLocaleString('id-ID');
        },
        openEditCoa(item) {
            this.activeItem = {
                kode_bagian: '{{ $selectedBidang }}',
                kode_perkiraan: item.kode_perkiraan,
                nama: item.perkiraan,
                pengajuan_awal: Number(item.pengajuan_awal) || 0,
                usulan_keterangan: item.usulan_keterangan || '',
                rab: Number(item.rab) || 0,
                keterangan: item.keterangan || ''
            };
            this.editModal = true;
        },
        copyAllFromPengajuanAwal() {
            this.coaRows.forEach(r => {
                if ((Number(r.pengajuan_awal) || 0) > 0) {
                    r.rab = Number(r.pengajuan_awal);
                }
            });
        },
        copyRowFromPengajuanAwal(idx) {
            const row = this.coaRows[idx];
            if (row) {
                row.rab = Number(row.pengajuan_awal) || 0;
            }
        },
        resetBatchEdit() {
            this.coaRows = JSON.parse(JSON.stringify(this.initialCoaRows));
            this.inlineEditMode = false;
        },
        normalizeBatchInputs() {
            this.coaRows.forEach(r => {
                r.rab = Math.max(0, Number(r.rab) || 0);
            });
        }
    }" class="space-y-5">

        <!-- 1. Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            RAB Priangan (Rencana Anggaran Biaya)
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            Menu Entry DOS
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-2xl">
                        Pengajuan awal dari bidang, penetapan/edit RAB hasil rapat anggaran, kontrol realisasi BP, dan sisa anggaran berjalan.
                    </p>
                </div>
            </div>

            <form method="GET" action="{{ route('keuangan.anggaran.entry.rab') }}" class="flex items-center gap-2 shrink-0">
                <input type="hidden" name="kode_bagian" value="{{ $selectedBidang }}">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <label class="text-sm font-semibold text-slate-700">Periode:</label>
                <input type="month" name="periode" value="{{ $periode }}"
                       class="h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                <button type="submit" class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold rounded-xl transition shadow-xs cursor-pointer">
                    Pilih
                </button>
            </form>
        </div>

        @if(session('success'))
            <div class="bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-800 rounded-xl p-4 shadow-2xs text-xs sm:text-sm font-semibold flex items-center justify-between gap-3">
                <span>{{ session('success') }}</span>
                <button type="button" @click="$el.parentElement.remove()" class="text-kp-blue-600 hover:text-kp-blue-900 text-base font-bold cursor-pointer">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 shadow-2xs text-xs sm:text-sm font-semibold space-y-1">
                @foreach($errors->all() as $err)
                    <div>&bull; {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- 2. 5 Stat Summary Cards (Pengajuan Awal -> RAB -> Realisasi -> Sisa -> Serapan) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">1. Pengajuan Awal</span>
                <div class="mt-1 text-lg xl:text-xl font-bold font-mono tabular-nums text-kp-blue-700">
                    Rp {{ number_format($totalPengajuanAwal ?? 0, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">
                    Usulan awal semua bidang
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">2. Plafon RAB (Rapat)</span>
                <div class="mt-1 text-lg xl:text-xl font-bold font-mono tabular-nums text-slate-900">
                    Rp {{ number_format($totalPlafon, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">
                    Periode {{ \Carbon\Carbon::parse($periode)->translatedFormat('F Y') }}
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">3. Realisasi Terpakai</span>
                <div class="mt-1 text-lg xl:text-xl font-bold font-mono tabular-nums text-kp-blue-700">
                    Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">BP Disetujui &amp; Dicairkan</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">4. Sisa RAB Tersedia</span>
                <div class="mt-1 text-lg xl:text-xl font-bold font-mono tabular-nums {{ $totalSisa >= 0 ? 'text-kp-blue-700' : 'text-rose-600' }}">
                    Rp {{ number_format($totalSisa, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">Saldo plafon belum terpakai</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">5. Tingkat Serapan</span>
                <div class="mt-1 text-lg xl:text-xl font-bold font-mono tabular-nums text-slate-900">
                    {{ $totalPersen }}%
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 mt-2 overflow-hidden">
                    <div class="bg-kp-blue-600 h-2 rounded-full" style="width: {{ min(100, $totalPersen) }}%"></div>
                </div>
            </div>
        </div>

        <!-- 3. Tab Navigasi -->
        <div class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 overflow-x-auto">
                <button type="button" @click="tab = 'perkiraan'"
                        :class="tab === 'perkiraan' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold'"
                        class="h-10 px-4 rounded-xl text-xs sm:text-sm transition cursor-pointer whitespace-nowrap">
                    Rincian Per Perkiraan (Pengajuan Awal &amp; RAB)
                </button>
                <button type="button" @click="tab = 'rekap'"
                        :class="tab === 'rekap' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold'"
                        class="h-10 px-4 rounded-xl text-xs sm:text-sm transition cursor-pointer whitespace-nowrap">
                    Rekap Bidang Priangan
                </button>
            </div>

            <a href="{{ route('keuangan.anggaran.cetak.per-bidang', ['kode_bagian' => $selectedBidang, 'periode' => $periode, 'cetak' => 1]) }}"
               target="_blank"
               class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs sm:text-sm font-semibold transition whitespace-nowrap shadow-2xs">
                Cetak Format Dot-Matrix (Bidang {{ $selectedBidang }})
            </a>
        </div>

        <!-- TAB CONTENT 1: RINCIAN KODE PERKIRAAN (COA) PER BIDANG -->
        <div x-show="tab === 'perkiraan'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
                <form method="GET" action="{{ route('keuangan.anggaran.entry.rab') }}" class="flex items-center gap-3 flex-wrap">
                    <input type="hidden" name="periode" value="{{ $periode }}">
                    <input type="hidden" name="tab" value="perkiraan">
                    <label class="text-sm font-semibold text-slate-700 whitespace-nowrap">Pilih Bidang:</label>
                    <select name="kode_bagian" onchange="this.form.submit()"
                            class="h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 max-w-xs sm:max-w-md shadow-2xs">
                        @foreach($bidangMaster as $kb => $bm)
                            <option value="{{ $bm['kode'] }}" {{ (string)$selectedBidang === (string)$bm['kode'] ? 'selected' : '' }}>
                                {{ $bm['nama_lengkap'] }}
                            </option>
                        @endforeach
                    </select>
                </form>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="text-xs sm:text-sm font-semibold px-3 py-1.5 rounded-xl bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        Bidang Aktif: <strong>{{ $selectedMaster['nama_lengkap'] ?? $selectedBidang }}</strong>
                    </span>
                    <button type="button"
                            @click="inlineEditMode ? resetBatchEdit() : (inlineEditMode = true)"
                            :class="inlineEditMode ? 'bg-kp-blue-600 hover:bg-kp-blue-700 text-white border-kp-blue-600' : 'bg-white hover:bg-slate-50 text-kp-blue-700 border-kp-blue-200'"
                            class="inline-flex items-center h-10 px-4 rounded-xl border font-semibold text-xs sm:text-sm transition shadow-2xs cursor-pointer whitespace-nowrap">
                        <span x-text="inlineEditMode ? 'Tutup Edit Massal' : 'Edit RAB Rapat (Massal)'"></span>
                    </button>
                    <a href="{{ route('keuangan.anggaran.create', ['divisi' => $selectedMaster['slug'] ?? 'iklan']) }}"
                       class="inline-flex items-center h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs sm:text-sm transition shadow-xs whitespace-nowrap">
                        + Entry BP Bidang Ini
                    </a>
                </div>
            </div>

            <form method="POST"
                  action="{{ route('keuangan.anggaran.entry.rab.batch') }}"
                  @submit="normalizeBatchInputs()"
                  class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                @csrf
                <input type="hidden" name="periode" value="{{ $periode }}">
                <input type="hidden" name="kode_bagian" value="{{ $selectedBidang }}">

                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Rincian Anggaran: {{ $selectedMaster['nama_lengkap'] }} (Periode {{ $periode }})
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Kolom Pengajuan Awal berasal dari usulan bidang; edit RAB saat atau setelah rapat anggaran sebelum realisasi.</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <template x-if="inlineEditMode">
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" @click="copyAllFromPengajuanAwal()"
                                        class="h-10 px-3.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs sm:text-sm transition shadow-2xs cursor-pointer whitespace-nowrap">
                                    Samakan Semua = Pengajuan Awal
                                </button>
                                <button type="button" @click="resetBatchEdit()"
                                        class="h-10 px-3.5 rounded-xl border border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs sm:text-sm transition cursor-pointer whitespace-nowrap">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs sm:text-sm transition shadow-xs cursor-pointer whitespace-nowrap">
                                    Simpan RAB Rapat
                                </button>
                            </div>
                        </template>
                        <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            {{ count($coaItems) }} Akun Perkiraan
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto min-h-[300px]">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr>
                                <th class="py-3 px-3.5 w-44">Kode Perkiraan</th>
                                <th class="py-3 px-3.5 min-w-[200px]">Perkiraan</th>
                                <th class="py-3 px-3.5 w-36 text-right">PENGAJUAN AWAL</th>
                                <th class="py-3 px-3.5 w-44 text-right">RAB (Penetapan)</th>
                                <th class="py-3 px-3.5 w-36 text-right">Realisasi</th>
                                <th class="py-3 px-3.5 w-36 text-right">Sisa RAB</th>
                                <th class="py-3 px-3.5 w-24 text-center">% Serapan</th>
                                <th class="py-3 px-3.5 w-40 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($coaItems as $idx => $c)
                                <tr class="hover:bg-slate-50/80 transition align-middle">
                                    <td class="py-3 px-3.5 font-mono font-bold text-kp-blue-700 whitespace-nowrap">
                                        {{ $c['kode_perkiraan'] }}
                                        <input type="hidden" name="items[{{ $idx }}][kode_perkiraan]" value="{{ $c['kode_perkiraan'] }}">
                                    </td>
                                    <td class="py-3 px-3.5 min-w-[200px]">
                                        <div class="font-semibold text-slate-900">{{ $c['perkiraan'] }}</div>
                                        @if(!empty($c['usulan_keterangan']))
                                            <div class="text-xs text-kp-blue-700 mt-0.5">Usulan: {{ $c['usulan_keterangan'] }}</div>
                                        @endif
                                        @if(!empty($c['keterangan']))
                                            <div class="text-xs text-slate-500 mt-0.5" x-show="!inlineEditMode">Rapat: {{ $c['keterangan'] }}</div>
                                        @endif
                                        <div class="mt-1.5" x-show="inlineEditMode" x-cloak>
                                            <input type="text"
                                                   name="items[{{ $idx }}][keterangan]"
                                                   x-model="coaRows[{{ $idx }}].keterangan"
                                                   placeholder="Catatan penetapan rapat..."
                                                   class="w-full h-9 text-xs rounded-lg border border-slate-300 px-2.5 text-slate-900 bg-white focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                        </div>
                                    </td>

                                    <!-- PENGAJUAN AWAL (SEBELUM RAB) -->
                                    <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700 whitespace-nowrap">
                                        {{ ($c['pengajuan_awal'] ?? 0) > 0 ? 'Rp ' . number_format($c['pengajuan_awal'], 0, ',', '.') : '-' }}
                                    </td>

                                    <!-- RAB (PENETAPAN RAPAT) -->
                                    <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900 whitespace-nowrap">
                                        <div x-show="!inlineEditMode">
                                            {{ $c['rab'] > 0 ? 'Rp ' . number_format($c['rab'], 0, ',', '.') : '-' }}
                                            @if(!empty($c['rab_ditetapkan']))
                                                <span class="block text-xs font-sans font-semibold text-kp-blue-700 mt-0.5">Ditetapkan Rapat</span>
                                            @endif
                                        </div>
                                        <div x-show="inlineEditMode" x-cloak>
                                            <input type="number"
                                                   name="items[{{ $idx }}][plafon_anggaran]"
                                                   x-model.number="coaRows[{{ $idx }}].rab"
                                                   min="0"
                                                   step="1000"
                                                   class="w-40 h-10 text-right font-mono tabular-nums font-bold text-sm rounded-xl border border-slate-300 bg-white px-3 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                        </div>
                                    </td>

                                    <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700 whitespace-nowrap">
                                        {{ $c['realisasi'] > 0 ? 'Rp ' . number_format($c['realisasi'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold whitespace-nowrap"
                                        :class="((Number(coaRows[{{ $idx }}].rab) || 0) - (Number(coaRows[{{ $idx }}].realisasi) || 0)) >= 0 ? 'text-slate-900' : 'text-rose-600'">
                                        <span x-show="!inlineEditMode">
                                            {{ $c['rab'] > 0 ? 'Rp ' . number_format($c['sisa_rab'], 0, ',', '.') : '-' }}
                                        </span>
                                        <span x-show="inlineEditMode" x-cloak
                                              x-text="formatRupiahAlways((Number(coaRows[{{ $idx }}].rab) || 0) - (Number(coaRows[{{ $idx }}].realisasi) || 0))">
                                        </span>
                                    </td>
                                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                                        <span class="inline-block px-2.5 py-0.5 rounded-lg text-xs font-semibold font-mono"
                                              :class="rowPersen(coaRows[{{ $idx }}]) > 90 ? 'bg-rose-50 text-rose-700 border border-rose-200' : (rowPersen(coaRows[{{ $idx }}]) > 75 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200')"
                                              x-text="rowPersen(coaRows[{{ $idx }}]) + '%'">
                                            {{ $c['persen'] }}%
                                        </span>
                                    </td>
                                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    x-show="!inlineEditMode"
                                                    @click="openEditCoa({{ json_encode($c) }})"
                                                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition shadow-2xs cursor-pointer">
                                                Edit Plafon
                                            </button>
                                            <button type="button"
                                                    x-show="inlineEditMode && (Number(coaRows[{{ $idx }}].pengajuan_awal) || 0) > 0"
                                                    x-cloak
                                                    @click="copyRowFromPengajuanAwal({{ $idx }})"
                                                    title="Salin nilai dari Pengajuan Awal"
                                                    class="px-3 py-1.5 rounded-lg border border-kp-blue-200 bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-700 font-semibold text-xs transition cursor-pointer">
                                                = Awal
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12 text-center text-slate-500">
                                        Tidak ada akun perkiraan untuk bidang ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono tabular-nums text-sm font-bold">
                            <tr>
                                <td colspan="2" class="py-3.5 px-3.5 uppercase text-slate-900 font-sans">
                                    Total Bidang {{ $selectedBidang }} ({{ $selectedMaster['nama'] }})
                                </td>
                                <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                    Rp {{ number_format($totalPengajuanAwalCoa ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right text-slate-900" x-text="formatRupiahAlways(totalRabLive)">
                                    Rp {{ number_format($totalRabCoa, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                    Rp {{ number_format($totalRealisasiCoa, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right"
                                    :class="totalSisaLive >= 0 ? 'text-slate-900' : 'text-rose-600'"
                                    x-text="formatRupiahAlways(totalSisaLive)">
                                    Rp {{ number_format($totalSisaRabCoa, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center text-kp-blue-700" x-text="totalPersenLive + '%'">
                                    {{ $totalPersenCoa }}%
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <button type="submit" x-show="inlineEditMode" x-cloak
                                            class="px-3.5 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs cursor-pointer transition shadow-xs">
                                        Simpan
                                    </button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </form>
        </div>

        <!-- TAB CONTENT 2: REKAP BIDANG PRIANGAN -->
        <div x-show="tab === 'rekap'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-2 flex-wrap">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Alokasi Plafon RAB per Bidang</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Bandingkan pengajuan awal tiap bidang terhadap penetapan RAB hasil rapat &amp; realisasi BP</p>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        Periode: {{ $periode }}
                    </span>
                </div>

                <div class="overflow-x-auto min-h-[300px]">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr>
                                <th class="py-3 px-3.5 w-20 text-center">Kode</th>
                                <th class="py-3 px-3.5 w-52">Bidang / Unit Kerja</th>
                                <th class="py-3 px-3.5 w-40 text-right">Pengajuan Awal</th>
                                <th class="py-3 px-3.5 w-40 text-right">Plafon RAB</th>
                                <th class="py-3 px-3.5 w-40 text-right">Realisasi BP</th>
                                <th class="py-3 px-3.5 w-40 text-right">Sisa Plafon</th>
                                <th class="py-3 px-3.5 min-w-[180px]">Serapan Anggaran</th>
                                <th class="py-3 px-3.5 w-48 text-center">Aksi Kelola</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                            @foreach($rabItems as $item)
                                <tr class="hover:bg-slate-50/80 transition align-middle">
                                    <td class="py-3.5 px-3.5 text-center">
                                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl font-mono text-sm font-bold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            {{ $item['kode_bagian'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-3.5">
                                        <div class="font-bold text-slate-900 text-sm">{{ $item['nama'] }}</div>
                                        <div class="text-xs text-slate-500 mt-0.5">{{ $item['keterangan'] }}</div>
                                    </td>
                                    <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                        {{ ($item['pengajuan_awal'] ?? 0) > 0 ? 'Rp ' . number_format($item['pengajuan_awal'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                        Rp {{ number_format($item['plafon'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                        Rp {{ number_format($item['realisasi'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold {{ $item['sisa'] >= 0 ? 'text-slate-900' : 'text-rose-600' }}">
                                        Rp {{ number_format($item['sisa'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-3.5">
                                        <div class="flex items-center justify-between text-xs font-semibold mb-1">
                                            <span class="font-mono text-slate-700">{{ $item['persen'] }}%</span>
                                            <span class="{{ $item['persen'] > 90 ? 'text-rose-600' : ($item['persen'] > 75 ? 'text-amber-700' : 'text-kp-blue-700') }}">
                                                {{ $item['persen'] > 90 ? 'Hampir Habis' : ($item['persen'] > 75 ? 'Peringatan' : 'Aman') }}
                                            </span>
                                        </div>
                                        <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200">
                                            <div class="h-2 rounded-full transition-all duration-300 {{ $item['persen'] > 90 ? 'bg-rose-500' : ($item['persen'] > 75 ? 'bg-amber-500' : 'bg-kp-blue-600') }}"
                                                 style="width: {{ min(100, $item['persen']) }}%"></div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3.5 text-center">
                                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                            <a href="{{ route('keuangan.anggaran.entry.rab', ['kode_bagian' => $item['kode_bagian'], 'tab' => 'perkiraan', 'periode' => $periode]) }}"
                                               class="px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs transition shadow-2xs">
                                                Kelola Perkiraan
                                            </a>
                                            <a href="{{ route('keuangan.anggaran.create', ['divisi' => $item['divisi']]) }}"
                                               class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs transition shadow-2xs">
                                                + BP
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 bg-slate-50 border-t border-slate-200 text-slate-600 text-xs sm:text-sm">
                    Plafon RAB masing-masing bidang merupakan akumulasi otomatis dari plafon akun-akun perkiraan di dalamnya. Klik <strong>"Kelola Perkiraan"</strong> atau <strong>"Edit RAB Rapat (Massal)"</strong> untuk menetapkan RAB hasil rapat.
                </div>
            </div>
        </div>

        <!-- MODAL EDIT PLAFON ANGGARAN PER PERKIRAAN -->
        <div x-cloak x-show="editModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="editModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
                     @click="editModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="editModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">

                    <form action="{{ route('keuangan.anggaran.entry.rab.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="periode" value="{{ $periode }}">
                        <input type="hidden" name="kode_bagian" :value="activeItem.kode_bagian">
                        <input type="hidden" name="kode_perkiraan" :value="activeItem.kode_perkiraan">

                        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Atur Plafon RAB Hasil Rapat
                                </h3>
                                <p class="text-xs text-kp-blue-700 font-mono font-bold mt-0.5" x-text="activeItem.kode_perkiraan + ' • ' + activeItem.nama"></p>
                            </div>
                            <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                        </div>

                        <div class="p-5 space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Periode Anggaran</label>
                                <input type="text" value="{{ $periode }}" readonly class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 bg-slate-100 text-slate-700">
                            </div>

                            <!-- Info Pengajuan Awal dari Bidang -->
                            <div class="rounded-xl border border-kp-blue-200 bg-kp-blue-50 p-3.5 flex items-center justify-between gap-3">
                                <div>
                                    <span class="text-xs font-semibold uppercase tracking-wider text-kp-blue-700 block">Pengajuan Awal dari Bidang</span>
                                    <span class="font-mono tabular-nums font-bold text-base text-slate-900" x-text="formatRupiahAlways(activeItem.pengajuan_awal)"></span>
                                    <span x-show="activeItem.usulan_keterangan" class="block text-xs text-slate-600 mt-0.5" x-text="'Catatan: ' + activeItem.usulan_keterangan"></span>
                                </div>
                                <button type="button"
                                        x-show="activeItem.pengajuan_awal > 0"
                                        @click="activeItem.rab = activeItem.pengajuan_awal"
                                        class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-kp-blue-200 text-kp-blue-700 text-xs font-semibold transition cursor-pointer shrink-0">
                                    Pakai Nominal Ini
                                </button>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Plafon RAB Ditetapkan (Rp) <span class="text-rose-500">*</span></label>
                                <input type="number" name="plafon_anggaran" x-model="activeItem.rab" min="0" step="1000" required
                                       class="w-full h-11 px-3.5 text-base font-mono tabular-nums font-bold rounded-xl border border-slate-300 text-slate-900 bg-white focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                <span class="text-xs text-slate-500 mt-1 block">Batas maksimal nominal pengeluaran untuk akun perkiraan ini pada periode berjalan.</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Hasil Rapat / Keterangan Alokasi</label>
                                <input type="text" name="keterangan" x-model="activeItem.keterangan" placeholder="Contoh: Disetujui rapat anggaran..."
                                       class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                            </div>
                        </div>

                        <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                            <button type="button" @click="editModal = false" class="h-10 px-4 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold transition shadow-xs cursor-pointer">
                                Simpan RAB Perkiraan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
