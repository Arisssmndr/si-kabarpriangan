<x-app-layout>
    <div class="space-y-5">

        <!-- ============================================================== -->
        <!-- 1. HEADER HALAMAN (PALET 60-30-10 & ACTION BAR)                -->
        <!-- ============================================================== -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Buka Kunci Data Sirkulasi
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Otorisasi pembukaan kunci hitung koran sirkulasi dan reset pembukuan agen.
                    </p>
                </div>
            </div>

            <!-- Action Toolbar Kanan -->
            <div class="flex items-center gap-3 shrink-0 flex-wrap">
                <div class="hidden md:flex items-center gap-1.5 text-xs font-medium text-slate-600 bg-slate-50 px-3 py-2 rounded-xl border border-slate-200">
                    <span class="text-slate-400">Memo Baru:</span>
                    <span class="text-slate-900 font-mono tabular-nums font-bold">{{ $nextNoMemo }}</span>
                </div>

                <!-- Tombol Utama: Otorisasi Buka Data (Buka Modal Mengambang) -->
                <button type="button" 
                        onclick="openModalBukaSirkulasi()"
                        class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Otorisasi Buka Sirkulasi</span>
                </button>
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

        <!-- ============================================================== -->
        <!-- 1B. ANTREAN PERMINTAAN BUKA KUNCI HARIAN DARI SIRKULASI        -->
        <!-- ============================================================== -->
        @if(($memoPending ?? collect())->isNotEmpty())
            <div class="bg-kp-blue-50/50 border border-kp-blue-200 rounded-xl p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Permintaan Buka Kunci Oplah Harian (Menunggu Persetujuan)</h2>
                        <p class="text-xs text-slate-600">Ajuan dari Divisi Sirkulasi untuk mengubah jatah koran tanggal yang telah ditutup.</p>
                    </div>
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-kp-blue-100 text-kp-blue-700 border border-kp-blue-300">
                        {{ $memoPending->count() }} Pending
                    </span>
                </div>

                <div class="space-y-2">
                        @foreach($memoPending as $pm)
                        @php
                            $pmTarget = $pm->periode ?: ($pm->tanggal_target ? \Carbon\Carbon::parse($pm->tanggal_target)->format('Y-m-d') : '-');
                        @endphp
                        <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                            <div class="text-xs space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono tabular-nums font-bold text-kp-blue-700">{{ $pm->nomor_memo }}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono tabular-nums font-semibold">Target: {{ $pmTarget }}</span>
                                    <span class="text-slate-500">Pemohon: <strong class="text-slate-800">{{ $pm->diketahui_oleh ?? 'Divisi Sirkulasi' }}</strong></span>
                                </div>
                                <div class="text-slate-700"><span class="font-semibold text-slate-900">Alasan:</span> {{ $pm->alasan }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                                <button type="button"
                                        onclick="showMemoDetail('{{ addslashes($pm->nomor_memo) }}', '{{ addslashes($pmTarget) }}', '{{ addslashes($pm->alasan ?? '-') }}', 'MENUNGGU PERSETUJUAN', '{{ addslashes($pm->catatan_akuntansi ?? '') }}', '{{ addslashes($pm->diketahui_oleh ?? 'Staf Divisi Sirkulasi') }}')"
                                        class="h-9 px-3 bg-white hover:bg-kp-blue-50 hover:text-kp-blue-700 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 transition shadow-2xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Detail Memo</span>
                                </button>

                                <a href="{{ route('accounting.memo.cetak', $pm->id) }}" target="_blank"
                                   class="h-9 px-3 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 transition shadow-2xs">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    <span>Cetak Memo</span>
                                </a>

                                <button type="button"
                                        onclick="openModalRejectSirkulasiMemo({{ $pm->id }}, '{{ addslashes($pm->nomor_memo) }}', '{{ addslashes($pmTarget) }}')"
                                        class="h-9 px-3 bg-white hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl transition cursor-pointer">
                                    Tolak
                                </button>

                                <button type="button"
                                        onclick="openModalApproveSirkulasiMemo({{ $pm->id }}, '{{ addslashes($pm->nomor_memo) }}', '{{ addslashes($pmTarget) }}')"
                                        class="h-9 px-3.5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold rounded-xl shadow-2xs transition cursor-pointer">
                                    Setujui &amp; Buka
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- ============================================================== -->
        <!-- 1C. KPI RIBBON STATISTIK MEMO UNLOCK                           -->
        <!-- ============================================================== -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Memo</span>
                    <span class="text-2xl font-bold text-slate-900 mt-1 block font-mono tabular-nums">{{ number_format($stats['total'] ?? 0) }}</span>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Menunggu Otorisasi</span>
                    <span class="text-2xl font-bold text-slate-900 mt-1 block font-mono tabular-nums">{{ number_format($stats['menunggu_otorisasi'] ?? 0) }}</span>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Aktif Terbuka</span>
                    <span class="text-2xl font-bold text-kp-blue-700 mt-1 block font-mono tabular-nums">{{ number_format($stats['disetujui'] ?? 0) }}</span>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Ditutup / Ditolak</span>
                    <span class="text-2xl font-bold text-slate-700 mt-1 block font-mono tabular-nums">{{ number_format(($stats['selesai'] ?? 0) + ($stats['ditolak'] ?? 0)) }}</span>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- 2. TOOLBAR PENCARIAN & FILTER                                  -->
        <!-- ============================================================== -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.sirkulasi.buka-data') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Pencarian Data
                    </label>
                    <input type="text" 
                           name="q" 
                           value="{{ request('q') }}" 
                           placeholder="Ketik no memo, alasan, pemohon..."
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Status Memo
                    </label>
                    <select name="status" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu Otorisasi</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Terbuka (Aktif)</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Selesai (Ditutup)</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Dari Tanggal
                    </label>
                    <input type="date" 
                           name="dari" 
                           value="{{ request('dari') }}" 
                           class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Sampai Tanggal
                    </label>
                    <input type="date" 
                           name="sampai" 
                           value="{{ request('sampai') }}" 
                           class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer">
                        Cari
                    </button>
                    @if(request()->hasAny(['q', 'status', 'dari', 'sampai']))
                        <a href="{{ route('accounting.sirkulasi.buka-data') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- ============================================================== -->
        <!-- 3. TABEL RIWAYAT MEMO BUKA SIRKULASI (FULL-WIDTH)              -->
        <!-- ============================================================== -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[360px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Memo</th>
                            <th class="py-3 px-3.5">Periode Bulan</th>
                            <th class="py-3 px-3.5">Alasan Pembukaan</th>
                            <th class="py-3 px-3.5">Pemohon</th>
                            <th class="py-3 px-3.5 text-center w-28">Status</th>
                            <th class="py-3 px-3.5 text-center w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($daftarMemo as $key => $memo)
                            @php
                                $targetDisplay = $memo->periode ?: ($memo->tanggal_target ? \Carbon\Carbon::parse($memo->tanggal_target)->format('Y-m-d') : '-');
                                if ($memo->isOpenActive()) {
                                    $badgeClass = 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200';
                                    $labelSt = 'Terbuka (Aktif)';
                                } elseif ($memo->isClosedCompleted()) {
                                    $badgeClass = 'bg-slate-100 text-slate-700 border-slate-300';
                                    $labelSt = 'Selesai (Ditutup)';
                                } elseif ($memo->isRejected()) {
                                    $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                    $labelSt = 'Ditolak';
                                } else {
                                    $badgeClass = 'bg-slate-50 text-slate-700 border-slate-300';
                                    $labelSt = 'Menunggu';
                                }
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal font-mono tabular-nums">
                                    {{ $daftarMemo->firstItem() + $key }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums font-bold text-kp-blue-700 text-sm">
                                    {{ $memo->nomor_memo ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900 font-mono tabular-nums">
                                    {{ $targetDisplay }}
                                </td>
                                <td class="py-3.5 px-3.5 max-w-sm truncate text-slate-600 font-normal" title="{{ $memo->alasan }}">
                                    {{ $memo->alasan ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-normal">
                                    {{ $memo->dibukaOleh?->name ?? ($memo->diketahui_oleh ?? 'Divisi Sirkulasi') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $badgeClass }}">
                                        {{ $labelSt }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 text-center" 
                                    x-data="{ open: false }" 
                                    :class="{ 'relative z-50': open }">
                                    <div class="relative inline-block text-left" @click.outside="open = false">
                                        <button type="button" 
                                                @click="open = !open" 
                                                class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition focus:outline-none cursor-pointer"
                                                :class="{ 'text-slate-900 bg-slate-100': open }"
                                                title="Pilihan Aksi">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                <circle cx="12" cy="5" r="1.5" />
                                                <circle cx="12" cy="12" r="1.5" />
                                                <circle cx="12" cy="19" r="1.5" />
                                            </svg>
                                        </button>

                                        <div x-cloak 
                                             x-show="open" 
                                             x-transition:enter="transition ease-out duration-150"
                                             x-transition:enter-start="opacity-0 scale-95"
                                             x-transition:enter-end="opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-100"
                                             x-transition:leave-start="opacity-100 scale-100"
                                             x-transition:leave-end="opacity-0 scale-95"
                                             class="absolute right-0 {{ $loop->remaining < 2 && $loop->count > 2 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }} w-56 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 focus:outline-none text-left">
                                            
                                            <a href="{{ route('accounting.memo.cetak', $memo->id) }}" target="_blank"
                                               class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg transition text-left">
                                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                <span>Cetak Dokumen Memo</span>
                                            </a>

                                            <button type="button" 
                                                    onclick="showMemoDetail('{{ addslashes($memo->nomor_memo) }}', '{{ addslashes($targetDisplay) }}', '{{ addslashes($memo->alasan ?? '-') }}', '{{ $labelSt }}', '{{ addslashes($memo->catatan_akuntansi ?? '') }}')"
                                                    @click="open = false"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition text-left cursor-pointer">
                                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Detail Memo</span>
                                            </button>

                                            @if($memo->isPending())
                                                <form method="POST" action="{{ route('accounting.sirkulasi.buka-data.proses') }}"
                                                      onsubmit="return confirmSubmit(this, event, {
                                                          title: 'Setujui Buka Kunci Sirkulasi?',
                                                          text: 'Setujui memo <strong>{{ $memo->nomor_memo }}</strong> ({{ $targetDisplay }})?',
                                                          theme: 'blue',
                                                          icon: 'unlock',
                                                          confirmText: 'Ya, Setujui & Buka'
                                                      })">
                                                    @csrf
                                                    <input type="hidden" name="memo_id" value="{{ $memo->id }}">
                                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-semibold text-kp-blue-700 hover:bg-kp-blue-50 rounded-lg transition text-left cursor-pointer">
                                                        <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                                        <span>Setujui &amp; Buka</span>
                                                    </button>
                                                </form>
                                                <button type="button"
                                                        onclick="openModalRejectSirkulasiMemo({{ $memo->id }}, '{{ addslashes($memo->nomor_memo) }}', '{{ addslashes($targetDisplay) }}')"
                                                        @click="open = false"
                                                        class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50 rounded-lg transition text-left cursor-pointer">
                                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    <span>Tolak Pengajuan</span>
                                                </button>
                                            @elseif($memo->isOpenActive())
                                                <form method="POST" action="{{ route('accounting.sirkulasi.buka-data.tutup') }}"
                                                      onsubmit="return confirmSubmit(this, event, {
                                                          title: 'Tutup &amp; Kunci Kembali?',
                                                          text: 'Kunci kembali akses memo <strong>{{ $memo->nomor_memo }}</strong> ({{ $targetDisplay }})? Setelah ditutup, Anda dapat menarik ulang penjualan ke GL.',
                                                          theme: 'blue',
                                                          icon: 'lock',
                                                          confirmText: 'Ya, Kunci Kembali'
                                                      })">
                                                    @csrf
                                                    <input type="hidden" name="memo_id" value="{{ $memo->id }}">
                                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-semibold text-kp-blue-700 hover:bg-kp-blue-50 rounded-lg transition text-left cursor-pointer">
                                                        <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                        <span>Kunci Kembali</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @if($memo->isClosedCompleted())
                                                <a href="{{ route('accounting.sirkulasi.hitung-penjualan') }}"
                                                   class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-semibold text-kp-blue-700 hover:bg-kp-blue-50 rounded-lg transition text-left">
                                                    <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                    <span>Tarik Penjualan</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400 text-sm">
                                    Tidak ada data memo buka kunci sirkulasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($daftarMemo->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $daftarMemo->links() }}
                </div>
            @endif
        </div>

        <!-- ============================================================== -->
        <!-- 4. MODAL FORM: OTORISASI BUKA KUNCI SIRKULASI                  -->
        <!-- ============================================================== -->
        <div id="modalBukaSirkulasi" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-xl max-w-lg w-full shadow-xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150 flex flex-col max-h-[92vh] overflow-hidden">
                
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-slate-900">Otorisasi Buka Kunci Sirkulasi</h3>
                    <button type="button" onclick="closeModalBukaSirkulasi()" 
                            class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer" 
                            title="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('accounting.sirkulasi.buka-data.proses') }}" class="flex flex-col flex-1 min-h-0">
                    @csrf

                    <div class="p-6 space-y-4 text-xs overflow-y-auto flex-1">
                        <!-- Baris 1: No Memo & Bulan -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                    No. Memo
                                </label>
                                <input type="text" 
                                       name="no_memo" 
                                       value="{{ $nextNoMemo }}" 
                                       readonly
                                       class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono tabular-nums font-bold text-slate-600 cursor-not-allowed select-none" />
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                    Bulan Penjualan <span class="text-rose-500">*</span>
                                </label>
                                <input type="month" 
                                       name="bulan" 
                                       value="{{ date('Y-m') }}" 
                                       required
                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition" />
                            </div>
                        </div>

                        <!-- Baris 2: Alasan -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                Alasan Pembukaan Kunci <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="alasan" 
                                      rows="3" 
                                      required 
                                      placeholder="Koreksi jatah agen wilayah, retur koran susulan, persetujuan direksi..." 
                                      class="w-full p-3 bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition resize-none"></textarea>
                        </div>

                        <div class="p-3 bg-kp-blue-50 rounded-xl border border-kp-blue-200 text-xs text-kp-blue-800">
                            <strong>Perhatian:</strong> Membuka kunci sirkulasi akan membatalkan jurnal umum terkait bulan tersebut dan me-revert penambahan saldo piutang agen.
                        </div>
                    </div>

                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5 shrink-0">
                        <button type="button" 
                                onclick="closeModalBukaSirkulasi()" 
                                class="h-11 px-5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" 
                                onclick="return confirmSubmit(this, event, {
                                    title: 'Buka Kunci Hitung Sirkulasi?',
                                    text: 'Buka kunci hitung sirkulasi bulan ini? Data jurnal terkait akan direset.',
                                    theme: 'blue',
                                    icon: 'unlock',
                                    confirmText: 'Ya, Buka Kunci'
                                })"
                                class="h-11 px-6 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white rounded-xl text-sm font-bold transition cursor-pointer shadow-xs">
                            Buka Kunci Sirkulasi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- 5. MODAL TOLAK PENGAJUAN MEMO SIRKULASI                        -->
        <!-- ============================================================== -->
        <div id="modalRejectSirkulasiMemo" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-xl max-w-md w-full shadow-xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Tolak Pengajuan Memo Sirkulasi</h3>
                    <button type="button" onclick="closeModalRejectSirkulasiMemo()"
                            class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('accounting.sirkulasi.buka-data.proses') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="memo_id" id="rejectSirkulasiMemoId" value="">
                    <input type="hidden" name="action" value="reject">
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs space-y-1">
                        <div><span class="text-slate-500">Nomor Memo:</span> <strong id="rejectSirkulasiMemoNomor" class="font-mono text-kp-blue-700">-</strong></div>
                        <div><span class="text-slate-500">Target Edisi / Periode:</span> <strong id="rejectSirkulasiMemoTarget" class="font-mono text-slate-900">-</strong></div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan Penolakan <span class="text-rose-500">*</span></label>
                        <textarea name="alasan_penolakan" id="rejectSirkulasiAlasanInput" rows="3" required minlength="3" maxlength="500"
                                  placeholder="Jelaskan alasan penolakan agar Divisi Sirkulasi dapat menindaklanjuti..."
                                  class="w-full p-3 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition resize-none"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" onclick="closeModalRejectSirkulasiMemo()"
                                class="h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-xs font-semibold transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="h-10 px-5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition cursor-pointer shadow-2xs">
                            Tolak Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL OTORISASI PERSETUJUAN BUKA KUNCI SIRKULASI -->
        <div id="modalApproveSirkulasiMemo" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-xl max-w-md w-full shadow-xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Setujui Buka Kunci Sirkulasi</h3>
                    <button type="button" onclick="closeModalApproveSirkulasiMemo()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer">&times;</button>
                </div>
                <form method="POST" action="{{ route('accounting.sirkulasi.buka-data.proses') }}"
                      onsubmit="return confirmSubmit(this, event, {
                          title: 'Konfirmasi Buka Kunci Sirkulasi?',
                          text: 'Otorisasi pembukaan kunci data sirkulasi dan simpan catatan Akuntansi?',
                          theme: 'blue',
                          icon: 'unlock',
                          confirmText: 'Ya, Setujui & Buka'
                      })">
                    @csrf
                    <input type="hidden" name="memo_id" id="approveSirkulasiMemoId" value="">
                    <div class="p-5 space-y-3 text-sm">
                        <div class="p-3 bg-kp-blue-50 border border-kp-blue-200 rounded-xl text-xs text-slate-700">
                            <div>Memo: <strong id="approveSirkulasiMemoNomor" class="font-mono text-kp-blue-700">-</strong></div>
                            <div>Target: <strong id="approveSirkulasiMemoTarget" class="font-mono">-</strong></div>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-xs">
                                Alasan / Catatan Otorisasi Akuntansi <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="alasan" id="approveSirkulasiAlasanInput" rows="3" required
                                      placeholder="Tuliskan alasan/catatan persetujuan pembukaan kunci data sirkulasi..."
                                      class="w-full p-3 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 resize-none">Disetujui oleh Divisi Akuntansi</textarea>
                        </div>
                    </div>
                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="closeModalApproveSirkulasiMemo()" class="h-10 px-4 bg-white border border-slate-300 text-slate-700 rounded-xl text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-xs font-bold cursor-pointer shadow-2xs">Setujui &amp; Buka</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        function openModalBukaSirkulasi() {
            const modal = document.getElementById('modalBukaSirkulasi');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeModalBukaSirkulasi() {
            const modal = document.getElementById('modalBukaSirkulasi');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function openModalApproveSirkulasiMemo(memoId, nomorMemo, targetLabel) {
            const modal = document.getElementById('modalApproveSirkulasiMemo');
            if (!modal) return;
            document.getElementById('approveSirkulasiMemoId').value = memoId;
            document.getElementById('approveSirkulasiMemoNomor').textContent = nomorMemo;
            document.getElementById('approveSirkulasiMemoTarget').textContent = targetLabel || '-';
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeModalApproveSirkulasiMemo() {
            const modal = document.getElementById('modalApproveSirkulasiMemo');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function openModalRejectSirkulasiMemo(memoId, nomorMemo, targetLabel) {
            const modal = document.getElementById('modalRejectSirkulasiMemo');
            if (!modal) return;
            document.getElementById('rejectSirkulasiMemoId').value = memoId;
            document.getElementById('rejectSirkulasiMemoNomor').textContent = nomorMemo;
            document.getElementById('rejectSirkulasiMemoTarget').textContent = targetLabel || '-';
            const textarea = document.getElementById('rejectSirkulasiAlasanInput');
            if (textarea) textarea.value = '';
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            setTimeout(() => textarea && textarea.focus(), 50);
        }

        function closeModalRejectSirkulasiMemo() {
            const modal = document.getElementById('modalRejectSirkulasiMemo');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function showMemoDetail(nomorMemo, periode, alasan, status, catatanAkuntansi = '', pemohon = '-') {
            const catatanHtml = catatanAkuntansi
                ? `<div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200"><span class="text-slate-500 block">Catatan Akuntansi:</span><span class="font-medium text-slate-800">${catatanAkuntansi}</span></div>`
                : '';
            Swal.fire({
                title: `<span class="text-base font-bold text-slate-900">${nomorMemo}</span>`,
                html: `
                    <div class="text-left text-xs space-y-2 mt-2">
                        <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                            <span class="text-slate-500 block">Pemohon:</span>
                            <span class="font-semibold text-slate-800">${pemohon || '-'}</span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                            <span class="text-slate-500 block">Target Edisi / Periode:</span>
                            <span class="font-bold text-slate-900 text-sm">${periode}</span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                            <span class="text-slate-500 block">Status:</span>
                            <span class="font-semibold text-kp-blue-700">${status}</span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                            <span class="text-slate-500 block">Alasan Pembukaan:</span>
                            <span class="font-medium text-slate-800">${alasan}</span>
                        </div>
                        ${catatanHtml}
                    </div>
                `,
                confirmButtonText: 'Tutup',
                confirmButtonColor: '#0A72AC',
                customClass: {
                    popup: 'rounded-xl',
                    confirmButton: 'rounded-xl text-xs font-bold px-5 py-2.5'
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModalBukaSirkulasi();
                closeModalRejectSirkulasiMemo();
            }
        });
    </script>
    @endpush
</x-app-layout>
