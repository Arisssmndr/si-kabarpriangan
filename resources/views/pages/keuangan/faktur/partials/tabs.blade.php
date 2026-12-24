@props(['activeTab' => 'keseluruhan', 'activeCategory' => 'iklan'])

<div class="space-y-4">
    <!-- 1. Tab Level 1: Pemisah 2 Tabel Utama (Iklan vs Sirkulasi) -->
    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
        <div class="flex items-center gap-2">
            <!-- Tab Iklan (60-30-10 Kabar Priangan) -->
            <a href="{{ route('keuangan.faktur.index', ['tab' => 'keseluruhan']) }}" 
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition-all duration-150 {{ $activeCategory === 'iklan' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                <span>Tabel Faktur Iklan</span>
                @php
                    $countIklan = \App\Models\Faktur::where('kategori', 'iklan')->count();
                @endphp
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $activeCategory === 'iklan' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                    {{ $countIklan }}
                </span>
            </a>

            <!-- Tab Sirkulasi -->
            <a href="{{ route('keuangan.faktur.sirkulasi.index') }}" 
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition-all duration-150 {{ $activeCategory === 'sirkulasi' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }} whitespace-nowrap">
                <span>Tabel Faktur Sirkulasi</span>
                @php
                    $countSirkulasi = \App\Models\Faktur::where('kategori', 'sirkulasi')->count();
                @endphp
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $activeCategory === 'sirkulasi' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                    {{ $countSirkulasi }}
                </span>
            </a>
        </div>

        <div class="hidden sm:flex items-center gap-2.5">
            <a href="{{ route('keuangan.faktur.index', ['tab' => 'piutang']) }}" 
               class="h-9 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-xs font-semibold flex items-center transition cursor-pointer">
                <span>Rekap Faktur Piutang</span>
            </a>
        </div>
    </div>

    <!-- 2. Tab Level 2: Sub-Menu Khusus Tabel Iklan -->
    @if($activeCategory === 'iklan')
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs no-scrollbar [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <!-- 1. Keseluruhan -->
            <a href="{{ route('keuangan.faktur.index', ['tab' => 'keseluruhan']) }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'keseluruhan' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }}">
                <span>Faktur Iklan Keseluruhan</span>
            </a>

            <!-- 2. Rekap Tanggal & Bulan -->
            <a href="{{ route('keuangan.faktur.index', ['tab' => 'rekap_tanggal']) }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'rekap' || $activeTab === 'rekap_tanggal' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }}">
                <span>Rekap Faktur Iklan (Tgl/Bulan)</span>
            </a>

            <!-- 3. Faktur Susulan -->
            <a href="{{ route('keuangan.faktur.index', ['tab' => 'susulan']) }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'susulan' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }}">
                <span>Faktur Susulan</span>
                @php
                    $susulanIklanCount = \App\Models\Faktur::where('kategori', 'iklan')->where('tipe_faktur', 'susulan')->count();
                @endphp
                @if($susulanIklanCount > 0)
                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-full bg-kp-blue-100 text-kp-blue-800">
                        {{ $susulanIklanCount }}
                    </span>
                @endif
            </a>

            <!-- 4. Rekap Tunai -->
            <a href="{{ route('keuangan.faktur.index', ['tab' => 'tunai']) }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'tunai' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }}">
                <span>Rekap Faktur Iklan Tunai</span>
            </a>

            <!-- 5. Rekap Piutang -->
            <a href="{{ route('keuangan.faktur.index', ['tab' => 'piutang']) }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'piutang' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-bold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50/50' }}">
                <span>Rekap Faktur Iklan Piutang</span>
                @php
                    $piutangBadge = \App\Models\Faktur::where('kategori', 'iklan')->where('sisa_piutang', '>', 0)->count();
                @endphp
                @if($piutangBadge > 0)
                    <span class="text-[10px] font-bold px-1.5 py-0.2 rounded-full bg-kp-blue-100 text-kp-blue-800">
                        {{ $piutangBadge }}
                    </span>
                @endif
            </a>

            <!-- 6. Rekap Stopper & Bonus -->
            <a href="{{ route('keuangan.faktur.index', ['tab' => 'stopper_bonus']) }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'stopper_bonus' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }}">
                <span>Stopper &amp; Bonus</span>
                @php
                    $stopperBonusCount = \App\Models\Faktur::where('kategori', 'iklan')->whereIn('tipe_faktur', ['stopper', 'bonus'])->count();
                @endphp
                @if($stopperBonusCount > 0)
                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-full bg-kp-blue-100 text-kp-blue-800">
                        {{ $stopperBonusCount }}
                    </span>
                @endif
            </a>

            <!-- 7. Stok Opname -->
            <a href="{{ route('keuangan.faktur.stok-opname') }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ request()->routeIs('keuangan.faktur.stok-opname*') || request()->routeIs('keuangan.faktur.stock-opname*') || in_array($activeTab, ['stock_opname', 'stok_opname']) ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }} whitespace-nowrap">
                <span>Stok Opname Faktur</span>
            </a>
        </div>
    @elseif($activeCategory === 'sirkulasi')
        <!-- Tab Level 2: Sub-Menu Khusus Tabel Sirkulasi -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs border-b border-slate-100 no-scrollbar">
            <!-- 1. Keseluruhan -->
            <a href="{{ route('keuangan.faktur.sirkulasi.index') }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'keseluruhan' || $activeTab === 'sirkulasi' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }} whitespace-nowrap">
                <span>Faktur Sirkulasi Keseluruhan</span>
            </a>

            <!-- 2. Susulan -->
            <a href="{{ route('keuangan.faktur.sirkulasi.susulan') }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'susulan' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }} whitespace-nowrap">
                <span>Faktur Sirkulasi Susulan</span>
                @php
                    $susulanSrkBadge = \App\Models\Faktur::where('kategori', 'sirkulasi')->where('tipe_faktur', 'susulan')->count();
                @endphp
                @if($susulanSrkBadge > 0)
                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-full bg-kp-blue-100 text-kp-blue-800">
                        {{ $susulanSrkBadge }}
                    </span>
                @endif
            </a>

            <!-- 3. Rekap Sirkulasi -->
            <a href="{{ route('keuangan.faktur.sirkulasi.rekap') }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'rekap' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }} whitespace-nowrap">
                <span>Rekap Faktur Sirkulasi</span>
            </a>

            <!-- 4. Faktur Insidentil -->
            <a href="{{ route('keuangan.faktur.sirkulasi.insidentil') }}" 
               class="px-3 py-1.5 rounded-xl font-bold flex items-center gap-1.5 shrink-0 transition {{ $activeTab === 'insidentil' ? 'bg-kp-blue-50 text-kp-blue-700 border-2 border-kp-blue-600 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-kp-blue-700 hover:bg-kp-blue-50' }} whitespace-nowrap">
                <span>Faktur Insidentil</span>
                @php
                    $insidentilSrkBadge = \App\Models\Faktur::where('kategori', 'sirkulasi')->where('tipe_faktur', 'insidentil')->count();
                @endphp
                @if($insidentilSrkBadge > 0)
                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-full bg-kp-blue-100 text-kp-blue-800">
                        {{ $insidentilSrkBadge }}
                    </span>
                @endif
            </a>
        </div>
    @endif
</div>
