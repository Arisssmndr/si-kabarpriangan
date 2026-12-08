<x-app-layout>
    <div class="space-y-5">

        <!-- 1. Header Halaman (Standar Style Guide 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}"
                     alt="Kabar Priangan"
                     class="h-9 sm:h-10 w-auto object-contain shrink-0"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Tabel Master Anggaran (DOS ANGGARAN.EXE)
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 shrink-0">
                            HU. Kabar Priangan
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Referensi data master: Kode Bidang Bagian Priangan, Bagan Akun Perkiraan (COA), &amp; Rekening Bank Resmi.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('keuangan.anggaran.index') }}"
                   class="inline-flex items-center gap-1.5 h-10 px-3.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                    <span>Daftar BP</span>
                </a>
                <a href="{{ route('keuangan.anggaran.create') }}"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <span>+ Entry BP Priangan</span>
                </a>
            </div>
        </div>

        <!-- 2. Navigation Sub-Tabs -->
        <div class="bg-white border border-slate-200 rounded-xl p-2 shadow-xs">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('keuangan.anggaran.tabel.bidang') }}"
                   class="flex-1 sm:flex-none flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs sm:text-sm transition-all duration-150 {{ $activeTab === 'bidang' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-700 hover:text-kp-blue-700 hover:bg-slate-50 font-semibold' }}">
                    <span>Tabel Bidang</span>
                    <span class="text-xs font-mono px-2 py-0.5 rounded-md font-bold {{ $activeTab === 'bidang' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">17 Bidang</span>
                </a>

                <a href="{{ route('keuangan.anggaran.tabel.perkiraan') }}"
                   class="flex-1 sm:flex-none flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs sm:text-sm transition-all duration-150 {{ $activeTab === 'perkiraan' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-700 hover:text-kp-blue-700 hover:bg-slate-50 font-semibold' }}">
                    <span>Perkiraan Priangan</span>
                    <span class="text-xs font-mono px-2 py-0.5 rounded-md font-bold {{ $activeTab === 'perkiraan' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">COA</span>
                </a>

                <a href="{{ route('keuangan.anggaran.tabel.rekening-bank') }}"
                   class="flex-1 sm:flex-none flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs sm:text-sm transition-all duration-150 {{ $activeTab === 'rekening_bank' ? 'bg-kp-blue-600 text-white font-bold shadow-xs' : 'text-slate-700 hover:text-kp-blue-700 hover:bg-slate-50 font-semibold' }}">
                    <span>Rekening Bank Priangan</span>
                    <span class="text-xs font-mono px-2 py-0.5 rounded-md font-bold {{ $activeTab === 'rekening_bank' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">BANK</span>
                </a>
            </div>
        </div>

        <!-- 3. Search Bar & Info -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <form method="GET" action="{{ url()->current() }}" class="flex-1 flex flex-wrap items-center gap-2.5">
                @if($activeTab === 'perkiraan' && !empty($daftarBidang))
                    <div class="w-full sm:w-56">
                        <select name="bidang" onchange="this.form.submit()"
                                class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 cursor-pointer shadow-2xs">
                            <option value="">-- Semua Bidang --</option>
                            @foreach($daftarBidang as $bKode => $bInfo)
                                <option value="{{ $bInfo['kode'] }}" {{ (string)($bidangFilter ?? '') === (string)$bInfo['kode'] ? 'selected' : '' }}>
                                    {{ $bInfo['nama_lengkap'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="relative flex-1 min-w-[220px] max-w-md">
                    <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Cari kode, nama akun, kategori..."
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs">
                </div>
                <button type="submit" class="h-11 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-sm font-bold rounded-xl transition shadow-xs cursor-pointer">
                    Cari
                </button>
                @if(!empty($search) || !empty($bidangFilter))
                    <a href="{{ url()->current() }}" class="h-11 px-4 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl flex items-center justify-center">
                        Reset
                    </a>
                @endif
            </form>
            <div class="text-xs text-slate-500 font-medium">
                Standar Baku DOS ANGGARAN.EXE &bull; Terhubung Real-Time ke Kasir &amp; BP
            </div>
        </div>

        <!-- TAB CONTENT 1: TABEL BIDANG -->
        @if($activeTab === 'bidang')
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-2 flex-wrap">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Daftar Kode Bidang / Bagian Kabar Priangan (Kode 01 s/d 21)
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Klasifikasi departemen pemohon pengeluaran anggaran dan pembebanan kas</p>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        Total {{ count($bidangList) }} Bidang
                    </span>
                </div>

                <div class="overflow-x-auto min-h-[300px]">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr>
                                <th class="py-3 px-3.5 w-20 text-center">Kode</th>
                                <th class="py-3 px-3.5 w-52">Bidang / Divisi</th>
                                <th class="py-3 px-3.5 min-w-[280px]">Deskripsi Operasional</th>
                                <th class="py-3 px-3.5 w-56">Bagan Akun (COA Beban)</th>
                                <th class="py-3 px-3.5 w-48">Penanggung Jawab</th>
                                <th class="py-3 px-3.5 w-40 text-center">Aktivitas BP</th>
                                <th class="py-3 px-3.5 w-28 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($bidangList as $item)
                                <tr class="hover:bg-slate-50/80 transition align-top">
                                    <td class="py-3.5 px-3.5 text-center">
                                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl font-mono text-sm font-bold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            {{ $item['kode'] }}
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-3.5">
                                        <div class="font-bold text-slate-900 text-sm">
                                            {{ $item['nama'] }}
                                        </div>
                                        <div class="mt-1">
                                            <span class="inline-block text-xs font-mono font-medium px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200">
                                                {{ $item['slug'] }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-3.5">
                                        <p class="text-sm text-slate-600 leading-relaxed">
                                            {{ $item['deskripsi'] }}
                                        </p>
                                    </td>

                                    <td class="py-3.5 px-3.5">
                                        <div class="space-y-1">
                                            <span class="inline-block px-2.5 py-0.5 rounded-md font-mono text-xs font-bold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                                {{ $item['pos_beban'] }}
                                            </span>
                                            <div class="text-xs text-slate-500 font-medium leading-snug">
                                                {{ $item['nama_pos'] }}
                                            </div>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-3.5">
                                        <span class="font-semibold text-sm text-slate-800">
                                            {{ $item['pj'] }}
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                        <div class="flex flex-col items-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold {{ $item['total_bp'] > 0 ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                                {{ $item['total_bp'] }} BP
                                            </span>
                                            <span class="font-mono tabular-nums text-sm font-bold text-slate-900 mt-1">
                                                Rp {{ number_format($item['total_nominal'], 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                        <a href="{{ route('keuangan.anggaran.create', ['divisi' => $item['slug']]) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 text-white font-bold text-xs shadow-2xs transition">
                                            + Entry BP
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-500">
                                        Tidak ada data bidang yang cocok dengan pencarian "{{ $search }}".
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- TAB CONTENT 2: TABEL PERKIRAAN PRIANGAN -->
        @if($activeTab === 'perkiraan')
            <div x-data="{
                showEditModal: false,
                showCreateModal: false,
                showDeleteModal: false,
                deleteTarget: { id: '', kode: '', nama: '', formId: '' },
                editItem: {
                    id: '',
                    kode: '',
                    nama: '',
                    kode_bagian: '',
                    kategori: '',
                    tipe: 'DEBIT',
                    keterangan: ''
                },
                openEdit(item) {
                    this.editItem = {
                        id: item.id || '',
                        kode: item.kode || '',
                        nama: item.nama || '',
                        kode_bagian: item.kode_bagian || '',
                        kategori: item.kategori || '',
                        tipe: item.tipe || 'DEBIT',
                        keterangan: item.keterangan === '-' ? '' : (item.keterangan || '')
                    };
                    this.showEditModal = true;
                },
                openDelete(item, formId) {
                    this.deleteTarget = {
                        id: item.id || '',
                        kode: item.kode || '',
                        nama: item.nama || '',
                        formId: formId
                    };
                    this.showDeleteModal = true;
                },
                confirmDelete() {
                    if (this.deleteTarget.formId) {
                        const f = document.getElementById(this.deleteTarget.formId);
                        if (f) f.submit();
                    }
                }
            }" class="space-y-4">

                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                    <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">
                                Bagan Akun Perkiraan Pengeluaran Beban (Chart of Accounts Priangan)
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">Terhubung langsung ke Master COA Akuntansi (<a href="{{ route('accounting.pengaturan.coa') }}" class="text-kp-blue-700 underline font-semibold">/accounting/pengaturan/coa</a>)</p>
                        </div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="text-xs font-mono font-bold px-2.5 py-1.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                Total {{ count($perkiraanList) }} Akun Perkiraan
                            </span>
                            <button type="button" @click="showCreateModal = true"
                                    class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-xs sm:text-sm font-bold transition shadow-xs cursor-pointer">
                                <span>+ Tambah Akun</span>
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto min-h-[300px]">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr>
                                    <th class="py-3 px-3.5 w-48">Kode Perkiraan (COA)</th>
                                    <th class="py-3 px-3.5 w-56">Nama Akun Perkiraan</th>
                                    <th class="py-3 px-3.5 w-40">Terkait Bidang</th>
                                    <th class="py-3 px-3.5 w-40">Klasifikasi Beban</th>
                                    <th class="py-3 px-3.5 min-w-[240px]">Keterangan Pos Operasional</th>
                                    <th class="py-3 px-3.5 w-24 text-center">Posisi</th>
                                    <th class="py-3 px-3.5 w-40 text-right">Realisasi (BP &amp; GL)</th>
                                    <th class="py-3 px-3.5 w-32 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse($perkiraanList as $item)
                                    <tr class="hover:bg-slate-50/80 transition align-top">
                                        <td class="py-3.5 px-3.5 whitespace-nowrap">
                                            <span class="font-mono text-sm font-bold px-2.5 py-1 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 inline-block">
                                                {{ $item['kode'] }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-3.5">
                                            <div class="font-bold text-slate-900 text-sm leading-snug">
                                                {{ $item['nama'] }}
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-3.5 whitespace-nowrap">
                                            <span class="font-semibold text-sm text-slate-800">
                                                {{ $item['bidang'] }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-3.5 whitespace-nowrap">
                                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                                                {{ $item['kategori'] }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-3.5">
                                            <p class="text-sm text-slate-600 leading-relaxed">
                                                {{ $item['keterangan'] }}
                                            </p>
                                        </td>
                                        <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-lg {{ $item['tipe'] === 'DEBIT' ? 'bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200' : 'bg-slate-100 text-slate-700 border border-slate-300' }}">
                                                {{ $item['tipe'] }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-3.5 text-right whitespace-nowrap">
                                            <div class="font-mono font-semibold text-slate-900 text-sm">
                                                {{ $item['total_bp'] }} Transaksi
                                            </div>
                                            <div class="font-mono tabular-nums text-xs text-kp-blue-700 font-bold mt-0.5">
                                                BP: Rp {{ number_format($item['total_rupiah'], 0, ',', '.') }}
                                            </div>
                                            @if(($item['total_gl'] ?? 0) > 0)
                                                <div class="font-mono tabular-nums text-xs text-slate-600 mt-0.5">
                                                    GL: Rp {{ number_format($item['total_gl'], 0, ',', '.') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                        @click="openEdit({{ json_encode($item) }})"
                                                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer shadow-2xs">
                                                    Edit
                                                </button>
                                                @if(!empty($item['id']))
                                                    <form id="form-del-coa-{{ $item['id'] }}" action="{{ route('keuangan.anggaran.tabel.perkiraan.destroy', $item['id']) }}" method="POST" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                                @click="openDelete({{ json_encode(['id' => $item['id'], 'kode' => $item['kode'], 'nama' => $item['nama']]) }}, 'form-del-coa-{{ $item['id'] }}')"
                                                                class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:border-rose-300 hover:bg-rose-50 text-rose-600 text-xs font-semibold transition cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-12 text-center text-slate-500">
                                            Tidak ada akun perkiraan yang cocok dengan pencarian.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- MODAL EDIT AKUN PERKIRAAN -->
                <div x-cloak x-show="showEditModal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
                    <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl border border-slate-200" @click.outside="showEditModal = false">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                            <h3 class="text-sm font-bold text-slate-900">
                                Edit Akun Perkiraan (COA)
                            </h3>
                            <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                        </div>

                        <form :action="'{{ url('keuangan/anggaran/tabel/perkiraan') }}/' + editItem.id"
                              @submit="if (!$el.action || $el.action.endsWith('/perkiraan')) { $el.action = '{{ url('keuangan/anggaran/tabel/perkiraan') }}/' + editItem.id; }"
                              method="POST" class="mt-4 space-y-4">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Perkiraan (COA) <span class="text-rose-500">*</span></label>
                                    <input type="text" name="kode" x-model="editItem.kode" required
                                           class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                    <p class="text-xs text-slate-500 mt-1">Format hierarki titik, cth: 6.00.01.00.01.02</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Posisi Akuntansi <span class="text-rose-500">*</span></label>
                                    <select name="tipe" x-model="editItem.tipe" required
                                            class="w-full h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                        <option value="DEBIT">DEBIT (Beban / Aset)</option>
                                        <option value="KREDIT">KREDIT (Kewajiban / Hutang)</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Akun Perkiraan <span class="text-rose-500">*</span></label>
                                <input type="text" name="nama" x-model="editItem.nama" required
                                       class="w-full h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Terkait Bidang</label>
                                    <select name="kode_bagian" x-model="editItem.kode_bagian"
                                            class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                        <option value="">-- Umum / Tanpa Bidang Spesifik --</option>
                                        @foreach($daftarBidang ?? [] as $k => $b)
                                            <option value="{{ $k }}">{{ $b['nama_lengkap'] ?? ($k . ' - ' . ($b['nama'] ?? '')) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Klasifikasi Beban</label>
                                    <input type="text" name="kategori" x-model="editItem.kategori" placeholder="Cth: Beban SDM, Operasional, ATK"
                                           class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Keterangan Pos Operasional</label>
                                <textarea name="keterangan" x-model="editItem.keterangan" rows="2"
                                          placeholder="Deskripsi peruntukan pengeluaran akun ini..."
                                          class="w-full text-sm rounded-xl border border-slate-300 p-3 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600"></textarea>
                            </div>

                            <div class="p-3 rounded-xl bg-kp-blue-50 border border-kp-blue-200 text-xs text-kp-blue-800 leading-relaxed">
                                <strong>Sinkronisasi Otomatis:</strong> Jika nomor kode diubah, sistem akan otomatis memperbarui histori data BP dan Kas Keluar yang terkait dengan akun ini.
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200">
                                <button type="button" @click="showEditModal = false" class="h-10 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" class="h-10 px-5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- MODAL TAMBAH AKUN PERKIRAAN BARU -->
                <div x-cloak x-show="showCreateModal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
                    <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl border border-slate-200" @click.outside="showCreateModal = false">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                            <h3 class="text-sm font-bold text-slate-900">
                                Tambah Akun Perkiraan (COA) Baru
                            </h3>
                            <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                        </div>

                        <form action="{{ route('keuangan.anggaran.tabel.perkiraan.store') }}" method="POST" class="mt-4 space-y-4">
                            @csrf

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Perkiraan (COA) <span class="text-rose-500">*</span></label>
                                    <input type="text" name="kode" required placeholder="Cth: 6.00.01.01.01.09"
                                           class="w-full h-11 px-3.5 text-sm font-mono font-bold rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Posisi Akuntansi <span class="text-rose-500">*</span></label>
                                    <select name="tipe" required
                                            class="w-full h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                        <option value="DEBIT">DEBIT (Beban / Aset)</option>
                                        <option value="KREDIT">KREDIT (Kewajiban / Hutang)</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Akun Perkiraan <span class="text-rose-500">*</span></label>
                                <input type="text" name="nama" required placeholder="Cth: Honor Narasumber / Kegiatan Khusus"
                                       class="w-full h-11 px-3.5 text-sm font-semibold rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Terkait Bidang</label>
                                    <select name="kode_bagian"
                                            class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                        <option value="">-- Umum / Tanpa Bidang Spesifik --</option>
                                        @foreach($daftarBidang ?? [] as $k => $b)
                                            <option value="{{ $k }}">{{ $b['nama_lengkap'] ?? ($k . ' - ' . ($b['nama'] ?? '')) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Klasifikasi Beban</label>
                                    <input type="text" name="kategori" placeholder="Cth: Beban Operasional, SDM, Liputan"
                                           class="w-full h-11 px-3.5 text-sm rounded-xl border border-slate-300 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Keterangan Pos Operasional</label>
                                <textarea name="keterangan" rows="2"
                                          placeholder="Deskripsi singkat peruntukan beban..."
                                          class="w-full text-sm rounded-xl border border-slate-300 p-3 text-slate-900 focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600"></textarea>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200">
                                <button type="button" @click="showCreateModal = false" class="h-10 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" class="h-10 px-5 rounded-xl bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                                    Simpan Akun Baru
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- MODAL KONFIRMASI HAPUS AKUN PERKIRAAN -->
                <div x-cloak x-show="showDeleteModal" style="display: none; background-color: rgba(15, 23, 42, 0.5); backdrop-filter: blur(2px);" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="bg-white rounded-xl max-w-md w-full overflow-hidden shadow-xl border border-slate-200" @click.outside="showDeleteModal = false">
                        <div class="px-5 py-4 bg-rose-50 border-b border-rose-200 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-rose-900">
                                Hapus / Nonaktifkan Akun COA
                            </h3>
                            <button type="button" @click="showDeleteModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                        </div>
                        <div class="p-5 space-y-4">
                            <p class="text-sm text-slate-600 leading-relaxed">
                                Apakah Anda yakin ingin menghapus atau menonaktifkan akun perkiraan berikut dari daftar pilihan Entry BP?
                            </p>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs sm:text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500 font-semibold">Kode Perkiraan:</span>
                                    <span class="font-mono font-bold text-slate-900" x-text="deleteTarget.kode"></span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500 font-semibold">Nama Akun:</span>
                                    <span class="font-bold text-slate-900" x-text="deleteTarget.nama"></span>
                                </div>
                            </div>
                        </div>
                        <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                            <button type="button" @click="showDeleteModal = false"
                                    class="h-10 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 cursor-pointer">
                                Batal
                            </button>
                            <button type="button" @click="confirmDelete()"
                                    class="h-10 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                                Ya, Hapus Akun
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        @endif

        <!-- TAB CONTENT 3: TABEL REKENING BANK PRIANGAN -->
        @if($activeTab === 'rekening_bank')
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-2 flex-wrap">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Daftar Rekening Bank Operasional Resmi HU. Kabar Priangan
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Rekening penampung dan rekening pencairan transfer Bukti Kas Keluar (BKK) Kasir</p>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                        Total {{ count($bankList) }} Rekening Bank
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-5 bg-slate-50/50">
                    @forelse($bankList as $bank)
                        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs hover:border-kp-blue-600 transition space-y-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                        {{ $bank['tipe_rekening'] }}
                                    </span>
                                    <h3 class="text-base font-bold text-slate-900 mt-2">{{ $bank['bank_nama'] }}</h3>
                                    <p class="text-xs text-slate-500">{{ $bank['cabang'] }}</p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                    Aktif
                                </span>
                            </div>

                            <div class="bg-slate-800 rounded-xl p-4 text-white font-mono flex items-center justify-between shadow-2xs gap-3">
                                <div>
                                    <div class="text-xs text-slate-300 uppercase tracking-wider">Nomor Rekening</div>
                                    <div class="text-base font-bold tracking-wider text-white mt-0.5">{{ $bank['no_rekening'] }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-slate-300 uppercase tracking-wider">Atas Nama</div>
                                    <div class="text-xs font-semibold text-slate-100 truncate max-w-[180px]">{{ $bank['atas_nama'] }}</div>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs sm:text-sm">
                                <div>
                                    <span class="text-xs text-slate-500 font-semibold block uppercase">Fungsi Utama:</span>
                                    <span class="font-medium text-slate-700 text-xs leading-snug">{{ $bank['fungsi_utama'] }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs text-slate-500 font-semibold block uppercase">COA Buku Besar:</span>
                                    <span class="font-mono font-bold text-kp-blue-700 text-sm">{{ $bank['kode_coa'] }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-2 py-12 text-center text-slate-500">
                            Tidak ada data rekening bank yang cocok.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif

    </div>
</x-app-layout>
