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
                            Rekap Realisasi Anggaran Per Tahun (12 Bulan)
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            CETAK #7 &bull; ANGGARAN.EXE
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Matriks realisasi per bidang dari Januari s.d. Desember Tahun {{ $tahun }}.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <form method="GET" action="{{ route('keuangan.anggaran.cetak.tahunan') }}" class="flex items-center gap-2">
                    <select name="tahun" onchange="this.form.submit()" class="h-10 px-3 text-sm font-mono font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                        @for($y = date('Y') - 3; $y <= date('Y') + 1; $y++)
                            <option value="{{ $y }}" {{ (int)$tahun === $y ? 'selected' : '' }}>
                                Tahun {{ $y }}
                            </option>
                        @endfor
                    </select>
                    <button type="submit" class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-sm font-semibold transition cursor-pointer">
                        Filter
                    </button>
                </form>

                <a href="{{ route('keuangan.anggaran.cetak.tahunan', ['tahun' => $tahun, 'cetak' => 1]) }}"
                   target="_blank"
                   class="h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 shadow-xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Matriks Tahunan (Print / PDF)</span>
                </a>
            </div>
        </div>

        <!-- 2. Banner Grand Total Tahun -->
        <div class="bg-[#0E527B] text-white rounded-xl p-5 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs uppercase tracking-wider text-sky-200 font-semibold block">
                    Grand Total Realisasi Anggaran Tahun {{ $tahun }}
                </span>
                <div class="text-2xl sm:text-3xl font-bold mt-1 font-mono tabular-nums">
                    Rp {{ number_format($grandTotalTahun, 0, ',', '.') }}
                </div>
                <p class="text-sky-100 text-xs sm:text-sm mt-1">
                    Akumulasi realisasi {{ count($matriks) }} bidang kerja operasional HU. Kabar Priangan selama 12 bulan
                </p>
            </div>
            <div class="px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-left sm:text-right shrink-0">
                <span class="text-xs text-sky-200 block uppercase font-semibold">Rata-Rata Realisasi / Bulan</span>
                <span class="text-base font-bold font-mono tabular-nums">
                    Rp {{ number_format($grandTotalTahun / 12, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- 3. Tabel Matriks 12 Bulan Cross-Tab -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Matriks Realisasi 12 Bulan (Januari - Desember {{ $tahun }})
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Dalam satuan Rupiah (Rp)</p>
                </div>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3 w-12 text-center sticky left-0 z-10" style="background-color: #0A72AC !important;">Kd</th>
                            <th class="py-3 px-3 min-w-[160px] sticky left-12 z-10" style="background-color: #0A72AC !important;">Nama Bidang</th>
                            @for($b = 1; $b <= 12; $b++)
                                <th class="py-3 px-2.5 text-right min-w-[90px]">
                                    {{ \Carbon\Carbon::create(2026, $b, 1)->translatedFormat('M') }}
                                </th>
                            @endfor
                            <th class="py-3 px-3.5 text-right min-w-[130px]">
                                Total Tahun
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap font-mono tabular-nums text-slate-700">
                        @foreach($matriks as $row)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-3 text-center font-bold text-kp-blue-700 sticky left-0 bg-white">
                                    {{ $row['kode'] }}
                                </td>
                                <td class="py-3 px-3 font-sans font-bold text-slate-900 sticky left-12 bg-white truncate">
                                    {{ $row['nama'] }}
                                </td>
                                @for($b = 1; $b <= 12; $b++)
                                    <td class="py-3 px-2.5 text-right {{ $row['bulan'][$b] > 0 ? 'text-slate-900 font-semibold' : 'text-slate-300' }}">
                                        {{ $row['bulan'][$b] > 0 ? number_format($row['bulan'][$b], 0, ',', '.') : '-' }}
                                    </td>
                                @endfor
                                <td class="py-3 px-3.5 text-right font-bold text-kp-blue-700 bg-kp-blue-50/50">
                                    {{ number_format($row['total'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono tabular-nums text-sm">
                        <tr class="font-bold text-slate-900">
                            <td colspan="2" class="py-3.5 px-3 uppercase text-center tracking-wider sticky left-0 bg-slate-50 z-10 font-sans">
                                Total Bulanan
                            </td>
                            @for($b = 1; $b <= 12; $b++)
                                <td class="py-3.5 px-2.5 text-right {{ $totalPerBulan[$b] > 0 ? 'text-kp-blue-700' : 'text-slate-400' }}">
                                    {{ $totalPerBulan[$b] > 0 ? number_format($totalPerBulan[$b], 0, ',', '.') : '-' }}
                                </td>
                            @endfor
                            <td class="py-3.5 px-3.5 text-right text-kp-blue-700 bg-kp-blue-50 font-bold">
                                Rp {{ number_format($grandTotalTahun, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
