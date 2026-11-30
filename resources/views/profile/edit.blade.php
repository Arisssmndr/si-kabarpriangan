<x-app-layout>
    <div class="space-y-5">

        @php
            $initials = collect(explode(' ', trim($user->name)))
                ->filter()
                ->map(fn($part) => strtoupper(substr($part, 0, 1)))
                ->take(2)
                ->implode('') ?: 'KP';

            $employeeCode = 'NIP-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
            $roleLabel = $user->role_label ?? 'Pegawai';
            $statusLabel = $user->isActive() ? 'Aktif' : ucfirst($user->status ?? 'Aktif');
            $userRole = strtolower(trim((string) $user->role));
        @endphp

        <!-- 1. Header KOP Identitas Pegawai (Palet 60-30-10 & Standar ERP Korporat) -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    @if($user->foto_url)
                        <img src="{{ $user->foto_url }}" alt="{{ $user->name }}" class="w-14 h-14 rounded-xl object-cover shrink-0 border border-slate-200 shadow-2xs">
                    @else
                        <div class="w-14 h-14 rounded-xl bg-kp-blue-600 text-white font-bold text-lg flex items-center justify-center shrink-0 shadow-xs tracking-wider">
                            {{ $initials }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl font-bold text-slate-900 tracking-tight truncate">
                                {{ $user->name }}
                            </h1>
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                {{ $roleLabel }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-300 font-mono tabular-nums">
                                {{ $employeeCode }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1 truncate">
                            {{ $user->email }} &bull; PT. Berkah Pikiran Rakyat (Harian Umum Kabar Priangan)
                        </p>
                    </div>
                </div>

                <!-- Ringkasan Status Akun, Sesi & Perangkat -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 shrink-0 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                    <div class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        <span class="block text-[11px] font-medium text-slate-500">Status Sesi</span>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="w-2 h-2 rounded-full {{ $user->isOnline() ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            <span class="text-xs font-bold text-slate-800">{{ $user->last_seen_text }}</span>
                        </div>
                    </div>
                    <div class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        <span class="block text-[11px] font-medium text-slate-500">Login Terakhir</span>
                        <span class="text-xs font-bold text-slate-900 font-mono tabular-nums mt-0.5 block truncate">
                            {{ $user->formatted_last_login }}
                        </span>
                    </div>
                    <div class="col-span-2 sm:col-span-1 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        <span class="block text-[11px] font-medium text-slate-500">Perangkat &amp; IP</span>
                        <span class="text-xs font-bold text-slate-900 font-mono tabular-nums mt-0.5 block truncate">
                            {{ $user->resolved_last_login_ip }}
                        </span>
                        <span class="text-[10px] text-slate-500 block truncate">
                            {{ $user->resolved_last_login_device }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        @if (session('status') === 'profile-updated')
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 font-semibold rounded-xl text-xs flex items-center gap-2 shadow-2xs">
                <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Data profil pegawai berhasil diperbarui.</span>
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div class="p-3.5 bg-kp-blue-50 border border-kp-blue-200 text-kp-blue-700 font-semibold rounded-xl text-xs flex items-center gap-2 shadow-2xs">
                <svg class="w-4 h-4 text-kp-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Kata sandi akun berhasil diperbarui.</span>
            </div>
        @endif

        <!-- 2. Grid Layout 2 Kolom (7 Kiri : 5 Kanan) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            <!-- Kolom Kiri (7 Kolom): Form Profil & Sandi -->
            <div class="lg:col-span-7 space-y-5">

                <!-- Form Informasi Akun Pegawai -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                    <div class="pb-3 mb-4 border-b border-slate-100">
                        <h2 class="text-sm font-bold text-slate-900">Informasi Akun Pegawai</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Identitas resmi yang tercatat pada sistem otorisasi dan jejak audit transaksi.</p>
                    </div>

                    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
                        @csrf
                        @method('patch')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap Pegawai</label>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                                       placeholder="Nama lengkap"
                                       class="w-full h-11 px-3.5 text-sm text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs transition">
                                @error('name')
                                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Kerja Resmi</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                                       placeholder="nama@kabarpriangan.com"
                                       class="w-full h-11 px-3.5 text-sm text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs transition">
                                @error('email')
                                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="telepon" class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Telepon / WhatsApp</label>
                                <input id="telepon" name="telepon" type="text" value="{{ old('telepon', $user->telepon) }}"
                                       placeholder="0812-xxxx-xxxx"
                                       class="w-full h-11 px-3.5 text-sm font-mono tabular-nums text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs transition">
                                @error('telepon')
                                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Divisi / Hak Akses</label>
                                <input type="text" value="{{ $roleLabel }}" readonly
                                       class="w-full h-11 px-3.5 text-sm font-semibold text-slate-700 bg-slate-100 border border-slate-300 rounded-xl cursor-not-allowed">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kantor Operasional Perusahaan</label>
                                <input type="text" value="Kantor Pusat Tasikmalaya &bull; PT. Berkah Pikiran Rakyat (Harian Umum Kabar Priangan)" readonly
                                       class="w-full h-11 px-3.5 text-xs font-medium text-slate-600 bg-slate-100 border border-slate-300 rounded-xl cursor-not-allowed">
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end">
                            <button type="submit" class="h-11 px-5 bg-kp-blue-600 hover:bg-kp-blue-700 active:bg-kp-blue-800 text-white text-sm font-bold rounded-xl shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Form Ubah Kata Sandi -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                    <div class="pb-3 mb-4 border-b border-slate-100">
                        <h2 class="text-sm font-bold text-slate-900">Keamanan &amp; Kata Sandi</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Gunakan kombinasi huruf dan angka minimal 8 karakter untuk menjaga keamanan otorisasi data transaksi.</p>
                    </div>

                    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
                        @csrf
                        @method('put')

                        <div>
                            <label for="update_password_current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Saat Ini</label>
                            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                                   placeholder="Masukkan kata sandi saat ini"
                                   class="w-full h-11 px-3.5 text-sm text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs transition">
                            @if($errors->updatePassword->has('current_password'))
                                <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updatePassword->first('current_password') }}</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="update_password_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                                <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                                       placeholder="Minimal 8 karakter"
                                       class="w-full h-11 px-3.5 text-sm text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs transition">
                                @if($errors->updatePassword->has('password'))
                                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updatePassword->first('password') }}</p>
                                @endif
                            </div>

                            <div>
                                <label for="update_password_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                                <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                                       placeholder="Ulangi kata sandi baru"
                                       class="w-full h-11 px-3.5 text-sm text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-kp-blue-600 focus:ring-1 focus:ring-kp-blue-600 shadow-2xs transition">
                                @if($errors->updatePassword->has('password_confirmation'))
                                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updatePassword->first('password_confirmation') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end">
                            <button type="submit" class="h-11 px-5 bg-slate-900 hover:bg-slate-800 active:bg-slate-950 text-white text-sm font-bold rounded-xl shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span>Perbarui Kata Sandi</span>
                            </button>
                        </div>
                    </form>
                </div>

            </div>

            <!-- Kolom Kanan (5 Kolom): Ringkasan Kinerja, Hak Akses, & Log Aktivitas -->
            <div class="lg:col-span-5 space-y-5">

                <!-- 1. Ringkasan Kinerja & Parameter Operasional (Adaptif per Role) -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                    <div class="pb-3 mb-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Ringkasan Operasional</h2>
                        <span class="text-xs font-semibold text-slate-500 font-mono tabular-nums">{{ now()->translatedFormat('F Y') }}</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 mb-4">
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <span class="block text-[11px] font-medium text-slate-500 truncate">{{ $stats['stat_1_label'] ?? 'Aktivitas 1' }}</span>
                            <span class="text-lg font-bold text-slate-900 font-mono tabular-nums mt-0.5 block">{{ is_numeric($stats['stat_1_value'] ?? null) ? number_format($stats['stat_1_value']) : ($stats['stat_1_value'] ?? '0') }}</span>
                        </div>
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <span class="block text-[11px] font-medium text-slate-500 truncate">{{ $stats['stat_2_label'] ?? 'Aktivitas 2' }}</span>
                            <span class="text-lg font-bold text-slate-900 font-mono tabular-nums mt-0.5 block">{{ is_numeric($stats['stat_2_value'] ?? null) ? number_format($stats['stat_2_value']) : ($stats['stat_2_value'] ?? '0') }}</span>
                        </div>
                        <div class="p-3 bg-kp-blue-50 border border-kp-blue-200 rounded-xl">
                            <span class="block text-[11px] font-medium text-kp-blue-700 truncate">{{ $stats['stat_3_label'] ?? 'Parameter' }}</span>
                            <span class="text-lg font-bold text-kp-blue-700 font-mono tabular-nums mt-0.5 block truncate">{{ is_numeric($stats['stat_3_value'] ?? null) ? number_format($stats['stat_3_value']) : ($stats['stat_3_value'] ?? '-') }}</span>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs pt-2 border-t border-slate-100">
                        <div class="flex items-center justify-between py-1">
                            <span class="text-slate-500">Batas Waktu Cut-Off Harian</span>
                            <span class="font-mono tabular-nums font-semibold text-slate-900">{{ $stats['jam_cutoff'] ?? '14:00' }} WIB</span>
                        </div>
                        <div class="flex items-center justify-between py-1">
                            <span class="text-slate-500">Tarif PPN Standar Sistem</span>
                            <span class="font-mono tabular-nums font-semibold text-slate-900">{{ $stats['ppn_persen'] ?? 11 }}%</span>
                        </div>
                        <div class="flex items-center justify-between py-1">
                            <span class="text-slate-500">Status Akun Pegawai</span>
                            <span class="font-semibold text-kp-blue-700">{{ $statusLabel }}</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Otorisasi Modul Sistem (Adaptif Sesuai Divisi/Role Pegawai) -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs">
                    <div class="pb-3 mb-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Hak Akses Modul</h2>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                            {{ $roleLabel }}
                        </span>
                    </div>

                    <div class="space-y-2 text-xs">
                        @if($userRole === 'accounting')
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Jurnal Umum &amp; Buku Besar (GL)</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Verifikasi Beban Kas &amp; Aset Tetap</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Penarikan Omset Iklan &amp; Sirkulasi</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Laporan Keuangan &amp; Tutup Buku</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                        @elseif($userRole === 'sirkulasi')
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Manajemen Agen &amp; Jatah Koran</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Verifikasi Retur Koran (BAPR)</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Faktur Bulanan &amp; Piutang Agen</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Cut-Off &amp; Memo Buka Data Sirkulasi</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                        @elseif($userRole === 'kasir')
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Penerimaan Kasir &amp; BKM</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Pengeluaran Beban &amp; BKK</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Validasi Setoran BSK Inkaso</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Tutup Shift Kasir Harian</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                        @elseif($userRole === 'inkaso' || $userRole === 'petugas_inkaso')
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Portal Mobile Penagihan Lapangan</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Surat Penugasan Resmi &amp; Faktur</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Kwitansi Penagihan Lapangan</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Buku Setoran Kasir (BSK &amp; QR)</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                        @else
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Order Iklan Koran, Online, &amp; TV</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Dummy Pracetak &amp; Memo Cut-Off</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Kwitansi Kasir &amp; Pelunasan</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <span class="font-semibold text-slate-800">Laporan Pemuatan &amp; Omset Iklan</span>
                                <span class="px-2 py-0.5 rounded-md bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200 font-semibold">Akses Penuh</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- 3. Riwayat Aktivitas & Sesi Terakhir -->
                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                    <div class="px-4 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Riwayat Aktivitas Terakhir</h2>
                        <span class="text-xs text-slate-500 font-medium">5 Log Terakhir</span>
                    </div>

                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($recentLogs ?? [] as $log)
                            <div class="px-4 py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800 truncate">
                                        {{ $log->description ?: str_replace('_', ' ', strtoupper($log->action)) }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-0.5 font-mono tabular-nums">
                                        IP: {{ $log->resolved_ip }} &bull; {{ $log->device_name }} ({{ $log->browser_name }})
                                    </p>
                                </div>
                                <span class="text-[11px] text-slate-500 font-mono tabular-nums whitespace-nowrap shrink-0">
                                    {{ $log->created_at ? $log->created_at->format('d/m H:i') : '-' }}
                                </span>
                            </div>
                        @empty
                            <div class="px-4 py-4 text-xs text-slate-500">
                                Sesi aktif tercatat pada {{ now()->format('d/m/Y H:i') }} ({{ request()->ip() }}).
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
