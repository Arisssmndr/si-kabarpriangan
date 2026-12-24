<x-app-layout>
    <div x-data="{
        tab: '{{ $activeTab }}',
        editModal: false,
        inlineEditMode: false,
        coaRows: @js(collect($coaItems)->map(fn ($c) => [
            'kode_perkiraan'    => $c['kode_perkiraan'],
            'perkiraan'         => $c['perkiraan'],
            'pengajuan_awal'    => (float) ($c['pengajuan_awal'] ?? 0),
            'rab'               => (float) ($c['rab'] ?? 0),
            'rab_ditetapkan'    => (bool) ($c['rab_ditetapkan'] ?? false),
            'realisasi'         => (float) ($c['realisasi'] ?? 0),
            'usulan_keterangan' => $c['usulan_keterangan'] ?? '',
            'keterangan'        => $c['keterangan'] ?? '',
        ])->values()->all()),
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
            if (row && (Number(row.pengajuan_awal) || 0) >= 0) {
                row.rab = Number(row.pengajuan_awal) || 0;
            }
        }
    }" class="space-y-6">

        <!-- Header RAB Priangan Sesuai DOS ANGGARAN.EXE -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        
                        <h1 class="text-xl font-black text-kp-blue-950 tracking-tight">
                            RAB PRIANGAN (RENCANA ANGGARAN BIAYA)
                        </h1>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-kp-blue-100 text-kp-blue-900 border border-kp-blue-200">
                            Menu Entry DOS
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pengajuan awal langsung dari bidang, penetapan/edit RAB hasil rapat anggaran, kontrol realisasi BP, dan sisa anggaran berjalan
                    </p>
                </div>
            </div>

            <!-- Filter Periode Bulan -->
            <form method="GET" action="{{ route('keuangan.anggaran.entry.rab') }}" class="flex items-center gap-2">
                <input type="hidden" name="kode_bagian" value="{{ $selectedBidang }}">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <label class="text-xs font-bold text-slate-600">Periode:</label>
                <input type="month" name="periode" value="{{ $periode }}"
                       class="text-xs font-mono font-bold rounded-xl border border-slate-300 px-3 py-2 bg-slate-50 text-slate-800 focus:ring-2 focus:ring-kp-blue-500">
                <button type="submit" class="px-4 py-2 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold rounded-xl transition shadow-xs cursor-pointer whitespace-nowrap">
                    Pilih
                </button>
            </form>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-800 text-xs font-semibold flex items-center justify-between">
                <span>✓ {{ session('success') }}</span>
                <button type="button" @click="$el.parentElement.remove()" class="text-kp-blue-500 hover:text-kp-blue-800 text-sm font-bold">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- 5 Stat Summary Cards (Pengajuan Awal -> RAB -> Realisasi -> Sisa -> Serapan) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- 1. Pengajuan Awal Bidang -->
            <div class="bg-white border border-kp-blue-200 rounded-2xl p-5 shadow-xs bg-kp-blue-50">
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#0E527B]">1. Pengajuan Awal</span>
                <div class="mt-1 text-lg font-black font-mono text-[#0E527B]">
                    Rp {{ number_format($totalPengajuanAwal ?? 0, 2, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-600">
                    Usulan awal semua bidang
                </div>
            </div>

            <!-- 2. Total Plafon RAB -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">2. Plafon RAB (Rapat)</span>
                <div class="mt-1 text-lg font-black font-mono text-slate-900">
                    Rp {{ number_format($totalPlafon, 2, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500">
                    Periode {{ \Carbon\Carbon::parse($periode)->translatedFormat('F Y') }}
                </div>
            </div>

            <!-- 3. Realisasi BP Terpakai -->
            <div class="bg-white border border-kp-blue-200 rounded-2xl p-5 shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-kp-blue-700">3. Realisasi Terpakai</span>
                <div class="mt-1 text-lg font-black font-mono text-kp-blue-700">
                    Rp {{ number_format($totalRealisasi, 2, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-kp-blue-700 font-semibold">
                    BP Disetujui &amp; Dicairkan
                </div>
            </div>

            <!-- 4. Sisa Plafon Anggaran -->
            <div class="bg-white border border-slate-300 rounded-2xl p-5 shadow-xs bg-slate-50">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-800">4. Sisa RAB Tersedia</span>
                <div class="mt-1 text-lg font-black font-mono text-slate-600">
                    Rp {{ number_format($totalSisa, 2, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-800">
                    Saldo plafon yang belum terpakai
                </div>
            </div>

            <!-- 5. Rata-Rata Serapan -->
            <div class="bg-white border border-kp-blue-200 rounded-2xl p-5 shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-kp-blue-700">5. Serapan Anggaran</span>
                <div class="mt-1 text-lg font-black font-mono text-kp-blue-600">
                    {{ $totalPersen }}%
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div class="bg-kp-blue-600 h-1.5 rounded-full" style="width: {{ min(100, $totalPersen) }}%"></div>
                </div>
            </div>
        </div>

        <!-- TAB NAVIGASI: RINCIAN PERKIRAAN vs REKAP BIDANG -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 pb-2">
            <div class="flex items-center gap-2 overflow-x-auto">
                <button type="button" @click="tab = 'perkiraan'"
                        :class="tab === 'perkiraan' ? 'bg-kp-blue-600 text-white font-extrabold shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition cursor-pointer whitespace-nowrap">
                    Rincian Per Perkiraan (Pengajuan Awal, RAB, Realisasi, Sisa RAB)
                </button>
                <button type="button" @click="tab = 'rekap'"
                        :class="tab === 'rekap' ? 'bg-kp-blue-600 text-white font-extrabold shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition cursor-pointer whitespace-nowrap">
                    Rekap Bidang Priangan
                </button>
            </div>

            <a href="{{ route('keuangan.anggaran.cetak.per-bidang', ['kode_bagian' => $selectedBidang, 'periode' => $periode, 'cetak' => 1]) }}"
               target="_blank"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-900 border border-kp-blue-200 text-xs font-bold transition whitespace-nowrap">
                Cetak Format Dot-Matrix (Bidang {{ $selectedBidang }})
            </a>
        </div>

        <!-- TAB CONTENT 1: RINCIAN KODE PERKIRAAN (COA) PER BIDANG -->
        <div x-show="tab === 'perkiraan'" class="space-y-4">

            <!-- Selector Bidang 01 s/d 21 -->
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
                <form method="GET" action="{{ route('keuangan.anggaran.entry.rab') }}" class="flex items-center gap-3 flex-wrap">
                    <input type="hidden" name="periode" value="{{ $periode }}">
                    <input type="hidden" name="tab" value="perkiraan">
                    <label class="text-xs font-bold text-slate-700 whitespace-nowrap">Pilih Bidang:</label>
                    <select name="kode_bagian" onchange="this.form.submit()"
                            class="text-xs font-bold rounded-xl border border-slate-300 px-3 py-2 bg-slate-50 text-slate-800 focus:ring-2 focus:ring-kp-blue-500 max-w-xs sm:max-w-md">
                        @foreach($bidangMaster as $kb => $bm)
                            <option value="{{ $bm['kode'] }}" {{ (string) $selectedBidang === (string) $bm['kode'] ? 'selected' : '' }}>
                                {{ $bm['nama_lengkap'] }}
                            </option>
                        @endforeach
                    </select>
                </form>

                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-bold px-3 py-1.5 rounded-xl bg-kp-blue-50 text-kp-blue-900 border border-kp-blue-200">
                        Bidang Aktif: <strong>{{ $selectedMaster['nama_lengkap'] ?? $selectedBidang }}</strong>
                    </span>
                    <a href="{{ route('keuangan.anggaran.create', ['divisi' => $selectedMaster['slug'] ?? 'iklan']) }}"
                       class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white border border-slate-500 font-black text-xs transition shadow-xs">
                        + Entry BP Bidang Ini
                    </a>
                </div>
            </div>

            <!-- Tabel Rincian: Kode Perkiraan, Perkiraan, Pengajuan Awal, RAB, Realisasi, Sisa Rab -->
            <form method="POST" action="{{ route('keuangan.anggaran.entry.rab.batch') }}"
                  class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
                @csrf
                <input type="hidden" name="periode" value="{{ $periode }}">
                <input type="hidden" name="kode_bagian" value="{{ $selectedBidang }}">

                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h2 class="text-sm font-black text-kp-blue-950 uppercase tracking-wider flex items-center gap-2">
                            
                            Rincian Anggaran: {{ $selectedMaster['nama_lengkap'] }} (Periode {{ $periode }})
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Kolom <strong>Pengajuan Awal</strong> berasal dari usulan bidang; edit <strong>RAB</strong> saat/setelah rapat anggaran sebelum realisasi.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-mono font-bold px-2.5 py-1.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            {{ count($coaItems) }} Akun Perkiraan
                        </span>

                        <button type="button"
                                x-show="!inlineEditMode"
                                @click="inlineEditMode = true"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#0E527B] hover:bg-[#07334F] text-white text-xs font-bold transition shadow-xs cursor-pointer whitespace-nowrap">
                            <span>✏️ Edit RAB Rapat (Massal)</span>
                        </button>

                        <template x-if="inlineEditMode">
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button"
                                        @click="copyAllFromPengajuanAwal()"
                                        class="px-3 py-1.5 rounded-xl border border-kp-blue-300 bg-kp-blue-50 hover:bg-kp-blue-100 text-[#0E527B] text-xs font-bold transition cursor-pointer whitespace-nowrap">
                                    Samakan Semua = Pengajuan Awal
                                </button>
                                <button type="submit"
                                        class="px-4 py-1.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white border border-slate-500 text-xs font-black transition shadow-xs cursor-pointer whitespace-nowrap">
                                    Simpan Semua RAB
                                </button>
                                <button type="button"
                                        @click="inlineEditMode = false"
                                        class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition cursor-pointer whitespace-nowrap">
                                    Batal
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                            <tr>
                                <th class="py-3 px-3.5 font-mono">Kode Perkiraan</th>
                                <th class="py-3 px-3.5">Nama Perkiraan</th>
                                <th class="py-3 px-3.5 text-right font-mono">Pengajuan Awal</th>
                                <th class="py-3 px-3.5 text-right font-mono">Plafon RAB</th>
                                <th class="py-3 px-3.5 text-center">Status RAB</th>
                                <th class="py-3 px-3.5 text-right font-mono">Realisasi</th>
                                <th class="py-3 px-3.5 text-right font-mono">Sisa Plafon</th>
                                <th class="py-3 px-3.5 text-center font-mono">% Serapan</th>
                                <th class="py-3 px-3.5 text-center font-mono">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                            @forelse($coaItems as $idx => $c)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                        {{ $c['kode_perkiraan'] }}
                                        <input type="hidden" name="items[{{ $idx }}][kode_perkiraan]" value="{{ $c['kode_perkiraan'] }}" :disabled="!inlineEditMode">
                                    </td>

                                    <td class="py-3.5 px-3.5 font-semibold text-slate-900 max-w-[260px] truncate" title="{{ $c['perkiraan'] }}">
                                        {{ $c['perkiraan'] }}
                                    </td>

                                    <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-700">
                                        {{ $c['pengajuan_awal'] > 0 ? 'Rp ' . number_format($c['pengajuan_awal'], 2, ',', '.') : '-' }}
                                    </td>

                                    <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-900">
                                        <span x-show="!inlineEditMode">
                                            {{ $c['rab'] > 0 ? 'Rp ' . number_format($c['rab'], 2, ',', '.') : '-' }}
                                        </span>
                                        <div x-show="inlineEditMode" x-cloak>
                                            <input type="number"
                                                   name="items[{{ $idx }}][plafon_anggaran]"
                                                   x-model.number="coaRows[{{ $idx }}].rab"
                                                   :disabled="!inlineEditMode"
                                                   min="0"
                                                   step="1000"
                                                   class="w-36 h-8 text-right font-mono font-bold text-xs rounded-lg border border-kp-blue-300 bg-kp-blue-50 px-2.5 text-slate-900 focus:ring-1 focus:ring-kp-blue-600">
                                            <input type="hidden"
                                                   name="items[{{ $idx }}][keterangan]"
                                                   :value="coaRows[{{ $idx }}].keterangan"
                                                   :disabled="!inlineEditMode">
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-3.5 text-center">
                                        @if(!empty($c['rab_ditetapkan']))
                                            <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                                Disetujui
                                            </span>
                                        @elseif($c['pengajuan_awal'] > 0)
                                            <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                                Menunggu ACC
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-kp-blue-700">
                                        {{ $c['realisasi'] > 0 ? 'Rp ' . number_format($c['realisasi'], 2, ',', '.') : '-' }}
                                    </td>

                                    <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-900">
                                        <span x-show="!inlineEditMode">
                                            {{ $c['rab'] > 0 ? 'Rp ' . number_format($c['sisa_rab'], 2, ',', '.') : '-' }}
                                        </span>
                                        <span x-show="inlineEditMode" x-cloak
                                              x-text="coaRows[{{ $idx }}].rab > 0 ? formatRupiahAlways(coaRows[{{ $idx }}].rab - coaRows[{{ $idx }}].realisasi) : '-'"></span>
                                    </td>

                                    <td class="py-3.5 px-3.5 text-center font-mono">
                                        <span class="inline-block px-2 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            {{ $c['persen'] }}%
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-3.5 text-center">
                                        <div class="inline-flex items-center gap-1 justify-center">
                                            <button type="button"
                                                    x-show="!inlineEditMode"
                                                    @click="openEditCoa({{ json_encode($c) }})"
                                                    class="px-2.5 py-1 rounded-lg border border-kp-blue-200 bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-700 font-semibold text-xs transition cursor-pointer whitespace-nowrap">
                                                Edit Plafon
                                            </button>
                                            <button type="button"
                                                    x-show="inlineEditMode"
                                                    x-cloak
                                                    @click="copyRowFromPengajuanAwal({{ $idx }})"
                                                    class="px-2.5 py-1 rounded-lg border border-kp-blue-300 bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-700 font-semibold text-xs transition cursor-pointer whitespace-nowrap">
                                                Samakan
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-8 text-center text-slate-400">
                                        Tidak ada akun perkiraan untuk bidang ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-slate-50 border-t border-slate-200 font-mono text-xs font-semibold whitespace-nowrap">
                            <tr>
                                <td colspan="2" class="py-3 px-3.5 uppercase text-slate-900">
                                    TOTAL BIDANG {{ $selectedBidang }} ({{ $selectedMaster['nama'] }})
                                </td>
                                <td class="py-3 px-3.5 text-right text-slate-900">
                                    Rp {{ number_format($totalPengajuanAwalCoa ?? 0, 2, ',', '.') }}
                                </td>
                                <td class="py-3 px-3.5 text-right text-slate-900">
                                    <span x-show="!inlineEditMode">Rp {{ number_format($totalRabCoa, 2, ',', '.') }}</span>
                                    <span x-show="inlineEditMode" x-cloak x-text="formatRupiahAlways(totalRabLive)"></span>
                                </td>
                                <td></td>
                                <td class="py-3 px-3.5 text-right text-kp-blue-700">
                                    Rp {{ number_format($totalRealisasiCoa, 2, ',', '.') }}
                                </td>
                                <td class="py-3 px-3.5 text-right text-slate-900">
                                    <span x-show="!inlineEditMode">Rp {{ number_format($totalSisaRabCoa, 2, ',', '.') }}</span>
                                    <span x-show="inlineEditMode" x-cloak x-text="formatRupiahAlways(totalSisaLive)"></span>
                                </td>
                                <td class="py-3 px-3.5 text-center text-kp-blue-700">
                                    <span x-show="!inlineEditMode">{{ $totalPersenCoa }}%</span>
                                    <span x-show="inlineEditMode" x-cloak x-text="totalPersenLive + '%'"></span>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </form>
        </div>

        <!-- TAB CONTENT 2: REKAP 21 BIDANG PRIANGAN -->
        <div x-show="tab === 'rekap'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-black text-kp-blue-950 uppercase tracking-wider flex items-center gap-2">
                            
                            Alokasi Plafon RAB per Bidang
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Bandingkan pengajuan awal tiap bidang terhadap penetapan RAB hasil rapat &amp; realisasi BP</p>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        Periode: {{ $periode }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-kp-blue-50 border-b border-kp-blue-200 text-kp-blue-950 text-[10px] font-black uppercase tracking-wider">
                                <th class="py-3 px-4 w-16 text-center">Kode</th>
                                <th class="py-3 px-4 w-52">Bidang / Unit Kerja</th>
                                <th class="py-3 px-4 w-40 text-right">Pengajuan Awal (Rp)</th>
                                <th class="py-3 px-4 w-40 text-right">Plafon RAB (Rp)</th>
                                <th class="py-3 px-4 w-40 text-right">Realisasi BP (Rp)</th>
                                <th class="py-3 px-4 w-40 text-right">Sisa Plafon (Rp)</th>
                                <th class="py-3 px-4 min-w-[180px]">Serapan Anggaran</th>
                                <th class="py-3 px-4 w-44 text-center">Aksi Kelola</th>
                            </tr>
                        </thead>
                        <tbody  class="divide-y divide-slate-200/80 text-slate-700 whitespace-nowrap">
                            @foreach($rabItems as $item)
                                <tr class="hover:bg-kp-blue-50 transition align-middle">
                                    <!-- Kode -->
                                    <td class="py-4 px-4 text-center">
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl font-mono text-xs font-black bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shadow-2xs">
                                            {{ $item['kode_bagian'] }}
                                        </span>
                                    </td>

                                    <!-- Divisi -->
                                    <td class="py-4 px-4">
                                        <div class="font-bold text-slate-900 text-sm">{{ $item['nama'] }}</div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $item['keterangan'] }}</div>
                                    </td>

                                    <!-- Pengajuan Awal -->
                                    <td class="py-4 px-4 text-right font-mono font-bold text-[#0E527B] text-xs">
                                        {{ ($item['pengajuan_awal'] ?? 0) > 0 ? 'Rp ' . number_format($item['pengajuan_awal'], 2, ',', '.') : '-' }}
                                    </td>

                                    <!-- Plafon RAB -->
                                    <td class="py-4 px-4 text-right font-mono font-black text-slate-900 text-xs">
                                        Rp {{ number_format($item['plafon'], 2, ',', '.') }}
                                    </td>

                                    <!-- Realisasi -->
                                    <td class="py-4 px-4 text-right font-mono font-bold text-kp-blue-700 text-xs">
                                        Rp {{ number_format($item['realisasi'], 2, ',', '.') }}
                                    </td>

                                    <!-- Sisa -->
                                    <td class="py-4 px-4 text-right font-mono font-bold text-slate-900 text-xs">
                                        Rp {{ number_format($item['sisa'], 2, ',', '.') }}
                                    </td>

                                    <!-- Progress Serapan -->
                                    <td class="py-4 px-4">
                                        <div class="flex items-center justify-between text-[11px] font-bold mb-1">
                                            <span class="text-slate-600">{{ $item['persen'] }}%</span>
                                            <span class="{{ $item['persen'] > 90 ? 'text-slate-600' : ($item['persen'] > 75 ? 'text-slate-600' : 'text-kp-blue-700') }}">
                                                {{ $item['persen'] > 90 ? 'Hampir Habis' : ($item['persen'] > 75 ? 'Peringatan' : 'Aman') }}
                                            </span>
                                        </div>
                                        <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200/60">
                                            <div class="h-2 rounded-full transition-all duration-300 {{ $item['persen'] > 90 ? 'bg-kp-blue-600' : ($item['persen'] > 75 ? 'bg-kp-blue-600' : 'bg-kp-blue-600') }}"
                                                 style="width: {{ min(100, $item['persen']) }}%"></div>
                                        </div>
                                    </td>

                                    <!-- Aksi -->
                                    <td class="py-4 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                            <a href="{{ route('keuangan.anggaran.entry.rab', ['kode_bagian' => $item['kode_bagian'], 'tab' => 'perkiraan', 'periode' => $periode]) }}"
                                               class="px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs transition shadow-2xs inline-flex items-center gap-1">
                                                <span>📋 Kelola Perkiraan</span>
                                            </a>
                                            <a href="{{ route('keuangan.anggaran.create', ['divisi' => $item['divisi']]) }}"
                                               class="px-2.5 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white border border-slate-500 font-black text-xs transition shadow-2xs">
                                                + BP
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3.5 bg-slate-50 border-t border-slate-200 text-slate-500 text-[11px] flex items-center gap-2">
                    <span>💡</span>
                    <span>Plafon RAB masing-masing bidang merupakan akumulasi otomatis dari plafon akun-akun perkiraan di dalamnya. Klik <strong>"Kelola Perkiraan"</strong> untuk membandingkan usulan awal bidang dan menetapkan RAB hasil rapat.</span>
                </div>
            </div>
        </div>

        <!-- MODAL EDIT PLAFON ANGGARAN PER PERKIRAAN (Alpine.js) -->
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
                     class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">

                    <form action="{{ route('keuangan.anggaran.entry.rab.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="periode" value="{{ $periode }}">
                        <input type="hidden" name="kode_bagian" :value="activeItem.kode_bagian">
                        <input type="hidden" name="kode_perkiraan" :value="activeItem.kode_perkiraan">

                        <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                            <div>
                                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                                    Atur Plafon RAB Hasil Rapat
                                </h3>
                                <p class="text-xs text-kp-blue-900 font-mono font-bold mt-0.5" x-text="activeItem.kode_perkiraan + ' • ' + activeItem.nama"></p>
                            </div>
                            <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer">Tutup</button>
                        </div>

                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Periode Anggaran</label>
                                <input type="text" value="{{ $periode }}" readonly class="w-full text-xs font-mono font-bold rounded-xl border border-slate-300 px-3 py-2 bg-slate-100 text-slate-600">
                            </div>

                            <!-- Info Pengajuan Awal dari Bidang -->
                            <div class="rounded-xl border border-kp-blue-200 bg-kp-blue-50 p-3.5 flex items-center justify-between gap-3">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#0E527B] block">Pengajuan Awal dari Bidang</span>
                                    <span class="font-mono font-black text-sm text-[#0E527B]" x-text="formatRupiahAlways(activeItem.pengajuan_awal)"></span>
                                    <span x-show="activeItem.usulan_keterangan" class="text-[11px] text-slate-600 block mt-0.5" x-text="'Catatan: ' + activeItem.usulan_keterangan"></span>
                                </div>
                                <button type="button"
                                        x-show="activeItem.pengajuan_awal > 0"
                                        @click="activeItem.rab = activeItem.pengajuan_awal"
                                        class="px-3 py-1.5 rounded-lg bg-[#0E527B] hover:bg-[#07334F] text-white text-[11px] font-bold transition shrink-0 cursor-pointer">
                                    Gunakan Usulan Ini
                                </button>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Plafon RAB Ditetapkan (Rp) <span class="text-slate-500">*</span></label>
                                <input type="number" name="plafon_anggaran" x-model="activeItem.rab" min="0" step="1000" required
                                       class="w-full text-base font-mono font-black rounded-xl border border-kp-blue-300 px-3 py-2.5 focus:ring-2 focus:ring-kp-blue-500 text-kp-blue-950 bg-kp-blue-50">
                                <span class="text-[10px] text-slate-400 mt-1 block">Batas maksimal anggaran resmi hasil rapat untuk akun perkiraan ini.</span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Rapat / Keterangan Alokasi</label>
                                <input type="text" name="keterangan" x-model="activeItem.keterangan" placeholder="Contoh: Disetujui rapat manajemen sebesar usulan awal..."
                                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-kp-blue-500 text-slate-800">
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                            <button type="button" @click="editModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer whitespace-nowrap">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-xs font-bold transition shadow-xs cursor-pointer whitespace-nowrap">
                                Simpan Plafon RAB
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
