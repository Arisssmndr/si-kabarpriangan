<x-app-layout>
    <div x-data="{
            rows: @js(collect($coaItems)->map(fn ($c) => [
                'kode' => $c['kode'],
                'nama' => $c['nama'],
                'pengajuan_awal' => (float) ($c['pengajuan_awal'] ?? 0),
                'usulan_keterangan' => $c['usulan_keterangan'] ?? '',
                'alokasi' => (float) ($c['alokasi'] ?? 0),
                'realisasi' => (float) ($c['realisasi'] ?? 0),
                'sisa' => (float) ($c['sisa'] ?? 0),
                'rab_ditetapkan' => (bool) ($c['rab_ditetapkan'] ?? false),
            ])->values()->all()),
            get totalPengajuanAwal() {
                return this.rows.reduce((sum, r) => sum + (Number(r.pengajuan_awal) || 0), 0);
            },
            formatRupiah(val) {
                const n = Number(val) || 0;
                return 'Rp ' + Math.round(n).toLocaleString('id-ID');
            },
            copyFromCurrentRab() {
                this.rows.forEach(r => {
                    if ((Number(r.pengajuan_awal) || 0) === 0 && (Number(r.alokasi) || 0) > 0) {
                        r.pengajuan_awal = r.alokasi;
                    }
                });
            }
        }"
        class="space-y-5">

        <!-- 1. Header Halaman (Palet 60-30-10 Selaras Transaksi Koran) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Pengajuan Awal RAB &mdash; {{ $user->role_label }}
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            Sebelum Rapat Anggaran
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-2xl">
                        Input usulan awal per akun perkiraan (COA) sebagai bahan pembahasan rapat penetapan RAB.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('pengajuan-anggaran.index') }}"
                   class="inline-flex items-center justify-center gap-1.5 h-10 px-3.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-2xs transition whitespace-nowrap">
                    ← Daftar Pengajuan
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 rounded-xl text-xs sm:text-sm font-semibold shadow-2xs">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl shadow-2xs space-y-1">
                <div class="text-xs font-bold uppercase tracking-wider text-rose-700">Mohon periksa isian:</div>
                <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 2. Filter Periode & Bidang (Satu Baris Rapi) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <form method="GET" action="{{ route('pengajuan-anggaran.rab-awal') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-3">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Periode Anggaran</label>
                    <input type="month" name="periode" value="{{ $periode }}"
                           class="w-full h-11 px-3.5 text-sm font-mono font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                </div>

                @if(!$isSingleBidang)
                    <div class="sm:col-span-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bidang / Unit</label>
                        <select name="kode_bagian" class="w-full h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                            @foreach($allowedBidangs as $kode => $info)
                                <option value="{{ $kode }}" {{ (string) $selectedBidang === (string) $kode ? 'selected' : '' }}>
                                    {{ $info['nama_lengkap'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="kode_bagian" value="{{ $selectedBidang }}">
                    <div class="sm:col-span-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bidang Aktif</label>
                        <div class="w-full h-11 flex items-center px-3.5 rounded-xl border border-kp-blue-200 bg-kp-blue-50 text-sm font-bold text-kp-blue-700">
                            {{ $selectedMaster['nama_lengkap'] ?? $selectedBidang }}
                        </div>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <button type="submit" class="w-full h-11 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-sm font-bold transition shadow-xs cursor-pointer whitespace-nowrap">
                        Tampilkan
                    </button>
                </div>

                <div class="sm:col-span-3 flex items-center sm:justify-end h-11 text-xs sm:text-sm text-slate-500 whitespace-nowrap">
                    Periode: <strong class="font-mono text-slate-900 ml-1.5">{{ \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y') }}</strong>
                </div>
            </form>
        </div>

        <!-- 3. Ringkasan 4 Tahap Anggaran (Strict 60-30-10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">1. Usulan Awal</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-kp-blue-700 mt-1 block" x-text="formatRupiah(totalPengajuanAwal)">
                    Rp {{ number_format($totalPengajuanAwal, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">Usulan unit sebelum rapat</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">2. RAB Ditetapkan</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1 block">
                    Rp {{ number_format($totalRab, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">Plafon resmi hasil rapat</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">3. Realisasi BP</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-kp-blue-700 mt-1 block">
                    Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">Disetujui &amp; dicairkan Kasir</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">4. Sisa RAB</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1 block">
                    Rp {{ number_format($totalSisa, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">Saldo plafon tersedia</span>
            </div>
        </div>

        <!-- 4. Tabel & Form Input Massal Pengajuan Awal (Header Sejajar, Tabel Selaras Transaksi Koran) -->
        <form method="POST" action="{{ route('pengajuan-anggaran.rab-awal.store') }}" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            @csrf
            <input type="hidden" name="periode" value="{{ $periode }}">
            <input type="hidden" name="kode_bagian" value="{{ $selectedBidang }}">

            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-900">
                        Daftar Perkiraan COA &mdash; {{ $selectedMaster['nama_lengkap'] ?? $selectedBidang }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Masukkan usulan nominal tiap perkiraan lalu simpan sebelum rapat anggaran.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0 flex-wrap sm:flex-nowrap">
                    <button type="button" @click="copyFromCurrentRab()"
                            class="inline-flex items-center justify-center h-10 px-3.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs sm:text-sm font-semibold text-slate-700 transition shadow-2xs cursor-pointer whitespace-nowrap">
                        Salin RAB Baseline
                    </button>
                    <button type="submit"
                            class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                        Simpan Usulan RAB
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5">Kode Perkiraan</th>
                            <th class="py-3 px-3.5">Perkiraan (COA)</th>
                            <th class="py-3 px-3.5 text-right">Pengajuan Awal</th>
                            <th class="py-3 px-3.5">Catatan Usulan</th>
                            <th class="py-3 px-3.5 text-right">RAB (Rapat)</th>
                            <th class="py-3 px-3.5 text-right">Realisasi</th>
                            <th class="py-3 px-3.5 text-right">Sisa RAB</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($coaItems as $idx => $c)
                            <tr class="hover:bg-slate-50/80 transition align-middle">
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    {{ $c['kode'] }}
                                    <input type="hidden" name="items[{{ $idx }}][kode_perkiraan]" value="{{ $c['kode'] }}">
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900">
                                    {{ $c['nama'] }}
                                </td>
                                <td class="py-2.5 px-3.5 text-right">
                                    <input type="number"
                                           name="items[{{ $idx }}][pengajuan_awal]"
                                           x-model.number="rows[{{ $idx }}].pengajuan_awal"
                                           min="0"
                                           step="1000"
                                           class="w-40 h-10 text-right font-mono tabular-nums font-bold text-sm rounded-xl border border-slate-300 bg-white px-3 text-kp-blue-700 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                </td>
                                <td class="py-2.5 px-3.5">
                                    <input type="text"
                                           name="items[{{ $idx }}][usulan_keterangan]"
                                           x-model="rows[{{ $idx }}].usulan_keterangan"
                                           placeholder="Keterangan / rencana kegiatan..."
                                           class="w-56 h-10 text-sm rounded-xl border border-slate-300 bg-white px-3 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-semibold text-slate-900">
                                    {{ $c['alokasi'] > 0 ? 'Rp ' . number_format($c['alokasi'], 0, ',', '.') : '-' }}
                                    @if(!empty($c['rab_ditetapkan']))
                                        <span class="block text-xs font-sans font-semibold text-kp-blue-700">Ditetapkan Rapat</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-semibold text-kp-blue-700">
                                    {{ $c['realisasi'] > 0 ? 'Rp ' . number_format($c['realisasi'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-semibold text-slate-900">
                                    {{ $c['alokasi'] > 0 ? 'Rp ' . number_format($c['sisa'], 0, ',', '.') : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-500">
                                    Belum ada daftar perkiraan COA untuk bidang ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-200 font-mono tabular-nums text-sm font-bold">
                        <tr>
                            <td colspan="2" class="py-3.5 px-3.5 uppercase text-slate-900 font-sans">
                                TOTAL BIDANG {{ $selectedBidang }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-kp-blue-700" x-text="formatRupiah(totalPengajuanAwal)">
                                Rp {{ number_format($totalPengajuanAwal, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5"></td>
                            <td class="py-3.5 px-3.5 text-right text-slate-900">
                                Rp {{ number_format($totalRab, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-kp-blue-700">
                                Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3.5 text-right text-slate-900">
                                Rp {{ number_format($totalSisa, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3 flex-wrap">
                <span class="text-xs text-slate-600">
                    Nilai <strong>Pengajuan Awal</strong> langsung tampil sebelum kolom RAB pada modul Divisi Anggaran.
                </span>
                <button type="submit"
                        class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                    Simpan Usulan RAB
                </button>
            </div>
        </form>

    </div>
</x-app-layout>
