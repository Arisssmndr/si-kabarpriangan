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
            <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-xs sm:text-sm text-emerald-800 flex items-center gap-2">
                <span class="font-semibold">Berhasil:</span> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-3.5 bg-red-50 border border-red-200 rounded-xl text-xs sm:text-sm text-red-800 flex items-center gap-2">
                <span class="font-semibold">Peringatan:</span> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 bg-red-50 border border-red-200 rounded-xl text-xs sm:text-sm text-red-800">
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
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Saldo Awal</span>
                <div class="mt-2 text-lg sm:text-xl font-bold text-emerald-600 font-mono tabular-nums">Rp {{ number_format($stats['total_saldo_awal'], 0, ',', '.') }}</div>
                <span class="text-xs text-slate-500 mt-1 block">Saldo pembuka buku besar</span>
            </div>
        </div>

        <!-- Toolbar Filter (1 Baris Penuh) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.pengaturan.coa') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Perkiraan</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Kode Perkiraan, Nama Akun, Bidang..."
                        class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bidang</label>
                    <select name="bidang" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('bidang', 'all') === 'all' ? 'selected' : '' }}>Semua Bidang ({{ $stats['total_bidang'] }})</option>
                        @foreach($daftarBidang as $bidang)
                            <option value="{{ $bidang->kode_bidang }}" {{ request('bidang') === $bidang->kode_bidang ? 'selected' : '' }}>
                                {{ $bidang->kode_bidang }} - {{ $bidang->bidang_singkat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Saldo Normal</label>
                    <select name="saldo_normal" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('saldo_normal', 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                        <option value="debet" {{ request('saldo_normal') === 'debet' ? 'selected' : '' }}>Debet</option>
                        <option value="kredit" {{ request('saldo_normal') === 'kredit' ? 'selected' : '' }}>Kredit</option>
                    </select>
                </div>

                <div class="sm:col-span-3 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-sm rounded-xl transition flex items-center justify-center gap-2 shadow-xs cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        Cari
                    </button>
                    <a href="{{ route('accounting.pengaturan.coa') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center whitespace-nowrap">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Modal Tambah Kode Perkiraan -->
        <div x-data="{ open: false }" @open-modal-coa.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="open = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                        <h3 class="text-base font-bold text-slate-900">Tambah Kode Perkiraan Baru</h3>
                        <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('accounting.pengaturan.coa.store') }}" class="space-y-4 mt-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Bidang *</label>
                                <input type="text" name="kode_bidang" required list="list-kode-bidang" placeholder="Contoh: 01"
                                    class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono focus:outline-none focus:border-kp-blue-600">
                                <datalist id="list-kode-bidang">
                                    @foreach($daftarBidang as $b)
                                        <option value="{{ $b->kode_bidang }}">{{ $b->bidang_singkat }}</option>
                                    @endforeach
                                </datalist>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bidang (Opsional)</label>
                                <input type="text" name="nama_bidang" placeholder="Otomatis dari Kode Bidang"
                                    class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm focus:outline-none focus:border-kp-blue-600">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Perkiraan *</label>
                            <input type="text" name="kode_perkiraan" required placeholder="Contoh: 6.00.01.00.01.02.00.00"
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono focus:outline-none focus:border-kp-blue-600">
                        </div>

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
                            <button type="button" @click="open = false" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-xl transition shadow-xs cursor-pointer">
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
                <div class="relative w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                        <h3 class="text-base font-bold text-slate-900">Import CSV Kode Perkiraan</h3>
                        <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('accounting.pengaturan.coa.import') }}" enctype="multipart/form-data" class="space-y-4 mt-4">
                        @csrf
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 space-y-1">
                            <div class="font-semibold text-slate-800">Format CSV Standar Accounting (koma atau titik koma):</div>
                            <div class="font-mono text-[11px] bg-white p-2 rounded border border-slate-200 overflow-x-auto">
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
                            <button type="button" @click="open = false" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-xl transition shadow-xs cursor-pointer">
                                Upload &amp; Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Edit Akun & Saldo Awal COA -->
        <div x-data="{ open: false, action: '', bidang: '', kode: '', nama: '', normal: 'debet', saldo: 0, tgl: '', aktif: true }"
            @open-saldo-awal.window="open = true; action = $event.detail.action; bidang = $event.detail.bidang; kode = $event.detail.kode; nama = $event.detail.nama; normal = $event.detail.normal; saldo = $event.detail.saldo; tgl = $event.detail.tgl; aktif = $event.detail.aktif;"
            x-show="open" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="open = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Edit Akun &amp; Saldo Awal</h3>
                            <p class="text-xs text-slate-500 mt-0.5"><span class="font-semibold" x-text="bidang"></span> &middot; <span class="font-mono font-semibold text-kp-blue-700" x-text="kode"></span></p>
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
                            <th class="py-3 px-3.5">Perkiraan</th>
                            <th class="py-3 px-3.5 text-center">Saldo Normal</th>
                            <th class="py-3 px-3.5 text-right">Saldo Awal (Rp)</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700 text-sm">
                        @forelse($daftarAkun as $index => $akun)
                            <tr class="hover:bg-slate-50/70 transition {{ $akun->status_aktif ? '' : 'opacity-60' }}">
                                <td class="py-3 px-3.5 text-center text-slate-400 font-mono tabular-nums text-xs">
                                    {{ $daftarAkun->firstItem() + $index }}
                                </td>
                                <td class="py-3 px-3.5 text-slate-600">
                                    {{ $akun->bidang_singkat }}
                                </td>
                                <td class="py-3 px-3.5 font-mono tabular-nums text-xs">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold" title="{{ $akun->tipe_akun_label }}">
                                        {{ $akun->kode_perkiraan }}
                                    </span>
                                </td>
                                <td class="py-3 px-3.5 text-slate-800 font-medium">
                                    {{ $akun->nama_perkiraan }}
                                    @if(!$akun->status_aktif)
                                        <span class="ml-1.5 px-1.5 py-0.5 text-[10px] font-semibold rounded bg-slate-200 text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3.5 text-center">
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-md {{ $akun->saldo_normal === 'kredit' ? 'bg-slate-100 text-slate-700 border border-slate-300' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">
                                        {{ $akun->saldo_normal === 'kredit' ? 'Kredit' : 'Debet' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">
                                    Rp {{ number_format((float)($akun->saldo_awal ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3.5 text-center" x-data>
                                    <button type="button"
                                        @click="$dispatch('open-saldo-awal', {
                                            action: '{{ route('accounting.pengaturan.coa.saldo-awal', $akun->id) }}',
                                            bidang: @js($akun->bidang_singkat),
                                            kode: @js($akun->kode_perkiraan),
                                            nama: @js($akun->nama_perkiraan),
                                            normal: '{{ $akun->saldo_normal ?: 'debet' }}',
                                            saldo: {{ (float)($akun->saldo_awal ?? 0) }},
                                            tgl: '{{ $akun->saldo_awal_tanggal ? $akun->saldo_awal_tanggal->format('Y-m-d') : date('Y-01-01') }}',
                                            aktif: {{ $akun->status_aktif ? 'true' : 'false' }}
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
