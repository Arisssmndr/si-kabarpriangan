<x-app-layout>
    @php
        $canApproveAnggaran = Auth::user()?->isManajerKeuangan() ?? false;
    @endphp
    <div class="space-y-5">

        <!-- Header Halaman Anggaran Terpadu (Standar 60-30-10 Kabar Priangan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" 
                     alt="Kabar Priangan" 
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Pengajuan Anggaran &amp; Realisasi Kas (BP Priangan)
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Alokasi pos bidang, persetujuan register anggaran (PR), dan realisasi kas keluar (BKK KO) terintegrasi ke buku kas.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                @if($canApproveAnggaran && $pendingCount > 0)
                    <a href="{{ route('keuangan.anggaran.index', ['tab' => 'pending']) }}"
                       class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 text-xs sm:text-sm font-semibold transition whitespace-nowrap">
                        <span>Approval Pending ({{ $pendingCount }})</span>
                    </a>
                @endif

                <a href="{{ route('keuangan.anggaran.rekap-bp') }}" target="_blank"
                   class="inline-flex items-center h-10 px-4 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold shadow-2xs transition whitespace-nowrap">
                    <span>Cetak Rekap BP</span>
                </a>

                <a href="{{ route('keuangan.anggaran.create') }}" 
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                    <span>+ Entry BP Priangan</span>
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 text-xs font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('success') }}</span>
                <button type="button" @click="$el.parentElement.remove()" class="text-kp-blue-600 hover:text-kp-blue-800 text-sm font-bold">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-slate-100 border border-slate-300 text-slate-800 text-xs font-semibold flex items-center justify-between shadow-2xs">
                <span>{{ session('error') }}</span>
                <button type="button" @click="$el.parentElement.remove()" class="text-slate-500 hover:text-slate-800 text-sm font-bold">&times;</button>
            </div>
        @endif

        <!-- KPI Ringkas Anggaran & Kas Keluar (Standar 60-30-10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Usulan BP</span>
                <p class="text-xl font-bold text-slate-900 mt-1 font-tabular font-mono whitespace-nowrap">
                    Rp {{ number_format($totalDiajukan, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">Seluruh usulan unit bidang</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Dana Cair (Kas)</span>
                <p class="text-xl font-bold text-kp-blue-700 mt-1 font-tabular font-mono whitespace-nowrap">
                    Rp {{ number_format($totalDicairkan, 2, ',', '.') }}
                </p>
                <span class="text-xs text-slate-400 mt-1 block">BKK terbit &amp; saldo kas terpotong</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Status Pengajuan &amp; ACC</span>
                <p class="text-xl font-bold text-slate-900 mt-1 font-tabular whitespace-nowrap">
                    {{ $approvedCount }} <span class="text-xs font-normal text-slate-500">Masuk Kas</span> / {{ $pendingCount }} <span class="text-xs font-normal text-slate-500">Pending</span>
                </p>
                <span class="text-xs text-slate-400 mt-1 block">
                    @if($canApproveAnggaran && $pendingCount > 0)
                        <a href="#panel-approval-keuangan" class="text-kp-blue-700 hover:underline font-semibold">
                            {{ $pendingCount }} pengajuan menunggu ACC &rarr;
                        </a>
                    @else
                        Pengajuan ACC otomatis masuk antrean Kas
                    @endif
                </span>
            </div>

            @if($canApproveAnggaran)
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Saldo Kas Tersedia</span>
                    <p class="text-xl font-bold text-kp-blue-700 mt-1 font-tabular font-mono whitespace-nowrap">
                        Rp {{ number_format($currentKasSaldo, 2, ',', '.') }}
                    </p>
                    <div class="mt-1 text-xs text-slate-400 flex items-center justify-between">
                        <span>Likuiditas Kasir</span>
                        <a href="{{ route('keuangan.kas.index') }}" class="text-kp-blue-700 hover:underline font-semibold">Buka Buku Kas &rarr;</a>
                    </div>
                </div>
            @else
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total BP Selesai (Cair)</span>
                    <p class="text-xl font-bold text-kp-blue-700 mt-1 font-tabular whitespace-nowrap">
                        {{ $cairCount }} <span class="text-xs font-normal text-slate-400">Dokumen BKK</span>
                    </p>
                    <span class="text-xs text-slate-400 mt-1 block">Direalisasikan oleh Kasir</span>
                </div>
            @endif
        </div>

        @if($canApproveAnggaran && isset($pendingQueue) && $pendingQueue->isNotEmpty())
            <!-- Panel Khusus Approval Manajer Keuangan (60-30-10) -->
            <div id="panel-approval-keuangan" class="bg-white border border-kp-blue-200 rounded-xl p-4 sm:p-5 shadow-xs space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2.5 border-b border-slate-200">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-kp-blue-600 text-white text-xs font-bold">ACC</span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">
                                Antrean Persetujuan Anggaran (Menunggu ACC Manajer Keuangan)
                            </h2>
                            <p class="text-xs text-slate-500">
                                Klik <strong>Setujui (ACC)</strong> untuk menetapkan nominal &amp; menerbitkan Register PR, atau <strong>Tolak</strong> permohonan.
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 self-start sm:self-auto">
                        {{ $pendingCount }} Dokumen Menunggu ACC
                    </span>
                </div>

                <div class="space-y-2.5">
                    @foreach($pendingQueue as $pendingItem)
                        @php $pendingBp = $pendingItem->buktiPengeluaran; @endphp
                        <div class="bg-slate-50/70 border border-slate-200 rounded-xl p-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-xs font-bold text-kp-blue-700">{{ $pendingItem->no_pengajuan }}</span>
                                    @if($pendingBp)
                                        <span class="px-2 py-0.5 rounded text-xs font-mono font-semibold bg-white text-slate-700 border border-slate-200">
                                            {{ $pendingBp->no_bp }}
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-white text-slate-700 border border-slate-200">
                                        {{ $pendingItem->nama_divisi }}
                                    </span>
                                    <span class="text-[11px] text-slate-500 font-mono">
                                        {{ $pendingItem->tanggal_pengajuan?->format('d/m/Y') }} &bull; {{ $pendingBp?->pemohon ?: ($pendingItem->creator->name ?? 'Staf') }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-700 leading-snug">
                                    {{ $pendingItem->keterangan }}
                                    @if($pendingBp?->kode_perkiraan)
                                        <span class="text-[10px] font-mono text-slate-400 ml-1">(COA: {{ $pendingBp->kode_perkiraan }})</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center justify-between lg:justify-end gap-3 shrink-0 pt-2 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                                <div class="text-left lg:text-right">
                                    <div class="text-[10px] font-bold uppercase text-slate-400">Nominal Diajukan</div>
                                    <div class="font-mono text-sm font-black text-kp-blue-950">
                                        Rp {{ number_format($pendingItem->nominal_diajukan, 2, ',', '.') }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <form id="form-queue-approve-{{ $pendingItem->id }}" action="{{ route('keuangan.anggaran.approve', $pendingItem->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="nominal_disetujui" value="{{ (int) $pendingItem->nominal_diajukan }}">
                                        <button type="button"
                                                onclick="openAnggaranModal({
                                                    type: 'approve',
                                                    formId: 'form-queue-approve-{{ $pendingItem->id }}',
                                                    anggaranId: '{{ $pendingItem->id }}',
                                                    noPengajuan: '{{ $pendingItem->no_pengajuan }}',
                                                    noBp: '{{ $pendingBp?->no_bp ?? '-' }}',
                                                    divisi: '{{ addslashes($pendingItem->nama_divisi) }}',
                                                    nominalFormatted: 'Rp {{ number_format($pendingItem->nominal_diajukan, 2, ',', '.') }}',
                                                    nominalRaw: {{ (int) $pendingItem->nominal_diajukan }}
                                                })"
                                                class="px-3.5 py-2 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold transition shadow-2xs cursor-pointer">
                                            Setujui (ACC)
                                        </button>
                                    </form>

                                    <form id="form-queue-reject-{{ $pendingItem->id }}" action="{{ route('keuangan.anggaran.reject', $pendingItem->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="button"
                                                onclick="openAnggaranModal({
                                                    type: 'reject',
                                                    formId: 'form-queue-reject-{{ $pendingItem->id }}',
                                                    anggaranId: '{{ $pendingItem->id }}',
                                                    noPengajuan: '{{ $pendingItem->no_pengajuan }}',
                                                    noBp: '{{ $pendingBp?->no_bp ?? '-' }}',
                                                    divisi: '{{ addslashes($pendingItem->nama_divisi) }}',
                                                    nominalFormatted: 'Rp {{ number_format($pendingItem->nominal_diajukan, 2, ',', '.') }}',
                                                    nominalRaw: {{ (int) $pendingItem->nominal_diajukan }}
                                                })"
                                                class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                            Tolak
                                        </button>
                                    </form>

                                    <a href="{{ route('keuangan.anggaran.voucher', $pendingItem->id) }}" target="_blank"
                                       class="px-2.5 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Filter & Submenu Bar (60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-200 pb-3 overflow-x-auto text-xs font-bold">
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'semua']) }}" 
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'semua' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    <span>Semua Anggaran &amp; BP</span>
                </a>
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'pending']) }}" 
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'pending' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    <span>Menunggu Review / ACC</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tab === 'pending' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $pendingCount }}</span>
                </a>
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'approved']) }}" 
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'approved' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    <span>Disetujui (Masuk Kas)</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tab === 'approved' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $approvedCount }}</span>
                </a>
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'cair']) }}" 
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'cair' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    <span>Sudah Cair (BKK Terbit)</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tab === 'cair' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $cairCount }}</span>
                </a>
                <a href="{{ route('keuangan.anggaran.index', ['tab' => 'cek_pencairan']) }}" 
                   class="px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0 {{ $tab === 'cek_pencairan' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>Cek Pencairan BP</span>
                </a>
            </div>

            <!-- Form Pencarian & Filter Divisi -->
            <form method="GET" action="{{ route('keuangan.anggaran.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="sm:col-span-5">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Data</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Ketik No. BP, Register PR, atau keterangan..." 
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                </div>

                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bidang / Divisi</label>
                    <select name="divisi" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="">Semua Bidang Priangan</option>
                        @foreach($daftarDivisi as $key => $label)
                            <option value="{{ $key }}" {{ request('divisi') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white rounded-xl text-sm font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                        Cari
                    </button>
                    @if(request()->hasAny(['q', 'divisi']))
                        <a href="{{ route('keuangan.anggaran.index', ['tab' => $tab]) }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold flex items-center justify-center transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Data Pengajuan Anggaran & Bukti Pengeluaran (1 Kolom 1 Data, Selaras Role Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Pengajuan</th>
                            <th class="py-3 px-3.5">No. BP</th>
                            <th class="py-3 px-3.5">No. Register PR</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Bidang / Divisi</th>
                            <th class="py-3 px-3.5">Kode COA</th>
                            <th class="py-3 px-3.5">Pemohon</th>
                            <th class="py-3 px-3.5">Keperluan</th>
                            <th class="py-3 px-3.5 text-right">Nominal Usulan</th>
                            <th class="py-3 px-3.5 text-right">Nominal ACC</th>
                            <th class="py-3 px-3.5">No. BKK</th>
                            <th class="py-3 px-3.5">Tgl Cair</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center sticky right-0 bg-slate-50 shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.08)]">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($pengajuans as $idx => $anggaran)
                            @php
                                $bp = $anggaran->buktiPengeluaran;
                                $kk = $bp?->kasKeluar;
                            @endphp
                            <tr id="row-anggaran-{{ $anggaran->id }}" class="group hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">
                                    {{ ($pengajuans->firstItem() ?? 1) + $idx }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    {{ $anggaran->no_pengajuan }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-700">
                                    {{ $bp?->no_bp ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $bp?->no_register_anggaran ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $anggaran->tanggal_pengajuan->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $anggaran->nama_divisi }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $bp?->kode_perkiraan ?: '6.00.01.00.01.04' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700">
                                    {{ $bp?->pemohon ?: ($anggaran->creator->name ?? 'Staf') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 max-w-[240px] truncate" title="{{ $anggaran->keterangan }}">
                                    {{ $anggaran->keterangan }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-900">
                                    Rp {{ number_format($anggaran->nominal_diajukan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-kp-blue-700" id="nominal-disetujui-{{ $anggaran->id }}">
                                    {{ $anggaran->nominal_disetujui ? 'Rp ' . number_format($anggaran->nominal_disetujui, 2, ',', '.') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-700">
                                    @if($anggaran->status === 'cair')
                                        {{ $kk?->no_bkk ?: ('KO-' . date('Ym') . str_pad($anggaran->id, 4, '0', STR_PAD_LEFT)) }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $anggaran->status === 'cair' ? ($anggaran->tanggal_cair ? $anggaran->tanggal_cair->format('d/m/Y') : date('d/m/Y')) : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center" id="status-cell-{{ $anggaran->id }}">
                                    @if($anggaran->status === 'pending')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-300">
                                            Pending
                                        </span>
                                    @elseif($anggaran->status === 'approved')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Approved
                                        </span>
                                    @elseif($anggaran->status === 'cair')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Cair
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center sticky right-0 bg-white group-hover:bg-slate-50/80 shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.08)]" id="action-cell-{{ $anggaran->id }}">
                                    <div class="flex items-center justify-center gap-1.5">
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
                                                                nominalFormatted: 'Rp {{ number_format($anggaran->nominal_diajukan, 2, ',', '.') }}',
                                                                nominalRaw: {{ (int)$anggaran->nominal_diajukan }}
                                                            })"
                                                            class="px-2.5 py-1 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-semibold transition cursor-pointer">
                                                        ACC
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
                                                                nominalFormatted: 'Rp {{ number_format($anggaran->nominal_diajukan, 2, ',', '.') }}',
                                                                nominalRaw: {{ (int)$anggaran->nominal_diajukan }}
                                                            })"
                                                            class="px-2.5 py-1 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-500">Menunggu ACC</span>
                                            @endif
                                        @elseif($anggaran->status === 'approved')
                                            @if($canApproveAnggaran || Auth::user()?->hasRole('kasir'))
                                                <a href="{{ route('keuangan.kas.index') }}#panel-siap-cair-kas"
                                                   class="px-2.5 py-1 rounded-lg bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-700 border border-kp-blue-200 text-xs font-semibold inline-flex items-center gap-1 transition whitespace-nowrap">
                                                    Proses di Kas &rarr;
                                                </a>
                                            @else
                                                <span class="text-xs text-kp-blue-700 font-medium">Antrean Kas</span>
                                            @endif
                                        @elseif($anggaran->status === 'cair')
                                            <a href="{{ route('keuangan.anggaran.voucher', $anggaran->id) }}" target="_blank"
                                               class="px-2.5 py-1 rounded-lg border border-kp-blue-200 bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-700 text-xs font-semibold inline-flex items-center transition">
                                                Cetak BKK
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">Ditolak</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15" class="py-12 text-center text-slate-500 font-normal">
                                    Belum ada pengajuan anggaran / BP Priangan.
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

        <!-- ==========================================================
             CUSTOM MODAL KONFIRMASI WORKFLOW ANGGARAN (ACC / TOLAK / CAIRKAN)
             ========================================================== -->
        <div id="anggaran-confirm-modal"
             style="display: none; position: fixed; inset: 0; z-index: 9999; background-color: rgba(15, 23, 42, 0.55); backdrop-filter: blur(2px); align-items: center; justify-content: center; padding: 1rem;"
             onclick="if(event.target === this) closeAnggaranModal()">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg w-full max-w-md overflow-hidden" style="max-width: 28rem; width: 100%;">
                <!-- Header Modal -->
                <div id="modal-header-bar" class="px-6 py-4 bg-kp-blue-50 border-b border-kp-blue-200 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        
                        <h3 id="modal-title" class="text-sm font-black text-kp-blue-950 uppercase tracking-wider">
                            Konfirmasi Tindakan
                        </h3>
                    </div>
                    <button type="button" onclick="closeAnggaranModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold leading-none cursor-pointer">&times;</button>
                </div>

                <!-- Body Modal -->
                <div class="p-6 space-y-4">
                    <p id="modal-desc" class="text-xs text-slate-600 leading-relaxed font-medium"></p>

                    <!-- Ringkasan Dokumen -->
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">No. Pengajuan / BP:</span>
                            <span id="modal-doc-no" class="font-mono font-bold text-slate-900">-</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Bidang / Bagian:</span>
                            <span id="modal-divisi" class="font-bold text-kp-blue-950">-</span>
                        </div>
                        <div class="flex items-center justify-between pt-1.5 border-t border-slate-200">
                            <span class="text-slate-500 font-semibold">Nominal Usulan:</span>
                            <span id="modal-nominal" class="font-mono font-black text-kp-blue-700 text-sm">-</span>
                        </div>
                    </div>

                    <!-- Field Tambahan Khusus ACC (Nominal Disetujui) -->
                    <div id="modal-section-approve" style="display: none;" class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700">
                            Nominal Disetujui / ACC (Rp)
                        </label>
                        <input type="number" id="modal-input-nominal-acc" min="1000" step="any"
                               class="w-full rounded-xl border-slate-300 text-sm font-mono font-bold text-slate-900 focus:border-kp-blue-500 focus:ring-kp-blue-500">
                        <p class="text-[11px] text-slate-400">Sistem akan otomatis menerbitkan Nomor Register Anggaran (PR).</p>
                    </div>

                    <!-- Field Tambahan Khusus Pencairan BKK -->
                    <div id="modal-section-cairkan" style="display: none;" class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Realisasi Kas (BKK)</label>
                            <input type="date" id="modal-input-tanggal-cair" value="{{ date('Y-m-d') }}"
                                   class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold text-slate-900 focus:border-kp-blue-500 focus:ring-kp-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pengeluaran Kas</label>
                            <select id="modal-input-metode-cair"
                                    class="w-full rounded-xl border-slate-300 text-xs font-bold text-slate-800 focus:border-kp-blue-500 focus:ring-kp-blue-500">
                                <option value="kas_fisik">Kas Fisik / Kas Tunai Kasir</option>
                                <option value="transfer_bank">Transfer Rekening Bank</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Footer Modal -->
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeAnggaranModal()"
                            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition cursor-pointer whitespace-nowrap">
                        Batal
                    </button>
                    <button type="button" id="modal-confirm-btn" onclick="submitAnggaranModal()"
                            class="px-4 py-2 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold transition shadow-xs cursor-pointer whitespace-nowrap">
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
                    headerBar.className = 'px-6 py-4 bg-kp-blue-50 border-b border-kp-blue-200 flex items-center justify-between';
                    badgeDot.className = 'w-2.5 h-2.5 rounded-full bg-kp-blue-600';
                    confirmBtn.className = 'px-4 py-2 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold transition shadow-xs cursor-pointer';
                    confirmBtn.textContent = 'Ya, Setujui & Terbitkan PR';
                } else if (data.type === 'cairkan') {
                    title.textContent = 'Pencairan Kas & Terbitkan BKK (KO)';
                    desc.textContent = 'Konfirmasi pencairan dana ke pemohon. Sistem akan otomatis menerbitkan Bukti Kas Keluar (BKK) dan memotong saldo Buku Kas secara real-time.';
                    secCairkan.style.display = 'block';
                    headerBar.className = 'px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between';
                    badgeDot.className = 'w-2.5 h-2.5 rounded-full bg-kp-blue-600';
                    confirmBtn.className = 'px-4 py-2 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white border border-slate-500 text-xs font-black transition shadow-xs cursor-pointer';
                    confirmBtn.textContent = 'Ya, Cairkan & Terbitkan BKK';
                } else if (data.type === 'reject') {
                    title.textContent = 'Tolak Pengajuan Anggaran';
                    desc.textContent = 'Apakah Anda yakin ingin menolak permohonan anggaran ini? Dokumen yang ditolak tidak dapat dicairkan ke Kas.';
                    headerBar.className = 'px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between';
                    badgeDot.className = 'w-2.5 h-2.5 rounded-full bg-kp-blue-600';
                    confirmBtn.className = 'px-4 py-2 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-600 text-white text-xs font-bold transition shadow-xs cursor-pointer';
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
                    const accInput = form.querySelector('input[name="nominal_disetujui"]');
                    const modalAccVal = document.getElementById('modal-input-nominal-acc').value;
                    if (accInput && modalAccVal) {
                        accInput.value = modalAccVal;
                    }
                } else if (activeAnggaranModal.type === 'cairkan') {
                    const tglInput = form.querySelector('input[name="tanggal_cair"]');
                    const metodeInput = form.querySelector('input[name="metode_bayar"]');
                    if (tglInput) tglInput.value = document.getElementById('modal-input-tanggal-cair').value;
                    if (metodeInput) metodeInput.value = document.getElementById('modal-input-metode-cair').value;
                }

                form.submit();
            }
        </script>
    </div>
</x-app-layout>
