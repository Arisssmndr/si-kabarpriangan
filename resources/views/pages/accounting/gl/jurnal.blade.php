<x-app-layout>
    <div class="space-y-5" x-data="{
        modalReverse: false,
        reverseAction: '',
        reverseNoJurnal: '',
        openReverse(id, noJurnal) {
            this.reverseAction = '{{ url('/accounting/gl/jurnal') }}/' + id + '/reverse';
            this.reverseNoJurnal = noJurnal;
            this.modalReverse = true;
        }
    }">

        <!-- Header Halaman (Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Jurnal Umum (General Ledger)
                        </h1>
                        <span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            Buku Besar
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Pencatatan berpasangan seluruh transaksi penjualan, kasir, dan penyesuaian.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ route('accounting.gl.jurnal.cetak', request()->only(['q', 'sumber', 'gab', 'status', 'dari', 'sampai'])) }}" target="_blank"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs sm:text-sm font-bold rounded-xl shadow-2xs transition cursor-pointer">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Jurnal</span>
                </a>
                <a href="{{ route('accounting.gl.memorial') }}"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    <span>Input Jurnal Memorial</span>
                </a>
            </div>
        </div>

        <!-- 2. KPI / Metrics Ribbon (Palet 60-30-10) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Total Jurnal</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">{{ number_format($stats['total_jurnal'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Entri transaksi buku</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Total Nilai Debit</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">Rp {{ number_format($stats['total_nominal'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Volume transaksi posted aktif</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Status Posted</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">{{ number_format($stats['posted_count'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Tervalidasi &amp; terkunci GL</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Draf / Penyesuaian</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 tracking-tight">{{ number_format($stats['draft_count'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-1">Menunggu konfirmasi final</span>
            </div>
        </div>

        <!-- 3. Toolbar Pencarian & Filter Mandiri (12-Col Grid) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('accounting.gl.jurnal') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-4 items-end">
                <div class="sm:col-span-12 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Jurnal</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="No jurnal, bukti, pemasang/agen..." 
                               class="w-full h-11 pl-10 pr-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    </div>
                </div>
                <div class="sm:col-span-6 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tipe Jurnal (GAB)</label>
                    <select name="gab" data-placeholder="Cari tipe GAB..." class="js-coa-select w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('gab', 'all') === 'all' ? 'selected' : '' }}>Semua GAB</option>
                        @foreach(($gabMap ?? \App\Models\JurnalUmum::gabLabelMap()) as $gabCode => $gabDesc)
                            <option value="{{ $gabCode }}"
                                    data-code="{{ $gabCode }}"
                                    data-name="{{ $gabDesc }}"
                                    {{ request('gab') === $gabCode ? 'selected' : '' }}>
                                {{ $gabCode }} - {{ $gabDesc }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-6 lg:col-span-1">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Sumber</label>
                    <select name="sumber" class="w-full h-11 px-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('sumber', 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                        <option value="iklan" {{ request('sumber') === 'iklan' ? 'selected' : '' }}>Iklan</option>
                        <option value="sirkulasi" {{ request('sumber') === 'sirkulasi' ? 'selected' : '' }}>Sirkulasi</option>
                        <option value="kasir" {{ request('sumber') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                        <option value="penyusutan" {{ request('sumber') === 'penyusutan' ? 'selected' : '' }}>Penyusutan</option>
                        <option value="akrual" {{ request('sumber') === 'akrual' ? 'selected' : '' }}>Akrual</option>
                        <option value="manual" {{ request('sumber') === 'manual' ? 'selected' : '' }}>Manual</option>
                    </select>
                </div>
                <div class="sm:col-span-6 lg:col-span-1">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
                    <select name="status" class="w-full h-11 px-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                        <option value="posted" {{ request('status') === 'posted' ? 'selected' : '' }}>Posted</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draf</option>
                    </select>
                </div>
                <div class="sm:col-span-6 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Dari Tanggal</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" 
                           class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs font-mono tabular-nums" />
                </div>
                <div class="sm:col-span-6 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Sampai Tanggal</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" 
                           class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs font-mono tabular-nums" />
                </div>
                <div class="sm:col-span-12 lg:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer" title="Cari Data">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Cari</span>
                    </button>
                    @if(request()->hasAny(['q', 'sumber', 'gab', 'status', 'dari', 'sampai']))
                        <a href="{{ route('accounting.gl.jurnal') }}" class="h-11 px-3.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center" title="Reset Filter">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if(session('success'))
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 rounded-xl text-sm font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Pure Tabel Jurnal Umum Berpasangan (Sejajar & Tanpa Duplikasi) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[350px]">
                <table class="w-full min-w-[960px] table-fixed text-left text-sm border-collapse">
                    <colgroup>
                        <col class="w-[15%]">
                        <col class="w-[19%]">
                        <col class="w-[16%]">
                        <col class="w-[13%]">
                        <col class="w-[17%]">
                        <col class="w-[10%]">
                        <col class="w-[10%]">
                    </colgroup>
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 uppercase text-xs tracking-wider font-semibold">
                        <tr>
                            <th class="py-3 px-3.5">Kode Perkiraan</th>
                            <th class="py-3 px-3.5">Nama Perkiraan</th>
                            <th class="py-3 px-3.5">Pemasang / Agen / Pihak</th>
                            <th class="py-3 px-3.5">Nomor Bukti</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-right">Debet (Rp)</th>
                            <th class="py-3 px-3.5 text-right">Kredit (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-700">
                        @forelse($jurnalList as $key => $jurnal)
                            @php
                                $tglEntryFmt = \Carbon\Carbon::parse($jurnal->effective_tanggal_entry)->format('d/m/y');
                                $tglTrxFmt = \Carbon\Carbon::parse($jurnal->tanggal)->format('d/m/y');
                                $gabCode = $jurnal->kode_jurnal_gab ?: strtoupper($jurnal->sumber ?: 'AUTO');
                                $hasDetails = $jurnal->details && $jurnal->details->count() > 0;
                            @endphp
                            <!-- Baris Header Transaksi Jurnal (Ditampilkan Sekali per Nomor Jurnal) -->
                            <tr class="bg-slate-50/90 border-t {{ $loop->first ? 'border-t-0' : 'border-t-slate-300' }} border-b border-slate-200">
                                <td colspan="7" class="py-2.5 px-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 min-w-0">
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-white border border-slate-200 text-xs font-mono tabular-nums text-slate-500">
                                                {{ $jurnalList->firstItem() + $key }}
                                            </span>
                                            <span class="font-bold text-kp-blue-700 font-mono tabular-nums text-sm">
                                                {{ $jurnal->no_jurnal }}
                                            </span>
                                            <span class="inline-flex items-center font-mono text-xs font-bold px-2 py-0.5 rounded-md {{ in_array($gabCode, ['JP_I', 'BY_I', 'CN_I']) ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' : 'bg-white text-slate-700 border border-slate-300' }}"
                                                  title="{{ $gabMap[$gabCode] ?? ($jurnal->sumber ?: 'Auto') }} (Buku ID {{ $jurnal->jurnal_id_kode ?? \App\Models\JurnalUmum::resolveJurnalIdFromGab($gabCode) }})">
                                                {{ $gabCode }}
                                            </span>
                                            <span class="text-xs font-medium text-slate-600 hidden xl:inline">
                                                {{ $gabMap[$gabCode] ?? ucfirst($jurnal->sumber ?: 'Auto') }}
                                            </span>
                                            <span class="text-slate-300">|</span>
                                            <span class="text-xs text-slate-600 font-mono tabular-nums" title="Tgl Entry GL / Tgl Transaksi">
                                                <span class="font-semibold text-slate-800">Entry {{ $tglEntryFmt }}</span>
                                                <span class="text-slate-400 mx-0.5">&bull;</span>
                                                <span>Trx {{ $tglTrxFmt }}</span>
                                            </span>
                                            @if($jurnal->reversalOf)
                                                <span class="text-xs font-medium text-kp-blue-600">Pembalik {{ $jurnal->reversalOf->no_jurnal }}</span>
                                            @elseif($jurnal->reversedBy)
                                                <span class="text-xs font-medium text-rose-600">Dibalik: {{ $jurnal->reversedBy->no_jurnal }}</span>
                                            @endif
                                            @if($jurnal->keterangan)
                                                <span class="text-xs text-slate-600 truncate max-w-md" title="{{ $jurnal->keterangan }}">
                                                    &mdash; {{ $jurnal->keterangan }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-2.5 shrink-0 ml-auto">
                                            <span class="text-sm font-bold text-slate-900 font-mono tabular-nums">
                                                Rp {{ number_format($jurnal->total_debet, 0, ',', '.') }}
                                            </span>
                                            @if($jurnal->status === 'draft')
                                                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200">
                                                    Draf
                                                </span>
                                                <form method="POST" action="{{ route('accounting.gl.jurnal.approve', $jurnal->id) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-3 py-1 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-lg text-xs font-bold transition cursor-pointer">
                                                        Setujui &amp; Posting
                                                    </button>
                                                </form>
                                            @elseif($jurnal->reversed_by_jurnal_id)
                                                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-300">
                                                    Dibalik
                                                </span>
                                            @else
                                                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                                    Posted
                                                </span>
                                                @if($jurnal->tipe !== 'pembalik' && !$jurnal->reversal_of_jurnal_id)
                                                    <button type="button"
                                                            @click="openReverse({{ $jurnal->id }}, @js($jurnal->no_jurnal))"
                                                            class="px-2.5 py-1 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition cursor-pointer">
                                                        Jurnal Pembalik
                                                    </button>
                                                @else
                                                    <span class="text-xs text-slate-400 px-1">Final</span>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Baris Detail Akun & Partner (Sejajar Penuh Antar Seluruh Jurnal) -->
                            @if($hasDetails)
                                @php
                                    $distinctPairs = $jurnal->details->pluck('no_jurnal_baris')->filter()->unique()->count();
                                @endphp
                                @foreach($jurnal->details as $d)
                                    @php
                                        $lvlDetail = $d->akunPerkiraan?->level ?? \App\Models\AkunPerkiraan::deriveLevelFromKode((string) $d->kode_perkiraan);
                                        $tglTrxBaris = \Carbon\Carbon::parse($d->effective_tanggal_transaksi)->format('d/m/y');
                                        $isKredit = (float) $d->kredit > 0 && (float) $d->debet == 0;
                                        $partnerLabel = $d->effective_partner;
                                        $ketBarisClean = trim((string) ($d->keterangan_baris ?? ''));
                                        $ketHeaderClean = trim((string) ($jurnal->keterangan ?? ''));
                                        $showKetBaris = ($ketBarisClean !== '' && $ketBarisClean !== $ketHeaderClean)
                                            ? $ketBarisClean
                                            : ($partnerLabel ? '-' : ($loop->first ? ($ketBarisClean ?: '-') : '-'));
                                    @endphp
                                    <tr class="hover:bg-kp-blue-50/20 border-b border-slate-100 transition align-top">
                                        <td class="py-2.5 px-3.5 font-mono tabular-nums text-xs {{ $isKredit ? 'pl-6 text-slate-500' : 'text-slate-900 font-semibold' }}">
                                            <div class="break-all">{{ $d->kode_perkiraan }}</div>
                                            <span class="inline-block mt-0.5 text-[11px] font-normal text-slate-400">
                                                Lv {{ $lvlDetail }}@if($distinctPairs > 1 && $d->no_jurnal_baris) &bull; Pasangan #{{ $d->no_jurnal_baris }}@endif
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3.5 text-xs leading-snug break-words {{ $isKredit ? 'pl-6 text-slate-600' : 'text-slate-900 font-medium' }}">
                                            {{ $d->nama_perkiraan }}
                                        </td>
                                        <td class="py-2.5 px-3.5 text-xs leading-snug break-words">
                                            @if($partnerLabel)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-kp-blue-50/80 text-kp-blue-800 border border-kp-blue-200/80 font-medium break-words">
                                                    {{ $partnerLabel }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3.5 font-mono tabular-nums text-xs text-kp-blue-700 font-medium break-all">
                                            @if(str_starts_with((string) $d->effective_nomor_bukti, 'CN-'))
                                                <span class="inline-block px-1 py-0.2 rounded bg-kp-blue-50 border border-kp-blue-200 text-[10px] font-bold mr-0.5">CN</span>
                                            @endif
                                            {{ $d->effective_nomor_bukti }}
                                            @if($tglTrxBaris !== $tglTrxFmt)
                                                <span class="block text-[11px] font-normal text-slate-400 mt-0.5">Trx {{ $tglTrxBaris }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3.5 text-xs text-slate-600 leading-snug break-words">
                                            {{ $showKetBaris }}
                                        </td>
                                        <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs {{ (float) $d->debet > 0 ? 'font-semibold text-slate-900' : 'text-slate-300' }}">
                                            {{ (float) $d->debet > 0 ? number_format($d->debet, 0, ',', '.') : '-' }}
                                        </td>
                                        <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs {{ (float) $d->kredit > 0 ? 'font-semibold text-slate-900' : 'text-slate-300' }}">
                                            {{ (float) $d->kredit > 0 ? number_format($d->kredit, 0, ',', '.') : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr class="border-b border-slate-100">
                                    <td class="py-2.5 px-3.5 text-xs text-slate-400" colspan="3">Rincian baris perkiraan belum tersedia</td>
                                    <td class="py-2.5 px-3.5 font-mono text-xs text-slate-600">{{ $jurnal->referensi ?: '-' }}</td>
                                    <td class="py-2.5 px-3.5 text-xs text-slate-600">{{ $jurnal->keterangan }}</td>
                                    <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs font-semibold text-slate-900">{{ number_format($jurnal->total_debet, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs font-semibold text-slate-900">{{ number_format($jurnal->total_kredit, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 text-sm">
                                    Belum ada jurnal umum yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-3 border-t border-slate-200">
                {{ $jurnalList->links() }}
            </div>
        </div>

        <!-- Modal Jurnal Pembalik (Reversal) -->
        <div x-show="modalReverse" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="modalReverse = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-xl shadow-xl p-6 border border-slate-200">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Buat Jurnal Pembalik (Reversal)</h3>
                            <p class="text-xs text-slate-500 mt-0.5 font-mono tabular-nums" x-text="'Referensi: ' + reverseNoJurnal"></p>
                        </div>
                        <button type="button" @click="modalReverse = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                    <form method="POST" :action="reverseAction" class="space-y-4 mt-4">
                        @csrf
                        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-700">
                            Sesuai prinsip <strong>Immutable General Ledger</strong>, jurnal yang sudah diposting tidak dihapus. Sistem akan membuat jurnal lawan (Debet &harr; Kredit) dengan nilai identik.
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Alasan Koreksi / Pembalikan</label>
                            <textarea name="alasan" rows="3" required minlength="3" placeholder="Contoh: Koreksi nominal atau salah pos akun..."
                                      class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600"></textarea>
                        </div>
                        <div class="pt-2 flex gap-2">
                            <button type="submit" class="flex-1 h-11 bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm rounded-xl shadow-xs transition cursor-pointer">
                                Buat Jurnal Pembalik
                            </button>
                            <button type="button" @click="modalReverse = false" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm rounded-xl transition cursor-pointer">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>

