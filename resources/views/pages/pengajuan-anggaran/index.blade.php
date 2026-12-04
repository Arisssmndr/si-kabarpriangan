<x-app-layout>
    <div class="space-y-6">

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-2xl p-4 shadow-2xs flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-900 rounded-2xl p-4 shadow-2xs flex items-start gap-3">
                <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">{{ session('error') }}</div>
            </div>
        @endif

        <!-- 1. Header Portal Pengajuan Anggaran Divisi -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#0E527B] text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                            Pengajuan Anggaran {{ $user->role_label }}
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-[#0E527B] border border-sky-200">
                            Periode {{ \Carbon\Carbon::createFromFormat('Y-m', $periodeIni)->translatedFormat('F Y') }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Pengajuan usulan anggaran operasional langsung ke sistem Divisi Anggaran &amp; Keuangan tanpa formulir manual.
                    </p>
                    <div class="flex flex-wrap items-center gap-1.5 mt-2.5">
                        @foreach($allowedBidangs as $kode => $info)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                Bidang {{ $info['nama_lengkap'] }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('pengajuan-anggaran.rab-awal') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-sky-50 text-[#0E527B] font-bold text-xs border border-sky-300 shadow-2xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                    </svg>
                    <span>Pengajuan Awal RAB</span>
                </a>

                <a href="{{ route('pengajuan-anggaran.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-amber-950 font-black text-xs border border-amber-500/40 shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Ajukan Anggaran Baru</span>
                </a>
            </div>
        </div>

        <!-- 2. Ringkasan Plafon RAB & Status Pengajuan Divisi -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Sisa Plafon RAB Bulan Ini</span>
                <span class="text-xl font-black font-mono mt-1 block {{ $totalSisa > 0 ? 'text-[#0E527B]' : 'text-rose-600' }}">
                    Rp {{ number_format($totalSisa, 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 mt-1 block">
                    Usulan Awal: <strong class="font-mono text-slate-700">Rp {{ number_format($totalPengajuanAwal ?? 0, 0, ',', '.') }}</strong> &bull;
                    RAB: <strong class="font-mono text-slate-700">Rp {{ number_format($totalPlafon, 0, ',', '.') }}</strong>
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Menunggu Verifikasi (ACC)</span>
                <span class="text-xl font-black font-mono text-amber-700 mt-1 block">{{ $summaryStats['pending'] }} Usulan</span>
                <span class="text-[11px] text-amber-700 font-semibold mt-1 block">Sedang diproses Divisi Anggaran</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Disetujui (PR / Siap Cair)</span>
                <span class="text-xl font-black font-mono text-emerald-700 mt-1 block">{{ $summaryStats['approved'] }} Dokumen</span>
                <span class="text-[11px] text-emerald-700 font-semibold mt-1 block">Siap dicairkan melalui Kasir</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Sudah Dicairkan (BKK)</span>
                <span class="text-xl font-black font-mono text-slate-900 mt-1 block">{{ $summaryStats['cair'] }} Transaksi</span>
                <span class="text-[11px] text-slate-500 mt-1 block">
                    Total Cair: <strong class="font-mono text-slate-800">Rp {{ number_format($summaryStats['nominal_cair'], 0, ',', '.') }}</strong>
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
                                Terpakai: <span class="font-mono font-bold text-slate-700">Rp {{ number_format($card['realisasi'], 0, ',', '.') }}</span>
                                / Plafon: <span class="font-mono font-bold text-slate-700">Rp {{ number_format($card['plafon'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Sisa RAB</span>
                            <span class="text-sm font-black font-mono {{ $card['sisa'] > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                Rp {{ number_format($card['sisa'], 0, ',', '.') }}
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
                           class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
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
                    <button type="submit" class="flex-1 h-10 px-4 rounded-xl bg-[#0E527B] hover:bg-[#07334F] text-white text-xs font-bold transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('pengajuan-anggaran.index') }}" class="h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 flex items-center justify-center">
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
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-4">Tanggal &amp; No. Usulan</th>
                            <th class="py-3 px-4">Dokumen BP / Register</th>
                            <th class="py-3 px-4">Bidang &amp; Perkiraan COA</th>
                            <th class="py-3 px-4">Keperluan &amp; Pemohon</th>
                            <th class="py-3 px-4 text-right">Nominal Usulan</th>
                            <th class="py-3 px-4 text-center">Status Verifikasi</th>
                            <th class="py-3 px-4 text-center">Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($pengajuanList as $item)
                            @php
                                $bp = $item->buktiPengeluaran;
                                $kk = $bp?->kasKeluar;
                                $statusMeta = match($item->status) {
                                    'approved' => ['class' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'label' => 'Disetujui (PR Terbit)'],
                                    'cair'     => ['class' => 'bg-sky-50 text-[#0E527B] border-sky-200', 'label' => 'Sudah Dicairkan'],
                                    'rejected' => ['class' => 'bg-rose-50 text-rose-800 border-rose-200', 'label' => 'Ditolak'],
                                    default    => ['class' => 'bg-amber-50 text-amber-800 border-amber-200', 'label' => 'Menunggu ACC'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                    <div class="font-mono font-bold text-slate-900">{{ $item->no_pengajuan }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $item->tanggal_pengajuan ? $item->tanggal_pengajuan->translatedFormat('d M Y') : '-' }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                    <div class="font-mono font-semibold text-slate-800">{{ $bp?->no_bp ?? '-' }}</div>
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @if($bp?->no_register_anggaran)
                                            <span class="inline-block px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[10px] font-bold">
                                                {{ $bp->no_register_anggaran }}
                                            </span>
                                        @endif
                                        @if($kk?->no_bkk)
                                            <span class="inline-block px-2 py-0.5 rounded bg-sky-50 text-[#0E527B] border border-sky-200 font-mono text-[10px] font-bold">
                                                {{ $kk->no_bkk }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 align-top">
                                    <div class="font-bold text-slate-800 whitespace-nowrap">
                                        {{ $bp?->kode_bagian ? ($bp->kode_bagian . ' - ' . $bp->divisi) : $item->nama_divisi }}
                                    </div>
                                    @if($bp?->kode_perkiraan)
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            <span class="font-mono font-semibold text-slate-700">{{ $bp->kode_perkiraan }}</span>
                                            &mdash; {{ $bp->nama_perkiraan }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 align-top min-w-[200px] max-w-xs">
                                    <div class="text-slate-800 leading-relaxed">{{ $item->keterangan }}</div>
                                    <div class="text-[11px] text-slate-500 mt-1">
                                        Pemohon: <span class="font-semibold text-slate-700">{{ $bp?->pemohon ?? $item->creator?->name ?? '-' }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 align-top text-right font-mono whitespace-nowrap">
                                    <div class="font-black text-slate-900">
                                        Rp {{ number_format((float) $item->nominal_diajukan, 0, ',', '.') }}
                                    </div>
                                    @if($item->nominal_disetujui && (float) $item->nominal_disetujui !== (float) $item->nominal_diajukan)
                                        <div class="text-[11px] text-emerald-700 font-bold mt-0.5">
                                            ACC: Rp {{ number_format((float) $item->nominal_disetujui, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 align-top text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-[11px] font-bold {{ $statusMeta['class'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                    @if($item->approver)
                                        <div class="text-[10px] text-slate-500 mt-1">Oleh: {{ $item->approver->name }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 align-top text-center whitespace-nowrap">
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
                                       class="inline-flex items-center gap-1.5 mt-3 px-4 py-2 rounded-xl bg-[#0E527B] hover:bg-[#07334F] text-white text-xs font-bold transition">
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
