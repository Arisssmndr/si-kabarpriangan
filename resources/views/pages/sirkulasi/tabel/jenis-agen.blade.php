<x-app-layout>
    <div class="space-y-5" x-data="{
        showTambahModal: false,
        showEditModal: false,
        editData: { kode: '', nama: '', sistem_distribusi: '', harga_satuan: 0, ketentuan: '', status_aturan: '' }
    }">

        <!-- Header Halaman (Standar Divisi Iklan, 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Klasifikasi &amp; Jenis Agen
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Tingkatan mitra keagenan sirkulasi, harga beli koran, dan ketentuan kartu piutang akuntansi.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <button type="button"
                        @click="showTambahModal = true"
                        class="inline-flex items-center gap-2 h-10 px-4 bg-white hover:bg-kp-blue-50 border border-kp-blue-600 text-kp-blue-700 text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Klasifikasi</span>
                </button>
                <a href="{{ route('sirkulasi.tabel.agen') }}"
                   class="inline-flex items-center gap-2 h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs hover:shadow transition cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <span>Lihat Data Agen</span>
                </a>
            </div>
        </div>

        <!-- Tabel Jenis Agen (Standar Divisi Iklan, 60-30-10) -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold text-xs whitespace-nowrap">
                        <tr>
                            <th class="py-3 px-3.5 text-center w-16">Kode</th>
                            <th class="py-3 px-3.5">Nama Jenis</th>
                            <th class="py-3 px-3.5">Sistem Distribusi</th>
                            <th class="py-3 px-3.5 text-right w-40">Harga Koran / Eks</th>
                            <th class="py-3 px-3.5">Karakteristik &amp; Mekanisme</th>
                            <th class="py-3 px-3.5 text-center">Status Sistem</th>
                            <th class="py-3 px-3.5 text-center w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($jenisList as $j)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3.5 text-center font-mono font-bold text-kp-blue-700 text-sm whitespace-nowrap">
                                    {{ $j->kode }}
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-slate-900 whitespace-nowrap">
                                    {{ $j->nama }}
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 font-normal whitespace-nowrap">
                                    {{ $j->sistem_distribusi }}
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    @if($j->harga_satuan > 0)
                                        <div class="flex justify-between items-center gap-2 max-w-[125px] ml-auto font-mono text-sm">
                                            <span class="text-slate-400 font-normal select-none">Rp</span>
                                            <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($j->harga_satuan, 0, ',', '.') }}</span>
                                        </div>
                                    @else
                                        <div class="text-right font-mono text-sm text-slate-400 font-normal">
                                            Rp 0
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-slate-600 text-sm leading-relaxed min-w-[260px]">
                                    {{ $j->ketentuan }}
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                        {{ $j->status_aturan }}
                                    </span>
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
                                             class="absolute right-0 {{ $loop->remaining < 1 && $loop->count > 1 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }} w-48 bg-white rounded-xl shadow-xl border border-slate-200 p-1.5 z-50 focus:outline-none text-left">

                                            <a href="{{ route('sirkulasi.tabel.agen', ['kategori' => $j->kode]) }}"
                                               @click="open = false"
                                               class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-kp-blue-50 hover:text-kp-blue-700 rounded-lg transition">
                                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Lihat Daftar Agen</span>
                                            </a>

                                            <div class="h-px bg-slate-100 my-1"></div>

                                            <button type="button"
                                                    @click="open = false; editData = { kode: @js($j->kode), nama: @js($j->nama), sistem_distribusi: @js($j->sistem_distribusi), harga_satuan: {{ (int) $j->harga_satuan }}, ketentuan: @js($j->ketentuan), status_aturan: @js($j->status_aturan) }; showEditModal = true;"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 rounded-lg transition text-left cursor-pointer">
                                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit Klasifikasi</span>
                                            </button>

                                            <form method="POST" action="{{ route('sirkulasi.tabel.jenis-agen.destroy', $j->kode) }}"
                                                  onsubmit="return confirmSubmit(this, event, { title: 'Hapus Klasifikasi Agen?', text: 'Hapus klasifikasi {{ $j->nama }}?', theme: 'rose', icon: 'trash', confirmText: 'Ya, Hapus' })">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50 rounded-lg transition text-left cursor-pointer">
                                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    <span>Hapus Klasifikasi</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Klasifikasi Agen -->
        <div x-cloak x-show="showTambahModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
            <div @click.outside="showTambahModal = false" class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Tambah Klasifikasi Agen</h3>
                    <button type="button" @click="showTambahModal = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('sirkulasi.tabel.jenis-agen.store') }}"
                      onsubmit="return confirmSubmit(this, event, { title: 'Simpan Klasifikasi Baru?', text: 'Pastikan kode, nama, dan tarif klasifikasi sudah sesuai.', theme: 'blue', icon: 'info', confirmText: 'Ya, Simpan' })"
                      class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode <span class="text-rose-500">*</span></label>
                            <input type="text" name="kode" required placeholder="22" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Jenis <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama" required placeholder="Contoh: Agen Khusus" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Harga / Eks (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number" name="harga_satuan" min="0" required value="3000" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Sistem</label>
                            <input type="text" name="status_aturan" value="Aktif" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sistem Distribusi</label>
                        <input type="text" name="sistem_distribusi" placeholder="Drop Point / Eceran..." class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Karakteristik &amp; Ketentuan</label>
                        <textarea name="ketentuan" rows="2" class="w-full p-2.5 bg-white border border-slate-300 rounded-xl text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="showTambahModal = false" class="h-10 px-4 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 bg-kp-blue-600 hover:bg-kp-blue-700 text-white text-sm font-bold rounded-xl cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Klasifikasi Agen -->
        <div x-cloak x-show="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
            <div @click.outside="showEditModal = false" class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Edit Klasifikasi <span class="font-mono text-kp-blue-700" x-text="editData.kode"></span></h3>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="POST" :action="'{{ url('/sirkulasi/tabel/jenis-agen') }}/' + editData.kode"
                      onsubmit="return confirmSubmit(this, event, { title: 'Simpan Perubahan Klasifikasi?', text: 'Perubahan klasifikasi agen akan langsung disimpan.', theme: 'blue', icon: 'info', confirmText: 'Ya, Simpan' })"
                      class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Jenis <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama" required x-model="editData.nama" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Harga / Eks (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number" name="harga_satuan" min="0" required x-model="editData.harga_satuan" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Sistem</label>
                            <input type="text" name="status_aturan" x-model="editData.status_aturan" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sistem Distribusi</label>
                        <input type="text" name="sistem_distribusi" x-model="editData.sistem_distribusi" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Karakteristik &amp; Ketentuan</label>
                        <textarea name="ketentuan" rows="2" x-model="editData.ketentuan" class="w-full p-2.5 bg-white border border-slate-300 rounded-xl text-sm"></textarea>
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
