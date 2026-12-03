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
                            Rekap BP Priangan Per Bulan
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            CETAK #4 &bull; ANGGARAN.EXE
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Arsip komprehensif buku pengeluaran kas {{ $periodeJudul }}.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <form method="GET" action="{{ route('keuangan.anggaran.cetak.bp-bulan') }}" class="flex items-center gap-2 flex-wrap">
                    <select name="bulan" onchange="this.form.submit()" class="h-10 px-3 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 font-semibold focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ (int)$bulan === $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}
                            </option>
                        @endfor
                    </select>

                    <select name="tahun" onchange="this.form.submit()" class="h-10 px-3 text-sm font-mono font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                        @for($y = date('Y') - 2; $y <= date('Y') + 1; $y++)
                            <option value="{{ $y }}" {{ (int)$tahun === $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endfor
                    </select>

                    <button type="submit" class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-sm font-semibold transition cursor-pointer">
                        Filter
                    </button>
                </form>

                <a href="{{ route('keuangan.anggaran.cetak.bp-bulan', ['bulan' => $bulan, 'tahun' => $tahun, 'cetak' => 1]) }}"
                   target="_blank"
                   class="h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 shadow-xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Rekap Bulanan (Print / PDF)</span>
                </a>
            </div>
        </div>

        <!-- 2. 4 Summary KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Usulan Pengajuan</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalPengajuan, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ $bpList->count() }} Dokumen Terbit</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Disetujui (ACC)</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalAcc, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">Nominal Disahkan</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Realisasi Kas (Cair)</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalCair, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ $bpList->where('status', 'dicairkan_kasir')->count() }} BP Diterbitkan BKK Kasir</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Belum Cair / Antrean</span>
                <div class="text-2xl font-bold text-amber-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalPending, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ $bpList->where('status', '!=', 'dicairkan_kasir')->count() }} BP Menunggu Kasir</span>
            </div>
        </div>

        <!-- 3. Tabel Rekapitulasi BP Per Bulan -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Daftar Bukti Pengeluaran (BP) Terbit {{ $periodeJudul }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Total <strong>{{ $bpList->count() }} transaksi BP</strong> tercatat
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5 w-32">Tanggal</th>
                            <th class="py-3 px-3.5 w-40">No BP / Reg</th>
                            <th class="py-3 px-3.5 w-40">Bidang</th>
                            <th class="py-3 px-3.5">Pemohon &amp; Keperluan</th>
                            <th class="py-3 px-3.5 text-right w-36">Nominal ACC</th>
                            <th class="py-3 px-3.5 text-center w-32">Status</th>
                            <th class="py-3 px-3.5 text-center w-28">Voucher</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($bpList as $idx => $bp)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center font-mono text-slate-500">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($bp->tanggal_pengajuan)->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono whitespace-nowrap">
                                    <div class="font-bold text-kp-blue-700">{{ $bp->no_bp }}</div>
                                    <div class="text-xs text-slate-500">Reg: {{ $bp->no_register_anggaran ?? '-' }}</div>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-800 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-xs">
                                        {{ $bp->kode_bagian ?? '03' }} - {{ ucfirst($bp->divisi ?? 'Umum') }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <div class="font-semibold text-slate-900">{{ $bp->pemohon }}</div>
                                    <div class="text-slate-600 text-xs line-clamp-1 mt-0.5">{{ $bp->keperluan }}</div>
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900 whitespace-nowrap">
                                    {{ number_format($bp->nominal_acc ?? $bp->nominal_pengajuan, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    @if($bp->status === 'dicairkan_kasir')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 text-xs font-semibold">
                                            Cair Kasir
                                        </span>
                                    @elseif($bp->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 text-xs font-semibold">
                                            ACC
                                        </span>
                                    @elseif($bp->status === 'rejected')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold">
                                            Ditolak
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold">
                                            Pengajuan
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    <a href="{{ route('keuangan.anggaran.voucher', $bp->pengajuan_anggaran_id ?? $bp->id) }}"
                                       target="_blank"
                                       class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-xs transition inline-block shadow-2xs">
                                        Cetak BP
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    Tidak ada dokumen BP pada bulan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono tabular-nums text-sm">
                        <tr class="font-bold text-slate-900">
                            <td colspan="5" class="py-3.5 px-3.5 text-center uppercase font-sans">
                                Total Rekap {{ $periodeJudul }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                Rp {{ number_format($totalAcc, 0, ',', '.') }}
                            </td>
                            <td colspan="2" class="py-3.5 px-3.5 text-center text-slate-600 font-sans font-normal text-xs sm:text-sm">
                                {{ $bpList->count() }} Dokumen BP
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
