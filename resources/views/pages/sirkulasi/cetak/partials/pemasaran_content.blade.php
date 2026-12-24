@php
    $isPrint = $isPrintMode ?? false;
    $thClass = $isPrint ? 'py-1 px-1.5 font-bold uppercase text-[10.5px] leading-tight' : 'py-3.5 px-3.5 font-bold uppercase text-xs text-white tracking-wider';
    $tdClass = $isPrint ? 'py-0.5 px-1.5 text-[10.5px] leading-tight' : 'py-3.5 px-3.5';
    $tfClass = $isPrint ? 'py-1 px-1.5 font-bold text-[10.5px] leading-tight' : 'py-3.5 px-3.5';
    $tableClass = $isPrint
        ? 'w-full text-left text-[10.5px] leading-tight border-collapse font-mono text-black'
        : 'w-full text-left text-sm border-collapse print:text-[10px]';
    $theadClass = $isPrint
        ? 'border-y-2 border-dashed border-black uppercase font-bold text-black'
        : 'bg-[#0E527B] text-white border-b border-[#0E527B] font-bold text-xs uppercase tracking-wider whitespace-nowrap';
    $tbodyClass = $isPrint
        ? 'text-black'
        : 'divide-y divide-slate-100 text-slate-700 whitespace-nowrap';
    $tfootClass = $isPrint
        ? 'border-t border-b-2 border-dashed border-black font-bold text-black'
        : 'bg-slate-50 border-t-2 border-slate-200 font-mono text-sm font-semibold text-slate-900 whitespace-nowrap';
    $cardWrapClass = $isPrint
        ? 'bg-white overflow-visible'
        : 'bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden printable-area print:border-none print:shadow-none print:p-0 print:rounded-none';
    $kpiGridClass = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4';
    $kpiCardClass = 'bg-white border border-slate-200 rounded-xl p-4 shadow-xs';
@endphp

