<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman (Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Neraca Lajur (10 Kolom)
                        </h1>
                        @php $isTbBalanced = abs($totalDebet - $totalKredit) < 0.01; @endphp
                        <span class="px-2 py-0.5 text-xs font-semibold rounded-md {{ $isTbBalanced ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                            {{ $isTbBalanced ? 'Balanced' : 'Selisih / Terfilter' }}
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Kertas kerja penyusunan laporan keuangan dan verifikasi keseimbangan saldo.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('accounting.gl.neraca-lajur.cetak', array_filter(['periode' => $periode, 'q' => $q ?? null, 'kepala' => ($kepala ?? 'all') !== 'all' ? $kepala : null, 'hide_zero' => !empty($sembunyikanNol) ? 1 : null])) }}" target="_blank" 
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Lembar Kerja</span>
                </a>
            </div>
        </div>

        <!-- 2. KPI / Metrics Ribbon (Palet 60-30-10) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Total Akun Tampil</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">{{ number_format(count($neracaLajur), 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Akun perkiraan aktif</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Total Saldo Debet</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">Rp {{ number_format($totalDebet, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Keseimbangan debet neraca</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Total Saldo Kredit</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">Rp {{ number_format($totalKredit, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Keseimbangan kredit neraca</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Status Keseimbangan</span>
                <div class="flex items-center gap-2 mt-1.5">
                    @if(abs($totalDebet - $totalKredit) < 0.01)
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            Seimbang (Balanced)
                        </span>
                    @elseif(!empty($q) || (($kepala ?? 'all') !== 'all'))
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-100 text-slate-700 border border-slate-300">
                            Terfilter ({{ number_format(count($neracaLajur)) }} Akun)
                        </span>
                    @else
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-rose-50 text-rose-700 border border-rose-200">
                            Selisih: Rp {{ number_format(abs($totalDebet - $totalKredit), 0, ',', '.') }}
                        </span>
                    @endif
                </div>
                <span class="text-xs text-slate-500 block mt-1.5">Verifikasi matematis GL</span>
            </div>
        </div>

        <!-- 3. Toolbar Pencarian & Filter Mandiri (12-Col Grid) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('accounting.gl.neraca-lajur') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-4 items-end">
                <div class="sm:col-span-6 lg:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Akun</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Kode atau nama akun..." 
                               class="w-full h-11 pl-10 pr-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    </div>
                </div>
                <div class="sm:col-span-6 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bidang / Unit</label>
                    <select name="bidang" data-placeholder="Cari atau pilih bidang..." class="js-coa-select w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ ($bidang ?? 'all') === 'all' ? 'selected' : '' }}>Semua Bidang</option>
                        @foreach($daftarBidang ?? [] as $b)
                            <option value="{{ $b->kode_bidang }}" {{ ($bidang ?? 'all') === $b->kode_bidang ? 'selected' : '' }}>
                                {{ $b->kode_bidang }} - {{ $b->nama_bidang }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Kelompok Akun</label>
                    <select name="kepala" data-placeholder="Pilih kelompok (1-9)..." class="js-coa-select w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ ($kepala ?? 'all') === 'all' ? 'selected' : '' }}>Semua (1-9)</option>
                        <option value="1" {{ ($kepala ?? '') == '1' ? 'selected' : '' }}>1 - Aktiva / Aset</option>
                        <option value="2" {{ ($kepala ?? '') == '2' ? 'selected' : '' }}>2 - Kewajiban / Hutang</option>
                        <option value="3" {{ ($kepala ?? '') == '3' ? 'selected' : '' }}>3 - Modal / Ekuitas</option>
                        <option value="4" {{ ($kepala ?? '') == '4' ? 'selected' : '' }}>4 - Pendapatan Usaha</option>
                        <option value="5" {{ ($kepala ?? '') == '5' ? 'selected' : '' }}>5 - HPP / Beban Pokok</option>
                        <option value="6" {{ ($kepala ?? '') == '6' ? 'selected' : '' }}>6 - Beban Operasional</option>
                        <option value="7" {{ ($kepala ?? '') == '7' ? 'selected' : '' }}>7 - Pendapatan Lain-lain</option>
                        <option value="8" {{ ($kepala ?? '') == '8' ? 'selected' : '' }}>8 - Beban Lain-lain</option>
                        <option value="9" {{ ($kepala ?? '') == '9' ? 'selected' : '' }}>9 - Koreksi / Penyesuaian</option>
                    </select>
                </div>
                <div class="sm:col-span-4 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Level COA</label>
                    <select name="level" data-placeholder="Pilih level COA..." class="js-coa-select w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ ($level ?? 'all') === 'all' ? 'selected' : '' }}>Semua Level</option>
                        <option value="detail" {{ ($level ?? '') === 'detail' ? 'selected' : '' }}>Akun Detail (Transaksi)</option>
                        <option value="header" {{ ($level ?? '') === 'header' ? 'selected' : '' }}>Akun Header (Induk)</option>
                        @foreach(($levelMap ?? \App\Models\AkunPerkiraan::levelRoleMap()) as $lvlNum => $lvlLabel)
                            <option value="{{ $lvlNum }}"
                                    data-code="Level {{ $lvlNum }}"
                                    data-name="{{ $lvlLabel }}"
                                    data-badge="{{ max(0, $lvlNum - 1) }} titik"
                                    {{ (string) ($level ?? 'all') === (string) $lvlNum ? 'selected' : '' }}>
                                Level {{ $lvlNum }} ({{ max(0, $lvlNum - 1) }} titik)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4 lg:col-span-3 flex items-end gap-2">
                    <div class="flex-1 min-w-0">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Periode</label>
                        <input type="month" name="periode" value="{{ $periode }}" 
                               class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs font-mono tabular-nums" />
                    </div>
                    <label class="flex items-center justify-center gap-1.5 h-11 px-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold text-slate-700 cursor-pointer hover:bg-slate-100 transition shadow-2xs shrink-0" title="Sembunyikan akun bernilai nol">
                        <input type="checkbox" name="hide_zero" value="1" {{ !empty($sembunyikanNol) ? 'checked' : '' }} class="rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-500">
                        <span>Nol</span>
                    </label>
                    <button type="submit" class="h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer shrink-0" title="Cari Data">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Cari</span>
                    </button>
                    @if(request()->hasAny(['q', 'kepala', 'level', 'periode', 'hide_zero', 'bidang']))
                        <a href="{{ route('accounting.gl.neraca-lajur') }}" class="h-11 px-3 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center shrink-0" title="Reset Filter">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 3. Pure Tabel Kertas Kerja Neraca Lajur -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[350px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 uppercase text-xs font-semibold whitespace-nowrap">
                        <tr>
                            <th rowspan="2" class="py-3 px-3.5 text-center border-r border-slate-200">Kode</th>
                            <th rowspan="2" class="py-3 px-2.5 text-center border-r border-slate-200">Lvl</th>
                            <th rowspan="2" class="py-3 px-3.5 border-r border-slate-200">Nama Akun Perkiraan</th>
                            <th rowspan="2" class="py-3 px-3 text-right border-r border-slate-200">Saldo Awal</th>
                            <th colspan="2" class="py-2 px-3 text-center border-r border-slate-200">Mutasi Periode Ini</th>
                            <th colspan="2" class="py-2 px-3 text-center border-r border-slate-200">Neraca Saldo Akhir</th>
                            <th colspan="2" class="py-2 px-3 text-center border-r border-slate-200">Laba Rugi</th>
                            <th colspan="2" class="py-2 px-3 text-center">Neraca Akhir</th>
                        </tr>
                        <tr class="border-t border-slate-200 bg-slate-100/70 text-slate-600 text-xs">
                            <th class="py-2 px-3 text-right border-r border-slate-200 w-24">Debet</th>
                            <th class="py-2 px-3 text-right border-r border-slate-200 w-24">Kredit</th>
                            <th class="py-2 px-3 text-right border-r border-slate-200 w-28">Debet</th>
                            <th class="py-2 px-3 text-right border-r border-slate-200 w-28">Kredit</th>
                            <th class="py-2 px-3 text-right border-r border-slate-200 w-28">Beban</th>
                            <th class="py-2 px-3 text-right border-r border-slate-200 w-28">Pendapatan</th>
                            <th class="py-2 px-3 text-right border-r border-slate-200 w-28">Aktiva</th>
                            <th class="py-2 px-3 text-right w-28">Pasiva</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700 text-sm">
                        @php
                            $lrBebanTotal = 0.0;
                            $lrPendapatanTotal = 0.0;
                            $nrAktivaTotal = 0.0;
                            $nrPasivaTotal = 0.0;
                        @endphp
                        @forelse($neracaLajur as $row)
                            @php
                                $kepalaRow = (int) ($row['kepala'] ?? \App\Models\AkunPerkiraan::deriveKepalaFromKode($row['kode']));
                                $lvlRow = (int) ($row['level'] ?? \App\Models\AkunPerkiraan::deriveLevelFromKode($row['kode']));
                                $isHeaderRow = !empty($row['is_header']);
                                $isLabaRugi = $kepalaRow >= 4;
                                $lrB = ($isLabaRugi && $row['debet'] > 0) ? (float) $row['debet'] : 0.0;
                                $lrP = ($isLabaRugi && $row['kredit'] > 0) ? (float) $row['kredit'] : 0.0;
                                $nrA = (!$isLabaRugi && $row['debet'] > 0) ? (float) $row['debet'] : 0.0;
                                $nrP = (!$isLabaRugi && $row['kredit'] > 0) ? (float) $row['kredit'] : 0.0;
                                $lrBebanTotal += $lrB;
                                $lrPendapatanTotal += $lrP;
                                $nrAktivaTotal += $nrA;
                                $nrPasivaTotal += $nrP;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition {{ $isHeaderRow ? 'bg-slate-50 font-semibold' : '' }}">
                                <td class="py-3.5 px-3.5 text-center font-bold text-kp-blue-700 font-mono tabular-nums border-r border-slate-100 text-sm">{{ $row['kode'] }}</td>
                                <td class="py-3.5 px-2.5 text-center border-r border-slate-100">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded font-mono text-xs font-semibold {{ $isHeaderRow ? 'bg-slate-200 text-slate-800' : 'bg-kp-blue-50 text-kp-blue-700' }}" title="{{ \App\Models\AkunPerkiraan::levelRoleMap()[$lvlRow] ?? '' }}">
                                        {{ $lvlRow }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 border-r border-slate-100">{{ $row['nama'] }}</td>
                                <td class="py-3 px-3 text-right font-mono tabular-nums border-r border-slate-100 text-slate-600">{{ ($row['saldo_awal'] ?? 0) != 0 ? number_format($row['saldo_awal'], 0, ',', '.') : '-' }}</td>
                                <td class="py-3 px-3 text-right font-mono tabular-nums border-r border-slate-100">{{ ($row['mutasi_debet'] ?? 0) > 0 ? number_format($row['mutasi_debet'], 0, ',', '.') : '-' }}</td>
                                <td class="py-3 px-3 text-right font-mono tabular-nums border-r border-slate-100">{{ ($row['mutasi_kredit'] ?? 0) > 0 ? number_format($row['mutasi_kredit'], 0, ',', '.') : '-' }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums border-r border-slate-100 font-semibold">{{ $row['debet'] > 0 ? number_format($row['debet'], 0, ',', '.') : '-' }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums border-r border-slate-100 font-semibold">{{ $row['kredit'] > 0 ? number_format($row['kredit'], 0, ',', '.') : '-' }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums border-r border-slate-100">{{ $lrB > 0 ? number_format($lrB, 0, ',', '.') : '-' }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums border-r border-slate-100">{{ $lrP > 0 ? number_format($lrP, 0, ',', '.') : '-' }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums border-r border-slate-100">{{ $nrA > 0 ? number_format($nrA, 0, ',', '.') : '-' }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ $nrP > 0 ? number_format($nrP, 0, ',', '.') : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="py-12 text-center text-slate-400">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <p class="text-sm font-semibold text-slate-600">Tidak ada data neraca lajur</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Tidak ditemukan akun yang sesuai dengan parameter filter pencarian.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @php
                        $labaBersihWorksheet = $lrPendapatanTotal - $lrBebanTotal;
                    @endphp
                    <tfoot>
                        <tr class="bg-slate-50 border-t-2 border-slate-300 font-bold text-sm">
                            <td colspan="4" class="py-3 px-3.5 text-right uppercase text-xs">SUBTOTAL KOLOM</td>
                            <td class="py-3 px-3 text-right font-mono tabular-nums font-bold text-slate-800">{{ number_format($totalMutasiDebet ?? 0, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono tabular-nums font-bold text-slate-800">{{ number_format($totalMutasiKredit ?? 0, 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">{{ number_format($totalDebet, 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">{{ number_format($totalKredit, 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">{{ number_format($lrBebanTotal, 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">{{ number_format($lrPendapatanTotal, 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">{{ number_format($nrAktivaTotal, 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">{{ number_format($nrPasivaTotal, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="bg-kp-blue-50/50 border-t border-slate-200 font-bold text-xs text-kp-blue-900">
                            <td colspan="8" class="py-2.5 px-3.5 text-right uppercase">{{ $labaBersihWorksheet >= 0 ? 'LABA BERSIH PERIODE' : 'RUGI BERSIH PERIODE' }}</td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums">{{ $labaBersihWorksheet > 0 ? number_format($labaBersihWorksheet, 0, ',', '.') : '-' }}</td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums">{{ $labaBersihWorksheet < 0 ? number_format(abs($labaBersihWorksheet), 0, ',', '.') : '-' }}</td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums">{{ $labaBersihWorksheet < 0 ? number_format(abs($labaBersihWorksheet), 0, ',', '.') : '-' }}</td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums">{{ $labaBersihWorksheet > 0 ? number_format($labaBersihWorksheet, 0, ',', '.') : '-' }}</td>
                        </tr>
                        <tr class="bg-kp-blue-50/80 border-t-2 border-slate-300 font-bold text-sm text-kp-blue-900">
                            <td colspan="8" class="py-3 px-3.5 text-right uppercase text-xs">TOTAL AKHIR SEIMBANG</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format(max($lrBebanTotal, $lrPendapatanTotal), 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format(max($lrBebanTotal, $lrPendapatanTotal), 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format($nrAktivaTotal + ($labaBersihWorksheet < 0 ? abs($labaBersihWorksheet) : 0), 0, ',', '.') }}</td>
                            <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format($nrPasivaTotal + ($labaBersihWorksheet > 0 ? $labaBersihWorksheet : 0), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>