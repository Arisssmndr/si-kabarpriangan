<x-app-layout>
    @php
        $isIklanCtx = ($kategoriFilter ?? 'semua') === 'iklan';
        $isSirkulasiCtx = ($kategoriFilter ?? 'semua') === 'sirkulasi';
        $backRoute = $isIklanCtx
            ? route('kasir.penerimaan.iklan')
            : ($isSirkulasiCtx ? route('kasir.penerimaan.sirkulasi') : route('kasir.penerimaan.iklan'));
        $backLabel = $isIklanCtx
            ? 'Kembali ke Input Setoran Iklan'
            : ($isSirkulasiCtx ? 'Kembali ke Input Setoran Koran Agen' : 'Kembali ke Setoran Iklan');
        $pageHeading = $isIklanCtx
            ? 'Approve & Riwayat Setoran Inkaso Iklan'
            : ($isSirkulasiCtx ? 'Approve & Riwayat Setoran Inkaso Sirkulasi' : 'Approve & Riwayat Setoran Inkaso');
        $badgeKategoriLabel = $isIklanCtx ? 'Inkaso Iklan (BSK)' : ($isSirkulasiCtx ? 'Inkaso Sirkulasi (BSK)' : 'QR Code BSK');
    @endphp

    <div x-data="kasirInkasoApp()" class="space-y-4 pb-10">

        <!-- 1. Header Sederhana (60-30-10 kp-blue) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">{{ $pageHeading }}</h1>
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            {{ $badgeKategoriLabel }}
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-2xl">
                        Verifikasi BSK Inkaso menunggu persetujuan dan pantau riwayat approve dalam satu halaman.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ $backRoute }}" class="h-10 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition">
                    <span>&larr; {{ $backLabel }}</span>
                </a>
                <span class="h-10 px-3.5 rounded-xl text-xs font-semibold border inline-flex items-center {{ $shift ? 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                    {{ $shift ? 'Shift Aktif' : 'Shift Belum Buka' }}
                </span>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-900 text-xs font-semibold flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="font-bold px-1.5 cursor-pointer">&times;</button>
            </div>
        @endif
        @if(session('warning'))
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold flex items-center justify-between">
                <span>{{ session('warning') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="font-bold px-1.5 cursor-pointer">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="font-bold px-1.5 cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- Live Notice bila ada setoran BSK baru masuk dari kolektor -->
        <div x-show="hasNewIncoming" x-cloak class="p-3.5 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-900 text-xs font-semibold flex items-center justify-between gap-2">
            <span>Ada <strong class="font-mono" x-text="livePendingCount"></strong> setoran BSK Inkaso menunggu persetujuan.</span>
            <button type="button" @click="window.location.reload()" class="h-8 px-3 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold transition cursor-pointer">
                Muat Daftar Terbaru
            </button>
        </div>

        <!-- 2. Bar Scan QR Code BSK -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    </div>
                    <div>
                        <span class="text-sm font-semibold text-slate-900 block">Scan QR Code BSK Inkaso</span>
                        <span class="text-xs text-slate-500">Arahkan scanner ke QR Code BSK atau ketik nomor BSK</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-1 lg:max-w-lg">
                    <input type="text"
                           x-ref="barcodeInput"
                           x-model="scanInput"
                           @keydown.enter.prevent="cariBarcode(scanInput)"
                           autofocus
                           placeholder="Scan QR BSK-INK-..."
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                    <button type="button"
                            @click="cariBarcode(scanInput)"
                            :disabled="isSearching"
                            class="h-11 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold transition cursor-pointer shrink-0 disabled:opacity-50">
                        <span x-show="!isSearching">Scan</span>
                        <span x-show="isSearching" x-cloak>Mencari...</span>
                    </button>
                </div>
            </div>

            <div x-show="scanError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between">
                <span><strong x-text="scanErrorTitle ? scanErrorTitle + ': ' : ''"></strong><span x-text="scanError"></span></span>
                <button type="button" @click="scanError = ''" class="font-bold px-1.5 cursor-pointer">&times;</button>
            </div>
        </div>

        <!-- 3. BAGIAN 1: TUNGGU APPROVE (SATU PER SATU, TANPA CHECKBOX BATCH) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-white">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-900">Tunggu Approve</h2>
                    <span class="inline-flex items-center justify-center shrink-0 rounded-full text-xs font-bold font-mono leading-none tabular-nums {{ $pendingSetoran->count() > 0 ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-700' }}"
                          style="{{ $pendingSetoran->count() >= 100 ? 'min-width:24px;height:24px;padding:0 6px;border-radius:9999px;' : 'width:24px;height:24px;border-radius:9999px;' }}">
                        {{ $pendingSetoran->count() }}
                    </span>
                </div>
                <span class="px-3 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-600">
                    Total Pending: <strong class="font-mono text-slate-900">Rp {{ number_format($totalPendingNominal, 0, ',', '.') }}</strong>
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-kp-blue-600 text-white text-xs font-semibold whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. BSK</th>
                            <th class="py-3 px-3.5">Kategori</th>
                            <th class="py-3 px-3.5">Kolektor</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Nama Pembayar</th>
                            <th class="py-3 px-3.5 text-center">Metode</th>
                            <th class="py-3 px-3.5 text-right">Nominal Setor</th>
                            <th class="py-3 px-3.5 text-center">Status Scan</th>
                            <th class="py-3 px-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($pendingSetoran as $idx => $setoran)
                            <tr class="hover:bg-kp-blue-50/40 transition cursor-pointer" @click="bukaModalDetailById({{ $setoran->id }})">
                                <td class="py-3 px-3.5 text-center text-slate-500 font-mono">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3.5 font-mono font-bold text-kp-blue-700 text-xs sm:text-sm">{{ $setoran->no_bsk }}</td>
                                <td class="py-3 px-3.5">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                        {{ $setoran->faktur->kategori ?? 'sirkulasi' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3.5 text-xs sm:text-sm">{{ $setoran->petugas->name ?? '-' }}</td>
                                <td class="py-3 px-3.5 font-mono text-xs">{{ $setoran->faktur->no_faktur ?? '-' }}</td>
                                <td class="py-3 px-3.5 font-semibold text-slate-900">{{ $setoran->nama_pembayar }}</td>
                                <td class="py-3 px-3.5 text-center">
                                    <span class="px-2 py-0.5 rounded text-xs font-mono uppercase bg-slate-100 text-slate-700">{{ $setoran->metode_bayar }}</span>
                                </td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                    Rp {{ number_format($setoran->nominal_titipan, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3.5 text-center">
                                    @if($setoran->scanned_at)
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">Sudah Di-scan</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">Menunggu Scan</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3.5 text-center" @click.stop>
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" @click="bukaModalDetailById({{ $setoran->id }})" class="px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs cursor-pointer transition">
                                            Approve
                                        </button>
                                        <button type="button" @click="bukaRejectModal({{ $setoran->id }}, '{{ $setoran->no_bsk }}', '{{ addslashes($setoran->nama_pembayar) }}')" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold text-xs cursor-pointer transition">
                                            Tolak
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-8 text-center text-slate-400 text-xs">Tidak ada BSK menunggu approve.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. BAGIAN 2: RIWAYAT APPROVE (DALAM HALAMAN YANG SAMA) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-white">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Approve</h2>
                    <span class="inline-flex items-center justify-center shrink-0 rounded-full text-xs font-bold font-mono leading-none tabular-nums bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200"
                          style="{{ $approvedHariIni->count() >= 100 ? 'min-width:24px;height:24px;padding:0 6px;border-radius:9999px;' : 'width:24px;height:24px;border-radius:9999px;' }}">
                        {{ $approvedHariIni->count() }}
                    </span>
                </div>
                <span class="px-3 py-1 rounded-lg bg-kp-blue-50 border border-kp-blue-200 text-xs text-kp-blue-800">
                    Total Disetujui: <strong class="font-mono">Rp {{ number_format($totalApprovedNominal, 0, ',', '.') }}</strong>
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-kp-blue-600 text-white text-xs font-semibold whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. BKM Kasir</th>
                            <th class="py-3 px-3.5">No. BSK</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5">Nama Pembayar</th>
                            <th class="py-3 px-3.5">Kolektor</th>
                            <th class="py-3 px-3.5 text-right">Nominal</th>
                            <th class="py-3 px-3.5 text-center">Status Akuntansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($approvedHariIni as $idx => $app)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-3.5 text-center text-slate-500 font-mono">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3.5 font-mono font-bold text-kp-blue-700">{{ $app->no_kuitansi_kasir ?: '-' }}</td>
                                <td class="py-3 px-3.5 font-mono text-xs text-slate-600">{{ $app->no_bsk }}</td>
                                <td class="py-3 px-3.5 font-mono text-xs">{{ $app->faktur->no_faktur ?? '-' }}</td>
                                <td class="py-3 px-3.5 font-semibold text-slate-900">{{ $app->kasMasuk?->nama_pembayar ?: $app->nama_pembayar }}</td>
                                <td class="py-3 px-3.5 text-xs">{{ $app->petugas->name ?? '-' }}</td>
                                <td class="py-3 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                    Rp {{ number_format($app->nominal_titipan, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3.5 text-center">
                                    @if($app->kasMasuk && $app->kasMasuk->is_pulled_accounting)
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">Sudah Ditarik Akuntansi</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">Menunggu Tarik Akuntansi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-400 text-xs">Belum ada riwayat setoran yang disetujui.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 5. FORM MELAYANG APPROVE BSK (Simpel, Ramping, Tanpa Logo — Identik Gaya & Tampilan Form Iklan) -->
        <div x-show="showApprovalModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showApprovalModal = false" class="bg-white rounded-2xl max-w-xl w-full shadow-xl border border-slate-200 flex flex-col max-h-[92vh] overflow-hidden">
                <!-- Modal Header (Bersih & Ramping tanpa logo) -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-slate-900">Verifikasi Setoran BSK</h3>
                    <button type="button" @click="showApprovalModal = false" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer" title="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form :action="'{{ url('kasir/penerimaan/inkaso') }}/' + modalData.id + '/approve'" method="POST" @submit="isSubmitting = true" class="flex flex-col flex-1 min-h-0">
                    @csrf

                    <!-- Body Content: Tampilkan Yang Penting Saja -->
                    <div class="p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">No. BSK</label>
                                <input type="text" :value="modalData.no_bsk" readonly tabindex="-1"
                                       class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono font-bold text-kp-blue-700 cursor-default">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">No. Faktur</label>
                                <input type="text" :value="modalData.no_faktur" readonly tabindex="-1"
                                       class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono font-medium text-slate-800 cursor-default">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Nama Pembayar</label>
                            <input type="text" :value="modalData.nama_pembayar" readonly tabindex="-1"
                                   class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-900 cursor-default">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Kolektor &amp; Metode</label>
                                <input type="text" :value="(modalData.petugas_nama || '-') + ' • ' + String(modalData.metode_bayar || 'TUNAI').toUpperCase()" readonly tabindex="-1"
                                       class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium text-slate-800 cursor-default">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Sisa Piutang Faktur</label>
                                <input type="text" :value="modalData.sisa_piutang_rp" readonly tabindex="-1"
                                       class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono font-semibold text-slate-800 cursor-default">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Nominal Setoran Diterima</label>
                            <input type="text" :value="modalData.nominal_rp" readonly tabindex="-1"
                                   class="w-full h-11 px-3.5 bg-kp-blue-50 border border-kp-blue-200 rounded-xl text-base font-mono font-bold text-kp-blue-700 cursor-default">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Catatan Verifikasi (Catatan Inkaso)</label>
                            <input type="text" name="catatan_kasir"
                                   :value="(modalData.keterangan_angsuran && modalData.keterangan_angsuran !== '-') ? modalData.keterangan_angsuran : ''"
                                   placeholder="Catatan dari petugas inkaso..."
                                   class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition">
                        </div>
                    </div>

                    <!-- Modal Footer (Bersih & Simpel) -->
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5 shrink-0">
                        <button type="button" @click="showApprovalModal = false" class="h-11 px-5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmitting" class="h-11 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold transition shadow-xs cursor-pointer disabled:opacity-50">
                            Approve BSK
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 6. FORM MELAYANG TOLAK BSK (Bersih & Simpel Identik Gaya Form Iklan) -->
        <div x-show="showRejectModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showRejectModal = false" class="bg-white rounded-2xl max-w-md w-full shadow-xl border border-slate-200 flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-slate-900">Tolak Setoran BSK</h3>
                    <button type="button" @click="showRejectModal = false" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer" title="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form :action="'{{ url('kasir/penerimaan/inkaso') }}/' + rejectData.id + '/reject'" method="POST" class="flex flex-col">
                    @csrf
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">No. BSK</label>
                                <input type="text" :value="rejectData.noBsk" readonly tabindex="-1"
                                       class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono font-bold text-slate-900 cursor-default">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1.5 text-sm">Nama Pembayar</label>
                                <input type="text" :value="rejectData.customer" readonly tabindex="-1"
                                       class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium text-slate-800 cursor-default">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5 text-sm">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="alasan_penolakan" rows="3" required placeholder="Contoh: Nominal uang fisik kurang..."
                                      class="w-full p-3 bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-rose-500 transition resize-none"></textarea>
                        </div>
                    </div>

                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="showRejectModal = false" class="h-11 px-5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="h-11 px-5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-sm font-bold transition shadow-xs cursor-pointer">
                            Tolak BSK
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @php
        $pendingPayloads = $pendingSetoran->map(function ($s) use ($scannedPendingBsk) {
            return $scannedPendingBsk->firstWhere('id', $s->id) ?? [
                'id' => $s->id,
                'no_bsk' => $s->no_bsk,
                'kategori' => $s->faktur->kategori ?? 'iklan',
                'metode_bayar' => $s->metode_bayar ?? 'tunai',
                'nama_pembayar' => $s->nama_pembayar,
                'no_faktur' => $s->faktur->no_faktur ?? '-',
                'petugas_nama' => $s->petugas->name ?? '-',
                'nominal_titipan' => (float) $s->nominal_titipan,
                'nominal_rp' => 'Rp ' . number_format($s->nominal_titipan, 0, ',', '.'),
                'sisa_piutang_rp' => 'Rp ' . number_format($s->faktur->sisa_piutang ?? 0, 0, ',', '.'),
            ];
        })->values();
    @endphp

    <script>
    function kasirInkasoApp() {
        const initialPayloads = @json($pendingPayloads);
        const kategoriCtx = @json($kategoriFilter ?? 'semua');
        const initialPendingTotal = {{ (int) $pendingSetoran->count() }};
        return {
            items: initialPayloads,
            isSubmitting: false,
            scanInput: '',
            isSearching: false,
            scanError: '',
            scanErrorTitle: '',
            showApprovalModal: false,
            showRejectModal: false,
            hasNewIncoming: false,
            livePendingCount: initialPendingTotal,
            modalData: { id: null, no_bsk: '', kategori: 'iklan', metode_bayar: 'tunai', nama_pembayar: '', no_faktur: '', petugas_nama: '', nominal_rp: 'Rp 0', sisa_piutang_rp: 'Rp 0' },
            rejectData: { id: null, noBsk: '', customer: '' },
            init() {
                setInterval(() => this.pollLiveCounts(), 8000);
                window.addEventListener('focus', () => this.pollLiveCounts());
            },
            async pollLiveCounts() {
                try {
                    const res = await fetch(`{{ route('kasir.penerimaan.inkaso.badge-counts') }}`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const json = await res.json();
                    const latest = kategoriCtx === 'iklan'
                        ? Number(json.iklan_pending ?? 0)
                        : (kategoriCtx === 'sirkulasi'
                            ? Number(json.sirkulasi_pending ?? 0)
                            : Number(json.iklan_pending ?? 0) + Number(json.sirkulasi_pending ?? 0));
                    this.livePendingCount = latest;
                    if (latest !== initialPendingTotal) {
                        this.hasNewIncoming = true;
                    }
                } catch (e) {}
            },
            formatRp(val) {
                return new Intl.NumberFormat('id-ID').format(Number(val) || 0);
            },
            bukaModalDetailById(id) {
                const found = this.items.find((i) => Number(i.id) === Number(id));
                if (found) {
                    this.modalData = found;
                    this.showApprovalModal = true;
                }
            },
            bukaRejectModal(id, noBsk, customer) {
                this.rejectData = { id, noBsk, customer };
                this.showRejectModal = true;
            },
            async cariBarcode(token) {
                const clean = (token || '').trim();
                if (!clean) return;
                this.isSearching = true;
                this.scanError = '';
                this.scanErrorTitle = '';
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                try {
                    const res = await fetch(`{{ route('kasir.penerimaan.inkaso.scan-queue') }}`, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ token: clean }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        const d = json.data;
                        const idx = this.items.findIndex((i) => Number(i.id) === Number(d.id));
                        if (idx >= 0) this.items.splice(idx, 1, d);
                        else this.items.unshift(d);
                        this.modalData = d;
                        this.showApprovalModal = true;
                        this.scanInput = '';
                    } else {
                        this.scanErrorTitle = (res.status === 409 || json.already_scanned) ? 'QR Code Sudah Pernah Di-scan' : 'Data Tidak Ditemukan';
                        this.scanError = json.message || 'Data QR Code atau nomor BSK tidak ditemukan.';
                    }
                } catch (e) {
                    this.scanErrorTitle = 'Gagal Memindai';
                    this.scanError = 'Terjadi kendala koneksi.';
                } finally {
                    this.isSearching = false;
                }
            },
        };
    }
    </script>
</x-app-layout>
