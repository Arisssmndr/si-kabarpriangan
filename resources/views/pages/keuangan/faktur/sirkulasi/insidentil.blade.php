<x-app-layout>
    <div class="space-y-6">

        <!-- Header -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('kabarpriangan.png') }}" 
                     alt="Kabar Priangan" 
                     class="h-10 w-auto object-contain shrink-0"
                     onerror="this.style.display='none'">
                <div>
                    <div class="flex items-center gap-2">
                        
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                            FAKTUR SIRKULASI INSIDENTIL
                        </h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-kp-blue-100 text-kp-blue-800">
                            Eceran &amp; Non-Agen
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kelola faktur untuk penjualan koran eceran langsung di kantor/loket, pesanan borongan acara/event dinas, dan pembelian insidentil
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-800 text-xs font-semibold">
                    
                    <span>Insidentil Sirkulasi</span>
                </span>
                <a href="{{ route('keuangan.faktur.index', ['tab' => 'piutang']) }}" 
                   class="h-9 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-600 text-white text-xs font-bold flex items-center shadow-xs transition">
                    <span>Faktur Piutang</span>
                </a>
            </div>
        </div>


        <!-- KPI Ringkas Faktur Insidentil -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-kp-blue-700 font-mono">Total Faktur Insidentil</span>
                <div class="mt-2 text-2xl font-black text-kp-blue-600 tracking-tight">
                    {{ $totalInsidentilCount }} <span class="text-xs font-medium text-slate-500">Dokumen</span>
                </div>
                <div class="mt-2 text-xs text-slate-500">
                    Penjualan eceran &amp; acara
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 font-mono">Nilai Tagihan Insidentil</span>
                <div class="mt-2 text-2xl font-black text-slate-900 tracking-tight font-mono">
                    Rp {{ number_format($totalInsidentilTagihan, 2, ',', '.') }}
                </div>
                <div class="mt-2 text-xs text-slate-500">
                    Total omset penjualan insidentil
                </div>
            </div>

            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-kp-blue-700 font-mono">Diterima Tunai / Kas</span>
                <div class="mt-2 text-2xl font-black text-kp-blue-600 tracking-tight font-mono">
                    Rp {{ number_format($totalInsidentilTerbayar, 2, ',', '.') }}
                </div>
                <div class="mt-2 text-xs text-kp-blue-700 font-semibold">
                    {{ $totalInsidentilTagihan > 0 ? round(($totalInsidentilTerbayar / $totalInsidentilTagihan) * 100, 1) : 0 }}% langsung lunas
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 font-mono">Sisa Piutang Insidentil</span>
                <div class="mt-2 text-2xl font-black text-slate-600 tracking-tight font-mono">
                    Rp {{ number_format($totalInsidentilPiutang, 2, ',', '.') }}
                </div>
                <div class="mt-2 text-xs text-slate-700 font-semibold">
                    Tempo instansi / perorangan
                </div>
            </div>
        </div>

        <!-- Filter Pencarian -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('keuangan.faktur.sirkulasi.insidentil') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-6">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Cari Faktur Insidentil</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Nomor faktur insidentil atau nama pembeli/instansi..." 
                           class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-kp-blue-500 focus:outline-hidden">
                </div>

                <div class="sm:col-span-4">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Status Pembayaran</label>
                    <select name="status" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-kp-blue-500 focus:outline-hidden">
                        <option value="">Semua Status</option>
                        <option value="lunas" {{ request('status') === 'lunas' ? 'selected' : '' }}>Lunas (100%)</option>
                        <option value="cicilan" {{ request('status') === 'cicilan' ? 'selected' : '' }}>Cicilan (Ada DP)</option>
                        <option value="belum_bayar" {{ request('status') === 'belum_bayar' ? 'selected' : '' }}>Belum Bayar (Tempo)</option>
                    </select>
                </div>

                <div class="sm:col-span-2 flex items-end gap-2">
                    <button type="submit" class="w-full h-9 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-xs font-bold transition">
                        Filter
                    </button>
                    @if(request()->hasAny(['q', 'status', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('keuangan.faktur.sirkulasi.insidentil') }}" class="h-9 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold flex items-center justify-center transition whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Faktur Insidentil -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5">No. Faktur Insidentil</th>
                            <th class="py-3 px-3.5">Pembeli / Instansi</th>
                            <th class="py-3 px-3.5">Kontak</th>
                            <th class="py-3 px-3.5">Keterangan Event</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Jatuh Tempo</th>
                            <th class="py-3 px-3.5 text-right">Nilai Tagihan</th>
                            <th class="py-3 px-3.5 text-right">Terbayar</th>
                            <th class="py-3 px-3.5 text-right">Sisa Piutang</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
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
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $faktur->customer->no_telepon ?? '-' }}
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
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('keuangan.faktur.show', $faktur->id) }}" 
                                           class="px-2.5 py-1 text-[11px] font-bold text-kp-blue-700 hover:text-kp-blue-800 hover:bg-kp-blue-50 rounded-lg border border-kp-blue-200 transition" 
                                           title="Lihat Detail">
                                            Detail
                                        </a>
                                        <a href="{{ route('keuangan.faktur.cetak', $faktur->id) }}" target="_blank"
                                           class="px-2.5 py-1 text-[11px] font-bold text-kp-blue-900 hover:text-kp-blue-950 hover:bg-kp-blue-50 rounded-lg border border-kp-blue-300 transition"
                                           title="Cetak Faktur">
                                            Cetak
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-600">Belum ada faktur sirkulasi insidentil.</p>
                                    <p class="text-xs text-slate-400 mt-1">Gunakan tombol "+ Buat Faktur Insidentil Baru" untuk mencatat penjualan eceran atau event.</p>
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
