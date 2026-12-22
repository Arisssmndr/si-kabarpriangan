<x-app-layout>
    <div class="space-y-5" x-data="{
        showTambahModal: false,
        showEditModal: false,
        editData: { kode: '', nama: '', inisial: '', keterangan: '', tipe: 'Komersil' }
    }">

        <!-- Header Halaman (Standar Divisi Iklan, 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Wilayah Pemasaran
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Pengelolaan {{ $wilayahList->count() }} zona pemasaran sirkulasi dan pemetaan distribusi Kabar Priangan.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <button type="button"
                        @click="showTambahModal = true"
                        class="inline-flex items-center gap-2 h-10 px-4 bg-white hover:bg-kp-blue-50 border border-kp-blue-600 text-kp-blue-700 text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Wilayah</span>
                </button>
                <a href="{{ route('sirkulasi.cetak.pemasaran', ['tab' => 'rekap-wilayah']) }}"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs hover:shadow transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Laporan Wilayah</span>
                </a>
            </div>
        </div>

        <!-- Ringkasan KPI Wilayah (60-30-10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Zona Distribusi</span>
                <p class="text-2xl font-bold text-slate-900 mt-1 font-mono tabular-nums">
                    {{ $wilayahList->count() }} <span class="text-xs font-sans font-normal text-slate-500">Wilayah</span>
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Titik Agen</span>
                <p class="text-2xl font-bold text-kp-blue-700 mt-1 font-mono tabular-nums">
                    {{ number_format($totalAgen, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-slate-500">Titik</span>
                </p>
            </div>
        </div>

        <!-- Tabel Wilayah Pemasaran (Standar Divisi Iklan, 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-16">Kode</th>
                            <th class="py-3 px-3.5 text-center w-24">Inisial</th>
                            <th class="py-3 px-3.5">Nama Wilayah</th>
                            <th class="py-3 px-3.5">Wilayah Cakupan</th>
                            <th class="py-3 px-3.5 text-center">Jenis Wilayah</th>
                            <th class="py-3 px-3.5 text-center">Jumlah Agen</th>
                            <th class="py-3 px-3.5 text-center w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($wilayahList as $w)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center font-mono font-bold text-kp-blue-700 text-sm whitespace-nowrap">
                                    {{ $w->kode }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-mono font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                        {{ $w->inisial }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900 whitespace-nowrap">
                                    {{ $w->nama }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 text-sm leading-relaxed min-w-[240px]">
                                    {{ $w->keterangan }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    @if($w->tipe === 'Komersil')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                            Komersil
                                        </span>
                                    @elseif($w->tipe === 'Non-Komersil (Gratis)')
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Non-Komersil
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                            Insidentil
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap font-mono font-semibold text-slate-900 tabular-nums">
                                    {{ $w->total_agen }} titik
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap"
                                    x-data="{ open: false }"
                                    :class="{ 'relative z-50': open }">
                                    <div class="relative inline-block text-left" @click.outside="open = false">
                                        <button type="button"
                                                @click="open = !open"
                                                class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition focus:outline-none cursor-pointer"
                                                :class="{ 'text-slate-900 bg-slate-100': open }"
                                                title="Pilihan Aksi">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                <circle cx="12" cy="5" r="1.5" />
                                                <circle cx="12" cy="12" r="1.5" />
                                                <circle cx="12" cy="19" r="1.5" />
                                            </svg>
                                        </button>

                                        <div x-cloak
                                             x-show="open"
                                             x-transition:enter="transition ease-out duration-150"
                                             x-transition:enter-start="opacity-0 scale-95"
                                             x-transition:enter-end="opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-100"
                                             x-transition:leave-start="opacity-100 scale-100"
                                             x-transition:leave-end="opacity-0 scale-95"
                                             class="absolute right-0 {{ $loop->remaining < 2 && $loop->count > 2 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }} w-48 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 focus:outline-none text-left">

                                            <a href="{{ route('sirkulasi.tabel.agen', ['wilayah' => $w->kode]) }}"
                                               @click="open = false"
                                               class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Lihat Daftar Agen</span>
                                            </a>

                                            <a href="{{ route('sirkulasi.cetak.alamat-agen', ['wilayah' => $w->kode]) }}"
                                               @click="open = false"
                                               class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                <span>Cetak Direktori</span>
                                            </a>

                                            <div class="h-px bg-slate-100 my-1"></div>

                                            <button type="button"
                                                    @click="open = false; editData = { kode: @js($w->kode), nama: @js($w->nama), inisial: @js($w->inisial), keterangan: @js($w->keterangan), tipe: @js($w->tipe) }; showEditModal = true;"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 rounded-lg transition text-left cursor-pointer">
                                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit Wilayah</span>
                                            </button>

                                            <form method="POST" action="{{ route('sirkulasi.tabel.wilayah.destroy', $w->kode) }}"
                                                  onsubmit="return confirmSubmit(this, event, { title: 'Hapus Wilayah?', text: 'Hapus wilayah {{ $w->nama }} dari daftar pemasaran?', theme: 'rose', icon: 'trash', confirmText: 'Ya, Hapus' })">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50 rounded-lg transition text-left cursor-pointer">
                                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    <span>Hapus Wilayah</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 border-t-2 border-slate-200 font-semibold text-slate-900 text-sm whitespace-nowrap">
                        <tr>
                            <td colspan="5" class="py-3.5 px-3.5 uppercase text-xs font-bold text-slate-700">
                                Total {{ $wilayahList->count() }} Wilayah Pemasaran
                            </td>
                            <td class="py-3.5 px-3.5 text-center font-mono tabular-nums">
                                {{ number_format($totalAgen, 0, ',', '.') }} titik
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Wilayah -->
        <div x-cloak x-show="showTambahModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
            <div @click.outside="showTambahModal = false" class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Tambah Wilayah Pemasaran</h3>
                    <button type="button" @click="showTambahModal = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('sirkulasi.tabel.wilayah.store') }}"
                      onsubmit="return confirmSubmit(this, event, { title: 'Simpan Wilayah Baru?', text: 'Pastikan kode dan nama wilayah sudah sesuai.', theme: 'blue', icon: 'info', confirmText: 'Ya, Simpan' })"
                      class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode <span class="text-rose-500">*</span></label>
                            <input type="text" name="kode" required placeholder="11" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Inisial Nota <span class="text-rose-500">*</span></label>
                            <input type="text" name="inisial" required maxlength="30" placeholder="T / KT / BDG" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Wilayah <span class="text-rose-500">*</span></label>
                            <select name="tipe" required class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                                <option value="Komersil">Komersil</option>
                                <option value="Non-Komersil (Gratis)">Non-Komersil (Gratis)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Wilayah <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama" required placeholder="Contoh: Majalengka" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cakupan / Keterangan</label>
                        <textarea name="keterangan" rows="2" class="w-full p-2.5 bg-white border border-slate-300 rounded-xl text-sm" placeholder="Wilayah Distribusi..."></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="showTambahModal = false" class="h-10 px-4 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold rounded-xl cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Wilayah -->
        <div x-cloak x-show="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
            <div @click.outside="showEditModal = false" class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Edit Wilayah <span class="font-mono text-kp-blue-700" x-text="editData.kode"></span></h3>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="POST" :action="'{{ url('/sirkulasi/tabel/wilayah') }}/' + editData.kode"
                      onsubmit="return confirmSubmit(this, event, { title: 'Simpan Perubahan Wilayah?', text: 'Perubahan wilayah akan langsung diperbarui.', theme: 'blue', icon: 'info', confirmText: 'Ya, Simpan' })"
                      class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Wilayah <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama" required x-model="editData.nama" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Inisial Nota <span class="text-rose-500">*</span></label>
                            <input type="text" name="inisial" required maxlength="30" x-model="editData.inisial" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Wilayah <span class="text-rose-500">*</span></label>
                        <select name="tipe" required x-model="editData.tipe" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                            <option value="Komersil">Komersil</option>
                            <option value="Non-Komersil (Gratis)">Non-Komersil (Gratis)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cakupan / Keterangan</label>
                        <textarea name="keterangan" rows="2" x-model="editData.keterangan" class="w-full p-2.5 bg-white border border-slate-300 rounded-xl text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="showEditModal = false" class="h-10 px-4 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold rounded-xl cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
