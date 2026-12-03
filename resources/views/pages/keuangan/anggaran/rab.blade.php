<x-app-layout>
    <div x-data="{
        tab: '{{ $activeTab }}',
        editModal: false,
        activeItem: { kode_bagian: '{{ $selectedBidang }}', kode_perkiraan: '', nama: '', rab: 0, keterangan: '' },
        openEditCoa(item) {
            this.activeItem = {
                kode_bagian: '{{ $selectedBidang }}',
                kode_perkiraan: item.kode_perkiraan,
                nama: item.perkiraan,
                rab: item.rab,
                keterangan: item.keterangan || ''
            };
            this.editModal = true;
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
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Penetapan plafon anggaran operasional per bidang, rincian akun perkiraan (COA), kontrol serapan, dan sisa anggaran berjalan.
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

        <!-- 2. 4 Stat Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Plafon Anggaran</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-slate-900">
                    Rp {{ number_format($totalPlafon, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">
                    Akumulasi Periode {{ \Carbon\Carbon::parse($periode)->translatedFormat('F Y') }}
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Realisasi BP Terpakai</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-kp-blue-700">
                    Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">BP Disetujui &amp; Dicairkan</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Sisa Anggaran Tersedia</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums {{ $totalSisa >= 0 ? 'text-kp-blue-700' : 'text-rose-600' }}">
                    Rp {{ number_format($totalSisa, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">Saldo plafon yang belum terpakai</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Tingkat Serapan Anggaran</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-slate-900">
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
                    Rincian Per Perkiraan (COA)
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
                    <a href="{{ route('keuangan.anggaran.create', ['divisi' => $selectedMaster['slug'] ?? 'iklan']) }}"
                       class="inline-flex items-center h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs sm:text-sm transition shadow-xs whitespace-nowrap">
                        + Entry BP Bidang Ini
                    </a>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Rincian Anggaran: {{ $selectedMaster['nama_lengkap'] }} (Periode {{ $periode }})
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Struktur perkiraan akuntansi DOS ANGGARAN.EXE &amp; formulir continuous cetak Priangan</p>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        {{ count($coaItems) }} Akun Perkiraan
                    </span>
                </div>

                <div class="overflow-x-auto min-h-[300px]">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr>
                                <th class="py-3 px-3.5 w-52">Kode Perkiraan</th>
                                <th class="py-3 px-3.5 min-w-[240px]">Perkiraan</th>
                                <th class="py-3 px-3.5 w-36 text-right">RAB</th>
                                <th class="py-3 px-3.5 w-36 text-right">Realisasi</th>
                                <th class="py-3 px-3.5 w-36 text-right">Sisa RAB</th>
                                <th class="py-3 px-3.5 w-28 text-center">% Serapan</th>
                                <th class="py-3 px-3.5 w-32 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                            @forelse($coaItems as $c)
                                <tr class="hover:bg-slate-50/80 transition align-middle">
                                    <td class="py-3 px-3.5 font-mono font-bold text-kp-blue-700">
                                        {{ $c['kode_perkiraan'] }}
                                    </td>
                                    <td class="py-3 px-3.5 font-semibold text-slate-900">
                                        {{ $c['perkiraan'] }}
                                    </td>
                                    <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                        {{ $c['rab'] > 0 ? 'Rp ' . number_format($c['rab'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                        {{ $c['realisasi'] > 0 ? 'Rp ' . number_format($c['realisasi'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold {{ $c['sisa_rab'] >= 0 ? 'text-slate-900' : 'text-rose-600' }}">
                                        {{ $c['rab'] > 0 ? 'Rp ' . number_format($c['sisa_rab'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-3 px-3.5 text-center">
                                        <span class="inline-block px-2.5 py-0.5 rounded-lg text-xs font-semibold font-mono {{ $c['persen'] > 90 ? 'bg-rose-50 text-rose-700 border border-rose-200' : ($c['persen'] > 75 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200') }}">
                                            {{ $c['persen'] }}%
                                        </span>
                                    </td>
                                    <td class="py-3 px-3.5 text-center">
                                        <button type="button"
                                                @click="openEditCoa({{ json_encode($c) }})"
                                                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition shadow-2xs inline-flex items-center gap-1 cursor-pointer">
                                            Edit Plafon
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-500">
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
                                <td class="py-3.5 px-3.5 text-right text-slate-900">
                                    Rp {{ number_format($totalRabCoa, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                    Rp {{ number_format($totalRealisasiCoa, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right {{ $totalSisaRabCoa >= 0 ? 'text-slate-900' : 'text-rose-600' }}">
                                    Rp {{ number_format($totalSisaRabCoa, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center text-kp-blue-700">
                                    {{ $totalPersenCoa }}%
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB CONTENT 2: REKAP BIDANG PRIANGAN -->
        <div x-show="tab === 'rekap'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-2 flex-wrap">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Alokasi Plafon RAB per Bidang</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pantau dan kelola batas maksimal pengajuan BP masing-masing bidang</p>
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
                                <th class="py-3 px-3.5 w-56">Bidang / Unit Kerja</th>
                                <th class="py-3 px-3.5 w-44 text-right">Plafon RAB</th>
                                <th class="py-3 px-3.5 w-44 text-right">Realisasi BP</th>
                                <th class="py-3 px-3.5 w-44 text-right">Sisa Plafon</th>
                                <th class="py-3 px-3.5 min-w-[200px]">Serapan Anggaran</th>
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
                                    <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                        Rp {{ number_format($item['plafon'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                        Rp {{ number_format($item['realisasi'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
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
                    Plafon RAB masing-masing bidang merupakan akumulasi otomatis dari plafon akun-akun perkiraan di dalamnya. Klik <strong>"Kelola Perkiraan"</strong> untuk mengatur plafon per akun perkiraan.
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
                                    Atur Plafon Anggaran Perkiraan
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

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Plafon Anggaran Akun (Rp) <span class="text-rose-500">*</span></label>
                                <input type="number" name="plafon_anggaran" x-model="activeItem.rab" min="0" step="50000" required
                                       class="w-full h-11 px-3.5 text-base font-mono font-bold rounded-xl border border-slate-300 text-slate-900 bg-white focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                <span class="text-xs text-slate-500 mt-1 block">Batas maksimal nominal pengeluaran untuk akun perkiraan ini pada periode berjalan.</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan / Keterangan Alokasi</label>
                                <input type="text" name="keterangan" x-model="activeItem.keterangan" placeholder="Contoh: Alokasi anggaran iklan online edisi khusus..."
                                       class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                            </div>
                        </div>

                        <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                            <button type="button" @click="editModal = false" class="h-10 px-4 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold transition shadow-xs cursor-pointer">
                                Simpan Plafon Perkiraan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
