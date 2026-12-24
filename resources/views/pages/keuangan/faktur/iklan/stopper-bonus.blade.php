<x-app-layout>
    <div class="space-y-6">

        <!-- Header -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-kp-blue-50 border border-kp-blue-200 flex items-center justify-center text-xl shrink-0">
                    🎁
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                            REKAP FAKTUR IKLAN STOPPER & BONUS
                        </h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-kp-blue-100 text-kp-blue-800 uppercase">
                            Tahun {{ $tahun }} {{ $bulanPilihan ? '- ' . \Carbon\Carbon::create()->month($bulanPilihan)->translatedFormat('F') : '(1 Tahun)' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Monitoring pemanfaatan ruang iklan non-komersial (iklan stopper pengisi kolom redaksi & bonus apresiasi pemasangan)
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('keuangan.faktur.create', ['kategori' => 'iklan', 'tipe_faktur' => 'stopper']) }}" 
                   class="h-9 px-3.5 rounded-xl border border-kp-blue-300 bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-800 text-xs font-bold flex items-center gap-1.5 shadow-2xs transition">
                    <span>🧱 + Faktur Stopper</span>
                </a>
                <a href="{{ route('keuangan.faktur.create', ['kategori' => 'iklan', 'tipe_faktur' => 'bonus']) }}" 
                   class="h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold flex items-center gap-1.5 shadow-xs transition">
                    <span>🎁 + Faktur Bonus</span>
                </a>
            </div>
        </div>


        <!-- KPI Ringkas Stopper & Bonus -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-kp-blue-700 font-mono">Total Faktur Non-Komersial</span>
                <div class="mt-2 text-2xl font-black text-kp-blue-800 tracking-tight font-mono">
                    {{ $totalCount }} <span class="text-sm font-medium text-slate-500">Faktur</span>
                </div>
                <div class="mt-2 text-xs text-slate-500">
                    Stopper & bonus terdata di sistem
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 font-mono">🧱 Iklan Stopper</span>
                <div class="mt-2 text-2xl font-black text-slate-700 tracking-tight font-mono">
                    {{ $totalStopperCount }} <span class="text-sm font-medium text-slate-500">Pemuatan</span>
                </div>
                <div class="mt-2 text-xs text-slate-700 font-semibold">
                    Pengisi kolom kosong cetak
                </div>
            </div>

            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-kp-blue-700 font-mono">🎁 Iklan Bonus</span>
                <div class="mt-2 text-2xl font-black text-kp-blue-700 tracking-tight font-mono">
                    {{ $totalBonusCount }} <span class="text-sm font-medium text-slate-500">Pemuatan</span>
                </div>
                <div class="mt-2 text-xs text-kp-blue-700 font-semibold">
                    Kompensasi bundling / paket promo
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600 font-mono">Nilai Komersial (Tarif Normal)</span>
                <div class="mt-2 text-2xl font-black text-slate-900 tracking-tight font-mono">
                    Rp {{ number_format($totalNilaiKomersial, 2, ',', '.') }}
                </div>
                <div class="mt-2 text-xs text-slate-400">
                    Kompensasi space tanpa tagihan kas
                </div>
            </div>
        </div>

        <!-- Filter Pencarian & Periode Bulanan -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('keuangan.faktur.iklan.stopper-bonus') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Tahun</label>
                    <select name="tahun" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-kp-blue-500 focus:outline-hidden font-bold">
                        @for($y = date('Y'); $y >= date('Y') - 4; $y--)
                            <option value="{{ $y }}" {{ ($tahun ?? date('Y')) == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Bulan</label>
                    <select name="bulan" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-kp-blue-500 focus:outline-hidden">
                        <option value="">Semua Bulan (1 Tahun)</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ ($bulanPilihan ?? '') == $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Tipe Faktur</label>
                    <select name="tipe_faktur" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-kp-blue-500 focus:outline-hidden">
                        <option value="">Semua (Stopper & Bonus)</option>
                        <option value="stopper" {{ request('tipe_faktur') === 'stopper' ? 'selected' : '' }}>🧱 Hanya Stopper</option>
                        <option value="bonus" {{ request('tipe_faktur') === 'bonus' ? 'selected' : '' }}>🎁 Hanya Bonus</option>
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Cari No. Faktur / Pengiklan</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nomor faktur atau customer..." 
                           class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-kp-blue-500 focus:outline-hidden">
                </div>

                <div class="sm:col-span-2 flex items-center gap-2">
                    <button type="submit" class="w-full h-9 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-xs font-bold transition">
                        Filter
                    </button>
                    @if(request()->hasAny(['tahun', 'bulan', 'tipe_faktur', 'q', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('keuangan.faktur.iklan.stopper-bonus') }}" class="h-9 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold flex items-center justify-center transition whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 1. TABEL REKAPITULASI BULANAN -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden space-y-3 p-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
                <div>
                    <h3 class="text-sm font-black text-slate-900 tracking-tight flex items-center gap-2">
                        <span>🗓️</span>
                        <span>REKAPITULASI STOPPER & BONUS PER BULAN (TAHUN {{ $tahun }})</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Distribusi pemuatan iklan stopper dan bonus sepanjang bulan pada tahun berjalan
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-4">Bulan</th>
                            <th class="py-3 px-4 text-center">Total Faktur</th>
                            <th class="py-3 px-4 text-center text-slate-800">🧱 Jml Stopper</th>
                            <th class="py-3 px-4 text-center text-kp-blue-800">🎁 Jml Bonus</th>
                            <th class="py-3 px-4 text-right">Nilai Komersial (Rp)</th>
                            <th class="py-3 px-4 text-center">Aksi Filter</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($rekapBulanan as $row)
                            @php
                                $namaBulan = \Carbon\Carbon::create()->month((int)$row->bulan)->translatedFormat('F');
                                $isSelected = ($bulanPilihan == $row->bulan);
                            @endphp
                            <tr class="hover:bg-kp-blue-50 transition {{ $isSelected ? 'bg-kp-blue-50 font-bold' : '' }}">
                                <td class="py-3.5 px-4 font-bold text-slate-900">
                                    <span class="mr-1">📅</span> {{ $namaBulan }} {{ $tahun }}
                                    @if($isSelected)
                                        <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] bg-kp-blue-600 text-white">Aktif</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center font-bold text-slate-800">
                                    {{ $row->total_faktur }}
                                </td>
                                <td class="py-3.5 px-4 text-center font-bold text-slate-700">
                                    {{ $row->total_stopper }}
                                </td>
                                <td class="py-3.5 px-4 text-center font-bold text-kp-blue-700">
                                    {{ $row->total_bonus }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-slate-800">
                                    Rp {{ number_format($row->total_nilai_komersial, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <a href="{{ route('keuangan.faktur.iklan.stopper-bonus', ['tahun' => $tahun, 'bulan' => $row->bulan]) }}" 
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold transition {{ $isSelected ? 'bg-kp-blue-700 text-white' : 'bg-slate-100 hover:bg-kp-blue-100 text-slate-700 hover:text-kp-blue-900' }}">
                                        <span>Rincian Faktur →</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    <div class="text-2xl mb-1">📭</div>
                                    Belum ada catatan faktur iklan stopper atau bonus pada tahun {{ $tahun }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. TABEL RINCIAN FAKTUR STOPPER & BONUS -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden space-y-3 p-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
                <div>
                    <h3 class="text-sm font-black text-slate-900 tracking-tight flex items-center gap-2">
                        <span>📋</span>
                        <span>DAFTAR DOKUMEN FAKTUR STOPPER & BONUS</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Rincian spesifikasi iklan, tanggal tayang, dan pembuat dokumen
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Customer</th>
                            <th class="py-3 px-3.5">Alamat</th>
                            <th class="py-3 px-3.5 text-center">Tipe</th>
                            <th class="py-3 px-3.5">Rincian Space</th>
                            <th class="py-3 px-3.5">Catatan</th>
                            <th class="py-3 px-3.5 text-right">Nilai Normal</th>
                            <th class="py-3 px-3.5">Petugas</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($fakturs as $faktur)
                            @php
                                $rincianText = (is_array($faktur->rincian_biaya) && count($faktur->rincian_biaya) > 0)
                                    ? collect($faktur->rincian_biaya)->map(fn($i) => ($i['item'] ?? $i['nama'] ?? 'Item Iklan') . ' (' . ($i['qty'] ?? 1) . 'x)')->implode(', ')
                                    : 'Iklan Stopper/Bonus';
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    {{ $faktur->no_faktur }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->tanggal_faktur ? $faktur->tanggal_faktur->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $faktur->customer->nama_customer ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-500 max-w-[180px] truncate">
                                    {{ $faktur->customer->alamat ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($faktur->tipe_faktur === 'stopper')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Stopper
                                        </span>
                                    @elseif($faktur->tipe_faktur === 'bonus')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Bonus
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                            {{ ucfirst($faktur->tipe_faktur) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 max-w-[200px] truncate" title="{{ $rincianText }}">
                                    {{ $rincianText }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-500 max-w-[180px] truncate" title="{{ $faktur->catatan ?? '-' }}">
                                    {{ $faktur->catatan ?: '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-900">
                                    Rp {{ number_format($faktur->total_tagihan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700">
                                    {{ $faktur->creator->name ?? 'Admin Faktur' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                        Disetujui
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <a href="{{ route('keuangan.faktur.show', $faktur->id) }}" 
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold transition">
                                        Lihat
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    <div class="text-3xl mb-1">🔍</div>
                                    Tidak ada data faktur stopper atau bonus yang sesuai kriteria pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($fakturs->hasPages())
                <div class="pt-4 border-t border-slate-100">
                    {{ $fakturs->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
