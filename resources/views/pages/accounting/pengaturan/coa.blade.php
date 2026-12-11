<x-app-layout>
    <div class="space-y-5">

        <!-- Header Halaman (Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Bagan Akun (Kode Perkiraan)
                        </h1>
                        <span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 whitespace-nowrap">
                            PT. Berkah Pikiran Rakyat
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Master Kode Perkiraan per Bidang — Standar Chart of Accounts Akuntansi Kabar Priangan.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0" x-data>
                <button type="button"
                    @click="$dispatch('open-modal-import-coa')"
                    class="h-10 px-3.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition flex items-center gap-1.5 shadow-2xs cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    Import CSV
                </button>
                <button type="button"
                    @click="$dispatch('open-modal-coa')"
                    class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs sm:text-sm rounded-xl transition flex items-center gap-1.5 shadow-xs cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Akun
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 rounded-xl text-xs sm:text-sm text-kp-blue-800 flex items-center gap-2">
                <span class="font-semibold">Berhasil:</span> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs sm:text-sm text-rose-800 flex items-center gap-2">
                <span class="font-semibold">Peringatan:</span> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs sm:text-sm text-rose-800">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- KPI Ringkas Standar Accounting COA -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Kode Perkiraan</span>
                <div class="mt-2 text-2xl font-bold text-kp-blue-600 font-mono tabular-nums">{{ number_format($stats['total_akun']) }}</div>
                <span class="text-xs text-slate-500 mt-1 block">Tersebar di {{ number_format($stats['total_bidang']) }} Bidang aktif</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Akun Neraca</span>
                <div class="mt-2 text-2xl font-bold text-slate-900 font-mono tabular-nums">{{ number_format($stats['total_neraca']) }}</div>
                <span class="text-xs text-slate-500 mt-1 block">Kas, Bank, Piutang &amp; Kewajiban</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Akun Laba Rugi</span>
                <div class="mt-2 text-2xl font-bold text-slate-900 font-mono tabular-nums">{{ number_format($stats['total_laba_rugi']) }}</div>
                <span class="text-xs text-slate-500 mt-1 block">Pendapatan, HPP &amp; Beban Operasional</span>
            </div>
            <div class="bg-white border {{ ($stats['is_saldo_awal_balanced'] ?? true) ? 'border-slate-200' : 'border-rose-300' }} rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Keseimbangan Saldo Awal</span>
                <div class="mt-2 text-sm font-bold {{ ($stats['is_saldo_awal_balanced'] ?? true) ? 'text-kp-blue-700' : 'text-rose-700' }} font-mono tabular-nums">
                    D: Rp {{ number_format($stats['saldo_awal_debet'] ?? 0, 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-600 font-mono tabular-nums">
                    K: Rp {{ number_format($stats['saldo_awal_kredit'] ?? 0, 0, ',', '.') }}
                    @if(!($stats['is_saldo_awal_balanced'] ?? true))
                        &bull; <span class="text-rose-700 font-bold">Selisih Rp {{ number_format(abs($stats['selisih_saldo_awal'] ?? 0), 0, ',', '.') }}</span>
                    @else
                        &bull; <span class="text-kp-blue-700 font-semibold">Seimbang</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Toolbar Filter (12-Col Responsive Grid) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.pengaturan.coa') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-6 lg:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Perkiraan</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Kode, Nama Akun, Bidang..."
                        class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                </div>

                <div class="sm:col-span-6 lg:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bidang</label>
                    <select name="bidang" data-placeholder="Cari atau pilih bidang..." class="js-coa-select w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('bidang', 'all') === 'all' ? 'selected' : '' }}>Semua Bidang ({{ $stats['total_bidang'] }})</option>
                        @foreach($daftarBidang as $bidang)
                            <option value="{{ $bidang->kode_bidang }}" {{ request('bidang') === $bidang->kode_bidang ? 'selected' : '' }}>
                                {{ $bidang->kode_bidang }} - {{ $bidang->bidang_singkat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-4 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Level Hierarki</label>
                    <select name="level" data-placeholder="Pilih level COA..." class="js-coa-select w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('level', 'all') === 'all' ? 'selected' : '' }}>Semua Level</option>
                        @foreach(($levelMap ?? \App\Models\AkunPerkiraan::levelRoleMap()) as $lvlNum => $lvlLabel)
                            <option value="{{ $lvlNum }}"
                                    data-code="Level {{ $lvlNum }}"
                                    data-name="{{ $lvlLabel }}"
                                    data-badge="{{ max(0, $lvlNum - 1) }} titik"
                                    {{ (string) request('level') === (string) $lvlNum ? 'selected' : '' }}>
                                Level {{ $lvlNum }} ({{ max(0, $lvlNum - 1) }} titik)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-4 lg:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Saldo Normal</label>
                    <select name="saldo_normal" class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('saldo_normal', 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                        <option value="debet" {{ request('saldo_normal') === 'debet' ? 'selected' : '' }}>Debet</option>
                        <option value="kredit" {{ request('saldo_normal') === 'kredit' ? 'selected' : '' }}>Kredit</option>
                    </select>
                </div>

                <div class="sm:col-span-4 lg:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-11 px-3.5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-sm rounded-xl transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        Cari
                    </button>
                    <a href="{{ route('accounting.pengaturan.coa') }}" class="h-11 px-3.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center whitespace-nowrap">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Modal Tambah Kode Perkiraan -->
        @php
            $bidangPairs = $daftarBidang->map(fn ($b) => [
                'kode' => (string) $b->kode_bidang,
                'nama' => (string) $b->bidang_singkat,
            ])->values();
        @endphp
        <div
            x-data="{
                open: false,
                bidangOpen: false,
                kodeBidang: '',
                namaBidang: '',
                kodePerkiraan: '',
                isHeader: false,
                bidangList: {{ \Illuminate\Support\Js::from($bidangPairs) }},
                levelRoles: {{ \Illuminate\Support\Js::from($levelMap ?? \App\Models\AkunPerkiraan::levelRoleMap()) }},
                get computedLevel() {
                    const clean = this.kodePerkiraan.trim().replace(/^\.+|\.+$/g, '');
                    if (!clean) return 1;
                    const segs = clean.split('.').filter(Boolean);
                    return Math.max(1, Math.min(9, segs.length || 1));
                },
                get computedDots() {
                    return Math.max(0, this.computedLevel - 1);
                },
                get computedRoleLabel() {
                    return this.levelRoles[this.computedLevel] || 'Akun Detail';
                },
                syncLevelFromKode() {
                    const clean = this.kodePerkiraan.trim().replace(/^\.+|\.+$/g, '');
                    this.isHeader = clean !== '99' && this.computedLevel <= 4;
                },
                matchesBidang(kode, nama) {
                    const q = this.kodeBidang.trim().toLowerCase();
                    if (!q) return true;
                    return kode.toLowerCase().includes(q) || nama.toLowerCase().includes(q);
                },
                get hasBidangMatch() {
                    return this.bidangList.some(b => this.matchesBidang(b.kode, b.nama));
                },
                selectBidang(kode, nama) {
                    this.kodeBidang = kode;
                    this.namaBidang = nama;
                    this.bidangOpen = false;
                }
            }"
            @open-modal-coa.window="open = true; bidangOpen = false" x-show="open" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="open = false; bidangOpen = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-lg bg-white rounded-xl shadow-xl border border-slate-200 p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                        <h3 class="text-base font-bold text-slate-900">Tambah Kode Perkiraan Baru</h3>
                        <button type="button" @click="open = false; bidangOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('accounting.pengaturan.coa.store') }}" class="space-y-4 mt-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div class="relative" @click.outside="bidangOpen = false">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Bidang *</label>
                                <div class="relative">
                                    <input type="text" name="kode_bidang" required autocomplete="off"
                                        x-model="kodeBidang"
                                        @focus="bidangOpen = true"
                                        @input="bidangOpen = true"
                                        placeholder="Contoh: 01"
                                        class="w-full h-10 pl-3 pr-9 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                    <button type="button" @click="bidangOpen = !bidangOpen"
                                        class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer"
                                        aria-label="Pilih Kode Bidang">
                                        <svg class="w-4 h-4 transition-transform" :class="bidangOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                </div>
                                <div x-show="bidangOpen && hasBidangMatch" x-cloak
                                    class="absolute left-0 right-0 z-30 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-300 rounded-xl shadow-xl divide-y divide-slate-100">
                                    @foreach($daftarBidang as $b)
                                        <button type="button"
                                            x-show="matchesBidang({{ \Illuminate\Support\Js::from((string) $b->kode_bidang) }}, {{ \Illuminate\Support\Js::from((string) $b->bidang_singkat) }})"
                                            @click="selectBidang({{ \Illuminate\Support\Js::from((string) $b->kode_bidang) }}, {{ \Illuminate\Support\Js::from((string) $b->bidang_singkat) }})"
                                            class="w-full px-3 py-2 text-left flex items-center gap-2 text-sm transition cursor-pointer"
                                            :class="kodeBidang === {{ \Illuminate\Support\Js::from((string) $b->kode_bidang) }}
                                                ? 'bg-kp-blue-50 text-kp-blue-700 font-semibold'
                                                : 'bg-white text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700'">
                                            <span class="font-mono font-semibold shrink-0">{{ $b->kode_bidang }}</span>
                                            <span class="text-slate-400 shrink-0">-</span>
                                            <span class="truncate">{{ $b->bidang_singkat }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bidang (Opsional)</label>
                                <input type="text" name="nama_bidang" x-model="namaBidang" placeholder="Otomatis dari Kode Bidang"
                                    class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Perkiraan *</label>
                            <input type="text" name="kode_perkiraan" required x-model="kodePerkiraan" @input="syncLevelFromKode()" placeholder="Contoh: 6.00.01.00.01.02.00.00"
                                class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                            <div class="mt-2 p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md font-mono font-bold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200" x-text="'Level ' + computedLevel + ' (' + computedDots + ' titik)'"></span>
                                    <span class="text-slate-600 font-medium" x-text="computedRoleLabel"></span>
                                </div>
                                <span class="px-2 py-0.5 rounded-md font-semibold shrink-0" :class="isHeader ? 'bg-slate-200 text-slate-700' : 'bg-kp-blue-50 text-kp-blue-700'" x-text="isHeader ? 'Header' : 'Detail'"></span>
                            </div>
                        </div>

                        <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                            <input type="hidden" name="is_header" value="0">
                            <input type="checkbox" name="is_header" value="1" x-model="isHeader" class="mt-0.5 rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-500">
                            <span class="text-xs text-slate-700 leading-relaxed">
                                <strong class="block text-slate-900">Tandai sebagai Akun Header (Induk Ringkasan)</strong>
                                Level 1–4 otomatis bertipe Header (subtotal laporan, tidak menerima posting jurnal langsung).
                            </span>
                        </label>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perkiraan *</label>
                            <input type="text" name="nama_perkiraan" required placeholder="Contoh: Gaji / Honor tetap"
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm focus:outline-none focus:border-kp-blue-600">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Saldo Normal *</label>
                                <select name="saldo_normal" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm focus:outline-none focus:border-kp-blue-600">
                                    <option value="debet">Debet (D)</option>
                                    <option value="kredit">Kredit (K)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Saldo Awal (Rp)</label>
                                <input type="number" name="saldo_awal" min="0" step="0.01" value="0"
                                    class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums focus:outline-none focus:border-kp-blue-600">
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" @click="open = false" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs sm:text-sm rounded-xl transition shadow-xs cursor-pointer">
                                Simpan Akun
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Import CSV COA -->
        <div x-data="{ open: false }" @open-modal-import-coa.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="open = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-xl shadow-xl border border-slate-200 p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                        <h3 class="text-base font-bold text-slate-900">Import CSV Kode Perkiraan</h3>
                        <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('accounting.pengaturan.coa.import') }}" enctype="multipart/form-data" class="space-y-4 mt-4">
                        @csrf
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 space-y-1">
                            <div class="font-semibold text-slate-800">Format CSV Standar Accounting (koma atau titik koma):</div>
                            <div class="font-mono text-xs bg-white p-2 rounded border border-slate-200 overflow-x-auto">
                                kode_bidang,nama_bidang,kode_perkiraan,nama_perkiraan,saldo_normal<br>
                                01,IKLAN,1.00.04.01.01.01,IKLAN SK.PRI,debet
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih File CSV (.csv / .txt) *</label>
                            <input type="file" name="file" accept=".csv,.txt" required
                                class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-kp-blue-50 file:text-kp-blue-700 hover:file:bg-kp-blue-100">
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" @click="open = false" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs sm:text-sm rounded-xl transition shadow-xs cursor-pointer">
                                Upload &amp; Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Edit Akun & Saldo Awal COA -->
        <div x-data="{ open: false, action: '', bidang: '', kode: '', nama: '', normal: 'debet', saldo: 0, tgl: '', aktif: true, level: 5, isHeader: false }"
            @open-saldo-awal.window="open = true; action = $event.detail.action; bidang = $event.detail.bidang; kode = $event.detail.kode; nama = $event.detail.nama; normal = $event.detail.normal; saldo = $event.detail.saldo; tgl = $event.detail.tgl; aktif = $event.detail.aktif; level = $event.detail.level ?? 5; isHeader = Boolean($event.detail.isHeader);"
            x-show="open" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="open = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-xl shadow-xl border border-slate-200 p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Edit Akun &amp; Saldo Awal</h3>
                            <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                <span class="font-semibold" x-text="bidang"></span>
                                &middot;
                                <span class="font-mono font-semibold text-kp-blue-700" x-text="kode"></span>
                                <span class="px-1.5 py-0.5 rounded bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-mono font-semibold" x-text="'Level ' + level"></span>
                            </p>
                        </div>
                        <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" :action="action" class="space-y-4 mt-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perkiraan *</label>
                            <input type="text" name="nama_perkiraan" x-model="nama" required
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Saldo Normal *</label>
                                <select name="saldo_normal" x-model="normal" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600">
                                    <option value="debet">Debet (D)</option>
                                    <option value="kredit">Kredit (K)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Akun</label>
                                <select name="status_aktif" :value="aktif ? '1' : '0'" @change="aktif = ($event.target.value === '1')" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Saldo Awal (Rp) *</label>
                                <input type="number" name="saldo_awal" x-model="saldo" min="0" step="0.01" required
                                    class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Saldo Awal</label>
                                <input type="date" name="saldo_awal_tanggal" x-model="tgl"
                                    class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                        </div>

                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                            <input type="hidden" name="is_header" value="0">
                            <input type="checkbox" name="is_header" value="1" x-model="isHeader" class="rounded border-slate-300 text-kp-blue-600 focus:ring-kp-blue-500">
                            <span class="text-xs text-slate-700">
                                <strong class="text-slate-900">Akun Header (Induk Ringkasan)</strong> &mdash; tidak menerima posting jurnal langsung
                            </span>
                        </label>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" @click="open = false" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs sm:text-sm rounded-xl transition shadow-xs cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel Master Kode Perkiraan (Gaya Konsisten Accounting Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5">Bidang</th>
                            <th class="py-3 px-3.5">Kode Perkiraan</th>
                            <th class="py-3 px-3 text-center">Level</th>
                            <th class="py-3 px-3.5">Perkiraan</th>
                            <th class="py-3 px-3.5 text-center">Saldo Normal</th>
                            <th class="py-3 px-3.5 text-right">Saldo Awal (Rp)</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700 text-sm">
                        @forelse($daftarAkun as $index => $akun)
                            @php
                                $lvl = (int) ($akun->level ?: \App\Models\AkunPerkiraan::deriveLevelFromKode((string) $akun->kode_perkiraan));
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition {{ $akun->status_aktif ? '' : 'opacity-60' }} {{ $akun->is_header ? 'bg-slate-50/80' : '' }}">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-mono tabular-nums text-sm">
                                    {{ $daftarAkun->firstItem() + $index }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600">
                                    {{ $akun->bidang_singkat }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-sm">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold text-xs" title="{{ $akun->tipe_akun_label }}">
                                        {{ $akun->kode_perkiraan }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md font-mono text-xs font-semibold {{ $akun->is_header ? 'bg-slate-200 text-slate-800 border border-slate-300' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}"
                                        title="{{ $akun->level_role_label }} ({{ max(0, $lvl - 1) }} titik)">
                                        {{ $lvl }}
                                        @if($akun->is_header)
                                            <span>Header</span>
                                        @endif
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-900 font-semibold">
                                    {{ $akun->nama_perkiraan }}
                                    @if(!$akun->status_aktif)
                                        <span class="ml-1.5 px-2 py-0.5 text-xs font-semibold rounded bg-slate-200 text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md {{ $akun->saldo_normal === 'kredit' ? 'bg-slate-100 text-slate-700 border border-slate-300' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">
                                        {{ $akun->saldo_normal === 'kredit' ? 'Kredit' : 'Debet' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">
                                    Rp {{ number_format((float)($akun->saldo_awal ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center" x-data>
                                    <button type="button"
                                        @click="$dispatch('open-saldo-awal', {
                                            action: '{{ route('accounting.pengaturan.coa.saldo-awal', $akun->id) }}',
                                            bidang: @js($akun->bidang_singkat),
                                            kode: @js($akun->kode_perkiraan),
                                            nama: @js($akun->nama_perkiraan),
                                            normal: '{{ $akun->saldo_normal ?: 'debet' }}',
                                            saldo: {{ (float)($akun->saldo_awal ?? 0) }},
                                            tgl: '{{ $akun->saldo_awal_tanggal ? $akun->saldo_awal_tanggal->format('Y-m-d') : date('Y-01-01') }}',
                                            aktif: {{ $akun->status_aktif ? 'true' : 'false' }},
                                            level: {{ $lvl }},
                                            isHeader: {{ $akun->is_header ? 'true' : 'false' }}
                                        })"
                                        class="text-xs font-semibold px-2.5 py-1 rounded-md bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-700 border border-kp-blue-200 transition cursor-pointer">
                                        Edit / Saldo
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-sm text-slate-500">
                                    Belum ada Kode Perkiraan yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($daftarAkun->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                    {{ $daftarAkun->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
