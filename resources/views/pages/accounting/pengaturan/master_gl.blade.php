<x-app-layout>
    <div class="space-y-5" x-data="{ tab: '{{ request('tab', 'gab') }}' }">

        <!-- Header Halaman -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                            Master Tipe Jurnal (GAB), Kode Bagian &amp; Sub-Akun
                        </h1>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            Konfigurasi Dinamis
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-2xl">
                        Pengaturan tipe jurnal gabungan, kode bagian kas (KI/KO), template keterangan ringkas, dan sub-akun COA per jenis iklan atau mitra.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <a href="{{ route('accounting.pengaturan.mapping') }}"
                   class="h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-xs sm:text-sm font-semibold inline-flex items-center gap-2 transition shadow-xs">
                    <span>Mapping Akun COA</span>
                </a>
                <a href="{{ route('accounting.pengaturan.coa') }}"
                   class="h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-xs sm:text-sm font-semibold inline-flex items-center gap-2 transition shadow-xs">
                    <span>Kelola Master COA</span>
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-800 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Tab Switcher -->
        <div class="bg-white border border-slate-200 rounded-xl p-2 shadow-xs flex flex-wrap gap-2">
            <button type="button" @click="tab = 'gab'"
                    :class="tab === 'gab' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer">
                1. Tipe Jurnal (GAB &amp; Template Keterangan)
            </button>
            <button type="button" @click="tab = 'bagian'"
                    :class="tab === 'bagian' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer">
                2. Kode Bagian Kas (KI / KO)
            </button>
            <button type="button" @click="tab = 'subakun'"
                    :class="tab === 'subakun' ? 'bg-kp-blue-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer">
                3. Sub-Akun Jenis Iklan &amp; Mitra
            </button>
        </div>

        <!-- TAB 1: MASTER GAB -->
        <div x-show="tab === 'gab'" class="space-y-5">
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Daftar Tipe Jurnal (GAB) &amp; Format Keterangan</h2>
                        <p class="text-xs text-slate-500">Placeholder tersedia: <code>{dd-mm-yyyy}</code>, <code>{BULAN_TAHUN}</code>, <code>{MMM_YYYY}</code>, <code>{YYYY}</code>, <code>{PERIODE}</code>, <code>{no_jurnal}</code></p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse whitespace-nowrap">
                        <thead>
                            <tr>
                                <th class="py-3 px-3">Kode GAB</th>
                                <th class="py-3 px-3">Nama Tipe Jurnal</th>
                                <th class="py-3 px-3 text-center">JRL ID</th>
                                <th class="py-3 px-3">Nama Buku</th>
                                <th class="py-3 px-3">Prefix Nomor Bukti</th>
                                <th class="py-3 px-3">Format Keterangan</th>
                                <th class="py-3 px-3">Format Tahunan</th>
                                <th class="py-3 px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($gabMasters as $gab)
                                <tr class="hover:bg-slate-50/70">
                                    <form method="POST" action="{{ route('accounting.pengaturan.master-gl.gab.update', $gab->id) }}">
                                        @csrf
                                        @method('PUT')
                                        <td class="py-2.5 px-3 font-mono font-bold text-kp-blue-700">{{ $gab->kode_gab }}</td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="nama_gab" value="{{ $gab->nama_gab }}" required
                                                   class="h-9 px-2.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 w-44">
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <input type="number" name="jurnal_id_kode" value="{{ $gab->jurnal_id_kode }}" min="1" max="99" required
                                                   class="h-9 px-2 bg-white border border-slate-300 rounded-lg text-xs text-center font-mono w-16">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="buku_nama" value="{{ $gab->buku_nama }}"
                                                   class="h-9 px-2.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700 w-44">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="referensi_prefixes" value="{{ $gab->referensi_prefixes }}"
                                                   class="h-9 px-2.5 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-700 w-40">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="format_keterangan" value="{{ $gab->format_keterangan }}"
                                                   class="h-9 px-2.5 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-800 w-40">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="format_keterangan_tahunan" value="{{ $gab->format_keterangan_tahunan }}" placeholder="-"
                                                   class="h-9 px-2.5 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-800 w-36">
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <input type="hidden" name="is_active" value="1">
                                            <button type="submit" class="h-9 px-3 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-lg text-xs font-bold cursor-pointer transition">
                                                Simpan
                                            </button>
                                        </td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Tambah Tipe Jurnal (GAB) Baru</h3>
                <form method="POST" action="{{ route('accounting.pengaturan.master-gl.gab.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode GAB</label>
                        <input type="text" name="kode_gab" required placeholder="Misal: ADJ" class="w-full h-10 px-3 border border-slate-300 rounded-xl text-sm font-mono uppercase">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tipe Jurnal</label>
                        <input type="text" name="nama_gab" required placeholder="Jurnal Penyesuaian" class="w-full h-10 px-3 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div class="sm:col-span-1">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">JRL ID</label>
                        <input type="number" name="jurnal_id_kode" value="4" min="1" max="99" required class="w-full h-10 px-2.5 border border-slate-300 rounded-xl text-sm font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Prefix Bukti</label>
                        <input type="text" name="referensi_prefixes" placeholder="ADJ-" class="w-full h-10 px-3 border border-slate-300 rounded-xl text-sm font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Format Keterangan</label>
                        <input type="text" name="format_keterangan" placeholder="ADJ {dd-mm-yyyy}" class="w-full h-10 px-3 border border-slate-300 rounded-xl text-sm font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full h-10 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold transition cursor-pointer">
                            + Tambah GAB
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TAB 2: MASTER KODE BAGIAN KAS -->
        <div x-show="tab === 'bagian'" x-cloak class="space-y-5">
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50">
                    <h2 class="text-sm font-bold text-slate-900">Master Kode Bagian Kas Masuk (KI) &amp; Kas Keluar (KO)</h2>
                    <p class="text-xs text-slate-500">Kode bagian ini menentukan nomor bukti otomatis (contoh: <code>KI-01-...</code>, <code>KI-02-...</code>, <code>KO-09-...</code>, <code>KO-17-...</code>) serta mapping ke tipe GAB.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse whitespace-nowrap">
                        <thead>
                            <tr>
                                <th class="py-3 px-3 text-center">Kode</th>
                                <th class="py-3 px-3">Nama Bagian</th>
                                <th class="py-3 px-3">Nama Divisi Resmi</th>
                                <th class="py-3 px-3">Alias Divisi</th>
                                <th class="py-3 px-3">Arah</th>
                                <th class="py-3 px-3">GAB KI</th>
                                <th class="py-3 px-3">GAB KO</th>
                                <th class="py-3 px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($bagianMasters as $bg)
                                <tr class="hover:bg-slate-50/70">
                                    <form method="POST" action="{{ route('accounting.pengaturan.master-gl.bagian.update', $bg->id) }}">
                                        @csrf
                                        @method('PUT')
                                        <td class="py-2.5 px-3 text-center font-mono font-bold text-kp-blue-700">{{ $bg->kode_bagian }}</td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="nama_bagian" value="{{ $bg->nama_bagian }}" required class="h-9 px-2.5 border border-slate-300 rounded-lg text-xs w-48">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="nama_divisi" value="{{ $bg->nama_divisi }}" required class="h-9 px-2.5 border border-slate-300 rounded-lg text-xs w-40">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="divisi_aliases" value="{{ $bg->divisi_aliases }}" class="h-9 px-2.5 border border-slate-300 rounded-lg text-xs font-mono w-40">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <select name="arah" class="h-9 px-2 border border-slate-300 rounded-lg text-xs">
                                                <option value="BOTH" {{ $bg->arah === 'BOTH' ? 'selected' : '' }}>KI &amp; KO</option>
                                                <option value="KI" {{ $bg->arah === 'KI' ? 'selected' : '' }}>Hanya KI</option>
                                                <option value="KO" {{ $bg->arah === 'KO' ? 'selected' : '' }}>Hanya KO</option>
                                            </select>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="kode_gab_ki" value="{{ $bg->kode_gab_ki }}" class="h-9 px-2 border border-slate-300 rounded-lg text-xs font-mono w-20 uppercase">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text" name="kode_gab_ko" value="{{ $bg->kode_gab_ko }}" class="h-9 px-2 border border-slate-300 rounded-lg text-xs font-mono w-20 uppercase">
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <input type="hidden" name="is_active" value="1">
                                            <button type="submit" class="h-9 px-3 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-lg text-xs font-bold cursor-pointer transition">
                                                Simpan
                                            </button>
                                        </td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Tambah Kode Bagian Baru</h3>
                <form method="POST" action="{{ route('accounting.pengaturan.master-gl.bagian.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Bagian</label>
                        <input type="text" name="kode_bagian" required placeholder="Misal: 19" class="w-full h-10 px-3 border border-slate-300 rounded-xl text-sm font-mono">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bagian</label>
                        <input type="text" name="nama_bagian" required placeholder="Event & Sponsorship" class="w-full h-10 px-3 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Divisi</label>
                        <input type="text" name="nama_divisi" required placeholder="Divisi Event" class="w-full h-10 px-3 border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Arah</label>
                        <select name="arah" class="w-full h-10 px-3 border border-slate-300 rounded-xl text-sm">
                            <option value="BOTH">KI &amp; KO</option>
                            <option value="KI">Hanya KI</option>
                            <option value="KO">Hanya KO</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full h-10 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold transition cursor-pointer">
                            + Tambah Bagian
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TAB 3: SUB-AKUN COA PER JENIS IKLAN & MITRA -->
        <div x-show="tab === 'subakun'" x-cloak>
            <form method="POST" action="{{ route('accounting.pengaturan.master-gl.sub-akun.update') }}" class="space-y-5">
                @csrf

                <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Sub-Akun COA Pendapatan per Jenis Iklan</h2>
                            <p class="text-xs text-slate-500">Opsional: bila diisi, jurnal penjualan iklan (JP_I) langsung membukukan pendapatan ke akun jenis iklan ini (mis. Display, Kolom, Ucapan).</p>
                        </div>
                        <span class="text-xs font-mono text-slate-500">{{ $jenisIklanList->count() }} Jenis</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($jenisIklanList as $ji)
                            <div class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                                <div class="min-w-0 lg:w-1/2">
                                    <div class="text-sm font-bold text-slate-900">{{ $ji->nama_jenis }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $ji->kode_jenis }} &bull; {{ $ji->kategoriMedia->nama_kategori ?? 'Umum' }}</div>
                                </div>
                                <div class="lg:w-1/2">
                                    <select name="jenis_iklan_coa[{{ $ji->id }}]" data-placeholder="Gunakan default kanal..." class="js-coa-select w-full h-10 px-3 border border-slate-300 rounded-xl text-sm font-mono">
                                        <option value="">-- Gunakan Default Kanal (Pendapatan Iklan) --</option>
                                        @foreach($daftarAkun as $akun)
                                            <option value="{{ $akun->kode_perkiraan }}" {{ $ji->kode_coa_pendapatan === $akun->kode_perkiraan ? 'selected' : '' }}>
                                                {{ $akun->kode_perkiraan }} — {{ $akun->nama_perkiraan }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if($agenList->isNotEmpty())
                <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Sub-Akun COA Piutang per Agen Sirkulasi</h2>
                            <p class="text-xs text-slate-500">Opsional: isi jika agen tertentu memakai sub-akun piutang khusus (contoh: <code>1.00.04.01.01.00.0002</code>).</p>
                        </div>
                        <span class="text-xs font-mono text-slate-500">{{ $agenList->count() }} Agen</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($agenList as $ag)
                            <div class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                                <div class="min-w-0 lg:w-1/2">
                                    <div class="text-sm font-bold text-slate-900">{{ $ag->nama_agen }}</div>
                                    <div class="text-xs text-slate-500 font-mono">Kode Agen: {{ $ag->kode_agen }} &bull; {{ $ag->wilayah }}</div>
                                </div>
                                <div class="lg:w-1/2">
                                    <select name="agen_coa_piutang[{{ $ag->id }}]" data-placeholder="Gunakan default Piutang Sirkulasi..." class="js-coa-select w-full h-10 px-3 border border-slate-300 rounded-xl text-sm font-mono">
                                        <option value="">-- Gunakan Default Piutang Sirkulasi --</option>
                                        @foreach($daftarAkun as $akun)
                                            <option value="{{ $akun->kode_perkiraan }}" {{ $ag->kode_coa_piutang === $akun->kode_perkiraan ? 'selected' : '' }}>
                                                {{ $akun->kode_perkiraan }} — {{ $akun->nama_perkiraan }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="flex justify-end">
                    <button type="submit" class="h-11 px-6 bg-kp-blue-600 hover:bg-kp-blue-700 text-white rounded-xl text-sm font-bold shadow-xs transition cursor-pointer">
                        Simpan Pemetaan Sub-Akun COA
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
