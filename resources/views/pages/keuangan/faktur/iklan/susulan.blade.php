<x-app-layout>
    <div class="space-y-6">

        <!-- Header -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center text-xl shrink-0">
                    ⚡
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                            FAKTUR IKLAN SUSULAN
                        </h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800">
                            Order Susulan &amp; Deadline
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kelola faktur iklan yang terbit susulan akibat pemesanan mendadak, perubahan materi redaksi, atau pemuatan di luar closing reguler
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('keuangan.faktur.create', ['kategori' => 'iklan', 'tipe_faktur' => 'susulan']) }}" 
                   class="h-9 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-600 text-white text-xs font-bold flex items-center gap-1.5 shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ Terbitkan Faktur Iklan Susulan</span>
                </a>
            </div>
        </div>

        <!-- KPI Ringkas Faktur Iklan Susulan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 font-mono">Total Faktur Susulan</span>
                <div class="mt-2 text-2xl font-black text-slate-600 tracking-tight">
                    {{ $totalSusulanCount }} <span class="text-xs font-medium text-slate-500">Dokumen</span>
                </div>
                <div class="mt-2 text-xs text-slate-500">
                    Order iklan susulan terdaftar
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 font-mono">Nilai Tagihan Susulan</span>
                <div class="mt-2 text-2xl font-black text-slate-900 tracking-tight font-mono">
                    Rp {{ number_format($totalSusulanTagihan, 2, ',', '.') }}
                </div>
                <div class="mt-2 text-xs text-slate-500">
                    Total omset iklan susulan
                </div>
            </div>

            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-kp-blue-700 font-mono">Setoran Terbayar (Kas)</span>
                <div class="mt-2 text-2xl font-black text-kp-blue-600 tracking-tight font-mono">
                    Rp {{ number_format($totalSusulanTerbayar, 2, ',', '.') }}
                </div>
                <div class="mt-2 text-xs text-kp-blue-700 font-semibold">
                    {{ $totalSusulanTagihan > 0 ? round(($totalSusulanTerbayar / $totalSusulanTagihan) * 100, 1) : 0 }}% tertagih
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 font-mono">Sisa Piutang Susulan</span>
                <div class="mt-2 text-2xl font-black text-slate-600 tracking-tight font-mono">
                    Rp {{ number_format($totalSusulanPiutang, 2, ',', '.') }}
                </div>
                <div class="mt-2 text-xs text-slate-700 font-semibold">
                    Belum disetor / tempo
                </div>
            </div>
        </div>

        <!-- Filter Pencarian -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('keuangan.faktur.iklan.susulan') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Cari Faktur Susulan</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Nomor faktur susulan atau nama pengiklan / biro..." 
                           class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-slate-500 focus:outline-hidden">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Status Pembayaran</label>
                    <select name="status" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-slate-500 focus:outline-hidden">
                        <option value="">Semua Status</option>
                        <option value="lunas" {{ request('status') === 'lunas' ? 'selected' : '' }}>Lunas (100%)</option>
                        <option value="cicilan" {{ request('status') === 'cicilan' ? 'selected' : '' }}>Cicilan (Ada DP)</option>
                        <option value="belum_bayar" {{ request('status') === 'belum_bayar' ? 'selected' : '' }}>Belum Bayar (Tempo)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" value="{{ request('dari_tanggal') }}" 
                           class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-slate-500 focus:outline-hidden">
                </div>

                <div class="sm:col-span-2 flex items-end gap-2">
                    <button type="submit" class="w-full h-9 bg-kp-blue-600 hover:bg-kp-blue-600 text-white rounded-xl text-xs font-bold transition">
                        Filter
                    </button>
                    @if(request()->hasAny(['q', 'status', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('keuangan.faktur.iklan.susulan') }}" class="h-9 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold flex items-center justify-center transition whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Faktur Iklan Susulan -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5">No. Faktur Susulan</th>
                            <th class="py-3 px-3.5">Pengiklan</th>
                            <th class="py-3 px-3.5">AE / Petugas</th>
                            <th class="py-3 px-3.5">Materi &amp; Catatan</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Jatuh Tempo</th>
                            <th class="py-3 px-3.5 text-right">Nilai Tagihan</th>
                            <th class="py-3 px-3.5 text-right">Terbayar</th>
                            <th class="py-3 px-3.5 text-right">Sisa Piutang</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center">Inkaso</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($fakturs as $faktur)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    <a href="{{ route('keuangan.faktur.show', $faktur->id) }}" class="hover:underline">
                                        {{ $faktur->no_faktur }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $faktur->customer->nama_customer ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600">
                                    {{ $faktur->sales_nama ?: ($faktur->creator->name ?? 'Admin') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 max-w-[220px] truncate" title="{{ $faktur->catatan ?? '-' }}">
                                    {{ $faktur->catatan ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->tanggal_faktur->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->jatuh_tempo->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold text-slate-900 font-mono">
                                    Rp {{ number_format($faktur->total_tagihan, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold text-kp-blue-700 font-mono">
                                    Rp {{ number_format($faktur->total_terbayar, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-semibold {{ $faktur->sisa_piutang > 0 ? 'text-slate-900' : 'text-slate-400' }} font-mono">
                                    Rp {{ number_format($faktur->sisa_piutang, 2, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if($faktur->status === 'lunas')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-kp-blue-100 text-kp-blue-800 border border-kp-blue-200">
                                            ✓ Lunas
                                        </span>
                                    @elseif($faktur->status === 'cicilan')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                            Cicilan / DP
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                            Belum Bayar
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center text-[11px]">
                                    @if($faktur->status === 'lunas')
                                        <span class="text-slate-400 font-mono text-[10px]">✕ Selesai</span>
                                    @elseif($faktur->penugasanAktif)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            {{ Str::limit($faktur->penugasanAktif->petugas->name ?? 'Petugas', 12) }}
                                        </span>
                                    @else
                                        <a href="{{ route('keuangan.inkaso.index') }}" class="text-[10px] font-bold text-slate-700 underline hover:text-slate-900">
                                            + Assign Inkaso
                                        </a>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('keuangan.faktur.show', $faktur->id) }}" 
                                           class="p-1.5 text-slate-500 hover:text-kp-blue-600 hover:bg-slate-100 rounded-lg transition" 
                                           title="Lihat Detail">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </a>
                                        <a href="{{ route('keuangan.faktur.cetak', $faktur->id) }}" target="_blank"
                                           class="p-1.5 text-slate-500 hover:text-slate-700 hover:bg-slate-50 rounded-lg transition"
                                           title="Cetak Faktur">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center">
                                    <div class="text-3xl mb-2">⚡</div>
                                    <p class="text-sm font-semibold text-slate-600">Belum ada faktur iklan susulan.</p>
                                    <p class="text-xs text-slate-400 mt-1">Gunakan tombol "+ Terbitkan Faktur Iklan Susulan" saat ada pemesanan materi iklan mendadak atau susulan di luar closing.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($fakturs->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $fakturs->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
