<?php

namespace Database\Seeders;

use App\Models\JenisIklan;
use App\Models\KopIklan;
use App\Models\KopKota;
use App\Models\Pelanggan;
use App\Models\SalesAe;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use App\Services\FakturSyncService;
use App\Services\NomorDokumenService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IklanCutoffBelumPostingSeeder extends Seeder
{
    /**
     * Seeder 5 faktur iklan beragam yang sudah melewati jam cut-off
     * pada tanggal 17, 16, dan 13 Desember 2026, namun belum ditarik/diposting ke jurnal.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $aeFo   = SalesAe::where('kode_ae', 'FO')->first() ?? SalesAe::first();
            $aeS67  = SalesAe::where('kode_ae', 'S67')->first() ?? $aeFo;
            $aeS12  = SalesAe::where('kode_ae', 'S12')->first() ?? $aeFo;

            $halCover = KopKota::where('kode', 'HAL1')->first() ?? KopKota::first();
            $halTsk   = KopKota::where('kode', 'HAL6_KOTA_TSK')->first()
                ?? KopKota::where('kode', 'HAL3_KAB_TSK')->first()
                ?? $halCover;
            $kopHilang = KopIklan::where('kode', 'HILANG')->first() ?? KopIklan::first();

            $plgBjb    = Pelanggan::where('kode_pelanggan', 'PLG-0004')->first() ?? Pelanggan::first();
            $plgAsia   = Pelanggan::where('kode_pelanggan', 'PLG-0009')->first() ?? Pelanggan::first();
            $plgWalkin = Pelanggan::where('kode_pelanggan', 'PLG-0005')->first() ?? Pelanggan::first();
            $plgPemkot = Pelanggan::where('kode_pelanggan', 'PLG-0001')->first() ?? Pelanggan::first();
            $plgBi     = Pelanggan::where('kode_pelanggan', 'PLG-0008')->first() ?? Pelanggan::first();

            // 1. Tanggal 17/12/2026 — Koran Cetak (Iklan Kolom BW 2x100, Kredit)
            if (!TransaksiKoran::where('keterangan_materi', 'like', '%[SEED-CUTOFF-01]%')->exists()) {
                $tgl17 = Carbon::parse('2026-12-17');
                $jenisKolom = JenisIklan::where('kode_jenis', 'KLM_BW_2X100')->first()
                    ?? JenisIklan::where('kategori_iklan', 'KRN')->first();

                $harga   = 1600000;
                $diskon  = 0;
                $ppn     = 192000; // 12%
                $total   = 1792000;

                $trx1 = TransaksiKoran::create([
                    'nofakturkoran'               => NomorDokumenService::generateFaktur($tgl17, 'CTK'),
                    'tanggal_transaksikoran'      => '2026-12-17',
                    'tanggal_muatkoran'           => '2026-12-17',
                    'tanggal_muat_list'           => ['2026-12-17'],
                    'pelanggan_id'                => $plgBjb?->id,
                    'nama_pemasangkoran'          => $plgBjb?->nama_instansi ?? 'PT Bank BJB Kantor Cabang Tasikmalaya',
                    'nama_pic'                    => $plgBjb?->nama_pic ?? 'Humas BJB',
                    'alamat_pemasangkoran'        => $plgBjb?->alamat ?? 'Jl. Mayor Utarya No. 20, Kota Tasikmalaya',
                    'id_iklankoran'               => $jenisKolom?->id,
                    'kategori_form'               => 'KOLOM',
                    'halaman_iklan'               => $halTsk?->nama_penempatan ?? 'Halaman 6 (Kota Tasikmalaya)',
                    'kop_kota_id'                 => $halTsk?->id,
                    'warna_iklan'                 => 'BW',
                    'ukuran_iklan'                => '2 Kolom × 100 mm (200 mmk)',
                    'lebar_kolom'                 => 2,
                    'tinggi_mm'                   => 100,
                    'produk_jasa'                 => 'Iklan Kolom Layanan Perbankan BJB',
                    'jenis_pembayaran'            => 'Kredit',
                    'jatuh_tempo_pembayaran'      => '2026-12-31',
                    'keterangan_materi'           => '[SEED-CUTOFF-01] Iklan kolom layanan akhir tahun Bank BJB',
                    'status_materi'               => 'Siap_Cetak',
                    'sales_ae_id'                 => $aeS12?->id,
                    'sales_iklankoran'            => $aeS12?->nama_ae ?? 'Front Office',
                    'komisi_persen'               => 0,
                    'insentif_persen'             => 0,
                    'total_muatkoran'             => 1,
                    'harga_transaksikoran'        => $harga,
                    'diskon_transaksikoran'       => $diskon,
                    'ppn_persen'                  => 12,
                    'insentif_transaksikoran'     => 0,
                    'komisi_transaksikoran'       => 0,
                    'ppn_transaksikoran'          => $ppn,
                    'totaltagihan_transaksikoran' => $total,
                    'jumlahbayar_transaksikoran'  => 0,
                    'piutang_transaksikoran'      => $total,
                    'status_order'                => 'Terbit',
                    'is_pulled_akuntansi'         => false,
                    'pulled_at'                   => null,
                ]);
                FakturSyncService::syncFromTransaksi($trx1, 'koran', false);
            }

            // 2. Tanggal 17/12/2026 — Iklan Online (Banner Header, Kredit dengan Diskon)
            if (!TransaksiOnline::where('no_spk', 'SEED-CUTOFF-02')->exists()) {
                $tgl17 = Carbon::parse('2026-12-17');
                $jenisOnline = JenisIklan::where('kode_jenis', 'ONL001')->first()
                    ?? JenisIklan::whereHas('kategoriMedia', fn ($q) => $q->where('kode', 'ONL'))->first();

                $harga   = 1500000;
                $diskon  = 150000;
                $ppn     = 162000; // 12% * 1.350.000
                $total   = 1512000;

                $trx2 = TransaksiOnline::create([
                    'nofakturonline'               => NomorDokumenService::generateFaktur($tgl17, 'ONL'),
                    'tanggal_transaksionline'      => '2026-12-17',
                    'tanggal_muatiklanonline'      => '2026-12-17',
                    'tanggal_selesai_tayang'       => '2026-12-24',
                    'tanggal_muat_list'            => json_encode(['2026-12-17']),
                    'pelanggan_id'                 => $plgAsia?->id,
                    'nama_pemasangonline'          => $plgAsia?->nama_instansi ?? 'Asia Plaza Tasikmalaya (PT Asia Sanprima Jaya)',
                    'nama_pic'                     => $plgAsia?->nama_pic ?? 'Marketing Asia Plaza',
                    'alamat_pemasangonline'        => $plgAsia?->alamat ?? 'Jl. KHZ. Mustofa No. 326, Tasikmalaya',
                    'produk_jasa'                  => 'Banner Promo Year End Sale',
                    'no_spk'                       => 'SEED-CUTOFF-02',
                    'id_iklanonline'               => $jenisOnline?->id,
                    'sales_ae_id'                  => $aeS67?->id,
                    'sales_iklanonline'            => $aeS67?->nama_ae ?? 'Front Office',
                    'total_muatiklanonline'        => 1,
                    'portal_iklanonline'           => 'kabarpriangan.pikiran-rakyat.com',
                    'platforms_publikasi'          => ['Website Portal', 'Instagram'],
                    'skema_pembayaran'             => 'Kredit',
                    'status_produksi'              => 'tayang',
                    'kategori_produk_publikasi'    => ['Banner Digital'],
                    'bentuk_publikasi'             => 'Banner Leaderboard 728x90',
                    'materi_iklan'                 => 'Banner promo akhir tahun Asia Plaza',
                    'harga_transaksionline'        => $harga,
                    'diskon_transaksionline'       => $diskon,
                    'insentif_transaksionline'     => 0,
                    'komisi_transaksionline'       => 0,
                    'ppn_persen'                   => 12,
                    'ppn_transaksionline'          => $ppn,
                    'totaltagihan_transaksionline' => $total,
                    'jumlahbayar_transaksionline'  => 0,
                    'piutang_transaksionline'      => $total,
                    'is_pulled_akuntansi'          => false,
                    'pulled_at'                    => null,
                ]);
                FakturSyncService::syncFromTransaksi($trx2, 'online', false);
            }

            // 3. Tanggal 16/12/2026 — Koran Cetak (Iklan Baris 3 Baris, Tunai)
            if (!TransaksiKoran::where('keterangan_materi', 'like', '%[SEED-CUTOFF-03]%')->exists()) {
                $tgl16 = Carbon::parse('2026-12-16');
                $jenisBaris = JenisIklan::where('kode_jenis', 'BARIS')->first()
                    ?? JenisIklan::where('kategori_iklan', 'KRN')->first();

                $harga   = 68250; // 3 baris x 22.750
                $diskon  = 0;
                $ppn     = 8190;  // 12%
                $total   = 76440;

                $trx3 = TransaksiKoran::create([
                    'nofakturkoran'               => NomorDokumenService::generateFaktur($tgl16, 'CTK'),
                    'tanggal_transaksikoran'      => '2026-12-16',
                    'tanggal_muatkoran'           => '2026-12-16',
                    'tanggal_muat_list'           => ['2026-12-16'],
                    'pelanggan_id'                => $plgWalkin?->id,
                    'nama_pemasangkoran'          => $plgWalkin?->nama_instansi ?? 'Budi Santoso (Walk-in Customer)',
                    'nama_pic'                    => 'Budi Santoso',
                    'alamat_pemasangkoran'        => $plgWalkin?->alamat ?? 'Jl. Tentara Pelajar No. 45, Tasikmalaya',
                    'id_iklankoran'               => $jenisBaris?->id,
                    'kategori_form'               => 'BARIS',
                    'kop_iklan_id'                => $kopHilang?->id,
                    'halaman_iklan'               => $halTsk?->nama_penempatan ?? 'Halaman 6 (Kota Tasikmalaya)',
                    'kop_kota_id'                 => $halTsk?->id,
                    'warna_iklan'                 => 'BW',
                    'ukuran_iklan'                => '3 Baris',
                    'jumlah_baris'                => 3,
                    'naskah_iklan_baris'          => 'HILANG STNK MTR HONDA Z 1234 AB AN BUDI SANTOSO HUB 085223344556',
                    'produk_jasa'                 => 'Iklan Baris Kehilangan STNK',
                    'jenis_pembayaran'            => 'Tunai',
                    'keterangan_materi'           => '[SEED-CUTOFF-03] Iklan baris kehilangan',
                    'status_materi'               => 'Siap_Cetak',
                    'sales_ae_id'                 => $aeFo?->id,
                    'sales_iklankoran'            => $aeFo?->nama_ae ?? 'Front Office',
                    'komisi_persen'               => 0,
                    'insentif_persen'             => 0,
                    'total_muatkoran'             => 1,
                    'harga_transaksikoran'        => $harga,
                    'diskon_transaksikoran'       => $diskon,
                    'ppn_persen'                  => 12,
                    'insentif_transaksikoran'     => 0,
                    'komisi_transaksikoran'       => 0,
                    'ppn_transaksikoran'          => $ppn,
                    'totaltagihan_transaksikoran' => $total,
                    'jumlahbayar_transaksikoran'  => 0,
                    'piutang_transaksikoran'      => $total,
                    'status_order'                => 'Terbit',
                    'is_pulled_akuntansi'         => false,
                    'pulled_at'                   => null,
                ]);
                FakturSyncService::syncFromTransaksi($trx3, 'koran', false);
            }

            // 4. Tanggal 16/12/2026 — Priangan TV (Video Lipsus, Kredit)
            if (!TransaksiPriangan::where('no_spk', 'SEED-CUTOFF-04')->exists()) {
                $tgl16 = Carbon::parse('2026-12-16');
                $jenisTv = JenisIklan::where('kode_jenis', 'PTV009')->first()
                    ?? JenisIklan::whereHas('kategoriMedia', fn ($q) => $q->where('kode', 'PTV'))->first();

                $harga   = 2500000;
                $diskon  = 0;
                $ppn     = 300000; // 12%
                $total   = 2800000;

                $trx4 = TransaksiPriangan::create([
                    'nofakturpriangan'               => NomorDokumenService::generateFaktur($tgl16, 'PTV'),
                    'tanggal_transaksipriangan'      => '2026-12-16',
                    'tanggal_muatiklanpriangan'      => '2026-12-16',
                    'tanggal_muat_list'              => json_encode(['2026-12-16']),
                    'pelanggan_id'                   => $plgPemkot?->id,
                    'nama_pemasangpriangan'          => $plgPemkot?->nama_instansi ?? 'Bagian Protokol & Kompim Pemkot Tasikmalaya',
                    'nama_pic'                       => $plgPemkot?->nama_pic ?? 'Prokopim Pemkot',
                    'alamat_pemasangpriangan'        => $plgPemkot?->alamat ?? 'Jl. Letnan Harun No. 1, Kota Tasikmalaya',
                    'produk_jasa'                    => 'Liputan Khusus Pembangunan Daerah',
                    'no_spk'                         => 'SEED-CUTOFF-04',
                    'id_iklanpriangan'               => $jenisTv?->id,
                    'platforms_publikasi'            => ['YouTube Priangan TV', 'Instagram Priangan TV'],
                    'materi_iklan'                   => 'Video liputan khusus capaian program akhir tahun',
                    'durasi_detik'                   => 240,
                    'jam_tayang'                     => '19:00 WIB',
                    'status_tayang'                  => 'tayang',
                    'sales_ae_id'                    => $aeS67?->id,
                    'sales_iklanpriangan'            => $aeS67?->nama_ae ?? 'Front Office',
                    'total_muatiklanpriangan'        => 1,
                    'harga_transaksipriangan'        => $harga,
                    'diskon_transaksipriangan'       => $diskon,
                    'insentif_transaksipriangan'     => 0,
                    'komisi_transaksipriangan'       => 0,
                    'ppn_persen'                     => 12,
                    'ppn_transaksipriangan'          => $ppn,
                    'totaltagihan_transaksipriangan' => $total,
                    'jumlahbayar_transaksipriangan'  => 0,
                    'piutang_transaksipriangan'      => $total,
                    'is_pulled_akuntansi'            => false,
                    'pulled_at'                      => null,
                ]);
                FakturSyncService::syncFromTransaksi($trx4, 'tv', false);
            }

            // 5. Tanggal 13/12/2026 — Koran Cetak (Iklan Display Full Color 2x100, Kredit)
            if (!TransaksiKoran::where('keterangan_materi', 'like', '%[SEED-CUTOFF-05]%')->exists()) {
                $tgl13 = Carbon::parse('2026-12-13');
                $jenisDisplay = JenisIklan::where('kode_jenis', 'DISP_FC_CUST')->first()
                    ?? JenisIklan::where('kategori_iklan', 'KRN')->first();

                $harga   = 9000000; // 2 kolom x 100 mm x Rp 45.000
                $diskon  = 500000;
                $ppn     = 1020000; // 12% * 8.500.000
                $total   = 9520000;

                $trx5 = TransaksiKoran::create([
                    'nofakturkoran'               => NomorDokumenService::generateFaktur($tgl13, 'CTK'),
                    'tanggal_transaksikoran'      => '2026-12-13',
                    'tanggal_muatkoran'           => '2026-12-13',
                    'tanggal_muat_list'           => ['2026-12-13'],
                    'pelanggan_id'                => $plgBi?->id,
                    'nama_pemasangkoran'          => $plgBi?->nama_instansi ?? 'Bank Indonesia Tasikmalaya',
                    'nama_pic'                    => $plgBi?->nama_pic ?? 'Humas BI Tasikmalaya',
                    'alamat_pemasangkoran'        => $plgBi?->alamat ?? 'Jl. Sutisna Senjaya No. 19, Tasikmalaya',
                    'id_iklankoran'               => $jenisDisplay?->id,
                    'kategori_form'               => 'DISPLAY',
                    'halaman_iklan'               => $halCover?->nama_penempatan ?? 'Halaman 1 (Halaman Depan / Cover)',
                    'kop_kota_id'                 => $halCover?->id,
                    'warna_iklan'                 => 'FC',
                    'ukuran_iklan'                => '2 Kolom × 100 mm (200 mmk)',
                    'lebar_kolom'                 => 2,
                    'tinggi_mm'                   => 100,
                    'produk_jasa'                 => 'Iklan Display Edukasi QRIS Bank Indonesia',
                    'jenis_pembayaran'            => 'Kredit',
                    'jatuh_tempo_pembayaran'      => '2026-12-27',
                    'keterangan_materi'           => '[SEED-CUTOFF-05] Iklan display Full Color edukasi QRIS',
                    'status_materi'               => 'Siap_Cetak',
                    'sales_ae_id'                 => $aeS12?->id,
                    'sales_iklankoran'            => $aeS12?->nama_ae ?? 'Front Office',
                    'komisi_persen'               => 0,
                    'insentif_persen'             => 0,
                    'total_muatkoran'             => 1,
                    'harga_transaksikoran'        => $harga,
                    'diskon_transaksikoran'       => $diskon,
                    'ppn_persen'                  => 12,
                    'insentif_transaksikoran'     => 0,
                    'komisi_transaksikoran'       => 0,
                    'ppn_transaksikoran'          => $ppn,
                    'totaltagihan_transaksikoran' => $total,
                    'jumlahbayar_transaksikoran'  => 0,
                    'piutang_transaksikoran'      => $total,
                    'status_order'                => 'Terbit',
                    'is_pulled_akuntansi'         => false,
                    'pulled_at'                   => null,
                ]);
                FakturSyncService::syncFromTransaksi($trx5, 'koran', false);
            }
        });
    }
}
