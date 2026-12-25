<x-app-layout>
    <div class="space-y-5">

        <!-- Header Halaman Bersih (Palet 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Hitung Pembayaran Iklan
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Penarikan kwitansi pelunasan kasir dan pembentukan jurnal kas/bank.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap sm:flex-nowrap">
                @if(!$sudahDihitung || ($belumTarikCount ?? 0) > 0)
                    <form method="POST" action="{{ route('accounting.iklan.tarik-pembayaran') }}">
                        @csrf
                        <input type="hidden" name="tanggal" value="{{ $tanggalPilihan }}">
                        <button type="submit"
                                @if(($hasOpenShift ?? false))
                                    onclick="event.preventDefault(); AppAlert.warning({
                                        title: 'Kasir Belum Tutup Kas',
                                        message: 'Shift Kasir tanggal {{ \Carbon\Carbon::parse($tanggalPilihan)->format('d/m/Y') }} masih aktif. Kasir wajib Tutup Kas terlebih dahulu.'
                                    }); return false;"
                                @elseif(($isFutureDate ?? false))
                                    onclick="event.preventDefault(); AppAlert.warning({
                                        title: 'Belum Masuk Jadwal',
                                        message: 'Tanggal {{ \Carbon\Carbon::parse($tanggalPilihan)->format('d/m/Y') }} belum dapat ditarik.'
                                    }); return false;"
                                @elseif(($belumTarikCount ?? 0) > 0)
                                    onclick="return confirmSubmit(this, event, {
                                        title: 'Tarik Data Kas?',
                                        text: 'Tarik {{ $belumTarikCount ?? 0 }} penerimaan kas iklan tanggal {{ $tanggalPilihan }} dari Kasir sekarang?',
                                        theme: 'blue',
                                        icon: 'journal',
                                        confirmText: 'Ya, Tarik Data Kas'
                                    })"
                                @else
                                    onclick="event.preventDefault(); AppAlert.warning({
                                        title: 'Belum Ada Data Kas',
                                        message: 'Belum ada penerimaan kas iklan baru pada tanggal {{ \Carbon\Carbon::parse($tanggalPilihan)->format('d/m/Y') }} untuk ditarik.'
                                    }); return false;"
                                @endif
                                class="h-10 px-4 bg-white hover:bg-kp-blue-50 border border-kp-blue-600 text-kp-blue-700 font-bold text-xs sm:text-sm rounded-xl shadow-xs transition flex items-center gap-2 cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                            <span>Tarik Data Kas</span>
                        </button>
                    </form>
                @endif

                @if($sudahDihitung && ($belumPostingCount ?? 0) === 0 && ($belumTarikCount ?? 0) === 0)
                    <div class="text-xs sm:text-sm font-semibold text-kp-blue-700 bg-kp-blue-50 px-3 py-2 rounded-xl border border-kp-blue-200 flex items-center gap-1.5 whitespace-nowrap"
                         title="Nomor Jurnal: {{ $logHitung?->nomor_jurnal ?? 'Terekam GL' }}">
                        <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        <span>Sudah Diposting</span>
                    </div>
                @elseif((($belumPostingCount ?? 0) > 0 || (!$sudahDihitung && ($sudahTarikCount ?? 0) > 0)) && !($hasOpenShift ?? false) && !($isFutureDate ?? false))
                    <form method="POST" action="{{ route('accounting.iklan.proses-hitung-pembayaran') }}">
                        @csrf
                        <input type="hidden" name="tanggal" value="{{ $tanggalPilihan }}">
                        <button type="submit" 
                                onclick="return confirmSubmit(this, event, {
                                    title: 'Hitung &amp; Posting GL?',
                                    text: 'Proses hitung pelunasan piutang iklan tanggal {{ $tanggalPilihan }}? Data jurnal kas/bank akan dibentuk ke GL.',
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
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="bg-white border border-slate-200 border-l-4 border-l-kp-blue-600 rounded-xl px-4 py-3 shadow-xs flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-800">
                    <span class="w-2 h-2 rounded-full bg-kp-blue-600 shrink-0"></span>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600 text-base font-bold cursor-pointer">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" class="bg-white border border-slate-200 border-l-4 border-l-rose-500 rounded-xl px-4 py-3 shadow-xs flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 text-sm font-semibold text-rose-700">
                    <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600 text-base font-bold cursor-pointer">&times;</button>
            </div>
        @endif

        @php
            $tglAlertLabel = \Carbon\Carbon::parse($tanggalPilihan)->format('d/m/Y');
        @endphp
        @if($isFutureDate ?? false)
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'rose',
                'title'   => "Belum Masuk Jadwal Penarikan ({$tglAlertLabel})",
                'message' => "Penerimaan kas tanggal mendatang belum dapat ditarik.",
            ])
        @elseif($hasOpenShift ?? false)
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'rose',
                'title'   => "Kasir Belum Tutup Kas ({$tglAlertLabel})",
                'message' => "Shift Kasir masih aktif. Penarikan data dibuka setelah Kasir melakukan Tutup Kas.",
            ])
        @elseif(($totalTransaksiTanggal ?? 0) === 0)
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'slate',
                'title'   => "Belum Ada Penerimaan Kas Iklan ({$tglAlertLabel})",
                'message' => "Belum ada setoran/pelunasan iklan dari Kasir pada tanggal ini.",
            ])
        @elseif($sudahDihitung && ($belumPostingCount ?? 0) === 0 && ($belumTarikCount ?? 0) === 0)
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'blue',
                'title'   => "Sudah Diposting ke Jurnal ({$tglAlertLabel})",
                'message' => "Semua pembayaran iklan sudah ditarik dari Kasir dan masuk ke Jurnal Umum.",
                'badge'   => $logHitung?->nomor_jurnal ?? 'Terekam GL',
            ])
        @elseif(($belumPostingCount ?? 0) > 0 || (!$sudahDihitung && ($sudahTarikCount ?? 0) > 0))
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'blue',
                'title'   => "Sudah ditarik ({$tglAlertLabel})",
                'message' => ($belumPostingCount ?: $sudahTarikCount) . " pembayaran siap dibukukan. Klik Hitung & Posting GL.",
            ])
        @else
            @include('pages.accounting.partials.status_banner', [
                'tone'    => 'amber',
                'title'   => "Kasir sudah tutup kas, belum ditarik ({$tglAlertLabel})",
                'message' => "{$belumTarikCount} pembayaran iklan siap ditarik.",
            ])
        @endif

        <!-- Metric Cards (Report Informasi Pembayaran & Kas Masuk) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Jumlah Bukti</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">{{ number_format($totalCount) }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Pelunasan</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($totalBayar, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">PPh 23 Dipotong</span>
                <div class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($totalPPh, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Kas Masuk Netto</span>
                <div class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">Rp {{ number_format($totalNettoKas, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- Toolbar Pencarian & Filter Mandiri (Format Standar Divisi Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.iklan.hitung-pembayaran') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Pencarian Data
                    </label>
                    <input type="text" 
                           name="q" 
                           value="{{ request('q', $q ?? '') }}" 
                           placeholder="Ketik no kwitansi, faktur, penyetor, atau keterangan..."
                           class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Metode Pembayaran
                    </label>
                    @php $daftarBankIklan = app(\App\Services\AccountingService::class)->getBankAccountsFromCoa(); @endphp
                    <select name="metode" class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs">
                        <option value="all" {{ request('metode', $metode ?? 'all') === 'all' ? 'selected' : '' }}>Semua Metode</option>
                        <option value="tunai" {{ request('metode', $metode ?? '') === 'tunai' ? 'selected' : '' }}>Kasir Tunai</option>
                        <option value="transfer" {{ request('metode', $metode ?? '') === 'transfer' ? 'selected' : '' }}>Semua Transfer Bank</option>
                        @foreach($daftarBankIklan as $bCoa)
                            <option value="{{ $bCoa->kode_perkiraan }}" {{ request('metode', $metode ?? '') === $bCoa->kode_perkiraan ? 'selected' : '' }}>Transfer {{ $bCoa->nama_perkiraan }}</option>
                        @endforeach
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
                        <a href="{{ route('accounting.iklan.hitung-pembayaran') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Pembayaran -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 w-12 text-center">No</th>
                            <th class="py-3 px-3.5">No. Kwitansi / BKM</th>
                            <th class="py-3 px-3.5">Ref. BSK</th>
                            <th class="py-3 px-3.5">No. Faktur Ref</th>
                            <th class="py-3 px-3.5">Riwayat</th>
                            <th class="py-3 px-3.5">Pemasang / Pembayar</th>
                            <th class="py-3 px-3.5">Metode Bayar</th>
                            <th class="py-3 px-3.5 text-right">Potongan PPh 23</th>
                            <th class="py-3 px-3.5 text-right">Nominal Bayar</th>
                            <th class="py-3 px-3.5 text-center w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700 text-sm">
                        @forelse($daftarBayar as $key => $b)
                            @php
                                $noKwitansi = $b->no_kuitansi ?? $b->no_bkm ?? ('BKM-' . $b->id);
                                $noFakturRef = $b->no_faktur_ref ?? $b->transaksiKoran?->nofakturkoran ?? '-';
                                $pembayar = $b->nama_pemasangkoran ?? $b->nama_pembayar ?? $b->terima_dari ?? $b->transaksiKoran?->nama_pemasangkoran ?? '-';
                                $metode = $b->metode_bayar ?? 'tunai';
                                $pph = (float) ($b->potongan_pajak ?? 0);
                                $nominal = (float) ($b->jumlah_dibayar ?? $b->jumlah_diterima ?? 0);
                                $fakturStats = ($noFakturRef !== '-' && $noFakturRef !== '') ? ($installmentMap[$noFakturRef] ?? null) : null;
                                $itemOrder = $fakturStats['by_kas_masuk_id'][$b->id]['pembayaran_ke'] ?? null;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-3.5 text-center text-slate-500 font-mono tabular-nums text-sm">{{ $key + 1 }}</td>
                                <td class="py-3 px-3.5 font-bold text-kp-blue-700 font-mono tabular-nums">{{ $noKwitansi }}</td>
                                <td class="py-3 px-3.5 text-slate-600 font-mono tabular-nums text-xs">{{ $b->no_kuitansi_sementara ?: '-' }}</td>
                                <td class="py-3 px-3.5 text-slate-700 font-mono tabular-nums">{{ $noFakturRef }}</td>
                                <td class="py-3 px-3.5">
                                    @if($fakturStats)
                                        <button type="button"
                                                onclick="bukaModalRiwayatFaktur({{ json_encode($noFakturRef) }}, {{ json_encode($pembayar) }})"
                                                class="inline-flex items-center gap-1 text-xs font-semibold text-kp-blue-700 hover:underline cursor-pointer">
                                            @if($itemOrder)
                                                <span>Ke-{{ $itemOrder }}</span>
                                                <span>&bull;</span>
                                            @endif
                                            <span>Lihat {{ $fakturStats['total_count'] }} Riwayat</span>
                                        </button>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3.5 max-w-xs truncate text-slate-800" title="{{ $pembayar }}">{{ $pembayar }}</td>
                                <td class="py-3 px-3.5">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold uppercase {{ $metode === 'transfer' ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $metode }}
                                    </span>
                                </td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums text-slate-700">Rp {{ number_format($pph, 0, ',', '.') }}</td>
                                <td class="py-3 px-3.5 text-right font-bold text-slate-900 font-mono tabular-nums">
                                    Rp {{ number_format($nominal, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3.5 text-center">
                                    <x-action-dropdown align="right">
                                        <a href="{{ route('accounting.iklan.belanja', ['q' => $pembayar]) }}" class="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-slate-50">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                            <span>Riwayat Belanja</span>
                                        </a>
                                        <a href="{{ route('accounting.cetak.iklan', ['tab' => 'pembayaran', 'tgl_mulai' => $tanggalPilihan, 'tgl_selesai' => $tanggalPilihan]) }}" class="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-slate-50">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            <span>Cetak Bukti Kasir</span>
                                        </a>
                                    </x-action-dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-8 text-center text-slate-400 text-sm">
                                    Tidak ada data pembayaran iklan pada filter ini.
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
