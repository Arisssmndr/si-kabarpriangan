<x-app-layout>
    <div class="space-y-5">

        <!-- Header Pemantauan Faktur Iklan (Standar 60-30-10 Kabar Priangan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" 
                     alt="Kabar Priangan" 
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Pemantauan Faktur Iklan &amp; Piutang
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Monitoring data transaksi iklan dari Front Office, rekapitulasi piutang, dan umur piutang.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <a href="{{ route('keuangan.faktur.cetak-rekap', [
                    'mode' => $tab === 'rekap_bulan' ? 'bulan' : 'tanggal',
                    'status' => $statusSubmenu ?? 'keseluruhan',
                    'tahun' => $tahun ?? now()->year,
                    'bulan' => $bulan ?? now()->month,
                    'dari_tanggal' => $dariTanggal ?? now()->startOfMonth()->toDateString(),
                    'sampai_tanggal' => $sampaiTanggal ?? now()->toDateString()
                ]) }}" target="_blank" class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                    <span>Cetak Rekap Dot-Matrix</span>
                </a>
            </div>
        </div>

        <!-- Tabs Navigasi Submodul Faktur (Iklan vs Sirkulasi) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            @include('pages.keuangan.faktur.partials.tabs', ['activeTab' => $tab, 'activeCategory' => 'iklan'])
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 text-xs font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-slate-100 border border-slate-300 text-slate-800 text-xs font-semibold shadow-2xs">
                {{ session('error') }}
            </div>
        @endif

        @if(!empty($heldOpenDates))
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-300 text-slate-800 text-xs flex items-start gap-3 shadow-2xs">
                <div>
                    <div class="font-bold text-slate-900">Data Sedang Dibuka oleh Accounting (Ditahan Sementara)</div>
                    <p class="mt-0.5 text-slate-600">
                        Transaksi / pembayaran tanggal
                        <strong class="font-mono text-slate-900">{{ collect($heldOpenDates)->map(fn($d) => \Carbon\Carbon::parse($d)->format('d/m/Y'))->implode(', ') }}</strong>
                        sedang dibuka oleh Accounting untuk revisi Kasir/Iklan sehingga faktur terkait disembunyikan sementara. Data akan otomatis muncul kembali dengan nominal terbaru setelah ditutup ulang dan ditarik oleh Accounting.
                    </p>
                </div>
            </div>
        @endif

        <!-- KPI Ringkas Modul Iklan (Standar 60-30-10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Faktur Iklan</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-tabular">
                    {{ $totalFakturCount }} <span class="text-xs font-normal text-slate-400">Dokumen</span>
                </p>
                <span class="text-xs text-slate-400 mt-1 block font-mono">Omset: Rp {{ number_format($totalTagihanSum, 2, ',', '.') }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Faktur Lunas (100%)</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-tabular">
                    {{ $fakturLunasCount }} <span class="text-xs font-normal text-slate-400">Faktur</span>
                </p>
                <span class="text-xs text-slate-400 mt-1 block font-mono">Terbayar: Rp {{ number_format($totalTerbayarSum, 2, ',', '.') }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Piutang Beredar</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-tabular">
                    {{ $fakturPiutangCount }} <span class="text-xs font-normal text-slate-400">Faktur</span>
                </p>
                <span class="text-xs text-slate-400 mt-1 block">Wajib ditagih oleh Inkaso</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sisa Saldo Piutang</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-tabular font-mono">
                    Rp {{ number_format($totalPiutangSum, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">Status: Perlu Ditagih</span>
            </div>
        </div>

        <!-- Filter & Submenu Bar (Selaras /transaksikoran) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('keuangan.faktur.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <!-- Pencarian Global -->
                <div class="{{ $tab === 'piutang' ? 'sm:col-span-6' : 'sm:col-span-3' }}">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Cari No. Faktur / Pemasang</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Ketik kata kunci..." 
                           class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500 focus:outline-hidden">
                </div>

                <!-- Submenu Status: LUNAS, BELUM LUNAS, KESELURUHAN -->
                @if(in_array($tab, ['keseluruhan', 'susulan', 'rekap_tanggal', 'rekap_bulan']))
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Sub-Kategori Status</label>
                        <select name="status" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500 focus:outline-hidden font-bold">
                            <option value="keseluruhan" {{ $statusSubmenu === 'keseluruhan' ? 'selected' : '' }}>KESELURUHAN (SEMUA)</option>
                            <option value="lunas" {{ $statusSubmenu === 'lunas' ? 'selected' : '' }}>LUNAS</option>
                            <option value="belum_lunas" {{ $statusSubmenu === 'belum_lunas' ? 'selected' : '' }}>BELUM LUNAS (PIUTANG)</option>
                        </select>
                    </div>
                @endif

                <!-- Filter Tanggal jika Tab Rekap Tanggal -->
                @if($tab === 'rekap_tanggal')
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Dari Tanggal</label>
                        <input type="date" name="dari_tanggal" value="{{ $dariTanggal }}" 
                               class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500 focus:outline-hidden">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Sampai Tanggal</label>
                        <input type="date" name="sampai_tanggal" value="{{ $sampaiTanggal }}" 
                               class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500 focus:outline-hidden">
                    </div>
                @endif

                <!-- Filter Bulan & Tahun jika Tab Rekap Bulan / Stock Opname -->
                @if(in_array($tab, ['rekap_bulan', 'stock_opname', 'tunai']))
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Bulan</label>
                        <select name="bulan" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500 focus:outline-hidden">
                            @for ($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Tahun</label>
                        <select name="tahun" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500 focus:outline-hidden">
                            @for ($y = 2024; $y <= 2028; $y++)
                                <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                @endif

                <!-- Filter Khusus Piutang (Umur Piutang / Aging) -->
                @if($tab === 'piutang')
                    <div class="sm:col-span-4">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Umur Piutang (Aging)</label>
                        <select name="aging" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500 focus:outline-hidden">
                            <option value="">Semua Umur Piutang</option>
                            <option value="0-30" {{ request('aging') === '0-30' ? 'selected' : '' }}>0 - 30 Hari (Lancar)</option>
                            <option value="31-60" {{ request('aging') === '31-60' ? 'selected' : '' }}>31 - 60 Hari (Perhatian)</option>
                            <option value="61-90" {{ request('aging') === '61-90' ? 'selected' : '' }}>61 - 90 Hari (Kritis)</option>
                            <option value=">90" {{ request('aging') === '>90' ? 'selected' : '' }}>&gt; 90 Hari (Macet)</option>
                        </select>
                    </div>
                @endif

                <div class="sm:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="w-full h-9 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-xs font-bold transition shadow-xs cursor-pointer">
                        Tampilkan
                    </button>
                    @if(request()->hasAny(['q', 'status', 'dari_tanggal', 'sampai_tanggal', 'aging']))
                        <a href="{{ route('keuangan.faktur.index', ['tab' => $tab]) }}" class="h-9 px-3 bg-slate-100 hover:bg-kp-blue-50 text-slate-700 hover:text-kp-blue-700 rounded-xl text-xs font-bold flex items-center justify-center transition" title="Reset Filter">
                            ✕
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Data Faktur Iklan (1 Kolom 1 Data, Selaras Role Iklan 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Tipe</th>
                            <th class="py-3 px-3.5">Pemasang</th>
                            <th class="py-3 px-3.5">Alamat</th>
                            <th class="py-3 px-3.5">Tgl Faktur</th>
                            <th class="py-3 px-3.5">Sales / AE</th>
                            <th class="py-3 px-3.5 text-right">KH / Insentif</th>
                            <th class="py-3 px-3.5 text-right">Tagihan</th>
                            <th class="py-3 px-3.5 text-right">Terbayar</th>
                            <th class="py-3 px-3.5 text-center">Cicilan</th>
                            <th class="py-3 px-3.5 text-right">Sisa Piutang</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($fakturs as $item)
                            @php
                                $instStat = $installmentMap[$item->no_faktur] ?? null;
                                $tipeBadge = match(true) {
                                    $item->tipe_faktur === 'bonus' || $item->is_bonus => 'Bonus',
                                    $item->tipe_faktur === 'stopper' => 'Stopper',
                                    $item->tipe_faktur === 'susulan' => 'Susulan',
                                    default => 'Reguler',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">
                                    {{ $loop->iteration + ($fakturs->firstItem() ? $fakturs->firstItem() - 1 : 0) }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    <a href="{{ route('keuangan.faktur.show', $item->id) }}" class="hover:underline">
                                        {{ $item->no_faktur }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $tipeBadge }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $item->customer->nama_customer ?? 'UMUM' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-500 font-normal max-w-[200px] truncate">
                                    {{ $item->customer->alamat ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600 font-normal">
                                    {{ $item->tanggal_faktur->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 font-normal">
                                    {{ $item->sales_nama ?: '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono text-slate-600 font-normal">
                                    {{ $item->kh_insentif_nominal > 0 ? number_format($item->kh_insentif_nominal, 2, ',', '.') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold text-slate-900 font-mono">
                                    {{ number_format($item->total_tagihan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold text-kp-blue-700 font-mono">
                                    {{ number_format($item->total_terbayar, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center font-normal">
                                    @if($instStat && $instStat['total_count'] > 0)
                                        <a href="{{ route('keuangan.faktur.show', $item->id) }}" class="text-xs font-semibold text-kp-blue-700 hover:underline">
                                            {{ $instStat['total_count'] }}x Bayar
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold font-mono {{ $item->sisa_piutang > 0 ? 'text-slate-900' : 'text-slate-400' }}">
                                    {{ number_format($item->sisa_piutang, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($item->status === 'lunas')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Lunas
                                        </span>
                                    @elseif($item->status === 'cicilan')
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
                                        <a href="{{ route('keuangan.faktur.cetak', $item->id) }}" target="_blank" 
                                           class="px-2.5 py-1 text-xs font-semibold text-slate-700 hover:text-kp-blue-700 hover:bg-kp-blue-50 rounded-lg border border-slate-200 transition">
                                            Cetak
                                        </a>
                                        <a href="{{ route('keuangan.faktur.show', $item->id) }}" 
                                           class="px-2.5 py-1 text-xs font-semibold text-kp-blue-700 hover:bg-kp-blue-50 rounded-lg border border-kp-blue-200 transition">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="py-12 text-center text-slate-500 font-normal">
                                    Tidak ada faktur pemuatan iklan pada kriteria ini.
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
