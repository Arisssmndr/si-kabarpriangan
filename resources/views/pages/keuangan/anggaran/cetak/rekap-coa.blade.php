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
                            Rekap Realisasi Anggaran Per Bidang (COA)
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            CETAK #5 &bull; ANGGARAN.EXE
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Klasifikasi penyerapan beban operasional berdasarkan Kode Perkiraan Akuntansi periode {{ \Carbon\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <form method="GET" action="{{ route('keuangan.anggaran.cetak.rekap-bidang-coa') }}" class="flex items-center gap-2">
                    <input type="month" name="periode" value="{{ $periode }}" onchange="this.form.submit()"
                           class="h-10 px-3 text-sm font-mono font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-sm font-semibold transition cursor-pointer">
                        Filter
                    </button>
                </form>

                <a href="{{ route('keuangan.anggaran.cetak.rekap-bidang-coa', ['periode' => $periode, 'cetak' => 1]) }}"
                   target="_blank"
                   class="h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 shadow-xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Rekap COA (Print / PDF)</span>
                </a>
            </div>
        </div>

        <!-- 2. KPI Ringkasan Akuntansi -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Realisasi Seluruh Akun</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($grandTotal, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">Periode: {{ \Carbon\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Jumlah Akun Biaya COA</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    {{ count($rekapCoa) }} Bagan Perkiraan
                </div>
                <span class="text-xs text-slate-500 mt-1 block">Standar Akuntansi HU. Kabar Priangan</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Status Integrasi</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1">
                    Buku Besar Sinkron
                </div>
                <span class="text-xs text-slate-500 mt-1 block">Terhubung Kasir &amp; Akuntansi</span>
            </div>
        </div>

        <!-- 3. Tabel Rekap Bagan Akun COA -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Rekapitulasi Per Kode Perkiraan (Beban Operasional)
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Periode: <strong>{{ \Carbon\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}</strong>
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 w-48">Kode Perkiraan</th>
                            <th class="py-3 px-3.5">Perkiraan</th>
                            <th class="py-3 px-3.5 w-52">Bidang Operasional</th>
                            <th class="py-3 px-3.5 text-center w-24">Jml BP</th>
                            <th class="py-3 px-3.5 text-right w-44">Realisasi (Rp)</th>
                            <th class="py-3 px-3.5 text-center w-36">Porsi Biaya</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @foreach($rekapCoa as $item)
                            @php
                                $porsi = $grandTotal > 0 ? round(($item['total'] / $grandTotal) * 100, 1) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-kp-blue-50 border border-kp-blue-200">
                                        {{ $item['kode'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $item['nama'] }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 font-medium">
                                    {{ $item['bidang'] }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center font-mono font-bold text-slate-800">
                                    {{ $item['count_bp'] }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                    {{ number_format($item['total'], 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <div class="w-16 bg-slate-100 rounded-full h-2 overflow-hidden">
                                            <div class="bg-kp-blue-600 h-2 rounded-full" style="width: {{ $porsi }}%"></div>
                                        </div>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $porsi }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono tabular-nums text-sm">
                        <tr class="font-bold text-slate-900">
                            <td colspan="3" class="py-3.5 px-3.5 text-center uppercase font-sans">
                                Total Realisasi Beban Keseluruhan
                            </td>
                            <td class="py-3.5 px-3.5 text-center">
                                {{ collect($rekapCoa)->sum('count_bp') }} BP
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                Rp {{ number_format($grandTotal, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5 text-center">
                                100%
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
