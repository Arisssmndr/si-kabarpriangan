<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="{{ route('keuangan.anggaran.cetak.hub') }}"
                   class="w-10 h-10 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-700 transition font-bold text-sm shrink-0"
                   title="Kembali ke Menu Cetak">
                    ←
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Realisasi Anggaran Seluruh Bidang Priangan
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            CETAK #1 &bull; ANGGARAN.EXE
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Rekapitulasi penyerapan plafon RAB per bidang operasional periode {{ \Carbon\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <form method="GET" action="{{ route('keuangan.anggaran.cetak.seluruh-bidang') }}" class="flex items-center gap-2">
                    <input type="month" name="periode" value="{{ $periode }}" onchange="this.form.submit()"
                           class="h-10 px-3 text-sm font-mono font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-sm font-semibold transition cursor-pointer">
                        Filter
                    </button>
                </form>

                <a href="{{ route('keuangan.anggaran.cetak.seluruh-bidang', ['periode' => $periode, 'cetak' => 1]) }}"
                   target="_blank"
                   class="h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 shadow-xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Laporan (Print / PDF)</span>
                </a>
            </div>
        </div>

        <!-- 2. KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Plafon Anggaran</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalPlafon, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ count($laporanList) }} Bidang Terdaftar</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Realisasi (ACC)</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ $totalBpCount }} Dokumen BP Disetujui</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sisa Plafon Anggaran</span>
                <div class="text-2xl font-bold {{ $totalSisa >= 0 ? 'text-kp-blue-700' : 'text-rose-600' }} mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalSisa, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ $totalSisa >= 0 ? 'Surplus Tersisa' : 'Defisit Anggaran' }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">% Penyerapan Anggaran</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    {{ $totalPersen }}%
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 mt-2">
                    <div class="bg-kp-blue-600 h-2 rounded-full transition-all" style="width: {{ min(100, $totalPersen) }}%"></div>
                </div>
            </div>
        </div>

        <!-- 3. Tabel Laporan Realisasi Anggaran Seluruh Bidang -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Matriks Realisasi {{ count($laporanList) }} Bidang Kerja Priangan
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Periode: <strong>{{ \Carbon\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}</strong>
                    </p>
                </div>
                <a href="{{ route('keuangan.anggaran.entry.rab', ['periode' => $periode]) }}" class="text-xs sm:text-sm font-semibold text-kp-blue-700 hover:text-kp-blue-800 underline">
                    Edit Plafon RAB &rarr;
                </a>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 w-16 text-center">Kode</th>
                            <th class="py-3 px-3.5">Nama Bidang / Divisi Operasional</th>
                            <th class="py-3 px-3.5 text-center">Jml BP</th>
                            <th class="py-3 px-3.5 text-right">Plafon Anggaran (Rp)</th>
                            <th class="py-3 px-3.5 text-right">Realisasi BP (Rp)</th>
                            <th class="py-3 px-3.5 text-right">Sisa Anggaran (Rp)</th>
                            <th class="py-3 px-3.5 text-center w-36">Penyerapan</th>
                            <th class="py-3 px-3.5 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($laporanList as $row)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center font-mono font-bold text-kp-blue-700">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-kp-blue-50 border border-kp-blue-200">
                                        {{ $row['kode'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 font-bold text-slate-900">
                                    {{ $row['nama'] }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center font-mono text-slate-700">
                                    {{ $row['count_bp'] }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-semibold text-slate-900">
                                    {{ number_format($row['plafon'], 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                    {{ number_format($row['realisasi'], 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold {{ $row['sisa'] >= 0 ? 'text-kp-blue-700' : 'text-rose-600' }}">
                                    {{ number_format($row['sisa'], 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <div class="w-16 bg-slate-100 rounded-full h-2 overflow-hidden">
                                            <div class="h-2 rounded-full {{ $row['persen'] > 90 ? 'bg-rose-500' : ($row['persen'] > 75 ? 'bg-amber-500' : 'bg-kp-blue-600') }}"
                                                 style="width: {{ min(100, $row['persen']) }}%"></div>
                                        </div>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $row['persen'] }}%</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <a href="{{ route('keuangan.anggaran.cetak.per-bidang', ['kode_bagian' => $row['kode'], 'periode' => $periode]) }}"
                                       class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-xs transition inline-block shadow-2xs">
                                        Rincian &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    Tidak ada data untuk periode terpilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono tabular-nums text-sm">
                        <tr class="font-bold text-slate-900">
                            <td colspan="2" class="py-3.5 px-3.5 uppercase text-center tracking-wider font-sans">
                                Total Seluruh Bidang
                            </td>
                            <td class="py-3.5 px-3.5 text-center">
                                {{ $totalBpCount }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right">
                                Rp {{ number_format($totalPlafon, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right {{ $totalSisa >= 0 ? 'text-kp-blue-700' : 'text-rose-600' }}">
                                Rp {{ number_format($totalSisa, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5 text-center">
                                {{ $totalPersen }}%
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
