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
        class="space-y-6">

        @if(session('success'))
            <div class="bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-900 rounded-2xl p-4 shadow-2xs flex items-start gap-3">
                <svg class="w-5 h-5 text-kp-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">{{ session('success') }}</div>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-slate-50 border border-slate-200 text-slate-900 rounded-2xl p-4 shadow-2xs space-y-1">
                <div class="text-xs font-black uppercase tracking-wider text-slate-700">Mohon periksa isian:</div>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#0E527B] text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                            Pengajuan Awal RAB &mdash; {{ $user->role_label }}
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-kp-blue-50 text-[#0E527B] border border-kp-blue-200">
                            Sebelum Rapat Anggaran
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Isi usulan kebutuhan awal per akun perkiraan (COA) sebelum rapat penetapan RAB. Setelah rapat, Divisi Anggaran / Keuangan menetapkan RAB resmi sebelum realisasi dicairkan.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('pengajuan-anggaran.index') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition whitespace-nowrap">
                    ← Daftar Realisasi BP
                </a>
            </div>
        </div>

        <!-- Filter Periode & Bidang -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <form method="GET" action="{{ route('pengajuan-anggaran.rab-awal') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Periode Anggaran</label>
                    <input type="month" name="periode" value="{{ $periode }}"
                           class="h-10 text-xs font-mono font-bold rounded-xl border border-slate-300 px-3 bg-slate-50 text-slate-800">
                </div>

                @if(!$isSingleBidang)
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bidang / Unit</label>
                        <select name="kode_bagian" class="h-10 text-xs font-bold rounded-xl border border-slate-300 px-3 bg-white text-slate-800">
                            @foreach($allowedBidangs as $kode => $info)
                                <option value="{{ $kode }}" {{ (string) $selectedBidang === (string) $kode ? 'selected' : '' }}>
                                    {{ $info['nama_lengkap'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="kode_bagian" value="{{ $selectedBidang }}">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bidang Aktif</label>
                        <div class="h-10 flex items-center px-3.5 rounded-xl border border-kp-blue-200 bg-kp-blue-50 text-xs font-black text-[#0E527B]">
                            {{ $selectedMaster['nama_lengkap'] ?? $selectedBidang }}
                        </div>
                    </div>
                @endif

                <button type="submit" class="h-10 px-4 rounded-xl bg-[#0E527B] hover:bg-[#07334F] text-white text-xs font-bold transition cursor-pointer whitespace-nowrap">
                    Tampilkan Periode
                </button>
            </form>

            <div class="text-xs text-slate-500">
                Periode terpilih: <strong class="font-mono text-slate-900">{{ \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y') }}</strong>
            </div>
        </div>

        <!-- Ringkasan 4 Tahap Anggaran -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-kp-blue-200 rounded-2xl p-4 shadow-2xs bg-kp-blue-50">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E527B] block">1. Pengajuan Awal (Usulan)</span>
                <span class="text-xl font-black font-mono text-[#0E527B] mt-1 block" x-text="formatRupiah(totalPengajuanAwal)">
                    Rp {{ number_format($totalPengajuanAwal, 2, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-600 mt-1 block">Diisi langsung oleh bidang sebelum rapat</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">2. RAB Ditetapkan (Rapat)</span>
                <span class="text-xl font-black font-mono text-slate-900 mt-1 block">
                    Rp {{ number_format($totalRab, 2, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 mt-1 block">Plafon resmi setelah rapat anggaran</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">3. Realisasi Terpakai</span>
                <span class="text-xl font-black font-mono text-kp-blue-700 mt-1 block">
                    Rp {{ number_format($totalRealisasi, 2, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 mt-1 block">BP disetujui &amp; dicairkan Kasir</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">4. Sisa RAB Tersedia</span>
                <span class="text-xl font-black font-mono mt-1 block {{ $totalSisa >= 0 ? 'text-kp-blue-700' : 'text-slate-600' }}">
                    Rp {{ number_format($totalSisa, 2, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 mt-1 block">Selisih RAB dikurangi Realisasi</span>
            </div>
        </div>

        <!-- Form Input Massal Pengajuan Awal Per Perkiraan -->
        <form method="POST" action="{{ route('pengajuan-anggaran.rab-awal.store') }}" class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
            @csrf
            <input type="hidden" name="periode" value="{{ $periode }}">
            <input type="hidden" name="kode_bagian" value="{{ $selectedBidang }}">

            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">
                        Daftar Perkiraan COA &mdash; {{ $selectedMaster['nama_lengkap'] ?? $selectedBidang }}
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Masukkan nominal usulan awal tiap perkiraan lalu klik Simpan Pengajuan Awal RAB.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="copyFromCurrentRab()"
                            class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700 transition cursor-pointer whitespace-nowrap">
                        Isi Otomatis dari RAB Baseline
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white border border-slate-500 text-xs font-black shadow-xs transition cursor-pointer whitespace-nowrap">
                        Simpan Pengajuan Awal RAB
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-4">Kode Perkiraan</th>
                            <th class="py-3 px-4">Perkiraan (COA)</th>
                            <th class="py-3 px-4 text-right">Pengajuan Awal (Rp)</th>
                            <th class="py-3 px-4">Catatan Usulan Rapat</th>
                            <th class="py-3 px-4 text-right">Plafon RAB (Batas Maks)</th>
                            <th class="py-3 px-4 text-right">Realisasi</th>
                            <th class="py-3 px-4 text-right">Sisa Plafon (Bisa Diajukan)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($coaItems as $idx => $c)
                            <tr class="hover:bg-slate-50/70 transition align-middle">
                                <td class="py-3 px-4 font-mono font-bold text-slate-800 whitespace-nowrap">
                                    {{ $c['kode'] }}
                                    <input type="hidden" name="items[{{ $idx }}][kode_perkiraan]" value="{{ $c['kode'] }}">
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-900 min-w-[200px]">
                                    {{ $c['nama'] }}
                                </td>
                                <td class="py-2.5 px-4 text-right min-w-[175px]">
                                    <input type="number"
                                           name="items[{{ $idx }}][pengajuan_awal]"
                                           x-model.number="rows[{{ $idx }}].pengajuan_awal"
                                           min="0"
                                           step="1000"
                                           class="w-full h-9 text-right font-mono font-black text-xs rounded-xl border border-kp-blue-300 bg-kp-blue-50 px-3 text-[#0E527B] focus:ring-2 focus:ring-kp-blue-500 focus:border-kp-blue-500">
                                </td>
                                <td class="py-2.5 px-4 min-w-[190px]">
                                    <input type="text"
                                           name="items[{{ $idx }}][usulan_keterangan]"
                                           x-model="rows[{{ $idx }}].usulan_keterangan"
                                           placeholder="Alasan / rencana kegiatan..."
                                           class="w-full h-9 text-xs rounded-xl border border-slate-300 bg-white px-3 text-slate-700 focus:ring-2 focus:ring-kp-blue-500">
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    {{ $c['alokasi'] > 0 ? 'Rp ' . number_format($c['alokasi'], 2, ',', '.') : '-' }}
                                    @if(!empty($c['rab_ditetapkan']))
                                        <span class="block text-[10px] font-sans font-bold text-kp-blue-700">Ditetapkan Rapat</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-semibold text-kp-blue-700 whitespace-nowrap">
                                    {{ $c['realisasi'] > 0 ? 'Rp ' . number_format($c['realisasi'], 2, ',', '.') : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold whitespace-nowrap {{ $c['sisa'] >= 0 ? 'text-kp-blue-700' : 'text-slate-600' }}">
                                    {{ $c['alokasi'] > 0 ? 'Rp ' . number_format($c['sisa'], 2, ',', '.') : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-400">
                                    Belum ada daftar perkiraan COA untuk bidang ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 font-mono text-xs font-black">
                        <tr>
                            <td colspan="2" class="py-3.5 px-4 uppercase text-slate-800">
                                TOTAL BIDANG {{ $selectedBidang }}
                            </td>
                            <td class="py-3.5 px-4 text-right text-[#0E527B]" x-text="formatRupiah(totalPengajuanAwal)">
                                Rp {{ number_format($totalPengajuanAwal, 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4"></td>
                            <td class="py-3.5 px-4 text-right text-slate-900">
                                Rp {{ number_format($totalRab, 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right text-kp-blue-700">
                                Rp {{ number_format($totalRealisasi, 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right {{ $totalSisa >= 0 ? 'text-kp-blue-700' : 'text-slate-600' }}">
                                Rp {{ number_format($totalSisa, 2, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3 flex-wrap">
                <span class="text-[11px] text-slate-500">
                    Nilai <strong>Pengajuan Awal</strong> akan langsung tampil sebelum kolom <strong>RAB</strong> di modul Divisi Anggaran sebagai bahan pembahasan rapat.
                </span>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white border border-slate-500 text-xs font-black shadow-xs transition cursor-pointer whitespace-nowrap">
                    Simpan Pengajuan Awal RAB
                </button>
            </div>
        </form>

    </div>
</x-app-layout>
