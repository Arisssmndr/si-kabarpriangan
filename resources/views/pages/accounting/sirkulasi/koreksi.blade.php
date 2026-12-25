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
                            Koreksi Retur Sirkulasi
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Penerbitan nota kredit retur koran agen dan mutasi saldo piutang berjalan.
                    </p>
                </div>
            </div>

            <!-- Action Toolbar Kanan -->
            <div class="flex items-center gap-3 shrink-0 flex-wrap">
                <div class="hidden md:flex items-center gap-1.5 text-xs font-medium text-slate-600 bg-slate-50 px-3 py-2 rounded-xl border border-slate-200">
                    <span class="text-slate-400">Bukti Berikutnya:</span>
                    <span class="text-slate-900 font-mono tabular-nums font-bold">{{ $nextNoBukti }}</span>
                </div>

                <!-- Tombol Utama: Terbitkan Retur (Buka Modal Mengambang) -->
                <button type="button" 
                        onclick="openModalKoreksiSirkulasi()"
                        class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Terbitkan Retur (CN-SIR)</span>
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
        <!-- 2. KPI / STATISTIK CEPAT (METRICS RIBBON)                      -->
        <!-- ============================================================== -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Nota CN</span>
                    <span class="text-2xl font-bold text-slate-900 mt-1 block font-mono tabular-nums">{{ number_format($stats['total_nota'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <!-- <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-500 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div> -->
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Akumulasi Nilai CN</span>
                    <span class="text-2xl font-bold text-kp-blue-700 mt-1 block font-mono tabular-nums">Rp {{ number_format($stats['total_nominal'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <!-- <div class="w-10 h-10 rounded-xl bg-kp-blue-50 border border-kp-blue-200 flex items-center justify-center text-kp-blue-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div> -->
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">CN Langganan</span>
                    <span class="text-2xl font-bold text-slate-900 mt-1 block font-mono tabular-nums">Rp {{ number_format($stats['total_nominal_langganan'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <!-- <div class="w-10 h-10 rounded-xl bg-kp-blue-50 border border-kp-blue-200 flex items-center justify-center text-kp-blue-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>
                    </svg>
                </div> -->
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">CN Eceran</span>
                    <span class="text-2xl font-bold text-slate-900 mt-1 block font-mono tabular-nums">Rp {{ number_format($stats['total_nominal_eceran'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <!-- <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div> -->
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- 3. TOOLBAR PENCARIAN & FILTER                                  -->
        <!-- ============================================================== -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.sirkulasi.koreksi') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Pencarian Data
                    </label>
                    <input type="text" 
                           name="q" 
                           value="{{ request('q') }}" 
                           placeholder="Ketik no bukti, nama agen, atau keterangan..."
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Dari Tanggal
                    </label>
                    <input type="date" 
                           name="dari" 
                           value="{{ request('dari') }}" 
                           class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Sampai Tanggal
                    </label>
                    <input type="date" 
                           name="sampai" 
                           value="{{ request('sampai') }}" 
                           class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-3 flex gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer">
                        Cari
                    </button>
                    @if(request()->hasAny(['q', 'dari', 'sampai']))
                        <a href="{{ route('accounting.sirkulasi.koreksi') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- ============================================================== -->
        <!-- 4. TABEL RIWAYAT NOTA KREDIT SIRKULASI (FULL-WIDTH)            -->
        <!-- ============================================================== -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[360px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Bukti CN</th>
                            <th class="py-3 px-3.5">No. Jurnal GL</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">Periode</th>
                            <th class="py-3 px-3.5">Tgl CN</th>
                            <th class="py-3 px-3.5 text-right">Eks Langganan</th>
                            <th class="py-3 px-3.5 text-right">CN Langganan</th>
                            <th class="py-3 px-3.5 text-right">Eks Eceran</th>
                            <th class="py-3 px-3.5 text-right">CN Eceran</th>
                            <th class="py-3 px-3.5 text-right">Total CN</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-center w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($daftarCn as $key => $cn)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal font-mono tabular-nums">
                                    {{ $daftarCn->firstItem() + $key }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums font-bold text-kp-blue-700 text-sm">
                                    {{ $cn->nomor_bukti }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono tabular-nums text-slate-600">
                                    @if($cn->jurnal?->no_jurnal)
                                        {{ $cn->jurnal->no_jurnal }}
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-sans font-semibold">Draft</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $cn->nama_entitas }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-mono tabular-nums">
                                    {{ $cn->periode_tagihan ? \Carbon\Carbon::parse($cn->periode_tagihan . '-01')->translatedFormat('M Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-mono tabular-nums">
                                    {{ \Carbon\Carbon::parse($cn->tanggal)->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-700">
                                    {{ ($cn->eksemplar_langganan ?? 0) > 0 ? number_format($cn->eksemplar_langganan, 0, ',', '.') . ' eks' : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-900 font-semibold">
                                    {{ ($cn->nominal_koreksi_langganan ?? 0) > 0 ? 'Rp ' . number_format($cn->nominal_koreksi_langganan, 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-700">
                                    {{ ($cn->eksemplar_eceran ?? 0) > 0 ? number_format($cn->eksemplar_eceran, 0, ',', '.') . ' eks' : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-900 font-semibold">
                                    {{ ($cn->nominal_koreksi_eceran ?? 0) > 0 ? 'Rp ' . number_format($cn->nominal_koreksi_eceran, 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                    Rp {{ number_format($cn->nominal_koreksi, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 max-w-xs truncate text-slate-600 font-normal" title="{{ $cn->keterangan }}">
                                    {{ $cn->keterangan ?? '-' }}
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
                                             class="absolute right-0 {{ $loop->remaining < 2 && $loop->count > 2 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }} w-48 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 focus:outline-none text-left">
                                            
                                            @if(!$cn->jurnal_umum_id)
                                                <!-- Posting ke GL -->
                                                <form method="POST" action="{{ route('accounting.sirkulasi.koreksi.posting', $cn->id) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            onclick="return confirmSubmit(this, event, {
                                                                title: 'Posting Retur ke GL?',
                                                                text: 'Nota kredit {{ $cn->no_bukti }} akan diposting ke Jurnal Umum dan mengurangi piutang agen.',
                                                                theme: 'blue',
                                                                icon: 'journal',
                                                                confirmText: 'Ya, Posting GL'
                                                            })"
                                                            class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-semibold text-kp-blue-700 hover:bg-kp-blue-50 rounded-lg transition cursor-pointer">
                                                        <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        <span>Posting GL</span>
                                                    </button>
                                                </form>

                                                <!-- Hapus Draft -->
                                                <form method="POST" action="{{ route('accounting.sirkulasi.koreksi.destroy', $cn->id) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            onclick="return confirmSubmit(this, event, {
                                                                title: 'Hapus Draft Retur?',
                                                                text: 'Draft {{ $cn->no_bukti }} akan dihapus permanen.',
                                                                theme: 'red',
                                                                icon: 'trash',
                                                                confirmText: 'Ya, Hapus'
                                                            })"
                                                            class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                                                        <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                        <span>Hapus Draft</span>
                                                    </button>
                                                </form>
                                            @endif

                                            <!-- Cetak Bukti Retur -->
                                            <a href="{{ route('accounting.sirkulasi.koreksi.cetak', $cn->id) }}" 
                                               target="_blank"
                                               @click="open = false"
                                               class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                <span>Cetak Bukti</span>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="py-12 text-center text-slate-500 text-sm">
                                    Belum ada data penerbitan nota kredit retur sirkulasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($daftarCn->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $daftarCn->links() }}
                </div>
            @endif
        </div>

        <!-- ============================================================== -->
        <!-- 5. MODAL FORM: CREDIT NOTE SIRKULASI (LANGGANAN & ECERAN)      -->
        <!-- ============================================================== -->
        <div id="modalKoreksiSirkulasi" 
             x-data="{
                agenId: '',
                periodeTagihan: '{{ $defaultPeriodeTagihan ?? date('Y-m', strtotime('-1 month')) }}',
                saldoPiutang: 0,
                piutangLanggananRp: 0,
                piutangLanggananEks: 0,
                piutangEceranRp: 0,
                piutangEceranEks: 0,
                fakturInfo: null,
                kirimL: 0,
                terjualL: 0,
                returL: 0,
                baprL: false,
                hargaL: {{ (int) ($hargaLanggananDefault ?? 3000) }},
                kirimE: 0,
                terjualE: 0,
                returE: 0,
                baprE: false,
                hargaE: {{ (int) ($hargaEceranDefault ?? 3000) }},
                loading: false,
                get tagihanL() {
                    return Math.max(0, Number(this.kirimL) || 0) * Math.max(0, Number(this.hargaL) || 0);
                },
                get terbayarL() {
                    const k = Math.max(0, Number(this.kirimL) || 0);
                    const t = Math.max(0, Math.min(k, Number(this.terjualL) || 0));
                    return t * Math.max(0, Number(this.hargaL) || 0);
                },
                get returEksL() {
                    return Math.max(0, parseInt(this.returL || 0, 10) || 0);
                },
                get sisaRpL() {
                    return this.returEksL * Math.max(0, Number(this.hargaL) || 0);
                },
                get tagihanE() {
                    return Math.max(0, Number(this.kirimE) || 0) * Math.max(0, Number(this.hargaE) || 0);
                },
                get terbayarE() {
                    const k = Math.max(0, Number(this.kirimE) || 0);
                    const t = Math.max(0, Math.min(k, Number(this.terjualE) || 0));
                    return t * Math.max(0, Number(this.hargaE) || 0);
                },
                get returEksE() {
                    return Math.max(0, parseInt(this.returE || 0, 10) || 0);
                },
                get sisaRpE() {
                    return this.returEksE * Math.max(0, Number(this.hargaE) || 0);
                },
                get totalTagihanAwal() {
                    return this.tagihanL + this.tagihanE;
                },
                get totalTerbayar() {
                    return this.terbayarL + this.terbayarE;
                },
                get totalReturEks() {
                    return this.returEksL + this.returEksE;
                },
                get totalRetur() {
                    return this.sisaRpL + this.sisaRpE;
                },
                syncFromBaprL() {
                    const k = Math.max(0, parseInt(this.kirimL || 0, 10) || 0);
                    const t = Math.max(0, Math.min(k, parseInt(this.terjualL || 0, 10) || 0));
                    this.terjualL = t;
                    this.returL = Math.max(0, k - t);
                },
                syncFromBaprE() {
                    const k = Math.max(0, parseInt(this.kirimE || 0, 10) || 0);
                    const t = Math.max(0, Math.min(k, parseInt(this.terjualE || 0, 10) || 0));
                    this.terjualE = t;
                    this.returE = Math.max(0, k - t);
                },
                setReturL(val) {
                    const r = Math.max(0, parseInt(val || 0, 10) || 0);
                    this.returL = r;
                    if (!this.baprL) {
                        this.kirimL = 0;
                        this.terjualL = 0;
                    } else if (this.kirimL > 0) {
                        this.terjualL = Math.max(0, this.kirimL - Math.min(this.kirimL, r));
                    }
                },
                setReturE(val) {
                    const r = Math.max(0, parseInt(val || 0, 10) || 0);
                    this.returE = r;
                    if (!this.baprE) {
                        this.kirimE = 0;
                        this.terjualE = 0;
                    } else if (this.kirimE > 0) {
                        this.terjualE = Math.max(0, this.kirimE - Math.min(this.kirimE, r));
                    }
                },
                formatRp(val) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val || 0));
                },
                fetchSaldo() {
                    if (!this.agenId) {
                        this.saldoPiutang = 0;
                        this.piutangLanggananRp = 0;
                        this.piutangLanggananEks = 0;
                        this.piutangEceranRp = 0;
                        this.piutangEceranEks = 0;
                        this.fakturInfo = null;
                        return;
                    }
                    this.loading = true;
                    const qPeriode = this.periodeTagihan ? ('?periode=' + encodeURIComponent(this.periodeTagihan)) : '';
                    fetch(`/accounting/sirkulasi/agen/${this.agenId}/saldo${qPeriode}`)
                        .then(res => res.json())
                        .then(data => {
                            this.loading = false;
                            if (data.success) {
                                this.saldoPiutang = data.saldo_berjalan || 0;
                                if (data.periode_detail) {
                                    this.kirimL = Number(data.periode_detail.kirim_langganan_eks) || 0;
                                    this.terjualL = this.kirimL;
                                    this.hargaL = Number(data.periode_detail.harga_langganan) || this.hargaL;
                                    this.piutangLanggananEks = this.kirimL;
                                    this.piutangLanggananRp = Number(data.periode_detail.tagihan_langganan_rp) || 0;
                                    this.kirimE = Number(data.periode_detail.kirim_eceran_eks) || 0;
                                    this.terjualE = this.kirimE;
                                    this.hargaE = Number(data.periode_detail.harga_eceran) || this.hargaE;
                                    this.piutangEceranEks = this.kirimE;
                                    this.piutangEceranRp = Number(data.periode_detail.tagihan_eceran_rp) || 0;
                                    this.fakturInfo = data.periode_detail.faktur_bulanan || null;
                                }
                            }
                        })
                        .catch(() => { this.loading = false; });
                }
             }"
             class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-xl max-w-3xl w-full shadow-xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150 flex flex-col max-h-[92vh] overflow-hidden">
                
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="text-lg font-bold text-slate-900">Input Retur Sirkulasi</h3>
                    <button type="button" onclick="closeModalKoreksiSirkulasi()" 
                            class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer" 
                            title="Tutup">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Form Input Retur -->
                <form method="POST" action="{{ route('accounting.sirkulasi.koreksi.store') }}"
                      onsubmit="return confirmSubmit(this, event, {
                          title: 'Simpan Nota Kredit Retur?',
                          text: 'Data retur akan langsung mengurangi piutang agen dan diposting ke Jurnal Umum (CN_S). Pastikan data sudah benar.',
                          theme: 'blue',
                          icon: 'journal',
                          confirmText: 'Ya, Simpan Retur'
                      })"
                      class="flex flex-col flex-1 min-h-0">
                    @csrf

                    <div class="p-6 space-y-4 text-sm overflow-y-auto flex-1">
                        <!-- Baris 1: No Bukti, Tanggal, Periode -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                    No. Bukti
                                </label>
                                <input type="text" 
                                       name="nomor_bukti" 
                                       value="{{ $nextNoBukti }}" 
                                       readonly
                                       class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono tabular-nums font-bold text-slate-600 cursor-not-allowed select-none" />
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                    Tanggal <span class="text-rose-500">*</span>
                                </label>
                                <input type="date" 
                                       name="tanggal" 
                                       value="{{ date('Y-m-d') }}" 
                                       required
                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition" />
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                    Periode Tagihan
                                </label>
                                <input type="month" 
                                       name="periode_tagihan" 
                                       x-model="periodeTagihan"
                                       @change="fetchSaldo()"
                                       class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition" />
                            </div>
                        </div>

                        <!-- Baris 2: Agen Sirkulasi -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                Agen Sirkulasi <span class="text-rose-500">*</span>
                            </label>
                            <select name="agen_id" 
                                    required 
                                    data-placeholder="Ketik kode atau nama agen..."
                                    @change="agenId = $event.target.value; fetchSaldo()"
                                    class="js-coa-select w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                                <option value="">{{ $daftarAgen->isEmpty() ? '-- Belum ada agen dengan piutang resmi (belum posting jurnal) --' : '-- Pilih Agen --' }}</option>
                                @foreach($daftarAgen as $ag)
                                    <option value="{{ $ag->id }}"
                                            data-code="{{ $ag->kode_agen }}"
                                            data-name="{{ $ag->nama_agen }}"
                                            data-badge="Rp {{ number_format((float) $ag->saldo_piutang, 0, ',', '.') }}">{{ $ag->kode_agen }} - {{ $ag->nama_agen }} (Piutang: Rp {{ number_format((float) $ag->saldo_piutang, 0, ',', '.') }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Info Saldo Piutang & Rincian Langganan vs Eceran -->
                        <div x-show="agenId" x-cloak class="px-4 py-2.5 rounded-xl bg-kp-blue-50/70 border border-kp-blue-200/80 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <div>
                                    <span class="text-slate-600">Piutang:</span>
                                    <span class="font-mono tabular-nums font-bold text-kp-blue-700 ml-1" x-text="formatRp(saldoPiutang)">Rp 0</span>
                                </div>
                                <span class="text-slate-300">|</span>
                                <div>
                                    <span class="text-slate-600">Langganan:</span>
                                    <span class="font-mono tabular-nums font-semibold text-slate-900 ml-1" x-text="formatRp(piutangLanggananRp) + ' (' + piutangLanggananEks + ' eks)'">Rp 0 (0 eks)</span>
                                </div>
                                <span class="text-slate-300">|</span>
                                <div>
                                    <span class="text-slate-600">Eceran:</span>
                                    <span class="font-mono tabular-nums font-semibold text-slate-900 ml-1" x-text="formatRp(piutangEceranRp) + ' (' + piutangEceranEks + ' eks)'">Rp 0 (0 eks)</span>
                                </div>
                            </div>
                            <template x-if="fakturInfo">
                                <div class="text-slate-700 font-mono tabular-nums">
                                    <span>Faktur: <strong x-text="fakturInfo.no_faktur"></strong></span>
                                    <span class="mx-1.5 text-slate-300">|</span>
                                    <span>Terbayar: <strong class="text-kp-blue-700" x-text="formatRp(fakturInfo.total_terbayar)"></strong></span>
                                </div>
                            </template>
                        </div>

                        <!-- Input Retur Langganan & Eceran -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Retur Langganan -->
                            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/60 space-y-3">
                                <div class="border-b border-slate-200 pb-2">
                                    <span class="text-sm font-bold text-slate-900">Retur Langganan</span>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah (Eks) <span class="text-rose-500">*</span></label>
                                        <input type="number" name="eksemplar_langganan" :value="returEksL" @input="setReturL($event.target.value)" min="0" placeholder="0"
                                               class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums font-bold text-rose-700 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tarif / Eks</label>
                                        <input type="number" name="harga_langganan" x-model.number="hargaL" readonly
                                               class="w-full h-11 px-3 bg-slate-100 border border-slate-200 rounded-xl text-sm font-mono tabular-nums font-bold text-slate-700 cursor-not-allowed" />
                                    </div>
                                </div>

                                <div>
                                    <button type="button" @click="baprL = !baprL" class="text-xs font-semibold text-kp-blue-700 hover:underline cursor-pointer">
                                        <span x-text="baprL ? '− Tutup hitung selisih' : '+ Hitung selisih kirim & terjual'"></span>
                                    </button>
                                    <div x-show="baprL" x-cloak class="grid grid-cols-2 gap-2.5 mt-2 pt-2 border-t border-slate-200">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 mb-1">Kirim (Eks)</label>
                                            <input type="number" name="kirim_langganan_eks" x-model.number="kirimL" @input="syncFromBaprL()" min="0"
                                                   class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-800 focus:outline-none focus:border-kp-blue-600" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 mb-1">Terjual (Eks)</label>
                                            <input type="number" name="terjual_langganan_eks" x-model.number="terjualL" @input="syncFromBaprL()" min="0" :max="kirimL"
                                                   class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-kp-blue-700 focus:outline-none focus:border-kp-blue-600" />
                                        </div>
                                    </div>
                                    <template x-if="!baprL">
                                        <div class="hidden">
                                            <input type="hidden" name="kirim_langganan_eks" value="0">
                                            <input type="hidden" name="terjual_langganan_eks" value="0">
                                        </div>
                                    </template>
                                </div>

                                <div class="pt-2 border-t border-slate-200 flex items-center justify-between text-sm font-bold text-kp-blue-700">
                                    <span>Subtotal</span>
                                    <span class="font-mono tabular-nums" x-text="formatRp(sisaRpL)"></span>
                                </div>
                            </div>

                            <!-- Retur Eceran -->
                            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/60 space-y-3">
                                <div class="border-b border-slate-200 pb-2">
                                    <span class="text-sm font-bold text-slate-900">Retur Eceran</span>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah (Eks) <span class="text-rose-500">*</span></label>
                                        <input type="number" name="eksemplar_eceran" :value="returEksE" @input="setReturE($event.target.value)" min="0" placeholder="0"
                                               class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums font-bold text-rose-700 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tarif / Eks</label>
                                        <input type="number" name="harga_eceran" x-model.number="hargaE" readonly
                                               class="w-full h-11 px-3 bg-slate-100 border border-slate-200 rounded-xl text-sm font-mono tabular-nums font-bold text-slate-700 cursor-not-allowed" />
                                    </div>
                                </div>

                                <div>
                                    <button type="button" @click="baprE = !baprE" class="text-xs font-semibold text-kp-blue-700 hover:underline cursor-pointer">
                                        <span x-text="baprE ? '− Tutup hitung selisih' : '+ Hitung selisih kirim & terjual'"></span>
                                    </button>
                                    <div x-show="baprE" x-cloak class="grid grid-cols-2 gap-2.5 mt-2 pt-2 border-t border-slate-200">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 mb-1">Kirim (Eks)</label>
                                            <input type="number" name="kirim_eceran_eks" x-model.number="kirimE" @input="syncFromBaprE()" min="0"
                                                   class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-800 focus:outline-none focus:border-kp-blue-600" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 mb-1">Terjual (Eks)</label>
                                            <input type="number" name="terjual_eceran_eks" x-model.number="terjualE" @input="syncFromBaprE()" min="0" :max="kirimE"
                                                   class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-kp-blue-700 focus:outline-none focus:border-kp-blue-600" />
                                        </div>
                                    </div>
                                    <template x-if="!baprE">
                                        <div class="hidden">
                                            <input type="hidden" name="kirim_eceran_eks" value="0">
                                            <input type="hidden" name="terjual_eceran_eks" value="0">
                                        </div>
                                    </template>
                                </div>

                                <div class="pt-2 border-t border-slate-200 flex items-center justify-between text-sm font-bold text-kp-blue-700">
                                    <span>Subtotal</span>
                                    <span class="font-mono tabular-nums" x-text="formatRp(sisaRpE)"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Ringkasan Total -->
                        <div class="px-4 py-3 bg-white border border-kp-blue-200 rounded-xl flex flex-wrap items-center justify-between gap-3 text-sm">
                            <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm">
                                <span>Langganan: <strong class="font-mono tabular-nums text-slate-900" x-text="formatRp(sisaRpL)">Rp 0</strong></span>
                                <span class="text-slate-300">|</span>
                                <span>Eceran: <strong class="font-mono tabular-nums text-slate-900" x-text="formatRp(sisaRpE)">Rp 0</strong></span>
                                <span class="text-slate-300">|</span>
                                <span>Total: <strong class="font-mono tabular-nums text-slate-900"><span x-text="totalReturEks"></span> Eks</strong></span>
                            </div>
                            <div class="font-bold font-mono tabular-nums text-base text-kp-blue-700">
                                Total: <span x-text="formatRp(totalRetur)">Rp 0</span>
                            </div>
                        </div>

                        <!-- Keterangan -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                Keterangan <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="alasan" 
                                      rows="2" 
                                      required 
                                      placeholder="Catatan retur atau nomor berita acara..." 
                                      class="w-full p-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition resize-none"></textarea>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-3 shrink-0">
                        <a href="{{ route('accounting.pengaturan.tarif-sirkulasi') }}" target="_blank" class="text-xs font-semibold text-kp-blue-700 hover:underline whitespace-nowrap">
                            Atur Tarif &rarr;
                        </a>
                        <div class="flex items-center gap-2.5">
                            <button type="button" 
                                    onclick="closeModalKoreksiSirkulasi()" 
                                    class="h-11 px-5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" 
                                    :disabled="totalRetur <= 0"
                                    class="h-11 px-6 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-xl text-sm font-bold transition cursor-pointer shadow-xs">
                                Simpan Retur
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        function openModalKoreksiSirkulasi() {
            const modal = document.getElementById('modalKoreksiSirkulasi');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeModalKoreksiSirkulasi() {
            const modal = document.getElementById('modalKoreksiSirkulasi');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModalKoreksiSirkulasi();
            }
        });
    </script>
    @endpush
</x-app-layout>
