<x-app-layout>
    <div class="space-y-6" 
         @open-cetak-modal.window="showCetakModal = true"
         x-data="{ 
        activeTab: 'bs',
        showCetakModal: false,
        showSelesaiModal: false,
        showAccModal: false,
        showTolakModal: false,
        selesaiTarget: { id: null, no: '', nominal: 0, realisasi: 0, no_bkkc: '{{ $nextNoBkkc ?? '' }}', tipe: 'selesai_bkkc', penerima: '' },
        accTarget: { id: null, no: '', nominal: 0, penerima: '', keperluan: '' },
        tolakTarget: { id: null, no: '', nominal: 0, penerima: '' },
        bkkcForm: {
            kasbonId: '',
            namaPenerima: '',
            keperluan: '',
            nominalBs: 0,
            nominalRealisasi: 0,
            noBkkcRef: '{{ $nextNoBkkc ?? '' }}',
            kodeBagian: '03'
        },
        form: {
            namaPenerima: '',
            keperluan: '',
            nominal: '',
            statusAcc: 'langsung',
            approvedBy: 'Ibu Eli Yulianti (Asisten Manajer Keuangan)',
            keterangan: ''
        },
        selectBsForBkkc(event) {
            const opt = event.target.selectedOptions[0];
            if (opt && opt.value) {
                this.bkkcForm.namaPenerima = opt.dataset.penerima || '';
                this.bkkcForm.keperluan = opt.dataset.keperluan || '';
                this.bkkcForm.nominalBs = parseFloat(opt.dataset.nominal || 0);
                this.bkkcForm.nominalRealisasi = parseFloat(opt.dataset.nominal || 0);
            } else {
                this.bkkcForm.nominalBs = 0;
            }
        }
    }">

        <!-- Konten Halaman Kasir (Disembunyikan saat modal cetak aktif) -->
        <div class="space-y-6" :class="{ 'print:hidden': showCetakModal }">

            <!-- Flash Message Alert -->
            @if(session('success'))
                <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 flex items-center justify-between shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" @click="$el.parentElement.remove()" class="text-slate-400 hover:text-slate-700 text-sm font-bold">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-rose-700 flex items-center justify-between shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" @click="$el.parentElement.remove()" class="text-slate-400 hover:text-slate-700 text-sm font-bold">&times;</button>
                </div>
            @endif

            <!-- 1. Header Standar Divisi Iklan -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <div class="flex items-center gap-4">
                    <img src="{{ asset('kabarpriangan.png') }}" alt="Logo Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                    <div>
                        <div class="flex items-center gap-2">
                            <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">
                                Kasbon & Uang Muka Meja Kasir
                            </h1>
                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-md bg-sky-50 text-[#0E527B] border border-sky-200">
                                Kasbon Kasir
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Pencatatan uang muka untuk pengeluaran mendesak tanpa BP anggaran. Wajib otorisasi Keuangan dan memotong posisi kas fisik laci kasir.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    @if(session('cetak_kasbon'))
                        <button type="button" @click="showCetakModal = true" class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-xl transition shadow-xs flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Cetak Slip Terakhir</span>
                        </button>
                    @endif
                    <a href="{{ route('kasir.laporan.posisi-kas') }}" class="h-10 px-4 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs rounded-xl border border-slate-300 transition shadow-xs flex items-center gap-2">
                        <svg class="w-4 h-4 text-kp-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Rekonsiliasi Kas Fisik</span>
                    </a>
                </div>
            </div>

            <!-- 2. KPI Cards Standar Divisi Iklan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Kasbon Gantung Aktif</span>
                    <p class="mt-2 text-2xl font-bold font-mono text-slate-900">
                        Rp {{ number_format($totalKasbonGantung, 0, ',', '.') }}
                    </p>
                    <span class="mt-1 text-[11px] text-slate-400 block">{{ $countKasbonGantung }} Slip Aktif • Pengurang kas fisik</span>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Menunggu ACC Keuangan</span>
                    <p class="mt-2 text-2xl font-bold font-mono text-slate-900">
                        Rp {{ number_format($totalMenungguAcc, 0, ',', '.') }}
                    </p>
                    <span class="mt-1 text-[11px] text-slate-400 block">{{ $countMenungguAcc }} Pengajuan menunggu otorisasi</span>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Estimasi Kas Fisik Laci</span>
                    <p class="mt-2 text-2xl font-bold font-mono text-kp-blue-700">
                        Rp {{ number_format($saldoFisikLaci, 0, ',', '.') }}
                    </p>
                    <span class="mt-1 text-[11px] text-slate-400 block truncate" title="Saldo Sistem (Rp {{ number_format($saldoTeoritisShift, 0, ',', '.') }}) - Kasbon">
                        Sistem (Rp {{ number_format($saldoTeoritisShift, 0, ',', '.') }}) - Kasbon
                    </span>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Kasbon Bulan Ini</span>
                    <p class="mt-2 text-2xl font-bold font-mono text-slate-900">
                        Rp {{ number_format($totalKasbonBulanIni, 0, ',', '.') }}
                    </p>
                    <span class="mt-1 text-[11px] text-slate-400 block">Akumulasi pengeluaran uang muka</span>
                </div>
            </div>

            <!-- 3. Navigasi Tab Kas Kecil -->
            <div class="bg-white rounded-xl border border-slate-200 p-2 shadow-xs flex flex-wrap items-center gap-2">
                <button type="button" @click="activeTab = 'bs'"
                        class="px-4 py-2 rounded-xl text-xs font-semibold transition flex items-center gap-2 cursor-pointer"
                        :class="activeTab === 'bs' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :class="activeTab === 'bs' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">SOP 5A</span>
                    <span>1. Bon Sementara (BS / Kasbon)</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px]" :class="activeTab === 'bs' ? 'bg-white text-kp-blue-700 font-bold' : 'bg-slate-100 text-slate-700'">{{ $countKasbonGantung }} Aktif</span>
                </button>
                <button type="button" @click="activeTab = 'bkkc'"
                        class="px-4 py-2 rounded-xl text-xs font-semibold transition flex items-center gap-2 cursor-pointer"
                        :class="activeTab === 'bkkc' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :class="activeTab === 'bkkc' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">SOP 5B</span>
                    <span>2. Penyelesaian Kasbon & Penggantian Biaya (BKKC)</span>
                </button>
                <button type="button" @click="activeTab = 'lkk'"
                        class="px-4 py-2 rounded-xl text-xs font-semibold transition flex items-center gap-2 cursor-pointer"
                        :class="activeTab === 'lkk' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :class="activeTab === 'lkk' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">SOP 5C</span>
                    <span>3. Pengisian Kembali Kas Kecil (LKK & KI-09)</span>
                    @if(($bkkcSiapLkk ?? collect())->count() > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px]" :class="activeTab === 'lkk' ? 'bg-white text-kp-blue-700 font-bold' : 'bg-sky-100 text-[#0E527B]'">{{ $bkkcSiapLkk->count() }} Siap</span>
                    @endif
                </button>
            </div>

            <!-- TAB 1: BON SEMENTARA (BS / KASBON) & MONITORING -->
            <div x-show="activeTab === 'bs'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- Sisi Kiri: Form Pengeluaran Kasbon -->
                <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-xs sticky top-4">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                            Form Bon Sementara (BS / Kasbon)
                        </h2>
                        <span class="px-2 py-0.5 text-[10px] font-mono font-bold text-kp-blue-700 bg-sky-50 rounded border border-sky-200">
                            {{ $nextNoBs ?? 'KB-BARU' }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('kasir.pengeluaran.kasbon.store') }}" class="space-y-4 text-xs">
                        @csrf

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Penerima Uang Muka</label>
                            <input type="text" name="nama_penerima" x-model="form.namaPenerima" required placeholder="Contoh: Bu Sofi / Pak Yana" 
                                   class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Keperluan Pengeluaran Kas Kecil</label>
                            <input type="text" name="keperluan" x-model="form.keperluan" required placeholder="Contoh: Beli konsumsi redaksi / air galon kantor" 
                                   class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Bon Sementara (BS)</label>
                            <input type="number" name="nominal" x-model="form.nominal" required min="1000" step="500" placeholder="0" 
                                   class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl font-mono font-bold text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Persetujuan ACC</label>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition"
                                       :class="form.statusAcc === 'langsung' ? 'bg-sky-50 border-kp-blue-600 text-[#0E527B] font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                                    <input type="radio" name="status_acc" value="langsung" x-model="form.statusAcc" class="text-kp-blue-600 focus:ring-kp-blue-600">
                                    <span class="text-[11px]">Sudah ACC (Keluar Fisik)</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition"
                                       :class="form.statusAcc === 'menunggu' ? 'bg-slate-100 border-slate-300 text-slate-800 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                                    <input type="radio" name="status_acc" value="menunggu" x-model="form.statusAcc" class="text-slate-600 focus:ring-slate-600">
                                    <span class="text-[11px]">Menunggu ACC</span>
                                </label>
                            </div>
                        </div>

                        <div x-show="form.statusAcc === 'langsung'" x-transition>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Manajer Keuangan yang Menyetujui</label>
                            <select name="approved_by" x-model="form.approvedBy" class="h-10 w-full px-3 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-kp-blue-600">
                                <option value="Ibu Eli Yulianti (Asisten Manajer Keuangan)">Ibu Eli Yulianti (Asisten Manajer Keuangan)</option>
                                <option value="Moch. Al Nurdin (Pemimpin Perusahaan)">Moch. Al Nurdin (Pemimpin Perusahaan)</option>
                                <option value="Admin Keuangan">Admin Keuangan</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Tambahan (Opsional)</label>
                            <textarea name="keterangan" x-model="form.keterangan" rows="2" placeholder="Catatan bukti kasbon..." 
                                      class="w-full p-3 bg-white border border-slate-300 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-kp-blue-600"></textarea>
                        </div>

                        <button type="submit" class="h-11 w-full bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-sm rounded-xl transition shadow-xs flex items-center justify-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span>Simpan & Keluarkan Kasbon (BS)</span>
                        </button>
                    </form>
                </div>

                <!-- Sisi Kanan: Pure Table Monitoring Kasbon -->
                <div class="lg:col-span-7 space-y-4">
                    <!-- Filter Bar Terpisah -->
                    <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-xs flex items-center gap-2 flex-wrap">
                        <a href="{{ route('kasir.pengeluaran.kasbon', ['status' => 'all']) }}" 
                           class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ ($statusFilter ?? 'all') === 'all' ? 'bg-kp-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Semua
                        </a>
                        <a href="{{ route('kasir.pengeluaran.kasbon', ['status' => 'menunggu_acc']) }}" 
                           class="px-3 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1 {{ ($statusFilter ?? '') === 'menunggu_acc' ? 'bg-kp-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            <span>Menunggu ACC</span>
                            @if($countMenungguAcc > 0)
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ ($statusFilter ?? '') === 'menunggu_acc' ? 'bg-white text-kp-blue-700 font-bold' : 'bg-slate-200 text-slate-800' }}">{{ $countMenungguAcc }}</span>
                            @endif
                        </a>
                        <a href="{{ route('kasir.pengeluaran.kasbon', ['status' => 'pending']) }}" 
                           class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ ($statusFilter ?? '') === 'pending' ? 'bg-kp-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            BS Aktif
                        </a>
                        <a href="{{ route('kasir.pengeluaran.kasbon', ['status' => 'selesai_bkkc']) }}" 
                           class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ ($statusFilter ?? '') === 'selesai_bkkc' ? 'bg-kp-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Selesai BKKC
                        </a>
                        <a href="{{ route('kasir.pengeluaran.kasbon', ['status' => 'lunas']) }}" 
                           class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ ($statusFilter ?? '') === 'lunas' ? 'bg-kp-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Lunas Tunai
                        </a>
                    </div>

                    <!-- Pure Data Table (Tanpa Banner Strip) -->
                    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                        <div class="overflow-x-auto min-h-[260px]">
                            <table class="w-full text-left text-sm border-collapse">
                                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                                    <tr>
                                        <th class="py-3 px-3.5 text-center w-12">No</th>
                                        <th class="py-3 px-3.5">No. BS</th>
                                        <th class="py-3 px-3.5">No. BKKC Ref</th>
                                        <th class="py-3 px-3.5">Tanggal</th>
                                        <th class="py-3 px-3.5">Penerima</th>
                                        <th class="py-3 px-3.5">Keperluan</th>
                                        <th class="py-3 px-3.5 text-right w-36">Nominal BS</th>
                                        <th class="py-3 px-3.5 text-right w-36">Realisasi Nota</th>
                                        <th class="py-3 px-3.5 text-center">Status</th>
                                        <th class="py-3 px-3.5 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                                    @forelse($kasbonList as $idx => $kb)
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">
                                            {{ method_exists($kasbonList, 'firstItem') && $kasbonList->firstItem() ? $kasbonList->firstItem() + $idx : $idx + 1 }}
                                        </td>
                                        <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700 text-sm">
                                            {{ $kb->no_bs ?? $kb->no_kasbon }}
                                        </td>
                                        <td class="py-3.5 px-3.5 font-mono text-slate-600 font-normal">
                                            {{ $kb->no_bkkc_ref ?: '-' }}
                                        </td>
                                        <td class="py-3.5 px-3.5 text-slate-600 font-mono font-normal">
                                            {{ Carbon\Carbon::parse($kb->tanggal)->format('d/m/Y') }}
                                        </td>
                                        <td class="py-3.5 px-3.5 font-semibold text-slate-900">{{ $kb->nama_penerima }}</td>
                                        <td class="py-3.5 px-3.5 text-slate-600 font-normal max-w-[220px] truncate" title="{{ $kb->keperluan }}">{{ $kb->keperluan }}</td>
                                        <td class="py-3.5 px-3.5 whitespace-nowrap">
                                            <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                                <span class="text-slate-400 font-normal select-none">Rp</span>
                                                <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($kb->nominal_bs ?: $kb->nominal, 0, ',', '.') }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-3.5 whitespace-nowrap">
                                            @if($kb->nominal_realisasi !== null)
                                                <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                                    <span class="text-slate-400 font-normal select-none">Rp</span>
                                                    <span class="font-semibold text-kp-blue-700 tabular-nums">{{ number_format($kb->nominal_realisasi, 0, ',', '.') }}</span>
                                                </div>
                                            @else
                                                <div class="text-right text-slate-400 font-mono">-</div>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                            @if($kb->status === 'menunggu_acc')
                                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                                                    Menunggu ACC
                                                </span>
                                            @elseif(in_array($kb->status, ['pending', 'aktif']))
                                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200">
                                                    BS Aktif
                                                </span>
                                            @elseif($kb->status === 'selesai_bkkc')
                                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-50 text-[#0E527B] border border-sky-200">
                                                    Selesai BKKC
                                                </span>
                                            @elseif($kb->status === 'lunas')
                                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                                                    Lunas
                                                </span>
                                            @else
                                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                                                    {{ $kb->status }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-center whitespace-nowrap">
                                            @if($kb->status === 'menunggu_acc')
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <button type="button" 
                                                            @click="accTarget = { id: {{ $kb->id }}, no: '{{ $kb->no_kasbon }}', nominal: {{ $kb->nominal }}, penerima: '{{ addslashes($kb->nama_penerima) }}', keperluan: '{{ addslashes($kb->keperluan) }}' }; showAccModal = true"
                                                            class="h-7 px-2.5 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-lg transition shadow-xs cursor-pointer">
                                                        ACC
                                                    </button>
                                                    <button type="button" 
                                                            @click="tolakTarget = { id: {{ $kb->id }}, no: '{{ $kb->no_kasbon }}', nominal: {{ $kb->nominal }}, penerima: '{{ addslashes($kb->nama_penerima) }}' }; showTolakModal = true"
                                                            class="h-7 px-2.5 bg-white hover:bg-slate-50 text-rose-700 border border-slate-200 font-semibold text-xs rounded-lg transition cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </div>
                                            @elseif(in_array($kb->status, ['pending', 'aktif']))
                                                <button type="button" 
                                                        @click="selesaiTarget = { id: {{ $kb->id }}, no: '{{ $kb->no_bs ?? $kb->no_kasbon }}', nominal: {{ (float)($kb->nominal_bs ?: $kb->nominal) }}, realisasi: {{ (float)($kb->nominal_bs ?: $kb->nominal) }}, no_bkkc: '{{ $nextNoBkkc ?? '' }}', tipe: 'selesai_bkkc', penerima: '{{ addslashes($kb->nama_penerima) }}' }; showSelesaiModal = true"
                                                        class="h-7 px-3 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-lg transition shadow-xs cursor-pointer">
                                                    Selesaikan
                                                </button>
                                            @else
                                                <span class="text-xs text-slate-400 font-mono">{{ $kb->selesai_at ? Carbon\Carbon::parse($kb->selesai_at)->format('d/m/Y') : '-' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="10" class="px-5 py-8 text-center text-slate-400">
                                            Tidak ada catatan kasbon pada status ini.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if($kasbonList->hasPages())
                        <div class="p-3.5 border-t border-slate-100 bg-white">
                            {{ $kasbonList->links() }}
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- TAB 2: PENYELESAIAN KASBON & PENGGANTIAN BIAYA (BKKC) -->
            <div x-cloak x-show="activeTab === 'bkkc'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                            Form Penyelesaian BS & Penggantian Biaya (BKKC)
                        </h2>
                        <span class="px-2 py-0.5 rounded-md bg-sky-50 text-[#0E527B] font-mono font-bold text-xs border border-sky-200">
                            {{ $nextNoBkkc ?? 'BKKC-AUTO' }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('kasir.pengeluaran.kasbon.bkkc.store') }}" class="space-y-4 text-xs">
                        @csrf
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Pilih Nomor BS / Kasbon</label>
                            <select name="kasbon_id" x-model="bkkcForm.kasbonId" @change="selectBsForBkkc($event)"
                                    class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600">
                                <option value="">-- Tanpa BS (BKKC Langsung) --</option>
                                @foreach($kasbonAktifList ?? [] as $bsAktif)
                                    <option value="{{ $bsAktif->id }}"
                                            data-penerima="{{ $bsAktif->nama_penerima }}"
                                            data-keperluan="{{ $bsAktif->keperluan }}"
                                            data-nominal="{{ (float)($bsAktif->nominal_bs ?: $bsAktif->nominal) }}">
                                        {{ $bsAktif->no_bs ?? $bsAktif->no_kasbon }} — {{ $bsAktif->nama_penerima }} (Rp {{ number_format($bsAktif->nominal_bs ?: $bsAktif->nominal, 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Nomor Referensi BKKC / BP</label>
                                <input type="text" name="no_bkkc_ref" x-model="bkkcForm.noBkkcRef" placeholder="{{ $nextNoBkkc ?? 'BKKC-...' }}"
                                       class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl font-mono text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Divisi / Bagian</label>
                                <select name="kode_bagian" x-model="bkkcForm.kodeBagian" class="h-10 w-full px-3 bg-white border border-slate-300 rounded-xl font-semibold text-slate-800 focus:outline-none focus:border-kp-blue-600">
                                    <option value="03">03 - Umum & SDM</option>
                                    <option value="06">06 - Redaksi</option>
                                    <option value="01">01 - Iklan</option>
                                    <option value="02">02 - Sirkulasi</option>
                                    <option value="05">05 - Keuangan</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Nama Penerima / Pemohon</label>
                                <input type="text" name="nama_penerima" x-model="bkkcForm.namaPenerima" required placeholder="Nama karyawan..."
                                       class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Uraian Realisasi Belanja</label>
                                <input type="text" name="keperluan" x-model="bkkcForm.keperluan" required placeholder="Sesuai nota..."
                                       class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-slate-50 border border-slate-200 rounded-xl">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Realisasi Sesuai Nota (Rp)</label>
                                <input type="number" name="nominal_realisasi" x-model="bkkcForm.nominalRealisasi" required min="0"
                                       class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl font-mono font-bold text-sm text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                            <div class="flex flex-col justify-center">
                                <span class="text-[11px] text-slate-600 font-semibold">Kembali Tunai ke Laci:</span>
                                <span class="text-base font-mono font-bold text-kp-blue-700 mt-0.5">
                                    Rp <span x-text="new Intl.NumberFormat('id-ID').format(Math.max(0, (bkkcForm.nominalBs || 0) - (bkkcForm.nominalRealisasi || 0)))"></span>
                                </span>
                            </div>
                        </div>

                        <button type="submit" class="h-11 w-full bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold rounded-xl shadow-xs transition cursor-pointer">
                            Simpan Penyelesaian BKKC
                        </button>
                    </form>
                </div>

                <!-- Sisi Kanan: Daftar BKKC Selesai -->
                <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                                <tr>
                                    <th class="py-3 px-3.5 text-center w-12">No</th>
                                    <th class="py-3 px-3.5">No. BKKC</th>
                                    <th class="py-3 px-3.5">No. BS</th>
                                    <th class="py-3 px-3.5">Penerima</th>
                                    <th class="py-3 px-3.5">Keperluan / Nota</th>
                                    <th class="py-3 px-3.5 text-right w-32">Nominal BS</th>
                                    <th class="py-3 px-3.5 text-right w-36">Realisasi BKKC</th>
                                    <th class="py-3 px-3.5 text-right w-36">Kembali Tunai</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                                @forelse($bkkcSiapLkk ?? [] as $idx => $item)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">{{ $idx + 1 }}</td>
                                    <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700 text-sm">{{ $item->no_bkkc_ref ?? $item->no_kasbon }}</td>
                                    <td class="py-3.5 px-3.5 font-mono text-slate-600 font-normal">{{ $item->no_bs ?? $item->no_kasbon }}</td>
                                    <td class="py-3.5 px-3.5 font-semibold text-slate-900">{{ $item->nama_penerima }}</td>
                                    <td class="py-3.5 px-3.5 text-slate-600 font-normal max-w-[200px] truncate" title="{{ $item->keperluan }}">{{ $item->keperluan }}</td>
                                    <td class="py-3.5 px-3.5 whitespace-nowrap">
                                        <div class="flex justify-between items-center gap-2 max-w-[125px] ml-auto font-mono text-sm">
                                            <span class="text-slate-400 font-normal select-none">Rp</span>
                                            <span class="font-normal text-slate-700 tabular-nums">{{ number_format($item->nominal_bs ?: $item->nominal, 0, ',', '.') }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3.5 whitespace-nowrap">
                                        <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                            <span class="text-slate-400 font-normal select-none">Rp</span>
                                            <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($item->nominal_realisasi ?? $item->nominal, 0, ',', '.') }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3.5 whitespace-nowrap">
                                        <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                            <span class="text-slate-400 font-normal select-none">Rp</span>
                                            <span class="font-semibold text-kp-blue-700 tabular-nums">{{ number_format($item->selisih_kembali_tunai ?? 0, 0, ',', '.') }}</span>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-8 text-center text-slate-400">Belum ada BKKC baru yang menunggu rekap LKK.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 3: PENGISIAN KEMBALI KAS KECIL (LKK & KI-09) -->
            <div x-cloak x-show="activeTab === 'lkk'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                            Rekap LKK & Pencairan Cek KI-09
                        </h2>
                        <span class="px-2 py-0.5 rounded-md bg-sky-50 text-[#0E527B] font-mono font-bold text-xs border border-sky-200">
                            {{ $nextNoLkk ?? 'LKK-AUTO' }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('kasir.pengeluaran.kasbon.lkk.store') }}" class="space-y-4 text-xs">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Nomor LKK</label>
                                <input type="text" name="no_lkk_ref" value="{{ $nextNoLkk ?? '' }}" required
                                       class="h-10 w-full px-3.5 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold text-slate-900">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Total Realisasi BKKC</label>
                                <input type="number" name="nominal_pengisian" value="{{ (float)($totalSiapLkk ?? 0) }}" min="0"
                                       class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl font-mono font-bold text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Pilih Bukti BKKC:</label>
                            <div class="max-h-40 overflow-y-auto border border-slate-200 rounded-xl p-2.5 space-y-1.5 bg-slate-50">
                                @forelse($bkkcSiapLkk ?? [] as $bkkc)
                                    <label class="flex items-center justify-between p-2 bg-white rounded-lg border border-slate-200 cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <input type="checkbox" name="kasbon_ids[]" value="{{ $bkkc->id }}" checked class="rounded text-kp-blue-600 focus:ring-kp-blue-600">
                                            <span class="font-mono font-bold text-slate-800">{{ $bkkc->no_bkkc_ref ?? $bkkc->no_kasbon }}</span>
                                            <span class="text-slate-600">({{ $bkkc->nama_penerima }})</span>
                                        </span>
                                        <span class="font-mono font-bold text-slate-900">Rp {{ number_format($bkkc->nominal_realisasi ?? $bkkc->nominal, 0, ',', '.') }}</span>
                                    </label>
                                @empty
                                    <div class="text-slate-400 text-center py-4">Tidak ada BKKC gantung.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="cairkan_cek_ki09" value="1" checked class="rounded text-kp-blue-600 focus:ring-kp-blue-600 w-4 h-4">
                                <span class="font-semibold text-slate-900">Cairkan Cek & Terbitkan KI-09 (Debet Kas Fisik)</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nomor Cek / BBK Keuangan</label>
                                    <input type="text" name="no_cek_bbk" placeholder="Contoh: CEK-BJB-LKK-001"
                                           class="h-9 w-full px-3 bg-white border border-slate-300 rounded-xl font-mono text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Rekening Bank Sumber</label>
                                    <select name="bank_sumber" class="h-9 w-full px-3 bg-white border border-slate-300 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-kp-blue-600">
                                        @foreach(app(\App\Services\AccountingService::class)->getBankAccountsFromCoa() as $bCoa)
                                            <option value="{{ $bCoa->kode_perkiraan }} - {{ $bCoa->nama_perkiraan }}">{{ $bCoa->kode_perkiraan }} — {{ $bCoa->nama_perkiraan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="h-11 w-full bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold rounded-xl shadow-xs transition cursor-pointer">
                            Terbitkan LKK & Catat KI-09
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                                <tr>
                                    <th class="py-3 px-3.5 text-center w-12">No</th>
                                    <th class="py-3 px-3.5">No. KI-09</th>
                                    <th class="py-3 px-3.5">Tanggal</th>
                                    <th class="py-3 px-3.5">Bank Tujuan</th>
                                    <th class="py-3 px-3.5">Keterangan</th>
                                    <th class="py-3 px-3.5 text-right w-36">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 whitespace-nowrap text-slate-700">
                                @forelse($penarikanBankLkk ?? [] as $idx => $ki09)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3.5 px-3.5 text-center text-slate-500 font-normal">{{ $idx + 1 }}</td>
                                    <td class="py-3.5 px-3.5 font-mono font-bold text-kp-blue-700 text-sm">{{ $ki09->no_kuitansi }}</td>
                                    <td class="py-3.5 px-3.5 text-slate-600 font-mono font-normal">{{ $ki09->tanggal ? $ki09->tanggal->format('d/m/Y') : '-' }}</td>
                                    <td class="py-3.5 px-3.5 font-semibold text-slate-900">{{ $ki09->bank_tujuan ?? 'Bank BJB' }}</td>
                                    <td class="py-3.5 px-3.5 text-slate-600 font-normal max-w-[200px] truncate" title="{{ $ki09->keterangan }}">{{ $ki09->keterangan }}</td>
                                    <td class="py-3.5 px-3.5 whitespace-nowrap">
                                        <div class="flex justify-between items-center gap-2 max-w-[130px] ml-auto font-mono text-sm">
                                            <span class="text-slate-400 font-normal select-none">Rp</span>
                                            <span class="font-semibold text-kp-blue-700 tabular-nums">{{ number_format($ki09->nominal_bayar, 0, ',', '.') }}</span>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat penarikan cek LKK (KI-09).</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <!-- Modal Persetujuan (ACC) Kasbon -->
        <div x-cloak x-show="showAccModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showAccModal = false" class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
                    <h4 class="text-sm font-bold text-slate-900">Otorisasi & ACC Kasbon Keuangan</h4>
                    <button type="button" @click="showAccModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none">&times;</button>
                </div>

                <form :action="'{{ url('/kasir/pengeluaran/kasbon') }}/' + accTarget.id + '/acc'" method="POST" class="p-5 space-y-4 text-xs">
                    @csrf
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Kasbon:</span>
                            <span class="font-mono font-bold text-slate-900" x-text="accTarget.no"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Penerima:</span>
                            <span class="font-bold text-slate-800" x-text="accTarget.penerima"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Keperluan:</span>
                            <span class="text-slate-700" x-text="accTarget.keperluan"></span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2">
                            <span class="font-bold text-slate-700">Nominal:</span>
                            <span class="font-bold font-mono text-kp-blue-700 text-base">Rp <span x-text="new Intl.NumberFormat('id-ID').format(accTarget.nominal)"></span></span>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Pejabat yang Menyetujui (ACC)</label>
                        <select name="approved_by" class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-kp-blue-600">
                            <option value="Ibu Eli Yulianti (Asisten Manajer Keuangan)">Ibu Eli Yulianti (Asisten Manajer Keuangan)</option>
                            <option value="Moch. Al Nurdin (Pemimpin Perusahaan)">Moch. Al Nurdin (Pemimpin Perusahaan)</option>
                            <option value="{{ Auth::user()->name }} (Keuangan)">{{ Auth::user()->name }} (Keuangan)</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showAccModal = false" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-xl transition shadow-xs">
                            Setujui & ACC
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tolak Kasbon -->
        <div x-cloak x-show="showTolakModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showTolakModal = false" class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
                    <h4 class="text-sm font-bold text-slate-900">Tolak Permohonan Kasbon</h4>
                    <button type="button" @click="showTolakModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none">&times;</button>
                </div>

                <form :action="'{{ url('/kasir/pengeluaran/kasbon') }}/' + tolakTarget.id + '/tolak'" method="POST" class="p-5 space-y-4 text-xs">
                    @csrf
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Kasbon:</span>
                            <span class="font-mono font-bold text-slate-900" x-text="tolakTarget.no"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Penerima:</span>
                            <span class="font-bold text-slate-800" x-text="tolakTarget.penerima"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Alasan Penolakan</label>
                        <input type="text" name="alasan_tolak" required placeholder="Alasan penolakan..." 
                               class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showTolakModal = false" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-xl transition shadow-xs">
                            Konfirmasi Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Selesaikan Kasbon -->
        <div x-cloak x-show="showSelesaiModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showSelesaiModal = false" class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
                    <h4 class="text-sm font-bold text-slate-900">Selesaikan Kasbon</h4>
                    <button type="button" @click="showSelesaiModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none">&times;</button>
                </div>

                <form :action="'{{ url('/kasir/pengeluaran/kasbon') }}/' + selesaiTarget.id + '/selesai'" method="POST" class="p-5 space-y-4 text-xs">
                    @csrf
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Kasbon:</span>
                            <span class="font-mono font-bold text-slate-900" x-text="selesaiTarget.no"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Penerima:</span>
                            <span class="font-bold text-slate-800" x-text="selesaiTarget.penerima"></span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-1.5">
                            <span class="font-bold text-slate-700">Nominal:</span>
                            <span class="font-bold font-mono text-slate-900 text-base">Rp <span x-text="new Intl.NumberFormat('id-ID').format(selesaiTarget.nominal)"></span></span>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Metode Penyelesaian</label>
                        <select name="tipe_selesai" x-model="selesaiTarget.tipe" required class="h-10 w-full px-3 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            <option value="selesai_bkkc">1. Realisasi Belanja Nota / BKKC + Kembalikan Sisa</option>
                            <option value="lunas">2. Uang Fisik Dikembalikan Utuh 100%</option>
                            <option value="masuk_bp">3. Diterbitkan Nomor BP Anggaran Resmi</option>
                        </select>
                    </div>

                    <div x-show="selesaiTarget.tipe !== 'lunas'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2.5">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Nilai Realisasi Nota (Rp)</label>
                                <input type="number" name="nominal_realisasi" x-model="selesaiTarget.realisasi" min="0"
                                       class="h-9 w-full px-3 rounded-lg border border-slate-300 bg-white font-mono font-bold text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Nomor BKKC Ref</label>
                                <input type="text" name="no_bkkc_ref" x-model="selesaiTarget.no_bkkc" placeholder="BKKC-..."
                                       class="h-9 w-full px-3 rounded-lg border border-slate-300 bg-white font-mono font-bold text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-1.5 border-t border-slate-200">
                            <span class="text-slate-600 font-semibold">Kembali Tunai ke Laci:</span>
                            <span class="font-mono font-bold text-kp-blue-700 text-sm">
                                Rp <span x-text="new Intl.NumberFormat('id-ID').format(Math.max(0, (selesaiTarget.nominal || 0) - (selesaiTarget.realisasi || 0)))"></span>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Catatan Penyelesaian</label>
                        <input type="text" name="catatan" placeholder="Catatan..." 
                               class="h-10 w-full px-3.5 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-kp-blue-600">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showSelesaiModal = false" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-semibold text-xs rounded-xl transition shadow-xs">
                            Konfirmasi Selesai
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Cetak Voucher Kasbon - Format Continuous Form Dot Matrix -->
        @if(session('cetak_kasbon'))
        @php $kb = session('cetak_kasbon'); @endphp
        <div x-cloak x-show="showCetakModal" class="modal-print-overlay fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div @click.away="showCetakModal = false" class="max-w-4xl w-full max-h-[92vh] flex flex-col">
                <div class="mb-3 flex items-center justify-between print:hidden no-print">
                    <button type="button" @click="showCetakModal = false" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition shadow-2xs font-sans cursor-pointer">
                        ← Kembali ke Daftar Kasbon
                    </button>
                    <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-md transition cursor-pointer font-sans">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Lembar Voucher Kasbon (Print / PDF)</span>
                    </button>
                </div>

                <div class="print-document-sheet dot-matrix-container bg-white rounded-lg shadow-2xl overflow-y-auto border border-slate-300 flex font-dot-matrix text-black">
                    <div class="w-8 bg-slate-50 border-r border-dashed border-slate-300 py-6 flex flex-col items-center justify-between gap-4 select-none shrink-0 tractor-feed print:hidden">
                        @for ($i = 0; $i < 14; $i++)
                            <div class="w-2.5 h-2.5 rounded-full bg-slate-200 border border-slate-300"></div>
                        @endfor
                    </div>

                    <div class="print-document-body flex-1 p-6 sm:p-8 text-[12px] leading-relaxed text-black">
                        <div class="text-left mb-3">
                            <h1 class="text-base sm:text-lg font-black tracking-wider uppercase font-dot-matrix text-black">
                                VOUCHER KASBON / UANG MUKA SEMENTARA HU. PRIANGAN
                            </h1>
                            <p class="text-[11px] font-bold text-neutral-700 tracking-tight leading-tight">
                                JL. DINDINGARI RAYA NO.12 TLP. (0265)-335300, FAX. 335677 PERUM BUMI RESIK PANGLAYUNGAN TASIKMALAYA 46134
                            </p>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-3"></div>

                        <div class="grid grid-cols-12 gap-x-4 gap-y-1 mb-3">
                            <div class="col-span-7 space-y-0.5">
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Penerima</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold uppercase">{{ $kb['penerima'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Otorisasi ACC</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold uppercase">{{ $kb['approved_by'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-28 shrink-0 font-bold whitespace-nowrap">Kota</span>
                                    <span class="mr-2">:</span>
                                    <span class="uppercase font-bold">TASIKMALAYA</span>
                                </div>
                            </div>

                            <div class="col-span-5 space-y-0.5">
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">No. Kasbon</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold font-mono text-blue-900">{{ $kb['no_kasbon'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">Jenis Transaksi</span>
                                    <span class="mr-2">:</span>
                                    <span class="uppercase font-bold">UANG MUKA SEMENTARA (BON)</span>
                                </div>
                                <div class="flex">
                                    <span class="w-32 shrink-0 font-bold whitespace-nowrap">Tanggal</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold">{{ $kb['tanggal'] }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-3"></div>

                        <div class="grid grid-cols-12 gap-x-3 gap-y-1 mb-3">
                            <div class="col-span-4 flex">
                                <span class="w-20 shrink-0 font-bold whitespace-nowrap">Kategori</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase">KASBON OPERASIONAL</span>
                            </div>
                            <div class="col-span-3 flex">
                                <span class="w-12 shrink-0 font-bold whitespace-nowrap">Tipe</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase">BON SEMENTARA</span>
                            </div>
                            <div class="col-span-5 flex">
                                <span class="w-24 shrink-0 font-bold whitespace-nowrap">Keterangan</span>
                                <span class="mr-2">:</span>
                                <span class="font-bold uppercase text-[11px] leading-tight">{{ $kb['keperluan'] }}</span>
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-3"></div>

                        <div class="space-y-1 max-w-lg mb-4 font-bold">
                            <div class="flex justify-between">
                                <span>Nominal Uang Muka (Kasbon)</span>
                                <span>Rp. {{ number_format($kb['nominal'], 2, ',', '.') }}</span>
                            </div>
                            <div class="border-t border-dashed border-black pt-1 flex justify-between text-sm font-black">
                                <span>Jumlah Total Diserahkan</span>
                                <span>Rp. {{ number_format($kb['nominal'], 2, ',', '.') }}</span>
                            </div>
                            <div class="pt-1 text-[11px] italic font-bold">
                                <span class="not-italic">Terbilang :</span> # {{ $kb['terbilang'] }} #
                            </div>
                        </div>

                        <div class="border-b-2 border-dashed border-black mb-6"></div>

                        <div class="grid grid-cols-2 gap-4 items-end pt-2">
                            <div class="pl-4">
                                <div class="inline-block border-2 border-cyan-700 text-cyan-800 px-5 py-2.5 rounded-full font-black text-center rotate-[-6deg] opacity-90">
                                    <div class="text-[9px] uppercase tracking-widest text-cyan-900">BON SEMENTARA</div>
                                    <div class="text-xs tracking-wider border-t border-b border-cyan-700 my-0.5 py-0.5">Kabar Priangan</div>
                                    <div class="text-[8px] font-mono">DIVISI KEUANGAN</div>
                                </div>
                            </div>

                            <div class="text-right flex flex-col gap-5">
                                <div>
                                    <p class="text-[11px] font-bold">Tasikmalaya, {{ date('d-m-Y') }}</p>
                                    <p class="text-[11px] font-semibold mt-0.5">Kasir Pembayar,</p>
                                    <div class="h-10"></div>
                                    <p class="font-bold underline text-[11px] uppercase">{{ $kb['kasir'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold">Penerima Kasbon,</p>
                                    <div class="h-10"></div>
                                    <p class="font-bold underline text-[11px] uppercase">{{ $kb['penerima'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="w-8 bg-slate-50 border-l border-dashed border-slate-300 py-6 flex flex-col items-center justify-between gap-4 select-none shrink-0 tractor-feed print:hidden">
                        @for ($i = 0; $i < 14; $i++)
                            <div class="w-2.5 h-2.5 rounded-full bg-slate-200 border border-slate-300"></div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
        @endif

    </div>
</x-app-layout>