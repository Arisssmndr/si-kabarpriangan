<x-app-layout>
    <div x-data="{
        createModal: false,
        lpjModal: false,
        lpjAction: '',
        lpjNo: '',
        lpjPenerima: '',
        lpjNominalAwal: 0,
        lpjNominalReal: 0,
        openLpj(id, no, penerima, nominal) {
            this.lpjAction = '{{ url('keuangan/anggaran/entry/dp-kasbon') }}/' + id + '/selesai';
            this.lpjNo = no;
            this.lpjPenerima = penerima;
            this.lpjNominalAwal = Number(nominal || 0);
            this.lpjNominalReal = Number(nominal || 0);
            this.lpjModal = true;
        }
    }" class="space-y-5">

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
                            DP Kasbon (Uang Muka &amp; Panjar Operasional)
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            Menu Entry DOS
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Pencatatan dan pengawasan uang muka/panjar kas sementara divisi sebelum dipertanggungjawabkan menjadi BP definitif.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <button type="button" @click="createModal = true"
                        class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                    <span>+ Daftarkan Kasbon Baru</span>
                </button>
            </div>
        </div>

        <!-- 2. 3 Stat Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Kasbon Aktif (Belum LPJ)</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-amber-700">
                    Rp {{ number_format($totalKasbonAktif, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">{{ $jumlahAktif }} transaksi belum diselesaikan</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Kasbon Telah Selesai (Di-LPJ-kan)</span>
                <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-kp-blue-700">
                    Rp {{ number_format($totalKasbonSelesai, 0, ',', '.') }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">Telah dipertanggungjawabkan resmi</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Format Penomoran Kasbon DOS</span>
                <div class="mt-1 text-xl font-bold font-mono tabular-nums text-slate-900">
                    {{ $suggestedNoKb }}
                </div>
                <span class="mt-1 text-xs text-slate-500 block">Format KB-YYYYMM-XXXX</span>
            </div>
        </div>

        <!-- 3. Filter & Search -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('keuangan.anggaran.entry.dp-kasbon', ['status' => 'semua']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs sm:text-sm transition {{ $filterStatus === 'semua' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold' }}">
                    Semua
                </a>
                <a href="{{ route('keuangan.anggaran.entry.dp-kasbon', ['status' => 'aktif']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs sm:text-sm transition {{ $filterStatus === 'aktif' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold' }}">
                    Kasbon Aktif
                </a>
                <a href="{{ route('keuangan.anggaran.entry.dp-kasbon', ['status' => 'selesai']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs sm:text-sm transition {{ $filterStatus === 'selesai' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold' }}">
                    Selesai
                </a>
            </div>

            <form method="GET" action="{{ route('keuangan.anggaran.entry.dp-kasbon') }}" class="flex items-center gap-2 w-full sm:w-auto">
                <input type="hidden" name="status" value="{{ $filterStatus }}">
                <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama pemohon, keperluan..."
                       class="w-full sm:w-64 h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                <button type="submit" class="h-11 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold rounded-xl transition shadow-xs cursor-pointer">
                    Cari
                </button>
            </form>
        </div>

        <!-- 4. Tabel Data Kasbon -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="py-3 px-3.5 w-40">No. Kasbon</th>
                            <th class="py-3 px-3.5 w-32">Tanggal</th>
                            <th class="py-3 px-3.5 w-52">Penerima &amp; Divisi</th>
                            <th class="py-3 px-3.5 min-w-[240px]">Keperluan Uang Muka</th>
                            <th class="py-3 px-3.5 w-40 text-right">Nominal (Rp)</th>
                            <th class="py-3 px-3.5 w-32 text-center">Jatuh Tempo</th>
                            <th class="py-3 px-3.5 w-28 text-center">Status</th>
                            <th class="py-3 px-3.5 w-32 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                        @forelse($kasbonList as $kb)
                            <tr class="hover:bg-slate-50/80 transition align-middle">
                                <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700">
                                    {{ $kb->no_kasbon }}
                                </td>
                                <td class="py-3.5 px-3.5 font-mono text-slate-600">
                                    {{ $kb->tanggal_kasbon->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-3.5">
                                    <div class="font-bold text-slate-900">{{ $kb->penerima }}</div>
                                    <div class="text-xs text-slate-500 font-medium">Divisi {{ $kb->divisi }} (Bag. {{ $kb->kode_bagian }})</div>
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-normal max-w-xs">
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        {{ $kb->keperluan }}
                                    </p>
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono tabular-nums font-bold text-slate-900">
                                    Rp {{ number_format($kb->nominal, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center font-mono text-slate-600">
                                    {{ $kb->tgl_jatuh_tempo ? $kb->tgl_jatuh_tempo->format('d/m/Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($kb->status === 'aktif')
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Selesai
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center">
                                    @if($kb->status === 'aktif')
                                        <button type="button"
                                                @click="openLpj({{ $kb->id }}, '{{ $kb->no_kasbon }}', {{ json_encode($kb->penerima) }}, {{ (float) $kb->nominal }})"
                                                class="px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs shadow-2xs transition cursor-pointer">
                                            Selesaikan / LPJ
                                        </button>
                                    @else
                                        <span class="text-kp-blue-700 font-semibold text-xs sm:text-sm">
                                            LPJ: Rp {{ number_format((float) ($kb->nominal_lpj ?? $kb->nominal), 0, ',', '.') }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    Tidak ada data kasbon yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM REGISTRASI KASBON BARU -->
        <div x-cloak x-show="createModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="createModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
                     @click="createModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="createModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">

                    <form action="{{ route('keuangan.anggaran.entry.dp-kasbon.store') }}" method="POST">
                        @csrf
                        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Registrasi DP Kasbon Operasional Baru
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">Sistem DOS ANGGARAN.EXE</p>
                            </div>
                            <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                        </div>

                        <div class="p-5 space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Kasbon <span class="text-rose-500">*</span></label>
                                    <input type="text" name="no_kasbon" value="{{ $suggestedNoKb }}" required
                                           class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 bg-slate-100 text-slate-900">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Kasbon <span class="text-rose-500">*</span></label>
                                    <input type="date" name="tanggal_kasbon" value="{{ date('Y-m-d') }}" required
                                           class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bidang / Divisi <span class="text-rose-500">*</span></label>
                                    <select name="divisi" required class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                        <option value="iklan">01 - Iklan</option>
                                        <option value="sirkulasi">02 - Sirkulasi</option>
                                        <option value="sekum" selected>03 - Sekum &amp; SDM</option>
                                        <option value="akuntansi">04 - Akuntansi</option>
                                        <option value="keuangan">05 - Keuangan</option>
                                        <option value="redaksi">06 - Redaksi</option>
                                        <option value="management_fee">07 - Pimpinan</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Penerima <span class="text-rose-500">*</span></label>
                                    <input type="text" name="penerima" required placeholder="Nama staf pemegang uang muka..."
                                           class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nominal Panjar (Rp) <span class="text-rose-500">*</span></label>
                                    <input type="number" name="nominal" min="1000" step="50000" required placeholder="Contoh: 1500000"
                                           class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Batas Waktu LPJ</label>
                                    <input type="date" name="tgl_jatuh_tempo" value="{{ date('Y-m-d', strtotime('+7 days')) }}"
                                           class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Rincian Keperluan <span class="text-rose-500">*</span></label>
                                <textarea name="keperluan" rows="3" required placeholder="Jelaskan penggunaan panjar kasbon sementara ini..."
                                          class="w-full text-sm rounded-xl border border-slate-300 p-3.5 text-slate-900 leading-relaxed focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600"></textarea>
                            </div>
                        </div>

                        <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                            <button type="button" @click="createModal = false" class="h-10 px-4 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold transition shadow-xs cursor-pointer">
                                Daftarkan Kasbon
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL LPJ PENYELESAIAN KASBON KE BEBAN GL -->
        <div x-cloak x-show="lpjModal" class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true" role="dialog">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="lpjModal = false"></div>
                <div class="relative bg-white rounded-xl max-w-lg w-full border border-slate-200 shadow-xl overflow-hidden">
                    <form :action="lpjAction" method="POST">
                        @csrf
                        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">LPJ Pertanggungjawaban Kasbon</h3>
                                <p class="text-xs text-slate-500 mt-0.5"><span class="font-mono font-bold" x-text="lpjNo"></span> &bull; <span x-text="lpjPenerima"></span></p>
                            </div>
                            <button type="button" @click="lpjModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                        </div>
                        <div class="p-5 space-y-4">
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-600">Panjar Diberikan:</span>
                                <span class="font-mono font-bold text-slate-900" x-text="'Rp ' + lpjNominalAwal.toLocaleString('id-ID')"></span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal LPJ</label>
                                    <input type="date" name="tanggal_lpj" value="{{ date('Y-m-d') }}" required
                                           class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Realisasi Beban LPJ (Rp)</label>
                                    <input type="number" name="nominal_lpj" min="0" step="1" x-model.number="lpjNominalReal" required
                                           class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 text-slate-900">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Akun Beban GL (Reklasifikasi dari Uang Muka)</label>
                                <select name="kode_perkiraan_beban" class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900">
                                    <option value="">-- Otomatis Pos Beban Bidang --</option>
                                    @foreach($daftarAkunBeban ?? [] as $akBeban)
                                        <option value="{{ $akBeban->kode_perkiraan }}">{{ $akBeban->kode_perkiraan }} - {{ $akBeban->nama_perkiraan }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="p-3 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-xs text-kp-blue-800">
                                Sistem akan menjurnal beban LPJ ke GL, menutup Uang Muka Kasbon, serta otomatis mencatat pengembalian/reimburse selisih kas.
                            </div>
                        </div>
                        <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
                            <button type="button" @click="lpjModal = false" class="h-10 px-4 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 bg-white cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold shadow-xs cursor-pointer">Posting LPJ &amp; Selesaikan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
