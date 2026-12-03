<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="{{ route('keuangan.anggaran.index') }}"
                   class="w-10 h-10 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-700 transition font-bold text-sm shrink-0"
                   title="Kembali ke Daftar Anggaran">
                    ←
                </a>
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0 hidden sm:block"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Rekap Bukti Pengeluaran (BP) Penerbitan
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            ANGGARAN.EXE &bull; CETAK
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Laporan rekapitulasi realisasi anggaran terintegrasi Buku Kas Mutasi &amp; Register PR.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('keuangan.anggaran.create') }}"
                   class="inline-flex items-center h-10 px-4 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold shadow-2xs transition cursor-pointer whitespace-nowrap">
                    <span>+ Entry BP Baru</span>
                </a>

                <a href="{{ route('keuangan.anggaran.rekap-bp', array_merge(request()->all(), ['cetak' => 1])) }}"
                   target="_blank"
                   class="inline-flex items-center h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs transition whitespace-nowrap">
                    <span>Cetak Rekap (Print / PDF)</span>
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
                <span class="text-xs text-slate-500 mt-1 block">{{ $bpList->count() }} Dokumen BP Terbit</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Disetujui (ACC)</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalAcc, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">Register PR Terbit</span>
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
                <span class="text-xs text-slate-500 mt-1 block">{{ $bpList->where('status', '!=', 'dicairkan_kasir')->count() }} BP Siap / Menunggu</span>
            </div>
        </div>

        <!-- 3. Filter Bar Interaktif -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('keuangan.anggaran.rekap-bp') }}" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xs sm:text-sm font-semibold text-slate-700">Mode Periode:</span>
                        <div class="inline-flex rounded-xl p-1 bg-slate-100 border border-slate-200 text-xs sm:text-sm">
                            <label class="px-3 py-1 rounded-lg font-semibold cursor-pointer transition {{ $mode === 'bulan' ? 'bg-kp-blue-600 text-white shadow-2xs' : 'text-slate-700 hover:text-slate-900' }}">
                                <input type="radio" name="mode" value="bulan" onchange="this.form.submit()" class="hidden" {{ $mode === 'bulan' ? 'checked' : '' }}>
                                Per Bulan
                            </label>
                            <label class="px-3 py-1 rounded-lg font-semibold cursor-pointer transition {{ $mode === 'tanggal' ? 'bg-kp-blue-600 text-white shadow-2xs' : 'text-slate-700 hover:text-slate-900' }}">
                                <input type="radio" name="mode" value="tanggal" onchange="this.form.submit()" class="hidden" {{ $mode === 'tanggal' ? 'checked' : '' }}>
                                Rentang Tanggal
                            </label>
                        </div>
                    </div>

                    <div class="text-xs sm:text-sm font-semibold text-kp-blue-700 bg-kp-blue-50 px-3 py-1 rounded-lg border border-kp-blue-200">
                        Periode Aktif: <strong>{{ $periodeJudul }}</strong>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @if($mode === 'bulan')
                        <div class="sm:col-span-5">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bulan</label>
                            <select name="bulan" class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                @for($m = 1; $m <= 12; $m++)
                                    @php $val = str_pad($m, 2, '0', STR_PAD_LEFT); @endphp
                                    <option value="{{ $val }}" {{ (int)$bulan === $m ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::createFromDate(null, $m, 1)->translatedFormat('F') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tahun</label>
                            <select name="tahun" class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                @for($y = date('Y') - 2; $y <= date('Y') + 1; $y++)
                                    <option value="{{ $y }}" {{ (int)$tahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    @else
                        <div class="sm:col-span-4">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Dari Tanggal</label>
                            <input type="date" name="dari_tanggal" value="{{ $dariTanggal }}" class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Sampai Tanggal</label>
                            <input type="date" name="sampai_tanggal" value="{{ $sampaiTanggal }}" class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                        </div>
                    @endif

                    <div class="sm:col-span-3 flex items-center gap-2">
                        <button type="submit" class="flex-1 h-11 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold flex items-center justify-center shadow-xs transition cursor-pointer">
                            <span>Terapkan</span>
                        </button>
                        <a href="{{ route('keuangan.anggaran.rekap-bp') }}" class="h-11 px-4 rounded-xl border border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold flex items-center justify-center transition">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- 4. Tabel Rekapitulasi BP Priangan -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="p-4 sm:px-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-2 flex-wrap">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Daftar Transaksi Rekap BP Priangan
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Menampilkan {{ $bpList->count() }} data pengeluaran bukti anggaran
                    </p>
                </div>
                <span class="text-xs text-slate-500 font-mono">Format DOS ANGGARAN.EXE</span>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No BP &amp; Register PR</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Bidang / Divisi</th>
                            <th class="py-3 px-3.5">Perkiraan (COA)</th>
                            <th class="py-3 px-3.5">Pemohon &amp; Keperluan</th>
                            <th class="py-3 px-3.5 text-right">Pengajuan (Rp)</th>
                            <th class="py-3 px-3.5 text-right">ACC / Cair (Rp)</th>
                            <th class="py-3 px-3.5 text-center">Status &amp; BKK</th>
                            <th class="py-3 px-3.5 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($bpList as $idx => $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-mono">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono whitespace-nowrap">
                                    <div class="font-bold text-kp-blue-700">{{ $item->no_bp }}</div>
                                    @if($item->no_register_anggaran)
                                        <span class="text-xs text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2 py-0.5 rounded-md inline-block mt-1">
                                            Reg: {{ $item->no_register_anggaran }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">Belum ACC</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 font-semibold text-slate-900">
                                        <span class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded-md font-mono text-xs border border-slate-200">
                                            {{ $item->kode_bagian ?? '-' }}
                                        </span>
                                        <span>{{ $item->divisi }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    @if($item->kode_perkiraan)
                                        <div class="font-mono text-sm font-bold text-slate-900">{{ $item->kode_perkiraan }}</div>
                                        <div class="text-xs text-slate-500 truncate max-w-[180px]">{{ $item->nama_perkiraan ?? '-' }}</div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 max-w-xs">
                                    <div class="font-semibold text-slate-900">{{ $item->pemohon }}</div>
                                    <div class="text-xs text-slate-500 line-clamp-2 mt-0.5">
                                        {{ $item->keperluan }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-700 whitespace-nowrap">
                                    {{ number_format($item->nominal_pengajuan, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900 whitespace-nowrap">
                                    {{ number_format($item->nominal_acc ?? $item->nominal_pengajuan, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    @if($item->status === 'dicairkan_kasir')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold text-xs">
                                            Cair di Kasir
                                        </span>
                                        @if($item->kasKeluar)
                                            <div class="text-xs font-mono text-kp-blue-700 mt-1 font-bold">
                                                BKK: {{ $item->kasKeluar->no_bkk }}
                                            </div>
                                        @endif
                                    @elseif($item->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold text-xs">
                                            Disetujui (ACC)
                                        </span>
                                    @elseif($item->status === 'rejected')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-semibold text-xs">
                                            Ditolak
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 font-semibold text-xs">
                                            Menunggu ACC
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    @if($item->pengajuan_anggaran_id)
                                        <a href="{{ route('keuangan.anggaran.voucher', $item->pengajuan_anggaran_id) }}"
                                           target="_blank"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold transition shadow-2xs"
                                           title="Cetak Bukti Voucher Kas Keluar">
                                            <span>Voucher</span>
                                        </a>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center text-slate-500">
                                    <p class="font-semibold text-slate-700">Tidak ada data bukti pengeluaran (BP) pada periode ini.</p>
                                    <p class="text-xs text-slate-500 mt-1">Silakan pilih periode lain atau masukkan pengajuan BP baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($bpList->count() > 0)
                        <tfoot>
                            <tr class="bg-slate-50 border-t-2 border-slate-300 font-mono tabular-nums font-bold text-slate-900 text-sm">
                                <td colspan="6" class="py-3.5 px-3.5 text-right uppercase tracking-wider font-sans">
                                    Total Keseluruhan ({{ $bpList->count() }} Transaksi):
                                </td>
                                <td class="py-3.5 px-3.5 text-right text-slate-900">
                                    {{ number_format($totalPengajuan, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                    {{ number_format($totalAcc, 0, ',', '.') }}
                                </td>
                                <td colspan="2" class="py-3.5 px-3.5 text-center text-xs sm:text-sm font-sans text-kp-blue-700 font-bold">
                                    Cair: Rp {{ number_format($totalCair, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
