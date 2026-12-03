<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Tutup Anggaran (Closing Anggaran Bulanan)
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            Menu Entry DOS
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Penguncian pembukuan anggaran, rekonsiliasi total pengajuan vs realisasi pencairan kasir, dan penutupan saldo sisa.
                    </p>
                </div>
            </div>

            <form method="GET" action="{{ route('keuangan.anggaran.entry.tutup-anggaran') }}" class="flex items-center gap-2 shrink-0">
                <label class="text-sm font-semibold text-slate-700">Periode:</label>
                <input type="month" name="periode" value="{{ $periode }}"
                       class="h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                <button type="submit" class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold rounded-xl transition shadow-xs cursor-pointer">
                    Cek
                </button>
            </form>
        </div>

        <!-- 2. Status Card Periode -->
        @if($isClosed)
            <div class="bg-kp-blue-50 border border-kp-blue-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-2xs">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-kp-blue-600 text-white flex items-center justify-center shrink-0 font-bold text-base">
                        ✓
                    </div>
                    <div>
                        <div class="text-sm font-bold text-slate-900">
                            Periode {{ \Carbon\Carbon::parse($periode)->translatedFormat('F Y') }} Telah Resmi Ditutup (Closed)
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                            Ditutup pada tanggal <strong class="font-mono text-slate-900">{{ $isClosed->tanggal_tutup->format('d/m/Y') }}</strong> oleh <strong class="text-slate-900">{{ $isClosed->closedBy->name ?? 'Staf Anggaran' }}</strong>. Catatan: "{{ $isClosed->catatan ?? '-' }}"
                        </p>
                    </div>
                </div>
                <span class="inline-flex items-center px-3 py-1 bg-kp-blue-600 text-white text-xs font-bold rounded-lg shadow-xs shrink-0">
                    STATUS: LOCKED
                </span>
            </div>
        @else
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-2xs">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 font-bold text-base">
                        !
                    </div>
                    <div>
                        <div class="text-sm font-bold text-amber-900">
                            Periode {{ \Carbon\Carbon::parse($periode)->translatedFormat('F Y') }} Masih Berjalan (Open / Draft)
                        </div>
                        <p class="text-xs sm:text-sm text-amber-800 mt-0.5">
                            Periksa total akumulasi realisasi kasir sebelum melakukan penutupan buku anggaran resmi.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- 3. 4 Stat Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Plafon Anggaran</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-slate-900">
                    Rp {{ number_format($totalPlafonRAB, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">Plafon RAB teralokasi</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total BP Disetujui (ACC)</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-kp-blue-700">
                    Rp {{ number_format($totalAcc, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">Usulan yang disetujui pimpinan</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Cair Kasir (BKK)</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-kp-blue-700">
                    Rp {{ number_format($totalCair, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">Uang fisik brankas yang telah keluar</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sisa Plafon Anggaran</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums {{ $sisaAnggaran >= 0 ? 'text-slate-900' : 'text-rose-600' }}">
                    Rp {{ number_format($sisaAnggaran, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">Efisiensi / anggaran tidak terpakai</span>
            </div>
        </div>

        <!-- 4. Form Konfirmasi Tutup Anggaran -->
        @if(!$isClosed)
            <div class="bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-xs">
                <h2 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-200">
                    Konfirmasi Penutupan Buku Anggaran Periode {{ \Carbon\Carbon::parse($periode)->translatedFormat('F Y') }}
                </h2>

                <form action="{{ route('keuangan.anggaran.entry.tutup-anggaran.proses') }}" method="POST" class="mt-4 space-y-4" onsubmit="return confirm('Apakah Anda yakin ingin MENUTUP & MENGUNCI periode anggaran ini? Setelah ditutup data akan diarsipkan.');">
                    @csrf
                    <input type="hidden" name="periode" value="{{ $periode }}">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Berita Acara Tutup Anggaran</label>
                        <textarea name="catatan" rows="3" placeholder="Masukkan catatan penutupan buku anggaran bulanan, ringkasan sisa anggaran, dll..."
                                  class="w-full text-sm rounded-xl border border-slate-300 p-3.5 bg-white text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 leading-relaxed shadow-2xs"></textarea>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                        <div class="text-xs text-slate-500">
                            Penguncian anggaran akan mengabadikan rekapitulasi realisasi BP untuk pelaporan ke pimpinan.
                        </div>
                        <button type="submit" class="h-10 px-5 bg-slate-800 hover:bg-slate-900 text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer shrink-0">
                            Tutup Anggaran Periode Ini
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- 5. Tabel Riwayat Closing Periode Lampau -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Tutup Anggaran (Arsip Closing Periode)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar periode anggaran yang telah berhasil dikunci dan ditutup</p>
                </div>
            </div>

            <div class="overflow-x-auto min-h-[240px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 w-32">Periode</th>
                            <th class="py-3 px-3.5 w-36">Tanggal Tutup</th>
                            <th class="py-3 px-3.5 text-right">Plafon RAB</th>
                            <th class="py-3 px-3.5 text-right">Total ACC (BP)</th>
                            <th class="py-3 px-3.5 text-right">Dicairkan Kasir</th>
                            <th class="py-3 px-3.5 text-right">Sisa Anggaran</th>
                            <th class="py-3 px-3.5">Ditutup Oleh</th>
                            <th class="py-3 px-3.5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($riwayatClosing as $row)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    {{ $row->periode }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $row->tanggal_tutup->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-700">
                                    Rp {{ number_format($row->total_plafon, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                    Rp {{ number_format($row->total_bp_acc, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-kp-blue-700">
                                    Rp {{ number_format($row->total_cair_kasir, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums text-slate-900 font-semibold">
                                    Rp {{ number_format($row->sisa_anggaran, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 font-medium text-slate-900">
                                    {{ $row->closedBy->name ?? 'Staf' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                        Closed
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    Belum ada arsip penutupan anggaran periode lampau.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
