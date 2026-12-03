<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman (Standar Style Guide 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Pengajuan Anggaran &amp; Realisasi Kas (BP Priangan)
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            Sistem DOS ANGGARAN.EXE
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Alokasi pos bidang, persetujuan register anggaran (PR), dan realisasi kas keluar (BKK KO) terintegrasi ke buku kas.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('keuangan.anggaran.rekap-bp') }}" target="_blank"
                   class="inline-flex items-center gap-1.5 h-10 px-3.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Rekap BP</span>
                </a>

                <a href="{{ route('keuangan.anggaran.create') }}"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    <span>Entry BP Priangan</span>
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 text-xs sm:text-sm font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-kp-blue-600 hover:text-kp-blue-800 text-base font-bold leading-none cursor-pointer">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs sm:text-sm font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 text-base font-bold leading-none cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- 2. KPI Summary Cards (4 Kolom Baku) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Usulan BP Diajukan</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalDiajukan, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">Seluruh usulan dari unit bidang Priangan</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Dana Cair (Keluar Kas)</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalDicairkan, 0, ',', '.') }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">BKK terbit &amp; saldo kas terpotong</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Status Antrean Pencairan</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    <span class="text-kp-blue-700">{{ $approvedCount }}</span>
                    <span class="text-xs font-semibold text-slate-500">Siap Cair</span>
                    <span class="text-slate-300 mx-1">&bull;</span>
                    <span class="text-amber-700">{{ $pendingCount }}</span>
                    <span class="text-xs font-semibold text-slate-500">Pending</span>
                </div>
                <span class="text-xs text-slate-500 mt-1 block">Register PR aktif siap diproses Kasir</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Saldo Kas Tersedia (Treasury)</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($currentKasSaldo, 0, ',', '.') }}
                </div>
                <div class="mt-1 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Likuiditas Kasir</span>
                    <span class="text-kp-blue-700 font-semibold">Kas Terbuka</span>
                </div>
            </div>
        </div>

        <!-- 3. Filter & Navigasi Tab -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3 overflow-x-auto text-xs sm:text-sm font-semibold">
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'semua']) }}"
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'semua' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>Semua Anggaran &amp; BP</span>
                </a>
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'pending']) }}"
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'pending' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>Menunggu Review / ACC</span>
                    <span class="px-2 py-0.5 rounded-md text-xs font-mono font-bold {{ $tab === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">{{ $pendingCount }}</span>
                </a>
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'approved']) }}"
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'approved' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>Siap Dicairkan ke Kas</span>
                    <span class="px-2 py-0.5 rounded-md text-xs font-mono font-bold {{ $tab === 'approved' ? 'bg-white/20 text-white' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">{{ $approvedCount }}</span>
                </a>
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'cair']) }}"
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'cair' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>Sudah Cair (BKK Terbit)</span>
                    <span class="px-2 py-0.5 rounded-md text-xs font-mono font-bold {{ $tab === 'cair' ? 'bg-white/20 text-white' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">{{ $cairCount }}</span>
                </a>
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'cek_pencairan']) }}"
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'cek_pencairan' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>Cek Pencairan BP (DOS)</span>
                </a>
            </div>

            <form method="GET" action="{{ route('keuangan.anggaran.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="sm:col-span-5">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian No. BP / Register PR / Keterangan</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Ketik nomor BP, register PR, pemohon, atau keterangan..."
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                </div>

                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Filter Bidang Priangan</label>
                    <select name="divisi"
                            class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="">Semua Bidang Priangan</option>
                        @foreach($daftarDivisi as $key => $label)
                            <option value="{{ $key }}" {{ request('divisi') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer whitespace-nowrap">
                        Tampilkan Data
                    </button>
                    @if(request()->hasAny(['q', 'divisi']))
                        <a href="{{ route('keuangan.anggaran.index', ['tab' => $tab]) }}"
                           class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 4. Tabel Data Pengajuan Anggaran & Bukti Pengeluaran (BP) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 flex-wrap">
                <h2 class="text-sm font-bold text-slate-900">
                    Daftar Anggaran &amp; Bukti Pengeluaran (BP) &bull; {{ ucwords(str_replace('_', ' ', $tab)) }}
                </h2>
                <div class="text-xs sm:text-sm text-slate-600">
                    Total: <strong class="font-mono text-slate-900">{{ $pengajuans->total() }}</strong> dokumen ditemukan
                </div>
            </div>

            @php
                $canApproveAnggaran = Auth::user()?->hasRole('keuangan', 'admin_keuangan', 'administrator') ?? false;
            @endphp
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5">No. Dokumen &amp; BP</th>
                            <th class="py-3 px-3.5">Bidang &amp; Perkiraan</th>
                            <th class="py-3 px-3.5">Pemohon &amp; Keperluan</th>
                            <th class="py-3 px-3.5 text-right">Nominal Diajukan</th>
                            <th class="py-3 px-3.5 text-right">Nominal ACC</th>
                            <th class="py-3 px-3.5 text-center">Realisasi Kas (BKK)</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center">
                                {{ $canApproveAnggaran ? 'Otorisasi (ACC) & Aksi' : 'Pencairan Kasir & BKK' }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($pengajuans as $anggaran)
                            @php
                                $bp = $anggaran->buktiPengeluaran;
                                $kk = $bp?->kasKeluar;
                            @endphp
                            <tr id="row-anggaran-{{ $anggaran->id }}" class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <div class="font-mono font-bold text-kp-blue-700 text-sm">
                                        {{ $anggaran->no_pengajuan }}
                                    </div>
                                    @if($bp)
                                        <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                            <span class="inline-block px-2 py-0.5 rounded-md text-xs font-mono font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200" title="Nomor Bukti Pengeluaran DOS">
                                                {{ $bp->no_bp }}
                                            </span>
                                            @if($bp->no_register_anggaran)
                                                <span class="inline-block px-2 py-0.5 rounded-md text-xs font-mono font-semibold bg-slate-100 text-slate-700 border border-slate-200" title="Nomor Register Anggaran">
                                                    {{ $bp->no_register_anggaran }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900 text-sm">
                                        {{ $anggaran->nama_divisi }}
                                    </div>
                                    <div class="text-xs font-mono text-slate-500 mt-0.5">
                                        COA: {{ $bp?->kode_perkiraan ?: '6.00.01.00.01.04' }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-3.5 max-w-sm">
                                    <div class="text-xs text-slate-500 font-mono">
                                        {{ $anggaran->tanggal_pengajuan->format('d/m/Y') }} &bull; <strong class="font-sans text-slate-700">{{ $bp?->pemohon ?: ($anggaran->creator->name ?? 'Staf') }}</strong>
                                    </div>
                                    <p class="text-sm text-slate-800 mt-1 line-clamp-2 leading-snug">
                                        {{ $anggaran->keterangan }}
                                    </p>
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900 whitespace-nowrap">
                                    Rp {{ number_format($anggaran->nominal_diajukan, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold whitespace-nowrap" id="nominal-disetujui-{{ $anggaran->id }}">
                                    @if($anggaran->nominal_disetujui)
                                        <span class="text-kp-blue-700">Rp {{ number_format($anggaran->nominal_disetujui, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-slate-400 font-normal">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    @if($anggaran->status === 'cair')
                                        <div class="inline-flex flex-col items-center">
                                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-mono">
                                                BKK: {{ $kk?->no_bkk ?: ('KO-' . date('Ym') . str_pad($anggaran->id, 4, '0', STR_PAD_LEFT)) }}
                                            </span>
                                            <span class="text-xs text-slate-500 font-mono mt-0.5">
                                                Cair: {{ $anggaran->tanggal_cair ? $anggaran->tanggal_cair->format('d/m/Y') : date('d/m/Y') }}
                                            </span>
                                        </div>
                                    @elseif($anggaran->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Siap Cair ke Kas
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400 font-mono">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap" id="status-cell-{{ $anggaran->id }}">
                                    @if($anggaran->status === 'pending')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            Pending (ACC)
                                        </span>
                                    @elseif($anggaran->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Approved
                                        </span>
                                    @elseif($anggaran->status === 'cair')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Cair (Keluar Kas)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap" id="action-cell-{{ $anggaran->id }}">
                                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                        @if($anggaran->status === 'pending')
                                            @if($canApproveAnggaran)
                                                <form id="form-approve-{{ $anggaran->id }}" action="{{ route('keuangan.anggaran.approve', $anggaran->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="nominal_disetujui" id="input-approve-nominal-{{ $anggaran->id }}" value="{{ (int)$anggaran->nominal_diajukan }}">
                                                    <button type="button"
                                                            onclick="openAnggaranModal({
                                                                type: 'approve',
                                                                formId: 'form-approve-{{ $anggaran->id }}',
                                                                anggaranId: '{{ $anggaran->id }}',
                                                                noPengajuan: '{{ $anggaran->no_pengajuan }}',
                                                                noBp: '{{ $bp?->no_bp ?? '-' }}',
                                                                divisi: '{{ addslashes($anggaran->nama_divisi) }}',
                                                                nominalFormatted: 'Rp {{ number_format($anggaran->nominal_diajukan, 0, ',', '.') }}',
                                                                nominalRaw: {{ (int)$anggaran->nominal_diajukan }}
                                                            })"
                                                            class="px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold transition shadow-2xs cursor-pointer">
                                                        Setujui (ACC)
                                                    </button>
                                                </form>

                                                <form id="form-reject-{{ $anggaran->id }}" action="{{ route('keuangan.anggaran.reject', $anggaran->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="button"
                                                            onclick="openAnggaranModal({
                                                                type: 'reject',
                                                                formId: 'form-reject-{{ $anggaran->id }}',
                                                                anggaranId: '{{ $anggaran->id }}',
                                                                noPengajuan: '{{ $anggaran->no_pengajuan }}',
                                                                noBp: '{{ $bp?->no_bp ?? '-' }}',
                                                                divisi: '{{ addslashes($anggaran->nama_divisi) }}',
                                                                nominalFormatted: 'Rp {{ number_format($anggaran->nominal_diajukan, 0, ',', '.') }}',
                                                                nominalRaw: {{ (int)$anggaran->nominal_diajukan }}
                                                            })"
                                                            class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-rose-50 hover:border-rose-300 text-rose-600 text-xs font-semibold transition cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </form>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-xs font-semibold">
                                                    Menunggu ACC Keuangan
                                                </span>
                                            @endif
                                        @elseif($anggaran->status === 'approved')
                                            <form id="form-cairkan-{{ $anggaran->id }}" action="{{ route('keuangan.anggaran.cairkan', $anggaran->id) }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="tanggal_cair" id="input-cair-tanggal-{{ $anggaran->id }}" value="{{ date('Y-m-d') }}">
                                                <input type="hidden" name="metode_bayar" id="input-cair-metode-{{ $anggaran->id }}" value="kas_fisik">
                                                <button type="button"
                                                        onclick="openAnggaranModal({
                                                            type: 'cairkan',
                                                            formId: 'form-cairkan-{{ $anggaran->id }}',
                                                            anggaranId: '{{ $anggaran->id }}',
                                                            noPengajuan: '{{ $anggaran->no_pengajuan }}',
                                                            noBp: '{{ $bp?->no_bp ?? '-' }}',
                                                            divisi: '{{ addslashes($anggaran->nama_divisi) }}',
                                                            nominalFormatted: 'Rp {{ number_format($anggaran->nominal_disetujui ?: $anggaran->nominal_diajukan, 0, ',', '.') }}',
                                                            nominalRaw: {{ (int)($anggaran->nominal_disetujui ?: $anggaran->nominal_diajukan) }}
                                                        })"
                                                        class="px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold transition shadow-2xs cursor-pointer">
                                                    Cairkan &amp; Terbitkan BKK
                                                </button>
                                            </form>
                                        @elseif($anggaran->status === 'cair')
                                            <a href="{{ route('keuangan.anggaran.voucher', $anggaran->id) }}" target="_blank"
                                               class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center transition shadow-2xs">
                                                Cetak BKK
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">Ditolak Keuangan</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    <p class="text-sm font-semibold text-slate-700">Belum ada pengajuan anggaran / BP Priangan.</p>
                                    <p class="text-xs text-slate-500 mt-1">Gunakan tombol "Entry BP Priangan" untuk mendaftarkan permohonan baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($pengajuans->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $pengajuans->links() }}
                </div>
            @endif
        </div>

        <!-- Custom Modal Konfirmasi Workflow Anggaran (ACC / Tolak / Cairkan) -->
        <div id="anggaran-confirm-modal"
             style="display: none; position: fixed; inset: 0; z-index: 9999; background-color: rgba(15, 23, 42, 0.5); backdrop-filter: blur(2px); align-items: center; justify-content: center; padding: 1rem;"
             onclick="if(event.target === this) closeAnggaranModal()">
            <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
                <div id="modal-header-bar" class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span id="modal-badge-dot" class="w-2.5 h-2.5 rounded-full bg-kp-blue-600"></span>
                        <h3 id="modal-title" class="text-sm font-bold text-slate-900">
                            Konfirmasi Tindakan
                        </h3>
                    </div>
                    <button type="button" onclick="closeAnggaranModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold leading-none cursor-pointer">&times;</button>
                </div>

                <div class="p-5 space-y-4">
                    <p id="modal-desc" class="text-sm text-slate-600 leading-relaxed"></p>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs sm:text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 font-semibold">No. Pengajuan / BP:</span>
                            <span id="modal-doc-no" class="font-mono font-bold text-slate-900">-</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 font-semibold">Bidang / Bagian:</span>
                            <span id="modal-divisi" class="font-bold text-slate-900">-</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200">
                            <span class="text-slate-500 font-semibold">Nominal Usulan:</span>
                            <span id="modal-nominal" class="font-mono font-bold text-kp-blue-700 text-base">-</span>
                        </div>
                    </div>

                    <div id="modal-section-approve" style="display: none;" class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nominal Disetujui / ACC (Rp)
                        </label>
                        <input type="number" id="modal-input-nominal-acc" min="1000" step="any"
                               class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                        <p class="text-xs text-slate-500">Sistem akan otomatis menerbitkan Nomor Register Anggaran (PR).</p>
                    </div>

                    <div id="modal-section-cairkan" style="display: none;" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Realisasi Kas (BKK)</label>
                            <input type="date" id="modal-input-tanggal-cair" value="{{ date('Y-m-d') }}"
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metode Pengeluaran Kas</label>
                            <select id="modal-input-metode-cair"
                                    class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                <option value="kas_fisik">Kas Fisik / Kas Tunai Kasir</option>
                                <option value="transfer_bank">Transfer Rekening Bank</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeAnggaranModal()"
                            class="h-10 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" id="modal-confirm-btn" onclick="submitAnggaranModal()"
                            class="h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold transition shadow-xs cursor-pointer">
                        Ya, Konfirmasi
                    </button>
                </div>
            </div>
        </div>

        <script>
            let activeAnggaranModal = null;

            function openAnggaranModal(data) {
                activeAnggaranModal = data;
                const modal = document.getElementById('anggaran-confirm-modal');
                const title = document.getElementById('modal-title');
                const desc = document.getElementById('modal-desc');
                const docNo = document.getElementById('modal-doc-no');
                const divisi = document.getElementById('modal-divisi');
                const nominal = document.getElementById('modal-nominal');
                const secApprove = document.getElementById('modal-section-approve');
                const secCairkan = document.getElementById('modal-section-cairkan');
                const confirmBtn = document.getElementById('modal-confirm-btn');
                const headerBar = document.getElementById('modal-header-bar');
                const badgeDot = document.getElementById('modal-badge-dot');

                docNo.textContent = data.noPengajuan + (data.noBp && data.noBp !== '-' ? ' / ' + data.noBp : '');
                divisi.textContent = data.divisi;
                nominal.textContent = data.nominalFormatted;

                secApprove.style.display = 'none';
                secCairkan.style.display = 'none';

                if (data.type === 'approve') {
                    title.textContent = 'Setujui Pengajuan (ACC) & Terbitkan PR';
                    desc.textContent = 'Apakah Anda yakin menyetujui pengajuan anggaran ini? Sistem akan otomatis menerbitkan Nomor Register Anggaran (PR) agar siap dicairkan oleh Kasir.';
                    secApprove.style.display = 'block';
                    document.getElementById('modal-input-nominal-acc').value = data.nominalRaw;
                    headerBar.className = 'px-5 py-4 bg-kp-blue-50 border-b border-kp-blue-200 flex items-center justify-between';
                    badgeDot.className = 'w-2.5 h-2.5 rounded-full bg-kp-blue-600';
                    confirmBtn.className = 'h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold transition shadow-xs cursor-pointer';
                    confirmBtn.textContent = 'Ya, Setujui & Terbitkan PR';
                } else if (data.type === 'cairkan') {
                    title.textContent = 'Pencairan Kas & Terbitkan BKK (KO)';
                    desc.textContent = 'Konfirmasi pencairan dana ke pemohon. Sistem akan otomatis menerbitkan Bukti Kas Keluar (BKK) dan memotong saldo Buku Kas secara real-time.';
                    secCairkan.style.display = 'block';
                    headerBar.className = 'px-5 py-4 bg-kp-blue-50 border-b border-kp-blue-200 flex items-center justify-between';
                    badgeDot.className = 'w-2.5 h-2.5 rounded-full bg-kp-blue-600';
                    confirmBtn.className = 'h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold transition shadow-xs cursor-pointer';
                    confirmBtn.textContent = 'Ya, Cairkan & Terbitkan BKK';
                } else if (data.type === 'reject') {
                    title.textContent = 'Tolak Pengajuan Anggaran';
                    desc.textContent = 'Apakah Anda yakin ingin menolak permohonan anggaran ini? Dokumen yang ditolak tidak dapat dicairkan ke Kas.';
                    headerBar.className = 'px-5 py-4 bg-rose-50 border-b border-rose-200 flex items-center justify-between';
                    badgeDot.className = 'w-2.5 h-2.5 rounded-full bg-rose-600';
                    confirmBtn.className = 'h-10 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold transition shadow-xs cursor-pointer';
                    confirmBtn.textContent = 'Ya, Tolak Pengajuan';
                }

                modal.style.display = 'flex';
            }

            function closeAnggaranModal() {
                const modal = document.getElementById('anggaran-confirm-modal');
                if (modal) modal.style.display = 'none';
                activeAnggaranModal = null;
            }

            function submitAnggaranModal() {
                if (!activeAnggaranModal) return;
                const form = document.getElementById(activeAnggaranModal.formId);
                if (!form) return;

                if (activeAnggaranModal.type === 'approve') {
                    const accInput = document.getElementById('input-approve-nominal-' + activeAnggaranModal.anggaranId);
                    const modalAccVal = document.getElementById('modal-input-nominal-acc').value;
                    if (accInput && modalAccVal) {
                        accInput.value = modalAccVal;
                    }
                } else if (activeAnggaranModal.type === 'cairkan') {
                    const tglInput = document.getElementById('input-cair-tanggal-' + activeAnggaranModal.anggaranId);
                    const metodeInput = document.getElementById('input-cair-metode-' + activeAnggaranModal.anggaranId);
                    if (tglInput) tglInput.value = document.getElementById('modal-input-tanggal-cair').value;
                    if (metodeInput) metodeInput.value = document.getElementById('modal-input-metode-cair').value;
                }

                form.submit();
            }
        </script>
    </div>
</x-app-layout>
