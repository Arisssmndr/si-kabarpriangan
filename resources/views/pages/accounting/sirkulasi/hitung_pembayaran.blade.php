<x-app-layout>
    <div class="space-y-5">

        <!-- Header Halaman Bersih (Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Hitung Pembayaran Sirkulasi
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Posting setoran kasir agen sirkulasi dan pelunasan piutang koran ke GL.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($sudahDihitung)
                    <div class="text-xs sm:text-sm font-semibold text-kp-blue-700 bg-kp-blue-50 px-3 py-2 rounded-xl border border-kp-blue-200 flex items-center gap-1.5 whitespace-nowrap"
                         title="Nomor Jurnal: {{ $logHitung?->nomor_jurnal ?? 'Terekam GL' }}">
                        <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        <span>Sudah Diposting</span>
                    </div>
                @elseif($sudahDitarik ?? false)
                    <div class="text-xs sm:text-sm font-semibold text-kp-blue-700 bg-kp-blue-50 px-3 py-2 rounded-xl border border-kp-blue-200 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-kp-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        <span>Sudah Ditarik</span>
                    </div>
                @else
                    <div class="text-xs sm:text-sm font-semibold text-slate-600 bg-slate-100 px-3 py-2 rounded-xl border border-slate-200 flex items-center gap-1.5 whitespace-nowrap">
                        <span>Belum Ditarik</span>
                    </div>
                @endif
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

        <!-- Metric Cards (Report Informasi Setoran Kas Sirkulasi) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Jumlah Transaksi Setoran</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalCount) }} Bukti</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Setoran Kas Masuk</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">Rp {{ number_format($totalSetoran, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- 3. Toolbar Pencarian & Filter Mandiri (Standar Divisi Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.sirkulasi.hitung-pembayaran') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Pencarian Data
                    </label>
                    <input type="text" 
                           name="q" 
                           value="{{ request('q', $q ?? '') }}" 
                           placeholder="Ketik no bukti, nama agen, atau keterangan..."
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Metode Pembayaran
                    </label>
                    <select name="metode" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('metode', $metode ?? 'all') === 'all' ? 'selected' : '' }}>Semua Metode</option>
                        <option value="tunai" {{ request('metode', $metode ?? '') === 'tunai' ? 'selected' : '' }}>Kasir Tunai</option>
                        <option value="bca" {{ request('metode', $metode ?? '') === 'bca' ? 'selected' : '' }}>Transfer BCA</option>
                        <option value="bjb" {{ request('metode', $metode ?? '') === 'bjb' ? 'selected' : '' }}>Transfer BJB</option>
                        <option value="qris" {{ request('metode', $metode ?? '') === 'qris' ? 'selected' : '' }}>QRIS</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Tanggal Penerimaan
                    </label>
                    <input type="date" 
                           name="tanggal" 
                           value="{{ $tanggalPilihan }}" 
                           class="w-full h-11 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono tabular-nums text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer">
                        Cari
                    </button>
                    @if(request()->hasAny(['q', 'metode']) || request('tanggal') != date('Y-m-d'))
                        <a href="{{ route('accounting.sirkulasi.hitung-pembayaran') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tombol Aksi Posting Kas/Bank (Terpisah Mandiri) -->
        <div class="flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <div class="text-sm text-slate-600">
                Penerimaan setoran kasir sirkulasi tanggal <span class="font-mono tabular-nums font-bold text-slate-900">{{ \Carbon\Carbon::parse($tanggalPilihan)->isoFormat('D MMMM Y') }}</span>
            </div>
            <div class="flex items-center gap-2.5 flex-wrap">
                @if(!$sudahDihitung)
                    <form method="POST" action="{{ route('accounting.sirkulasi.tarik-pembayaran') }}">
                        @csrf
                        <input type="hidden" name="tanggal" value="{{ $tanggalPilihan }}">
                        <button type="submit"
                                onclick="return confirmSubmit(this, event, {
                                    title: 'Tarik Data Kas Sirkulasi?',
                                    text: 'Tarik data kas masuk sirkulasi tanggal {{ $tanggalPilihan }} sekarang?',
                                    theme: 'blue',
                                    icon: 'journal',
                                    confirmText: 'Ya, Tarik Data'
                                })"
                                class="h-10 px-4 bg-white hover:bg-kp-blue-50 border border-kp-blue-600 text-kp-blue-700 font-bold text-xs sm:text-sm rounded-xl shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                            <span>{{ ($sudahDitarik ?? false) ? 'Tarik Ulang Data' : 'Tarik Data' }}</span>
                        </button>
                    </form>
                    @if($sudahDitarik ?? false)
                        <form method="POST" action="{{ route('accounting.sirkulasi.hitung-pembayaran.proses') }}">
                            @csrf
                            <input type="hidden" name="tanggal" value="{{ $tanggalPilihan }}">
                            <button type="submit" 
                                    onclick="return confirmSubmit(this, event, {
                                        title: 'Posting Kas/Bank Sirkulasi?',
                                        text: 'Posting setoran kas/bank sirkulasi tanggal {{ $tanggalPilihan }}? Jurnal pelunasan piutang koran akan dibentuk ke GL.',
                                        theme: 'blue',
                                        icon: 'journal',
                                        confirmText: 'Ya, Hitung &amp; Posting'
                                    })"
                                    class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition flex items-center gap-2 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                <span>Hitung &amp; Posting GL</span>
                            </button>
                        </form>
                    @endif
                @else
                    <span class="inline-flex items-center gap-1.5 h-10 px-3.5 bg-slate-100 border border-slate-200 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl">
                        <svg class="w-4 h-4 text-kp-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Sudah Diposting ke GL</span>
                    </span>
                @endif
            </div>
        </div>

        <!-- Pure Tabel Data Setoran Kasir -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5">No. Bukti Kas Masuk</th>
                            <th class="py-3 px-3.5">No. Faktur &amp; Riwayat</th>
                            <th class="py-3 px-3.5">Nama Agen</th>
                            <th class="py-3 px-3.5">Metode Bayar</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-center">Status Tarik</th>
                            <th class="py-3 px-3.5 text-right">Nominal Setoran</th>
                            <th class="py-3 px-3.5 text-center w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700 text-sm">
                        @forelse($daftarSetoran as $key => $s)
                            @php
                                $noBukti = $s->no_kuitansi ?? $s->no_bkm ?? ('BKM-' . $s->id);
                                $noFakturRef = trim((string) ($s->no_faktur_ref ?? ''));
                                $namaAgen = $s->agen?->nama_agen ?? $s->nama_pembayar ?? $s->terima_dari ?? 'Agen Sirkulasi';
                                $metode = $s->metode_bayar ?? 'tunai';
                                $nominal = (float) ($s->jumlah_dibayar ?? $s->jumlah_diterima ?? 0);
                                $fakturStats = $noFakturRef !== '' ? ($installmentMap[$noFakturRef] ?? null) : null;
                                $itemOrder = $fakturStats['by_kas_masuk_id'][$s->id]['pembayaran_ke'] ?? null;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-mono tabular-nums text-sm">{{ $key + 1 }}</td>
                                <td class="py-3.5 px-3.5 font-bold text-kp-blue-700 font-mono tabular-nums">
                                    <div>{{ $noBukti }}</div>
                                    @if(!empty($s->no_kuitansi_sementara))
                                        <span class="text-[11px] font-normal text-slate-500">Ref: {{ $s->no_kuitansi_sementara }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-sm">
                                    @if($noFakturRef !== '')
                                        <div class="font-mono font-semibold text-slate-800">{{ $noFakturRef }}</div>
                                        @if($fakturStats)
                                            <button type="button"
                                                    onclick="bukaModalRiwayatFaktur({{ json_encode($noFakturRef) }}, {{ json_encode($namaAgen) }})"
                                                    class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-semibold text-kp-blue-700 hover:underline cursor-pointer">
                                                @if($itemOrder)
                                                    <span>Bayar ke-{{ $itemOrder }}</span>
                                                    <span>&bull;</span>
                                                @endif
                                                <span>Lihat {{ $fakturStats['total_count'] }} Riwayat</span>
                                            </button>
                                        @endif
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-900 font-semibold">{{ $namaAgen }}</td>
                                <td class="py-3.5 px-3.5">
                                    <span class="px-2.5 py-0.5 rounded text-xs font-semibold uppercase {{ $metode === 'transfer' ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $metode }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 max-w-xs truncate text-slate-600">{{ $s->keterangan ?: 'Setoran koran harian' }}</td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($s->is_pulled_accounting)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Sudah Ditarik
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            Belum Ditarik
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">
                                    Rp {{ number_format($nominal, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <x-action-dropdown align="right">
                                        <a href="{{ route('accounting.sirkulasi.saldo-awal', ['q' => $s->agen?->kode_agen ?? $namaAgen]) }}" class="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-slate-50">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>Saldo Agen</span>
                                        </a>
                                        <a href="{{ route('accounting.cetak.sirkulasi', ['tab' => 'pembayaran', 'tgl_mulai' => $tanggalPilihan, 'tgl_selesai' => $tanggalPilihan]) }}" class="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-slate-50">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            <span>Cetak Bukti Kasir</span>
                                        </a>
                                    </x-action-dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-400 text-sm">
                                    Tidak ada data setoran sirkulasi pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('pages.accounting.partials.faktur_installment_modal')
    </div>
</x-app-layout>
