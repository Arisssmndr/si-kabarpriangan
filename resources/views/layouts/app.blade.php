<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light">

    <!-- Proteksi Ketat Anti-Index Mesin Pencari (Internal Enterprise Security) -->
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet">

    <title>{{ config('app.name', 'Kabar Priangan - Kasir Iklan Kabar Priangan') }}</title>
    <link rel="icon" href="{{ asset('kabarpriangan.png') }}" type="image/png">

    <!-- Fonts: Plus Jakarta Sans (Standar Media Cetak Modern) -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Select2 Stylesheet (Minimal) -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- jQuery & Select2 JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"
        integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/html5-qrcode.min.js') }}"></script>

    <style>
        :root { color-scheme: light; }
        [x-cloak] { display: none !important; }
        .select2-container .select2-selection--single {
            width: 100% !important;
            background-color: #ffffff;
            border: 1px solid #cbd5e1 !important;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            height: 42px;
            border-radius: 0.75rem;
            color: #111827;
        }

        .select2-container .select2-selection--single .select2-selection__arrow {
            top: 20% !important;
            right: 10px;
        }

        .select2-container .select2-selection--single .select2-selection__rendered {
            font-size: 14px !important;
            top: -2px;
            left: -4px;
            position: relative;
            color: #111827;
        }

        .select2-search__field {
            font-size: 14px !important;
            border-radius: 0.5rem;
            border: 1px solid #cbd5e1;
        }

        .select2-results {
            font-size: 14px !important;
        }

        /* Searchable COA Single-Box Combobox Theme (60-30-10 Brand Blue + Clean Slate) */
        .kp-coa-combo {
            position: relative;
            width: 100%;
        }

        .kp-coa-native-hidden {
            position: absolute !important;
            inset: 0 !important;
            width: 100% !important;
            height: 100% !important;
            opacity: 0 !important;
            pointer-events: none !important;
            margin: 0 !important;
            z-index: 0 !important;
        }

        .kp-coa-input {
            position: relative;
            z-index: 1;
            width: 100%;
            height: 44px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            padding: 0 2.5rem 0 0.875rem;
            font-size: 0.875rem;
            line-height: 1.35;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: border-color 150ms ease, box-shadow 150ms ease;
            text-overflow: ellipsis;
        }

        .kp-coa-input::placeholder {
            color: #94a3b8;
        }

        .kp-coa-input:focus,
        .kp-coa-combo.is-open .kp-coa-input {
            border-color: #0A72AC;
            box-shadow: 0 0 0 1px #0A72AC;
            outline: none;
        }

        .kp-coa-combo.is-compact .kp-coa-input {
            height: 36px;
            padding: 0 2.1rem 0 0.625rem;
            font-size: 0.75rem;
        }

        .kp-coa-toggle-btn {
            position: absolute;
            right: 0.5rem;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
            width: 1.5rem;
            height: 1.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            background: transparent;
            border: none;
            cursor: pointer;
            border-radius: 0.375rem;
            transition: transform 150ms ease, color 150ms ease;
        }

        .kp-coa-toggle-btn:hover {
            color: #0A72AC;
        }

        .kp-coa-combo.is-open .kp-coa-toggle-btn svg {
            transform: rotate(180deg);
        }

        .kp-coa-menu {
            position: fixed;
            z-index: 100050;
            width: max-content;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            box-shadow: 0 14px 30px -8px rgba(15, 23, 42, 0.18);
            padding: 6px;
            max-height: 280px;
            overflow-y: auto;
        }

        .kp-coa-option {
            display: block;
            width: 100%;
            text-align: left;
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.875rem;
            line-height: 1.4;
            color: #1e293b;
            border-radius: 0.5rem;
            white-space: normal;
            cursor: pointer;
            transition: background-color 100ms ease, color 100ms ease;
        }

        .kp-coa-option:last-child {
            border-bottom: none;
        }

        .kp-coa-option.has-code {
            display: grid;
            grid-template-columns: var(--kp-code-col, auto) minmax(180px, 1fr);
            align-items: center;
            gap: 10px;
        }

        .kp-coa-option.has-bidang:not(.has-code) {
            display: grid;
            grid-template-columns: minmax(180px, 1fr) var(--kp-bidang-col, auto);
            align-items: center;
            gap: 10px;
        }

        .kp-coa-option.has-code.has-bidang {
            grid-template-columns: var(--kp-code-col, auto) minmax(180px, 1fr) var(--kp-bidang-col, auto);
        }

        .kp-coa-opt-code {
            font-family: inherit;
            font-variant-numeric: tabular-nums;
            font-size: inherit;
            font-weight: 600;
            color: #0A72AC;
            background-color: #F0F7FD;
            padding: 2px 6px;
            border-radius: 0.375rem;
            white-space: nowrap;
            justify-self: start;
        }

        .kp-coa-menu.has-code-col .kp-coa-opt-code {
            width: 100%;
            text-align: left;
        }

        .kp-coa-opt-name {
            color: #1e293b;
            white-space: normal;
            word-break: break-word;
            line-height: 1.35;
            min-width: 0;
        }

        .kp-coa-opt-bidang {
            font-size: 0.6875rem;
            font-weight: 600;
            color: #475569;
            background-color: #f1f5f9;
            padding: 2px 6px;
            border-radius: 0.375rem;
            justify-self: end;
            text-align: center;
            max-width: 168px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .kp-coa-menu.has-bidang-col .kp-coa-opt-bidang {
            width: 100%;
        }

        .kp-coa-option.is-highlighted {
            background-color: #F0F7FD;
            color: #0A72AC;
            font-weight: 600;
        }

        .kp-coa-option.is-highlighted .kp-coa-opt-name {
            color: #0A72AC;
        }

        .kp-coa-option.is-selected {
            background-color: #0A72AC;
            color: #ffffff;
            font-weight: 600;
        }

        .kp-coa-option.is-selected .kp-coa-opt-code,
        .kp-coa-option.is-selected .kp-coa-opt-bidang {
            background-color: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        .kp-coa-option.is-selected .kp-coa-opt-name {
            color: #ffffff;
        }

        .kp-coa-empty {
            padding: 12px;
            font-size: 0.8125rem;
            color: #64748b;
            text-align: center;
        }

        /* Modal Backdrop Full Viewport Coverage di atas header & sidebar (Hanya di layar, bukan print) */
        @media screen {
            .modal-print-overlay,
            div.fixed.inset-0.z-50 {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                margin: 0 !important;
                z-index: 99999 !important;
            }
        }

        /* Standar Collapsed Sidebar */
        .sidebar-is-collapsed nav span.truncate,
        .sidebar-is-collapsed nav span.rounded-full,
        .sidebar-is-collapsed nav span.rounded-md,
        .sidebar-is-collapsed nav .uppercase,
        .sidebar-is-collapsed nav .grid-cols-3,
        .sidebar-is-collapsed nav .text-\[9px\],
        .sidebar-is-collapsed nav .text-\[10px\] {
            display: none !important;
        }
        .sidebar-is-collapsed nav a,
        .sidebar-is-collapsed nav button {
            justify-content: center !important;
            padding-left: 0.5rem !important;
            padding-right: 0.5rem !important;
        }

        /* Sembunyikan scrollbar bawaan browser tapi tetap bisa di-scroll (Cursor / Scrollbar Non) */
        .no-scrollbar,
        .overflow-x-auto,
        .overflow-y-auto,
        .table-responsive,
        .sidebar-scroll,
        aside nav,
        aside {
            -ms-overflow-style: none !important;  /* IE and Edge */
            scrollbar-width: none !important;  /* Firefox */
        }

        .no-scrollbar::-webkit-scrollbar,
        .overflow-x-auto::-webkit-scrollbar,
        .overflow-y-auto::-webkit-scrollbar,
        .table-responsive::-webkit-scrollbar,
        .sidebar-scroll::-webkit-scrollbar,
        aside nav::-webkit-scrollbar,
        aside::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }

        /* Global Table Header Styling untuk Seluruh Halaman (Kecuali Dokumen Cetak) */
        table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead {
            background-color: #0A72AC !important;
            border-bottom: 3.5px solid #FFB900 !important;
        }

        table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead tr,
        table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th {
            background-color: transparent !important;
        }

        table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th,
        table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td {
            color: #FFFFFF !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            font-size: 13px !important;
            letter-spacing: 0.04em !important;
            padding-top: 0.625rem !important;
            padding-bottom: 0.625rem !important;
            white-space: nowrap !important;
        }

        /* Pengecualian: Sub-tabel / Nested Table di dalam baris data tidak menggunakan header biru korporat */
        table table > thead,
        table.no-brand-table > thead,
        .sub-table > thead {
            background-color: #f1f5f9 !important;
            border-bottom: 1.5px solid #cbd5e1 !important;
        }

        table table > thead th,
        table table > thead td,
        table.no-brand-table > thead th,
        table.no-brand-table > thead td,
        .sub-table > thead th,
        .sub-table > thead td {
            background-color: transparent !important;
            color: #334155 !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.03em !important;
            padding-top: 0.375rem !important;
            padding-bottom: 0.375rem !important;
        }

        /* Pastikan judul kolom tabel di semua halaman Divisi Iklan, Sirkulasi, Accounting & Kasir selalu berwarna putih */
        @media screen {
            html:not(.dark) body.is-iklan-view main.is-iklan-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th,
            html:not(.dark) body.is-iklan-view main.is-iklan-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td,
            html:not(.dark) body.is-iklan-view main.is-iklan-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th *,
            html:not(.dark) body.is-iklan-view main.is-iklan-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td *,
            html:not(.dark) body.is-sirkulasi-view main.is-sirkulasi-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th,
            html:not(.dark) body.is-sirkulasi-view main.is-sirkulasi-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td,
            html:not(.dark) body.is-sirkulasi-view main.is-sirkulasi-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th *,
            html:not(.dark) body.is-sirkulasi-view main.is-sirkulasi-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td *,
            html:not(.dark) body.is-accounting-view main.is-accounting-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th,
            html:not(.dark) body.is-accounting-view main.is-accounting-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td,
            html:not(.dark) body.is-accounting-view main.is-accounting-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th *,
            html:not(.dark) body.is-accounting-view main.is-accounting-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td *,
            html:not(.dark) body.is-kasir-view main.is-kasir-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th,
            html:not(.dark) body.is-kasir-view main.is-kasir-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td,
            html:not(.dark) body.is-kasir-view main.is-kasir-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th *:not(input):not(select):not(button),
            html:not(.dark) body.is-kasir-view main.is-kasir-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td *:not(input):not(select):not(button),
            html:not(.dark) body.is-anggaran-view main.is-anggaran-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th,
            html:not(.dark) body.is-anggaran-view main.is-anggaran-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td,
            html:not(.dark) body.is-anggaran-view main.is-anggaran-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead th *:not(input):not(select):not(button),
            html:not(.dark) body.is-anggaran-view main.is-anggaran-view table:not(.no-brand-table):not(.print-document-sheet table):not(.report-print-container table) > thead td *:not(input):not(select):not(button) {
                color: #FFFFFF !important;
            }
        }

        /* Standar Cetak Dokumen & Kuitansi Resmi (Anti Tampilan Screenshot & Bebas Elemen Web) */
        @media print {
            @page {
                size: auto;
                margin: 8mm 12mm;
            }

            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 10pt !important;
                width: 100% !important;
                height: auto !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body.is-kasir-view table {
                width: 100% !important;
                max-width: 100% !important;
                font-size: 8.5pt !important;
                table-layout: auto !important;
                border-collapse: collapse !important;
            }

            body.is-kasir-view th,
            body.is-kasir-view td {
                padding: 4px 6px !important;
                font-size: 8.5pt !important;
            }

            .overflow-x-auto {
                overflow: visible !important;
            }

            /* 1. Sembunyikan SEMUA elemen web di luar dokumen cetak */
            aside, nav, header, footer, #sidebar,
            .no-print, [class*="print:hidden"], .print\:hidden,
            button, input[type="button"], input[type="submit"], 
            .select2-container, .swal2-container, .modal-backdrop {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
                width: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                overflow: hidden !important;
            }

            /* 2. Reset wrapper layout utama aplikasi tanpa merusak layout flex di dalam dokumen cetak */
            body > div,
            body > div > div.flex-1 {
                display: block !important;
                min-height: 0 !important;
                height: auto !important;
                width: 100% !important;
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            main {
                display: block !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            main > div {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            /* 3. Utilitas print display Tailwind */
            .print\:block, [class*="print:block"] {
                display: block !important;
            }

            .print\:flex, [class*="print:flex"] {
                display: flex !important;
            }

            .print\:grid, [class*="print:grid"] {
                display: grid !important;
            }

            /* 4. Saat mencetak kuitansi modal, sembunyikan seluruh isi halaman belakang secara total */
            body:has(.modal-print-overlay:not([style*="display: none"])) main *:not(:has(.modal-print-overlay:not([style*="display: none"]))):not(.modal-print-overlay):not(.modal-print-overlay *),
            .print-hide-when-modal-open {
                display: none !important;
            }

            /* 5. Hilangkan backdrop gelap fixed & batasan tinggi 92vh/100vh pada modal cetak */
            .modal-print-overlay,
            .modal-print-overlay > div {
                position: static !important;
                inset: auto !important;
                width: 100% !important;
                max-width: 100% !important;
                height: auto !important;
                max-height: none !important;
                background: transparent !important;
                backdrop-filter: none !important;
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
                z-index: auto !important;
                overflow: visible !important;
            }

            /* 6. Ubah pop-up menjadi lembar dokumen cetak asli (Continuous Form Dot Matrix) */
            .print-document-sheet,
            .dot-matrix-container {
                position: static !important;
                width: 100% !important;
                max-width: 100% !important;
                height: auto !important;
                max-height: none !important;
                overflow: visible !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                margin: 0 auto !important;
                padding: 0 !important;
                background: #ffffff !important;
                color: #000000 !important;
                page-break-inside: avoid !important;
            }

            .tractor-feed {
                display: none !important;
            }

            .print-document-body {
                overflow: visible !important;
                max-height: none !important;
                height: auto !important;
                padding: 8px 12px !important;
            }

            /* Sembunyikan footer/toolbar modal (Tombol Tutup & Tombol Cetak) di dalam dokumen */
            .modal-print-overlay .print\:hidden,
            .modal-print-overlay [class*="print:hidden"],
            .modal-print-overlay .no-print,
            .print-document-sheet .print\:hidden,
            .print-document-sheet [class*="print:hidden"],
            .print-document-sheet button,
            .print-document-sheet .border-t.bg-slate-50\/80,
            .print-document-sheet [class*="border-t"][class*="bg-slate-50"] {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
            }

            .print-document-sheet *:not(.text-emerald-700):not(.text-cyan-800):not(.text-cyan-900):not(.text-amber-800):not(.text-amber-900):not(.text-blue-900) {
                color: #000000 !important;
            }

            .print-document-sheet .bg-amber-50,
            .print-document-sheet .bg-teal-50,
            .print-document-sheet .bg-sky-50,
            .print-document-sheet .bg-blue-50,
            .print-document-sheet .bg-emerald-50,
            .print-document-sheet .bg-rose-50,
            .print-document-sheet .bg-slate-50 {
                background-color: #f8fafc !important;
                border: 1px solid #cbd5e1 !important;
            }

            /* 7. Styling cetak laporan tabel resmi (.report-print-container) */
            .report-print-container {
                border: none !important;
                box-shadow: none !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }

            .report-print-container table {
                width: 100% !important;
                border-collapse: collapse !important;
            }

            .report-print-container thead,
            .report-print-container thead tr {
                background-color: #f1f5f9 !important;
                border-bottom: 2px solid #334155 !important;
            }

            .report-print-container th, 
            .report-print-container td {
                border: 1px solid #334155 !important;
                color: #000000 !important;
                padding: 6px 8px !important;
            }

            .report-print-container th {
                background-color: #f1f5f9 !important;
                font-weight: bold !important;
            }
        }
    </style>
</head>

@php
    $isIklanView = request()->routeIs(
        'iklan.*',
        'iklankoran.*',
        'iklanonline.*',
        'iklanpriangan.*',
        'transaksikoran.*',
        'transaksionline.*',
        'transaksipriangan.*',
        'transaksipaket.*',
        'pembayaran-iklan.*',
        'laporan.*',
        'pelanggan.*',
        'sales-ae.*',
        'jenis-iklan.*',
        'kategori-media.*',
        'kop-kota.*',
        'kop-iklan.*'
    );
    $isSirkulasiView = request()->routeIs('sirkulasi.*');
    $isAccountingView = request()->routeIs('accounting.*');
    $isKasirView = request()->routeIs('kasir.*');
    $isAnggaranView = request()->routeIs('keuangan.anggaran.*')
        || request()->routeIs('keuangan.faktur.*')
        || request()->routeIs('keuangan.invoice.*')
        || request()->routeIs('keuangan.inkaso.*')
        || request()->routeIs('keuangan.dashboard*')
        || request()->routeIs('keuangan.alur*')
        || request()->routeIs('keuangan.kas.*')
        || request()->routeIs('pengajuan-anggaran.*');
@endphp

<body class="font-sans antialiased bg-slate-100 text-slate-900 selection:bg-kp-blue-100 selection:text-kp-blue-900 {{ $isIklanView ? 'is-iklan-view' : '' }} {{ $isSirkulasiView ? 'is-sirkulasi-view' : '' }} {{ $isAccountingView ? 'is-accounting-view' : '' }} {{ $isKasirView ? 'is-kasir-view' : '' }} {{ $isAnggaranView ? 'is-anggaran-view' : '' }}">
    <div x-data="{ 
            mobileMenuOpen: false, 
            sidebarCollapsed: localStorage.getItem('kp_sidebar_collapsed') === 'true',
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('kp_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
            }
         }" 
         class="min-h-screen flex bg-slate-100">

        <!-- 1. Desktop Sidebar Navigation (Fixed on Left, Collapsible & Print Hidden) -->
        <div class="hidden md:flex md:shrink-0 sticky top-0 h-screen z-40 transition-[width] duration-200 ease-in-out print:hidden"
             :class="sidebarCollapsed ? 'md:w-[72px] sidebar-is-collapsed' : 'md:w-64'">
            @include('layouts.navigation')
        </div>

        <!-- 2. Mobile Drawer Navigation (Slide-over on Mobile) -->
        <div x-cloak x-show="mobileMenuOpen" class="relative z-50 md:hidden print:hidden" role="dialog" aria-modal="true">
            <!-- Backdrop -->
            <div x-show="mobileMenuOpen" 
                 x-transition:enter="transition-opacity ease-linear duration-200"
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-200"
                 x-transition:leave-start="opacity-100" 
                 x-transition:leave-end="opacity-0"
                 @click="mobileMenuOpen = false" 
                 class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>

            <div class="fixed inset-0 flex">
                <div x-show="mobileMenuOpen" 
                     x-transition:enter="transition ease-in-out duration-200 transform"
                     x-transition:enter-start="-translate-x-full" 
                     x-transition:enter-end="translate-x-0"
                     x-transition:leave="transition ease-in-out duration-200 transform"
                     x-transition:leave-start="translate-x-0" 
                     x-transition:leave-end="-translate-x-full"
                     class="relative mr-16 flex w-full max-w-xs flex-1">
                    @include('layouts.navigation')
                </div>
            </div>
        </div>

        <!-- 3. Right Column: Topbar + Main Content + Footer -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <!-- Topbar Bersih (Putih 30%) -->
            <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 flex items-center justify-between sticky top-0 z-30 shadow-xs print:hidden">
                <div class="flex items-center gap-3">
                    <!-- Tombol Buka Menu di HP -->
                    <button type="button" 
                            @click="mobileMenuOpen = true"
                            class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 transition cursor-pointer"
                            title="Buka Menu Navigasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <!-- Tombol Toggle Sidebar Desktop di Topbar (Standar Panel Dock) -->
                    <button type="button" 
                            @click="toggleSidebar()"
                            class="hidden md:flex items-center justify-center p-2 rounded-lg border border-slate-200 text-slate-600 hover:text-[#0E527B] hover:bg-slate-50 transition cursor-pointer shadow-2xs"
                            :title="sidebarCollapsed ? 'Perluas Sidebar' : 'Ciutkan Sidebar'">
                        <svg class="w-4 h-4 transition-transform duration-200" :class="sidebarCollapsed ? '' : 'text-[#0E527B]'" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2.5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v18" />
                        </svg>
                    </button>

                    @if(request()->routeIs('kasir.*') && Auth::check() && Auth::user()->isAdmin())
                        <!-- Tombol Cepat Kembali ke Dashboard Administrator saat berada di Modul Kasir -->
                        <a href="{{ route('admin.dashboard') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-kp-blue-600 hover:bg-kp-blue-700 active:scale-95 text-white text-xs font-bold shadow-xs transition-all duration-150">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                            </svg>
                            <span class="hidden sm:inline">Kembali ke Dashboard Administrator</span>
                            <span class="sm:hidden">Kembali Admin</span>
                        </a>
                    @endif
                    <!-- Indikator Portal & Tanggal -->
                    <div class="flex items-center text-sm font-medium min-w-0">
                        <span class="font-extrabold text-[#0E527B] text-base tracking-tight truncate">Kabar Priangan<span class="text-[#FFB900]">.com</span></span>
                        <span class="mx-2 text-slate-300 font-light">|</span>
                        <span class="font-semibold text-slate-700 text-xs sm:text-sm truncate">{{ Auth::user()->role_label ?? 'Divisi Iklan' }}</span>
                        <span class="mx-2 text-slate-300 font-light hidden md:inline">•</span>
                        <span class="text-slate-500 text-xs hidden md:inline">{{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</span>
                    </div>
                </div>

                <!-- Profil Kasir / User di Kanan Atas Header (Standar Web Modern) -->
                <div x-data="{ userMenuOpen: false }" class="relative">
                    <button @click="userMenuOpen = !userMenuOpen" 
                            @click.outside="userMenuOpen = false" 
                            type="button" 
                            class="flex items-center gap-2.5 px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 transition text-left cursor-pointer">
                        <div class="w-8 h-8 rounded-full bg-kp-blue-600 text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-xs">
                            {{ strtoupper(substr(Auth::user()?->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="hidden sm:block leading-tight">
                            <div class="text-sm font-semibold text-slate-900 leading-tight">
                                {{ Auth::user()?->name ?? 'User' }}
                            </div>
                            <div class="text-xs text-slate-500 font-normal">
                                {{ Auth::user()?->role_label ?? 'Staf' }}
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <!-- Dropdown Menu -->
                    <div x-cloak
                         x-show="userMenuOpen" 
                         x-transition.duration.150ms
                         class="absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-lg border border-slate-200 py-1.5 z-50 divide-y divide-slate-100">
                        
                        <div class="px-4 py-2.5">
                            <p class="text-sm font-bold text-slate-900">{{ Auth::user()?->name ?? 'User' }}</p>
                            <p class="text-xs text-slate-500 truncate mt-0.5">{{ Auth::user()?->email ?? '-' }}</p>
                            <span class="inline-block mt-1.5 px-2 py-0.5 text-xs font-semibold uppercase rounded bg-kp-blue-50 text-kp-blue-700 border border-kp-blue-200">
                                {{ Auth::user()->role_label ?? 'Staf' }}
                            </span>
                        </div>

                        <div class="py-1">
                            <a href="{{ route('profile.edit') }}" 
                               class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-kp-blue-600 transition font-medium">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                                <span>Profil Saya</span>
                            </a>
                        </div>

                        <div class="py-1">
                            <form method="POST" action="{{ route('logout') }}" id="logoutForm">
                                @csrf
                                <button type="button" 
                                        onclick="confirmLogout()"
                                        class="w-full text-left px-4 py-2 text-sm text-rose-600 hover:bg-rose-50 transition font-medium cursor-pointer flex items-center gap-2.5">
                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                    </svg>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Main Content Slot -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 print:p-0 print:m-0 print:max-w-none {{ $isIklanView ? 'is-iklan-view' : '' }} {{ $isSirkulasiView ? 'is-sirkulasi-view' : '' }} {{ $isAccountingView ? 'is-accounting-view' : '' }} {{ $isKasirView ? 'is-kasir-view' : '' }} {{ $isAnggaranView ? 'is-anggaran-view' : '' }}">
                <div class="max-w-7xl mx-auto print:max-w-none print:w-full print:m-0 print:p-0">
                    {{ $slot }}
                </div>
            </main>

            <!-- Footer Bersih -->
            <footer class="bg-white border-t border-slate-200 py-4 px-6 text-center text-xs text-slate-600 font-normal print:hidden">
                &copy; {{ date('Y') }} <span class="font-semibold text-slate-900">Harian Umum Kabar Priangan</span> — Sistem Informasi Kasir Iklan (SIKAPRI)
            </footer>
        </div>

    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        (function() {
            var activeMenuState = null;

            function closeActiveMenu(restoreDisplay) {
                if (!activeMenuState) return;
                var st = activeMenuState;
                activeMenuState = null;
                st.wrapper.classList.remove('is-open');
                if (st.menu && st.menu.parentNode) {
                    st.menu.parentNode.removeChild(st.menu);
                }
                if (restoreDisplay) {
                    st.syncFromSelect();
                }
            }

            function positionMenu(st) {
                if (!st || !st.menu || !st.input) return;
                var rect = st.input.getBoundingClientRect();
                var minWidth = Math.max(rect.width, st.isCompact ? 360 : 280);
                var maxWidth = Math.min(window.innerWidth - 24, Math.max(minWidth, st.isCompact ? 540 : 640));
                st.menu.style.minWidth = minWidth + 'px';
                st.menu.style.maxWidth = maxWidth + 'px';

                var spaceBelow = window.innerHeight - rect.bottom - 8;
                var spaceAbove = rect.top - 8;
                var openAbove = spaceBelow < 190 && spaceAbove > spaceBelow;

                var renderedWidth = Math.min(maxWidth, Math.max(minWidth, st.menu.offsetWidth || minWidth));
                var left = Math.max(12, Math.min(rect.left, window.innerWidth - renderedWidth - 12));
                st.menu.style.left = left + 'px';

                if (openAbove) {
                    st.menu.style.top = 'auto';
                    st.menu.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
                    st.menu.style.maxHeight = Math.max(120, Math.min(280, spaceAbove)) + 'px';
                } else {
                    st.menu.style.bottom = 'auto';
                    st.menu.style.top = (rect.bottom + 4) + 'px';
                    st.menu.style.maxHeight = Math.max(120, Math.min(280, spaceBelow)) + 'px';
                }
            }

            function parseCoaLabel(rawText, itemMeta) {
                if (itemMeta && (itemMeta.code || itemMeta.name || itemMeta.badge)) {
                    return {
                        kode: (itemMeta.code || '').trim(),
                        nama: (itemMeta.name || rawText).trim(),
                        bidang: (itemMeta.badge || '').trim()
                    };
                }

                var fakturMatch = rawText.match(/^\[([^\]]+)\]\s+([^\s•]+)\s*[•\-]\s*(.+)$/);
                if (fakturMatch) {
                    var mediaTag = fakturMatch[1].trim();
                    var noFak = fakturMatch[2].trim();
                    var rest = fakturMatch[3].trim();
                    var sisaBadge = '';
                    var sisaMatch = rest.match(/^(.+?)\s+\((Sisa:[^()]+)\)$/i);
                    if (sisaMatch) {
                        rest = sisaMatch[1].trim();
                        sisaBadge = sisaMatch[2].trim();
                    }
                    return {
                        kode: noFak,
                        nama: rest,
                        bidang: sisaBadge ? (mediaTag + ' • ' + sisaBadge.replace(/^Sisa:\s*/i, '')) : mediaTag
                    };
                }

                var body = rawText;
                var bidang = '';
                var bidangMatch = body.match(/^(.+?)\s+\(([^()]+)\)$/);
                if (bidangMatch) {
                    body = bidangMatch[1].trim();
                    bidang = bidangMatch[2].trim();
                }

                var kode = '';
                var nama = body;
                var codeMatch = body.match(/^([A-Za-z0-9][A-Za-z0-9._\-\/]*)\s+(?:[-—–|])\s+(.+)$/);
                if (codeMatch) {
                    kode = codeMatch[1].trim();
                    nama = codeMatch[2].trim();
                }

                return { kode: kode, nama: nama, bidang: bidang };
            }

            function matchesTokens(text, searchExtra, query) {
                var trimmed = (query || '').trim().toLowerCase();
                if (!trimmed) return true;
                var haystack = (text + ' ' + (searchExtra || '')).toLowerCase();
                var tokens = trimmed.split(/\s+/);
                for (var i = 0; i < tokens.length; i++) {
                    if (haystack.indexOf(tokens[i]) === -1) {
                        return false;
                    }
                }
                return true;
            }

            window.initCoaSearchSelects = function(root) {
                var scope = root || document;
                var selects = scope.querySelectorAll('select.js-coa-select');

                selects.forEach(function(select) {
                    if (select.dataset.coaComboReady === '1') {
                        return;
                    }
                    select.dataset.coaComboReady = '1';

                    var isCompact = select.dataset.compact === 'true';
                    var defaultPlaceholder = select.dataset.placeholder || 'Ketik kode atau nama akun...';

                    var wrapper = document.createElement('div');
                    wrapper.className = 'kp-coa-combo' + (isCompact ? ' is-compact' : '');
                    select.parentNode.insertBefore(wrapper, select);
                    wrapper.appendChild(select);
                    select.classList.add('kp-coa-native-hidden');
                    select.setAttribute('tabindex', '-1');

                    var input = document.createElement('input');
                    input.type = 'text';
                    input.autocomplete = 'off';
                    input.spellcheck = false;
                    input.className = 'kp-coa-input';
                    input.placeholder = defaultPlaceholder;

                    var toggleBtn = document.createElement('button');
                    toggleBtn.type = 'button';
                    toggleBtn.tabIndex = -1;
                    toggleBtn.className = 'kp-coa-toggle-btn';
                    toggleBtn.setAttribute('aria-label', 'Buka daftar akun');
                    toggleBtn.innerHTML = '<svg class="w-4 h-4 transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>';

                    wrapper.appendChild(input);
                    wrapper.appendChild(toggleBtn);

                    function getOptions() {
                        var items = [];
                        for (var i = 0; i < select.options.length; i++) {
                            var opt = select.options[i];
                            if (opt.disabled) continue;
                            if (select.required && opt.value === '') continue;
                            items.push({
                                value: opt.value,
                                text: opt.textContent.trim(),
                                searchExtra: opt.dataset.search || '',
                                code: opt.dataset.code || '',
                                name: opt.dataset.name || '',
                                badge: opt.dataset.badge || ''
                            });
                        }
                        return items;
                    }

                    function getSelectedText() {
                        if (select.selectedIndex < 0) return '';
                        var opt = select.options[select.selectedIndex];
                        if (!opt || opt.value === '') return '';
                        return opt.textContent.trim();
                    }

                    function syncFromSelect() {
                        var selectedText = getSelectedText();
                        input.value = selectedText;
                        input.placeholder = defaultPlaceholder;
                    }

                    var highlightedIndex = -1;
                    var currentFiltered = [];

                    function selectItem(item) {
                        select.value = item.value;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        if (window.jQuery) {
                            window.jQuery(select).trigger('change');
                        }
                        closeActiveMenu(true);
                    }

                    function renderOptions(menu, filterText) {
                        var options = getOptions();
                        currentFiltered = options.filter(function(item) {
                            var extraAll = [item.searchExtra, item.code, item.name, item.badge].filter(Boolean).join(' ');
                            return matchesTokens(item.text, extraAll, filterText);
                        });

                        menu.innerHTML = '';
                        menu.classList.remove('has-code-col', 'has-bidang-col');
                        menu.style.removeProperty('--kp-code-col');
                        menu.style.removeProperty('--kp-bidang-col');

                        if (currentFiltered.length === 0) {
                            highlightedIndex = -1;
                            var emptyDiv = document.createElement('div');
                            emptyDiv.className = 'kp-coa-empty';
                            emptyDiv.textContent = 'Data tidak ditemukan';
                            menu.appendChild(emptyDiv);
                            return;
                        }

                        var activeVal = select.value;
                        highlightedIndex = 0;
                        if (filterText.trim() === '') {
                            for (var k = 0; k < currentFiltered.length; k++) {
                                if (currentFiltered[k].value === activeVal) {
                                    highlightedIndex = k;
                                    break;
                                }
                            }
                        }

                        currentFiltered.forEach(function(item, idx) {
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'kp-coa-option';
                            if (item.value === activeVal) {
                                btn.classList.add('is-selected');
                            } else if (idx === highlightedIndex) {
                                btn.classList.add('is-highlighted');
                            }

                            var parsed = parseCoaLabel(item.text, item);

                            if (parsed.kode) {
                                btn.classList.add('has-code');
                                var codeSpan = document.createElement('span');
                                codeSpan.className = 'kp-coa-opt-code';
                                codeSpan.textContent = parsed.kode;
                                btn.appendChild(codeSpan);
                            }

                            var nameSpan = document.createElement('span');
                            nameSpan.className = 'kp-coa-opt-name';
                            nameSpan.textContent = parsed.nama;
                            nameSpan.title = parsed.nama;
                            btn.appendChild(nameSpan);

                            if (parsed.bidang) {
                                btn.classList.add('has-bidang');
                                var bidangSpan = document.createElement('span');
                                bidangSpan.className = 'kp-coa-opt-bidang';
                                bidangSpan.textContent = parsed.bidang;
                                bidangSpan.title = parsed.bidang;
                                btn.appendChild(bidangSpan);
                            }

                            btn.addEventListener('mouseenter', function() {
                                highlightedIndex = idx;
                                updateHighlight(menu);
                            });

                            btn.addEventListener('mousedown', function(e) {
                                e.preventDefault();
                                selectItem(item);
                            });

                            menu.appendChild(btn);
                        });

                        var maxCodeW = 0;
                        menu.querySelectorAll('.kp-coa-opt-code').forEach(function(el) {
                            maxCodeW = Math.max(maxCodeW, el.offsetWidth);
                        });
                        if (maxCodeW > 0) {
                            menu.style.setProperty('--kp-code-col', Math.ceil(maxCodeW) + 'px');
                            menu.classList.add('has-code-col');
                        }

                        var maxBidangW = 0;
                        menu.querySelectorAll('.kp-coa-opt-bidang').forEach(function(el) {
                            maxBidangW = Math.max(maxBidangW, el.offsetWidth);
                        });
                        if (maxBidangW > 0) {
                            menu.style.setProperty('--kp-bidang-col', Math.min(168, Math.ceil(maxBidangW)) + 'px');
                            menu.classList.add('has-bidang-col');
                        }
                    }

                    function updateHighlight(menu) {
                        var rows = menu.querySelectorAll('.kp-coa-option');
                        rows.forEach(function(row, idx) {
                            if (idx === highlightedIndex && !row.classList.contains('is-selected')) {
                                row.classList.add('is-highlighted');
                            } else {
                                row.classList.remove('is-highlighted');
                            }
                        });
                        if (rows[highlightedIndex]) {
                            rows[highlightedIndex].scrollIntoView({ block: 'nearest' });
                        }
                    }

                    function openMenu() {
                        if (activeMenuState && activeMenuState.input === input) {
                            return;
                        }
                        closeActiveMenu(true);

                        var currentText = getSelectedText();
                        input.value = '';
                        input.placeholder = currentText || defaultPlaceholder;

                        var menu = document.createElement('div');
                        menu.className = 'kp-coa-menu';
                        document.body.appendChild(menu);

                        var state = {
                            wrapper: wrapper,
                            input: input,
                            menu: menu,
                            isCompact: isCompact,
                            syncFromSelect: syncFromSelect
                        };
                        activeMenuState = state;
                        wrapper.classList.add('is-open');

                        renderOptions(menu, '');
                        positionMenu(state);

                        var selectedRow = menu.querySelector('.kp-coa-option.is-selected');
                        if (selectedRow) {
                            selectedRow.scrollIntoView({ block: 'nearest' });
                        }
                    }

                    syncFromSelect();

                    select.addEventListener('kp-sync', function() {
                        syncFromSelect();
                        if (activeMenuState && activeMenuState.input === input) {
                            renderOptions(activeMenuState.menu, input.value);
                            positionMenu(activeMenuState);
                        }
                    });

                    select.addEventListener('change', function() {
                        if (!activeMenuState || activeMenuState.input !== input) {
                            syncFromSelect();
                        }
                    });

                    input.addEventListener('focus', function() {
                        openMenu();
                    });

                    input.addEventListener('click', function() {
                        if (!activeMenuState || activeMenuState.input !== input) {
                            openMenu();
                        }
                    });

                    toggleBtn.addEventListener('mousedown', function(e) {
                        e.preventDefault();
                        if (activeMenuState && activeMenuState.input === input) {
                            closeActiveMenu(true);
                            input.blur();
                        } else {
                            input.focus();
                        }
                    });

                    input.addEventListener('input', function() {
                        if (!activeMenuState || activeMenuState.input !== input) {
                            openMenu();
                        }
                        if (activeMenuState) {
                            renderOptions(activeMenuState.menu, input.value);
                            positionMenu(activeMenuState);
                        }
                    });

                    input.addEventListener('keydown', function(e) {
                        if (!activeMenuState || activeMenuState.input !== input) {
                            if (e.key === 'ArrowDown' || e.key === 'Enter') {
                                e.preventDefault();
                                openMenu();
                            }
                            return;
                        }

                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            if (currentFiltered.length > 0) {
                                highlightedIndex = (highlightedIndex + 1) % currentFiltered.length;
                                updateHighlight(activeMenuState.menu);
                            }
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            if (currentFiltered.length > 0) {
                                highlightedIndex = (highlightedIndex - 1 + currentFiltered.length) % currentFiltered.length;
                                updateHighlight(activeMenuState.menu);
                            }
                        } else if (e.key === 'Enter') {
                            e.preventDefault();
                            if (highlightedIndex >= 0 && currentFiltered[highlightedIndex]) {
                                selectItem(currentFiltered[highlightedIndex]);
                            }
                        } else if (e.key === 'Escape') {
                            e.preventDefault();
                            closeActiveMenu(true);
                            input.blur();
                        } else if (e.key === 'Tab') {
                            closeActiveMenu(true);
                        }
                    });

                    input.addEventListener('blur', function() {
                        window.setTimeout(function() {
                            if (activeMenuState && activeMenuState.input === input) {
                                closeActiveMenu(true);
                            }
                        }, 120);
                    });

                    select.addEventListener('change', function() {
                        if (!activeMenuState || activeMenuState.input !== input) {
                            syncFromSelect();

                    select.addEventListener('kp-sync', function() {
                        syncFromSelect();
                        if (activeMenuState && activeMenuState.input === input) {
                            renderOptions(activeMenuState.menu, input.value);
                            positionMenu(activeMenuState);
                        }
                    });

                    select.addEventListener('change', function() {
                        if (!activeMenuState || activeMenuState.input !== input) {
                            syncFromSelect();
                        }
                    });
                        }
                    });

                    select.addEventListener('focus', function() {
                        input.focus();
                    });
                });
            };

            document.addEventListener('mousedown', function(e) {
                if (!activeMenuState) return;
                if (activeMenuState.wrapper.contains(e.target) || activeMenuState.menu.contains(e.target)) {
                    return;
                }
                closeActiveMenu(true);
            });

            window.addEventListener('resize', function() {
                if (activeMenuState) positionMenu(activeMenuState);
            });

            document.addEventListener('scroll', function(e) {
                if (!activeMenuState) return;
                if (activeMenuState.menu.contains(e.target)) return;
                positionMenu(activeMenuState);
            }, true);

            $(document).ready(function() {
                if ($(".js-example-placeholder-single").length > 0) {
                    $(".js-example-placeholder-single").select2({
                        placeholder: "Pilih...",
                        allowClear: true,
                        width: '100%'
                    });
                }

                window.initCoaSearchSelects(document);

                $(document).on('reset', 'form', function() {
                    var form = this;
                    window.setTimeout(function() {
                        form.querySelectorAll('select.js-coa-select').forEach(function(sel) {
                            sel.dispatchEvent(new Event('change'));
                        });
                    }, 0);
                });
            });
        })();
    </script>
    <!-- Universal Automatic Thousands Separator (Format Titik Ribuan Rupiah Global) -->
    <script>
        window.formatRupiahString = function(num) {
            if (num === null || num === undefined || num === '') return '';
            const clean = num.toString().replace(/\D/g, '');
            if (!clean) return '';
            return new Intl.NumberFormat('id-ID').format(clean);
        };

        window.cleanRupiahNumber = function(str) {
            if (!str) return 0;
            return parseInt(str.toString().replace(/\D/g, ''), 10) || 0;
        };

        window.formatRupiahInput = function(input, callback) {
            if (!input) return;
            const originalValue = input.value;
            const originalCursor = input.selectionStart || originalValue.length;
            const digitsBeforeCursor = (originalValue.slice(0, originalCursor).match(/\d/g) || []).length;

            const cleanDigits = originalValue.replace(/\D/g, '');
            if (!cleanDigits) {
                input.value = '';
                if (typeof callback === 'function') callback(0);
                return;
            }

            const num = parseInt(cleanDigits, 10);
            const formatted = new Intl.NumberFormat('id-ID').format(num);
            input.value = formatted;

            // Pertahankan posisi kursor presisi
            let newCursor = formatted.length;
            let digitsSeen = 0;
            for (let i = 0; i < formatted.length; i++) {
                if (/\d/.test(formatted[i])) digitsSeen++;
                if (digitsSeen === digitsBeforeCursor) {
                    newCursor = i + 1;
                    break;
                }
            }
            if (digitsBeforeCursor === 0) newCursor = 0;
            input.setSelectionRange(newCursor, newCursor);

            if (typeof callback === 'function') callback(num);
        };

        // Delegated Listener untuk seluruh halaman Divisi Iklan & Modal
        document.addEventListener('input', function(e) {
            const target = e.target;
            if (!target || target.tagName !== 'INPUT') return;
            if (target.type === 'number' || target.type === 'password' || target.type === 'date' || target.type === 'email' || target.type === 'file') return;

            const hasRupiahClass = target.classList.contains('format-rupiah') ||
                                   target.classList.contains('rupiah-input') ||
                                   target.classList.contains('mask-ribuan');
            const hasRupiahAttr  = target.dataset.type === 'currency' || target.dataset.format === 'rupiah';
            const matchesRupiahName = /^(jumlahbayar_|nominal_|credit_limit|b_nominal|tarif_per_baris|tarif_mmk_bw|tarif_mmk_fc|tarif_portal_berita|in_harga|in_diskon|in_bayar|diskon_khusus_display|insentif_transaksi|komisi_transaksi)/.test(target.name || target.id);

            if (hasRupiahClass || hasRupiahAttr || matchesRupiahName) {
                window.formatRupiahInput(target);
            }
        });
    </script>
    @include('partials.alert-scripts')
    @stack('scripts')

    <!-- SweetAlert Notifikasi Flash Sesi -->
    <script>
        @if (session('tutup_kas_berhasil') || (session('success') && (str_contains(strtolower(session('success')), 'tutup kas') || str_contains(strtolower(session('success')), 'shift kasir berhasil ditutup'))))
            if (typeof AppAlert !== 'undefined' && AppAlert.closingSuccess) {
                AppAlert.closingSuccess({
                    title: 'Kas Berhasil Ditutup!',
                    subtitle: 'Closing shift kasir telah berhasil diverifikasi oleh sistem.',
                    message: {!! json_encode(session('success')) !!},
                    @if(session('closing_summary'))
                    summary: {!! json_encode(session('closing_summary')) !!},
                    @endif
                    confirmText: 'Selesai & Lanjutkan'
                });
            } else {
                Swal.fire({
                    icon: 'success',
                    title: 'Kas Berhasil Ditutup!',
                    text: {!! json_encode(session('success')) !!},
                    confirmButtonText: 'Selesai & Lanjutkan'
                });
            }
        @elseif (session('success'))
            @php
                $hasCetakDokumen = session('cetak_bkm') 
                    || session('cetak_sirkulasi') 
                    || session('cetak_sisa') 
                    || session('cetak_tunai') 
                    || session('cetak_bank') 
                    || session('cetak_bkk') 
                    || session('cetak_kasbon') 
                    || session('cetak_komisi');
            @endphp
            AppAlert.success({
                title: 'Berhasil',
                message: {!! json_encode(session('success')) !!},
                hasCetak: {{ $hasCetakDokumen ? 'true' : 'false' }},
                confirmText: '{{ $hasCetakDokumen ? 'Lihat Bukti Kas & Cetak' : 'Selesai & Lanjutkan' }}'
            }).then(() => {
                @if($hasCetakDokumen)
                    window.dispatchEvent(new CustomEvent('open-cetak-modal'));
                @endif
            });
        @elseif (session('cetak_bkm') || session('cetak_sirkulasi') || session('cetak_sisa') || session('cetak_tunai') || session('cetak_bank') || session('cetak_bkk') || session('cetak_kasbon') || session('cetak_komisi'))
            window.dispatchEvent(new CustomEvent('open-cetak-modal'));
        @endif

        @if (session('warning'))
            AppAlert.warning({
                title: 'Perhatian',
                message: @json(session('warning')),
                buttonText: 'Mengerti'
            });
        @endif

        @if (session('error'))
            AppAlert.error({
                title: 'Terjadi Kesalahan',
                subtitle: 'Operasi gagal diproses',
                message: '{{ session('error') }}',
                buttonText: 'Tutup'
            });
        @endif
    </script>
</body>

</html>
