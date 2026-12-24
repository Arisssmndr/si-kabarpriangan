<x-app-layout>
    <div class="space-y-6">

        @if(session('success'))
            <div class="bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-900 rounded-2xl p-4 shadow-2xs flex items-start gap-3">
                <svg class="w-5 h-5 text-kp-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-slate-50 border border-slate-200 text-slate-900 rounded-2xl p-4 shadow-2xs flex items-start gap-3">
                <svg class="w-5 h-5 text-slate-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">{{ session('error') }}</div>
            </div>
        @endif

        <!-- 1. Header Portal Pengajuan Anggaran Divisi (Standar 60-30-10 Kabar Priangan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Pengajuan Anggaran {{ $user->role_label }}
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-2xl">
                        Usulan anggaran operasional divisi periode {{ \Carbon\Carbon::createFromFormat('Y-m', $periodeIni)->translatedFormat('F Y') }}.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('pengajuan-anggaran.rab-awal') }}"
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs sm:text-sm border border-slate-300 shadow-2xs transition whitespace-nowrap">
                    <span>Pengajuan Awal RAB</span>
                </a>

                <a href="{{ route('pengajuan-anggaran.create') }}"
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs sm:text-sm shadow-xs transition whitespace-nowrap">
                    <span>+ Ajukan Anggaran</span>
                </a>
            </div>
        </div>

        <!-- 2. Ringkasan Plafon RAB & Status Pengajuan Divisi -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Sisa Plafon RAB Bulan Ini</span>
                <span class="text-xl font-black font-mono mt-1 block {{ $totalSisa > 0 ? 'text-[#0E527B]' : 'text-slate-600' }}">
                    Rp {{ number_format($totalSisa, 2, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 mt-1 block">
                    Usulan Awal: <strong class="font-mono text-slate-700">Rp {{ number_format($totalPengajuanAwal ?? 0, 2, ',', '.') }}</strong> &bull;
                    RAB: <strong class="font-mono text-slate-700">Rp {{ number_format($totalPlafon, 2, ',', '.') }}</strong>
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Menunggu Verifikasi (ACC)</span>
                <span class="text-xl font-black font-mono text-slate-700 mt-1 block">{{ $summaryStats['pending'] }} Usulan</span>
                <span class="text-[11px] text-slate-700 font-semibold mt-1 block">Sedang diproses Divisi Anggaran</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Disetujui (PR / Siap Cair)</span>
                <span class="text-xl font-black font-mono text-kp-blue-700 mt-1 block">{{ $summaryStats['approved'] }} Dokumen</span>
                <span class="text-[11px] text-kp-blue-700 font-semibold mt-1 block">Siap dicairkan melalui Kasir</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Sudah Dicairkan (BKK)</span>
                <span class="text-xl font-black font-mono text-slate-900 mt-1 block">{{ $summaryStats['cair'] }} Transaksi</span>
                <span class="text-[11px] text-slate-500 mt-1 block">
                    Total Cair: <strong class="font-mono text-slate-800">Rp {{ number_format($summaryStats['nominal_cair'], 2, ',', '.') }}</strong>
                </span>
            </div>
        </div>

        @if(count($bidangCards) > 1 && count($bidangCards) <= 4)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($bidangCards as $card)
                    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-black text-slate-900">{{ $card['nama_lengkap'] }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                Terpakai: <span class="font-mono font-bold text-slate-700">Rp {{ number_format($card['realisasi'], 2, ',', '.') }}</span>
                                / Plafon: <span class="font-mono font-bold text-slate-700">Rp {{ number_format($card['plafon'], 2, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Sisa RAB</span>
                            <span class="text-sm font-black font-mono {{ $card['sisa'] > 0 ? 'text-kp-blue-700' : 'text-slate-600' }}">
                                Rp {{ number_format($card['sisa'], 2, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- 3. Filter Status & Pencarian -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-3">
                @php
                    $tabs = [
                        'semua'    => ['label' => 'Semua Usulan', 'count' => $summaryStats['total']],
                        'pending'  => ['label' => 'Menunggu ACC', 'count' => $summaryStats['pending']],
                        'approved' => ['label' => 'Disetujui (PR)', 'count' => $summaryStats['approved']],
                        'cair'     => ['label' => 'Sudah Cair (BKK)', 'count' => $summaryStats['cair']],
                        'rejected' => ['label' => 'Ditolak', 'count' => $summaryStats['rejected']],
                    ];
                @endphp
                @foreach($tabs as $key => $meta)
                    <a href="{{ route('pengajuan-anggaran.index', array_merge(request()->except('page'), ['tab' => $key])) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $tab === $key ? 'bg-[#0E527B] text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        <span>{{ $meta['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">{{ $meta['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('pengajuan-anggaran.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="{{ count($allowedBidangs) > 1 ? 'sm:col-span-3' : 'sm:col-span-6' }}">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Cari No. Pengajuan / BP / Keperluan / COA</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Contoh: ANG-202612, kertas, dinas..."
                           class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500">
                </div>

                @if(count($allowedBidangs) > 1)
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Filter Bidang</label>
                        <select name="kode_bagian" class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                            <option value="">-- Semua Bidang Saya --</option>
                            @foreach($allowedBidangs as $kode => $info)
                                <option value="{{ $kode }}" {{ $filterBidang === $kode ? 'selected' : '' }}>{{ $info['nama_lengkap'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bulan</label>
                    <select name="bulan" class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        <option value="">Semua Bulan</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ (string) $bulan === (string) $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tahun</label>
                    <select name="tahun" class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        @for($y = date('Y') + 1; $y >= date('Y') - 2; $y--)
                            <option value="{{ $y }}" {{ (string) $tahun === (string) $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 h-10 px-4 rounded-xl bg-[#0E527B] hover:bg-[#07334F] text-white text-xs font-bold transition cursor-pointer whitespace-nowrap">
                        Filter
                    </button>
                    <a href="{{ route('pengajuan-anggaran.index') }}" class="h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 flex items-center justify-center whitespace-nowrap">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- 4. Tabel Daftar Pengajuan Anggaran Divisi -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                    Daftar Usulan Anggaran Unit
                </span>
                <span class="text-xs text-slate-500 font-medium">
                    Total: <strong class="text-slate-900">{{ $pengajuanList->total() }}</strong> pengajuan
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5">No. Usulan</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">No. BP</th>
                            <th class="py-3 px-3.5">No. Register</th>
                            <th class="py-3 px-3.5">No. BKK</th>
                            <th class="py-3 px-3.5">Bidang / Divisi</th>
                            <th class="py-3 px-3.5">Kode COA</th>
                            <th class="py-3 px-3.5">Keperluan</th>
                            <th class="py-3 px-3.5">Pemohon</th>
                            <th class="py-3 px-3.5 text-right">Nominal Usulan</th>
                            <th class="py-3 px-3.5 text-right">Nominal ACC</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5">Approver</th>
                            <th class="py-3 px-3.5 text-center">Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($pengajuanList as $item)
                            @php
                                $bp = $item->buktiPengeluaran;
                                $kk = $bp?->kasKeluar;
                                $statusMeta = match($item->status) {
                                    'approved' => ['class' => 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200', 'label' => 'Disetujui'],
                                    'cair'     => ['class' => 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200', 'label' => 'Sudah Cair'],
                                    'rejected' => ['class' => 'bg-slate-100 text-slate-500 border-slate-200', 'label' => 'Ditolak'],
                                    default    => ['class' => 'bg-slate-100 text-slate-700 border-slate-300', 'label' => 'Menunggu ACC'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">{{ $item->no_pengajuan }}</td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $item->tanggal_pengajuan ? $item->tanggal_pengajuan->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-700">{{ $bp?->no_bp ?? '-' }}</td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">{{ $bp?->no_register_anggaran ?? '-' }}</td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">{{ $kk?->no_bkk ?? '-' }}</td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $bp?->kode_bagian ? ($bp->kode_bagian . ' - ' . $bp->divisi) : $item->nama_divisi }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">{{ $bp?->kode_perkiraan ?? '-' }}</td>
                                <td class="py-3.5 px-3.5 text-slate-700 max-w-[240px] truncate" title="{{ $item->keterangan }}">
                                    {{ $item->keterangan }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700">
                                    {{ $bp?->pemohon ?? $item->creator?->name ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-slate-900">
                                    Rp {{ number_format((float) $item->nominal_diajukan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-kp-blue-700">
                                    {{ $item->nominal_disetujui ? 'Rp ' . number_format((float) $item->nominal_disetujui, 2, ',', '.') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md border text-xs font-medium {{ $statusMeta['class'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600">
                                    {{ $item->approver?->name ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <a href="{{ route('pengajuan-anggaran.voucher', $item->id) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-[11px] transition">
                                        Cetak Bukti
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-4 text-center">
                                    <div class="text-slate-400 text-xs font-semibold">
                                        Belum ada pengajuan anggaran pada periode atau filter ini.
                                    </div>
                                    <a href="{{ route('pengajuan-anggaran.create') }}"
                                       class="inline-flex items-center gap-1.5 mt-3 px-4 py-2 rounded-xl bg-[#0E527B] hover:bg-[#07334F] text-white text-xs font-bold transition whitespace-nowrap">
                                        + Buat Pengajuan Anggaran Pertama
                                    </a>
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
