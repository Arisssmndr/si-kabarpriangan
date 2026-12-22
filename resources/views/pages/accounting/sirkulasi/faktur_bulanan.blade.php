<x-app-layout>
    <div class="space-y-5" x-data="{ openModalGenerate: false, agenDipilih: '' }">
        <!-- ============================================================== -->
        <!-- 1. HEADER HALAMAN & ACTION TOOLBAR                             -->
        <!-- ============================================================== -->
        <div class="print:hidden bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Faktur Sirkulasi Bulanan
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Siklus penagihan terakumulasi per agen (1 Agen = 1 Faktur / Bulan) dengan rekonsiliasi retur fisik.
                    </p>
                </div>
            </div>

            <!-- Action Toolbar Kanan (Aksi Pembuatan Faktur) -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <form method="POST" action="{{ route('accounting.sirkulasi.faktur-bulanan.generate') }}" onsubmit="return confirmSubmit(this, event, {
                    title: 'Generate Faktur Bulanan?',
                    text: 'Tarik akumulasi kirim sebulan dari Sirkulasi dan terbitkan 1 faktur konsolidasi per agen untuk periode {{ $bulanPilihan }}?',
                    theme: 'blue',
                    icon: 'refresh',
                    confirmText: 'Ya, Generate Faktur'
                })">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $bulanPilihan }}">
                    <button type="submit"
                            class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Generate Faktur</span>
                    </button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 rounded-xl text-sm font-semibold text-kp-blue-700 flex items-center gap-2 shadow-2xs">
                <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-sm font-semibold text-rose-800 flex items-center gap-2 shadow-2xs">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- ============================================================== -->
        <!-- 2. KPI / STATISTIK RINGKAS (METRICS RIBBON)                    -->
        <!-- ============================================================== -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Oplah Kirim Gross</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    {{ number_format($totalOplahGross, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-500">eks</span>
                </p>
                <!-- <span class="text-xs text-slate-500 mt-1 block">Akumulasi seluruh agen sebulan</span> -->
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Retur Fisik Disetujui</span>
                <p class="text-2xl font-bold text-rose-700 mt-1 font-mono tabular-nums">
                    {{ number_format($totalReturEks, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-500">eks</span>
                </p>
                <!-- <span class="text-xs text-rose-600 mt-1 block font-mono tabular-nums">Potongan: Rp {{ number_format($totalPotonganRetur, 0, ',', '.') }}</span> -->
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-kp-blue-700 uppercase tracking-wider block">Total Tagihan Bersih</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalTagihanBersih, 0, ',', '.') }}
                </p>
                <!-- <span class="text-xs text-slate-500 mt-1 block font-mono tabular-nums">{{ number_format($totalOplahNetto, 0, ',', '.') }} eks terjual bersih</span> -->
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sisa Piutang Berjalan</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    Rp {{ number_format($totalSisaPiutang, 0, ',', '.') }}
                </p>
                <!-- <span class="text-xs text-kp-blue-700 mt-1 block font-mono tabular-nums">Terbayar: Rp {{ number_format($totalTerbayar, 0, ',', '.') }}</span> -->
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- 3. TOOLBAR PENCARIAN & FILTER MANDIRI                          -->
        <!-- ============================================================== -->
        <div class="print:hidden bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.sirkulasi.faktur-bulanan') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pencarian Data</label>
                    <input type="text"
                           name="q"
                           value="{{ request('q', $search ?? '') }}"
                           placeholder="Ketik no. faktur, kode agen, atau nama agen..."
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Status Pembayaran</label>
                    <select name="status" class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ ($statusBayar ?? 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="belum_lunas" {{ ($statusBayar ?? '') === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                        <option value="sebagian" {{ ($statusBayar ?? '') === 'sebagian' ? 'selected' : '' }}>Cicilan</option>
                        <option value="lunas" {{ ($statusBayar ?? '') === 'lunas' ? 'selected' : '' }}>Lunas</option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Periode Bulan</label>
                    <input type="month"
                           name="bulan"
                           value="{{ $bulanPilihan }}"
                           class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-3 flex gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer">
                        Cari
                    </button>
                    <a href="{{ route('accounting.sirkulasi.faktur-bulanan') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- ============================================================== -->
        <!-- 4. TABEL FAKTUR BULANAN TERKONSOLIDASI                         -->
        <!-- ============================================================== -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="p-4 sm:px-5 sm:py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Faktur Bulanan Agen (Periode {{ $bulanPilihan }})</h2>
                    <!-- <p class="text-xs text-slate-500 mt-0.5">Tepat 1 nomor faktur per agen untuk seluruh distribusi koran selama 1 bulan kalender.</p> -->
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-slate-100 text-slate-700">
                        {{ $fakturList->total() }} Faktur Terbit
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Kode Agen</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">Kategori</th>
                            <th class="py-3 px-3.5">Wilayah</th>
                            <th class="py-3 px-3.5 text-right">Oplah Kirim</th>
                            <th class="py-3 px-3.5 text-right">Retur (Eks)</th>
                            <th class="py-3 px-3.5 text-right">Oplah Bersih</th>
                            <th class="py-3 px-3.5 text-right">Tarif</th>
                            <th class="py-3 px-3.5 text-right">Potongan CN</th>
                            <th class="py-3 px-3.5 text-right">Total Tagihan</th>
                            <th class="py-3 px-3.5 text-right">Sudah Dibayar</th>
                            <th class="py-3 px-3.5 text-right">Sisa Piutang</th>
                            <th class="py-3 px-3.5 text-center">Angsuran</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($fakturList as $key => $f)
                            @php $fStats = $installmentMap[$f->no_faktur] ?? null; @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-mono tabular-nums">
                                    {{ $fakturList->firstItem() + $key }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums font-bold text-kp-blue-700">
                                    {{ $f->no_faktur }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-slate-600">
                                    {{ $f->kode_agen }}
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $f->nama_agen }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600">
                                    {{ $f->kategori_agen === '11' ? 'Agen Besar' : 'Sub-Agen' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600">
                                    {{ $f->wilayah ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-semibold text-slate-900">
                                    {{ number_format($f->total_oplah_kirim, 0, ',', '.') }} eks
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-semibold text-rose-700">
                                    {{ number_format($f->total_retur_eks, 0, ',', '.') }} eks
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                    {{ number_format($f->oplah_bersih, 0, ',', '.') }} eks
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums">
                                    Rp {{ number_format($f->tarif_per_eks, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-rose-700">
                                    {{ (float) $f->total_potongan_retur > 0 ? 'Rp ' . number_format($f->total_potongan_retur, 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                    Rp {{ number_format($f->total_tagihan_bersih, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-semibold text-kp-blue-700">
                                    {{ (float) $f->total_terbayar > 0 ? 'Rp ' . number_format($f->total_terbayar, 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-700">
                                    Rp {{ number_format($f->sisa_piutang, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($fStats && ($fStats['total_count'] > 0 || $fStats['pending_bsk_count'] > 0))
                                        <button type="button"
                                                onclick="bukaModalRiwayatFaktur({{ json_encode($f->no_faktur) }}, {{ json_encode($f->nama_agen) }})"
                                                class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 hover:bg-kp-blue-100 transition cursor-pointer">
                                            {{ $fStats['total_count'] }}x Bayar
                                        </button>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($f->status_pembayaran === 'lunas')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            LUNAS
                                        </span>
                                    @elseif($f->status_pembayaran === 'sebagian')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-slate-100 text-slate-700 border border-slate-300">
                                            CICILAN
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            BELUM LUNAS
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <a href="{{ route('accounting.sirkulasi.faktur-bulanan.cetak', $f->id) }}" target="_blank"
                                       class="inline-flex items-center justify-center h-8 px-3 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-semibold shadow-2xs transition">
                                        Cetak Faktur
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="17" class="py-12 text-center text-slate-500">
                                    <div class="max-w-sm mx-auto text-center">
                                        <p class="text-slate-900 text-sm">Faktur Bulanan Belum Diterbitkan</p>
                                        <p class="text-xs mt-1 text-slate-500">Klik tombol <strong>Generate Faktur</strong> untuk menarik data jatah koran dan menerbitkan faktur</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($fakturList->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $fakturList->links() }}
                </div>
            @endif
        </div>

        @include('pages.accounting.partials.faktur_installment_modal')
    </div>
</x-app-layout>