@if($tab === 'distribusi-harian')
    @php
        $modePrintKata = match ($modePeriode) {
            'harian'   => 'HARIAN ',
            'mingguan' => 'MINGGUAN ',
            'bulanan'  => 'BULANAN ',
            'tahunan'  => 'TAHUNAN ',
            default    => '',
        };
    @endphp
    @if($isPrint)
        <div class="space-y-6 font-mono text-black">
            @foreach($distribusiHarianGroups as $grp)
                <div class="break-inside-avoid-page">
                    <div class="text-xs font-bold uppercase tracking-wide">
                        LAPORAN {{ $modePrintKata }}DISTRIBUSI AGEN BESAR/LANGSUNG HU. KABAR PRIANGAN
                    </div>
                    <div class="text-[11px] uppercase mt-0.5">
                        {{ $modePeriode === 'harian' ? 'HARI/TANGGAL' : 'PERIODE' }} : {{ $periodeCetakHeader }}
                    </div>
                    <div class="text-[11px] font-bold uppercase mt-0.5 mb-2">
                        WILAYAH : {{ $grp->nama }}
                    </div>

                    <table class="w-full text-left text-[11px] border-collapse">
                        <thead>
                            <tr class="border-y-2 border-dashed border-black uppercase font-bold">
                                <th class="py-1.5 px-2 w-10 text-center">NO.</th>
                                <th class="py-1.5 px-2 w-28">KODE AGEN</th>
                                <th class="py-1.5 px-2">NAMA</th>
                                <th class="py-1.5 px-2 w-40">KOTA</th>
                                <th class="py-1.5 px-2 text-right w-20">LANGG.</th>
                                <th class="py-1.5 px-2 text-right w-20">KONS.</th>
                                <th class="py-1.5 px-2 text-right w-20">PERK.</th>
                                <th class="py-1.5 px-2 text-right w-20">GRATIS</th>
                                <th class="py-1.5 px-2 text-right w-24">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($grp->rows as $rIdx => $r)
                                <tr>
                                    <td class="py-1 px-2 text-center">{{ $rIdx + 1 }}</td>
                                    <td class="py-1 px-2">{{ $r->kode_agen }}</td>
                                    <td class="py-1 px-2 uppercase">{{ $r->nama_agen }}</td>
                                    <td class="py-1 px-2 uppercase">{{ $r->kota }}</td>
                                    <td class="py-1 px-2 text-right tabular-nums">{{ number_format($r->langg, 0, ',', '.') }}</td>
                                    <td class="py-1 px-2 text-right tabular-nums">{{ number_format($r->kons, 0, ',', '.') }}</td>
                                    <td class="py-1 px-2 text-right tabular-nums">{{ number_format($r->perk, 0, ',', '.') }}</td>
                                    <td class="py-1 px-2 text-right tabular-nums">{{ number_format($r->gratis, 0, ',', '.') }}</td>
                                    <td class="py-1 px-2 text-right font-bold tabular-nums">{{ number_format($r->jumlah, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-2 px-2 text-center text-slate-500">- Tidak ada pengiriman pada periode ini -</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-b-2 border-dashed border-black font-bold">
                                <td colspan="4" class="py-1.5 px-2 text-right uppercase">SUBTOTAL {{ $grp->nama }}</td>
                                <td class="py-1.5 px-2 text-right tabular-nums">{{ number_format($grp->subtotal->langg, 0, ',', '.') }}</td>
                                <td class="py-1.5 px-2 text-right tabular-nums">{{ number_format($grp->subtotal->kons, 0, ',', '.') }}</td>
                                <td class="py-1.5 px-2 text-right tabular-nums">{{ number_format($grp->subtotal->perk, 0, ',', '.') }}</td>
                                <td class="py-1.5 px-2 text-right tabular-nums">{{ number_format($grp->subtotal->gratis, 0, ',', '.') }}</td>
                                <td class="py-1.5 px-2 text-right tabular-nums">{{ number_format($grp->subtotal->jumlah, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endforeach
        </div>
    @else
        <div class="space-y-4">
            @foreach($distribusiHarianGroups as $grp)
                <div class="{{ $cardWrapClass }}">
                    <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Wilayah: {{ $grp->nama }}</h2>
                            <p class="text-xs text-slate-500">{{ $periodeLabel }}</p>
                        </div>
                        <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-mono">
                            {{ count($grp->rows) }} Agen &bull; {{ number_format($grp->subtotal->jumlah, 0, ',', '.') }} eks
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="{{ $tableClass }}">
                            <thead class="{{ $theadClass }}">
                                <tr>
                                    <th class="{{ $thClass }} w-12 text-center">No</th>
                                    <th class="{{ $thClass }} w-32">Kode Agen</th>
                                    <th class="{{ $thClass }}">Nama Agen</th>
                                    <th class="{{ $thClass }} w-44">Kota</th>
                                    <th class="{{ $thClass }} text-right w-24">Langg.</th>
                                    <th class="{{ $thClass }} text-right w-24">Kons.</th>
                                    <th class="{{ $thClass }} text-right w-24">Perk.</th>
                                    <th class="{{ $thClass }} text-right w-24">Gratis</th>
                                    <th class="{{ $thClass }} text-right w-28">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="{{ $tbodyClass }}">
                                @forelse($grp->rows as $rIdx => $r)
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="{{ $tdClass }} text-center text-slate-500">{{ $rIdx + 1 }}</td>
                                        <td class="{{ $tdClass }} font-mono font-bold text-kp-blue-700">{{ $r->kode_agen }}</td>
                                        <td class="{{ $tdClass }} font-semibold text-slate-900 uppercase">{{ $r->nama_agen }}</td>
                                        <td class="{{ $tdClass }} text-slate-600 uppercase">{{ $r->kota }}</td>
                                        <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($r->langg, 0, ',', '.') }}</td>
                                        <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($r->kons, 0, ',', '.') }}</td>
                                        <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($r->perk, 0, ',', '.') }}</td>
                                        <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($r->gratis, 0, ',', '.') }}</td>
                                        <td class="{{ $tdClass }} text-right font-mono font-bold text-kp-blue-700 tabular-nums">{{ number_format($r->jumlah, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="py-6 text-center text-slate-400 text-sm">Tidak ada pengiriman pada periode ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="{{ $tfootClass }}">
                                <tr>
                                    <td colspan="4" class="{{ $tfClass }} text-right font-sans uppercase text-xs font-bold text-slate-700">Subtotal {{ $grp->nama }}:</td>
                                    <td class="{{ $tfClass }} text-right tabular-nums">{{ number_format($grp->subtotal->langg, 0, ',', '.') }}</td>
                                    <td class="{{ $tfClass }} text-right tabular-nums">{{ number_format($grp->subtotal->kons, 0, ',', '.') }}</td>
                                    <td class="{{ $tfClass }} text-right tabular-nums">{{ number_format($grp->subtotal->perk, 0, ',', '.') }}</td>
                                    <td class="{{ $tfClass }} text-right tabular-nums">{{ number_format($grp->subtotal->gratis, 0, ',', '.') }}</td>
                                    <td class="{{ $tfClass }} text-right text-kp-blue-700 font-bold tabular-nums">{{ number_format($grp->subtotal->jumlah, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@elseif($tab === 'rekap-harian')
    <div class="{{ $cardWrapClass }}">
        @if(!$isPrint)
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Rekapitulasi Distribusi per Wilayah</h2>
                    <p class="text-xs text-slate-500">{{ $periodeLabel }}</p>
                </div>
                <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-mono">
                    {{ count($rekapHarianRows) }} Wilayah &bull; {{ number_format($rekapHarianTotals->jumlah, 0, ',', '.') }} eks
                </span>
            </div>
        @endif
        <div class="{{ $isPrint ? '' : 'overflow-x-auto' }}">
            <table class="{{ $tableClass }}">
                <thead class="{{ $theadClass }}">
                    <tr>
                        <th class="{{ $thClass }} w-12 text-center">NO.</th>
                        <th class="{{ $thClass }}">WILAYAH</th>
                        <th class="{{ $thClass }} text-right w-24">LANGG.</th>
                        <th class="{{ $thClass }} text-right w-24">KONS.</th>
                        <th class="{{ $thClass }} text-right w-24">PERK.</th>
                        <th class="{{ $thClass }} text-right w-24">GRATIS</th>
                        <th class="{{ $thClass }} text-right w-28">JUMLAH</th>
                    </tr>
                </thead>
                <tbody class="{{ $tbodyClass }}">
                    @foreach($rekapHarianRows as $row)
                        <tr class="{{ $isPrint ? '' : 'hover:bg-slate-50/80 transition' }}">
                            <td class="{{ $tdClass }} text-center {{ $isPrint ? '' : 'text-slate-500' }}">{{ $row->no }}</td>
                            <td class="{{ $tdClass }} uppercase {{ $isPrint ? '' : 'font-semibold text-slate-900' }}">{{ $row->wilayah }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($row->langg, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($row->kons, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($row->perk, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($row->gratis, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono font-bold tabular-nums {{ $isPrint ? '' : 'text-kp-blue-700' }}">{{ number_format($row->jumlah, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="{{ $tfootClass }}">
                    <tr>
                        <td colspan="2" class="{{ $tfClass }} {{ $isPrint ? '' : 'text-right font-sans uppercase text-xs font-bold text-slate-700' }}">{{ $isPrint ? 'GRAND TOTAL' : 'Total Keseluruhan:' }}</td>
                        <td class="{{ $tfClass }} text-right tabular-nums">{{ number_format($rekapHarianTotals->langg, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right tabular-nums">{{ number_format($rekapHarianTotals->kons, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right tabular-nums">{{ number_format($rekapHarianTotals->perk, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right tabular-nums">{{ number_format($rekapHarianTotals->gratis, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right tabular-nums {{ $isPrint ? '' : 'text-kp-blue-700 font-bold' }}">{{ number_format($rekapHarianTotals->jumlah, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

@elseif($tab === 'sub-agen')
    @php
        $totSubKirim = $subAgenRows->sum('kirim');
        $totSubLang = $subAgenRows->sum('langganan');
        $totSubKons = $subAgenRows->sum('konsinyasi');
        $totSubGratis = $subAgenRows->sum('gratis');
        $totSubPerk = $subAgenRows->sum('pengenalan');
    @endphp

    @if(!$isPrint)
    <div class="{{ $kpiGridClass }}">
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Sub Agen</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ $subAgenRows->count() }} <span class="text-xs font-sans font-normal text-slate-400">Mitra</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Langganan</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totSubLang, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Konsinyasi</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totSubKons, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Kirim</span>
            <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">{{ number_format($totSubKirim, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
    </div>
    @endif

    <div class="{{ $cardWrapClass }}">
        @if(!$isPrint)
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 print:hidden">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Laporan Sub Agen &amp; Kios</h2>
                    <p class="text-xs text-slate-500">{{ $periodeLabel }} ({{ $daysInRange }} hari)</p>
                </div>
                <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-mono">
                    {{ $subAgenRows->count() }} Mitra
                </span>
            </div>
        @endif
        <div class="{{ $isPrint ? '' : 'overflow-x-auto min-h-[260px]' }}">
            <table class="{{ $tableClass }}">
                <thead class="{{ $theadClass }}">
                    <tr>
                        <th class="{{ $thClass }} text-center w-10">No</th>
                        <th class="{{ $thClass }}">Kode Agen</th>
                        <th class="{{ $thClass }}">Nama Sub Agen</th>
                        <th class="{{ $thClass }}">Induk Agen</th>
                        <th class="{{ $thClass }}">Wilayah</th>
                        <th class="{{ $thClass }}">Rute Jurusan</th>
                        <th class="{{ $thClass }} text-right">Langganan</th>
                        <th class="{{ $thClass }} text-right">Konsinyasi</th>
                        <th class="{{ $thClass }} text-right">Perkenalan</th>
                        <th class="{{ $thClass }} text-right">Gratis</th>
                        <th class="{{ $thClass }} text-right">Total Kirim</th>
                        @if(!$isPrint)
                            <th class="print:hidden {{ $thClass }} text-center w-10"></th>
                        @endif
                    </tr>
                </thead>
                <tbody class="{{ $tbodyClass }}">
                    @forelse($subAgenRows as $idx => $sub)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="{{ $tdClass }} text-center text-slate-500">{{ $idx + 1 }}</td>
                            <td class="{{ $tdClass }} font-mono font-bold text-kp-blue-700">{{ $sub->kode_agen }}</td>
                            <td class="{{ $tdClass }} font-semibold text-slate-900">{{ $sub->nama_agen }}</td>
                            <td class="{{ $tdClass }} text-slate-600">{{ $sub->induk_agen ?? '-' }}</td>
                            <td class="{{ $tdClass }}">{{ $sub->wilayah_nama }}</td>
                            <td class="{{ $tdClass }} font-mono">{{ $sub->jurusan_kode }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($sub->langganan, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($sub->konsinyasi, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($sub->pengenalan, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($sub->gratis, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono font-bold text-kp-blue-700 tabular-nums">{{ number_format($sub->kirim, 0, ',', '.') }} eks</td>
                            @if(!$isPrint)
                                <td class="print:hidden {{ $tdClass }} text-center" x-data="{ open: false }" :class="{ 'relative z-50': open }">
                                    <div class="relative inline-block text-left" @click.outside="open = false">
                                        <button type="button" @click="open = !open" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer" title="Pilihan Aksi">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.5" /><circle cx="12" cy="12" r="1.5" /><circle cx="12" cy="19" r="1.5" /></svg>
                                        </button>
                                        <div x-cloak x-show="open" x-transition.duration.150ms class="absolute right-0 {{ $loop->remaining < 2 && $loop->count > 2 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }} w-48 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 text-left">
                                            <a href="{{ route('sirkulasi.tabel.agen', ['search' => $sub->kode_agen]) }}" @click="open = false" class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <span>Detail Agen</span>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isPrint ? 11 : 12 }}" class="py-10 text-center text-slate-500 text-sm">Tidak ada data sub agen yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="{{ $tfootClass }}">
                    <tr>
                        <td colspan="6" class="{{ $tfClass }} text-right font-sans uppercase text-xs font-bold text-slate-700">Total Sub Agen:</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totSubLang, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totSubKons, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totSubPerk, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totSubGratis, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right text-kp-blue-700 font-bold">{{ number_format($totSubKirim, 0, ',', '.') }} eks</td>
                        @if(!$isPrint)<td class="print:hidden"></td>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

@elseif($tab === 'rekap-terbit-bulan')
    @php
        $totDailyKirim = collect($dailyRows)->sum('kirim');
        $totDailyLangganan = collect($dailyRows)->sum('langganan');
        $totDailyKonsinyasi = collect($dailyRows)->sum('konsinyasi');
        $totDailyGratis = collect($dailyRows)->sum('gratis');
        $totDailyPengenalan = collect($dailyRows)->sum('pengenalan');
        $totDailyInsidentil = collect($dailyRows)->sum('insidentil');
        $totDailyRetur = collect($dailyRows)->sum('retur');
        $totDailyNett = collect($dailyRows)->sum('nett');
    @endphp

    @if(!$isPrint)
    <div class="{{ $kpiGridClass }}">
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Jumlah Hari</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ count($dailyRows) }} <span class="text-xs font-sans font-normal text-slate-400">Hari</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Langganan</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totDailyLangganan, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Konsinyasi (Titipan)</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totDailyKonsinyasi, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Kirim</span>
            <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">{{ number_format($totDailyKirim, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
    </div>
    @endif

    <div class="{{ $cardWrapClass }}">
        @if(!$isPrint)
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 print:hidden">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Rekap Penjualan Harian</h2>
                    <p class="text-xs text-slate-500">{{ $periodeLabel }} ({{ count($dailyRows) }} edisi)</p>
                </div>
                <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-mono">
                    {{ $agenList->count() }} Agen Aktif
                </span>
            </div>
        @endif
        <div class="{{ $isPrint ? '' : 'overflow-x-auto min-h-[260px]' }}">
            <table class="{{ $tableClass }}">
                <thead class="{{ $theadClass }}">
                    <tr>
                        <th class="{{ $thClass }} text-center w-10">No</th>
                        <th class="{{ $thClass }}">Tanggal</th>
                        <th class="{{ $thClass }}">Hari</th>
                        <th class="{{ $thClass }}">Status</th>
                        <th class="{{ $thClass }} text-right">Langganan</th>
                        <th class="{{ $thClass }} text-right">Konsinyasi</th>
                        <th class="{{ $thClass }} text-right">Gratis</th>
                        <th class="{{ $thClass }} text-right">Pengenalan</th>
                        <th class="{{ $thClass }} text-right">Total Kirim</th>
                    </tr>
                </thead>
                <tbody class="{{ $tbodyClass }}">
                    @forelse($dailyRows as $idx => $dr)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="{{ $tdClass }} text-center text-slate-500">{{ $idx + 1 }}</td>
                            <td class="{{ $tdClass }} font-mono font-bold text-kp-blue-700">{{ $dr->tanggal_fmt }}</td>
                            <td class="{{ $tdClass }} font-medium text-slate-900">{{ $dr->hari }}</td>
                            <td class="{{ $tdClass }}">
                                <span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold border {{ $dr->status_data === 'Tersimpan' ? 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ $dr->status_data }}
                                </span>
                            </td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($dr->langganan, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($dr->konsinyasi, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($dr->gratis, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($dr->pengenalan, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono font-bold text-kp-blue-700 tabular-nums">{{ number_format($dr->kirim, 0, ',', '.') }} eks</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-slate-500 text-sm">Tidak ada data terbit pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="{{ $tfootClass }}">
                    <tr>
                        <td colspan="4" class="{{ $tfClass }} text-right font-sans uppercase text-xs font-bold text-slate-700">Total Periode ({{ count($dailyRows) }} Edisi):</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totDailyLangganan, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totDailyKonsinyasi, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totDailyGratis, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totDailyPengenalan, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right text-kp-blue-700 font-bold">{{ number_format($totDailyKirim, 0, ',', '.') }} eks</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

@elseif($tab === 'rekap-jurusan')
    @php
        $totalAgenJurusan = $jurusanRekapRows->sum('total_agen');
        $totalRataJur = $jurusanRekapRows->sum('rata_harian');
        $totalKirimJur = $jurusanRekapRows->sum('kirim');
        $totalReturJur = $jurusanRekapRows->sum('retur');
        $totalNettJur = $jurusanRekapRows->sum('nett');
    @endphp

    @if(!$isPrint)
    <div class="{{ $kpiGridClass }}">
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Rute</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ $jurusanRekapRows->count() }} <span class="text-xs font-sans font-normal text-slate-400">Rute</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Agen</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ $totalAgenJurusan }} <span class="text-xs font-sans font-normal text-slate-400">Agen</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Rata-rata / Hari</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalRataJur, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Kirim</span>
            <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">{{ number_format($totalKirimJur, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
    </div>
    @endif

    <div class="{{ $cardWrapClass }}">
        @if(!$isPrint)
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 print:hidden">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Laporan per Rute Jurusan</h2>
                    <p class="text-xs text-slate-500">{{ $periodeLabel }} ({{ $daysInRange }} hari)</p>
                </div>
                <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-mono">
                    {{ $jurusanRekapRows->count() }} Rute
                </span>
            </div>
        @endif
        <div class="{{ $isPrint ? '' : 'overflow-x-auto min-h-[260px]' }}">
            <table class="{{ $tableClass }}">
                <thead class="{{ $theadClass }}">
                    <tr>
                        <th class="{{ $thClass }} text-center w-14">Kode Rute</th>
                        <th class="{{ $thClass }}">Nama Rute Jurusan</th>
                        <th class="{{ $thClass }}">Tujuan</th>
                        <th class="{{ $thClass }} text-center">Jam Berangkat</th>
                        <th class="{{ $thClass }} text-center">Jumlah Agen</th>
                        <th class="{{ $thClass }} text-right">Rata-rata / Hari</th>
                        <th class="{{ $thClass }} text-right">Total Kirim</th>
                        @if(!$isPrint)<th class="print:hidden {{ $thClass }} text-center w-10"></th>@endif
                    </tr>
                </thead>
                <tbody class="{{ $tbodyClass }}">
                    @foreach($jurusanRekapRows as $jur)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="{{ $tdClass }} text-center font-mono font-bold text-kp-blue-700">{{ $jur->kode }}</td>
                            <td class="{{ $tdClass }} font-semibold text-slate-900">{{ $jur->nama_jurusan }}</td>
                            <td class="{{ $tdClass }} text-slate-600 max-w-[240px] truncate" title="{{ $jur->titik_tujuan }}">{{ $jur->titik_tujuan ?: '-' }}</td>
                            <td class="{{ $tdClass }} text-center font-mono">{{ $jur->jam_berangkat }}</td>
                            <td class="{{ $tdClass }} text-center font-mono font-semibold text-slate-900">{{ $jur->total_agen }} agen</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($jur->rata_harian, 0, ',', '.') }} eks</td>
                            <td class="{{ $tdClass }} text-right font-mono font-bold text-kp-blue-700 tabular-nums">{{ number_format($jur->kirim, 0, ',', '.') }} eks</td>
                            @if(!$isPrint)
                                <td class="print:hidden {{ $tdClass }} text-center" x-data="{ open: false }" :class="{ 'relative z-50': open }">
                                    <div class="relative inline-block text-left" @click.outside="open = false">
                                        <button type="button" @click="open = !open" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer" title="Pilihan Aksi">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.5" /><circle cx="12" cy="12" r="1.5" /><circle cx="12" cy="19" r="1.5" /></svg>
                                        </button>
                                        <div x-cloak x-show="open" x-transition.duration.150ms class="absolute right-0 {{ $loop->remaining < 2 && $loop->count > 2 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }} w-48 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 text-left">
                                            <a href="{{ route('sirkulasi.cetak.nota-distribusi', ['jurusan' => $jur->kode]) }}" @click="open = false" class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <span>Surat Jalan Rute</span>
                                            </a>
                                            <a href="{{ route('sirkulasi.tabel.agen', ['jurusan' => $jur->kode]) }}" @click="open = false" class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <span>Lihat Agen Rute</span>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="{{ $tfootClass }}">
                    <tr>
                        <td colspan="4" class="{{ $tfClass }} text-right font-sans uppercase text-xs font-bold text-slate-700">Total {{ $jurusanRekapRows->count() }} Jurusan:</td>
                        <td class="{{ $tfClass }} text-center">{{ $totalAgenJurusan }} agen</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totalRataJur, 0, ',', '.') }} eks</td>
                        <td class="{{ $tfClass }} text-right text-kp-blue-700 font-bold">{{ number_format($totalKirimJur, 0, ',', '.') }} eks</td>
                        @if(!$isPrint)<td class="print:hidden"></td>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

@elseif($tab === 'oplah-tahun')
    @php
        $totalCetakTahunan = collect($rowsTahunan)->sum('kirim');
        $totalReturTahunan = collect($rowsTahunan)->sum('retur');
        $totalNettTahunan = collect($rowsTahunan)->sum('nett');
        $totalTagihanTahunan = collect($rowsTahunan)->sum('nilai_tagihan');
        $totalTerbayarTahunan = collect($rowsTahunan)->sum('terbayar');
        $totalHariTahunan = max(1, collect($rowsTahunan)->sum('jumlah_hari'));
        $rasioTahunan = $totalCetakTahunan > 0 ? round(($totalReturTahunan / $totalCetakTahunan) * 100, 1) : 0.0;
    @endphp

    @if(!$isPrint)
    <div class="{{ $kpiGridClass }}">
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Kirim ({{ $tahunAudit }})</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalCetakTahunan, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Rata-rata / Hari</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalCetakTahunan / $totalHariTahunan, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Jumlah Hari</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalHariTahunan, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Hari</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Oplah Kirim</span>
            <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">{{ number_format($totalCetakTahunan, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
    </div>
    @endif

    <div class="{{ $cardWrapClass }}">
        @if(!$isPrint)
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 print:hidden">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Laporan Penjualan Koran Tahunan</h2>
                    <p class="text-xs text-slate-500">Tahun: {{ $tahunAudit }} &bull; Sumber Data: Agen &amp; Oplah Harian</p>
                </div>
                <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-mono">
                    12 Bulan
                </span>
            </div>
        @endif
        <div class="{{ $isPrint ? '' : 'overflow-x-auto min-h-[260px]' }}">
            <table class="{{ $tableClass }}">
                <thead class="{{ $theadClass }}">
                    <tr>
                        <th class="{{ $thClass }}">Bulan</th>
                        <th class="{{ $thClass }} text-center">Jumlah Hari</th>
                        <th class="{{ $thClass }} text-right">Total Kirim</th>
                        <th class="{{ $thClass }} text-right">Rata-rata / Hari</th>
                        @if(!$isPrint)<th class="print:hidden {{ $thClass }} text-center w-10"></th>@endif
                    </tr>
                </thead>
                <tbody class="{{ $tbodyClass }}">
                    @foreach($rowsTahunan as $rt)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="{{ $tdClass }} font-semibold text-slate-900">{{ $rt->label }}</td>
                            <td class="{{ $tdClass }} text-center font-mono text-slate-600">{{ $rt->jumlah_hari }} hari</td>
                            <td class="{{ $tdClass }} text-right font-mono font-bold text-kp-blue-700 tabular-nums">{{ number_format($rt->kirim, 0, ',', '.') }} eks</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($rt->rata_harian, 0, ',', '.') }} eks</td>
                            @if(!$isPrint)
                                <td class="print:hidden {{ $tdClass }} text-center" x-data="{ open: false }" :class="{ 'relative z-50': open }">
                                    <div class="relative inline-block text-left" @click.outside="open = false">
                                        <button type="button" @click="open = !open" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer" title="Pilihan Aksi">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.5" /><circle cx="12" cy="12" r="1.5" /><circle cx="12" cy="19" r="1.5" /></svg>
                                        </button>
                                        <div x-cloak x-show="open" x-transition.duration.150ms class="absolute right-0 {{ $loop->remaining < 2 && $loop->count > 2 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }} w-48 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 text-left">
                                            <a href="{{ route('sirkulasi.cetak.penjualan', ['bulan' => $rt->bulan_key]) }}" @click="open = false" class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <span>Detail Penjualan</span>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="{{ $tfootClass }}">
                    <tr>
                        <td colspan="2" class="{{ $tfClass }} text-right font-sans uppercase text-xs font-bold text-slate-700">Akumulasi {{ $tahunAudit }}:</td>
                        <td class="{{ $tfClass }} text-right text-kp-blue-700 font-bold">{{ number_format($totalCetakTahunan, 0, ',', '.') }} eks</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totalCetakTahunan / $totalHariTahunan, 0, ',', '.') }} eks</td>
                        @if(!$isPrint)<td class="print:hidden"></td>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

@elseif($tab === 'rekap-bln-wilayah')
    @php
        $totBlnWilAgen = $wilayahRekapRows->sum('agen_terfilter');
        $totBlnWilKirim = $wilayahRekapRows->sum('kirim');
        $totBlnWilRetur = $wilayahRekapRows->sum('retur');
        $totBlnWilNett = $wilayahRekapRows->sum('nett');
        $totBlnWilTagihan = $wilayahRekapRows->sum('tagihan_bersih');
        $totBlnWilTerbayar = $wilayahRekapRows->sum('terbayar');
        $totBlnWilPiutang = $wilayahRekapRows->sum('sisa_piutang');
    @endphp

    @if(!$isPrint)
    <div class="{{ $kpiGridClass }}">
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Wilayah</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ $wilayahRekapRows->count() }} <span class="text-xs font-sans font-normal text-slate-400">Zona</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Agen</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ $totBlnWilAgen }} <span class="text-xs font-sans font-normal text-slate-400">Agen</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Rata-rata / Hari</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($wilayahRekapRows->sum('rata_harian'), 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Kirim</span>
            <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">{{ number_format($totBlnWilKirim, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
    </div>
    @endif

    <div class="{{ $cardWrapClass }}">
        @if(!$isPrint)
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 print:hidden">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Laporan Bulanan per Wilayah</h2>
                    <p class="text-xs text-slate-500">{{ $periodeLabel }}</p>
                </div>
                <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-mono">
                    {{ $wilayahRekapRows->count() }} Zona
                </span>
            </div>
        @endif
        <div class="{{ $isPrint ? '' : 'overflow-x-auto min-h-[260px]' }}">
            <table class="{{ $tableClass }}">
                <thead class="{{ $theadClass }}">
                    <tr>
                        <th class="{{ $thClass }} text-center w-14">Kode</th>
                        <th class="{{ $thClass }}">Wilayah</th>
                        <th class="{{ $thClass }} text-center">Jumlah Agen</th>
                        <th class="{{ $thClass }} text-right">Rata-rata / Hari</th>
                        <th class="{{ $thClass }} text-right">Total Kirim</th>
                    </tr>
                </thead>
                <tbody class="{{ $tbodyClass }}">
                    @foreach($wilayahRekapRows as $bw)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="{{ $tdClass }} text-center font-mono font-bold text-kp-blue-700">{{ $bw->kode }}</td>
                            <td class="{{ $tdClass }} font-semibold text-slate-900">{{ $bw->nama }}</td>
                            <td class="{{ $tdClass }} text-center font-mono font-semibold">{{ $bw->agen_terfilter }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($bw->rata_harian, 0, ',', '.') }} eks</td>
                            <td class="{{ $tdClass }} text-right font-mono font-bold text-kp-blue-700 tabular-nums">{{ number_format($bw->kirim, 0, ',', '.') }} eks</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="{{ $tfootClass }}">
                    <tr>
                        <td colspan="2" class="{{ $tfClass }} text-right font-sans uppercase text-xs font-bold text-slate-700">Total Akumulasi Wilayah:</td>
                        <td class="{{ $tfClass }} text-center">{{ $totBlnWilAgen }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($wilayahRekapRows->sum('rata_harian'), 0, ',', '.') }} eks</td>
                        <td class="{{ $tfClass }} text-right text-kp-blue-700 font-bold">{{ number_format($totBlnWilKirim, 0, ',', '.') }} eks</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

@elseif($tab === 'agen-besar')
    <!-- Default: 1. Agen Besar per Terbit -->
    @php
        $totalJatahBesar = $agenBesarRows->sum('kirim');
        $totalLanggananBesar = $agenBesarRows->sum('langganan');
        $totalKonsinyasiBesar = $agenBesarRows->sum('konsinyasi');
        $totalGratisBesar = $agenBesarRows->sum('gratis');
        $totalPengenalanBesar = $agenBesarRows->sum('pengenalan');
        $totalInsidentilBesar = $agenBesarRows->sum('insidentil');
        $totalReturBesar = $agenBesarRows->sum('retur');
        $totalNettBesar = $agenBesarRows->sum('nett');
    @endphp

    @if(!$isPrint)
    <div class="{{ $kpiGridClass }}">
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Kirim</span>
            <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">{{ number_format($totalJatahBesar, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
            <span class="text-xs text-slate-400 mt-1 block">{{ $agenBesarRows->count() }} Mitra Agen Besar</span>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Langganan</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalLanggananBesar, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Konsinyasi (Titipan)</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalKonsinyasiBesar, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
        <div class="{{ $kpiCardClass }}">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Gratis &amp; Perkenalan</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalGratisBesar + $totalPengenalanBesar, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-400">Eks</span></p>
        </div>
    </div>
    @endif

    <div class="{{ $cardWrapClass }}">
        @if(!$isPrint)
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 print:hidden">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Laporan Agen Besar</h2>
                    <p class="text-xs text-slate-500">{{ $periodeLabel }} ({{ $daysInRange }} hari)</p>
                </div>
                <span class="text-xs font-semibold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-1 rounded-md font-mono">
                    {{ $agenBesarRows->count() }} Agen Besar
                </span>
            </div>
        @endif
        <div class="{{ $isPrint ? '' : 'overflow-x-auto min-h-[260px]' }}">
            <table class="{{ $tableClass }}">
                <thead class="{{ $theadClass }}">
                    <tr>
                        <th class="{{ $thClass }} text-center w-10">No</th>
                        <th class="{{ $thClass }}">Kode Agen</th>
                        <th class="{{ $thClass }}">Nama Agen</th>
                        <th class="{{ $thClass }}">Wilayah</th>
                        <th class="{{ $thClass }}">Rute Jurusan</th>
                        <th class="{{ $thClass }} text-right">Langganan</th>
                        <th class="{{ $thClass }} text-right">Konsinyasi</th>
                        <th class="{{ $thClass }} text-right">Perkenalan</th>
                        <th class="{{ $thClass }} text-right">Gratis</th>
                        <th class="{{ $thClass }} text-right">Total Kirim</th>
                        @if(!$isPrint)<th class="print:hidden {{ $thClass }} text-center w-10"></th>@endif
                    </tr>
                </thead>
                <tbody class="{{ $tbodyClass }}">
                    @forelse($agenBesarRows as $idx => $ab)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="{{ $tdClass }} text-center text-slate-500">{{ $idx + 1 }}</td>
                            <td class="{{ $tdClass }} font-mono font-bold text-kp-blue-700">{{ $ab->kode_agen }}</td>
                            <td class="{{ $tdClass }} font-semibold text-slate-900">{{ $ab->nama_agen }}</td>
                            <td class="{{ $tdClass }}">{{ $ab->wilayah_nama }}</td>
                            <td class="{{ $tdClass }} font-mono">Rute {{ $ab->jurusan_kode }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($ab->langganan, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono font-semibold text-kp-blue-700 tabular-nums">{{ number_format($ab->konsinyasi, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($ab->pengenalan, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono tabular-nums">{{ number_format($ab->gratis, 0, ',', '.') }}</td>
                            <td class="{{ $tdClass }} text-right font-mono font-bold text-slate-900 tabular-nums">{{ number_format($ab->kirim, 0, ',', '.') }} eks</td>
                            @if(!$isPrint)
                                <td class="print:hidden {{ $tdClass }} text-center" x-data="{ open: false }" :class="{ 'relative z-50': open }">
                                    <div class="relative inline-block text-left" @click.outside="open = false">
                                        <button type="button" @click="open = !open" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer" title="Pilihan Aksi">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.5" /><circle cx="12" cy="12" r="1.5" /><circle cx="12" cy="19" r="1.5" /></svg>
                                        </button>
                                        <div x-cloak x-show="open" x-transition.duration.150ms class="absolute right-0 {{ $loop->remaining < 2 && $loop->count > 2 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }} w-48 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 text-left">
                                            <a href="{{ route('sirkulasi.tabel.agen', ['search' => $ab->kode_agen]) }}" @click="open = false" class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <span>Detail Agen</span>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isPrint ? 10 : 11 }}" class="py-10 text-center text-slate-500 text-sm">Tidak ada data agen besar yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="{{ $tfootClass }}">
                    <tr>
                        <td colspan="5" class="{{ $tfClass }} text-right font-sans uppercase text-xs font-bold text-slate-700">Total Agen Besar:</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totalLanggananBesar, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right text-kp-blue-700">{{ number_format($totalKonsinyasiBesar, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totalPengenalanBesar, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right">{{ number_format($totalGratisBesar, 0, ',', '.') }}</td>
                        <td class="{{ $tfClass }} text-right font-bold text-kp-blue-700">{{ number_format($totalJatahBesar, 0, ',', '.') }} eks</td>
                        @if(!$isPrint)<td class="print:hidden"></td>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@else
    <div class="bg-white border border-slate-200 rounded-xl p-8 text-center my-6">
        <p class="text-slate-600 font-semibold">Format laporan tidak ditemukan atau belum dipilih.</p>
        <a href="{{ route('sirkulasi.cetak.pemasaran', ['tab' => 'agen-besar']) }}" class="mt-3 inline-flex items-center px-4 py-2 bg-[#0E527B] text-white text-xs font-semibold rounded-lg shadow-xs hover:bg-[#07334F] transition">
            Kembali ke Laporan Agen Besar
        </a>
    </div>
@endif
