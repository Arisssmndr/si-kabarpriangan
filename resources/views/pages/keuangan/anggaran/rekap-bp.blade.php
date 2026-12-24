<x-app-layout>
    <div class="space-y-6">

        <!-- Header Rekapitulasi BP Priangan -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('keuangan.anggaran.index') }}" class="w-9 h-9 rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition" title="Kembali ke Daftar Anggaran">
                    ←
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md bg-kp-blue-100 text-kp-blue-900 text-[10px] font-extrabold uppercase tracking-wider">
                            ANGGARAN.EXE &bull; CETAK
                        </span>
                        <span class="text-xs text-slate-400 font-medium">HU. KABAR PRIANGAN</span>
                    </div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight mt-0.5">
                        REKAP BUKTI PENGELUARAN (BP) PENERBITAN
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Laporan rekapitulasi realisasi anggaran terintegrasi Buku Kas Mutasi &amp; Register PR
                    </p>
                </div>
            </div>

            <!-- Tombol Aksi Cepat & Cetak -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <!-- Tombol Entry BP Baru (Aksen Kuning 10%) -->
                <a href="{{ route('keuangan.anggaran.create') }}" 
                   class="h-9 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white border border-slate-500 text-xs font-black inline-flex items-center shadow-xs transition cursor-pointer whitespace-nowrap">
                    <span>+ Entry BP Baru</span>
                </a>

                <!-- Tombol Cetak (Biru 30%) -->
                <a href="{{ route('keuangan.anggaran.rekap-bp', array_merge(request()->all(), ['cetak' => 1])) }}" 
                   target="_blank"
                   class="h-9 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold inline-flex items-center shadow-xs transition">
                    <span>Cetak Rekap (Print / PDF)</span>
                </a>
            </div>
        </div>

        <!-- 4 Summary KPI Cards (Aturan 60% Putih, 30% Biru, 10% Kuning) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Card 1: Putih 60% -->
            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Usulan Pengajuan</div>
                <div class="text-xl sm:text-2xl font-black text-slate-900 mt-1">
                    Rp {{ number_format($totalPengajuan, 2, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                    
                    <span>{{ $bpList->count() }} Dokumen BP Terbit</span>
                </div>
            </div>

            <!-- Card 2: Biru 30% -->
            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <div class="text-[11px] font-bold text-kp-blue-700 uppercase tracking-wider">Total Disetujui (ACC)</div>
                <div class="text-xl sm:text-2xl font-black text-kp-blue-700 mt-1">
                    Rp {{ number_format($totalAcc, 2, ',', '.') }}
                </div>
                <div class="text-[11px] text-kp-blue-700 mt-1 flex items-center gap-1">
                    
                    <span>Register PR Terbit</span>
                </div>
            </div>

            <!-- Card 3: Biru 30% -->
            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs bg-kp-blue-50">
                <div class="text-[11px] font-bold text-kp-blue-700 uppercase tracking-wider">Realisasi Kas (Cair)</div>
                <div class="text-xl sm:text-2xl font-black text-kp-blue-600 mt-1">
                    Rp {{ number_format($totalCair, 2, ',', '.') }}
                </div>
                <div class="text-[11px] text-kp-blue-700 mt-1 flex items-center gap-1">
                    
                    <span>{{ $bpList->where('status', 'dicairkan_kasir')->count() }} BP Diterbitkan BKK Kasir</span>
                </div>
            </div>

            <!-- Card 4: Aksen Kuning 10% (Antrean / Pending) -->
            <div class="bg-white border border-slate-300 rounded-2xl p-4 sm:p-5 shadow-xs bg-slate-50">
                <div class="text-[11px] font-bold text-slate-800 uppercase tracking-wider">Belum Cair / Antrean</div>
                <div class="text-xl sm:text-2xl font-black text-slate-600 mt-1">
                    Rp {{ number_format($totalPending, 2, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-800 mt-1 flex items-center gap-1">
                    
                    <span>{{ $bpList->where('status', '!=', 'dicairkan_kasir')->count() }} BP Siap / Menunggu</span>
                </div>
            </div>
        </div>

        <!-- Filter Bar Interaktif -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('keuangan.anggaran.rekap-bp') }}" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-700">Mode Periode:</span>
                        <div class="inline-flex rounded-lg p-0.5 bg-slate-100 border border-slate-200 text-xs">
                            <label class="px-3 py-1 rounded-md font-semibold cursor-pointer transition {{ $mode === 'bulan' ? 'bg-white text-kp-blue-700 shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                                <input type="radio" name="mode" value="bulan" onchange="this.form.submit()" class="hidden" {{ $mode === 'bulan' ? 'checked' : '' }}>
                                Per Bulan
                            </label>
                            <label class="px-3 py-1 rounded-md font-semibold cursor-pointer transition {{ $mode === 'tanggal' ? 'bg-white text-kp-blue-700 shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                                <input type="radio" name="mode" value="tanggal" onchange="this.form.submit()" class="hidden" {{ $mode === 'tanggal' ? 'checked' : '' }}>
                                Rentang Tanggal
                            </label>
                        </div>
                    </div>

                    <div class="text-xs font-semibold text-kp-blue-900 bg-kp-blue-50 px-3 py-1 rounded-lg border border-kp-blue-200">
                        Periode Aktif: <strong>{{ $periodeJudul }}</strong>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @if($mode === 'bulan')
                        <div class="sm:col-span-5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Bulan</label>
                            <select name="bulan" class="w-full text-xs rounded-xl border-slate-300 focus:border-kp-blue-500 focus:ring-kp-blue-500 font-semibold text-slate-800">
                                @for($m = 1; $m <= 12; $m++)
                                    @php $val = str_pad($m, 2, '0', STR_PAD_LEFT); @endphp
                                    <option value="{{ $val }}" {{ (int)$bulan === $m ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::createFromDate(null, $m, 1)->translatedFormat('F') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Tahun</label>
                            <select name="tahun" class="w-full text-xs rounded-xl border-slate-300 focus:border-kp-blue-500 focus:ring-kp-blue-500 font-semibold text-slate-800">
                                @for($y = date('Y') - 2; $y <= date('Y') + 1; $y++)
                                    <option value="{{ $y }}" {{ (int)$tahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    @else
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Dari Tanggal</label>
                            <input type="date" name="dari_tanggal" value="{{ $dariTanggal }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-kp-blue-500 focus:ring-kp-blue-500 font-semibold text-slate-800">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Sampai Tanggal</label>
                            <input type="date" name="sampai_tanggal" value="{{ $sampaiTanggal }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-kp-blue-500 focus:ring-kp-blue-500 font-semibold text-slate-800">
                        </div>
                    @endif

                    <div class="sm:col-span-3 flex items-center gap-2">
                        <button type="submit" class="flex-1 h-9 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold flex items-center justify-center shadow-xs transition cursor-pointer whitespace-nowrap">
                            <span>Terapkan</span>
                        </button>
                        <a href="{{ route('keuangan.anggaran.rekap-bp') }}" class="h-9 px-3 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-600 text-xs font-bold flex items-center justify-center transition whitespace-nowrap" title="Reset Filter">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabel Rekapitulasi BP Priangan -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">
                        Daftar Transaksi Rekap BP Priangan
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Menampilkan {{ $bpList->count() }} data pengeluaran bukti anggaran
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-slate-500 font-mono">Format DOS ANGGARAN.EXE</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. BP</th>
                            <th class="py-3 px-3.5">No. Register PR</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Kode Bidang</th>
                            <th class="py-3 px-3.5">Bidang / Divisi</th>
                            <th class="py-3 px-3.5">Kode COA</th>
                            <th class="py-3 px-3.5">Nama Perkiraan</th>
                            <th class="py-3 px-3.5">Pemohon</th>
                            <th class="py-3 px-3.5">Keperluan</th>
                            <th class="py-3 px-3.5 text-right">Pengajuan (Rp)</th>
                            <th class="py-3 px-3.5 text-right">ACC / Cair (Rp)</th>
                            <th class="py-3 px-3.5">No. BKK</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center w-20">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($bpList as $idx => $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-mono">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    {{ $item->no_bp }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $item->no_register_anggaran ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $item->kode_bagian ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $item->divisi }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $item->kode_perkiraan ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 max-w-[180px] truncate" title="{{ $item->nama_perkiraan ?? '-' }}">
                                    {{ $item->nama_perkiraan ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $item->pemohon }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 max-w-[220px] truncate" title="{{ $item->keperluan }}">
                                    {{ $item->keperluan }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono text-slate-700">
                                    {{ number_format($item->nominal_pengajuan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-900">
                                    {{ number_format($item->nominal_acc ?? $item->nominal_pengajuan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-kp-blue-700">
                                    {{ $item->kasKeluar?->no_bkk ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($item->status === 'dicairkan_kasir')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-medium text-xs">
                                            Cair di Kasir
                                        </span>
                                    @elseif($item->status === 'approved')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-medium text-xs">
                                            Disetujui (ACC)
                                        </span>
                                    @elseif($item->status === 'rejected')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-500 border border-slate-200 font-medium text-xs">
                                            Ditolak
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-300 font-medium text-xs">
                                            Menunggu ACC
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($item->pengajuan_anggaran_id)
                                        <a href="{{ route('keuangan.anggaran.voucher', $item->pengajuan_anggaran_id) }}" 
                                           target="_blank" 
                                           class="inline-flex items-center px-2 py-1 rounded-lg bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-700 border border-kp-blue-200 text-[11px] font-bold transition shadow-2xs"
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
                                <td colspan="10" class="py-12 text-center text-slate-400">
                                    <p class="font-bold text-slate-600">Tidak ada data bukti pengeluaran (BP) pada periode ini.</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Silakan pilih periode lain atau masukkan pengajuan BP baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($bpList->count() > 0)
                        <tfoot>
                            <tr class="bg-slate-50 border-t-2 border-slate-300 font-mono font-bold text-slate-900 text-xs">
                                <td colspan="6" class="py-3 px-3.5 text-right uppercase tracking-wider font-sans">
                                    TOTAL KESELURUHAN ({{ $bpList->count() }} Transaksi):
                                </td>
                                <td class="py-3 px-3.5 text-right font-black text-slate-800">
                                    {{ number_format($totalPengajuan, 2, ',', '.') }}
                                </td>
                                <td class="py-3 px-3.5 text-right font-black text-kp-blue-700">
                                    {{ number_format($totalAcc, 2, ',', '.') }}
                                </td>
                                <td colspan="2" class="py-3 px-3.5 text-center text-[11px] font-sans text-kp-blue-700 font-bold">
                                    Cair: Rp {{ number_format($totalCair, 2, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
