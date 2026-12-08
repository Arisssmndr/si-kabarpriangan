<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman (Palet 60-30-10 Selaras Transaksi Koran) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Pengajuan Anggaran {{ $user->role_label }}
                        </h1>
                        @foreach($allowedBidangs as $kode => $info)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                                {{ $info['nama_lengkap'] }}
                            </span>
                        @endforeach
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-2xl">
                        Daftar usulan anggaran operasional unit, status verifikasi PR, dan realisasi pencairan kas.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('pengajuan-anggaran.rab-awal') }}"
                   class="inline-flex items-center justify-center gap-1.5 h-10 px-3.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-2xs transition whitespace-nowrap">
                    Usulan Awal RAB
                </a>

                <a href="{{ route('pengajuan-anggaran.create') }}"
                   class="inline-flex items-center justify-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Buat Pengajuan</span>
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 rounded-xl text-xs sm:text-sm font-semibold shadow-2xs">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-3.5 bg-slate-100 border border-slate-300 text-slate-800 rounded-xl text-xs sm:text-sm font-semibold shadow-2xs">
                {{ session('error') }}
            </div>
        @endif

        <!-- 2. Ringkasan Plafon RAB & Status Pengajuan (Strict 60-30-10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Sisa Plafon RAB</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-kp-blue-700 mt-1 block">
                    Rp {{ number_format($totalSisa, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">
                    RAB: <strong class="font-mono text-slate-700">Rp {{ number_format($totalPlafon, 0, ',', '.') }}</strong>
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Menunggu ACC</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1 block">{{ $summaryStats['pending'] }} Usulan</span>
                <span class="text-xs text-slate-500 mt-1 block">Antrean verifikasi Anggaran</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Disetujui (PR Terbit)</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-kp-blue-700 mt-1 block">{{ $summaryStats['approved'] }} Dokumen</span>
                <span class="text-xs text-slate-500 mt-1 block">Siap dicairkan via Kasir</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Sudah Dicairkan</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1 block">{{ $summaryStats['cair'] }} Transaksi</span>
                <span class="text-xs text-slate-500 mt-1 block">
                    Total: <strong class="font-mono text-slate-900">Rp {{ number_format($summaryStats['nominal_cair'], 0, ',', '.') }}</strong>
                </span>
            </div>
        </div>

        <!-- 3. Toolbar Filter & Pencarian (Selaras Transaksi Koran) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3.5">
            <div class="flex flex-wrap items-center gap-2 pb-3 border-b border-slate-100">
                @php
                    $tabs = [
                        'semua'    => ['label' => 'Semua', 'count' => $summaryStats['total']],
                        'pending'  => ['label' => 'Menunggu ACC', 'count' => $summaryStats['pending']],
                        'approved' => ['label' => 'Disetujui (PR)', 'count' => $summaryStats['approved']],
                        'cair'     => ['label' => 'Sudah Cair', 'count' => $summaryStats['cair']],
                        'rejected' => ['label' => 'Ditolak', 'count' => $summaryStats['rejected']],
                    ];
                @endphp
                @foreach($tabs as $key => $meta)
                    <a href="{{ route('pengajuan-anggaran.index', array_merge(request()->except('page'), ['tab' => $key])) }}"
                       class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg text-xs sm:text-sm border transition whitespace-nowrap {{ $tab === $key ? 'bg-kp-blue-600 text-white border-kp-blue-600 font-semibold shadow-2xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 font-medium' }}">
                        <span>{{ $meta['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded text-xs font-mono {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-white text-slate-600 border border-slate-200' }}">{{ $meta['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('pengajuan-anggaran.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="{{ count($allowedBidangs) > 1 ? 'sm:col-span-4' : 'sm:col-span-6' }}">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Data</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Ketik no. pengajuan, BP, atau keperluan..."
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                </div>

                @if(count($allowedBidangs) > 1)
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bidang</label>
                        <select name="kode_bagian" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                            <option value="">Semua</option>
                            @foreach($allowedBidangs as $kode => $info)
                                <option value="{{ $kode }}" {{ $filterBidang === $kode ? 'selected' : '' }}>{{ $info['nama_lengkap'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bulan</label>
                    <select name="bulan" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="">Semua Bulan</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ (string) $bulan === (string) $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tahun</label>
                    <select name="tahun" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        @for($y = date('Y') + 1; $y >= date('Y') - 2; $y--)
                            <option value="{{ $y }}" {{ (string) $tahun === (string) $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer whitespace-nowrap">
                        Cari
                    </button>
                    @if(request()->hasAny(['search', 'kode_bagian', 'bulan']) || ($tab !== 'semua'))
                        <a href="{{ route('pengajuan-anggaran.index') }}"
                           class="h-11 px-3.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 4. Tabel Riwayat Pengajuan (Referensi Transaksi Koran) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Pengajuan</th>
                            <th class="py-3 px-3.5">No. BP</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Bidang / COA</th>
                            <th class="py-3 px-3.5">Keperluan</th>
                            <th class="py-3 px-3.5">Pemohon</th>
                            <th class="py-3 px-3.5 text-right w-36">Nominal</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($pengajuanList as $key => $item)
                            @php
                                $bp = $item->buktiPengeluaran;
                                $kk = $bp?->kasKeluar;
                                $statusMeta = match ($item->status) {
                                    'approved' => ['label' => 'Disetujui (PR Terbit)', 'class' => 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200'],
                                    'cair'     => ['label' => 'Sudah Dicairkan', 'class' => 'bg-kp-blue-600 text-white border-kp-blue-600'],
                                    'rejected' => ['label' => 'Ditolak', 'class' => 'bg-slate-100 text-slate-500 border-slate-200'],
                                    default    => ['label' => 'Menunggu ACC', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition {{ $item->status === 'rejected' ? 'bg-slate-50/60 opacity-75' : '' }}">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">
                                    {{ $pengajuanList->firstItem() + $key }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700 text-sm">
                                    <a href="{{ route('pengajuan-anggaran.voucher', $item->id) }}" target="_blank" class="hover:underline">
                                        {{ $item->no_pengajuan }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-700 text-sm">
                                    {{ $bp?->no_bp ?: '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-mono font-normal">
                                    {{ $item->tanggal_pengajuan ? $item->tanggal_pengajuan->format('d/m/Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <span class="font-semibold text-slate-900">
                                        {{ $bp?->kode_bagian ? ($bp->kode_bagian . ' - ' . $bp->divisi) : $item->nama_divisi }}
                                    </span>
                                    @if($bp?->kode_perkiraan)
                                        <span class="text-slate-400 mx-1">|</span>
                                        <span class="font-mono text-xs text-slate-600">{{ $bp->kode_perkiraan }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 max-w-xs truncate" title="{{ $item->keterangan }}">
                                    {{ \Illuminate\Support\Str::limit($item->keterangan, 45) }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-normal">
                                    {{ $bp?->pemohon ?? $item->creator?->name ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                        <span class="text-slate-400 font-normal select-none">Rp</span>
                                        <span class="font-semibold text-slate-900 tabular-nums">{{ number_format((float) $item->nominal_diajukan, 0, ',', '.') }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $statusMeta['class'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <a href="{{ route('pengajuan-anggaran.voucher', $item->id) }}"
                                       target="_blank"
                                       class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition shadow-2xs">
                                        Cetak
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 px-4 text-center">
                                    <div class="text-slate-500 text-sm font-medium">
                                        Belum ada data pengajuan anggaran pada periode ini.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($pengajuanList->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">
                    {{ $pengajuanList->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
