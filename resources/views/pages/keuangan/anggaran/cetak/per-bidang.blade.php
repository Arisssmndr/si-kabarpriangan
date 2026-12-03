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
                            Realisasi Anggaran Per Bidang Priangan
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            CETAK #2 &bull; ANGGARAN.EXE
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Rincian pengeluaran per transaksi BP untuk <strong>{{ $namaBidang }}</strong>.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <form method="GET" action="{{ route('keuangan.anggaran.cetak.per-bidang') }}" class="flex items-center gap-2 flex-wrap">
                    <select name="kode_bagian" onchange="this.form.submit()" class="h-10 px-3 text-sm rounded-xl border border-slate-300 bg-white text-slate-900 font-semibold focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                        @foreach($daftarBidang as $kode => $nama)
                            <option value="{{ $kode }}" {{ $kodeBagian === $kode ? 'selected' : '' }}>
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>

                    <input type="month" name="periode" value="{{ $periode }}" onchange="this.form.submit()"
                           class="h-10 px-3 text-sm font-mono font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">

                    <button type="submit" class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-sm font-semibold transition cursor-pointer">
                        Filter
                    </button>
                </form>

                <a href="{{ route('keuangan.anggaran.cetak.per-bidang', ['kode_bagian' => $kodeBagian, 'periode' => $periode, 'cetak' => 1]) }}"
                   target="_blank"
                   class="h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 shadow-xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Lembar BP (Print / PDF)</span>
                </a>
            </div>
        </div>

        <!-- 2. 4 Summary KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Plafon RAB Bulan Ini</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($plafon, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">Kode Bagian: {{ $kodeBagian }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Realisasi Disetujui</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ $bpList->count() }} Transaksi BP</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sudah Dicairkan Kasir</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalCair, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ $bpList->where('status', 'dicairkan_kasir')->count() }} BP Terbayar</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sisa Plafon Anggaran</span>
                <div class="text-2xl font-bold {{ $sisaPlafon >= 0 ? 'text-kp-blue-700' : 'text-rose-600' }} mt-1 font-mono tabular-nums">
                    Rp {{ number_format($sisaPlafon, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ $plafon > 0 ? round(($totalRealisasi / $plafon) * 100, 1) : 0 }}% Terpakai</span>
            </div>
        </div>

        <!-- 3. Bagan Akun Perkiraan (COA) Bidang Ini -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 flex items-center justify-center font-mono font-bold text-sm shrink-0">
                        {{ $kodeBagian }}
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Bagan Akun Perkiraan (COA) &bull; Bidang {{ $namaBidangLengkap ?? $namaBidang }}
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Struktur perkiraan akuntansi standar DOS ANGGARAN.EXE &amp; form continuous cetak Priangan
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="text-xs font-mono font-bold px-2.5 py-1.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        {{ count($coaList) }} Akun COA
                    </span>
                    <a href="{{ route('keuangan.anggaran.cetak.per-bidang', ['kode_bagian' => $kodeBagian, 'periode' => $periode, 'cetak' => 1]) }}"
                       target="_blank"
                       class="h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold inline-flex items-center shadow-xs transition">
                        Cetak Format Dot-Matrix
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead class="sticky top-0 z-10">
                        <tr>
                            <th class="py-3 px-3.5 w-52">Kode Perkiraan</th>
                            <th class="py-3 px-3.5">Perkiraan</th>
                            <th class="py-3 px-3.5 text-right w-40">RAB</th>
                            <th class="py-3 px-3.5 text-right w-40">Realisasi</th>
                            <th class="py-3 px-3.5 text-right w-40">Sisa RAB</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @php $sumCoa = 0; @endphp
                        @foreach($coaList as $c)
                            @php
                                $sumCoa += $c['alokasi'];
                                $realisasiAkun = (float) $bpList->where('kode_perkiraan', $c['kode'])->sum('nominal_acc');
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-3.5 font-mono font-bold text-kp-blue-700">{{ $c['kode'] }}</td>
                                <td class="py-3 px-3.5 text-slate-900 font-semibold">{{ $c['nama'] }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                    {{ $c['alokasi'] > 0 ? 'Rp ' . number_format($c['alokasi'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                    {{ $realisasiAkun > 0 ? 'Rp ' . number_format($realisasiAkun, 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold {{ ($c['alokasi'] - $realisasiAkun) >= 0 ? 'text-slate-900' : 'text-rose-600' }}">
                                    {{ $c['alokasi'] > 0 ? 'Rp ' . number_format($c['alokasi'] - $realisasiAkun, 0, ',', '.') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono tabular-nums font-bold text-sm sticky bottom-0">
                        <tr>
                            <td colspan="2" class="py-3.5 px-3.5 uppercase text-slate-900 font-sans">
                                Total Alokasi Perkiraan Bidang {{ $kodeBagian }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-slate-900">
                                Rp {{ number_format($sumCoa, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right {{ ($sumCoa - $totalRealisasi) >= 0 ? 'text-slate-900' : 'text-rose-600' }}">
                                Rp {{ number_format($sumCoa - $totalRealisasi, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- 4. Tabel Rincian BP Bidang Ini -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Rincian Dokumen Bukti Pengeluaran (BP)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Bidang: <strong>{{ $namaBidang }}</strong> &bull; Periode: <strong>{{ \Carbon\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}</strong>
                    </p>
                </div>
                <a href="{{ route('keuangan.anggaran.create') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition">
                    <span>+ Tambah BP</span>
                </a>
            </div>

            <div class="overflow-x-auto min-h-[260px]">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5 w-32">Tanggal</th>
                            <th class="py-3 px-3.5 w-40">No BP / Reg</th>
                            <th class="py-3 px-3.5">Pemohon &amp; Keperluan Pengeluaran</th>
                            <th class="py-3 px-3.5 text-right w-36">Nominal ACC (Rp)</th>
                            <th class="py-3 px-3.5 text-center w-32">Status Kasir</th>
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
                                <td class="py-3.5 px-3.5">
                                    <div class="font-semibold text-slate-900">{{ $bp->pemohon }}</div>
                                    <div class="text-slate-600 text-xs line-clamp-2 mt-0.5">{{ $bp->keperluan }}</div>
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
                                            ACC Manajer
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
                                <td colspan="7" class="py-12 text-center text-slate-500">
                                    Tidak ada transaksi BP pada bidang dan periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono tabular-nums text-sm">
                        <tr class="font-bold text-slate-900">
                            <td colspan="4" class="py-3.5 px-3.5 text-center uppercase font-sans">
                                Total Realisasi Bidang Ini
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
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
