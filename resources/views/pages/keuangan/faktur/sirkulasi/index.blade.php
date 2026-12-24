<x-app-layout>
    <div class="space-y-5">

        <!-- Header (Standar 60-30-10 Kabar Priangan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" 
                     alt="Kabar Priangan" 
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.style.display='none'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Tabel Faktur Sirkulasi
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Penagihan faktur distribusi eksemplar koran, agen, sub-agen, loper, dan pelanggan sirkulasi.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <a href="{{ route('keuangan.faktur.index', ['tab' => 'piutang']) }}" 
                   class="inline-flex items-center h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                    <span>Faktur Piutang</span>
                </a>
            </div>
        </div>

        <!-- Tabs Navigasi Submodul Faktur -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            @include('pages.keuangan.faktur.partials.tabs', ['activeTab' => 'sirkulasi', 'activeCategory' => 'sirkulasi'])
        </div>

        <!-- KPI Ringkas Faktur Sirkulasi (Standar 60-30-10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Faktur Sirkulasi</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-tabular">
                    {{ $totalSirkulasiCount }} <span class="text-xs font-normal text-slate-400">Faktur</span>
                </p>
                <span class="text-xs text-slate-400 mt-1 block">{{ $susulanCount }} Susulan &bull; {{ $insidentilCount }} Insidentil</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Tagihan Sirkulasi</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-tabular font-mono">
                    Rp {{ number_format($totalSirkulasiTagihan, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">Akumulasi omset sirkulasi</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Setoran Terbayar (Kas)</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-tabular font-mono">
                    Rp {{ number_format($totalSirkulasiTerbayar, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">{{ $lunasCount }} faktur lunas penuh</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Piutang Sirkulasi (Agen)</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-tabular font-mono">
                    Rp {{ number_format($totalSirkulasiPiutang, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">{{ $piutangCount }} faktur belum lunas</span>
            </div>
        </div>

        <!-- Filter Pencarian (Selaras Role Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('keuangan.faktur.sirkulasi.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Data</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nomor faktur atau agen/loper..." 
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tipe Faktur</label>
                    <select name="tipe_faktur" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="">Semua Tipe Sirkulasi</option>
                        <option value="reguler" {{ request('tipe_faktur') === 'reguler' ? 'selected' : '' }}>Faktur Reguler</option>
                        <option value="susulan" {{ request('tipe_faktur') === 'susulan' ? 'selected' : '' }}>Faktur Susulan</option>
                        <option value="insidentil" {{ request('tipe_faktur') === 'insidentil' ? 'selected' : '' }}>Faktur Insidentil</option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Status Pembayaran</label>
                    <select name="status" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="">Semua Status</option>
                        <option value="lunas" {{ request('status') === 'lunas' ? 'selected' : '' }}>Lunas (100%)</option>
                        <option value="cicilan" {{ request('status') === 'cicilan' ? 'selected' : '' }}>Cicilan (Ada DP)</option>
                        <option value="belum_bayar" {{ request('status') === 'belum_bayar' ? 'selected' : '' }}>Belum Bayar (Tempo)</option>
                    </select>
                </div>

                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold transition cursor-pointer whitespace-nowrap">
                        Cari
                    </button>
                    @if(request()->hasAny(['q', 'tipe_faktur', 'status', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('keuangan.faktur.sirkulasi.index') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold flex items-center justify-center transition whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Faktur Sirkulasi (1 Kolom 1 Data, Selaras Role Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">Wilayah</th>
                            <th class="py-3 px-3.5 text-center">Tipe</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Jatuh Tempo</th>
                            <th class="py-3 px-3.5 text-right">Nilai Tagihan</th>
                            <th class="py-3 px-3.5 text-right">Terbayar</th>
                            <th class="py-3 px-3.5 text-right">Sisa Piutang</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($fakturs as $idx => $faktur)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">
                                    {{ ($fakturs->firstItem() ?? 1) + $idx }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    <a href="{{ route('keuangan.faktur.show', $faktur->id) }}" class="hover:underline">
                                        {{ $faktur->no_faktur }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $faktur->customer->nama_customer ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-500 max-w-[200px] truncate">
                                    {{ $faktur->customer->alamat ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if(($faktur->tipe_faktur ?? 'reguler') === 'susulan')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Susulan
                                        </span>
                                    @elseif(($faktur->tipe_faktur ?? 'reguler') === 'insidentil')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Insidentil
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Reguler
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->tanggal_faktur->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->jatuh_tempo->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold text-slate-900 font-mono">
                                    Rp {{ number_format($faktur->total_tagihan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold text-kp-blue-700 font-mono">
                                    Rp {{ number_format($faktur->total_terbayar, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold {{ $faktur->sisa_piutang > 0 ? 'text-slate-900' : 'text-slate-400' }} font-mono">
                                    Rp {{ number_format($faktur->sisa_piutang, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($faktur->status === 'lunas')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Lunas
                                        </span>
                                    @elseif($faktur->status === 'cicilan')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Cicilan
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-800 border border-slate-300">
                                            Piutang
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('keuangan.faktur.show', $faktur->id) }}" 
                                           class="px-2.5 py-1 text-xs font-semibold text-kp-blue-700 hover:bg-kp-blue-50 rounded-lg border border-kp-blue-200 transition">
                                            Detail
                                        </a>
                                        <a href="{{ route('keuangan.faktur.cetak', $faktur->id) }}" 
                                           target="_blank"
                                           class="px-2.5 py-1 text-xs font-semibold text-slate-700 hover:text-kp-blue-700 hover:bg-kp-blue-50 rounded-lg border border-slate-200 transition">
                                            Cetak
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="py-12 text-center text-slate-500 font-normal">
                                    Belum ada faktur sirkulasi yang terbit.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($fakturs->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $fakturs->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
