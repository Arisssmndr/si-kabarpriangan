<x-app-layout>
    @php
        $hideZero = request()->boolean('hide_zero', false);
        $fmtRp = fn (float $val, bool $forceParens = false): string => abs($val) < 0.01
            ? '-'
            : ($forceParens || $val < 0
                ? '(' . number_format(abs($val), 0, ',', '.') . ')'
                : number_format($val, 0, ',', '.'));

        $leftRows = [
            ['type' => 'section', 'id' => 'penghasilan', 'label' => 'Penghasilan Usaha', 'total_val' => $pendapatanBersih],
            ['type' => 'item', 'sec' => 'penghasilan', 'key' => 'penjualan_koran', 'label' => 'Penjualan Koran KP', 'val' => $penjualanKoranNet, 'indent' => 0],
            ['type' => 'item', 'sec' => 'penghasilan', 'key' => 'penjualan_iklan', 'label' => 'Penjualan Iklan KP', 'val' => $penjualanIklanNet, 'indent' => 0],
            ['type' => 'subtotal', 'sec' => 'penghasilan', 'label' => 'Jumlah Penghasilan', 'val' => $pendapatanBersih],

            ['type' => 'section', 'id' => 'hpp', 'label' => 'Beban Pokok Penjualan', 'total_val' => $hppCetak],
            ['type' => 'item', 'sec' => 'hpp', 'key' => 'biaya_cetak', 'label' => 'Biaya Cetak', 'val' => $biayaCetak, 'indent' => 0],
            ['type' => 'item', 'sec' => 'hpp', 'key' => 'biaya_redaksi', 'label' => 'Biaya Redaksi', 'val' => $biayaRedaksi, 'indent' => 0],
            ['type' => 'item', 'sec' => 'hpp', 'key' => 'biaya_teknik_redaksi', 'label' => 'Biaya Teknik Redaksi', 'val' => $biayaTeknikRedaksi, 'indent' => 0],
            ['type' => 'subtotal', 'sec' => 'hpp', 'label' => 'Jumlah Beban Pokok', 'val' => $hppCetak],
            ['type' => 'major_subtotal', 'label' => 'Laba (Rugi) Kotor', 'val' => $labaKotor],

            ['type' => 'section', 'id' => 'beban_usaha', 'label' => 'Beban Usaha', 'total_val' => $totalBebanOperasional],
            ['type' => 'group', 'sec' => 'beban_usaha', 'label' => 'Beban Pemasaran'],
            ['type' => 'item', 'sec' => 'beban_usaha', 'key' => 'beban_promosi', 'label' => 'Beban Promosi', 'val' => $bebanPromosi, 'indent' => 1],
            ['type' => 'item', 'sec' => 'beban_usaha', 'key' => 'beban_sirkulasi', 'label' => 'Beban Sirkulasi', 'val' => $bebanSirkulasi, 'indent' => 1],
            ['type' => 'item', 'sec' => 'beban_usaha', 'key' => 'beban_iklan', 'label' => 'Beban Iklan', 'val' => $bebanIklan, 'indent' => 1],
            ['type' => 'subtotal', 'sec' => 'beban_usaha', 'label' => 'Jumlah Beban Pemasaran', 'val' => $totalBebanPemasaran],

            ['type' => 'group', 'sec' => 'beban_usaha', 'label' => 'Beban Administrasi'],
            ['type' => 'item', 'sec' => 'beban_usaha', 'key' => 'beban_pimpinan', 'label' => 'Beban Pimpinan', 'val' => $bebanPimpinan, 'indent' => 1],
            ['type' => 'item', 'sec' => 'beban_usaha', 'key' => 'beban_keuangan', 'label' => 'Beban Keuangan', 'val' => $bebanKeuangan, 'indent' => 1],
            ['type' => 'item', 'sec' => 'beban_usaha', 'key' => 'beban_akuntansi', 'label' => 'Beban Akuntansi', 'val' => $bebanAkuntansi, 'indent' => 1],
            ['type' => 'item', 'sec' => 'beban_usaha', 'key' => 'beban_sdm_sekretariat', 'label' => 'Beban SDM dan Sekretariat Umum', 'val' => $bebanSdmSekretariat, 'indent' => 1],
            ['type' => 'subtotal', 'sec' => 'beban_usaha', 'label' => 'Jumlah Beban Administrasi', 'val' => $totalBebanAdministrasi],
            ['type' => 'subtotal', 'sec' => 'beban_usaha', 'label' => 'Jumlah Beban Usaha KP', 'val' => $totalBebanOperasional],
        ];

        $rightRows = [
            ['type' => 'section', 'id' => 'pendapatan_lain', 'label' => 'Pendapatan Lain-lain (HU. Kabar Priangan)', 'total_val' => $pendapatanLain],
            ['type' => 'item', 'sec' => 'pendapatan_lain', 'key' => 'pendapatan_koran_sisa', 'label' => 'Penjualan Koran Sisa', 'val' => $pendapatanKoranSisa, 'indent' => 0],
            ['type' => 'item', 'sec' => 'pendapatan_lain', 'key' => 'pendapatan_karyawan', 'label' => 'Karyawan', 'val' => $pendapatanKaryawan, 'indent' => 0],
            ['type' => 'item', 'sec' => 'pendapatan_lain', 'key' => 'pendapatan_jasa_iklan', 'label' => 'Jasa Iklan', 'val' => $pendapatanJasaIklan, 'indent' => 0],
            ['type' => 'item', 'sec' => 'pendapatan_lain', 'key' => 'pendapatan_online_lain', 'label' => 'Kabar Priangan Online', 'val' => $pendapatanOnlineLain, 'indent' => 0],
            ['type' => 'item', 'sec' => 'pendapatan_lain', 'key' => 'pendapatan_portal_grup', 'label' => 'Pendapatan Portal Kabar Priangan Grup', 'val' => $pendapatanPortalGrup, 'indent' => 0],
            ['type' => 'item', 'sec' => 'pendapatan_lain', 'key' => 'pendapatan_lain_lainnya', 'label' => 'Pendapatan Lain-lain Lainnya', 'val' => $pendapatanLainLainnya, 'indent' => 0, 'only_nonzero' => true],
            ['type' => 'subtotal', 'sec' => 'pendapatan_lain', 'label' => 'Jumlah Pendapatan Lain-lain', 'val' => $pendapatanLain],

            ['type' => 'section', 'id' => 'beban_lain', 'label' => 'Beban Lain-lain (HU. Kabar Priangan)', 'total_val' => $bebanLain],
            ['type' => 'item', 'sec' => 'beban_lain', 'key' => 'beban_manajemen_bpr', 'label' => 'Biaya Management PT. Berkah Pikiran Rakyat', 'val' => $bebanManajemenBpr, 'indent' => 0],
            ['type' => 'item', 'sec' => 'beban_lain', 'key' => 'beban_pengeluaran_lain', 'label' => 'Pengeluaran Lain-lain', 'val' => $bebanPengeluaranLain, 'indent' => 0],
            ['type' => 'item', 'sec' => 'beban_lain', 'key' => 'beban_setoran_bpr', 'label' => 'Setoran Pendapatan PT. BPR', 'val' => $bebanSetoranBpr, 'indent' => 0],
            ['type' => 'item', 'sec' => 'beban_lain', 'key' => 'beban_pengeluaran_online', 'label' => 'Pengeluaran Kabar Priangan Online', 'val' => $bebanPengeluaranOnline, 'indent' => 0],
            ['type' => 'subtotal', 'sec' => 'beban_lain', 'label' => 'Jumlah Beban Lain-lain', 'val' => $bebanLain],

            ['type' => 'major_subtotal', 'label' => 'Jumlah Pendapatan (Beban) Lain-Lain', 'val' => $jumlahPendapatanBebanLain],

            ['type' => 'section', 'id' => 'ikhtisar', 'label' => 'Ikhtisar Laba (Rugi) Bersih', 'total_val' => $labaBersih],
            ['type' => 'summary_line', 'sec' => 'ikhtisar', 'label' => 'Laba (Rugi) Usaha', 'val' => $labaOperasional],
            ['type' => 'summary_line', 'sec' => 'ikhtisar', 'label' => 'Pendapatan (Beban) Lain-lain', 'val' => $jumlahPendapatanBebanLain],
        ];
    @endphp

    <div class="space-y-5" x-data="{
        expanded: {},
        sectionsOpen: {
            penghasilan: true,
            hpp: true,
            beban_usaha: true,
            pendapatan_lain: true,
            beban_lain: true,
            ikhtisar: true
        },
        unfoldAll: false,
        toggleRow(key) {
            this.expanded[key] = !this.expanded[key];
        },
        toggleSection(secId) {
            this.sectionsOpen[secId] = !this.sectionsOpen[secId];
        },
        toggleAll() {
            this.unfoldAll = !this.unfoldAll;
            const keys = @js(array_keys($lineDetails));
            keys.forEach(k => { this.expanded[k] = this.unfoldAll; });
            if (this.unfoldAll) {
                Object.keys(this.sectionsOpen).forEach(s => { this.sectionsOpen[s] = true; });
            }
        }
    }">

        <!-- 1. Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Laporan Laba Rugi
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Ikhtisar penghasilan usaha, beban pokok, beban usaha, dan laba bersih periode berjalan.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('accounting.laporan.laba-rugi.cetak', ['periode' => $periode]) }}" target="_blank"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Laba Rugi</span>
                </a>
            </div>
        </div>

        @if(($unpostedSummary['total_pending_items'] ?? 0) > 0)
            <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="text-sm text-rose-900">
                    Terdapat <strong>{{ $unpostedSummary['total_pending_items'] }}</strong> transaksi periode {{ $periode }} yang belum diposting ke Jurnal Umum.
                </div>
                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    <a href="{{ route('accounting.iklan.hitung-penjualan') }}" class="px-3 py-1.5 bg-white border border-rose-300 text-rose-800 rounded-lg text-xs font-semibold hover:bg-rose-100/60 transition">Hitung Iklan</a>
                    <a href="{{ route('accounting.beban.verifikasi') }}" class="px-3 py-1.5 bg-white border border-rose-300 text-rose-800 rounded-lg text-xs font-semibold hover:bg-rose-100/60 transition">Verifikasi Beban</a>
                    <a href="{{ route('accounting.gl.jurnal', ['status' => 'draft']) }}" class="px-3 py-1.5 bg-white border border-rose-300 text-rose-800 rounded-lg text-xs font-semibold hover:bg-rose-100/60 transition">Cek Jurnal</a>
                </div>
            </div>
        @endif

        <!-- 2. Ringkasan KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 block">Penghasilan</span>
                <div class="text-xl sm:text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($pendapatanBersih, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 block">Laba Kotor</span>
                <div class="text-xl sm:text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($labaKotor, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 block">Beban Usaha</span>
                <div class="text-xl sm:text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($totalBebanOperasional, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 block">Laba (Rugi) Bersih</span>
                <div class="text-xl sm:text-2xl font-bold {{ $labaBersih < 0 ? 'text-rose-700' : 'text-kp-blue-700' }} mt-1 font-mono tabular-nums">Rp {{ number_format($labaBersih, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- 3. Filter Periode & Kontrol Tampilan -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.laporan.laba-rugi') }}" class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-52">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Periode</label>
                        <input type="month"
                               name="periode"
                               value="{{ $periode }}"
                               class="w-full h-10 px-3.5 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 transition shadow-2xs" />
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white font-bold text-sm rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                            Terapkan
                        </button>
                        <a href="{{ route('accounting.laporan.laba-rugi') }}" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center whitespace-nowrap">
                            Reset
                        </a>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button"
                            @click="toggleAll()"
                            class="h-10 px-3.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition cursor-pointer whitespace-nowrap">
                        <span x-text="unfoldAll ? 'Tutup Rincian' : 'Buka Rincian Akun'"></span>
                    </button>
                    <a href="{{ route('accounting.laporan.laba-rugi', ['periode' => $periode, 'hide_zero' => $hideZero ? 0 : 1]) }}"
                       class="h-10 px-3.5 {{ $hideZero ? 'bg-kp-blue-50 border-kp-blue-200 text-kp-blue-700' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }} border font-semibold text-xs sm:text-sm rounded-xl transition inline-flex items-center whitespace-nowrap">
                        {{ $hideZero ? 'Tampilkan Semua Pos' : 'Sembunyikan Saldo Nol' }}
                    </a>
                </div>
            </form>
        </div>

        <!-- 4. Laporan Laba Rugi 2 Kolom Berdampingan (Ringkas di Layar, Drill-Down COA) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <div class="text-sm font-bold text-slate-900">PT. Berkah Pikiran Rakyat &mdash; Kabar Priangan</div>
                    <div class="text-xs text-slate-500 mt-0.5">Laba Rugi Periode {{ $bulanLaporanLabel }} {{ $tahunLaporan }} (Dalam Rupiah)</div>
                </div>
                <span class="text-xs text-slate-500">Klik baris berpanah untuk melihat akun COA &amp; Buku Besar</span>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 divide-y xl:divide-y-0 xl:divide-x divide-slate-200">
                <!-- KIRI: OPERASIONAL UTAMA (PENGHASILAN, HPP, BEBAN USAHA) -->
                <div class="flex flex-col justify-between overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs">
                            <tr>
                                <th class="py-3 px-4">Operasional Utama</th>
                                <th class="py-3 px-4 text-right w-40">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($leftRows as $row)
                                @if($row['type'] === 'section')
                                    <tr class="bg-slate-50/90 hover:bg-slate-100/70 cursor-pointer transition"
                                        @click="toggleSection('{{ $row['id'] }}')">
                                        <td class="py-2.5 px-4 text-xs font-bold uppercase tracking-wider text-slate-900">
                                            <div class="flex items-center gap-1.5">
                                                <svg :class="sectionsOpen['{{ $row['id'] }}'] ? 'rotate-90 text-kp-blue-600' : 'text-slate-400'"
                                                     class="w-3.5 h-3.5 transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                                <span>{{ $row['label'] }}</span>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-4 text-right font-mono tabular-nums text-xs font-bold text-slate-700">
                                            <span x-show="!sectionsOpen['{{ $row['id'] }}']" x-cloak>{{ $fmtRp((float) $row['total_val']) }}</span>
                                        </td>
                                    </tr>
                                @elseif($row['type'] === 'group')
                                    <tr x-show="sectionsOpen['{{ $row['sec'] }}']" class="bg-white">
                                        <td colspan="2" class="py-2 px-4 text-sm font-semibold text-slate-800">
                                            {{ $row['label'] }}
                                        </td>
                                    </tr>
                                @elseif($row['type'] === 'subtotal')
                                    <tr x-show="sectionsOpen['{{ $row['sec'] }}']" class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                                        <td class="py-2.5 px-4">{{ $row['label'] }}</td>
                                        <td class="py-2.5 px-4 text-right font-mono tabular-nums">{{ $fmtRp((float) $row['val']) }}</td>
                                    </tr>
                                @elseif($row['type'] === 'major_subtotal')
                                    <tr class="bg-kp-blue-50/40 border-y border-kp-blue-200/80 font-bold text-slate-900">
                                        <td class="py-2.5 px-4">{{ $row['label'] }}</td>
                                        <td class="py-2.5 px-4 text-right font-mono tabular-nums text-kp-blue-800">{{ $fmtRp((float) $row['val']) }}</td>
                                    </tr>
                                @elseif($row['type'] === 'item')
                                    @php
                                        $details = $lineDetails[$row['key']] ?? [];
                                        $hasDetails = count($details) > 0;
                                        $isZero = abs((float) $row['val']) < 0.01;
                                    @endphp
                                    @if(!empty($row['only_nonzero']) && $isZero && !$hasDetails)
                                        @continue
                                    @endif
                                    @if($hideZero && $isZero && !$hasDetails)
                                        @continue
                                    @endif

                                    <tr x-show="sectionsOpen['{{ $row['sec'] }}']"
                                        class="hover:bg-slate-50/80 transition {{ $hasDetails ? 'cursor-pointer' : '' }}"
                                        @if($hasDetails) @click="toggleRow('{{ $row['key'] }}')" @endif>
                                        <td class="py-2 px-4 {{ ($row['indent'] ?? 0) > 0 ? 'pl-9 text-slate-600' : 'text-slate-800' }}">
                                            <div class="flex items-center gap-1.5">
                                                @if($hasDetails)
                                                    <svg :class="expanded['{{ $row['key'] }}'] ? 'rotate-90 text-kp-blue-600' : 'text-slate-400'"
                                                         class="w-3.5 h-3.5 transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                                    </svg>
                                                @else
                                                    <span class="w-3.5 inline-block shrink-0"></span>
                                                @endif
                                                <span>{{ $row['label'] }}</span>
                                            </div>
                                        </td>
                                        <td class="py-2 px-4 text-right font-mono tabular-nums {{ !$isZero ? 'font-medium text-slate-800' : 'text-slate-400' }}">
                                            {{ $fmtRp((float) $row['val']) }}
                                        </td>
                                    </tr>

                                    @if($hasDetails)
                                        @foreach($details as $det)
                                            <tr x-show="sectionsOpen['{{ $row['sec'] }}'] && expanded['{{ $row['key'] }}']" x-cloak class="bg-kp-blue-50/25">
                                                <td class="py-1.5 px-4 {{ ($row['indent'] ?? 0) > 0 ? 'pl-14' : 'pl-10' }} text-xs text-slate-600">
                                                    <a href="{{ route('accounting.gl.buku-besar', ['kode_perkiraan' => $det['kode']]) }}"
                                                       class="hover:text-kp-blue-700 hover:underline inline-flex items-center gap-2">
                                                        <span class="font-mono text-slate-500">{{ $det['kode'] }}</span>
                                                        @if(!empty($det['bidang']))
                                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">B{{ $det['bidang'] }}</span>
                                                        @endif
                                                        <span>{{ $det['nama'] }}</span>
                                                    </a>
                                                </td>
                                                <td class="py-1.5 px-4 text-right font-mono tabular-nums text-xs text-slate-600">
                                                    {{ $fmtRp((float) $det['amount']) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @endif
                            @endforeach
                        </tbody>
                    </table>

                    <div class="px-4 py-3.5 bg-kp-blue-50/80 border-t border-kp-blue-200 flex items-center justify-between">
                        <span class="font-bold uppercase tracking-wider text-slate-900 text-xs sm:text-sm">Laba (Rugi) Usaha</span>
                        <span class="font-mono tabular-nums font-bold text-kp-blue-700 text-base">Rp {{ number_format($labaOperasional, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- KANAN: PENDAPATAN & BEBAN LAIN-LAIN + LABA BERSIH -->
                <div class="flex flex-col justify-between overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs">
                            <tr>
                                <th class="py-3 px-4">Pos Lain-lain &amp; Laba Bersih</th>
                                <th class="py-3 px-4 text-right w-40">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($rightRows as $row)
                                @if($row['type'] === 'section')
                                    <tr class="bg-slate-50/90 hover:bg-slate-100/70 cursor-pointer transition"
                                        @click="toggleSection('{{ $row['id'] }}')">
                                        <td class="py-2.5 px-4 text-xs font-bold uppercase tracking-wider text-slate-900">
                                            <div class="flex items-center gap-1.5">
                                                <svg :class="sectionsOpen['{{ $row['id'] }}'] ? 'rotate-90 text-kp-blue-600' : 'text-slate-400'"
                                                     class="w-3.5 h-3.5 transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                                <span>{{ $row['label'] }}</span>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-4 text-right font-mono tabular-nums text-xs font-bold text-slate-700">
                                            <span x-show="!sectionsOpen['{{ $row['id'] }}']" x-cloak>{{ $fmtRp((float) $row['total_val']) }}</span>
                                        </td>
                                    </tr>
                                @elseif($row['type'] === 'subtotal')
                                    <tr x-show="sectionsOpen['{{ $row['sec'] }}']" class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                                        <td class="py-2.5 px-4">{{ $row['label'] }}</td>
                                        <td class="py-2.5 px-4 text-right font-mono tabular-nums">{{ $fmtRp((float) $row['val']) }}</td>
                                    </tr>
                                @elseif($row['type'] === 'major_subtotal')
                                    <tr class="bg-kp-blue-50/40 border-y border-kp-blue-200/80 font-bold text-slate-900">
                                        <td class="py-2.5 px-4">{{ $row['label'] }}</td>
                                        <td class="py-2.5 px-4 text-right font-mono tabular-nums text-kp-blue-800">{{ $fmtRp((float) $row['val']) }}</td>
                                    </tr>
                                @elseif($row['type'] === 'summary_line')
                                    <tr x-show="sectionsOpen['{{ $row['sec'] }}']" class="hover:bg-slate-50/80 transition">
                                        <td class="py-2 px-4 pl-7 text-slate-700 font-medium">{{ $row['label'] }}</td>
                                        <td class="py-2 px-4 text-right font-mono tabular-nums font-semibold {{ (float) $row['val'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">
                                            {{ $fmtRp((float) $row['val']) }}
                                        </td>
                                    </tr>
                                @elseif($row['type'] === 'item')
                                    @php
                                        $details = $lineDetails[$row['key']] ?? [];
                                        $hasDetails = count($details) > 0;
                                        $isZero = abs((float) $row['val']) < 0.01;
                                    @endphp
                                    @if(!empty($row['only_nonzero']) && $isZero && !$hasDetails)
                                        @continue
                                    @endif
                                    @if($hideZero && $isZero && !$hasDetails)
                                        @continue
                                    @endif

                                    <tr x-show="sectionsOpen['{{ $row['sec'] }}']"
                                        class="hover:bg-slate-50/80 transition {{ $hasDetails ? 'cursor-pointer' : '' }}"
                                        @if($hasDetails) @click="toggleRow('{{ $row['key'] }}')" @endif>
                                        <td class="py-2 px-4 text-slate-800">
                                            <div class="flex items-center gap-1.5">
                                                @if($hasDetails)
                                                    <svg :class="expanded['{{ $row['key'] }}'] ? 'rotate-90 text-kp-blue-600' : 'text-slate-400'"
                                                         class="w-3.5 h-3.5 transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                                    </svg>
                                                @else
                                                    <span class="w-3.5 inline-block shrink-0"></span>
                                                @endif
                                                <span>{{ $row['label'] }}</span>
                                            </div>
                                        </td>
                                        <td class="py-2 px-4 text-right font-mono tabular-nums {{ !$isZero ? 'font-medium text-slate-800' : 'text-slate-400' }}">
                                            {{ $fmtRp((float) $row['val']) }}
                                        </td>
                                    </tr>

                                    @if($hasDetails)
                                        @foreach($details as $det)
                                            <tr x-show="sectionsOpen['{{ $row['sec'] }}'] && expanded['{{ $row['key'] }}']" x-cloak class="bg-kp-blue-50/25">
                                                <td class="py-1.5 px-4 pl-10 text-xs text-slate-600">
                                                    <a href="{{ route('accounting.gl.buku-besar', ['kode_perkiraan' => $det['kode']]) }}"
                                                       class="hover:text-kp-blue-700 hover:underline inline-flex items-center gap-2">
                                                        <span class="font-mono text-slate-500">{{ $det['kode'] }}</span>
                                                        @if(!empty($det['bidang']))
                                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">B{{ $det['bidang'] }}</span>
                                                        @endif
                                                        <span>{{ $det['nama'] }}</span>
                                                    </a>
                                                </td>
                                                <td class="py-1.5 px-4 text-right font-mono tabular-nums text-xs text-slate-600">
                                                    {{ $fmtRp((float) $det['amount']) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @endif
                            @endforeach
                        </tbody>
                    </table>

                    <div class="px-4 py-3.5 {{ $labaBersih < 0 ? 'bg-rose-50 border-t border-rose-200' : 'bg-kp-blue-50/80 border-t border-kp-blue-200' }} flex items-center justify-between">
                        <span class="font-bold uppercase tracking-wider text-slate-900 text-xs sm:text-sm">Laba (Rugi) Bersih</span>
                        <span class="font-mono tabular-nums font-bold text-base {{ $labaBersih < 0 ? 'text-rose-700' : 'text-kp-blue-700' }}">
                            Rp {{ number_format($labaBersih, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
