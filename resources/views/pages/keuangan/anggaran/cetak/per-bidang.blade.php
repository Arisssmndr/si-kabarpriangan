<x-app-layout>
    <div class="space-y-6">

        <!-- Top Header & Breadcrumb -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('keuangan.anggaran.cetak.hub') }}" class="w-9 h-9 rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition" title="Kembali ke Menu Cetak">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md bg-kp-blue-100 text-kp-blue-800 text-[10px] font-black uppercase tracking-wider">
                            CETAK #2 &bull; ANGGARAN.EXE
                        </span>
                        <span class="text-xs text-slate-400 font-medium">HU. KABAR PRIANGAN</span>
                    </div>
                    <h1 class="text-xl font-black text-slate-900 tracking-tight mt-0.5">
                        REALISASI ANGGARAN PER BIDANG PRIANGAN
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Rincian pengeluaran per transaksi BP untuk <strong>{{ $namaBidang }}</strong>
                    </p>
                </div>
            </div>

            <!-- Filter & Print Action -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <form method="GET" action="{{ route('keuangan.anggaran.cetak.per-bidang') }}" class="flex items-center gap-2 flex-wrap">
                    <select name="kode_bagian" onchange="this.form.submit()" class="h-9 text-xs rounded-xl border border-slate-200 bg-slate-50 px-3 font-semibold focus:ring-2 focus:ring-kp-blue-500">
                        @foreach($daftarBidang as $kode => $nama)
                            <option value="{{ $kode }}" {{ $kodeBagian === $kode ? 'selected' : '' }}>
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>

                    <input type="month" name="periode" value="{{ $periode }}" onchange="this.form.submit()" 
                           class="h-9 text-xs rounded-xl border border-slate-200 bg-slate-50 px-3 font-semibold focus:ring-2 focus:ring-kp-blue-500">
                    
                    <button type="submit" class="h-9 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition whitespace-nowrap">
                        Filter
                    </button>
                </form>

                <a href="{{ route('keuangan.anggaran.cetak.per-bidang', ['kode_bagian' => $kodeBagian, 'periode' => $periode, 'cetak' => 1]) }}" 
                   target="_blank"
                   class="h-9 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold inline-flex items-center gap-2 shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Lembar BP (Print / PDF)</span>
                </a>
            </div>
        </div>

        <!-- 4 Summary KPI Cards Bidang Ini -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Plafon RAB Bulan Ini</div>
                <div class="text-xl sm:text-2xl font-black text-slate-900 mt-1 font-mono">
                    Rp {{ number_format($plafon, 2, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                    
                    <span>Kode: {{ $kodeBagian }}</span>
                </div>
            </div>

            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs bg-kp-blue-50">
                <div class="text-[11px] font-bold text-kp-blue-700 uppercase tracking-wider">Total Realisasi Disetujui</div>
                <div class="text-xl sm:text-2xl font-black text-kp-blue-700 mt-1 font-mono">
                    Rp {{ number_format($totalRealisasi, 2, ',', '.') }}
                </div>
                <div class="text-[11px] text-kp-blue-600 mt-1 flex items-center gap-1">
                    
                    <span>{{ $bpList->count() }} Transaksi BP</span>
                </div>
            </div>

            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs bg-kp-blue-50">
                <div class="text-[11px] font-bold text-kp-blue-700 uppercase tracking-wider">Sudah Dicairkan Kasir</div>
                <div class="text-xl sm:text-2xl font-black text-kp-blue-700 mt-1 font-mono">
                    Rp {{ number_format($totalCair, 2, ',', '.') }}
                </div>
                <div class="text-[11px] text-kp-blue-600 mt-1 flex items-center gap-1">
                    
                    <span>{{ $bpList->where('status', 'dicairkan_kasir')->count() }} BP Terbayar</span>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Sisa Plafon Anggaran</div>
                <div class="text-xl sm:text-2xl font-black {{ $sisaPlafon >= 0 ? 'text-kp-blue-700' : 'text-slate-600' }} mt-1 font-mono">
                    Rp {{ number_format($sisaPlafon, 2, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                    
                    <span>{{ $plafon > 0 ? round(($totalRealisasi / $plafon) * 100, 1) : 0 }}% Terpakai</span>
                </div>
            </div>
        </div>

        <!-- Bagan Akun Perkiraan (COA) Bidang Ini Sesuai Format Kertas Kontinu Dot-Matrix -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
            <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 flex items-center justify-center font-mono font-bold text-xs">
                        {{ $kodeBagian }}
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold text-kp-blue-950 uppercase tracking-tight">
                            Bagan Akun Perkiraan (COA) &bull; Bidang {{ $namaBidangLengkap ?? $namaBidang }}
                        </h3>
                        <p class="text-xs text-slate-500">
                            Struktur perkiraan akuntansi standar DOS ANGGARAN.EXE &amp; form continuous cetak Priangan
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-mono font-bold px-2.5 py-1 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        {{ count($coaList) }} Akun COA
                    </span>
                    <a href="{{ route('keuangan.anggaran.cetak.per-bidang', ['kode_bagian' => $kodeBagian, 'periode' => $periode, 'cetak' => 1]) }}" 
                       target="_blank"
                       class="px-3.5 py-2 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold inline-flex items-center shadow-xs transition">
                        Cetak Format Dot-Matrix
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto max-h-[380px] overflow-y-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr class="border-b border-kp-blue-200 text-kp-blue-950 uppercase text-[10px] font-black tracking-wider">
                            <th class="py-2.5 px-4 w-48 font-mono">Kode Perkiraan</th>
                            <th class="py-2.5 px-4 font-mono">Perkiraan</th>
                            <th class="py-2.5 px-4 text-right w-36 font-mono">RAB</th>
                            <th class="py-2.5 px-4 text-right w-32 font-mono">Realisasi</th>
                            <th class="py-2.5 px-4 text-right w-36 font-mono">Sisa Rab</th>
                        </tr>
                    </thead>
                    <tbody  class="divide-y divide-slate-100 font-mono text-[11px] whitespace-nowrap">
                        @php $sumCoa = 0; @endphp
                        @foreach($coaList as $c)
                            @php 
                                $sumCoa += $c['alokasi']; 
                                $realisasiAkun = (float) $bpList->where('kode_perkiraan', $c['kode'])->sum('nominal_acc');
                            @endphp
                            <tr class="hover:bg-kp-blue-50 transition">
                                <td class="py-2 px-4 font-bold text-slate-800">{{ $c['kode'] }}</td>
                                <td class="py-2 px-4 text-slate-900 font-semibold">{{ $c['nama'] }}</td>
                                <td class="py-2 px-4 text-right font-bold text-slate-900">
                                    {{ $c['alokasi'] > 0 ? 'Rp ' . number_format($c['alokasi'], 2, ',', '.') : '-' }}
                                </td>
                                <td class="py-2 px-4 text-right font-bold text-kp-blue-700">
                                    {{ $realisasiAkun > 0 ? 'Rp ' . number_format($realisasiAkun, 2, ',', '.') : '-' }}
                                </td>
                                <td class="py-2 px-4 text-right font-bold {{ ($c['alokasi'] - $realisasiAkun) >= 0 ? 'text-slate-800' : 'text-slate-600' }}">
                                    {{ $c['alokasi'] > 0 ? 'Rp ' . number_format($c['alokasi'] - $realisasiAkun, 2, ',', '.') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-kp-blue-50 border-t-2 border-slate-300 font-mono font-black text-xs sticky bottom-0">
                        <tr>
                            <td colspan="2" class="py-2.5 px-4 uppercase text-kp-blue-950 font-black">
                                TOTAL ALOKASI PERKIRAAN BIDANG {{ $kodeBagian }}
                            </td>
                            <td class="py-2.5 px-4 text-right text-slate-900">
                                Rp {{ number_format($sumCoa, 2, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-4 text-right text-kp-blue-700">
                                Rp {{ number_format($totalRealisasi, 2, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-4 text-right {{ ($sumCoa - $totalRealisasi) >= 0 ? 'text-slate-900' : 'text-slate-600' }}">
                                Rp {{ number_format($sumCoa - $totalRealisasi, 2, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Tabel Rincian BP Bidang Ini -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
            <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-tight">
                        Rincian Dokumen Bukti Pengeluaran (BP)
                    </h3>
                    <p class="text-xs text-slate-500">
                        Bidang: <strong>{{ $namaBidang }}</strong> &bull; Periode: <strong>{{ \Carbon\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}</strong>
                    </p>
                </div>
                <a href="{{ route('keuangan.anggaran.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs transition whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>+ Tambah BP</span>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-600 uppercase text-[10px] font-black tracking-wider">
                            <th class="py-3 px-4 w-10 text-center">No</th>
                            <th class="py-3 px-4 w-28">Tanggal</th>
                            <th class="py-3 px-4 w-32">No BP / Reg</th>
                            <th class="py-3 px-4">Pemohon &amp; Keperluan Pengeluaran</th>
                            <th class="py-3 px-4 text-right w-28">Nominal ACC (Rp)</th>
                            <th class="py-3 px-4 text-center w-28">Status Kasir</th>
                            <th class="py-3 px-4 text-center w-24">Voucher</th>
                        </tr>
                    </thead>
                    <tbody  class="divide-y divide-slate-100 whitespace-nowrap">
                        @forelse($bpList as $idx => $bp)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 text-center font-mono text-slate-500">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-700">
                                    {{ \Carbon\Carbon::parse($bp->tanggal_pengajuan)->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-4 font-mono">
                                    <div class="font-black text-kp-blue-700">{{ $bp->no_bp }}</div>
                                    <div class="text-[10px] text-slate-400">Reg: {{ $bp->no_register_anggaran ?? '-' }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ $bp->pemohon }}</div>
                                    <div class="text-slate-500 text-[11px] line-clamp-2 mt-0.5">{{ $bp->keperluan }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono font-bold text-slate-900">
                                    {{ number_format($bp->nominal_acc ?? $bp->nominal_pengajuan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if($bp->status === 'dicairkan_kasir')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-kp-blue-100 text-kp-blue-800 text-[10px] font-bold">
                                            
                                            Cair Kasir
                                        </span>
                                    @elseif($bp->status === 'approved')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-kp-blue-100 text-kp-blue-800 text-[10px] font-bold">
                                            
                                            ACC Manajer
                                        </span>
                                    @elseif($bp->status === 'rejected')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 text-[10px] font-bold">
                                            Ditolak
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 text-[10px] font-bold">
                                            Pengajuan
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if(!empty($bp->pengajuan_anggaran_id))
                                        <a href="{{ route('keuangan.anggaran.voucher', $bp->pengajuan_anggaran_id) }}" 
                                           target="_blank"
                                           class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-kp-blue-100 hover:text-kp-blue-700 text-slate-700 font-bold text-[11px] transition inline-block">
                                            Cetak BP
                                        </a>
                                    @else
                                        <span class="text-[10px] text-slate-400 italic">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">
                                    Tidak ada transaksi BP pada bidang dan periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono text-xs">
                        <tr class="font-black text-slate-900">
                            <td colspan="4" class="py-3 px-4 text-center uppercase">
                                TOTAL REALISASI BIDANG INI
                            </td>
                            <td class="py-3 px-4 text-right text-kp-blue-700">
                                Rp {{ number_format($totalRealisasi, 2, ',', '.') }}
                            </td>
                            <td colspan="2" class="py-3 px-4 text-center text-slate-500 font-sans font-normal text-[11px]">
                                {{ $bpList->count() }} Dokumen BP
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
