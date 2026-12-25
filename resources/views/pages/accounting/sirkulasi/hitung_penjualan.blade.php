<x-app-layout>
    <div class="space-y-5">

        <!-- Header Halaman Bersih (Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Hitung Penjualan Sirkulasi
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Perhitungan omset koran bulanan dan sinkronisasi piutang agen ke GL.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($sudahDihitung)
                    <div class="text-xs sm:text-sm font-semibold text-kp-blue-700 bg-kp-blue-50 px-3 py-2 rounded-xl border border-kp-blue-200 flex items-center gap-1.5 whitespace-nowrap"
                         title="Nomor Jurnal: {{ $logHitung?->nomor_jurnal ?? 'Terekam GL' }}">
                        <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        <span>Sudah Diposting</span>
                    </div>
                @elseif($sudahDitarik ?? false)
                    <div class="text-xs sm:text-sm font-semibold text-kp-blue-700 bg-kp-blue-50 px-3 py-2 rounded-xl border border-kp-blue-200 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-kp-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        <span>Sudah Ditarik</span>
                    </div>
                @else
                    <div class="text-xs sm:text-sm font-semibold text-slate-600 bg-slate-100 px-3 py-2 rounded-xl border border-slate-200 flex items-center gap-1.5 whitespace-nowrap">
                        <span>Belum Ditarik</span>
                    </div>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="bg-white border border-slate-200 border-l-4 border-l-kp-blue-600 rounded-xl px-4 py-3 shadow-xs flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-800">
                    <span class="w-2 h-2 rounded-full bg-kp-blue-600 shrink-0"></span>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600 text-base font-bold cursor-pointer">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" class="bg-white border border-slate-200 border-l-4 border-l-rose-500 rounded-xl px-4 py-3 shadow-xs flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 text-sm font-semibold text-rose-700">
                    <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600 text-base font-bold cursor-pointer">&times;</button>
            </div>
        @endif

        @php
            $mode = $mode ?? 'bulanan';
            $tanggalPilihan = $tanggalPilihan ?? now('Asia/Jakarta')->toDateString();
            $postedDailyCount = count($postedDailyDates ?? []);
            $periodeAlertLabel = $mode === 'harian'
                ? \Carbon\Carbon::parse($tanggalPilihan)->translatedFormat('d F Y')
                : \Carbon\Carbon::parse($bulanPilihan . '-01')->isoFormat('MMMM Y');
        @endphp
        @if($isFutureMonth ?? false)
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'rose',
                'title'   => "Belum Masuk Periode Penarikan ({$periodeAlertLabel})",
                'message' => $mode === 'harian' ? 'Data tanggal mendatang belum dapat ditarik ke Akuntansi.' : 'Data bulan mendatang belum dapat ditarik ke Akuntansi.',
            ])
        @elseif($isNotClosed ?? false)
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'amber',
                'title'   => "Belum Ditutup Sirkulasi ({$periodeAlertLabel})",
                'message' => 'Data tanggal ini belum ditutup / melewati cut-off Sirkulasi. Tutup data harian terlebih dahulu sebelum ditarik ke Akuntansi.',
            ])
        @elseif($sudahDihitung)
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'blue',
                'title'   => "Sudah Diposting ke Jurnal ({$periodeAlertLabel})",
                'message' => $mode === 'harian'
                    ? 'Omset sirkulasi tanggal ini sudah ditarik dan dibukukan ke Jurnal Umum.'
                    : 'Omset sirkulasi bulan ini sudah ditarik dan dibukukan ke Jurnal Umum.',
                'badge'   => $logHitung?->nomor_jurnal ?? 'Terekam GL',
            ])
        @elseif($sudahDitarik ?? false)
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'blue',
                'title'   => "Sudah ditarik ({$periodeAlertLabel})",
                'message' => ($logTarik?->total_faktur ?? $daftarAgen->count()) . ' agen siap Hitung & Posting GL.'
                    . ($mode === 'bulanan' && $postedDailyCount > 0 ? " ({$postedDailyCount} hari sudah diposting harian otomatis dikecualikan.)" : ''),
            ])
        @else
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'amber',
                'title'   => "Belum ditarik ({$periodeAlertLabel})",
                'message' => ($mode === 'harian'
                    ? 'Klik Tarik Data untuk menarik rekap penjualan sirkulasi tanggal ini.'
                    : 'Klik Tarik Data untuk menarik rekap penjualan sirkulasi bulan ini.')
                    . ($mode === 'bulanan' && $postedDailyCount > 0 ? " ({$postedDailyCount} hari sudah diposting harian akan dikecualikan.)" : ''),
            ])
        @endif

        <!-- Metric Cards (Report Informasi Jatah & Omset Sirkulasi) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Jumlah Agen Aktif</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($daftarAgen->count()) }} Agen</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Jatah Harian Total</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalJatah) }} eks</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Hari &amp; Harga Koran</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ $estimasiHari ?? 30 }} Hr &bull; Rp {{ number_format($hargaKoran, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">{{ $mode === 'harian' ? 'Total Omset Harian' : 'Total Omset Bulanan' }}</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">Rp {{ number_format($totalOmset, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- 3. Panel Penarikan & Posting GL Sirkulasi (Terpisah dari Filter Tabel) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <!-- Mode Switcher: Harian (1 Hari) vs Bulanan -->
                <div class="inline-flex items-center p-1 bg-slate-100 border border-slate-200 rounded-xl" role="tablist" aria-label="Mode Penarikan Data Sirkulasi">
                    <a href="{{ route('accounting.sirkulasi.hitung-penjualan', array_filter(['mode' => 'harian', 'tanggal' => $tanggalPilihan, 'bulan' => $bulanPilihan, 'q' => request('q'), 'wilayah' => request('wilayah')])) }}"
                       class="h-9 px-3.5 rounded-lg text-xs sm:text-sm font-bold transition flex items-center gap-1.5 {{ $mode === 'harian' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>Harian (1 Hari)</span>
                    </a>
                    <a href="{{ route('accounting.sirkulasi.hitung-penjualan', array_filter(['mode' => 'bulanan', 'bulan' => $bulanPilihan, 'tanggal' => $tanggalPilihan, 'q' => request('q'), 'wilayah' => request('wilayah')])) }}"
                       class="h-9 px-3.5 rounded-lg text-xs sm:text-sm font-bold transition flex items-center gap-1.5 {{ $mode === 'bulanan' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>Bulanan</span>
                    </a>
                </div>

                <!-- Pemilih Periode Penarikan (Tanggal / Bulan) -->
                <form method="GET" action="{{ route('accounting.sirkulasi.hitung-penjualan') }}" class="flex items-center gap-2">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    @if(request()->filled('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif
                    @if(request()->filled('wilayah') && request('wilayah') !== 'all')
                        <input type="hidden" name="wilayah" value="{{ request('wilayah') }}">
                    @endif
                    @if($mode === 'harian')
                        <input type="hidden" name="bulan" value="{{ $bulanPilihan }}">
                        <input type="date"
                               name="tanggal"
                               value="{{ $tanggalPilihan }}"
                               onchange="this.form.submit()"
                               aria-label="Tanggal Penjualan Sirkulasi"
                               class="h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    @else
                        <input type="hidden" name="tanggal" value="{{ $tanggalPilihan }}">
                        <input type="month"
                               name="bulan"
                               value="{{ $bulanPilihan }}"
                               onchange="this.form.submit()"
                               aria-label="Bulan Penjualan Sirkulasi"
                               class="h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    @endif
                </form>

                <!-- Ringkasan Periode Aktif -->
                <div class="text-xs sm:text-sm text-slate-600">
                    @if($mode === 'harian')
                        Omset 1 hari: <span class="font-mono tabular-nums font-bold text-slate-900">{{ \Carbon\Carbon::parse($tanggalPilihan)->translatedFormat('d F Y') }}</span>
                    @else
                        Akumulasi: <span class="font-mono tabular-nums font-bold text-slate-900">{{ \Carbon\Carbon::parse($bulanPilihan . '-01')->isoFormat('MMMM Y') }}</span>
                        <span class="text-slate-500">({{ $estimasiHari ?? 30 }} Hari Belum Diposting)</span>
                    @endif
                </div>
            </div>

            <!-- Tombol Aksi Tarik Data & Posting GL -->
            <div class="flex items-center gap-2.5 shrink-0 whitespace-nowrap">
                @if(!$sudahDihitung)
                    @php
                        $periodeAlertLabel = $mode === 'harian'
                            ? \Carbon\Carbon::parse($tanggalPilihan)->translatedFormat('d F Y')
                            : \Carbon\Carbon::parse($bulanPilihan . '-01')->isoFormat('MMMM Y');
                    @endphp
                    <form method="POST" action="{{ route('accounting.sirkulasi.tarik-penjualan') }}">
                        @csrf
                        <input type="hidden" name="mode" value="{{ $mode }}">
                        <input type="hidden" name="bulan" value="{{ $bulanPilihan }}">
                        <input type="hidden" name="tanggal" value="{{ $tanggalPilihan }}">
                        <button type="submit"
                                @if($isFutureMonth ?? false)
                                    onclick="event.preventDefault(); AppAlert.warning({
                                        title: 'Belum Masuk Periode',
                                        message: 'Periode {{ $periodeAlertLabel }} belum bisa ditarik.'
                                    }); return false;"
                                @elseif($isNotClosed ?? false)
                                    onclick="event.preventDefault(); AppAlert.warning({
                                        title: 'Belum Ditutup',
                                        message: 'Data tanggal {{ $periodeAlertLabel }} belum ditutup Sirkulasi.'
                                    }); return false;"
                                @else
                                    onclick="return confirmSubmit(this, event, {
                                        title: 'Tarik Data Sirkulasi?',
                                        text: 'Tarik data penjualan sirkulasi {{ $periodeAlertLabel }} sekarang?',
                                        theme: 'blue',
                                        icon: 'journal',
                                        confirmText: 'Ya, Tarik Data'
                                    })"
                                @endif
                                class="h-10 px-4 bg-white hover:bg-kp-blue-50 border border-kp-blue-600 text-kp-blue-700 font-bold text-xs sm:text-sm rounded-xl shadow-xs transition inline-flex items-center gap-2 cursor-pointer whitespace-nowrap shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                            <span>{{ ($sudahDitarik ?? false) ? 'Tarik Ulang Data' : 'Tarik Data' }}</span>
                        </button>
                    </form>
                    @if(($sudahDitarik ?? false) && !($isFutureMonth ?? false))
                        <form method="POST" action="{{ route('accounting.sirkulasi.hitung-penjualan.proses') }}">
                            @csrf
                            <input type="hidden" name="mode" value="{{ $mode }}">
                            <input type="hidden" name="bulan" value="{{ $bulanPilihan }}">
                            <input type="hidden" name="tanggal" value="{{ $tanggalPilihan }}">
                            <button type="submit" 
                                    onclick="return confirmSubmit(this, event, {
                                        title: 'Hitung &amp; Posting Omset Sirkulasi?',
                                        text: 'Proses hitung penjualan sirkulasi {{ $periodeAlertLabel }}? Jurnal piutang agen akan dibentuk ke GL.',
                                        theme: 'blue',
                                        icon: 'journal',
                                        confirmText: 'Ya, Hitung &amp; Posting'
                                    })"
                                    class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition inline-flex items-center gap-2 cursor-pointer whitespace-nowrap shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                <span>Hitung &amp; Posting GL</span>
                            </button>
                        </form>
                    @endif
                @else
                    <span class="inline-flex items-center gap-1.5 h-10 px-3.5 bg-slate-100 border border-slate-200 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl">
                        <svg class="w-4 h-4 text-kp-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Sudah Diposting ke GL</span>
                    </span>
                @endif
            </div>
        </div>

        <!-- 4. Toolbar Filter Tabel (Murni Penyaring Data Tabel) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.sirkulasi.hitung-penjualan') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <input type="hidden" name="bulan" value="{{ $bulanPilihan }}">
                <input type="hidden" name="tanggal" value="{{ $tanggalPilihan }}">

                <div class="sm:col-span-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Agen</label>
                    <input type="text" 
                           name="q" 
                           value="{{ request('q', $q ?? '') }}" 
                           placeholder="Kode atau nama agen..." 
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Wilayah Distribusi</label>
                    <select name="wilayah" data-placeholder="Cari wilayah..." class="js-coa-select w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all">Semua Wilayah</option>
                        @foreach($daftarWilayah ?? [] as $w)
                            <option value="{{ $w }}" {{ request('wilayah', $wilayah ?? 'all') === $w ? 'selected' : '' }}>{{ $w }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer">
                        Cari
                    </button>
                    @if(request()->filled('q') || (request()->filled('wilayah') && request('wilayah') !== 'all'))
                        <a href="{{ route('accounting.sirkulasi.hitung-penjualan', ['mode' => $mode, 'tanggal' => $tanggalPilihan, 'bulan' => $bulanPilihan]) }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Pure Tabel Data & Rincian Penjualan Agen -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden" x-data="{ tab: 'rekap' }">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex items-center p-1 bg-white border border-slate-200 rounded-xl">
                    <button type="button"
                            @click="tab = 'rekap'"
                            :class="tab === 'rekap' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="h-8 px-3 rounded-lg text-xs font-bold transition cursor-pointer">
                        Rekap per Agen ({{ count($daftarAgen) }})
                    </button>
                    <button type="button"
                            @click="tab = 'rincian'"
                            :class="tab === 'rincian' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="h-8 px-3 rounded-lg text-xs font-bold transition cursor-pointer">
                        Rincian per Tanggal ({{ count($rincianHarian ?? []) }})
                    </button>
                </div>
                <div class="text-xs text-slate-500">
                    Tarif Langganan: <span class="font-mono tabular-nums font-semibold text-slate-700">Rp {{ number_format($pricing['harga_langganan'] ?? 3000, 0, ',', '.') }}</span>
                    <span class="mx-1.5 text-slate-300">|</span>
                    Eceran: <span class="font-mono tabular-nums font-semibold text-slate-700">Rp {{ number_format($pricing['harga_eceran'] ?? 3000, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Tab 1: Rekap per Agen -->
            <div x-show="tab === 'rekap'" class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5">Tanggal / Periode</th>
                            <th class="py-3 px-3.5">Kode Agen</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">Wilayah</th>
                            <th class="py-3 px-3.5 text-right">Langganan</th>
                            <th class="py-3 px-3.5 text-right">Rp Langganan</th>
                            <th class="py-3 px-3.5 text-right">Eceran</th>
                            <th class="py-3 px-3.5 text-right">Rp Eceran</th>
                            <th class="py-3 px-3.5 text-right">Gratis</th>
                            <th class="py-3 px-3.5 text-right">Perkenalan</th>
                            <th class="py-3 px-3.5 text-right">Komisi Agen</th>
                            <th class="py-3 px-3.5 text-right">Total Eks</th>
                            <th class="py-3 px-3.5 text-right">Total Tagihan</th>
                            <th class="py-3 px-3.5 text-center w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700 text-sm">
                        @php
                            $sumLangganan = 0; $sumRpLangganan = 0;
                            $sumEceran = 0; $sumRpEceran = 0;
                            $sumGratis = 0; $sumPengenalan = 0;
                            $sumKomisi = 0; $sumEks = 0; $sumTagihan = 0;
                            $periodeRowLabel = $mode === 'harian'
                                ? \Carbon\Carbon::parse($tanggalPilihan)->format('d/m/Y')
                                : \Carbon\Carbon::parse($bulanPilihan . '-01')->isoFormat('MMM Y') . ' (' . ($estimasiHari ?? 0) . ' Hr)';
                        @endphp
                        @forelse($daftarAgen as $key => $agen)
                            @php
                                $rowCalc = $perAgenCalc[$agen->id] ?? null;
                                $eksLangganan = (int) ($rowCalc['eks_langganan'] ?? 0);
                                $rpLangganan = (float) ($rowCalc['nominal_langganan'] ?? 0);
                                $eksEceran = (int) ($rowCalc['eks_eceran'] ?? 0);
                                $rpEceran = (float) ($rowCalc['nominal_eceran'] ?? 0);
                                $eksGratis = (int) ($rowCalc['eks_gratis'] ?? 0);
                                $eksPengenalan = (int) ($rowCalc['eks_pengenalan'] ?? 0);
                                $komisiAgen = (float) ($rowCalc['komisi_agen'] ?? 0);
                                $totalEks = (int) ($rowCalc['eks_total'] ?? 0);
                                $omsetAgen = (float) ($rowCalc['nominal'] ?? 0);

                                $sumLangganan += $eksLangganan;
                                $sumRpLangganan += $rpLangganan;
                                $sumEceran += $eksEceran;
                                $sumRpEceran += $rpEceran;
                                $sumGratis += $eksGratis;
                                $sumPengenalan += $eksPengenalan;
                                $sumKomisi += $komisiAgen;
                                $sumEks += $totalEks;
                                $sumTagihan += $omsetAgen;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-mono tabular-nums text-sm">{{ $key + 1 }}</td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-slate-600 text-xs">{{ $periodeRowLabel }}</td>
                                <td class="py-3.5 px-3.5 font-bold text-kp-blue-700 font-mono tabular-nums">{{ $agen->kode_agen }}</td>
                                <td class="py-3.5 px-3.5 text-slate-900 font-semibold">{{ $agen->nama_agen }}</td>
                                <td class="py-3.5 px-3.5 text-slate-600">{{ $agen->wilayah ?: '-' }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-700">{{ number_format($eksLangganan) }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-700">Rp {{ number_format($rpLangganan, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-700">{{ number_format($eksEceran) }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-700">Rp {{ number_format($rpEceran, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-500">{{ number_format($eksGratis) }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-500">{{ number_format($eksPengenalan) }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-600">Rp {{ number_format($komisiAgen, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-semibold text-slate-800">{{ number_format($totalEks) }}</td>
                                <td class="py-3.5 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">Rp {{ number_format($omsetAgen, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <x-action-dropdown align="right">
                                        <a href="{{ route('accounting.cetak.sirkulasi', ['tab' => 'piutang', 'tgl_mulai' => $bulanPilihan . '-01', 'tgl_selesai' => \Carbon\Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString()]) }}" class="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-slate-50">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>Buku Piutang Sirkulasi</span>
                                        </a>
                                    </x-action-dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15" class="py-10 text-center text-slate-400 text-sm">
                                    {{ $sudahDitarik ? 'Tidak ada data agen yang sesuai filter pencarian.' : 'Klik tombol Tarik Data untuk menampilkan rincian penjualan sirkulasi.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(count($daftarAgen) > 0)
                        <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900 text-xs">
                            <tr>
                                <td colspan="5" class="py-3 px-3.5 text-right uppercase tracking-wider text-slate-600">Total Rekap</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format($sumLangganan) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">Rp {{ number_format($sumRpLangganan, 0, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format($sumEceran) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">Rp {{ number_format($sumRpEceran, 0, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums text-slate-600">{{ number_format($sumGratis) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums text-slate-600">{{ number_format($sumPengenalan) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums text-slate-700">Rp {{ number_format($sumKomisi, 0, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format($sumEks) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums text-kp-blue-700">Rp {{ number_format($sumTagihan, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <!-- Tab 2: Rincian per Tanggal -->
            <div x-show="tab === 'rincian'" x-cloak class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Kode Agen</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">Wilayah</th>
                            <th class="py-3 px-3.5 text-right">Langganan</th>
                            <th class="py-3 px-3.5 text-right">Rp Langganan</th>
                            <th class="py-3 px-3.5 text-right">Eceran</th>
                            <th class="py-3 px-3.5 text-right">Rp Eceran</th>
                            <th class="py-3 px-3.5 text-right">Gratis</th>
                            <th class="py-3 px-3.5 text-right">Perkenalan</th>
                            <th class="py-3 px-3.5 text-right">Komisi Agen</th>
                            <th class="py-3 px-3.5 text-right">Total Eks</th>
                            <th class="py-3 px-3.5 text-right">Total Tagihan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700 text-sm">
                        @forelse(($rincianHarian ?? []) as $idx => $row)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-3.5 text-center text-slate-500 font-mono tabular-nums text-xs">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3.5 font-mono tabular-nums font-semibold text-slate-800">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y') }}</td>
                                <td class="py-3 px-3.5 font-bold text-kp-blue-700 font-mono tabular-nums">{{ $row['kode_agen'] }}</td>
                                <td class="py-3 px-3.5 text-slate-900 font-semibold">{{ $row['nama_agen'] }}</td>
                                <td class="py-3 px-3.5 text-slate-600">{{ $row['wilayah'] }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format($row['eks_langganan']) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">Rp {{ number_format($row['nominal_langganan'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">{{ number_format($row['eks_eceran']) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums">Rp {{ number_format($row['nominal_eceran'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums text-slate-500">{{ number_format($row['eks_gratis']) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums text-slate-500">{{ number_format($row['eks_pengenalan']) }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums text-slate-600">Rp {{ number_format($row['komisi_agen'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums font-semibold">{{ number_format($row['eks_total']) }}</td>
                                <td class="py-3 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">Rp {{ number_format($row['nominal'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="py-10 text-center text-slate-400 text-sm">
                                    {{ $sudahDitarik ? 'Tidak ada rincian harian yang sesuai filter.' : 'Klik tombol Tarik Data untuk melihat rincian per tanggal.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
