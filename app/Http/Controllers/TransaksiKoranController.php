<?php

namespace App\Http\Controllers;

use App\Models\DailyCutoff;
use App\Models\JenisIklan;
use App\Models\KopIklan;
use App\Models\KopKota;
use App\Models\MemoUnlock;
use App\Models\OrderJadwalMuat;
use App\Models\Pelanggan;
use App\Models\PembayaranIklan;
use App\Models\SalesAe;
use App\Models\SistemConfig;
use App\Models\Sppi;
use App\Models\TransaksiKoran;
use App\Services\FakturQrService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TransaksiKoranController extends Controller
{
    /**
     * Tampilkan daftar transaksi iklan koran
     */
    public function index(Request $request)
    {
        $query = TransaksiKoran::with([
            'iklankoran', 'pelanggan', 'inputOleh', 'sppi',
            'kopKota', 'kopIklan', 'salesAe', 'jadwalMuat'
        ])->latest();

        // Fitur Pencarian
        if ($request->filled('q')) {
            $keyword = $request->q;
            $query->where(function ($q) use ($keyword) {
                $q->where('nofakturkoran', 'like', "%{$keyword}%")
                  ->orWhere('nama_pemasangkoran', 'like', "%{$keyword}%")
                  ->orWhere('sales_iklankoran', 'like', "%{$keyword}%")
                  ->orWhere('komisioner', 'like', "%{$keyword}%")
                  ->orWhereHas('pelanggan', function ($pq) use ($keyword) {
                      $pq->where('nama_instansi', 'like', "%{$keyword}%")
                        ->orWhere('kode_pelanggan', 'like', "%{$keyword}%");
                  });
            });
        }

        // Filter Kategori Form (Baris / Kolom / Display / Advertorial)
        if ($request->filled('kategori_form')) {
            $query->where('kategori_form', $request->kategori_form);
        }

        // Filter Status Pembayaran / Skema Transaksi
        if ($request->filled('status')) {
            if (in_array($request->status, ['tunai', 'lunas'])) {
                $query->where('piutang_transaksikoran', '<=', 0);
            } elseif (in_array($request->status, ['kredit', 'piutang'])) {
                $query->where('piutang_transaksikoran', '>', 0);
            }
        }

        // Filter Status Order (Lifecycle)
        if ($request->filled('status_order')) {
            $query->where('status_order', $request->status_order);
        }

        $transaksikoran = $query->paginate(15)->withQueryString();
        $iklankoran = JenisIklan::whereHas('kategoriMedia', fn($q) => $q->where('kode', 'KRN'))->where('is_active', true)->get();

        // Statistik Cepat untuk Top Bar
        $totalOmset = TransaksiKoran::where('status_order', '!=', 'Batal')->sum('totaltagihan_transaksikoran');
        $totalPiutang = TransaksiKoran::where('status_order', '!=', 'Batal')->sum('piutang_transaksikoran');
        $antreanCBP = TransaksiKoran::where('status_order', 'Menunggu_Bayar')->count();

        // Status Cut-Off Edisi Besok (Pusat Booking Cetak)
        $targetEdisi = Carbon::tomorrow()->toDateString();
        $jamCutoffIklan = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoff() : '14:00';
        $isDateLocked = DailyCutoff::isDateLocked($targetEdisi);
        $activeMemoIklan = MemoUnlock::whereDate('tanggal_target', $targetEdisi)->where('status', 'OPEN')->first();

        return view('pages.iklan.transaksi.koran.index', compact(
            'transaksikoran', 'iklankoran', 'totalOmset', 'totalPiutang', 'antreanCBP',
            'targetEdisi', 'jamCutoffIklan', 'isDateLocked', 'activeMemoIklan'
        ));
    }

    /**
     * Formulir terpadu pemasangan iklan koran digital (Dual-Pane Cockpit 2026)
     */
    public function create()
    {
        $iklankoran = JenisIklan::whereHas('kategoriMedia', fn($q) => $q->where('kode', 'KRN'))
            ->where('is_active', true)
            ->orderByRaw("FIELD(tipe_dasar, 'BARIS', 'KOLOM', 'DISPLAY', 'KHUSUS', 'ADVERTORIAL', 'BONUS')")
            ->orderBy('id')
            ->get();

        $nofakturkoran = \App\Services\NomorDokumenService::previewFaktur(null, 'CTK');
        $pelanggans = Pelanggan::where('is_active', true)->orderBy('nama_instansi')->get();
        $kopKotas = KopKota::where('is_active', true)->orderBy('nomor_halaman')->get();
        $kopIklans = KopIklan::where('is_active', true)->orderBy('urutan')->get();
        $salesAes = SalesAe::where('is_active', true)->orderBy('kode_ae')->get();

        // Parameter Konfigurasi Standar Industri Kabar Priangan
        $barisItem = $iklankoran->where('tipe_dasar', 'BARIS')->first();
        $tarifBarisAktif = $barisItem ? (int) $barisItem->tarif_dasar : (int) SistemConfig::get('tarif_per_baris', 22750);

        $configs = [
            'ppn_persen'         => SistemConfig::getPpnPersen(),
            'jam_cutoff'         => SistemConfig::getJamCutoff(),
            'is_past_cutoff'     => SistemConfig::isPastCutoff(),
            'tarif_per_baris'    => $tarifBarisAktif,
            'tarif_mmk_bw'       => (int) SistemConfig::get('tarif_mmk_bw', 25000),
            'tarif_mmk_fc'       => (int) SistemConfig::get('tarif_mmk_fc', 45000),
            'minimal_baris'      => (int) SistemConfig::get('minimal_baris', 2),
            'maks_karakter'      => (int) SistemConfig::get('maksimal_karakter_per_baris', 32),
            'diskon_agensi'      => (int) SistemConfig::get('diskon_agensi_default', 15),
            'next_nomor_memo'    => MemoUnlock::generateNomorMemo(),
            'unlocked_dates'     => MemoUnlock::approvedOpen()
                ->forDivision('iklan')
                ->whereDate('tanggal_target', '>=', now()->toDateString())
                ->pluck('tanggal_target')
                ->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString())
                ->values()
                ->all(),
            'closed_dates'       => DailyCutoff::where('is_closed', true)
                ->whereDate('tanggal_edisi', '>=', now()->toDateString())
                ->pluck('tanggal_edisi')
                ->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString())
                ->values()
                ->all(),
        ];

        // Kalender Nasional Resmi & Peringatan Indonesia
        $kalenderService = app(\App\Services\KalenderNasionalService::class);
        $kalenderAwal = $kalenderService->getKalenderBulan((int) date('Y'), (int) date('n'));

        return view('pages.iklan.transaksi.koran.create', compact(
            'nofakturkoran', 'iklankoran', 'pelanggans', 'kopKotas', 'kopIklans', 'salesAes', 'configs', 'kalenderAwal'
        ));
    }

    /**
     * Simpan transaksi iklan koran
     */
    public function store(Request $request)
    {
        $messages = [
            'nofakturkoran.required'          => 'Nomor faktur cetak wajib diisi.',
            'tanggal_transaksikoran.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal_transaksikoran.date'     => 'Format tanggal transaksi tidak valid.',
            'nama_pemasangkoran.required'     => 'Nama pemesan / instansi pemasang wajib diisi.',
            'id_iklankoran.required'          => 'Jenis iklan cetak wajib dipilih.',
            'id_iklankoran.exists'            => 'Jenis iklan yang dipilih tidak valid atau sudah nonaktif.',
            'sales_ae_id.required'            => 'Sales / AE wajib dipilih.',
            'sales_ae_id.exists'              => 'Sales / AE yang dipilih tidak terdaftar di sistem.',
            'total_muatkoran.required'        => 'Jumlah pemuatan wajib diisi.',
            'total_muatkoran.min'             => 'Jumlah pemuatan minimal 1 kali.',
            'jenis_pembayaran.required'       => 'Jenis pembayaran wajib dipilih (Tunai atau Kredit).',
            'jenis_pembayaran.in'             => 'Jenis pembayaran harus berupa Tunai atau Kredit.',
            'harga_transaksikoran.required'   => 'Harga transaksi iklan cetak wajib diisi.',
            'jumlahbayar_transaksikoran.required' => 'Jumlah bayar wajib diisi.',
        ];

        $request->validate([
            'nofakturkoran'          => 'required',
            'tanggal_transaksikoran' => 'required|date',
            'nama_pemasangkoran'     => 'required|string',
            'alamat_pemasangkoran'   => 'nullable|string',
            'id_iklankoran'          => 'required|exists:jenis_iklan,id',
            'kategori_form'          => 'required|in:BARIS,KOLOM,DISPLAY,ADVERTORIAL,KHUSUS,BONUS',
            'halaman_iklan'          => 'nullable|string',
            'warna_iklan'            => 'nullable|string',
            'kanal_order'            => 'nullable|in:FO,AE,KORP,BIRO_IKLAN',
            'sales_ae_id'            => 'required|exists:sales_ae,id',
            'sales_iklankoran'       => 'nullable|string',
            'total_muatkoran'        => 'required|numeric|min:1',
            'jenis_pembayaran'       => 'required|in:Tunai,Kredit',
            'harga_transaksikoran'   => 'required',
            'jumlahbayar_transaksikoran' => 'required',
            'lebar_kolom'            => 'nullable|numeric|max:7',
            'tinggi_mm'              => 'nullable|numeric|max:540',
            'file_materi'            => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,tiff|max:15360',
        ], $messages);

        $qty = (int) ($request->total_muatkoran ?? 1);

        // Validasi Aturan Bisnis 1: Minimal Baris untuk Iklan Baris sesuai Pengaturan Sistem
        if ($request->kategori_form === 'BARIS') {
            $minBarisConfig = max(1, (int) SistemConfig::get('minimal_baris', 2));
            $jmlBaris = (int) ($request->jumlah_baris ?? 0);
            if ($jmlBaris < $minBarisConfig) {
                return back()->withErrors(['jumlah_baris' => "Minimal order iklan baris adalah {$minBarisConfig} baris teks naskah."])->withInput();
            }
        }

        // Validasi Aturan Bisnis 2: Maksimal 7 Kolom
        $lebarKolom = (int) ($request->lebar_kolom ?? 1);
        if ($lebarKolom > 7) {
            return back()->withErrors(['lebar_kolom' => 'Lebar kolom iklan maksimal 7 kolom (batas fisik halaman koran).'])->withInput();
        }

        // Validasi Aturan Bisnis 3: Sinkronisasi 1-to-1 Jumlah Pemuatan & Tanggal Muat
        $rawDates = $request->tanggal_muat_list;
        if (is_string($rawDates)) {
            $rawDates = array_values(array_filter(array_map('trim', explode(',', $rawDates))));
        } elseif (!is_array($rawDates)) {
            $rawDates = [];
        }

        // Jika hanya 1 tanggal muat dan list kosong, fallback ke tanggal_muatkoran
        if (empty($rawDates) && $request->filled('tanggal_muatkoran')) {
            $rawDates = [$request->tanggal_muatkoran];
        }

        if (count($rawDates) !== $qty) {
            return back()->withErrors([
                'tanggal_muat_list' => "Jumlah tanggal muat yang dipilih (" . count($rawDates) . " tanggal) harus persis sama dengan jumlah pemuatan ({$qty} kali)."
            ])->withInput();
        }

        // Cek apakah ada tanggal yang terkunci oleh Tutup Transaksi Harian (Cut-Off)
        foreach ($rawDates as $tgl) {
            if (DailyCutoff::isDateLocked($tgl)) {
                return back()->withErrors([
                    'tanggal_muat_list' => "Edisi tanggal {$tgl} sudah ditutup (Cut-off). Gunakan Memo Unlock Supervisor untuk memasukkan order susulan."
                ])->withInput();
            }
        }

        // Handle File Upload Materi Iklan
        $fileMateriPath = null;
        if ($request->hasFile('file_materi')) {
            $file = $request->file('file_materi');
            $cleanFaktur = preg_replace('/[^A-Za-z0-9_\-]/', '_', $request->nofakturkoran);
            $fileName = 'materi_' . time() . '_' . $cleanFaktur . '.' . $file->getClientOriginalExtension();
            $fileMateriPath = $file->storeAs('materi_iklan', $fileName, 'public');
        }

        $harga_bersih   = (int) str_replace(['.', ','], '', (string) ($request->harga_transaksikoran ?? 0));
        $isBonus = ($request->kategori_form === 'BONUS') || in_array($request->jenis_harga, ['Bonus', 'Barter']);

        if (!$isBonus && $harga_bersih < 1) {
            return back()->withInput()->withErrors([
                'harga_transaksikoran' => 'Harga transaksi iklan cetak harus lebih besar dari Rp 0 (kecuali kategori Bonus/Barter).'
            ]);
        }

        $diskon_agensi  = (int) str_replace(['.', ','], '', $request->diskon_agensi ?? 0);
        $diskon_umum    = (int) str_replace(['.', ','], '', $request->diskon_umum ?? 0);
        $diskon_khusus  = (int) str_replace(['.', ','], '', $request->diskon_khusus ?? 0);
        $diskon_persen  = $request->filled('diskon_persen') ? (float) $request->diskon_persen : 0;

        // Perhitungan Tagihan Bruto & Diskon Fleksibel (Persen & Rupiah)
        $total_omset    = $harga_bersih * $qty;

        if ($diskon_khusus > 0) {
            if ($total_omset > 0 && $diskon_persen == 0) {
                $diskon_persen = round(($diskon_khusus / $total_omset) * 100, 2);
            }
        } elseif ($diskon_persen > 0) {
            $diskon_khusus = (int) round(($total_omset * $diskon_persen) / 100);
        } else {
            $diskon_khusus = 0;
            $diskon_persen = 0;
        }

        $diskon_total   = $diskon_agensi + $diskon_umum + $diskon_khusus;
        $setelah_diskon = max(0, $total_omset - $diskon_total);

        $bayar_bersih   = (int) str_replace(['.', ','], '', (string) ($request->jumlahbayar_transaksikoran ?? 0));
        $ppnPersenConfig = SistemConfig::getPpnPersen();
        $materaiNominal  = 0; // Bebas bea meterai standar industri pers

        // Dasar Pengenaan Pajak (DPP) & PPN Resmi DJP
        $dpp            = $setelah_diskon;
        $ppn            = (int) round($dpp * ($ppnPersenConfig / 100));
        $total_tagihan  = $dpp + $ppn; // Bersih tanpa beban materai

        // Aturan Pembayaran Tunai (otomatis lunas) & Kredit
        if ($request->jenis_pembayaran === 'Tunai') {
            if ($total_tagihan > 0) {
                $bayar_bersih = $total_tagihan;
            }
        } else {
            if ($bayar_bersih > $total_tagihan) {
                return back()->withInput()->withErrors([
                    'jumlahbayar_transaksikoran' => 'Jumlah bayar (Rp ' . number_format($bayar_bersih, 0, ',', '.') . ') tidak boleh melebihi total tagihan (Rp ' . number_format($total_tagihan, 0, ',', '.') . ').'
                ]);
            }
        }
        if ($bayar_bersih < 0) {
            return back()->withInput()->withErrors([
                'jumlahbayar_transaksikoran' => 'Jumlah bayar tidak boleh bernilai negatif.'
            ]);
        }

        $piutang        = max(0, $total_tagihan - $bayar_bersih);

        // Tahap 1: Komisi Komisioner (KH / Eksternal) diambil langsung dari DPP (Netto)
        $komisionerNama = $request->filled('komisioner') ? trim($request->komisioner) : null;
        $komisiPersen   = $request->filled('komisi_persen') ? (float) $request->komisi_persen : 0;
        $komisi_input   = $request->filled('komisi_transaksikoran') ? (int) str_replace(['.', ','], '', $request->komisi_transaksikoran) : 0;

        if ($dpp <= 0) {
            $komisi = 0;
            $komisiPersen = 0;
        } elseif ($komisi_input > 0) {
            $komisi = min($dpp, $komisi_input);
            if ($komisiPersen == 0) {
                $komisiPersen = round(($komisi / $dpp) * 100, 2);
            }
        } elseif ($komisiPersen > 0) {
            $komisi = (int) round(($dpp * $komisiPersen) / 100);
        } else {
            $komisi = 0;
            $komisiPersen = 0;
        }

        // Tahap 2: Insentif Sales (AE / Internal) diambil dari Sisa DPP setelah dikurangi Komisi Komisioner (jika KH=0 otomatis dari DPP penuh)
        $sisaDppInsentif = max(0, $dpp - $komisi);
        $insentifPersen  = $request->filled('insentif_persen') ? (float) $request->insentif_persen : 0;
        $insentif_input  = $request->filled('insentif_transaksikoran') ? (int) str_replace(['.', ','], '', $request->insentif_transaksikoran) : 0;

        if ($sisaDppInsentif <= 0) {
            $insentif = 0;
            $insentifPersen = 0;
        } elseif ($insentif_input > 0) {
            $insentif = min($sisaDppInsentif, $insentif_input);
            if ($insentifPersen == 0) {
                $insentifPersen = round(($insentif / $sisaDppInsentif) * 100, 2);
            }
        } elseif ($insentifPersen > 0) {
            $insentif = (int) round(($sisaDppInsentif * $insentifPersen) / 100);
        } else {
            $insentif = 0;
            $insentifPersen = 0;
        }

        // Tentukan Status Order (Aturan CBP Gate)
        $statusOrder = 'Antrean_Pracetak';
        if ($request->jenis_pembayaran === 'Tunai') {
            if ($piutang > 0) {
                // CBP Gate aktif: tidak boleh ke pracetak sebelum lunas
                $statusOrder = 'Menunggu_Bayar';
            } else {
                $statusOrder = 'Antrean_Pracetak';
            }
        } elseif ($request->jenis_pembayaran === 'Kredit') {
            $statusOrder = $request->boolean('disetujui_kredit') ? 'Antrean_Pracetak' : 'Menunggu_Bayar';
        }

        // Resolusi Relasi Kop Kota, Kop Iklan, dan Sales AE
        $kopKota = $request->filled('kop_kota_id') ? KopKota::find($request->kop_kota_id) : null;
        $kopKotaNama = $kopKota ? $kopKota->nama_penempatan : ($request->halaman_iklan ?? 'Halaman Dalam');

        $salesAe = $request->filled('sales_ae_id') ? SalesAe::find($request->sales_ae_id) : null;
        $salesNama = $salesAe ? ($salesAe->kode_ae . ' - ' . $salesAe->nama_ae) : ($request->sales_iklankoran ?? 'FO - Front Office');

        DB::beginTransaction();
        try {
            // Relasi atau pembuatan pelanggan otomatis jika belum terhubung
            $pelangganId = Pelanggan::resolveFromRequest($request, 'nama_pemasangkoran', 'alamat_pemasangkoran', 'no_telp');

            // ATURAN PERS: IKLAN BARIS MULTI-DATE (1 TANGGAL MUAT = 1 FAKTUR / TIKET OTI)
            // Untuk Kolom, Display, Advertorial, Khusus, Bonus: Tetap 1 Faktur Utuh Berapapun Tanggal Muatnya
            if ($request->kategori_form === 'BARIS' && count($rawDates) > 1) {
                $createdTrxIds = [];
                $hargaPerEdisi  = $harga_bersih; // Tarif dasar per hari pemuatan
                $diskonPerEdisi = (int) round($diskon_total / $qty);
                $dppPerEdisi    = max(0, $hargaPerEdisi - $diskonPerEdisi);
                $ppnPerEdisi    = (int) round($dppPerEdisi * ($ppnPersenConfig / 100));
                $tagihanPerEdisi= $dppPerEdisi + $ppnPerEdisi;
                $bayarPerEdisi  = (int) round($bayar_bersih / $qty);
                $piutangPerEdisi= max(0, $tagihanPerEdisi - $bayarPerEdisi);
                $komisiPerEdisi = (int) round($komisi / $qty);
                $insentifPerEdisi = (int) round($insentif / $qty);

                foreach ($rawDates as $index => $tglMuat) {
                    $noFakturItem = TransaksiKoran::createCode();

                    $trxItem = TransaksiKoran::create([
                        'nofakturkoran'          => $noFakturItem,
                        'tanggal_transaksikoran' => $request->tanggal_transaksikoran,
                        'pelanggan_id'           => $pelangganId,
                        'input_oleh_user_id'     => Auth::id(),
                        'nama_pemasangkoran'     => $request->nama_pemasangkoran,
                        'nama_pic'               => $request->nama_pic,
                        'alamat_pemasangkoran'   => $request->alamat_pemasangkoran ?? '-',
                        'id_iklankoran'          => $request->id_iklankoran,
                        'halaman_iklan'          => $kopKotaNama,
                        'kop_kota_id'            => $request->kop_kota_id,
                        'kop_iklan_id'           => $request->kop_iklan_id,
                        'sales_ae_id'            => $request->sales_ae_id,
                        'warna_iklan'            => 'BW',
                        'ukuran_iklan'           => "{$jmlBaris} Baris",
                        'kategori_form'          => 'BARIS',
                        'naskah_iklan_baris'     => $request->naskah_iklan_baris,
                        'jumlah_baris'           => $jmlBaris,
                        'lebar_kolom'            => 1,
                        'tinggi_mm'              => 0,
                        'produk_jasa'            => $request->produk_jasa,
                        'jenis_harga'            => $request->jenis_harga ?? 'Normal',
                        'jenis_pembayaran'       => $request->jenis_pembayaran,
                        'jatuh_tempo_pembayaran' => $request->jatuh_tempo_pembayaran,
                        'keterangan_materi'      => $request->keterangan_materi,
                        'status_materi'          => 'Siap_Cetak',
                        'file_materi'            => null,
                        'kop_iklan_kota'         => $kopKotaNama,
                        'tanggal_muatkoran'      => $tglMuat,
                        'tanggal_muat_list'      => [$tglMuat],
                        'sales_iklankoran'       => $salesNama,
                        'komisioner'             => $komisionerNama,
                        'komisi_persen'          => $komisiPersen,
                        'insentif_persen'        => $insentifPersen,
                        'total_muatkoran'        => 1, // 1 Tanggal Muat = 1 Tiket/Faktur
                        'harga_transaksikoran'   => $hargaPerEdisi,
                        'diskon_transaksikoran'  => $diskonPerEdisi,
                        'diskon_agensi'          => 0,
                        'diskon_umum'            => 0,
                        'diskon_khusus'          => $diskonPerEdisi,
                        'diskon_persen'          => $diskon_persen,
                        'materai'                => 0,
                        'ppn_persen'             => $ppnPersenConfig,
                        'insentif_transaksikoran'=> $insentifPerEdisi,
                        'komisi_transaksikoran'  => $komisiPerEdisi,
                        'ppn_transaksikoran'     => $ppnPerEdisi,
                        'totaltagihan_transaksikoran' => $tagihanPerEdisi,
                        'jumlahbayar_transaksikoran'  => $bayarPerEdisi,
                        'piutang_transaksikoran'      => $piutangPerEdisi,
                        'status_order'           => $statusOrder,
                        'status_sppi'            => 'Belum_Ditandatangani',
                        'disetujui_kredit'       => $request->boolean('disetujui_kredit', false),
                        'disetujui_kredit_oleh'  => $request->boolean('disetujui_kredit') ? Auth::id() : null,
                    ]);

                    OrderJadwalMuat::create([
                        'transaksi_id'  => $trxItem->id,
                        'tanggal_muat'  => $tglMuat,
                        'edisi_ke'      => 1,
                        'jenis_muat'    => 'BERNILAI',
                        'nominal_muat'  => $tagihanPerEdisi,
                        'is_bonus'      => false,
                        'status_tayang' => 'TERJADWAL',
                        'catatan'       => 'Muat Bernilai (Induk Tagihan)',
                    ]);

                    Sppi::create([
                        'nomor_sppi'   => Sppi::createCode('KRN'),
                        'media_type'   => 'koran',
                        'transaksi_id' => $trxItem->id,
                        'nofaktur'     => $trxItem->nofakturkoran,
                        'tanggal_sppi' => $trxItem->tanggal_transaksikoran,
                        'status_sppi'  => 'Belum_Ditandatangani',
                    ]);

                    if ($bayarPerEdisi > 0) {
                        PembayaranIklan::create([
                            'nokwitansi'     => PembayaranIklan::createCode('KRN'),
                            'media_type'     => 'koran',
                            'transaksi_id'   => $trxItem->id,
                            'nofaktur'       => $trxItem->nofakturkoran,
                            'tanggal_bayar'  => $trxItem->tanggal_transaksikoran,
                            'nominal_bayar'  => $bayarPerEdisi,
                            'potongan_pph23' => 0,
                            'metode_bayar'   => ($request->jenis_pembayaran === 'Tunai') ? 'Tunai_Kasir' : 'Transfer_Bank',
                            'nama_penyetor'  => $trxItem->nama_pemasangkoran,
                            'catatan'        => 'Pembayaran tiket baris edisi ' . $tglMuat,
                            'kasir_user_id'  => Auth::id(),
                        ]);
                    }

                    \App\Services\FakturSyncService::syncFromTransaksi($trxItem, 'koran');
                    $createdTrxIds[] = $trxItem->id;
                }

                DB::commit();

                return redirect()->route('transaksikoran.index')
                    ->with('success', "Order Iklan Baris berhasil diproses menjadi " . count($createdTrxIds) . " Faktur/Tiket OTI terpisah per tanggal muat!");
            }

            // ORDER IKLAN DISPLAY, KOLOM, ADVERTORIAL, ATAU BARIS TUNGGAL (1 TRANSAKSI = 1 FAKTUR)
            $primaryTanggalMuat = $rawDates[0] ?? $request->tanggal_muatkoran ?? now()->addDay()->toDateString();

            // Generate nomor faktur sekuensial atomik bebas bentrok
            $noFaktur = TransaksiKoran::createCode();

            $transaksi = TransaksiKoran::create([
                'nofakturkoran'          => $noFaktur,
                'tanggal_transaksikoran' => $request->tanggal_transaksikoran,
                'pelanggan_id'           => $pelangganId,
                'input_oleh_user_id'     => Auth::id(),
                'nama_pemasangkoran'     => $request->nama_pemasangkoran,
                'nama_pic'               => $request->nama_pic,
                'alamat_pemasangkoran'   => $request->alamat_pemasangkoran ?? '-',
                'id_iklankoran'          => $request->id_iklankoran,
                'halaman_iklan'          => $kopKotaNama,
                'kop_kota_id'            => $request->kop_kota_id,
                'kop_iklan_id'           => $request->kop_iklan_id,
                'sales_ae_id'            => $request->sales_ae_id,
                'warna_iklan'            => $request->warna_iklan ?? 'BW',
                'ukuran_iklan'           => $request->ukuran_iklan ?? '-',
                'kategori_form'          => $request->kategori_form,
                'naskah_iklan_baris'     => $request->naskah_iklan_baris,
                'jumlah_baris'           => $request->jumlah_baris ?? 0,
                'lebar_kolom'            => $lebarKolom,
                'tinggi_mm'              => $request->tinggi_mm ?? 0,
                'produk_jasa'            => $request->produk_jasa,
                'jenis_harga'            => $request->jenis_harga ?? 'Normal',
                'jenis_pembayaran'       => $request->jenis_pembayaran,
                'jatuh_tempo_pembayaran' => $request->jatuh_tempo_pembayaran,
                'keterangan_materi'      => $request->keterangan_materi,
                'status_materi'          => $request->status_materi ?? 'Siap_Cetak',
                'file_materi'            => $fileMateriPath,
                'kop_iklan_kota'         => $kopKotaNama,
                'tanggal_muatkoran'      => $primaryTanggalMuat,
                'tanggal_muat_list'      => $rawDates,
                'sales_iklankoran'       => $salesNama,
                'komisioner'             => $komisionerNama,
                'komisi_persen'          => $komisiPersen,
                'insentif_persen'        => $insentifPersen,
                'total_muatkoran'        => $qty,
                'harga_transaksikoran'   => $harga_bersih,
                'diskon_transaksikoran'  => $diskon_total,
                'diskon_agensi'          => $diskon_agensi,
                'diskon_umum'            => $diskon_umum,
                'diskon_khusus'          => $diskon_khusus,
                'diskon_persen'          => $diskon_persen,
                'materai'                => $materaiNominal,
                'ppn_persen'             => $ppnPersenConfig,
                'insentif_transaksikoran'=> $insentif,
                'komisi_transaksikoran'  => $komisi,
                'ppn_transaksikoran'     => $ppn,
                'totaltagihan_transaksikoran' => $total_tagihan,
                'jumlahbayar_transaksikoran'  => $bayar_bersih,
                'piutang_transaksikoran'      => $piutang,
                'status_order'           => $statusOrder,
                'status_sppi'            => 'Belum_Ditandatangani',
                'disetujui_kredit'       => $request->boolean('disetujui_kredit', false),
                'disetujui_kredit_oleh'  => $request->boolean('disetujui_kredit') ? Auth::id() : null,
            ]);

            // Sinkronisasi Multi-Date ke tabel order_jadwal_muat
            // Standar Perusahaan Pers: Edisi ke-1 adalah Muat Bernilai (penuh), edisi 2..N adalah Muat Bonus (sudah terbayar di edisi awal)
            sort($rawDates);
            foreach ($rawDates as $index => $tglMuat) {
                $isFirst = ($index === 0);
                OrderJadwalMuat::create([
                    'transaksi_id'  => $transaksi->id,
                    'tanggal_muat'  => $tglMuat,
                    'edisi_ke'      => $index + 1,
                    'jenis_muat'    => $isFirst ? 'BERNILAI' : 'BONUS',
                    'nominal_muat'  => $isFirst ? $total_tagihan : 0,
                    'is_bonus'      => !$isFirst,
                    'status_tayang' => 'TERJADWAL',
                    'catatan'       => $isFirst ? 'Muat Bernilai (Induk Tagihan)' : 'Muat Bonus (Terbayar di Edisi ke-1)',
                ]);
            }

            // Auto-generate SPPI (Insertion Order)
            Sppi::create([
                'nomor_sppi'   => Sppi::createCode('KRN'),
                'media_type'   => 'koran',
                'transaksi_id' => $transaksi->id,
                'nofaktur'     => $transaksi->nofakturkoran,
                'tanggal_sppi' => $transaksi->tanggal_transaksikoran,
                'status_sppi'  => 'Belum_Ditandatangani',
            ]);

            // Catat Pembayaran Pertama / DP jika ada uang yang disetorkan
            if ($bayar_bersih > 0) {
                PembayaranIklan::create([
                    'nokwitansi'     => PembayaranIklan::createCode('KRN'),
                    'media_type'     => 'koran',
                    'transaksi_id'   => $transaksi->id,
                    'nofaktur'       => $transaksi->nofakturkoran,
                    'tanggal_bayar'  => $transaksi->tanggal_transaksikoran,
                    'nominal_bayar'  => $bayar_bersih,
                    'potongan_pph23' => 0,
                    'metode_bayar'   => ($request->jenis_pembayaran === 'Tunai') ? 'Tunai_Kasir' : 'Transfer_Bank',
                    'nama_penyetor'  => $transaksi->nama_pemasangkoran,
                    'catatan'        => 'Pembayaran awal saat pemesanan iklan di FO',
                    'kasir_user_id'  => Auth::id(),
                ]);
            }

            // Sinkronisasi Terpadu ke Buku Faktur Keuangan (1 Transaksi = 1 Faktur Resmi)
            \App\Services\FakturSyncService::syncFromTransaksi($transaksi, 'koran');

            DB::commit();

            return redirect()->route('transaksikoran.show', $transaksi->id)
                ->with('success', "Pemesanan Iklan Cetak {$transaksi->nofakturkoran} Berhasil Disimpan & Terjadwal!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal menyimpan transaksi: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Tampilkan rincian detail lengkap transaksi order (Show View)
     */
    public function show(string $id)
    {
        $transaksi = TransaksiKoran::with([
            'iklankoran', 'pelanggan', 'inputOleh', 'sppi',
            'pembayaranList.kasirUser', 'kopKota', 'kopIklan', 'salesAe', 'jadwalMuat',
            'dibatalkanOleh', 'disetujuiKreditOleh'
        ])->findOrFail($id);

        return view('pages.iklan.transaksi.koran.show', compact('transaksi'));
    }

    /**
     * Tampilkan form edit & reschedule transaksi (hanya sebelum jam cut-off ditutup)
     */
    public function edit(string $id)
    {
        $transaksi = TransaksiKoran::with([
            'iklankoran', 'pelanggan', 'kopKota', 'kopIklan', 'salesAe', 'jadwalMuat'
        ])->findOrFail($id);

        // Kunci Cut-Off & Penarikan Akuntansi: Tolak akses jika transaksi sudah melewati batas cutoff / ditarik akuntansi
        if (!$transaksi->canEdit()) {
            return redirect()->route('transaksikoran.index')
                ->with('error', "Transaksi {$transaksi->nofakturkoran} tidak dapat diedit: " . $transaksi->getCutoffLockReason());
        }
        if ($lockReason = FakturQrService::getAccountingOrCutoffLockReason($transaksi, 'koran')) {
            return redirect()->route('transaksikoran.index')
                ->with('error', "Transaksi {$transaksi->nofakturkoran} tidak dapat diedit: {$lockReason}");
        }

        $pelanggans = Pelanggan::where('is_active', true)->orderBy('nama_instansi')->get();

        $iklankoran = JenisIklan::whereHas('kategoriMedia', fn($q) => $q->where('kode', 'KRN'))
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $kopKotas = KopKota::where('is_active', true)->orderBy('nomor_halaman')->get();
        $kopIklans = KopIklan::where('is_active', true)->orderBy('urutan')->get();
        $salesAes = SalesAe::where('is_active', true)->orderBy('kode_ae')->get();

        $barisItem = $iklankoran->where('tipe_dasar', 'BARIS')->first();
        $tarifBarisAktif = $barisItem ? (int) $barisItem->tarif_dasar : (int) SistemConfig::get('tarif_per_baris', 22750);

        $configs = [
            'ppn_persen'         => SistemConfig::getPpnPersen(),
            'jam_cutoff'         => SistemConfig::getJamCutoff(),
            'is_past_cutoff'     => SistemConfig::isPastCutoff(),
            'tarif_per_baris'    => $tarifBarisAktif,
            'tarif_mmk_bw'       => (int) SistemConfig::get('tarif_mmk_bw', 25000),
            'tarif_mmk_fc'       => (int) SistemConfig::get('tarif_mmk_fc', 45000),
            'minimal_baris'      => (int) SistemConfig::get('minimal_baris', 2),
            'maks_karakter'      => (int) SistemConfig::get('maksimal_karakter_per_baris', 32),
            'diskon_agensi'      => (int) SistemConfig::get('diskon_agensi_default', 15),
            'next_nomor_memo'    => MemoUnlock::generateNomorMemo(),
            'unlocked_dates'     => MemoUnlock::approvedOpen()
                ->forDivision('iklan')
                ->whereDate('tanggal_target', '>=', now()->toDateString())
                ->pluck('tanggal_target')
                ->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString())
                ->values()
                ->all(),
            'closed_dates'       => DailyCutoff::where('is_closed', true)
                ->whereDate('tanggal_edisi', '>=', now()->toDateString())
                ->pluck('tanggal_edisi')
                ->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString())
                ->values()
                ->all(),
        ];

        $kalenderService = app(\App\Services\KalenderNasionalService::class);
        $kalenderAwal = $kalenderService->getKalenderBulan((int) date('Y'), (int) date('n'));
        $nofakturkoran = $transaksi->nofakturkoran;

        return view('pages.iklan.transaksi.koran.edit', compact(
            'transaksi', 'pelanggans', 'iklankoran', 'kopKotas', 'kopIklans', 'salesAes', 'configs', 'kalenderAwal', 'nofakturkoran'
        ));
    }

    /**
     * Update transaksi iklan koran lengkap (sebelum jam cutoff ditutup)
     */
    public function update(Request $request, string $id)
    {
        $transaksi = TransaksiKoran::with('jadwalMuat')->findOrFail($id);

        // Kunci Cut-Off: Tolak update jika sudah melewati batas cutoff
        if (!$transaksi->canEdit()) {
            return redirect()->route('transaksikoran.index')
                ->with('error', "Transaksi {$transaksi->nofakturkoran} tidak dapat diedit: " . $transaksi->getCutoffLockReason());
        }

        $messages = [
            'nama_pemasangkoran.required'     => 'Nama pemesan / instansi pemasang wajib diisi.',
            'id_iklankoran.required'          => 'Jenis iklan cetak wajib dipilih.',
            'id_iklankoran.exists'            => 'Jenis iklan yang dipilih tidak valid atau sudah nonaktif.',
            'sales_ae_id.required'            => 'Sales / AE wajib dipilih.',
            'sales_ae_id.exists'              => 'Sales / AE yang dipilih tidak terdaftar di sistem.',
            'total_muatkoran.required'        => 'Jumlah pemuatan wajib diisi.',
            'total_muatkoran.min'             => 'Jumlah pemuatan minimal 1 kali.',
            'jenis_pembayaran.required'       => 'Jenis pembayaran wajib dipilih (Tunai atau Kredit).',
            'jenis_pembayaran.in'             => 'Jenis pembayaran harus berupa Tunai atau Kredit.',
            'harga_transaksikoran.required'   => 'Harga transaksi iklan cetak wajib diisi.',
            'jumlahbayar_transaksikoran.required' => 'Jumlah bayar wajib diisi.',
        ];

        $request->validate([
            'nama_pemasangkoran'         => 'required|string',
            'alamat_pemasangkoran'       => 'nullable|string',
            'id_iklankoran'              => 'required|exists:jenis_iklan,id',
            'kategori_form'              => 'required|in:BARIS,KOLOM,DISPLAY,ADVERTORIAL,KHUSUS,BONUS',
            'halaman_iklan'              => 'nullable|string',
            'warna_iklan'                => 'nullable|string',
            'sales_ae_id'                => 'required|exists:sales_ae,id',
            'sales_iklankoran'           => 'nullable|string',
            'total_muatkoran'            => 'required|numeric|min:1',
            'jenis_pembayaran'           => 'required|in:Tunai,Kredit',
            'harga_transaksikoran'       => 'required',
            'jumlahbayar_transaksikoran' => 'required',
            'lebar_kolom'                => 'nullable|numeric|max:7',
            'tinggi_mm'                  => 'nullable|numeric|max:540',
            'file_materi'                => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,tiff|max:15360',
            'status_materi'              => 'nullable|in:Siap_Cetak,Butuh_Setting',
        ], $messages);

        $qty = (int) ($request->total_muatkoran ?? 1);

        // Validasi Aturan Bisnis 1: Minimal Baris untuk Iklan Baris sesuai Pengaturan Sistem
        if ($request->kategori_form === 'BARIS') {
            $minBarisConfig = max(1, (int) SistemConfig::get('minimal_baris', 2));
            $jmlBaris = (int) ($request->jumlah_baris ?? 0);
            if ($jmlBaris < $minBarisConfig) {
                return back()->withErrors(['jumlah_baris' => "Minimal order iklan baris adalah {$minBarisConfig} baris teks naskah."])->withInput();
            }
        }

        // Validasi Aturan Bisnis 2: Maksimal 7 Kolom
        $lebarKolom = (int) ($request->lebar_kolom ?? 1);
        if ($lebarKolom > 7) {
            return back()->withErrors(['lebar_kolom' => 'Lebar kolom iklan maksimal 7 kolom (batas fisik halaman koran).'])->withInput();
        }

        // Validasi Aturan Bisnis 3: Sinkronisasi 1-to-1 Jumlah Pemuatan & Tanggal Muat
        $rawDates = $request->tanggal_muat_list;
        if (is_string($rawDates)) {
            $rawDates = array_values(array_filter(array_map('trim', explode(',', $rawDates))));
        } elseif (!is_array($rawDates)) {
            $rawDates = [];
        }

        // Jika form edit menyertakan array 'jadwal', sinkronkan
        if (empty($rawDates) && $request->has('jadwal')) {
            $rawDates = [];
            foreach ($request->input('jadwal', []) as $jadwalItem) {
                if (!empty($jadwalItem['tanggal_muat'])) {
                    $rawDates[] = $jadwalItem['tanggal_muat'];
                }
            }
        }

        // Jika hanya 1 tanggal muat dan list kosong, fallback ke tanggal_muatkoran
        if (empty($rawDates) && $request->filled('tanggal_muatkoran')) {
            $rawDates = [$request->tanggal_muatkoran];
        }

        if (count($rawDates) !== $qty) {
            return back()->withErrors([
                'tanggal_muat_list' => "Jumlah tanggal muat yang dipilih (" . count($rawDates) . " tanggal) harus persis sama dengan jumlah pemuatan ({$qty} kali)."
            ])->withInput();
        }

        // Cek apakah ada tanggal baru yang terkunci oleh Tutup Transaksi Harian (Cut-Off)
        foreach ($rawDates as $tgl) {
            if (DailyCutoff::isDateLocked($tgl)) {
                return back()->withErrors([
                    'tanggal_muat_list' => "Edisi tanggal {$tgl} sudah ditutup (Cut-off). Gunakan Memo Unlock Supervisor untuk menjadwalkan edisi ini."
                ])->withInput();
            }
        }

        DB::beginTransaction();
        try {
            // Handle pergantian file materi jika diupload baru
            $fileMateriPath = $transaksi->file_materi;
            if ($request->hasFile('file_materi')) {
                $file = $request->file('file_materi');
                $cleanFaktur = preg_replace('/[^A-Za-z0-9_\-]/', '_', $transaksi->nofakturkoran);
                $fileName = 'materi_rev_' . time() . '_' . $cleanFaktur . '.' . $file->getClientOriginalExtension();
                $fileMateriPath = $file->storeAs('materi_iklan', $fileName, 'public');
            }

            $harga_bersih   = (int) str_replace(['.', ','], '', (string) ($request->harga_transaksikoran ?? 0));
            $isBonus = ($request->kategori_form === 'BONUS') || in_array($request->jenis_harga, ['Bonus', 'Barter']);

            if (!$isBonus && $harga_bersih < 1) {
                return back()->withInput()->withErrors([
                    'harga_transaksikoran' => 'Harga transaksi iklan cetak harus lebih besar dari Rp 0 (kecuali kategori Bonus/Barter).'
                ]);
            }

            $diskon_agensi  = (int) str_replace(['.', ','], '', $request->diskon_agensi ?? 0);
            $diskon_umum    = (int) str_replace(['.', ','], '', $request->diskon_umum ?? 0);
            $diskon_khusus  = (int) str_replace(['.', ','], '', $request->diskon_khusus ?? 0);
            $diskon_persen  = $request->filled('diskon_persen') ? (float) $request->diskon_persen : 0;

            // Perhitungan Tagihan Bruto & Diskon Fleksibel (Persen & Rupiah)
            $total_omset    = $harga_bersih * $qty;

            if ($diskon_khusus > 0) {
                if ($total_omset > 0 && $diskon_persen == 0) {
                    $diskon_persen = round(($diskon_khusus / $total_omset) * 100, 2);
                }
            } elseif ($diskon_persen > 0) {
                $diskon_khusus = (int) round(($total_omset * $diskon_persen) / 100);
            } else {
                $diskon_khusus = 0;
                $diskon_persen = 0;
            }

            $diskon_total   = $diskon_agensi + $diskon_umum + $diskon_khusus;
            $setelah_diskon = max(0, $total_omset - $diskon_total);

            $bayar_bersih   = (int) str_replace(['.', ','], '', (string) ($request->jumlahbayar_transaksikoran ?? 0));
            $ppnPersenConfig = SistemConfig::getPpnPersen();
            $materaiNominal  = 0; // Selaras dengan store: bebas bea materai standar industri

            // Dasar Pengenaan Pajak (DPP) & PPN
            $dpp            = $setelah_diskon;
            $ppn            = (int) round($dpp * ($ppnPersenConfig / 100));
            $total_tagihan  = $dpp + $ppn;

            // Aturan Pembayaran Tunai (otomatis lunas) & Kredit
            if ($request->jenis_pembayaran === 'Tunai') {
                if ($total_tagihan > 0) {
                    $bayar_bersih = $total_tagihan;
                }
            } else {
                if ($bayar_bersih > $total_tagihan) {
                    return back()->withInput()->withErrors([
                        'jumlahbayar_transaksikoran' => 'Jumlah bayar (Rp ' . number_format($bayar_bersih, 0, ',', '.') . ') tidak boleh melebihi total tagihan (Rp ' . number_format($total_tagihan, 0, ',', '.') . ').'
                    ]);
                }
            }
            if ($bayar_bersih < 0) {
                return back()->withInput()->withErrors([
                    'jumlahbayar_transaksikoran' => 'Jumlah bayar tidak boleh bernilai negatif.'
                ]);
            }

            $piutang        = max(0, $total_tagihan - $bayar_bersih);

            // Proteksi QR Pembayaran Kasir (DISETOR) & Kunci Akuntansi/Cut-off
            if ($qrLockError = FakturQrService::guardBeforeUpdate($transaksi, 'koran', (float) $bayar_bersih, (string) $request->nama_pemasangkoran, (float) $total_tagihan)) {
                DB::rollBack();
                return back()->withErrors(['error' => $qrLockError])->withInput();
            }

            // Tahap 1: Komisi Komisioner (KH / Eksternal) diambil langsung dari DPP (Netto)
            $komisionerNama = $request->filled('komisioner') ? trim($request->komisioner) : null;
            $komisiPersen   = $request->filled('komisi_persen') ? (float) $request->komisi_persen : 0;
            $komisi_input   = $request->filled('komisi_transaksikoran') ? (int) str_replace(['.', ','], '', $request->komisi_transaksikoran) : 0;

            if ($dpp <= 0) {
                $komisi = 0;
                $komisiPersen = 0;
            } elseif ($komisi_input > 0) {
                $komisi = min($dpp, $komisi_input);
                if ($komisiPersen == 0) {
                    $komisiPersen = round(($komisi / $dpp) * 100, 2);
                }
            } elseif ($komisiPersen > 0) {
                $komisi = (int) round(($dpp * $komisiPersen) / 100);
            } else {
                $komisi = 0;
                $komisiPersen = 0;
            }

            // Tahap 2: Insentif Sales (AE / Internal) diambil dari Sisa DPP setelah dikurangi Komisi Komisioner (jika KH=0 otomatis dari DPP penuh)
            $sisaDppInsentif = max(0, $dpp - $komisi);
            $insentifPersen  = $request->filled('insentif_persen') ? (float) $request->insentif_persen : 0;
            $insentif_input  = $request->filled('insentif_transaksikoran') ? (int) str_replace(['.', ','], '', $request->insentif_transaksikoran) : 0;

            if ($sisaDppInsentif <= 0) {
                $insentif = 0;
                $insentifPersen = 0;
            } elseif ($insentif_input > 0) {
                $insentif = min($sisaDppInsentif, $insentif_input);
                if ($insentifPersen == 0) {
                    $insentifPersen = round(($insentif / $sisaDppInsentif) * 100, 2);
                }
            } elseif ($insentifPersen > 0) {
                $insentif = (int) round(($sisaDppInsentif * $insentifPersen) / 100);
            } else {
                $insentif = 0;
                $insentifPersen = 0;
            }

            // Tentukan Status Order
            $statusOrder = $request->status_order ?? $transaksi->status_order;
            if ($request->jenis_pembayaran === 'Tunai') {
                if ($piutang > 0) {
                    $statusOrder = 'Menunggu_Bayar';
                } else {
                    $statusOrder = ($statusOrder === 'Menunggu_Bayar') ? 'Antrean_Pracetak' : $statusOrder;
                }
            } elseif ($request->jenis_pembayaran === 'Kredit') {
                $statusOrder = $request->boolean('disetujui_kredit') ? 'Antrean_Pracetak' : 'Menunggu_Bayar';
            }

            // Resolusi Relasi Kop Kota & Sales AE
            $kopKotaNama = $transaksi->halaman_iklan;
            if ($request->filled('kop_kota_id')) {
                $kopKota = KopKota::find($request->kop_kota_id);
                if ($kopKota) $kopKotaNama = $kopKota->nama_penempatan;
            }

            $salesNama = $transaksi->sales_iklankoran;
            if ($request->filled('sales_ae_id')) {
                $salesAe = SalesAe::find($request->sales_ae_id);
                if ($salesAe) $salesNama = "[{$salesAe->kode_ae}] {$salesAe->nama_ae}";
            }

            // Relasi atau pembuatan pelanggan jika diubah
            $pelangganId = $request->pelanggan_id ?? $transaksi->pelanggan_id;
            if (!$pelangganId && $request->filled('nama_pemasangkoran')) {
                $existingPlg = Pelanggan::where('nama_instansi', $request->nama_pemasangkoran)->first();
                if ($existingPlg) {
                    $pelangganId = $existingPlg->id;
                } else {
                    $newPlg = Pelanggan::create([
                        'kode_pelanggan' => Pelanggan::createCode(),
                        'nama_instansi'  => $request->nama_pemasangkoran,
                        'jenis_klien'    => 'Perorangan',
                        'alamat'         => $request->alamat_pemasangkoran,
                        'no_telp'        => $request->no_telp ?? null,
                        'is_active'      => true,
                    ]);
                    $pelangganId = $newPlg->id;
                }
            }

            $primaryTanggalMuat = $rawDates[0] ?? $request->tanggal_muatkoran ?? $transaksi->tanggal_muatkoran;

            // Ukuran Iklan String
            $ukuranIklan = $request->ukuran_iklan;
            if (!$ukuranIklan) {
                if ($request->kategori_form === 'BARIS') {
                    $ukuranIklan = ($request->jumlah_baris ?? 2) . ' Baris';
                } else {
                    $ukuranIklan = "{$lebarKolom} Kolom x " . ($request->tinggi_mm ?? 0) . " mm";
                }
            }

            // UPDATE DATA LENGKAP TRANSAKSI
            $transaksi->update([
                'pelanggan_id'           => $pelangganId,
                'nama_pemasangkoran'     => $request->nama_pemasangkoran,
                'nama_pic'               => $request->nama_pic,
                'alamat_pemasangkoran'   => $request->alamat_pemasangkoran ?? '-',
                'id_iklankoran'          => $request->id_iklankoran,
                'halaman_iklan'          => $kopKotaNama,
                'kop_kota_id'            => $request->kop_kota_id,
                'kop_iklan_id'           => $request->kop_iklan_id,
                'sales_ae_id'            => $request->sales_ae_id,
                'warna_iklan'            => $request->warna_iklan ?? $transaksi->warna_iklan,
                'ukuran_iklan'           => $ukuranIklan,
                'kategori_form'          => $request->kategori_form,
                'naskah_iklan_baris'     => $request->naskah_iklan_baris,
                'jumlah_baris'           => $request->jumlah_baris ?? 0,
                'lebar_kolom'            => $lebarKolom,
                'tinggi_mm'              => $request->tinggi_mm ?? 0,
                'produk_jasa'            => $request->produk_jasa ?? $transaksi->produk_jasa,
                'jenis_harga'            => $request->jenis_harga ?? $transaksi->jenis_harga ?? 'Normal',
                'jenis_pembayaran'       => $request->jenis_pembayaran,
                'jatuh_tempo_pembayaran' => $request->jatuh_tempo_pembayaran,
                'keterangan_materi'      => $request->keterangan_materi,
                'status_materi'          => $request->status_materi ?? $transaksi->status_materi ?? 'Siap_Cetak',
                'file_materi'            => $fileMateriPath,
                'kop_iklan_kota'         => $kopKotaNama,
                'tanggal_muatkoran'      => $primaryTanggalMuat,
                'tanggal_muat_list'      => $rawDates,
                'sales_iklankoran'       => $salesNama,
                'komisioner'             => $komisionerNama,
                'komisi_persen'          => $komisiPersen,
                'insentif_persen'        => $insentifPersen,
                'total_muatkoran'        => $qty,
                'harga_transaksikoran'   => $harga_bersih,
                'diskon_transaksikoran'  => $diskon_total,
                'diskon_agensi'          => $diskon_agensi,
                'diskon_umum'            => $diskon_umum,
                'diskon_khusus'          => $diskon_khusus,
                'diskon_persen'          => $diskon_persen,
                'materai'                => $materaiNominal,
                'ppn_persen'             => $ppnPersenConfig,
                'insentif_transaksikoran'=> $insentif,
                'komisi_transaksikoran'  => $komisi,
                'ppn_transaksikoran'     => $ppn,
                'totaltagihan_transaksikoran' => $total_tagihan,
                'jumlahbayar_transaksikoran'  => $bayar_bersih,
                'piutang_transaksikoran'      => $piutang,
                'status_order'           => $statusOrder,
                'disetujui_kredit'       => $request->boolean('disetujui_kredit', $transaksi->disetujui_kredit),
                'disetujui_kredit_oleh'  => $request->boolean('disetujui_kredit') ? (Auth::id() ?? $transaksi->disetujui_kredit_oleh) : null,
            ]);

            // Sinkronisasi Multi-Date ke tabel order_jadwal_muat
            // Standar Perusahaan Pers: Edisi ke-1 adalah Muat Bernilai (penuh), edisi 2..N adalah Muat Bonus (sudah terbayar di edisi awal)
            $transaksi->jadwalMuat()->delete();
            sort($rawDates);
            foreach ($rawDates as $index => $tglMuat) {
                $isFirst = ($index === 0);
                OrderJadwalMuat::create([
                    'transaksi_id'  => $transaksi->id,
                    'tanggal_muat'  => $tglMuat,
                    'edisi_ke'      => $index + 1,
                    'jenis_muat'    => $isFirst ? 'BERNILAI' : 'BONUS',
                    'nominal_muat'  => $isFirst ? $total_tagihan : 0,
                    'is_bonus'      => !$isFirst,
                    'status_tayang' => 'TERJADWAL',
                    'catatan'       => $isFirst ? 'Muat Bernilai (Induk Tagihan)' : 'Muat Bonus (Terbayar di Edisi ke-1)',
                ]);
            }

            // Sinkronisasi Pembayaran Awal / Kasir
            $pembayaranAwal = PembayaranIklan::where('transaksi_id', $transaksi->id)
                ->where('media_type', 'koran')
                ->oldest()
                ->first();

            if ($bayar_bersih > 0) {
                if ($pembayaranAwal) {
                    $pembayaranAwal->update([
                        'nominal_bayar' => $bayar_bersih,
                        'nama_penyetor' => $transaksi->nama_pemasangkoran,
                    ]);
                } else {
                    PembayaranIklan::create([
                        'nokwitansi'     => PembayaranIklan::createCode('KRN'),
                        'media_type'     => 'koran',
                        'transaksi_id'   => $transaksi->id,
                        'nofaktur'       => $transaksi->nofakturkoran,
                        'tanggal_bayar'  => $transaksi->tanggal_transaksikoran,
                        'nominal_bayar'  => $bayar_bersih,
                        'potongan_pph23' => 0,
                        'metode_bayar'   => ($request->jenis_pembayaran === 'Tunai') ? 'Tunai_Kasir' : 'Transfer_Bank',
                        'nama_penyetor'  => $transaksi->nama_pemasangkoran,
                        'catatan'        => 'Pembayaran awal transaksi FO (Revisi Edit)',
                        'kasir_user_id'  => Auth::id(),
                    ]);
                }
            } elseif ($pembayaranAwal && $bayar_bersih == 0 && str_contains($pembayaranAwal->catatan, 'Pembayaran awal')) {
                $pembayaranAwal->delete();
            }

            // Sinkronisasi Terpadu ke Buku Faktur Keuangan (1 Transaksi = 1 Faktur Resmi)
            \App\Services\FakturSyncService::syncFromTransaksi($transaksi, 'koran');

            DB::commit();

            return redirect()->route('transaksikoran.show', $transaksi->id)
                ->with('success', "Seluruh data transaksi {$transaksi->nofakturkoran} berhasil diperbarui dan disinkronkan!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal memperbarui transaksi: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Prosedur Pembatalan Transaksi Iklan Standar Pers
     */
    public function batalkan(Request $request, string $id)
    {
        $transaksi = TransaksiKoran::findOrFail($id);

        if ($transaksi->is_pulled_akuntansi) {
            return back()->with('error', "Penolakan: Order {$transaksi->nofakturkoran} sudah dibukukan di Divisi Akuntansi (GL). Pembatalan atau koreksi piutang wajib melalui penerbitan Nota Kredit (Credit Note) di Divisi Akuntansi.");
        }

        $request->validate([
            'alasan_batal' => 'required|string|min:5|max:500',
        ]);

        if ($qrCancelError = FakturQrService::guardBeforeCancelOrDelete($transaksi, 'koran')) {
            return back()->with('error', $qrCancelError);
        }

        $transaksi->update([
            'status_order'            => 'Batal',
            'alasan_batal'            => $request->alasan_batal,
            'dibatalkan_at'           => now(),
            'dibatalkan_oleh_user_id' => Auth::id(),
        ]);

        // Tandai seluruh jadwal muat menjadi BATAL
        $transaksi->jadwalMuat()->update(['status_tayang' => 'BATAL']);

        // Sinkronisasi status pembatalan ke Buku Faktur Keuangan & QR Pembayaran
        \App\Services\FakturSyncService::cancelFaktur($transaksi->nofakturkoran, $request->alasan_batal);
        FakturQrService::batalkan($transaksi->id, 'koran', "Transaksi dibatalkan: {$request->alasan_batal}");

        return redirect()->route('transaksikoran.show', $transaksi->id)
            ->with('success', "Order {$transaksi->nofakturkoran} resmi DIBATALKAN. Audit log pembatalan telah dicatat.");
    }

    /**
     * Cetak Lembar Kerja Pracetak (Job Ticket untuk setter & layout redaksi)
     */
    public function lembarKerjaPracetak(string $id)
    {
        $transaksi = TransaksiKoran::with([
            'iklankoran', 'pelanggan', 'inputOleh', 'sppi',
            'kopKota', 'kopIklan', 'salesAe', 'jadwalMuat'
        ])->findOrFail($id);

        return view('pages.iklan.transaksi.koran.lembar_kerja_pracetak', compact('transaksi'));
    }

    /**
     * Cetak faktur transaksi koran standar pers
     */
    public function cetak(string $id)
    {
        $transaksi = TransaksiKoran::with([
            'iklankoran', 'pelanggan', 'inputOleh', 'sppi',
            'pembayaranList', 'kopKota', 'kopIklan', 'salesAe', 'jadwalMuat'
        ])->findOrFail($id);

        $qrFaktur = FakturQrService::resolveForCetak($transaksi, 'koran');
        $qrSvg    = $qrFaktur ? FakturQrService::renderSvg($qrFaktur, 106) : null;

        return view('pages.iklan.transaksi.koran.cetak', compact('transaksi', 'qrFaktur', 'qrSvg'));
    }

    /**
     * Hapus transaksi (Hanya untuk order draft)
     */
    public function destroy(string $id)
    {
        $transaksi = TransaksiKoran::findOrFail($id);

        if ($transaksi->is_pulled_akuntansi) {
            return response()->json([
                'status'  => 'error',
                'message' => "Order {$transaksi->nofakturkoran} sudah dibukukan di Divisi Akuntansi (GL) dan tidak dapat dihapus. Gunakan prosedur Nota Kredit (Credit Note) Akuntansi.",
            ], 422);
        }

        if ($qrDelError = FakturQrService::guardBeforeCancelOrDelete($transaksi, 'koran')) {
            return response()->json([
                'status'  => 'error',
                'message' => $qrDelError,
            ], 422);
        }

        if ($transaksi->jumlahbayar_transaksikoran > 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Order yang sudah memiliki riwayat pembayaran tidak dapat dihapus permanen. Gunakan prosedur Pembatalan Transaksi.'
            ], 422);
        }

        FakturQrService::batalkan($transaksi->id, 'koran', 'Transaksi dihapus');
        \App\Services\FakturSyncService::deleteFaktur($transaksi->nofakturkoran);
        $transaksi->delete();

        return response()->json(['status' => 'success']);
    }
}
