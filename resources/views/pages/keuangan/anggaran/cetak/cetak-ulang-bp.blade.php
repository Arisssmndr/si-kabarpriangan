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
                            Cetak Ulang BP Per Tanggal
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            CETAK #6 &bull; ANGGARAN.EXE
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Pencarian cepat dan pencetakan ulang fisik lembar Bukti Pengeluaran (BP) dan Voucher Kasir.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <form method="GET" action="{{ route('keuangan.anggaran.cetak.cetak-ulang-bp') }}" class="flex items-center gap-2">
                    <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()"
                           class="h-10 px-3 text-sm font-mono font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-sm font-semibold transition cursor-pointer">
                        Cari Tanggal
                    </button>
                </form>

                <a href="{{ route('keuangan.anggaran.cetak.bp-tanggal', ['dari_tanggal' => $tanggal, 'sampai_tanggal' => $tanggal, 'cetak' => 1]) }}"
                   target="_blank"
                   class="h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 shadow-xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Lembar Rekap Hari Ini</span>
                </a>
            </div>
        </div>

        <!-- 2. Banner Info Tanggal Terpilih -->
        <div class="bg-kp-blue-50 border border-kp-blue-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-kp-blue-600 text-white flex items-center justify-center font-bold shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Tanggal: {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}
                    </h2>
                    <p class="text-xs sm:text-sm text-kp-blue-800 mt-0.5">
                        Ditemukan <strong>{{ $bpList->count() }} dokumen BP</strong> diterbitkan pada tanggal ini. Klik tombol voucher untuk mencetak ulang fisik BP.
                    </p>
                </div>
            </div>
            <div class="text-left sm:text-right shrink-0">
                <span class="text-xs font-semibold text-slate-500 uppercase block">Total Nominal ACC</span>
                <span class="text-lg font-bold text-kp-blue-700 font-mono tabular-nums">
                    Rp {{ number_format($bpList->sum('nominal_acc'), 0, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- 3. Tabel Daftar BP yang Siap Dicetak Ulang -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Dokumen Bukti Pengeluaran (BP)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih dokumen yang ingin dicetak ulang vouchernya</p>
                </div>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5 w-40">Nomor BP</th>
                            <th class="py-3 px-3.5 w-36">No. Register</th>
                            <th class="py-3 px-3.5 w-40">Bidang</th>
                            <th class="py-3 px-3.5">Pemohon &amp; Keperluan Pengeluaran</th>
                            <th class="py-3 px-3.5 text-right w-36">Nominal ACC</th>
                            <th class="py-3 px-3.5 text-center w-32">Status</th>
                            <th class="py-3 px-3.5 text-center w-40">Aksi Cetak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($bpList as $idx => $bp)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center font-mono text-slate-500">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700 whitespace-nowrap">
                                    {{ $bp->no_bp }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600 whitespace-nowrap">
                                    {{ $bp->no_register_anggaran ?? '-' }}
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
                                    Rp {{ number_format($bp->nominal_acc ?? $bp->nominal_pengajuan, 0, ',', '.') }}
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
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs shadow-2xs transition">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak Voucher</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center">
                                    <div class="flex flex-col items-center justify-center text-slate-500">
                                        <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <p class="font-semibold text-slate-700 text-sm">Tidak ada BP yang diterbitkan pada tanggal {{ $tanggal }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5">Silakan pilih tanggal lain pada filter di atas</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
