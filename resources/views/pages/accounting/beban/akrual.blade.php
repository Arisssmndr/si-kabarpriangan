<x-app-layout>
    <div class="space-y-5" x-data="{ modalOpen: {{ $errors->any() ? 'true' : 'false' }} }" @keydown.escape.window="modalOpen = false">

        <!-- 1. Header Halaman (Palet 60-30-10 & Action Bar) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Jurnal Penyesuaian &amp; Akrual
                        </h1>
                        <span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            Closing Bulanan
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Pencatatan penyesuaian beban akrual dan pendapatan dibayar dimuka akhir bulan.
                    </p>
                </div>
            </div>

            <div class="flex items-center flex-wrap gap-2.5 shrink-0">
                <span class="hidden sm:inline-flex items-center px-3 h-10 text-xs font-semibold rounded-xl bg-slate-50 text-slate-700 border border-slate-200">
                    Periode: <strong class="ml-1 text-slate-900 font-mono tabular-nums">{{ \Carbon\Carbon::parse($bulanPilihan . '-01')->translatedFormat('F Y') }}</strong>
                </span>
                <button type="button"
                        @click="modalOpen = true"
                        class="inline-flex items-center gap-1.5 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Input Penyesuaian</span>
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 rounded-xl text-sm font-semibold shadow-2xs">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm font-semibold shadow-2xs">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm font-semibold shadow-2xs">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 2. KPI / Metrics Ribbon (Palet 60-30-10) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Total Entri Akrual</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">{{ number_format($stats['total_jurnal'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Jurnal penyesuaian periode</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Total Nilai Penyesuaian</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">Rp {{ number_format($stats['total_nominal'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Akumulasi nominal debet/kredit</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Bulan Pelaporan</span>
                <span class="text-2xl font-bold text-slate-900 tracking-tight block truncate">{{ \Carbon\Carbon::parse($bulanPilihan . '-01')->translatedFormat('F Y') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Periode tutup buku</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Status Integrasi GL</span>
                <div class="flex items-center gap-1.5 mt-1.5">
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        Aktif &amp; Terintegrasi
                    </span>
                </div>
                <span class="text-xs text-slate-500 block mt-1.5">Otomatis masuk buku besar</span>
            </div>
        </div>

        <!-- 3. Toolbar Pencarian & Filter Mandiri (12-Col Grid) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('accounting.beban.akrual') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-4 items-end">
                <div class="sm:col-span-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Jurnal Penyesuaian</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari nomor jurnal, referensi, keterangan..." 
                               class="w-full h-11 pl-10 pr-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition" />
                    </div>
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pilih Bulan</label>
                    <input type="month" name="bulan" value="{{ $bulanPilihan }}" 
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition" />
                </div>
                <div class="sm:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer" title="Cari Data">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Cari</span>
                    </button>
                    @if(request()->hasAny(['q', 'bulan']))
                        <a href="{{ route('accounting.beban.akrual') }}" class="h-11 px-3.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center" title="Reset Filter">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 4. Tabel Daftar Jurnal Akrual Periode Ini (Full-Width) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[320px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5">No. Jurnal</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Referensi</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-right">Nilai Debet/Kredit</th>
                            <th class="py-3 px-3.5 text-center w-28">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($jurnalAkrual as $key => $j)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-3.5 text-center text-sm text-slate-500 font-mono tabular-nums font-normal">{{ $key + 1 }}</td>
                                <td class="py-3.5 px-3.5 font-bold text-kp-blue-700 font-mono tabular-nums">{{ $j->no_jurnal }}</td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-slate-600">{{ \Carbon\Carbon::parse($j->tanggal)->format('d/m/Y') }}</td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-slate-600">{{ $j->referensi ?: '-' }}</td>
                                <td class="py-3.5 px-3.5 max-w-md truncate text-slate-800" title="{{ $j->keterangan }}">{{ $j->keterangan }}</td>
                                <td class="py-3.5 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">
                                    Rp {{ number_format($j->total_debet, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @php
                                        $stClass = $j->status === 'posted'
                                            ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200'
                                            : ($j->status === 'void' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700 border border-slate-200');
                                        $stLabel = $j->status === 'posted' ? 'Posted' : ($j->status === 'void' ? 'Batal' : 'Draf');
                                    @endphp
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md {{ $stClass }}">
                                        {{ $stLabel }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-500 text-sm">
                                    Belum ada jurnal penyesuaian pada periode ini. Klik <span class="font-semibold text-kp-blue-700">Input Penyesuaian</span> untuk menambahkan entri baru.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 5. Modal Floating Input Jurnal Penyesuaian & Akrual -->
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="modalOpen = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-lg bg-white rounded-xl shadow-xl border border-slate-200 p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Input Jurnal Penyesuaian &amp; Akrual</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Periode buku <span class="font-mono tabular-nums font-semibold text-slate-700">{{ \Carbon\Carbon::parse($bulanPilihan . '-01')->translatedFormat('F Y') }}</span></p>
                        </div>
                        <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold leading-none cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('accounting.gl.memorial.store') }}" class="space-y-4 mt-4">
                        @csrf
                        <input type="hidden" name="referensi" value="AKRUAL-{{ $bulanPilihan }}">
                        <input type="hidden" name="sumber" value="akrual">

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal Penyesuaian</label>
                            <input type="date"
                                   name="tanggal"
                                   value="{{ old('tanggal', date('Y-m-d')) }}"
                                   required
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Akun Debet</label>
                            <select name="akun_debet" required data-placeholder="Cari akun debet..." class="js-coa-select w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 transition">
                                <option value="">-- Pilih Akun Debet --</option>
                                @foreach($daftarAkun as $akun)
                                    @php $optVal = $akun->kode_bidang . '|' . $akun->kode_perkiraan; @endphp
                                    <option value="{{ $optVal }}"
                                            data-code="{{ $akun->kode_perkiraan }}"
                                            data-name="{{ $akun->nama_perkiraan }}"
                                            data-bidang="{{ $akun->nama_bidang ?: ('Bidang ' . $akun->kode_bidang) }}"
                                            {{ old('akun_debet') === $optVal ? 'selected' : '' }}>
                                        {{ $akun->kode_perkiraan }} - {{ $akun->nama_perkiraan }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Akun Kredit</label>
                            <select name="akun_kredit" required data-placeholder="Cari akun kredit..." class="js-coa-select w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 transition">
                                <option value="">-- Pilih Akun Kredit --</option>
                                @foreach($daftarAkun as $akun)
                                    @php $optVal = $akun->kode_bidang . '|' . $akun->kode_perkiraan; @endphp
                                    <option value="{{ $optVal }}"
                                            data-code="{{ $akun->kode_perkiraan }}"
                                            data-name="{{ $akun->nama_perkiraan }}"
                                            data-bidang="{{ $akun->nama_bidang ?: ('Bidang ' . $akun->kode_bidang) }}"
                                            {{ old('akun_kredit') === $optVal ? 'selected' : '' }}>
                                        {{ $akun->kode_perkiraan }} - {{ $akun->nama_perkiraan }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nominal Penyesuaian (Rp)</label>
                            <input type="number"
                                   name="nominal"
                                   value="{{ old('nominal') }}"
                                   placeholder="Contoh: 5000000"
                                   min="1"
                                   required
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums font-bold text-slate-900 focus:outline-none focus:border-kp-blue-600 transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Keterangan Akrual</label>
                            <textarea name="keterangan"
                                      rows="2"
                                      required
                                      placeholder="Akrual gaji belum dibayar / amortisasi asuransi..."
                                      class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 transition">{{ old('keterangan') }}</textarea>
                        </div>

                        <div class="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <button type="submit" name="action_mode" value="posted"
                                    class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer">
                                Posting Penyesuaian
                            </button>
                            <button type="submit" name="action_mode" value="draft"
                                    class="h-11 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center cursor-pointer">
                                Simpan Draf
                            </button>
                            <button type="button" @click="modalOpen = false"
                                    class="h-11 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center cursor-pointer">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>

