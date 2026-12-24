<x-app-layout>
    <div class="space-y-5">

        <!-- Header (Standar 60-30-10 Kabar Priangan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Rekap Faktur Iklan Piutang ({{ $tahun }})
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Rekapitulasi sisa piutang iklan per bulan, pemantauan aging, dan rincian penagihan inkaso.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <a href="{{ route('keuangan.faktur.iklan.piutang.cetak', request()->query()) }}" target="_blank"
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold shadow-2xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Rekap Piutang</span>
                </a>

                <a href="{{ route('keuangan.inkaso.index') }}" 
                   class="inline-flex items-center h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs transition whitespace-nowrap">
                    <span>Buka Modul Inkaso &rarr;</span>
                </a>
            </div>
        </div>

        <!-- KPI Ringkas Aging Piutang Iklan (60-30-10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Piutang ({{ $tahun }})</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-tabular font-mono">
                    Rp {{ number_format($grandTotalPiutang, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">{{ $grandTotalPiutangCount }} faktur belum lunas</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Lancar (Belum Tempo)</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-tabular font-mono">
                    Rp {{ number_format($grandLancarNominal, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">{{ $grandTotalPiutang > 0 ? round(($grandLancarNominal / $grandTotalPiutang) * 100, 1) : 0 }}% dari total piutang</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Perhatian (1 - 30 Hari)</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-tabular font-mono">
                    Rp {{ number_format($grandPerhatianNominal, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">{{ $grandTotalPiutang > 0 ? round(($grandPerhatianNominal / $grandTotalPiutang) * 100, 1) : 0 }}% lewat s/d 1 bulan</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Kritis (&gt; 30 Hari)</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-tabular font-mono">
                    Rp {{ number_format($grandKritisNominal, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">Prioritas penagihan inkaso</span>
            </div>
        </div>

        <!-- Filter Periode Bulan & Tahun (Selaras Role Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('keuangan.faktur.iklan.piutang') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tahun</label>
                    <select name="tahun" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        @for($y = date('Y'); $y >= date('Y') - 4; $y--)
                            <option value="{{ $y }}" {{ ($tahun ?? date('Y')) == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bulan Faktur</label>
                    <select name="bulan" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="">Semua Bulan</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ ($bulanPilihan ?? '') == $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Data</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="No. faktur atau nama pengiklan..." 
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Status Piutang</label>
                    <select name="status" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="">Semua Status</option>
                        <option value="belum_bayar" {{ request('status') === 'belum_bayar' ? 'selected' : '' }}>Belum Bayar</option>
                        <option value="cicilan" {{ request('status') === 'cicilan' ? 'selected' : '' }}>Cicilan</option>
                    </select>
                </div>

                <div class="sm:col-span-3 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold transition cursor-pointer whitespace-nowrap">
                        Cari
                    </button>
                    @if(request()->hasAny(['tahun', 'bulan', 'q', 'status', 'status_inkaso']))
                        <a href="{{ route('keuangan.faktur.iklan.piutang') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold flex items-center justify-center transition whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 1. TABEL UTAMA: REKAPITULASI PIUTANG PER BULAN (Tahun {{ $tahun }}) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
                <h3 class="text-sm font-bold text-slate-900">
                    Rekapitulasi Piutang Iklan Per Bulan (Tahun {{ $tahun }})
                </h3>
                <span class="text-xs text-slate-500">{{ $rekapBulanan->count() }} Bulan Aktif</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5">Bulan Faktur</th>
                            <th class="py-3 px-3.5 text-center">Faktur Piutang</th>
                            <th class="py-3 px-3.5 text-right">Nilai Tagihan</th>
                            <th class="py-3 px-3.5 text-right">Terbayar</th>
                            <th class="py-3 px-3.5 text-right">Sisa Piutang</th>
                            <th class="py-3 px-3.5 text-right">Lancar</th>
                            <th class="py-3 px-3.5 text-right">Perhatian</th>
                            <th class="py-3 px-3.5 text-right">Kritis</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($rekapBulanan as $row)
                            @php
                                $namaBulan = \Carbon\Carbon::create()->month((int)$row->bulan)->translatedFormat('F');
                                $isSelected = ($bulanPilihan == $row->bulan);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition {{ $isSelected ? 'bg-kp-blue-50/50 font-semibold' : '' }}">
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $namaBulan }} {{ $tahun }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center font-mono">
                                    {{ $row->total_faktur }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono">
                                    Rp {{ number_format($row->total_tagihan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono text-kp-blue-700 font-semibold">
                                    Rp {{ number_format($row->total_terbayar, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono text-slate-900 font-semibold">
                                    Rp {{ number_format($row->total_piutang, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono">
                                    Rp {{ number_format($row->nominal_lancar, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono">
                                    Rp {{ number_format($row->nominal_perhatian, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono">
                                    Rp {{ number_format($row->nominal_kritis, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <a href="{{ route('keuangan.faktur.iklan.piutang', ['tahun' => $tahun, 'bulan' => $row->bulan]) }}" 
                                       class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold transition {{ $isSelected ? 'bg-kp-blue-600 text-white' : 'bg-slate-100 hover:bg-kp-blue-50 text-slate-700 hover:text-kp-blue-700' }}">
                                        Rincian &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-10 text-center text-slate-500 font-normal">
                                    Tidak ada piutang iklan pada tahun {{ $tahun }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($rekapBulanan->count() > 0)
                        <tfoot class="bg-slate-50 font-semibold text-slate-900 border-t border-slate-200 whitespace-nowrap">
                            <tr>
                                <td class="py-3 px-3.5">TOTAL REKAP {{ $tahun }}</td>
                                <td class="py-3 px-3.5 text-center font-mono">{{ $grandTotalPiutangCount }}</td>
                                <td class="py-3 px-3.5 text-right font-mono">Rp {{ number_format($grandTotalTagihan, 2, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono text-kp-blue-700">Rp {{ number_format($grandTotalTerbayar, 2, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono">Rp {{ number_format($grandTotalPiutang, 2, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono">Rp {{ number_format($grandLancarNominal, 2, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono">Rp {{ number_format($grandPerhatianNominal, 2, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono">Rp {{ number_format($grandKritisNominal, 2, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-center">
                                    <a href="{{ route('keuangan.faktur.iklan.piutang', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-kp-blue-700 hover:underline">
                                        Semua
                                    </a>
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- 2. TABEL RINCIAN DOKUMEN FAKTUR PIUTANG (1 Kolom 1 Data) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
                <h3 class="text-sm font-bold text-slate-900">
                    Daftar Dokumen Faktur Piutang {{ $bulanPilihan ? '(' . \Carbon\Carbon::create()->month($bulanPilihan)->translatedFormat('F') . ' ' . $tahun . ')' : '(' . $tahun . ')' }}
                </h3>
                @if($bulanPilihan)
                    <a href="{{ route('keuangan.faktur.iklan.piutang', array_merge(request()->except('bulan'), ['tahun' => $tahun])) }}" 
                       class="text-xs font-semibold text-kp-blue-700 hover:underline">
                        Tampilkan Semua Bulan
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Pengiklan</th>
                            <th class="py-3 px-3.5">No. Telepon</th>
                            <th class="py-3 px-3.5">Tgl Terbit</th>
                            <th class="py-3 px-3.5">Jatuh Tempo</th>
                            <th class="py-3 px-3.5 text-center">Aging</th>
                            <th class="py-3 px-3.5 text-right">Tagihan</th>
                            <th class="py-3 px-3.5 text-right">Terbayar</th>
                            <th class="py-3 px-3.5 text-right">Sisa Piutang</th>
                            <th class="py-3 px-3.5 text-center">Inkaso</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @php
                            $today = \Carbon\Carbon::now();
                        @endphp
                        @forelse($fakturs as $faktur)
                            @php
                                $jt = \Carbon\Carbon::parse($faktur->jatuh_tempo);
                                $diff = (int) $jt->diffInDays($today, false);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    <a href="{{ route('keuangan.faktur.show', $faktur->id) }}" class="hover:underline">
                                        {{ $faktur->no_faktur }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $faktur->customer->nama_customer ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->customer->no_telepon ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->tanggal_faktur->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->jatuh_tempo->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($diff <= 0)
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Lancar (H-{{ abs($diff) }})
                                        </span>
                                    @elseif($diff <= 30)
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Lewat {{ $diff }} Hari
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-800 border border-slate-300">
                                            Kritis (+{{ $diff }} Hari)
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-900">
                                    Rp {{ number_format($faktur->total_tagihan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-kp-blue-700">
                                    Rp {{ number_format($faktur->total_terbayar, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-900">
                                    Rp {{ number_format($faktur->sisa_piutang, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($faktur->penugasanAktif)
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            {{ Str::limit($faktur->penugasanAktif->petugas->name ?? 'Petugas', 15) }}
                                        </span>
                                    @else
                                        <a href="{{ route('keuangan.inkaso.index') }}" 
                                           class="inline-block px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 border border-slate-200 transition whitespace-nowrap">
                                            + Assign Inkaso
                                        </a>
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
                                <td colspan="11" class="py-12 text-center text-slate-500 font-normal">
                                    Tidak ada dokumen faktur piutang yang sesuai filter.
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
