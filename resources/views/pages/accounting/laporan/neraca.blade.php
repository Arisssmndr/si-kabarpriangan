<x-app-layout>
    @php
        $hideZero = request()->boolean('hide_zero', false);
        $fmtRp = fn (float $val, bool $isContra = false): string => abs($val) < 0.01
            ? '-'
            : ($isContra || $val < 0
                ? '(' . number_format(abs($val), 0, ',', '.') . ')'
                : number_format($val, 0, ',', '.'));

        $piutangUsahaGroupVal = (float) $piutangSirkulasi + (float) $piutangIklan;
        $akumGroupVal = (float) $akumKendaraan + (float) $akumKendaraanLeasing + (float) $akumPeralatan;

        $leftSections = [
            [
                'id' => 'aset_lancar',
                'title' => 'Aset Lancar',
                'total_label' => 'Jumlah Aset Lancar',
                'total_value' => $totalAsetLancar,
                'rows' => [
                    ['key' => 'kas', 'label' => 'Kas', 'val' => $kas, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'bank', 'label' => 'Bank', 'val' => $bank, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => '_grp_piutang', 'label' => 'Piutang Usaha', 'val' => $piutangUsahaGroupVal, 'indent' => 0, 'contra' => false, 'is_group' => true],
                    ['key' => 'piutang_sirkulasi', 'label' => 'Piutang Sirkulasi', 'val' => $piutangSirkulasi, 'indent' => 1, 'contra' => false, 'is_group' => false],
                    ['key' => 'piutang_iklan', 'label' => 'Piutang Iklan', 'val' => $piutangIklan, 'indent' => 1, 'contra' => false, 'is_group' => false],
                    ['key' => 'penyisihan_piutang', 'label' => 'Penyisihan Piutang Tak Tertagih', 'val' => $penyisihanPiutang, 'indent' => 0, 'contra' => true, 'is_group' => false],
                    ['key' => 'piutang_iklan_online', 'label' => 'Piutang Iklan Online PRMN', 'val' => $piutangIklanOnline, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'piutang_lain', 'label' => 'Piutang Lain-lain', 'val' => $piutangLain, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'beban_dimuka', 'label' => 'Beban Operasional Dimuka', 'val' => $bebanDimuka, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'pajak_dibayar_dimuka', 'label' => 'Pajak-pajak', 'val' => $pajakDibayarDimuka, 'indent' => 0, 'contra' => false, 'is_group' => false],
                ],
            ],
            [
                'id' => 'aset_tidak_lancar',
                'title' => 'Aset Tidak Lancar',
                'total_label' => 'Jumlah Aset Tidak Lancar',
                'total_value' => $totalAsetTidakLancar,
                'rows' => [
                    ['key' => 'tanah_bangunan', 'label' => 'Tanah dan Bangunan', 'val' => $tanahBangunan, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'kendaraan', 'label' => 'Kendaraan', 'val' => $kendaraan, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'peralatan_kantor', 'label' => 'Peralatan Kantor', 'val' => $peralatanKantor, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'kendaraan_leasing', 'label' => 'Kendaraan Leasing', 'val' => $kendaraanLeasing, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => '_grp_akum', 'label' => 'Akumulasi Penyusutan', 'val' => $akumGroupVal, 'indent' => 0, 'contra' => true, 'is_group' => true],
                    ['key' => 'akum_kendaraan', 'label' => 'Kendaraan', 'val' => $akumKendaraan, 'indent' => 1, 'contra' => true, 'is_group' => false],
                    ['key' => 'akum_kendaraan_leasing', 'label' => 'Kendaraan Bermotor - Sewa Pembiayaan', 'val' => $akumKendaraanLeasing, 'indent' => 1, 'contra' => true, 'is_group' => false],
                    ['key' => 'akum_peralatan', 'label' => 'Peralatan Kantor', 'val' => $akumPeralatan, 'indent' => 1, 'contra' => true, 'is_group' => false],
                    ['key' => 'aset_pajak_tangguhan', 'label' => 'Aset Pajak Tangguhan', 'val' => $asetPajakTangguhan, 'indent' => 0, 'contra' => false, 'is_group' => false],
                ],
            ],
        ];

        $rightSections = [
            [
                'id' => 'kewajiban_lancar',
                'title' => 'Kewajiban Lancar',
                'total_label' => 'Jumlah Kewajiban Lancar',
                'total_value' => $totalKewajibanLancar,
                'rows' => [
                    ['key' => 'hutang_usaha', 'label' => 'Hutang Usaha', 'val' => $hutangUsaha, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'hutang_konsumen', 'label' => 'Hutang Kepada Konsumen', 'val' => $hutangKonsumen, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'hutang_pajak', 'label' => 'Hutang Pajak', 'val' => $hutangPajak, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'kewajiban_lancar_lain', 'label' => 'Kewajiban Lancar Lainnya', 'val' => $kewajibanLancarLain, 'indent' => 0, 'contra' => false, 'is_group' => false],
                ],
            ],
            [
                'id' => 'kewajiban_tidak_lancar',
                'title' => 'Kewajiban Tidak Lancar',
                'total_label' => 'Jumlah Kewajiban Tidak Lancar',
                'total_value' => $totalKewajibanTidakLancar,
                'rows' => [
                    ['key' => 'hutang_afiliasi', 'label' => 'Hutang Usaha Afiliasi PRB', 'val' => $hutangAfiliasi, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'hutang_pembiayaan', 'label' => 'Hutang Pembiayaan', 'val' => $hutangPembiayaan, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'hutang_pasca_kerja', 'label' => 'Hutang Imbalan Pasca Kerja', 'val' => $hutangPascaKerja, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'hutang_tidak_lancar_lain', 'label' => 'Hutang Lain-lain', 'val' => $hutangTidakLancarLain, 'indent' => 0, 'contra' => false, 'is_group' => false],
                ],
            ],
            [
                'id' => 'ekuitas',
                'title' => 'Ekuitas',
                'total_label' => 'Jumlah Ekuitas',
                'total_value' => $totalEkuitas,
                'rows' => [
                    ['key' => 'modal_saham', 'label' => 'Modal Saham', 'val' => $modalSaham, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'laba_ditahan', 'label' => 'Laba (Rugi) Ditahan', 'val' => $labaDitahanMurni, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'laba_periode_sebelumnya', 'label' => 'Laba (Rugi) Periode Sebelumnya', 'val' => $labaPeriodeSebelumnya, 'indent' => 0, 'contra' => false, 'is_group' => false],
                    ['key' => 'laba_tahun_berjalan', 'label' => "Laba (Rugi) Jan - {$bulanLaporanLabel} {$tahunLaporan}", 'val' => $labaTahunBerjalan, 'indent' => 0, 'contra' => false, 'is_group' => false],
                ],
            ],
        ];
    @endphp

    <div class="space-y-5" x-data="{
        expanded: {},
        sectionsOpen: {
            aset_lancar: true,
            aset_tidak_lancar: true,
            kewajiban_lancar: true,
            kewajiban_tidak_lancar: true,
            ekuitas: true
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
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Laporan Neraca
                        </h1>
                        @if(isset($isSeimbang))
                            <span class="px-2 py-0.5 text-xs font-semibold rounded-md {{ $isSeimbang ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                {{ $isSeimbang ? 'Seimbang' : 'Selisih: Rp ' . number_format(abs($selisihNeraca ?? 0), 0, ',', '.') }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate">
                        Posisi aset, kewajiban, dan ekuitas perusahaan per akhir periode.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('accounting.laporan.neraca.cetak', ['periode' => $periode]) }}" target="_blank"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Neraca</span>
                </a>
            </div>
        </div>

        @if(($unpostedSummary['total_pending_items'] ?? 0) > 0)
            <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="text-sm text-rose-900">
                    Terdapat <strong>{{ $unpostedSummary['total_pending_items'] }}</strong> transaksi periode {{ $periode }} yang belum diposting ke Jurnal Umum.
                </div>
                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    <a href="{{ route('accounting.iklan.hitung-pembayaran') }}" class="px-3 py-1.5 bg-white border border-rose-300 text-rose-800 rounded-lg text-xs font-semibold hover:bg-rose-100/60 transition">Hitung Pembayaran</a>
                    <a href="{{ route('accounting.beban.verifikasi') }}" class="px-3 py-1.5 bg-white border border-rose-300 text-rose-800 rounded-lg text-xs font-semibold hover:bg-rose-100/60 transition">Verifikasi Beban</a>
                </div>
            </div>
        @endif

        <!-- 2. Ringkasan KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 block">Total Aset</span>
                <div class="text-xl sm:text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($totalAset, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 block">Aset Lancar</span>
                <div class="text-xl sm:text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($totalAsetLancar, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 block">Total Kewajiban</span>
                <div class="text-xl sm:text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">Rp {{ number_format($totalKewajiban, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 block">Total Ekuitas</span>
                <div class="text-xl sm:text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">Rp {{ number_format($totalEkuitas, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- 3. Filter Periode & Kontrol Tampilan -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('accounting.laporan.neraca') }}" class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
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
                        <a href="{{ route('accounting.laporan.neraca') }}" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition flex items-center justify-center whitespace-nowrap">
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
                    <a href="{{ route('accounting.laporan.neraca', ['periode' => $periode, 'hide_zero' => $hideZero ? 0 : 1]) }}"
                       class="h-10 px-3.5 {{ $hideZero ? 'bg-kp-blue-50 border-kp-blue-200 text-kp-blue-700' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }} border font-semibold text-xs sm:text-sm rounded-xl transition inline-flex items-center whitespace-nowrap">
                        {{ $hideZero ? 'Tampilkan Semua Pos' : 'Sembunyikan Saldo Nol' }}
                    </a>
                </div>
            </form>
        </div>

        <!-- 4. Laporan Neraca 2 Kolom Berdampingan (Ringkas di Layar, Drill-Down COA) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <div class="text-sm font-bold text-slate-900">PT. Berkah Pikiran Rakyat &mdash; Kabar Priangan</div>
                    <div class="text-xs text-slate-500 mt-0.5">Neraca per {{ $bulanLaporanLabel }} {{ $tahunLaporan }} (Dalam Rupiah)</div>
                </div>
                <span class="text-xs text-slate-500">Klik baris berpanah untuk melihat akun COA &amp; Buku Besar</span>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 divide-y xl:divide-y-0 xl:divide-x divide-slate-200">
                <!-- KIRI: ASET -->
                <div class="flex flex-col justify-between overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs">
                            <tr>
                                <th class="py-3 px-4">Aset</th>
                                <th class="py-3 px-4 text-right w-40">Saldo (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($leftSections as $sec)
                                <tr class="bg-slate-50/90 hover:bg-slate-100/70 cursor-pointer transition"
                                    @click="toggleSection('{{ $sec['id'] }}')">
                                    <td class="py-2.5 px-4 text-xs font-bold uppercase tracking-wider text-slate-900">
                                        <div class="flex items-center gap-1.5">
                                            <svg :class="sectionsOpen['{{ $sec['id'] }}'] ? 'rotate-90 text-kp-blue-600' : 'text-slate-400'"
                                                 class="w-3.5 h-3.5 transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                            </svg>
                                            <span>{{ $sec['title'] }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono tabular-nums text-xs font-bold text-slate-700">
                                        <span x-show="!sectionsOpen['{{ $sec['id'] }}']" x-cloak>{{ $fmtRp((float) $sec['total_value']) }}</span>
                                    </td>
                                </tr>
                                @foreach($sec['rows'] as $row)
                                    @php
                                        $details = $lineDetails[$row['key']] ?? [];
                                        $hasDetails = count($details) > 0;
                                        $isZero = abs((float) $row['val']) < 0.01;
                                    @endphp
                                    @if($hideZero && $isZero && !$hasDetails)
                                        @continue
                                    @endif

                                    @if($row['is_group'])
                                        <tr x-show="sectionsOpen['{{ $sec['id'] }}']" class="bg-white">
                                            <td class="py-2 px-4 text-sm font-semibold text-slate-800">
                                                {{ $row['label'] }}
                                            </td>
                                            <td class="py-2 px-4 text-right font-mono tabular-nums text-sm font-medium {{ $row['contra'] && abs((float) $row['val']) >= 0.01 ? 'text-rose-700' : 'text-slate-500' }}">
                                                {{ $fmtRp((float) $row['val'], $row['contra']) }}
                                            </td>
                                        </tr>
                                    @else
                                        <tr x-show="sectionsOpen['{{ $sec['id'] }}']"
                                            class="hover:bg-slate-50/80 transition {{ $hasDetails ? 'cursor-pointer' : '' }}"
                                            @if($hasDetails) @click="toggleRow('{{ $row['key'] }}')" @endif>
                                            <td class="py-2 px-4 {{ $row['indent'] > 0 ? 'pl-9 text-slate-600' : 'text-slate-800' }}">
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
                                            <td class="py-2 px-4 text-right font-mono tabular-nums {{ $row['contra'] && abs((float) $row['val']) >= 0.01 ? 'text-rose-700' : 'text-slate-800' }} {{ abs((float) $row['val']) >= 0.01 ? 'font-medium' : 'text-slate-400' }}">
                                                {{ $fmtRp((float) $row['val'], $row['contra']) }}
                                            </td>
                                        </tr>

                                        @if($hasDetails)
                                            @foreach($details as $det)
                                                <tr x-show="sectionsOpen['{{ $sec['id'] }}'] && expanded['{{ $row['key'] }}']" x-cloak class="bg-kp-blue-50/25">
                                                    <td class="py-1.5 px-4 {{ $row['indent'] > 0 ? 'pl-14' : 'pl-10' }} text-xs text-slate-600">
                                                        <a href="{{ route('accounting.gl.buku-besar', ['kode_perkiraan' => $det['kode']]) }}"
                                                           class="hover:text-kp-blue-700 hover:underline inline-flex items-center gap-2">
                                                            <span class="font-mono text-slate-500">{{ $det['kode'] }}</span>
                                                            <span>{{ $det['nama'] }}</span>
                                                        </a>
                                                    </td>
                                                    <td class="py-1.5 px-4 text-right font-mono tabular-nums text-xs text-slate-600">
                                                        {{ $fmtRp((float) $det['amount'], $row['contra']) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    @endif
                                @endforeach

                                <tr x-show="sectionsOpen['{{ $sec['id'] }}']" class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                                    <td class="py-2.5 px-4">{{ $sec['total_label'] }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono tabular-nums">{{ $fmtRp((float) $sec['total_value']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="px-4 py-3.5 bg-kp-blue-50/80 border-t border-kp-blue-200 flex items-center justify-between">
                        <span class="font-bold uppercase tracking-wider text-slate-900 text-xs sm:text-sm">Total Aset</span>
                        <span class="font-mono tabular-nums font-bold text-kp-blue-700 text-base">Rp {{ number_format($totalAset, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- KANAN: KEWAJIBAN DAN EKUITAS -->
                <div class="flex flex-col justify-between overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs">
                            <tr>
                                <th class="py-3 px-4">Kewajiban dan Ekuitas</th>
                                <th class="py-3 px-4 text-right w-40">Saldo (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($rightSections as $sec)
                                <tr class="bg-slate-50/90 hover:bg-slate-100/70 cursor-pointer transition"
                                    @click="toggleSection('{{ $sec['id'] }}')">
                                    <td class="py-2.5 px-4 text-xs font-bold uppercase tracking-wider text-slate-900">
                                        <div class="flex items-center gap-1.5">
                                            <svg :class="sectionsOpen['{{ $sec['id'] }}'] ? 'rotate-90 text-kp-blue-600' : 'text-slate-400'"
                                                 class="w-3.5 h-3.5 transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                            </svg>
                                            <span>{{ $sec['title'] }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono tabular-nums text-xs font-bold text-slate-700">
                                        <span x-show="!sectionsOpen['{{ $sec['id'] }}']" x-cloak>{{ $fmtRp((float) $sec['total_value']) }}</span>
                                    </td>
                                </tr>
                                @foreach($sec['rows'] as $row)
                                    @php
                                        $details = $lineDetails[$row['key']] ?? [];
                                        $hasDetails = count($details) > 0;
                                        $isZero = abs((float) $row['val']) < 0.01;
                                    @endphp
                                    @if($hideZero && $isZero && !$hasDetails)
                                        @continue
                                    @endif

                                    <tr x-show="sectionsOpen['{{ $sec['id'] }}']"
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
                                        <td class="py-2 px-4 text-right font-mono tabular-nums {{ abs((float) $row['val']) >= 0.01 ? 'font-medium text-slate-800' : 'text-slate-400' }}">
                                            {{ $fmtRp((float) $row['val']) }}
                                        </td>
                                    </tr>

                                    @if($hasDetails)
                                        @foreach($details as $det)
                                            <tr x-show="sectionsOpen['{{ $sec['id'] }}'] && expanded['{{ $row['key'] }}']" x-cloak class="bg-kp-blue-50/25">
                                                <td class="py-1.5 px-4 pl-10 text-xs text-slate-600">
                                                    <a href="{{ route('accounting.gl.buku-besar', ['kode_perkiraan' => $det['kode']]) }}"
                                                       class="hover:text-kp-blue-700 hover:underline inline-flex items-center gap-2">
                                                        <span class="font-mono text-slate-500">{{ $det['kode'] }}</span>
                                                        <span>{{ $det['nama'] }}</span>
                                                    </a>
                                                </td>
                                                <td class="py-1.5 px-4 text-right font-mono tabular-nums text-xs text-slate-600">
                                                    {{ $fmtRp((float) $det['amount']) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @endforeach

                                <tr x-show="sectionsOpen['{{ $sec['id'] }}']" class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                                    <td class="py-2.5 px-4">{{ $sec['total_label'] }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono tabular-nums">{{ $fmtRp((float) $sec['total_value']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="px-4 py-3.5 bg-kp-blue-50/80 border-t border-kp-blue-200 flex items-center justify-between">
                        <span class="font-bold uppercase tracking-wider text-slate-900 text-xs sm:text-sm">Total Kewajiban dan Ekuitas</span>
                        <span class="font-mono tabular-nums font-bold text-kp-blue-700 text-base">Rp {{ number_format($totalKewajiban + $totalEkuitas, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
