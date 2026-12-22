<x-app-layout>
    <div class="space-y-5"
         x-data="{
            confirmOpen: false,
            confirmUrl: '',
            confirmLabel: '',
            askNavigate(url, label) {
                this.confirmUrl = url;
                this.confirmLabel = label;
                this.confirmOpen = true;
            },
            proceedNavigate() {
                if (this.confirmUrl) {
                    window.location.href = this.confirmUrl;
                }
            }
         }">

        <!-- Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Riwayat Seluruh Memo Buka Kunci
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl" title="Arsip dan log memo otorisasi pembukaan data operasional Divisi Sirkulasi, Iklan, dan Kasir.">
                        Arsip dan log memo otorisasi pembukaan data operasional Divisi Sirkulasi, Iklan, dan Kasir.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('accounting.sirkulasi.buka-data') }}"
                   @click.prevent="askNavigate($el.href, 'Buka Kunci Sirkulasi')"
                   class="inline-flex items-center gap-1.5 h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl shadow-2xs transition">
                    <span>Buka Kunci Sirkulasi</span>
                </a>
                <a href="{{ route('accounting.iklan.buka-data') }}"
                   @click.prevent="askNavigate($el.href, 'Buka Kunci Iklan')"
                   class="inline-flex items-center gap-1.5 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition">
                    <span>Buka Kunci Iklan</span>
                </a>
                <a href="{{ route('kasir.utilitas.buka-kas') }}"
                   @click.prevent="askNavigate($el.href, 'Kelola Kasir')"
                   class="inline-flex items-center gap-1.5 h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl shadow-2xs transition">
                    <span>Kelola Kasir</span>
                </a>
            </div>
        </div>

        <!-- 5 KPI Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Seluruh Memo</span>
                <span class="text-2xl font-bold text-slate-900 mt-1 block font-mono tabular-nums">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-kp-blue-700 uppercase tracking-wider block">Memo Sirkulasi</span>
                <span class="text-2xl font-bold text-kp-blue-700 mt-1 block font-mono tabular-nums">{{ number_format($stats['sirkulasi'] ?? 0, 0, ',', '.') }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-700 uppercase tracking-wider block">Memo Iklan</span>
                <span class="text-2xl font-bold text-slate-800 mt-1 block font-mono tabular-nums">{{ number_format($stats['iklan'] ?? 0, 0, ',', '.') }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-kp-blue-700 uppercase tracking-wider block">Memo Kasir</span>
                <span class="text-2xl font-bold text-kp-blue-700 mt-1 block font-mono tabular-nums">{{ number_format($stats['kasir'] ?? 0, 0, ',', '.') }}</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs col-span-2 lg:col-span-1">
                <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider block">Menunggu Akuntansi</span>
                <span class="text-2xl font-bold text-rose-600 mt-1 block font-mono tabular-nums">{{ number_format($stats['pending'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
            <!-- Tab Filter Divisi -->
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3 flex-wrap">
                <span class="text-xs font-semibold text-slate-500 mr-1">Divisi:</span>
                <a href="{{ route('accounting.memo.history', array_merge(request()->except(['page']), ['divisi' => 'semua'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ ($divisi ?? 'semua') === 'semua' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Semua Divisi
                </a>
                <a href="{{ route('accounting.memo.history', array_merge(request()->except(['page']), ['divisi' => 'sirkulasi'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ ($divisi ?? '') === 'sirkulasi' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Sirkulasi
                </a>
                <a href="{{ route('accounting.memo.history', array_merge(request()->except(['page']), ['divisi' => 'iklan'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ ($divisi ?? '') === 'iklan' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Iklan
                </a>
                <a href="{{ route('accounting.memo.history', array_merge(request()->except(['page']), ['divisi' => 'kasir'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ ($divisi ?? '') === 'kasir' ? 'bg-kp-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Kasir
                </a>
            </div>

            <form method="GET" action="{{ route('accounting.memo.history') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="divisi" value="{{ $divisi ?? 'semua' }}">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Cari Memo / Keterangan</label>
                    <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Nomor memo, pemohon..."
                           class="w-full h-11 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm text-slate-800 focus:bg-white focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Status Persetujuan</label>
                    <select name="status" class="w-full h-11 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm text-slate-800 focus:bg-white focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition outline-none">
                        <option value="">Semua Status</option>
                        <option value="PENDING" {{ ($status ?? '') === 'PENDING' ? 'selected' : '' }}>Menunggu Akuntansi</option>
                        <option value="APPROVED" {{ ($status ?? '') === 'APPROVED' ? 'selected' : '' }}>Disetujui</option>
                        <option value="REJECTED" {{ ($status ?? '') === 'REJECTED' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Edisi Target</label>
                    <input type="date" name="tanggal" value="{{ $tanggal ?? '' }}"
                           class="w-full h-11 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm text-slate-800 focus:bg-white focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition outline-none">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center cursor-pointer">
                        Filter
                    </button>
                    @if(!empty($q) || !empty($status) || !empty($tanggal) || ($divisi ?? 'semua') !== 'semua')
                        <a href="{{ route('accounting.memo.history') }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Riwayat Seluruh Memo -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[320px]">
                <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs uppercase tracking-wider whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. Memo</th>
                            <th class="py-3 px-3.5 text-center">Divisi</th>
                            <th class="py-3 px-3.5">Tgl Pengajuan</th>
                            <th class="py-3 px-3.5">Edisi Target</th>
                            <th class="py-3 px-3.5">Pemohon</th>
                            <th class="py-3 px-3.5">Alasan</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                            <th class="py-3 px-3.5">Catatan Akuntansi</th>
                            <th class="py-3 px-3.5 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($memos as $idx => $m)
                            @php
                                $st = strtoupper((string) ($m->status_akuntansi ?? ''));
                                $isApproved = in_array($st, ['APPROVED', 'OPEN', 'DISETUJUI', 'TERKIRIM'], true);
                                $isRejected = in_array($st, ['REJECTED', 'DITOLAK'], true);
                                $isPending = ($st === 'PENDING');
                                $isSrk = str_contains((string) $m->tujuan_divisi, 'sirkulasi') || str_contains((string) $m->nomor_memo, 'SRK') || str_contains((string) $m->nomor_memo, 'SIRK') || str_contains((string) $m->nomor_memo, 'REQ-ULK-');
                                $isKasir = str_contains((string) $m->tujuan_divisi, 'kasir') || str_contains((string) $m->nomor_memo, 'KAS');
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-3.5 text-center font-mono tabular-nums text-slate-500">
                                    {{ $memos->firstItem() + $idx }}
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <span class="font-mono tabular-nums font-bold text-kp-blue-700 bg-kp-blue-50 border border-kp-blue-200 px-2.5 py-0.5 rounded">
                                        {{ $m->nomor_memo }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($isSrk)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Sirkulasi
                                        </span>
                                    @elseif($isKasir)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-300">
                                            Kasir
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold bg-kp-blue-50 text-kp-blue-800 border border-kp-blue-200">
                                            Iklan
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <div class="font-medium text-slate-900 font-mono tabular-nums">{{ $m->created_at ? $m->created_at->format('d/m/Y') : '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $m->created_at ? $m->created_at->format('H:i') . ' WIB' : '' }}</div>
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <div class="font-semibold text-slate-900">
                                        {{ $m->tanggal_target ? \Carbon\Carbon::parse($m->tanggal_target)->translatedFormat('d M Y') : '-' }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <span class="font-semibold text-slate-800">
                                        {{ $m->diketahui_oleh ?: ($m->nama_pemasang ?: ($m->dibukaOleh->name ?? '-')) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 max-w-xs truncate" title="{{ $m->alasan }}">
                                    <span class="text-slate-700">{{ $m->alasan }}</span>
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($isApproved)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Disetujui
                                        </span>
                                    @elseif($isRejected)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            Ditolak
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-300">
                                            Menunggu
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 max-w-xs truncate" title="{{ $m->catatan_akuntansi ?? '-' }}">
                                    <span class="text-slate-500 italic">{{ $m->catatan_akuntansi ?? '-' }}</span>
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                onclick="showMemoHistoryDetail('{{ addslashes($m->nomor_memo) }}', '{{ $isSrk ? 'Sirkulasi' : ($isKasir ? 'Kasir' : 'Iklan') }}', '{{ $m->tanggal_target ? \Carbon\Carbon::parse($m->tanggal_target)->translatedFormat('d M Y') : '-' }}', '{{ addslashes($m->diketahui_oleh ?: ($m->nama_pemasang ?: ($m->dibukaOleh->name ?? '-'))) }}', '{{ addslashes($m->alasan ?? '-') }}', '{{ $isApproved ? 'Disetujui' : ($isRejected ? 'Ditolak' : 'Menunggu') }}', '{{ addslashes($m->catatan_akuntansi ?? '-') }}')"
                                                class="inline-flex items-center gap-1 h-8 px-2.5 rounded-lg border border-slate-300 bg-white hover:bg-kp-blue-50 hover:text-kp-blue-700 text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer" title="Lihat Detail Memo">
                                            <span>Detail</span>
                                        </button>
                                        <a href="{{ route('accounting.memo.cetak', $m->id) }}" target="_blank"
                                           class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition" title="Cetak Memo">
                                            <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                            <span>Cetak</span>
                                        </a>
                                        @if($isPending && $isKasir)
                                            <a href="{{ route('kasir.utilitas.buka-kas') }}" class="inline-flex items-center h-8 px-2.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-2xs transition" title="Tinjau Buka Kasir">
                                                Tinjau
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center text-slate-500 space-y-2">
                                    <svg class="w-9 h-9 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p class="font-medium">Belum ada riwayat pengajuan.</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Semua aktivitas dan riwayat memo buka data akan muncul di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($memos->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 bg-white">
                    {{ $memos->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Konfirmasi Buka Halaman -->
        <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" @keydown.escape.window="confirmOpen = false">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="confirmOpen = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-xl shadow-xl border border-slate-200 p-6">
                    <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <h3 class="text-base font-bold text-slate-900">Konfirmasi Buka Halaman</h3>
                        <button type="button" @click="confirmOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                    <p class="text-sm text-slate-700 mt-4">
                        Anda yakin ingin membuka halaman <strong x-text="confirmLabel"></strong>?
                    </p>
                    <div class="mt-5 flex items-center justify-end gap-2.5">
                        <button type="button" @click="confirmOpen = false"
                                class="h-9 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer transition">
                            Batal
                        </button>
                        <button type="button" @click="proceedNavigate()"
                                class="h-9 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-bold shadow-xs cursor-pointer transition">
                            Ya, Buka
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>

@push('scripts')
<script>
    function showMemoHistoryDetail(nomorMemo, divisi, target, pemohon, alasan, status, catatan) {
        Swal.fire({
            title: `<span class="text-base font-bold text-slate-900">${nomorMemo}</span>`,
            html: `
                <div class="text-left text-xs space-y-2 mt-2">
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200"><span class="text-slate-500 block">Divisi / Pemohon:</span><span class="font-semibold text-slate-800">${divisi} &bull; ${pemohon}</span></div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200"><span class="text-slate-500 block">Target Tanggal:</span><span class="font-semibold text-slate-800">${target}</span></div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200"><span class="text-slate-500 block">Status:</span><span class="font-bold text-kp-blue-700">${status}</span></div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200"><span class="text-slate-500 block">Alasan Pengajuan:</span><span class="text-slate-700">${alasan}</span></div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200"><span class="text-slate-500 block">Catatan Akuntansi:</span><span class="text-slate-700">${catatan || '-'}</span></div>
                </div>
            `,
            confirmButtonText: 'Tutup',
            confirmButtonColor: '#0A72AC',
        });
    }
</script>
@endpush
