<x-app-layout>
    <div class="space-y-5">

        <!-- Header Halaman (Palet 60-30-10 & Standar Iklan) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan" class="h-9 sm:h-10 w-auto object-contain shrink-0" onerror="this.src='{{ asset('images/kabarpriangan.png') }}'">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                        Mapping Akun COA
                    </h1>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 mt-0.5 truncate max-w-xl">
                        Pengaturan akun perkiraan default untuk jurnal otomatis.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('accounting.pengaturan.master-gl') }}"
                   class="h-10 px-4 bg-kp-blue-50 hover:bg-kp-blue-100 border border-kp-blue-200 text-kp-blue-700 rounded-xl text-xs sm:text-sm font-semibold inline-flex items-center transition shadow-2xs whitespace-nowrap">
                    <span>Master GL</span>
                </a>
                <a href="{{ route('accounting.pengaturan.coa') }}"
                   class="h-10 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 rounded-xl text-xs sm:text-sm font-semibold inline-flex items-center transition shadow-2xs whitespace-nowrap">
                    <span>Master COA</span>
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-800 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('accounting.pengaturan.mapping.update') }}" class="space-y-5">
            @csrf

            @foreach($mappings->groupBy('kategori_modul') as $modul => $items)
                <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">
                            {{ $modul }}
                        </h2>
                        <span class="text-xs font-semibold text-slate-500 font-mono tabular-nums">{{ $items->count() }} Akun</span>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach($items as $map)
                            <div class="px-5 py-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 hover:bg-slate-50/60 transition">
                                <div class="min-w-0 lg:w-1/2" title="{{ $map->keterangan }}">
                                    <span class="text-sm font-semibold text-slate-800">{{ $map->label }}</span>
                                </div>

                                <div class="lg:w-1/2">
                                    <select name="mappings[{{ $map->id }}]"
                                            data-placeholder="Cari kode atau nama akun..."
                                            class="js-coa-select w-full h-11 px-3.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 font-mono tabular-nums focus:outline-none focus:border-kp-blue-600 transition">
                                        @if(!in_array($map->kode_perkiraan, $coaCodes ?? [], true))
                                            <option value="{{ $map->kode_perkiraan }}" selected>
                                                {{ $map->kode_perkiraan }} — {{ $map->nama_perkiraan }}
                                            </option>
                                        @endif
                                        @foreach($daftarAkun as $akun)
                                            <option value="{{ $akun->kode_perkiraan }}" {{ $map->kode_perkiraan === $akun->kode_perkiraan ? 'selected' : '' }}>
                                                {{ $akun->kode_perkiraan }} — {{ $akun->nama_perkiraan }} ({{ $akun->bidang_singkat }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="flex justify-end">
                <button type="submit" class="h-11 px-6 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white rounded-xl text-sm font-bold shadow-xs transition cursor-pointer">
                    Simpan Mapping
                </button>
            </div>
        </form>

    </div>
</x-app-layout>
