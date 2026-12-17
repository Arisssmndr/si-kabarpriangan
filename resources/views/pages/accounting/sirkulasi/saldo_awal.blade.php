<x-app-layout>
    <div class="space-y-5">

        <!-- Header Halaman (Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Saldo Awal Piutang Sirkulasi
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Pencatatan dan pembaruan saldo awal piutang per agen koran.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <div class="text-xs font-medium text-slate-600 bg-slate-50 px-3 py-2 rounded-xl border border-slate-200">
                    Total Piutang Awal: <strong class="text-slate-900 font-mono tabular-nums">Rp {{ number_format($totalPiutangAwal, 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 rounded-xl text-sm font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- 2. KPI / STATISTIK CEPAT (METRICS RIBBON 60-30-10) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Agen</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($stats['total_agen'] ?? 0) }} Agen</div>
                <p class="text-xs text-slate-500 mt-1">Seluruh mitra distribusi</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Agen Bersaldo</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($stats['agen_bersaldo'] ?? 0) }} Agen</div>
                <p class="text-xs text-slate-500 mt-1">Memiliki sisa piutang &gt; Rp 0</p>
            </div>
            <div class="bg-white border {{ abs($stats['selisih_gl'] ?? 0) >= 1 ? 'border-rose-300' : 'border-slate-200' }} rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Piutang Awal vs GL</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">Rp {{ number_format($stats['total_piutang_awal'] ?? 0, 0, ',', '.') }}</div>
                <div class="flex items-center justify-between gap-2 mt-1">
                    <p class="text-xs {{ abs($stats['selisih_gl'] ?? 0) >= 1 ? 'text-rose-700 font-semibold' : 'text-slate-500' }} font-mono tabular-nums">
                        GL COA ({{ $stats['kode_coa_sirkulasi'] ?? '1.00.04' }}): Rp {{ number_format($stats['saldo_gl_coa'] ?? 0, 0, ',', '.') }}
                    </p>
                    @if(abs($stats['selisih_gl'] ?? 0) >= 1)
                        <form method="POST" action="{{ route('accounting.sirkulasi.saldo-awal.proses') }}">
                            @csrf
                            <input type="hidden" name="sinkron_gl" value="1">
                            <button type="submit" class="px-2.5 py-1 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold rounded-lg cursor-pointer">
                                Sinkronkan GL
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Rata-rata Piutang</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($stats['rata_piutang'] ?? 0, 0, ',', '.') }}</div>
                <p class="text-xs text-slate-500 mt-1">Per agen aktif bersaldo</p>
            </div>
        </div>

        <!-- 3. Toolbar Pencarian & Filter Mandiri -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.sirkulasi.saldo-awal') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Agen</label>
                    <input type="text" 
                           name="q" 
                           value="{{ request('q') }}" 
                           placeholder="Ketik kode agen atau nama agen..." 
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Wilayah Distribusi</label>
                    <select name="wilayah" data-placeholder="Cari wilayah..." class="js-coa-select w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all">Semua Wilayah</option>
                        @foreach($daftarWilayah as $w)
                            <option value="{{ $w }}" {{ request('wilayah') === $w ? 'selected' : '' }}>{{ $w }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Status Saldo</label>
                    <select name="status_saldo" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('status_saldo', 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="ada_saldo" {{ request('status_saldo') === 'ada_saldo' ? 'selected' : '' }}>Ada Saldo (> Rp 0)</option>
                        <option value="nol" {{ request('status_saldo') === 'nol' ? 'selected' : '' }}>Saldo Lunas (Rp 0)</option>
                    </select>
                </div>

                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer">
                        Cari
                    </button>
                    @if(request()->hasAny(['q', 'wilayah', 'status_saldo']))
                        <a href="{{ route('accounting.sirkulasi.saldo-awal') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 4. Pure Tabel Saldo Awal Agen -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5">Kode Agen</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">Wilayah</th>
                            <th class="py-3 px-3.5 text-center">Jatah Default</th>
                            <th class="py-3 px-3.5 text-right">Saldo Piutang</th>
                            <th class="py-3 px-3.5 text-center w-28">Update Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($daftarAgen as $key => $agen)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-3.5 text-center text-sm text-slate-500 font-mono tabular-nums">{{ $key + 1 }}</td>
                                <td class="py-3.5 px-3.5 font-bold text-kp-blue-700 font-mono tabular-nums">{{ $agen->kode_agen }}</td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">{{ $agen->nama_agen }}</td>
                                <td class="py-3.5 px-3.5">{{ $agen->wilayah ?: '-' }}</td>
                                <td class="py-3.5 px-3.5 text-center font-mono tabular-nums">{{ number_format($agen->jatah_default) }} eks</td>
                                <td class="py-3.5 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">
                                    Rp {{ number_format($agen->saldo_piutang, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <form method="POST" action="{{ route('accounting.sirkulasi.saldo-awal.proses') }}" class="flex items-center justify-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="agen_id" value="{{ $agen->id }}">
                                        <input type="number" 
                                               name="saldo_piutang" 
                                               value="{{ (int) $agen->saldo_piutang }}" 
                                               class="w-28 h-9 px-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm font-mono tabular-nums text-right focus:bg-white focus:outline-none focus:border-kp-blue-600 transition" />
                                        <button type="submit" 
                                                title="Simpan Saldo"
                                                class="h-9 px-3 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold rounded-lg shadow-2xs transition cursor-pointer">
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-500 text-sm">
                                    Belum ada data agen terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
