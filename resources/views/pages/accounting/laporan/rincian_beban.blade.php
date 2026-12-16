<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Rincian Beban Operasional
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Rincian realisasi BKK Kasir dan rekonsiliasi beban posted General Ledger per bidang.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ route('accounting.laporan.rincian-beban.cetak', ['periode' => $periode, 'bidang' => $bidang ?? 'all']) }}" target="_blank"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Rincian Beban</span>
                </a>
            </div>
        </div>

        <!-- 2. Ringkasan KPI -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Jumlah Bukti Pengeluaran (BKK)</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($daftarBeban->count()) }} Bukti</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Realisasi BKK Kasir</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($totalBeban, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Beban Posted GL (5, 6, 8)</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">Rp {{ number_format($totalBebanGl ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- 3. Filter Periode & Bidang -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.laporan.rincian-beban') }}" class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-48">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Periode</label>
                        <input type="month"
                               name="periode"
                               value="{{ $periode }}"
                               class="w-full h-10 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    </div>
                    <div class="w-full sm:w-64">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bidang</label>
                        <select name="bidang"
                                class="w-full h-10 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition cursor-pointer">
                            <option value="all" {{ ($bidang ?? 'all') === 'all' ? 'selected' : '' }}>Semua Bidang</option>
                            @foreach($daftarBidang ?? [] as $bOpt)
                                <option value="{{ $bOpt->kode_bidang }}" {{ ($bidang ?? 'all') === (string) $bOpt->kode_bidang ? 'selected' : '' }}>
                                    {{ $bOpt->kode_bidang }} - {{ $bOpt->nama_bidang }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer whitespace-nowrap">
                            Terapkan
                        </button>
                        <a href="{{ route('accounting.laporan.rincian-beban') }}" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center whitespace-nowrap">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- 4. Tabel BKK Kasir -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Rincian Bukti Kas Keluar (BKK Kasir)</h3>
                <span class="text-xs font-mono tabular-nums font-bold text-slate-700">{{ $daftarBeban->count() }} Transaksi</span>
            </div>
            <div class="overflow-x-auto min-h-[260px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. BKK</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Bidang</th>
                            <th class="py-3 px-3.5">Diberikan Kepada</th>
                            <th class="py-3 px-3.5">Pos Akun</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-right w-44">Nominal Realisasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 text-sm whitespace-nowrap">
                        @forelse($daftarBeban as $key => $b)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-mono tabular-nums text-sm">{{ $key + 1 }}</td>
                                <td class="py-3.5 px-3.5 font-bold text-kp-blue-700 font-mono tabular-nums">{{ $b->no_bkk ?: ('BKK-' . $b->id) }}</td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-mono tabular-nums">{{ \Carbon\Carbon::parse($b->tanggal_keluar)->format('d/m/Y') }}</td>
                                <td class="py-3.5 px-3.5 text-xs">
                                    @if(!empty($b->resolved_kode_bidang))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 font-semibold" title="{{ $b->resolved_nama_bidang }}">
                                            B{{ $b->resolved_kode_bidang }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5">{{ $b->diberikan_kepada ?: ($b->nama_penerima ?: '-') }}</td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-xs">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">
                                        {{ $b->kode_perkiraan ?: '6.00.01' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 max-w-xs truncate text-slate-600">{{ $b->keterangan }}</td>
                                <td class="py-3.5 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">
                                    Rp {{ number_format($b->nominal_keluar ?: $b->jumlah_keluar ?: 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-500 text-sm">
                                    Tidak ada data beban operasional BKK pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-kp-blue-50/70 border-t-2 border-slate-300 font-bold text-sm">
                            <td colspan="7" class="py-3.5 px-3.5 text-right uppercase text-xs text-kp-blue-900">
                                Total Realisasi BKK Kasir
                            </td>
                            <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-900 font-bold">
                                Rp {{ number_format($totalBeban, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- 5. Rekonsiliasi Beban Posted General Ledger (Kepala 5, 6, 8) -->
        @if(isset($glBebanSummary) && $glBebanSummary->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Rekonsiliasi Beban Posted General Ledger (Kepala 5, 6 &amp; 8)</h3>
                <span class="text-xs font-mono tabular-nums font-bold text-kp-blue-700">
                    Total GL: Rp {{ number_format($totalBebanGl ?? $glBebanSummary->sum('total_gl'), 0, ',', '.') }}
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase">
                        <tr>
                            <th class="py-2.5 px-3.5">Kode Perkiraan</th>
                            <th class="py-2.5 px-3.5">Bidang</th>
                            <th class="py-2.5 px-3.5">Nama Akun</th>
                            <th class="py-2.5 px-3.5 text-right">Saldo Posted GL (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($glBebanSummary as $glRow)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 px-3.5 font-mono tabular-nums text-sm font-bold text-kp-blue-700">
                                    <a href="{{ route('accounting.gl.buku-besar', ['kode_perkiraan' => $glRow->kode_perkiraan, 'bidang' => $glRow->kode_bidang ?: 'all']) }}" class="hover:underline">
                                        {{ $glRow->kode_perkiraan }}
                                    </a>
                                </td>
                                <td class="py-3 px-3.5 text-xs">
                                    @if(!empty($glRow->kode_bidang))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 font-semibold" title="{{ $glRow->nama_bidang ?? '' }}">
                                            B{{ $glRow->kode_bidang }} &bull; {{ $glRow->nama_bidang ?? '' }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3.5">{{ $glRow->nama_perkiraan }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums font-semibold text-slate-900">Rp {{ number_format($glRow->total_gl, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

    </div>
</x-app-layout>
