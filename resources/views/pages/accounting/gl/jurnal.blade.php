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

        @php
            $hasActiveFilter = request()->filled('q')
                || (request()->filled('gab') && request('gab') !== 'all')
                || (request()->filled('sumber') && request('sumber') !== 'all')
                || (request()->filled('status') && request('status') !== 'all')
                || ($range !== 'today');
            $presets = [
                'today'      => 'Hari Ini',
                '7days'      => '7 Hari Terakhir',
                'month'      => 'Bulan Ini',
                '30days'     => '30 Hari Terakhir',
                'last_month' => 'Bulan Lalu',
                'year'       => 'Tahun Ini',
                'all'        => 'Semua Periode',
            ];
            $preservedFilters = request()->only(['q', 'gab', 'sumber', 'status']);
        @endphp

        <!-- Header Halaman (Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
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
                <a href="{{ route('accounting.gl.jurnal.cetak', array_merge(request()->only(['q', 'sumber', 'gab', 'status', 'dari', 'sampai']), ['range' => $range])) }}" target="_blank"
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

        <!-- 3. Toolbar Filter Lengkap Terpadu (Flat Flex Siblings, Anti-Overlap, Default Harian) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form id="formFilterJurnal" method="GET" action="{{ route('accounting.gl.jurnal') }}" class="hidden">
                <input type="hidden" name="range" value="{{ $range }}">
                @if($range === 'custom')
                    <input type="hidden" name="dari" value="{{ $dari }}">
                    <input type="hidden" name="sampai" value="{{ $sampai }}">
                @endif
            </form>

            <div class="flex flex-wrap xl:flex-nowrap items-end gap-2">
                <div class="w-full md:flex-1 md:min-w-[140px]">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5 whitespace-nowrap">Cari Jurnal</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="q" form="formFilterJurnal" value="{{ request('q') }}" placeholder="No / bukti..." 
                               class="w-full h-11 pl-8 pr-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    </div>
                </div>

                <div class="w-full md:flex-1 md:min-w-[145px]">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5 whitespace-nowrap">Tipe GAB</label>
                    <select name="gab" form="formFilterJurnal" data-placeholder="Semua..." class="js-coa-select w-full h-11 px-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('gab', 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                        @foreach(($gabMap ?? \App\Models\JurnalUmum::gabLabelMap()) as $gabCode => $gabDesc)
                            <option value="{{ $gabCode }}"
                                    data-code="{{ $gabCode }}"
                                    data-name="{{ $gabDesc }}"
                                    {{ strtoupper((string) request('gab')) === $gabCode ? 'selected' : '' }}>
                                {{ $gabCode }} - {{ $gabDesc }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-[122px] shrink-0">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5 whitespace-nowrap">Sumber</label>
                    <select name="sumber" form="formFilterJurnal" class="w-full h-11 px-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('sumber', 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                        <option value="iklan" {{ request('sumber') === 'iklan' ? 'selected' : '' }}>Iklan</option>
                        <option value="sirkulasi" {{ request('sumber') === 'sirkulasi' ? 'selected' : '' }}>Sirkulasi</option>
                        <option value="kasir" {{ request('sumber') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                        <option value="penyusutan" {{ request('sumber') === 'penyusutan' ? 'selected' : '' }}>Penyusutan</option>
                        <option value="akrual" {{ request('sumber') === 'akrual' ? 'selected' : '' }}>Akrual</option>
                        <option value="manual" {{ request('sumber') === 'manual' ? 'selected' : '' }}>Manual</option>
                    </select>
                </div>

                <div class="w-full sm:w-[108px] shrink-0">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5 whitespace-nowrap">Status</label>
                    <select name="status" form="formFilterJurnal" class="w-full h-11 px-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                        <option value="posted" {{ request('status') === 'posted' ? 'selected' : '' }}>Posted</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draf</option>
                        <option value="reversed" {{ request('status') === 'reversed' ? 'selected' : '' }}>Dibalik</option>
                    </select>
                </div>

                <!-- Pemilih Periode tepat di samping Status -->
                <div class="relative w-full sm:w-auto shrink-0" x-data="{ openPeriod: false }" @click.away="openPeriod = false">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5 whitespace-nowrap">Periode</label>
                    <button type="button"
                            @click="openPeriod = !openPeriod"
                            class="w-full sm:w-auto h-11 px-2.5 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 shadow-2xs flex items-center justify-between gap-1.5 transition cursor-pointer select-none whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 min-w-0">
                            <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span class="font-bold text-slate-900 text-xs">{{ $rangeTitle }}</span>
                            @if(!empty($rangeSub))
                                <span class="text-slate-300 font-normal">&bull;</span>
                                <span class="text-slate-600 font-normal text-xs whitespace-nowrap">{{ $rangeSub }}</span>
                            @endif
                        </span>
                        <svg :class="{ 'rotate-180': openPeriod }" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <!-- Popover Pilih Periode & Tanggal Sendiri -->
                    <div x-cloak
                         x-show="openPeriod"
                         x-transition.duration.150ms
                         class="absolute right-0 top-full mt-1.5 w-80 bg-white rounded-xl shadow-xl border border-slate-200 z-50 p-3.5">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-100 mb-2.5">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Pilih Periode</span>
                            @if($range !== 'today')
                                <a href="{{ route('accounting.gl.jurnal', array_merge($preservedFilters, ['range' => 'today'])) }}"
                                   class="text-xs font-semibold text-kp-blue-700 hover:underline">
                                    Hari Ini
                                </a>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-1.5 mb-3">
                            @foreach($presets as $key => $title)
                                @php $isActive = ($range === $key); @endphp
                                <a href="{{ route('accounting.gl.jurnal', array_merge($preservedFilters, ['range' => $key])) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-lg text-sm transition {{ $isActive ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold' : 'text-slate-700 font-normal hover:bg-slate-50 border border-transparent hover:border-slate-200' }} {{ $key === 'all' ? 'col-span-2' : '' }}">
                                    <span>{{ $title }}</span>
                                    @if($isActive)
                                        <svg class="w-3.5 h-3.5 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    @endif
                                </a>
                            @endforeach
                        </div>

                        <div class="border-t border-slate-100 my-2.5"></div>

                        <div>
                            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Pilih Tanggal Sendiri</div>
                            <form method="GET" action="{{ route('accounting.gl.jurnal') }}" class="space-y-2.5">
                                <input type="hidden" name="range" value="custom">
                                @if(request()->filled('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
                                @if(request()->filled('gab') && request('gab') !== 'all')<input type="hidden" name="gab" value="{{ request('gab') }}">@endif
                                @if(request()->filled('sumber') && request('sumber') !== 'all')<input type="hidden" name="sumber" value="{{ request('sumber') }}">@endif
                                @if(request()->filled('status') && request('status') !== 'all')<input type="hidden" name="status" value="{{ request('status') }}">@endif

                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Dari Tanggal</label>
                                        <input type="date" name="dari" value="{{ $dari }}" required
                                               class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sampai Tanggal</label>
                                        <input type="date" name="sampai" value="{{ $sampai }}" required
                                               class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 transition shadow-2xs" />
                                    </div>
                                </div>
                                <button type="submit"
                                        class="w-full h-11 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white rounded-xl text-sm font-bold flex items-center justify-center gap-1.5 transition cursor-pointer shadow-xs">
                                    <span>Tampilkan</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Tombol Cari & Reset -->
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="submit" form="formFilterJurnal" class="h-11 px-3 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer" title="Cari Data">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Cari</span>
                    </button>
                    @if($hasActiveFilter)
                        <a href="{{ route('accounting.gl.jurnal') }}" class="h-11 px-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition inline-flex items-center justify-center whitespace-nowrap" title="Reset ke Hari Ini">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </div>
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

        <!-- Pure Tabel Jurnal Umum Berpasangan -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[350px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 uppercase text-xs tracking-wider font-semibold whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5 text-center w-24">NOJRL</th>
                            <th class="py-3 px-3.5">Tgl Entry / Transaksi</th>
                            <th class="py-3 px-3.5">GAB / Sumber</th>
                            <th class="py-3 px-3.5">No. Referensi / Bukti</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-right w-36">Total Transaksi (Rp)</th>
                            <th class="py-3 px-3.5 text-center w-28">Status</th>
                            <th class="py-3 px-3.5 text-center w-36">Kontrol Audit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($jurnalList as $key => $jurnal)
                            @php
                                $tglEntryFmt = \Carbon\Carbon::parse($jurnal->effective_tanggal_entry)->format('d/m/y');
                                $tglTrxFmt = \Carbon\Carbon::parse($jurnal->tanggal)->format('d/m/y');
                                $gabCode = $jurnal->kode_jurnal_gab ?: strtoupper($jurnal->sumber ?: 'AUTO');
                                $hasDetails = $jurnal->details && $jurnal->details->count() > 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-3.5 text-center text-sm text-slate-500 font-mono tabular-nums">{{ $jurnalList->firstItem() + $key }}</td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-center">
                                    <div class="font-bold text-kp-blue-700" title="{{ $jurnal->no_jurnal }}">{{ $jurnal->nojrl_formatted }}</div>
                                    @if($jurnal->reversalOf)
                                        <span class="block text-xs font-normal text-kp-blue-600 mt-0.5">Pembalik {{ $jurnal->reversalOf->nojrl_formatted }}</span>
                                    @elseif($jurnal->reversedBy)
                                        <span class="block text-xs font-normal text-rose-600 mt-0.5">Dibalik: {{ $jurnal->reversedBy->nojrl_formatted }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap font-mono tabular-nums text-xs">
                                    <div class="font-semibold text-slate-800">{{ $tglEntryFmt }} <span class="font-normal text-slate-500">(Entry)</span></div>
                                    <div class="text-slate-500 mt-0.5">{{ $tglTrxFmt }} <span class="text-slate-400">(Trx)</span></div>
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <span class="inline-block font-mono text-xs font-bold px-2 py-0.5 rounded-md {{ in_array($gabCode, ['JP_I', 'BY_I', 'CN_I']) ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' : 'bg-white text-slate-700 border border-slate-300' }}"
                                          title="{{ $gabMap[$gabCode] ?? ($jurnal->sumber ?: 'Auto') }}">
                                        {{ $gabCode }}
                                    </span>
                                    <div class="text-[11px] uppercase text-slate-500 mt-0.5 font-medium">
                                        {{ $jurnal->sumber ?: 'Auto' }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-sm text-slate-600">{{ $jurnal->referensi ?: '-' }}</td>
                                <td class="py-3.5 px-3.5 max-w-xs truncate" title="{{ $jurnal->keterangan }}">{{ $jurnal->keterangan }}</td>
                                <td class="py-3.5 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">
                                    Rp {{ number_format($jurnal->total_debet, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($jurnal->status === 'draft')
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200">
                                            Draf
                                        </span>
                                    @elseif($jurnal->reversed_by_jurnal_id)
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-300">
                                            Dibalik
                                        </span>
                                    @else
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Posted
                                        </span>
                                        @if($jurnal->approved_by)
                                            <span class="block text-xs text-slate-500 mt-0.5">Terverifikasi</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    @if($jurnal->status === 'draft')
                                        <form method="POST" action="{{ route('accounting.gl.jurnal.approve', $jurnal->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-lg text-xs font-bold transition cursor-pointer">
                                                Setujui &amp; Posting
                                            </button>
                                        </form>
                                    @elseif($jurnal->status === 'posted' && !$jurnal->reversed_by_jurnal_id && $jurnal->tipe !== 'pembalik' && !$jurnal->reversal_of_jurnal_id)
                                        <button type="button"
                                                @click="openReverse({{ $jurnal->id }}, @js($jurnal->no_jurnal))"
                                                class="px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition cursor-pointer">
                                            Jurnal Pembalik
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400">Final</span>
                                    @endif
                                </td>
                            </tr>
                            @if($hasDetails)
                                <tr class="bg-slate-50/40">
                                    <td colspan="9" class="p-3 pl-12">
                                        <table class="text-xs no-brand-table sub-table" style="width: 1445px; table-layout: fixed;">
                                            <colgroup>
                                                <col style="width: 68px;">
                                                <col style="width: 68px;">
                                                <col style="width: 200px;">
                                                <col style="width: 190px;">
                                                <col style="width: 210px;">
                                                <col style="width: 200px;">
                                                <col style="width: 52px;">
                                                <col style="width: 105px;">
                                                <col style="width: 105px;">
                                                <col style="width: 192px;">
                                                <col style="width: 55px;">
                                            </colgroup>
                                            <thead>
                                                <tr class="text-slate-500 border-b border-slate-200">
                                                    <th class="py-1.5 px-2 text-left font-semibold whitespace-nowrap">Tgl Entry</th>
                                                    <th class="py-1.5 px-2 text-left font-semibold whitespace-nowrap">Tgl Trx</th>
                                                    <th class="py-1.5 px-2 text-left font-semibold whitespace-nowrap">Kode Perkiraan</th>
                                                    <th class="py-1.5 px-2 text-left font-semibold whitespace-nowrap">Nomor Bukti</th>
                                                    <th class="py-1.5 px-2 text-left font-semibold whitespace-nowrap">Nama Perkiraan</th>
                                                    <th class="py-1.5 px-2 text-left font-semibold whitespace-nowrap">Pemasang / Agen / Pihak</th>
                                                    <th class="py-1.5 px-2 text-center font-semibold whitespace-nowrap">Level</th>
                                                    <th class="py-1.5 px-2 text-right font-semibold whitespace-nowrap">Debet (Rp)</th>
                                                    <th class="py-1.5 px-2 text-right font-semibold whitespace-nowrap">Kredit (Rp)</th>
                                                    <th class="py-1.5 px-2 text-left font-semibold whitespace-nowrap">Keterangan</th>
                                                    <th class="py-1.5 px-2 text-center font-semibold whitespace-nowrap">Nojrl</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach($jurnal->details as $d)
                                                    @php
                                                        $lvlDetail = $d->akunPerkiraan?->level ?? \App\Models\AkunPerkiraan::deriveLevelFromKode((string) $d->kode_perkiraan);
                                                        $tglTrxBaris = \Carbon\Carbon::parse($d->effective_tanggal_transaksi)->format('d/m/y');
                                                        $isKredit = (float) $d->kredit > 0 && (float) $d->debet == 0;
                                                        $partnerLabel = $d->effective_partner;
                                                    @endphp
                                                    <tr>
                                                        <td class="py-1.5 px-2 font-mono tabular-nums text-slate-600 whitespace-nowrap">{{ $tglEntryFmt }}</td>
                                                        <td class="py-1.5 px-2 font-mono tabular-nums text-slate-600 whitespace-nowrap">{{ $tglTrxBaris }}</td>
                                                        <td class="py-1.5 px-2 font-mono tabular-nums whitespace-nowrap {{ $isKredit ? 'pl-5 text-slate-500' : 'text-slate-800 font-medium' }}">{{ $d->kode_perkiraan }}</td>
                                                        <td class="py-1.5 px-2 font-mono tabular-nums text-slate-700 whitespace-nowrap">{{ $d->effective_nomor_bukti }}</td>
                                                        <td class="py-1.5 px-2 truncate {{ $isKredit ? 'pl-5 text-slate-500' : 'text-slate-800' }}" title="{{ $d->nama_perkiraan }}">{{ $d->nama_perkiraan }}</td>
                                                        <td class="py-1.5 px-2 truncate {{ $partnerLabel ? 'font-medium text-kp-blue-700' : 'text-slate-400' }}" title="{{ $partnerLabel ?: '-' }}">{{ $partnerLabel ?: '-' }}</td>
                                                        <td class="py-1.5 px-2 text-center font-mono tabular-nums text-slate-600 whitespace-nowrap">{{ $lvlDetail }}</td>
                                                        <td class="py-1.5 px-2 text-right font-mono tabular-nums text-slate-800 whitespace-nowrap">{{ (float) $d->debet > 0 ? number_format($d->debet, 0, ',', '.') : '-' }}</td>
                                                        <td class="py-1.5 px-2 text-right font-mono tabular-nums text-slate-800 whitespace-nowrap">{{ (float) $d->kredit > 0 ? number_format($d->kredit, 0, ',', '.') : '-' }}</td>
                                                        <td class="py-1.5 px-2 truncate text-slate-600" title="{{ $d->effective_keterangan }}">{{ $d->effective_keterangan }}</td>
                                                        <td class="py-1.5 px-2 text-center font-mono tabular-nums text-slate-500 whitespace-nowrap">{{ $d->nojrl_formatted }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-400 text-sm">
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

        <!-- Modal Jurnal Pembalik -->
        <div x-show="modalReverse" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="modalReverse = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-xl shadow-xl p-6 border border-slate-200">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Buat Jurnal Pembalik</h3>
                            <p class="text-xs text-slate-500 mt-0.5 font-mono tabular-nums" x-text="'Referensi: ' + reverseNoJurnal"></p>
                        </div>
                        <button type="button" @click="modalReverse = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                    <form method="POST" :action="reverseAction"
                          onsubmit="return confirmSubmit(this, event, { title: 'Buat Jurnal Pembalik?', text: 'Apakah Anda yakin ingin membuat jurnal pembalik untuk <strong>' + reverseNoJurnal + '</strong>? Posisi Debet & Kredit akan dibalik secara permanen.', theme: 'rose', icon: 'warning', confirmText: 'Ya, Buat Jurnal Pembalik' })"
                          class="space-y-4 mt-4">
                        @csrf
                        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-700">
                            Jurnal yang sudah diposting tidak dapat dihapus demi menjaga riwayat pembukuan. Sistem akan membuat <strong>jurnal pembalik</strong> (membalik posisi Debet &harr; Kredit) dengan nominal yang sama.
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

