<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">

    <title>SIKAPRI - PT Berkah Pikiran Rakyat</title>
    <link rel="icon" href="{{ asset('kabarpriangan.png') }}" type="image/png">

    <!-- Tipografi Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }

        /* 60% Dominan: Latar Bersih */
        .kp-canvas-clean {
            background-color: #F8FAFC;
            background: radial-gradient(circle at 10% 15%, rgba(10, 114, 172, 0.05) 0%, transparent 50%),
                        radial-gradient(circle at 90% 85%, rgba(14, 82, 123, 0.06) 0%, transparent 50%),
                        #F8FAFC;
        }

        /* 10% Aksen: Tombol Aksi Utama Biru Kabar Priangan */
        .kp-btn-action {
            background: linear-gradient(135deg, #0A72AC 0%, #085C8D 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 10px 25px -5px rgba(10, 114, 172, 0.35);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .kp-btn-action:hover {
            background: linear-gradient(135deg, #085C8D 0%, #06456B 100%) !important;
            box-shadow: 0 14px 28px -5px rgba(10, 114, 172, 0.45);
            transform: translateY(-2px);
        }
        .kp-btn-action:active {
            transform: translateY(0);
        }

        /* Lintasan Role Bergerak Kontinu (Berhenti Saat Hover) */
        .kp-marquee-wrap {
            overflow: hidden;
            width: 100%;
            -webkit-mask-image: linear-gradient(to right, transparent 0%, #000 6%, #000 94%, transparent 100%);
            mask-image: linear-gradient(to right, transparent 0%, #000 6%, #000 94%, transparent 100%);
        }
        .kp-marquee-track {
            display: flex;
            align-items: center;
            width: max-content;
            gap: 0.5rem;
            animation: kp-marquee-scroll 30s linear infinite;
            will-change: transform;
        }
        .kp-marquee-wrap:hover .kp-marquee-track {
            animation-play-state: paused;
        }
        @keyframes kp-marquee-scroll {
            0% {
                transform: translateX(0);
            }
            100% {
                transform: translateX(-50%);
            }
        }
    </style>
</head>

<body class="kp-canvas-clean text-slate-900 min-h-screen flex flex-col justify-center items-center p-4 sm:p-6 lg:p-10 font-sans antialiased selection:bg-[#0A72AC] selection:text-white relative">

    <div class="w-full max-w-5xl my-auto transition-all duration-300">
        <main class="flex flex-col-reverse lg:flex-row bg-white rounded-3xl shadow-[0_20px_50px_-15px_rgba(15,23,42,0.1),0_1px_3px_rgba(0,0,0,0.04)] border border-slate-200/90 overflow-hidden">

            <!-- PANEL KIRI -->
            <div class="flex-1 min-w-0 p-8 sm:p-12 lg:p-14 flex flex-col justify-between">

                <div>
                    <!-- Header Logo Murni Tanpa Kotak Pembungkus -->
                    <div class="flex items-center gap-3.5 mb-8">
                        <img src="{{ asset('images/kabarpriangan.png') }}"
                             alt="Logo Kabar Priangan"
                             class="w-11 h-11 object-contain shrink-0"
                             onerror="this.src='{{ asset('logo.png') }}'">
                        <div>
                            <p class="text-lg font-extrabold text-slate-900 tracking-tight leading-tight">
                                SIKAPRI
                            </p>
                            <p class="text-xs font-semibold text-[#0A72AC] tracking-wide uppercase">
                                PT Berkah Pikiran Rakyat
                            </p>
                        </div>
                    </div>

                    <!-- Hierarki Judul & Identitas Resmi -->
                    <h1 class="text-3xl sm:text-4xl lg:text-[40px] font-black text-slate-900 leading-[1.15] tracking-tight mb-3">
                        Harian Umum <br>
                        <span class="text-[#0A72AC]">Kabar Priangan</span>
                    </h1>

                    <p class="text-slate-700 text-sm sm:text-base font-semibold leading-snug mb-1.5">
                        PT Berkah Pikiran Rakyat
                    </p>
                    <p class="text-slate-500 text-xs sm:text-sm leading-relaxed mb-7 max-w-md font-normal">
                        Jl. Dr. Soekardjo No. 70, Kel. Tawangsari, Kec. Tawang, Kota Tasikmalaya, Jawa Barat 46112
                    </p>

                    <!-- Lintasan 13 Role Bergerak Kontinu (Pause saat Hover) -->
                    @php
                        $rolesList = [
                            'Divisi Iklan',
                            'Divisi Sirkulasi',
                            'Divisi Kasir',
                            'Divisi Akuntansi',
                            'Divisi Faktur',
                            'Divisi Anggaran',
                            'Divisi Inkaso',
                            'Divisi Keuangan',
                            'Divisi Redaksi',
                            'Teknik Redaksi',
                            'Umum & SDM',
                            'Pimpinan',
                            'Divisi Online',
                        ];
                    @endphp
                    <div class="kp-marquee-wrap mb-8 py-1" title="Arahkan kursor untuk berhenti">
                        <div class="kp-marquee-track">
                            @foreach ($rolesList as $roleName)
                                <span class="px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-800 text-xs font-semibold border border-slate-200/90 whitespace-nowrap select-none hover:bg-[#0A72AC]/10 hover:text-[#0A72AC] hover:border-[#0A72AC]/30 transition-colors">
                                    {{ $roleName }}
                                </span>
                            @endforeach
                            @foreach ($rolesList as $roleName)
                                <span aria-hidden="true" class="px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-800 text-xs font-semibold border border-slate-200/90 whitespace-nowrap select-none hover:bg-[#0A72AC]/10 hover:text-[#0A72AC] hover:border-[#0A72AC]/30 transition-colors">
                                    {{ $roleName }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Tombol Aksi Utama -->
                    <div x-data="{ isNavigating: false }"
                         x-init="window.addEventListener('pageshow', () => { isNavigating = false })">
                        @auth
                            <a href="{{ route('dashboard') }}"
                               @click="isNavigating = true"
                               :class="isNavigating ? 'opacity-85 pointer-events-none cursor-wait' : ''"
                               class="kp-btn-action inline-flex items-center justify-center gap-3 px-8 py-3.5 font-bold text-sm rounded-xl transition duration-150">
                                <span x-show="!isNavigating" class="inline-flex items-center gap-2.5">
                                    <span>Buka Dashboard</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </span>
                                <span x-show="isNavigating" x-cloak class="inline-flex items-center gap-2.5">
                                    <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>Membuka Dashboard...</span>
                                </span>
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               @click="isNavigating = true"
                               :class="isNavigating ? 'opacity-85 pointer-events-none cursor-wait' : ''"
                               class="kp-btn-action inline-flex items-center justify-center gap-3 px-8 py-3.5 font-bold text-sm rounded-xl transition duration-150">
                                <span x-show="!isNavigating" class="inline-flex items-center gap-2.5">
                                    <span>Masuk</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </span>
                                <span x-show="isNavigating" x-cloak class="inline-flex items-center gap-2.5">
                                    <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>Memproses...</span>
                                </span>
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Footer Resmi -->
                <div class="mt-10 pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                    <p class="font-medium">
                        &copy; {{ date('Y') }} <strong class="text-slate-800 font-bold">Harian Umum Kabar Priangan</strong>
                    </p>
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        PT Berkah Pikiran Rakyat
                    </span>
                </div>

            </div>

            <!-- PANEL KANAN: Foto Gedung Kantor Pusat -->
            <div class="relative lg:w-[460px] shrink-0 overflow-hidden bg-slate-900 min-h-[300px] lg:min-h-full flex flex-col justify-end p-6 sm:p-8">

                <img src="{{ asset('images/text.jpg') }}"
                     alt="Kantor Harian Umum Kabar Priangan"
                     class="absolute inset-0 w-full h-full object-cover object-center scale-100 hover:scale-105 transition-transform duration-700 ease-in-out"
                     onerror="this.src='{{ asset('images/kabarpriangan.png') }}'" />

                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-transparent"></div>
                <div class="absolute inset-0 bg-[#0A72AC]/10 mix-blend-multiply"></div>

                <div class="relative z-10 p-5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-white shadow-xl">
                    <h3 class="text-base font-bold text-white tracking-tight">
                        Kantor Pusat &amp; Graha Redaksi
                    </h3>
                    <p class="text-xs text-slate-200 mt-1 leading-snug font-medium">
                        PT Berkah Pikiran Rakyat
                    </p>
                    <p class="text-[11px] text-sky-200/90 mt-1 font-normal">
                        Jl. Dr. Soekardjo No. 70, Kota Tasikmalaya, Jawa Barat
                    </p>
                </div>

            </div>

        </main>
    </div>

</body>

</html>
