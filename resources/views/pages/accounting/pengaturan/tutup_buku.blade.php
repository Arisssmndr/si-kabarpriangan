<x-app-layout>
    <div class="space-y-5" x-data="{ openBukaModal: false, selectedPeriode: '' }">

        <!-- Header -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Tutup Buku Periode
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Penguncian periode akuntansi bulanan dan tahunan.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <label class="text-xs font-semibold text-slate-500 hidden sm:inline">Periode:</label>
                <input type="month"
                       value="{{ $periodeKey ?? date('Y-m') }}"
                       onchange="window.location = '{{ route('accounting.pengaturan.tutup-buku') }}?periode_key=' + encodeURIComponent(this.value)"
                       class="h-10 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition cursor-pointer" />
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

        @php
            $iklanPending = (int) ($unpostedSummary['iklan_unpulled'] ?? 0);
            $kasPending = (int) (($unpostedSummary['kas_masuk_iklan_unpulled'] ?? 0) + ($unpostedSummary['kas_masuk_sirkulasi_unpulled'] ?? 0));
            $bankPending = (int) ($unpostedSummary['mutasi_kas_bank_unpulled'] ?? 0);
            $step1Ok = ($iklanPending + $kasPending + $bankPending) === 0;

            $bkkPending = (int) ($unpostedSummary['beban_unpulled_count'] ?? 0);
            $draftCount = (int) ($unpostedSummary['draft_jurnal_count'] ?? 0);
            $step2Ok = ($bkkPending + $draftCount) === 0;

            $step3Ok = (bool) ($isGlBalanced ?? true);

            $isAnggaranClosed = ($tutupAnggaran ?? null)?->status === 'closed';
            $bpPending = (int) ($bpPendingCount ?? 0);
            $step4Ok = $isAnggaranClosed && $bpPending === 0;
        @endphp

        <!-- 4 Kartu Kesiapan Tutup Buku (Odoo-Style Checklist) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-500">Penjualan &amp; Kas</div>
                    <div class="text-base font-bold mt-1 {{ $step1Ok ? 'text-kp-blue-700' : 'text-rose-700' }}">
                        {{ $step1Ok ? 'Siap' : ($iklanPending + $kasPending + $bankPending) . ' Pending' }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1 font-mono tabular-nums">
                        Iklan {{ $iklanPending }} &bull; Kas {{ $kasPending }} &bull; Bank {{ $bankPending }}
                    </div>
                </div>
                <span class="w-7 h-7 rounded-lg {{ $step1Ok ? 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200' : 'bg-rose-50 text-rose-700 border-rose-200' }} border flex items-center justify-center text-xs font-bold shrink-0">
                    {{ $step1Ok ? '✓' : '!' }}
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-500">Beban &amp; Draf GL</div>
                    <div class="text-base font-bold mt-1 {{ $step2Ok ? 'text-kp-blue-700' : 'text-rose-700' }}">
                        {{ $step2Ok ? 'Siap' : ($bkkPending + $draftCount) . ' Pending' }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1 font-mono tabular-nums">
                        BKK {{ $bkkPending }} &bull; Draf {{ $draftCount }}
                    </div>
                </div>
                <span class="w-7 h-7 rounded-lg {{ $step2Ok ? 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200' : 'bg-rose-50 text-rose-700 border-rose-200' }} border flex items-center justify-center text-xs font-bold shrink-0">
                    {{ $step2Ok ? '✓' : '!' }}
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-500">Neraca GL ({{ $periodeKey ?? date('Y-m') }})</div>
                    <div class="text-base font-bold mt-1 {{ $step3Ok ? 'text-kp-blue-700' : 'text-rose-700' }}">
                        {{ $step3Ok ? 'Seimbang' : 'Tidak Seimbang' }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1 font-mono tabular-nums truncate" title="Debet: Rp {{ number_format($glTotalDebet ?? 0, 0, ',', '.') }} | Kredit: Rp {{ number_format($glTotalKredit ?? 0, 0, ',', '.') }}">
                        Rp {{ number_format($glTotalDebet ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <span class="w-7 h-7 rounded-lg {{ $step3Ok ? 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200' : 'bg-rose-50 text-rose-700 border-rose-200' }} border flex items-center justify-center text-xs font-bold shrink-0">
                    {{ $step3Ok ? '✓' : '×' }}
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-500">Anggaran &amp; BP</div>
                    <div class="text-base font-bold mt-1 {{ $step4Ok ? 'text-kp-blue-700' : 'text-rose-700' }}">
                        {{ $isAnggaranClosed ? 'Tertutup' : 'Belum Tutup' }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1 font-mono tabular-nums">
                        BP Belum Cair: {{ $bpPending }}
                    </div>
                </div>
                <span class="w-7 h-7 rounded-lg {{ $step4Ok ? 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200' : 'bg-rose-50 text-rose-700 border-rose-200' }} border flex items-center justify-center text-xs font-bold shrink-0">
                    {{ $step4Ok ? '✓' : '!' }}
                </span>
            </div>
        </div>

        <!-- Konten Utama: Form Proses & Riwayat Periode -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            <!-- Panel Proses Tutup Buku -->
            <div class="lg:col-span-4 bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Kunci Periode</h2>
                </div>

                <form method="POST" action="{{ route('accounting.pengaturan.tutup-buku.proses') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Periode Tutup Buku</label>
                        <input type="month"
                               name="periode_key"
                               value="{{ $periodeKey ?? date('Y-m') }}"
                               onchange="window.location = '{{ route('accounting.pengaturan.tutup-buku') }}?periode_key=' + encodeURIComponent(this.value)"
                               required
                               class="w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition" />
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                        <label class="flex items-center gap-2.5 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="post_closing_entry" value="1" checked class="rounded border-slate-300 text-kp-blue-600">
                            <span>Buat Jurnal Penutup Laba/Rugi</span>
                        </label>
                        @if(str_ends_with((string) ($periodeKey ?? ''), '-12'))
                            <label class="flex items-center gap-2.5 text-xs font-semibold text-kp-blue-700 cursor-pointer">
                                <input type="checkbox" name="tutup_tahun" value="1" checked class="rounded border-kp-blue-400 text-kp-blue-600">
                                <span>Tutup Buku Akhir Tahun (Laba Ditahan)</span>
                            </label>
                        @endif
                        @if($draftCount > 0)
                            <label class="flex items-center gap-2.5 text-xs font-semibold text-rose-700 cursor-pointer">
                                <input type="checkbox" name="force_close" value="1" class="rounded border-rose-400 text-rose-600">
                                <span>Paksa tutup ({{ $draftCount }} jurnal draf)</span>
                            </label>
                        @endif
                    </div>

                    <button type="submit"
                            onclick="return confirmSubmit(this, event, {
                                title: 'Tutup Buku Periode?',
                                text: 'Seluruh transaksi pada periode ini akan dikunci.',
                                theme: 'rose',
                                icon: 'warn',
                                confirmText: 'Ya, Tutup Buku'
                            })"
                            class="w-full h-11 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        <span>Tutup Buku</span>
                    </button>
                </form>
            </div>

            <!-- Tabel Riwayat Periode -->
            <div class="lg:col-span-8 bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Periode Pembukuan</h2>
                    <span class="text-xs text-slate-500 font-medium">{{ $periodeList->count() }} Periode</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse whitespace-nowrap">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                            <tr>
                                <th class="py-3 px-4 w-12 text-center">No</th>
                                <th class="py-3 px-4">Periode</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Tanggal Tutup</th>
                                <th class="py-3 px-4">Oleh</th>
                                <th class="py-3 px-4 text-center w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                            @forelse($periodeList as $key => $p)
                                @php
                                    $pKey = $p->periode_key ?: sprintf('%04d-%02d', $p->tahun, $p->bulan);
                                    $isLocked = ($p->status === 'terkunci');
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="py-3.5 px-4 text-center text-sm text-slate-500 font-mono tabular-nums">{{ $key + 1 }}</td>
                                    <td class="py-3.5 px-4 font-bold text-kp-blue-700 font-mono tabular-nums">{{ $pKey }}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md {{ $isLocked ? 'bg-slate-100 text-slate-700 border border-slate-300' : 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' }}">
                                            {{ $isLocked ? 'Terkunci' : 'Terbuka' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono tabular-nums text-slate-600">{{ $p->ditutup_pada ? \Carbon\Carbon::parse($p->ditutup_pada)->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="py-3.5 px-4 text-slate-800">{{ $p->ditutupOleh?->name ?? ($isLocked ? 'Administrator' : '-') }}</td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($isLocked)
                                            <button type="button"
                                                    @click="selectedPeriode = '{{ $pKey }}'; openBukaModal = true"
                                                    class="px-3 py-1.5 bg-kp-blue-50 hover:bg-kp-blue-100 text-kp-blue-700 border border-kp-blue-200 text-xs font-semibold rounded-lg transition cursor-pointer">
                                                Buka
                                            </button>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-slate-400 text-sm">
                                        Belum ada riwayat periode pembukuan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Buka Periode -->
        <div x-show="openBukaModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="openBukaModal = false" class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Buka Periode Terkunci</h3>
                    <button type="button" @click="openBukaModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('accounting.pengaturan.tutup-buku.buka') }}" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Periode</label>
                        <input type="text" name="periode_key" x-model="selectedPeriode" readonly class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono tabular-nums font-bold text-slate-900" />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Alasan <span class="text-rose-500">*</span></label>
                        <textarea name="alasan" rows="3" required minlength="5" placeholder="Tulis alasan pembukaan periode..." class="w-full p-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition"></textarea>
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button type="button" @click="openBukaModal = false" class="h-10 px-4 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-sm rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-sm rounded-xl shadow-xs transition cursor-pointer">
                            Buka Periode
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
