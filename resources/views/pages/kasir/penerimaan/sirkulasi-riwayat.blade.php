<x-app-layout>
    @push('styles')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            .num,
            .font-mono-num {
                font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                font-variant-numeric: tabular-nums;
            }
        </style>
    @endpush

    <div x-data="{ riwayatFilter: 'semua' }" class="space-y-5">
        <!-- Header Halaman & Navigasi Kembali -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="{{ route('kasir.penerimaan.sirkulasi', $bulanPilihan !== 'semua' ? ['bulan' => $bulanPilihan] : []) }}"
                   class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition shrink-0"
                   title="Kembali ke Daftar Piutang Agen">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight truncate">
                            Riwayat Pembayaran Agen {{ $agen->nama_agen }}
                        </h1>
                        <span class="px-2.5 py-0.5 text-xs font-mono font-bold rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            {{ $agen->kode_agen }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $agen->kategori === '11' ? 'Agen Besar' : 'Sub-Agen' }} &bull; Rute {{ $agen->rute_kode ?? 'R-01' }} &bull; {{ $agen->wilayah ?? '-' }} &bull; Periode: {{ $periodeLabel }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap shrink-0">
                <form method="GET" action="{{ route('kasir.penerimaan.sirkulasi.riwayat', $agen->kode_agen) }}" class="flex items-center gap-2">
                    <input type="month"
                           name="bulan"
                           value="{{ $bulanPilihan !== 'semua' ? $bulanPilihan : '' }}"
                           class="h-9 px-3 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600" />
                    <button type="submit"
                            class="h-9 px-3.5 inline-flex items-center gap-1.5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs font-semibold rounded-lg transition cursor-pointer">
                        Terapkan
                    </button>
                    @if($bulanPilihan !== 'semua')
                        <a href="{{ route('kasir.penerimaan.sirkulasi.riwayat', ['kodeAgen' => $agen->kode_agen, 'bulan' => 'semua']) }}"
                           class="h-9 px-3 inline-flex items-center bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold rounded-lg transition">
                            Semua Periode
                        </a>
                    @endif
                </form>

                <a href="{{ route('kasir.penerimaan.sirkulasi', $bulanPilihan !== 'semua' ? ['bulan' => $bulanPilihan] : []) }}"
                   class="h-9 px-3.5 inline-flex items-center gap-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold rounded-lg transition">
                    Kembali ke Daftar Agen
                </a>
            </div>
        </div>

        <!-- Ringkasan Piutang & Antrean Penarikan Akuntansi -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-xs">
                <p class="text-xs font-medium text-slate-500">Saldo Piutang Resmi (Tabel)</p>
                <p class="text-xl font-bold text-slate-900 num mt-1">Rp {{ number_format($saldoPiutangResmi, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-0.5">Berubah setelah ditarik Akuntansi</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-xs">
                <p class="text-xs font-medium text-slate-500">Belum Ditarik Akuntansi</p>
                <p class="text-xl font-bold text-amber-700 num mt-1">Rp {{ number_format($totalBelumDitarikNominal, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-0.5">{{ $totalBelumDitarikCount }} transaksi menunggu tarik</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-xs">
                <p class="text-xs font-medium text-slate-500">Sudah Ditarik Akuntansi</p>
                <p class="text-xl font-bold text-kp-blue-700 num mt-1">Rp {{ number_format($totalSudahDitarikNominal, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-0.5">{{ $totalSudahDitarikCount }} transaksi selesai ditarik</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-xs">
                <p class="text-xs font-medium text-slate-500">Total Riwayat Pembayaran</p>
                <p class="text-xl font-bold text-slate-900 num mt-1">Rp {{ number_format($totalPembayaranNominal, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-0.5">{{ $riwayatPembayaran->count() }} total pembayaran tercatat</p>
            </div>
        </div>

        <!-- Tabel Riwayat Pembayaran (1 Kolom 1 Data, Selaras Gaya Tabel Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Pembayaran (Data Kas Masuk Agen)</h2>
                    <p class="text-xs text-slate-500">Tampilan hanya baca (view-only). Menampilkan urutan pembayaran ke-1, ke-2, dan seterusnya untuk kode agen {{ $agen->kode_agen }}.</p>
                </div>

                <div class="inline-flex rounded-lg p-1 bg-slate-100 border border-slate-200 text-xs self-start sm:self-auto">
                    <button type="button"
                            @click="riwayatFilter = 'semua'"
                            :class="riwayatFilter === 'semua' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-md font-medium transition cursor-pointer">
                        Semua ({{ $riwayatPembayaran->count() }})
                    </button>
                    <button type="button"
                            @click="riwayatFilter = 'belum'"
                            :class="riwayatFilter === 'belum' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-md font-medium transition cursor-pointer">
                        Belum Ditarik ({{ $totalBelumDitarikCount }})
                    </button>
                    <button type="button"
                            @click="riwayatFilter = 'sudah'"
                            :class="riwayatFilter === 'sudah' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-md font-medium transition cursor-pointer">
                        Sudah Ditarik ({{ $totalSudahDitarikCount }})
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto min-h-[260px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-12">No</th>
                            <th class="py-3 px-3.5">No. BKM</th>
                            <th class="py-3 px-3.5">Tanggal</th>
                            <th class="py-3 px-3.5">Jam</th>
                            <th class="py-3 px-3.5 text-center">Pembayaran Ke</th>
                            <th class="py-3 px-3.5">No. Faktur</th>
                            <th class="py-3 px-3.5 text-center">Metode</th>
                            <th class="py-3 px-3.5">Penerima</th>
                            <th class="py-3 px-3.5">Ref Inkaso</th>
                            <th class="py-3 px-3.5">Keterangan</th>
                            <th class="py-3 px-3.5 text-right w-36">Nominal Bayar</th>
                            <th class="py-3 px-3.5 text-center">Status Akuntansi</th>
                            <th class="py-3 px-3.5 text-center">Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($riwayatPembayaran as $index => $km)
                            @php
                                $nominalBayar = (float) ($km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
                                $isPulled = (bool) $km->is_pulled_accounting;
                                $tglRow = $km->tanggal_terima ?? $km->tgl_transaksi ?? $km->created_at;
                                $hasBsk = !empty($km->no_kuitansi_sementara) && str_starts_with((string) $km->no_kuitansi_sementara, 'BSK-');
                            @endphp
                            <tr x-show="riwayatFilter === 'semua' || (riwayatFilter === 'belum' && {{ $isPulled ? 'false' : 'true' }}) || (riwayatFilter === 'sudah' && {{ $isPulled ? 'true' : 'false' }})"
                                class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">
                                    {{ $index + 1 }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700 text-sm">
                                    {{ $km->no_kuitansi ?? $km->no_bkm }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-mono font-normal">
                                    {{ $tglRow ? $tglRow->format('d/m/Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-500 font-mono font-normal">
                                    {{ $km->created_at ? $km->created_at->format('H:i') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-mono">
                                        Pembayaran ke-{{ $km->pembayaran_ke ?? 1 }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600 font-normal">
                                    {{ $km->no_faktur_ref ?: '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-semibold uppercase bg-slate-100 text-slate-700 border border-slate-200 font-mono">
                                        {{ $km->metode_bayar ?? 'tunai' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-700 font-normal">
                                    {{ $km->kasir->name ?? $km->penagih_inkaso ?? 'Kasir' }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600 font-normal">
                                    {{ $hasBsk ? $km->no_kuitansi_sementara : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-normal max-w-[260px] truncate" title="{{ $km->keterangan }}">
                                    {{ $km->keterangan ?: '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <div class="flex justify-between items-center gap-2 max-w-[135px] ml-auto font-mono text-sm">
                                        <span class="text-slate-400 font-normal select-none">Rp</span>
                                        <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($nominalBayar, 0, ',', '.') }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($isPulled)
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Sudah Ditarik Akuntansi
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                            Belum Ditarik Akuntansi
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <a href="{{ route('kasir.penerimaan.cetak', $km->id) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1 h-8 px-2.5 rounded-md bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold transition">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13">
                                    <x-empty-state
                                        title="Belum ada riwayat pembayaran"
                                        description="Belum ada inputan kas masuk untuk agen {{ $agen->kode_agen }} pada periode {{ $periodeLabel }}."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
