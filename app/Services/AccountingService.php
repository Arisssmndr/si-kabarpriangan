<?php

namespace App\Services;

use App\Models\AccountingAccountMapping;
use App\Models\Agen;
use App\Models\AkunPerkiraan;
use App\Models\AsetTetap;
use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\Faktur;
use App\Models\LogHitungAkuntansi;
use App\Models\MemoUnlock;
use App\Models\PaketIklan;
use App\Models\PembayaranFaktur;
use App\Models\PenugasanInkaso;
use App\Models\PeriodeAkuntansi;
use App\Models\SetoranInkasoLapangan;
use App\Models\ShiftKasir;
use App\Models\SirkulasiFakturBulanan;
use App\Services\FakturSyncService;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\SistemConfig;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingService
{
    /**
     * Definisi default mapping akun COA 7-segmen standar perusahaan.
     */
    public function getDefaultAccountMappings(): array
    {
        return [
            'kas_operasional' => [
                'label'          => 'Kas Tunai Operasional / Kasir',
                'kategori_modul' => 'Kas & Bank',
                'kode_perkiraan' => '1.00.00.01.01',
                'nama_perkiraan' => 'KAS SK PRI',
                'keterangan'     => 'Penampung setoran tunai fisik kasir harian.',
            ],
            'bank_bca' => [
                'label'          => 'Bank BCA Giro Tasikmalaya',
                'kategori_modul' => 'Kas & Bank',
                'kode_perkiraan' => '1.00.01.01.01.05',
                'nama_perkiraan' => 'BANK BCA Cab Tasikmalaya',
                'keterangan'     => 'Rekening penerimaan transfer & giro BCA serta QRIS utama.',
            ],
            'bank_bjb' => [
                'label'          => 'Bank BJB Giro Tasik',
                'kategori_modul' => 'Kas & Bank',
                'kode_perkiraan' => '1.00.01.01.01.00',
                'nama_perkiraan' => 'BANK JABAR TSM A/C 6270-SETOR',
                'keterangan'     => 'Rekening penerimaan transfer Bank BJB.',
            ],
            'piutang_iklan' => [
                'label'          => 'Piutang Usaha Iklan Umum',
                'kategori_modul' => 'Piutang (AR)',
                'kode_perkiraan' => '1.00.04.01.01.01',
                'nama_perkiraan' => 'IKLAN SK.PRI',
                'keterangan'     => 'Sub-ledger piutang iklan Koran, Online, TV & Paket.',
            ],
            'piutang_sirkulasi' => [
                'label'          => 'Piutang Usaha Koran Sirkulasi',
                'kategori_modul' => 'Piutang (AR)',
                'kode_perkiraan' => '1.00.04.01.01.00',
                'nama_perkiraan' => 'SIRKULASI SK.PRI',
                'keterangan'     => 'Sub-ledger piutang agen & distribusi koran.',
            ],
            'piutang_pph23' => [
                'label'          => 'Piutang Pajak PPh Pasal 23',
                'kategori_modul' => 'Pajak & Piutang',
                'kode_perkiraan' => '1.00.06.01.01.00.00001',
                'nama_perkiraan' => 'Piutang Pajak PPh Pasal 23',
                'keterangan'     => 'Kredit bukti potong PPh 23 dari pemasang iklan instansi/PT.',
            ],
            'ppn_masukan' => [
                'label'          => 'Pajak PPN Masukan (AP Vendor)',
                'kategori_modul' => 'Pajak & Piutang',
                'kode_perkiraan' => '1.00.06.01.01.01.00001',
                'nama_perkiraan' => 'PPN Masukan (Dapat Dikreditkan)',
                'keterangan'     => 'PPN yang dipungut supplier/vendor dan dapat dikreditkan pada SPT Masa PPN.',
            ],
            'uang_muka_kasbon' => [
                'label'          => 'Uang Muka / Panjar Operasional (Kasbon)',
                'kategori_modul' => 'Kas & Bank',
                'kode_perkiraan' => '1.00.05.01.01.00.00001',
                'nama_perkiraan' => 'Uang Muka / Panjar Operasional (Kasbon)',
                'keterangan'     => 'Penampung panjar DP Kasbon sebelum dipertanggungjawabkan (LPJ) menjadi beban GL.',
            ],
            'uang_muka_iklan' => [
                'label'          => 'Uang Muka / Pendapatan Diterima Di Muka',
                'kategori_modul' => 'Kewajiban & Pajak',
                'kode_perkiraan' => '2.00.01.01.01.01',
                'nama_perkiraan' => 'HUTANG IKLAN',
                'keterangan'     => 'DP atau bayar di muka iklan sebelum tanggal terbit (PSAK 72).',
            ],
            'ppn_keluaran' => [
                'label'          => 'Utang Pajak PPN Keluaran',
                'kategori_modul' => 'Kewajiban & Pajak',
                'kode_perkiraan' => '2.00.03.01.01.00.01',
                'nama_perkiraan' => 'Hutang PPn Iklan SK PRI',
                'keterangan'     => 'PPN yang dipungut atas faktur penjualan iklan.',
            ],
            'utang_pph23' => [
                'label'          => 'Utang Pajak PPh Pasal 23',
                'kategori_modul' => 'Kewajiban & Pajak',
                'kode_perkiraan' => '2.00.03.01.01.01',
                'nama_perkiraan' => 'Hutang PPh',
                'keterangan'     => 'Potongan PPh 23 atas tagihan jasa vendor/percetakan.',
            ],
            'utang_usaha_ap' => [
                'label'          => 'Utang Usaha Vendor / Supplier (AP)',
                'kategori_modul' => 'Utang Usaha (AP)',
                'kode_perkiraan' => '2.00.00.01.01',
                'nama_perkiraan' => 'HUTANG USAHA SK PRI',
                'keterangan'     => 'Utang usaha tagihan supplier kertas, tinta, percetakan & jasa.',
            ],
            'modal_disetor' => [
                'label'          => 'Modal Disetor Pemegang Saham',
                'kategori_modul' => 'Ekuitas',
                'kode_perkiraan' => '3.00.01.01.01.00.00001',
                'nama_perkiraan' => 'Modal Disetor PT Berkah Pikiran Rakyat',
                'keterangan'     => 'Akun modal dasar & disetor perusahaan.',
            ],
            'laba_ditahan' => [
                'label'          => 'Laba Ditahan',
                'kategori_modul' => 'Ekuitas',
                'kode_perkiraan' => '3.00.02.01.01.00.00001',
                'nama_perkiraan' => 'Laba Ditahan',
                'keterangan'     => 'Akumulasi laba ditahan lintas periode tutup buku.',
            ],
            'laba_tahun_berjalan' => [
                'label'          => 'Laba Tahun Berjalan (Closing)',
                'kategori_modul' => 'Ekuitas',
                'kode_perkiraan' => '3.00.03.01.01.00.00001',
                'nama_perkiraan' => 'Laba Tahun Berjalan',
                'keterangan'     => 'Penampung jurnal penutup Laba Rugi akhir periode.',
            ],
            'pendapatan_koran' => [
                'label'          => 'Pendapatan Iklan Koran',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.01.01.01.00.00001',
                'nama_perkiraan' => 'Pendapatan Iklan Kolom Koran',
                'keterangan'     => 'Pengakuan omset DPP iklan cetak koran.',
            ],
            'pendapatan_online' => [
                'label'          => 'Pendapatan Iklan Media Online',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.02.01.01.00.00001',
                'nama_perkiraan' => 'Pendapatan Iklan Media Online',
                'keterangan'     => 'Pengakuan omset DPP iklan web/portal online.',
            ],
            'pendapatan_tv' => [
                'label'          => 'Pendapatan Iklan Priangan TV',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.03.01.01.00.00001',
                'nama_perkiraan' => 'Pendapatan Iklan Priangan TV',
                'keterangan'     => 'Pengakuan omset DPP iklan siaran/konten TV.',
            ],
            'pendapatan_sirkulasi' => [
                'label'          => 'Pendapatan Sirkulasi Koran Cetak (Umum)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.04.01.01.00.00001',
                'nama_perkiraan' => 'Pendapatan Sirkulasi Koran Cetak',
                'keterangan'     => 'Pengakuan penjualan koran ke agen & pelanggan (fallback umum).',
            ],
            'pendapatan_sirkulasi_langganan' => [
                'label'          => 'Pendapatan Sirkulasi — Langganan (.00)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.04.01.01.00',
                'nama_perkiraan' => 'Pendapatan Sirkulasi Langganan',
                'keterangan'     => 'Pos jurnal khusus omset koran Langganan berujung .00 (terpisah dari Eceran).',
            ],
            'pendapatan_sirkulasi_eceran' => [
                'label'          => 'Pendapatan Sirkulasi — Eceran (.01)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.04.01.01.01',
                'nama_perkiraan' => 'Pendapatan Sirkulasi Eceran',
                'keterangan'     => 'Pos jurnal khusus omset koran Eceran/Konsinyasi berujung .01 (terpisah dari Langganan).',
            ],
            'retur_iklan' => [
                'label'          => 'Koreksi & Diskon Penjualan Iklan (CN-IKL)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.05.01.01.00.00001',
                'nama_perkiraan' => 'Koreksi & Diskon Penjualan Iklan (CN-IKL)',
                'keterangan'     => 'Akun kontra pendapatan nota kredit koreksi iklan.',
            ],
            'retur_sirkulasi' => [
                'label'          => 'Retur & Koreksi Sirkulasi Koran (CN-SIR / BAPR)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.05.01.02.00.00001',
                'nama_perkiraan' => 'Retur & Koreksi Sirkulasi Koran (CN-SIR)',
                'keterangan'     => 'Akun kontra pendapatan retur fisik BAPR & nota kredit agen.',
            ],
            'retur_sirkulasi_langganan' => [
                'label'          => 'Retur & CN Sirkulasi — Langganan (.00)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.05.01.02.00',
                'nama_perkiraan' => 'Retur Sirkulasi Langganan',
                'keterangan'     => 'Pos jurnal khusus retur & selisih koran Langganan berujung .00 (tidak disatukan dengan Eceran).',
            ],
            'retur_sirkulasi_eceran' => [
                'label'          => 'Retur & CN Sirkulasi — Eceran (.01)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.05.01.02.01',
                'nama_perkiraan' => 'Retur Sirkulasi Eceran',
                'keterangan'     => 'Pos jurnal khusus retur & selisih koran Eceran berujung .01 (tidak disatukan dengan Langganan).',
            ],
            'aset_tetap_default' => [
                'label'          => 'Aset Tetap Mesin, Bangunan & Peralatan',
                'kategori_modul' => 'Aset & Penyusutan',
                'kode_perkiraan' => '1.00.10.01.01.00.00001',
                'nama_perkiraan' => 'Aset Tetap Mesin Cetak & Komputer',
                'keterangan'     => 'Akun perolehan aset tetap perusahaan.',
            ],
            'akumulasi_penyusutan' => [
                'label'          => 'Akumulasi Penyusutan Aktiva Tetap',
                'kategori_modul' => 'Aset & Penyusutan',
                'kode_perkiraan' => '1.00.11.01.01.00.00001',
                'nama_perkiraan' => 'Akumulasi Penyusutan Aktiva Tetap',
                'keterangan'     => 'Kontra-aset akumulasi depresiasi bulanan.',
            ],
            'beban_penyusutan' => [
                'label'          => 'Beban Penyusutan Aset Tetap',
                'kategori_modul' => 'Aset & Penyusutan',
                'kode_perkiraan' => '6.00.22.01.01.00.00001',
                'nama_perkiraan' => 'Beban Penyusutan Aset Tetap',
                'keterangan'     => 'Beban depresiasi bulanan aset tetap ke GL.',
            ],
            'beban_admin_bank' => [
                'label'          => 'Beban Administrasi & Biaya Bank',
                'kategori_modul' => 'Rekonsiliasi Bank',
                'kode_perkiraan' => '6.00.01.01.01.02.02.05',
                'nama_perkiraan' => 'BY.ADM.BANK',
                'keterangan'     => 'Penyesuaian biaya admin rekening koran bank.',
            ],
            'beban_insentif_sales' => [
                'label'          => 'Beban Insentif Salesman / AE',
                'kategori_modul' => 'Beban Operasional Iklan',
                'kode_perkiraan' => '6.00.01.00.01.02.02.00',
                'nama_perkiraan' => 'Insentif Salesman',
                'keterangan'     => 'Pencairan insentif Sales/AE setelah faktur iklan lunas.',
            ],
            'beban_komisi_humas' => [
                'label'          => 'Beban Komisi Humas (KH)',
                'kategori_modul' => 'Beban Operasional Iklan',
                'kode_perkiraan' => '6.00.01.00.01.02.02.01',
                'nama_perkiraan' => 'Komisi Humas',
                'keterangan'     => 'Pencairan komisi humas/agensi setelah faktur iklan lunas.',
            ],
            'pendapatan_bunga_bank' => [
                'label'          => 'Pendapatan Jasa Giro / Bunga Bank',
                'kategori_modul' => 'Rekonsiliasi Bank',
                'kode_perkiraan' => '7.00.01.01.01',
                'nama_perkiraan' => 'JASA GIRO / TABUNGAN',
                'keterangan'     => 'Penyesuaian jasa giro / bunga rekening koran bank.',
            ],
            'pendapatan_lainnya' => [
                'label'          => 'Pendapatan Lain-lain (KI-14)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '7.00.02.01.02',
                'nama_perkiraan' => 'Penjualan Koran Sisa & Pendapatan Lain-lain',
                'keterangan'     => 'Penerimaan tunai non-faktur kasir & pendapatan lain-lain.',
            ],
            'penjualan_koran_sisa' => [
                'label'          => 'Penjualan Koran Sisa (KI-14)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '7.00.01.01.02',
                'nama_perkiraan' => 'PENJUALAN KORAN SISA',
                'keterangan'     => 'Penjualan koran sisa cetak langsung via loket kasir (KI-14).',
            ],
            'laba_rugi_disposal_aset' => [
                'label'          => 'Laba / Rugi Pelepasan Aset Tetap',
                'kategori_modul' => 'Aset & Penyusutan',
                'kode_perkiraan' => '7.00.01.01.03',
                'nama_perkiraan' => 'Laba / Rugi Pelepasan Aset Tetap',
                'keterangan'     => 'Selisih antara nilai jual/pelepasan dengan nilai buku aset tetap (PSAK 16).',
            ],
        ];
    }

    /**
     * Seed tabel mapping COA secara otomatis bila masih kosong.
     */
    /**
     * Pastikan akun sistem utama GL (Pendapatan, Ekuitas, Aset Tetap, Penyusutan, Retur, PPh23)
     * terdaftar di Master COA bila belum ada (tanpa mengganggu catalog 17 bidang resmi).
     */
    public function ensureSystemAccountsExist(): void
    {
        if (!Schema::hasTable('akun_perkiraan')) {
            return;
        }

        $systemAccounts = [
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.00.01.01', 'nama_perkiraan' => 'KAS SK PRI'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.01.01.01.05', 'nama_perkiraan' => 'BANK BCA'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.01.01.01.06', 'nama_perkiraan' => 'BANK BJB'],
            ['kode_bidang' => '01', 'nama_bidang' => 'BIDANG 01 IKLAN', 'kode_perkiraan' => '1.00.04.01.01.01', 'nama_perkiraan' => 'PIUTANG USAHA IKLAN'],
            ['kode_bidang' => '21', 'nama_bidang' => 'BIDANG 21 ON LINE', 'kode_perkiraan' => '1.00.04.01.01.02', 'nama_perkiraan' => 'IKLAN ONLINE'],
            ['kode_bidang' => '02', 'nama_bidang' => 'BIDANG 02 SIRKULASI', 'kode_perkiraan' => '1.00.04.01.01.00', 'nama_perkiraan' => 'SIRKULASI SK.PRI'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.04.09.01.00.00001', 'nama_perkiraan' => 'Penyisihan Piutang Usaha Tak Tertagih'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.05.01.01.00.00001', 'nama_perkiraan' => 'Uang Muka / Panjar Operasional (Kasbon)'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.06.01.01.00.00001', 'nama_perkiraan' => 'Piutang Pajak PPh Pasal 23'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.06.01.01.01.00001', 'nama_perkiraan' => 'PPN Masukan (Dapat Dikreditkan)'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.07.01.01.00.00001', 'nama_perkiraan' => 'Beban Operasional Dibayar Dimuka'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.10.01.01.00.00001', 'nama_perkiraan' => 'Aset Tetap Mesin Cetak & Komputer'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.10.01.01.01.00001', 'nama_perkiraan' => 'Tanah dan Bangunan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.10.01.01.02.00001', 'nama_perkiraan' => 'Kendaraan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.10.01.02.01.00001', 'nama_perkiraan' => 'Kendaraan Leasing (Sewa Pembiayaan)'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.11.01.01.00.00001', 'nama_perkiraan' => 'Akumulasi Penyusutan Aktiva Tetap'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.11.01.01.02.00001', 'nama_perkiraan' => 'Akumulasi Penyusutan Kendaraan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.11.01.02.01.00001', 'nama_perkiraan' => 'Akumulasi Penyusutan Kendaraan Sewa Pembiayaan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '1.00.12.01.01.00.00001', 'nama_perkiraan' => 'Aset Pajak Tangguhan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '2.00.00.01.01', 'nama_perkiraan' => 'HUTANG USAHA SK PRI'],
            ['kode_bidang' => '01', 'nama_bidang' => 'BIDANG 01 IKLAN', 'kode_perkiraan' => '2.00.01.01.01.01', 'nama_perkiraan' => 'HUTANG IKLAN'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '2.00.02.01.01.00.00001', 'nama_perkiraan' => 'Kewajiban Lancar Lainnya (Akrual Beban)'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '2.00.03.01.01.00.01', 'nama_perkiraan' => 'Hutang PPn Iklan SK PRI'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '2.00.03.01.01.01', 'nama_perkiraan' => 'Hutang PPh'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '2.01.00.01.01.00.00001', 'nama_perkiraan' => 'Hutang Pembiayaan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '2.02.00.01.01.00.00001', 'nama_perkiraan' => 'Hutang Imbalan Pasca Kerja'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '2.04.00.01.01', 'nama_perkiraan' => 'Hutang Afiliasi SK PRI'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '2.05.00.01.01.00.00001', 'nama_perkiraan' => 'Hutang Tidak Lancar Lain-lain'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '3.00.01.01.01.00.00001', 'nama_perkiraan' => 'Modal Disetor PT Berkah Pikiran Rakyat'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '3.00.02.01.01.00.00001', 'nama_perkiraan' => 'Laba Ditahan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '3.00.03.01.01.00.00001', 'nama_perkiraan' => 'Laba Tahun Berjalan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '3.00.04.01.01.00.00001', 'nama_perkiraan' => 'Prive / Dividen Dibagikan'],
            ['kode_bidang' => '01', 'nama_bidang' => 'BIDANG 01 IKLAN', 'kode_perkiraan' => '4.00.01.01.01.00.00001', 'nama_perkiraan' => 'Pendapatan Iklan Kolom Koran'],
            ['kode_bidang' => '21', 'nama_bidang' => 'BIDANG 21 ON LINE', 'kode_perkiraan' => '4.00.02.01.01.00.00001', 'nama_perkiraan' => 'Pendapatan Iklan Media Online'],
            ['kode_bidang' => '21', 'nama_bidang' => 'BIDANG 21 ON LINE', 'kode_perkiraan' => '4.00.03.01.01.00.00001', 'nama_perkiraan' => 'Pendapatan Iklan Priangan TV'],
            ['kode_bidang' => '02', 'nama_bidang' => 'BIDANG 02 SIRKULASI', 'kode_perkiraan' => '4.00.04.01.01.00.00001', 'nama_perkiraan' => 'Pendapatan Sirkulasi Koran Cetak'],
            ['kode_bidang' => '02', 'nama_bidang' => 'BIDANG 02 SIRKULASI', 'kode_perkiraan' => '4.00.04.01.01.00', 'nama_perkiraan' => 'Pendapatan Sirkulasi Langganan'],
            ['kode_bidang' => '02', 'nama_bidang' => 'BIDANG 02 SIRKULASI', 'kode_perkiraan' => '4.00.04.01.01.01', 'nama_perkiraan' => 'Pendapatan Sirkulasi Eceran'],
            ['kode_bidang' => '01', 'nama_bidang' => 'BIDANG 01 IKLAN', 'kode_perkiraan' => '4.00.05.01.01.00.00001', 'nama_perkiraan' => 'Koreksi & Diskon Penjualan Iklan (CN-IKL)'],
            ['kode_bidang' => '02', 'nama_bidang' => 'BIDANG 02 SIRKULASI', 'kode_perkiraan' => '4.00.05.01.02.00.00001', 'nama_perkiraan' => 'Retur & Koreksi Sirkulasi Koran (CN-SIR)'],
            ['kode_bidang' => '02', 'nama_bidang' => 'BIDANG 02 SIRKULASI', 'kode_perkiraan' => '4.00.05.01.02.00', 'nama_perkiraan' => 'Retur Sirkulasi Langganan'],
            ['kode_bidang' => '02', 'nama_bidang' => 'BIDANG 02 SIRKULASI', 'kode_perkiraan' => '4.00.05.01.02.01', 'nama_perkiraan' => 'Retur Sirkulasi Eceran'],
            ['kode_bidang' => '06', 'nama_bidang' => 'BIDANG 06 REDAKSI', 'kode_perkiraan' => '5.00.01.01.01', 'nama_perkiraan' => 'Biaya Redaksi Harian'],
            ['kode_bidang' => '01', 'nama_bidang' => 'BIDANG 01 IKLAN', 'kode_perkiraan' => '6.00.01.01.01.00.00001', 'nama_perkiraan' => 'Beban Operasional Iklan'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '6.00.01.00.01.02.00.00', 'nama_perkiraan' => 'Beban Gaji & Operasional'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '6.00.22.01.01.00.00001', 'nama_perkiraan' => 'Beban Penyusutan Aset Tetap'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '7.00.01.01.02', 'nama_perkiraan' => 'Penerimaan Tunai & Lain-lain (KI-14)'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '7.00.01.01.03', 'nama_perkiraan' => 'Laba / Rugi Pelepasan Aset Tetap'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '7.00.01.01.07', 'nama_perkiraan' => 'PENERIMAAN IKLAN ONLINE'],
            ['kode_bidang' => '05', 'nama_bidang' => 'BIDANG 05 KEUANGAN', 'kode_perkiraan' => '7.00.02.01.02', 'nama_perkiraan' => 'Penjualan Koran Sisa & Pendapatan Lain-lain'],
            ['kode_bidang' => '14', 'nama_bidang' => 'BIDANG 14 PT BPR', 'kode_perkiraan' => '8.00.01.01.02', 'nama_perkiraan' => 'BY.MANAGEMENT PT.BERKAH PIKIRAN RAKYAT'],
        ];

        $existingCodes = AkunPerkiraan::whereIn('kode_perkiraan', array_column($systemAccounts, 'kode_perkiraan'))
            ->pluck('kode_perkiraan')
            ->all();
        $existingMap = array_flip($existingCodes);

        foreach ($systemAccounts as $acc) {
            if (isset($existingMap[$acc['kode_perkiraan']])) {
                continue;
            }
            AkunPerkiraan::create([
                'kode_bidang'    => $acc['kode_bidang'],
                'nama_bidang'    => $acc['nama_bidang'],
                'kode_perkiraan' => $acc['kode_perkiraan'],
                'nama_perkiraan' => $acc['nama_perkiraan'],
                'kepala'         => AkunPerkiraan::deriveKepalaFromKode($acc['kode_perkiraan']),
                'kategori'       => $acc['nama_bidang'],
                'saldo_normal'   => AkunPerkiraan::deriveSaldoNormalFromKode($acc['kode_perkiraan']),
                'saldo_awal'     => 0,
                'entitas'        => 'Kabar Priangan',
                'status_aktif'   => true,
            ]);
        }
    }

    public function ensureAccountMappingsSeeded(): void
    {
        if (!Schema::hasTable('accounting_account_mappings')) {
            return;
        }

        $this->ensureSystemAccountsExist();

        $defaults = $this->getDefaultAccountMappings();
        if (AccountingAccountMapping::count() >= count($defaults)) {
            return;
        }

        foreach ($defaults as $key => $cfg) {
            $akun = AkunPerkiraan::where('kode_perkiraan', $cfg['kode_perkiraan'])->first();
            AccountingAccountMapping::firstOrCreate(
                ['mapping_key' => $key],
                [
                    'label'          => $cfg['label'],
                    'kategori_modul' => $cfg['kategori_modul'],
                    'kode_perkiraan' => $cfg['kode_perkiraan'],
                    'nama_perkiraan' => $akun ? $akun->nama_perkiraan : $cfg['nama_perkiraan'],
                    'keterangan'     => $cfg['keterangan'],
                ]
            );
        }
    }

    /**
     * Ambil pasangan kode & nama COA berdasarkan kunci mapping dinamis.
     */
    public function getMappedAccount(string $key): array
    {
        $defaults = $this->getDefaultAccountMappings();
        $fallback = $defaults[$key] ?? [
            'kode_perkiraan' => '1.00.00.01.01',
            'nama_perkiraan' => 'KAS SK PRI',
        ];

        if (!Schema::hasTable('accounting_account_mappings')) {
            return [
                'kode' => $fallback['kode_perkiraan'],
                'nama' => $fallback['nama_perkiraan'],
            ];
        }

        $this->ensureAccountMappingsSeeded();
        $row = AccountingAccountMapping::where('mapping_key', $key)->first();
        $kodeTarget = $row?->kode_perkiraan ?: $fallback['kode_perkiraan'];
        $namaTarget = $row?->nama_perkiraan ?: $fallback['nama_perkiraan'];

        if (Schema::hasTable('akun_perkiraan')) {
            $akunMaster = AkunPerkiraan::where('kode_perkiraan', $kodeTarget)
                ->where('status_aktif', true)
                ->where('is_header', false)
                ->first()
                ?? AkunPerkiraan::where('kode_perkiraan', $kodeTarget)->first();

            if ($akunMaster) {
                return [
                    'kode' => $akunMaster->kode_perkiraan,
                    'nama' => $akunMaster->nama_perkiraan,
                    'id'   => $akunMaster->id,
                ];
            }
        }

        return [
            'kode' => $kodeTarget,
            'nama' => $namaTarget,
        ];
    }

    /**
     * Gateway terpusat pembuatan Jurnal Umum dengan Imbalance Guard & Period Lock Check.
     *
     * @param  array<string, mixed>  $header
     * @param  array<int, array<string, mixed>>  $lines
     */
    public function postJurnalUmum(array $header, array $lines, bool $skipPeriodCheck = false): JurnalUmum
    {
        $tanggal = $header['tanggal'] ?? Carbon::today()->toDateString();
        $periodeKey = Carbon::parse($tanggal)->format('Y-m');

        if (!$skipPeriodCheck && PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            throw new \RuntimeException("Periode {$periodeKey} sudah terkunci. Posting jurnal ditolak.");
        }

        if (empty($lines)) {
            throw new \RuntimeException('Jurnal harus memiliki minimal 1 baris detail.');
        }

        $totalDebet = 0.0;
        $totalKredit = 0.0;
        foreach ($lines as $line) {
            $totalDebet += (float) ($line['debet'] ?? 0);
            $totalKredit += (float) ($line['kredit'] ?? 0);
        }

        if ($totalDebet <= 0 || abs($totalDebet - $totalKredit) >= 0.01) {
            throw new \RuntimeException(
                'Jurnal tidak seimbang (Debet: ' . number_format($totalDebet, 2, '.', '') . ', Kredit: ' . number_format($totalKredit, 2, '.', '') . ').'
            );
        }

        return DB::transaction(function () use ($header, $lines, $tanggal, $totalDebet, $totalKredit) {
            $status = $header['status'] ?? 'posted';
            $isPosted = $status === 'posted';

            $kodeGab = $header['kode_jurnal_gab'] ?? JurnalUmum::deriveKodeGab(
                $header['sumber'] ?? 'manual',
                $header['tipe'] ?? 'auto',
                $header['referensi'] ?? null
            );

            $noJurnal = $header['no_jurnal'] ?? JurnalUmum::generateNomorJurnal($tanggal, $kodeGab);

            $jurnal = JurnalUmum::create([
                'no_jurnal'       => $noJurnal,
                'no_urut_jurnal'  => JurnalUmum::extractNoUrutFromNoJurnal($noJurnal),
                'tanggal'         => $tanggal,
                'tanggal_entry'   => $header['tanggal_entry'] ?? ($isPosted ? now()->toDateString() : now()->toDateString()),
                'tipe'            => $header['tipe'] ?? 'auto',
                'sumber'          => $header['sumber'] ?? 'manual',
                'kode_jurnal_gab' => $kodeGab,
                'jurnal_id_kode'  => $header['jurnal_id_kode'] ?? JurnalUmum::resolveJurnalIdFromGab($kodeGab),
                'referensi'       => $header['referensi'] ?? null,
                'source_type'     => $header['source_type'] ?? null,
                'source_id'       => $header['source_id'] ?? null,
                'keterangan'      => $header['keterangan'] ?? '-',
                'total_debet'     => $totalDebet,
                'total_kredit'    => $totalKredit,
                'is_balanced'     => true,
                'status'          => $status,
                'user_id'         => $header['user_id'] ?? (auth()->id() ?? 1),
                'approved_by'     => $header['approved_by'] ?? ($isPosted ? (auth()->id() ?? 1) : null),
                'approved_at'     => $header['approved_at'] ?? ($isPosted ? now() : null),
            ]);

            $urutan = 1;
            foreach ($lines as $line) {
                $kode = (string) $line['kode_perkiraan'];
                $akunId = $line['akun_perkiraan_id'] ?? null;
                $kodeBidang = $line['kode_bidang'] ?? null;

                if (!$akunId || !$kodeBidang) {
                    $akunQuery = AkunPerkiraan::where('kode_perkiraan', $kode);
                    if ($kodeBidang) {
                        $akunQuery->where('kode_bidang', $kodeBidang);
                    }
                    $akunModel = $akunQuery->first();
                    $akunId = $akunId ?? $akunModel?->id;
                    $kodeBidang = $kodeBidang ?? $akunModel?->kode_bidang;
                }

                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunId,
                    'kode_bidang'       => $kodeBidang,
                    'kode_perkiraan'    => $kode,
                    'nomor_bukti'       => $line['nomor_bukti'] ?? ($jurnal->referensi ?: $jurnal->no_jurnal),
                    'tanggal_transaksi' => $line['tanggal_transaksi'] ?? $tanggal,
                    'nama_perkiraan'    => $line['nama_perkiraan'] ?? 'Akun Perkiraan',
                    'partner_nama'      => $line['partner_nama'] ?? ($header['partner_nama'] ?? null),
                    'debet'             => (float) ($line['debet'] ?? 0),
                    'kredit'            => (float) ($line['kredit'] ?? 0),
                    'keterangan_baris'  => $line['keterangan_baris'] ?? null,
                    'urutan'            => $line['urutan'] ?? $urutan++,
                    'no_jurnal_baris'   => $line['no_jurnal_baris'] ?? $jurnal->no_urut_jurnal,
                    'kode_gab_baris'    => $line['kode_gab_baris'] ?? $jurnal->kode_jurnal_gab,
                    'source_type'       => $line['source_type'] ?? ($header['source_type'] ?? null),
                    'source_id'         => $line['source_id'] ?? ($header['source_id'] ?? null),
                ]);
            }

            return $jurnal;
        });
    }

    /**
     * Ambil akun COA khusus (sub-akun pelanggan/agen/jenis) bila terdaftar di Master COA, atau fallback ke mapping standar.
     */
    public function resolveAccountByCodeOrFallback(?string $customCode, array $fallback): array
    {
        $clean = trim((string) $customCode);
        if ($clean !== '') {
            $akun = AkunPerkiraan::where('kode_perkiraan', $clean)
                ->where('status_aktif', true)
                ->where('is_header', false)
                ->first();
            if ($akun) {
                return [
                    'kode' => $akun->kode_perkiraan,
                    'nama' => $akun->nama_perkiraan,
                ];
            }
        }
        return $fallback;
    }

    /**
     * Hitung akumulasi saldo Hutang PPN Iklan (2.00.03.01.01.00.01) dari JurnalUmumDetail yang sudah diposting.
     */
    public function getSaldoHutangPpnIklan(): array
    {
        $akunPpn = $this->getMappedAccount('ppn_keluaran');
        $row = JurnalUmumDetail::query()
            ->join('jurnal_umums', 'jurnal_umums.id', '=', 'jurnal_umum_details.jurnal_umum_id')
            ->where('jurnal_umums.status', 'posted')
            ->whereNull('jurnal_umums.reversed_by_jurnal_id')
            ->where('jurnal_umum_details.kode_perkiraan', $akunPpn['kode'])
            ->selectRaw('COALESCE(SUM(jurnal_umum_details.kredit), 0) as total_kredit, COALESCE(SUM(jurnal_umum_details.debet), 0) as total_debet')
            ->first();

        $totalKredit = (float) ($row->total_kredit ?? 0);
        $totalDebet = (float) ($row->total_debet ?? 0);

        return [
            'kode'         => $akunPpn['kode'],
            'nama'         => $akunPpn['nama'],
            'total_kredit' => $totalKredit,
            'total_debet'  => $totalDebet,
            'saldo'        => max(0.0, round($totalKredit - $totalDebet, 2)),
        ];
    }

    /**
     * Ambil daftar seluruh rekening bank aktif dari tabel resmi akun_perkiraan (1.00.01.%).
     */
    public function getBankAccountsFromCoa()
    {
        return AkunPerkiraan::where('kode_perkiraan', 'like', '1.00.01.%')
            ->where('status_aktif', true)
            ->where('is_header', false)
            ->orderBy('kode_perkiraan')
            ->get();
    }

    /**
     * Resolusi akun Bank secara dinamis dari teks nama/kode bank terhadap akun_perkiraan (1.00.01.%).
     */
    public function resolveBankAccountByText(?string $bankText, string $fallbackKey = 'bank_bjb'): array
    {
        $raw = trim((string) $bankText);
        if ($raw !== '') {
            $banks = $this->getBankAccountsFromCoa();

            // 1. Cek kecocokan kode perkiraan eksak (misal: "1.00.01.01.13 - Bank BTN CIREBON")
            if (preg_match('/(1\.00\.01(?:\.\d+)+)/', $raw, $m)) {
                $matched = $banks->firstWhere('kode_perkiraan', $m[1]);
                if ($matched) {
                    return ['kode' => $matched->kode_perkiraan, 'nama' => $matched->nama_perkiraan];
                }
            }

            // 2. Cek kecocokan nama perkiraan eksak atau substring
            $lower = strtolower($raw);
            foreach ($banks as $b) {
                $namaLower = strtolower((string) $b->nama_perkiraan);
                if ($lower === $namaLower || str_contains($lower, $namaLower) || str_contains($namaLower, $lower)) {
                    return ['kode' => $b->kode_perkiraan, 'nama' => $b->nama_perkiraan];
                }
            }

            // 3. Cek kata kunci spesifik bank (BTN, BMI, BRI, BCA, BJB/Jabar)
            foreach (['btn', 'bmi', 'bri', 'syari', 'bca', 'kalibendr', 'klndr', 'cad.opr', 'ppn'] as $kw) {
                if (str_contains($lower, $kw)) {
                    $matched = $banks->first(fn ($b) => str_contains(strtolower((string) $b->nama_perkiraan), $kw));
                    if ($matched) {
                        return ['kode' => $matched->kode_perkiraan, 'nama' => $matched->nama_perkiraan];
                    }
                }
            }

            if (str_contains($lower, 'bjb') || str_contains($lower, 'jabar')) {
                return $this->getMappedAccount('bank_bjb');
            }
        }

        return $this->getMappedAccount($fallbackKey);
    }

    /**
     * Tentukan akun Kas / Bank secara dinamis dari data KasMasuk terhadap daftar akun_perkiraan.
     */
    public function resolveCashOrBankAccount(KasMasuk $km): array
    {
        $metode = strtolower((string) ($km->metode_bayar ?? 'tunai'));
        $bank = trim((string) ($km->bank_tujuan ?? ''));
        $bankLower = strtolower($bank);

        if ($bank !== '' && !str_contains($bankLower, 'kasir') && !str_contains($bankLower, 'tunai')) {
            return $this->resolveBankAccountByText($bank, 'bank_bca');
        }

        if (in_array($metode, ['transfer', 'qris', 'giro'], true)) {
            return $this->resolveBankAccountByText((string) $km->keterangan, 'bank_bca');
        }

        return $this->getMappedAccount('kas_operasional');
    }

    /**
     * Buat Jurnal Pembalik (Reversal Journal) tanpa menghapus jurnal asli agar jejak audit tetap utuh (immutable ledger).
     */
    public function reverseJurnal(JurnalUmum $original, string $reason, ?string $tanggalReversal = null, bool $skipPeriodCheck = false): ?JurnalUmum
    {
        if ($original->reversed_by_jurnal_id) {
            return JurnalUmum::find($original->reversed_by_jurnal_id);
        }

        $tglRev = $tanggalReversal ?: Carbon::today()->toDateString();
        $periodeRev = Carbon::parse($tglRev)->format('Y-m');
        if (!$skipPeriodCheck && PeriodeAkuntansi::isPeriodeLocked($periodeRev)) {
            throw new \RuntimeException("Periode {$periodeRev} sudah ditutup (terkunci). Jurnal pembalik ditolak.");
        }

        return DB::transaction(function () use ($original, $reason, $tglRev) {
            $lockedOriginal = JurnalUmum::with('details')->lockForUpdate()->findOrFail($original->id);
            if ($lockedOriginal->reversed_by_jurnal_id) {
                return JurnalUmum::find($lockedOriginal->reversed_by_jurnal_id);
            }

            $revGab = JurnalUmum::deriveKodeGab($lockedOriginal->sumber, 'pembalik', null);
            $noRev = JurnalUmum::generateNomorJurnal($tglRev, $revGab);

            $rev = JurnalUmum::create([
                'no_jurnal'             => $noRev,
                'no_urut_jurnal'        => JurnalUmum::extractNoUrutFromNoJurnal($noRev),
                'tanggal'               => $tglRev,
                'tanggal_entry'         => now()->toDateString(),
                'tipe'                  => 'pembalik',
                'sumber'                => $lockedOriginal->sumber,
                'kode_jurnal_gab'       => 'REV',
                'jurnal_id_kode'        => JurnalUmum::resolveJurnalIdFromGab('REV'),
                'referensi'             => 'REV-' . ($lockedOriginal->referensi ?: $lockedOriginal->no_jurnal),
                'source_type'           => $lockedOriginal->source_type,
                'source_id'             => $lockedOriginal->source_id,
                'keterangan'            => "Pembalik ({$lockedOriginal->no_jurnal}): {$reason}",
                'total_debet'           => $lockedOriginal->total_kredit,
                'total_kredit'          => $lockedOriginal->total_debet,
                'is_balanced'           => true,
                'status'                => 'posted',
                'user_id'               => auth()->id() ?? 1,
                'reversal_of_jurnal_id' => $lockedOriginal->id,
                'approved_by'           => auth()->id() ?? 1,
                'approved_at'           => now(),
                'approval_notes'        => $reason,
            ]);

            $urutan = 1;
            foreach ($lockedOriginal->details as $det) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $rev->id,
                    'akun_perkiraan_id' => $det->akun_perkiraan_id,
                    'kode_bidang'       => $det->kode_bidang,
                    'kode_perkiraan'    => $det->kode_perkiraan,
                    'nomor_bukti'       => $det->nomor_bukti ?: ($rev->referensi ?: $rev->no_jurnal),
                    'tanggal_transaksi' => $det->tanggal_transaksi ?? $tglRev,
                    'nama_perkiraan'    => $det->nama_perkiraan,
                    'partner_nama'      => $det->partner_nama,
                    'debet'             => $det->kredit,
                    'kredit'            => $det->debet,
                    'keterangan_baris'  => 'Pembalik: ' . ($det->keterangan_baris ?: $lockedOriginal->no_jurnal),
                    'urutan'            => $urutan++,
                    'no_jurnal_baris'   => $rev->no_urut_jurnal,
                    'kode_gab_baris'    => 'REV',
                    'source_type'       => $det->source_type,
                    'source_id'         => $det->source_id,
                ]);
            }

            $lockedOriginal->update([
                'reversed_by_jurnal_id' => $rev->id,
            ]);

            return $rev;
        });
    }

    /**
     * Ambil tarif & komposisi Sirkulasi dari SistemConfig (selaras SirkulasiDataService).
     */
    public function getSirkulasiPricing(): array
    {
        $hasConfig = Schema::hasTable('sistem_configs');
        $getCfg = fn (string $key, mixed $default) => $hasConfig ? SistemConfig::get($key, $default) : $default;

        return [
            'harga_eceran'    => max(0, (int) $getCfg('sirkulasi_harga_eceran', 3000)),
            'harga_langganan' => max(0, (int) $getCfg('sirkulasi_harga_langganan', 3000)),
        ];
    }

    /**
     * Hitung omset harian satu agen dari jatah custom (Cache/DB).
     */
    public function hitungNilaiJatahAgenHarian(Agen $agen, ?array $custom, array $pricing): array
    {
        $l = isset($custom['langganan']) ? (int) $custom['langganan'] : 0;
        $k = isset($custom['konsinyasi']) ? (int) $custom['konsinyasi'] : 0;
        $g = isset($custom['gratis']) ? (int) $custom['gratis'] : 0;
        $p = isset($custom['pengenalan']) ? (int) $custom['pengenalan'] : 0;

        $tarifJual = $pricing['harga_eceran'];
        $tarifLangganan = $pricing['harga_langganan'];

        // Hanya Langganan ($l) dan Eceran/Konsinyasi ($k) yang bernilai rupiah;
        // Perkenalan ($p) dan Gratis ($g) dihitung non-tagihan (Rp 0).
        $eksemplarBerbayar = $l + $k;
        $totalEks = $l + $k + $g + $p;
        $nominalLangganan = $l * $tarifLangganan;
        $nominalEceran = $k * $tarifJual;
        $nominal = $nominalLangganan + $nominalEceran;
        $komisiAgen = 0;

        return [
            'eks_total'         => $totalEks,
            'eks_berbayar'      => $eksemplarBerbayar,
            'eks_langganan'     => $l,
            'eks_eceran'        => $k,
            'eks_gratis'        => $g,
            'eks_pengenalan'    => $p,
            'nominal_langganan' => $nominalLangganan,
            'nominal_eceran'    => $nominalEceran,
            'komisi_agen'       => $komisiAgen,
            'nominal'           => $nominal,
        ];
    }

    /**
     * Hitung rekap omset Sirkulasi dalam rentang tanggal (membaca jatah harian tersimpan atau proyeksi aktif).
     */
    public function hitungOmsetSirkulasiRange(string $startDate, string $endDate, array $excludeDates = []): array
    {
        $pricing = $this->getSirkulasiPricing();
        $daftarAgenAll = Agen::where('status', 'aktif')->orderBy('nama_agen')->get();
        $perAgen = [];

        $excludeLookup = !empty($excludeDates) ? array_flip($excludeDates) : [];
        $cursor = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $hari = 0;
        $rincianHarian = [];

        while ($cursor->lte($end)) {
            $tglStr = $cursor->toDateString();
            if (isset($excludeLookup[$tglStr])) {
                $cursor->addDay();
                continue;
            }
            $savedMap = SirkulasiDataService::getJatahHarianMap($tglStr);
            foreach ($daftarAgenAll as $agen) {
                if (!isset($savedMap[$agen->id])) {
                    continue;
                }
                $calc = $this->hitungNilaiJatahAgenHarian($agen, $savedMap[$agen->id], $pricing);
                if ($calc['eks_total'] <= 0) {
                    continue;
                }
                if (!isset($perAgen[$agen->id])) {
                    $perAgen[$agen->id] = [
                        'eks_total'         => 0,
                        'eks_berbayar'      => 0,
                        'eks_langganan'     => 0,
                        'eks_eceran'        => 0,
                        'eks_gratis'        => 0,
                        'eks_pengenalan'    => 0,
                        'nominal_langganan' => 0.0,
                        'nominal_eceran'    => 0.0,
                        'komisi_agen'       => 0.0,
                        'nominal'           => 0.0,
                    ];
                }
                $perAgen[$agen->id]['eks_total'] += $calc['eks_total'];
                $perAgen[$agen->id]['eks_berbayar'] += $calc['eks_berbayar'];
                $perAgen[$agen->id]['eks_langganan'] += $calc['eks_langganan'];
                $perAgen[$agen->id]['eks_eceran'] += $calc['eks_eceran'];
                $perAgen[$agen->id]['eks_gratis'] += $calc['eks_gratis'];
                $perAgen[$agen->id]['eks_pengenalan'] += $calc['eks_pengenalan'];
                $perAgen[$agen->id]['nominal_langganan'] += $calc['nominal_langganan'];
                $perAgen[$agen->id]['nominal_eceran'] += $calc['nominal_eceran'];
                $perAgen[$agen->id]['komisi_agen'] += $calc['komisi_agen'];
                $perAgen[$agen->id]['nominal'] += $calc['nominal'];

                $rincianHarian[] = [
                    'tanggal'           => $tglStr,
                    'agen_id'           => $agen->id,
                    'kode_agen'         => $agen->kode_agen,
                    'nama_agen'         => $agen->nama_agen,
                    'wilayah'           => $agen->wilayah ?: '-',
                    'eks_langganan'     => $calc['eks_langganan'],
                    'nominal_langganan' => $calc['nominal_langganan'],
                    'eks_eceran'        => $calc['eks_eceran'],
                    'nominal_eceran'    => $calc['nominal_eceran'],
                    'eks_gratis'        => $calc['eks_gratis'],
                    'eks_pengenalan'    => $calc['eks_pengenalan'],
                    'komisi_agen'       => $calc['komisi_agen'],
                    'eks_total'         => $calc['eks_total'],
                    'nominal'           => $calc['nominal'],
                ];
            }
            $hari++;
            $cursor->addDay();
        }

        $daftarAgen = $daftarAgenAll
            ->filter(fn ($agen) => isset($perAgen[$agen->id]) && $perAgen[$agen->id]['eks_total'] > 0)
            ->values();

        return [
            'pricing'        => $pricing,
            'daftar_agen'    => $daftarAgen,
            'per_agen'       => $perAgen,
            'rincian_harian' => $rincianHarian,
            'hari'           => $hari,
            'total_eks'      => array_sum(array_column($perAgen, 'eks_total')),
            'total_berbayar' => array_sum(array_column($perAgen, 'eks_berbayar')),
            'total_nominal'  => array_sum(array_column($perAgen, 'nominal')),
            'harga_rata'     => $pricing['harga_eceran'],
        ];
    }

    protected function getDefaultAsetSeeds(): array
    {
        return [
            [
                'kode'          => 'AST-001',
                'nama'          => 'Gedung Kantor Jl. Dr. Sukardjo',
                'kategori'      => 'Bangunan Permanen',
                'tgl_perolehan' => '2015-01-01',
                'harga_beli'    => 1200000000,
                'tarif_susut'   => 5.0,
                'susut_tahunan' => 60000000,
                'susut_bulanan' => 5000000,
            ],
            [
                'kode'          => 'AST-002',
                'nama'          => 'Mesin Cetak Web Offset Goss Community',
                'kategori'      => 'Mesin Produksi',
                'tgl_perolehan' => '2018-06-01',
                'harga_beli'    => 850000000,
                'tarif_susut'   => 12.5,
                'susut_tahunan' => 106250000,
                'susut_bulanan' => 8854167,
            ],
            [
                'kode'          => 'AST-003',
                'nama'          => 'Server & Perangkat Redaksi Komputer',
                'kategori'      => 'Peralatan Kantor',
                'tgl_perolehan' => '2023-01-15',
                'harga_beli'    => 180000000,
                'tarif_susut'   => 25.0,
                'susut_tahunan' => 45000000,
                'susut_bulanan' => 3750000,
            ],
            [
                'kode'          => 'AST-004',
                'nama'          => 'Armada Distribusi Sirkulasi (Mobil Box)',
                'kategori'      => 'Kendaraan',
                'tgl_perolehan' => '2022-04-10',
                'harga_beli'    => 240000000,
                'tarif_susut'   => 12.5,
                'susut_tahunan' => 30000000,
                'susut_bulanan' => 2500000,
            ],
        ];
    }

    /**
     * Pastikan tabel relasional aset_tetaps terisi dari data JSON lama atau default perusahaan.
     */
    public function ensureAsetTetapSeeded(): void
    {
        if (!Schema::hasTable('aset_tetaps') || AsetTetap::count() > 0) {
            return;
        }

        $seedSource = $this->getDefaultAsetSeeds();
        if (Schema::hasTable('sistem_configs')) {
            $raw = SistemConfig::get('accounting_aset_tetap_json');
            if ($raw) {
                $decoded = json_decode((string) $raw, true);
                if (is_array($decoded) && count($decoded) > 0) {
                    $seedSource = $decoded;
                }
            }
        }

        $defaultCoaAset = $this->getMappedAccount('aset_tetap_default')['kode'];

        foreach ($seedSource as $row) {
            AsetTetap::firstOrCreate(
                ['kode' => $row['kode']],
                [
                    'nama'                => $row['nama'] ?? 'Aset Tetap',
                    'kategori'            => $row['kategori'] ?? 'Peralatan Kantor',
                    'tgl_perolehan'       => $row['tgl_perolehan'] ?? Carbon::today()->toDateString(),
                    'harga_beli'          => (float) ($row['harga_beli'] ?? 0),
                    'tarif_susut'         => (float) ($row['tarif_susut'] ?? 10),
                    'susut_tahunan'       => (float) ($row['susut_tahunan'] ?? 0),
                    'susut_bulanan'       => (float) ($row['susut_bulanan'] ?? 0),
                    'kode_perkiraan_aset' => $row['kode_perkiraan_aset'] ?? $defaultCoaAset,
                    'status'              => $row['status'] ?? 'aktif',
                ]
            );
        }
    }

    /**
     * Ambil daftar Aset Tetap aktif dari tabel relasional `aset_tetaps` (atau fallback SistemConfig).
     */
    public function getDaftarAsetTetap(bool $includeDisposed = false): array
    {
        if (Schema::hasTable('aset_tetaps')) {
            $this->ensureAsetTetapSeeded();
            $query = AsetTetap::orderBy('kode');
            if (!$includeDisposed) {
                $query->where('status', 'aktif');
            }
            return $query->get()->map(fn (AsetTetap $a) => [
                'id'                  => $a->id,
                'kode'                => $a->kode,
                'nama'                => $a->nama,
                'kategori'            => $a->kategori,
                'tgl_perolehan'       => $a->tgl_perolehan?->format('Y-m-d'),
                'harga_beli'          => (float) $a->harga_beli,
                'tarif_susut'         => (float) $a->tarif_susut,
                'susut_tahunan'       => (float) $a->susut_tahunan,
                'susut_bulanan'       => (float) $a->susut_bulanan,
                'kode_perkiraan_aset' => $a->kode_perkiraan_aset,
                'status'              => $a->status,
                'tgl_disposal'        => $a->tgl_disposal?->format('Y-m-d'),
                'nilai_disposal'      => $a->nilai_disposal !== null ? (float) $a->nilai_disposal : null,
                'jurnal_perolehan_id' => $a->jurnal_perolehan_id,
                'jurnal_disposal_id'  => $a->jurnal_disposal_id,
            ])->values()->all();
        }

        $defaults = $this->getDefaultAsetSeeds();
        if (!Schema::hasTable('sistem_configs')) {
            return $defaults;
        }

        $raw = SistemConfig::get('accounting_aset_tetap_json');
        if ($raw === null || $raw === '') {
            SistemConfig::set('accounting_aset_tetap_json', json_encode($defaults), 'Daftar Register Aset Tetap Perusahaan');
            return $defaults;
        }

        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? array_values($decoded) : $defaults;
    }

    public function saveDaftarAsetTetap(array $assets): void
    {
        if (Schema::hasTable('sistem_configs')) {
            SistemConfig::set('accounting_aset_tetap_json', json_encode(array_values($assets)), 'Daftar Register Aset Tetap Perusahaan');
        }
    }

    /**
     * Hitung akumulasi penyusutan seluruh aset tetap aktif hingga akhir bulan periode.
     */
    public function hitungAkumulasiSusutHingga(array $assets, string $endDate): float
    {
        $end = Carbon::parse($endDate)->endOfMonth();
        $akumulasi = 0.0;

        foreach ($assets as $aset) {
            if (($aset['status'] ?? 'aktif') !== 'aktif') {
                continue;
            }
            $tgl = Carbon::parse($aset['tgl_perolehan'] ?? $endDate)->startOfMonth();
            if ($tgl->gt($end)) {
                continue;
            }
            $bulanBerjalan = max(0, ($end->year - $tgl->year) * 12 + ($end->month - $tgl->month) + 1);
            $harga = (float) ($aset['harga_beli'] ?? 0);
            $susutBulanan = (float) ($aset['susut_bulanan'] ?? 0);
            $akumulasi += min($harga, $bulanBerjalan * $susutBulanan);
        }

        return $akumulasi;
    }

    /**
     * Scope KasMasuk aktif (tidak void).
     */
    public function kasMasukAktif(): Builder
    {
        return KasMasuk::where(function ($q) {
            $q->where('status_void', false)->orWhereNull('status_void');
        });
    }

    /**
     * Scope KasKeluar aktif (tidak void) dan mengecualikan mutasi internal Setor Kas ke Bank (KO-09)
     * serta offset pajak instansi WAPU (is_tax_offset = true) agar tidak dihitung ganda sebagai beban operasional.
     */
    public function kasKeluarBebanAktif(): Builder
    {
        return KasKeluar::where(function ($q) {
            $q->where('status_void', false)->orWhereNull('status_void');
        })->where(function ($q) {
            $q->whereNull('kategori_beban')
              ->orWhere('kategori_beban', '!=', 'setor_bank');
        })->where(function ($q) {
            $q->whereNull('kode_perkiraan')
              ->orWhere('kode_perkiraan', '!=', '1.02.01.01.01');
        })->where(function ($q) {
            $q->where('is_tax_offset', false)
              ->orWhereNull('is_tax_offset');
        });
    }

    /**
     * Ringkasan transaksi operasional (Sub-Ledger) yang belum ditarik/diposting ke General Ledger (GL).
     */
    public function getUnpostedSubledgerSummary(?string $periode = null): array
    {
        $periodeKey = $periode ?: Carbon::now()->format('Y-m');

        $iklanUnpulled = TransaksiKoran::where('tanggal_muatkoran', 'like', "{$periodeKey}%")
            ->where('status_order', '!=', 'Batal')
            ->where(fn ($q) => $q->where('is_pulled_akuntansi', false)->orWhereNull('is_pulled_akuntansi'))
            ->count()
            + TransaksiOnline::where('tanggal_muatiklanonline', 'like', "{$periodeKey}%")
                ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
                ->where(fn ($q) => $q->where('is_pulled_akuntansi', false)->orWhereNull('is_pulled_akuntansi'))
                ->count()
            + TransaksiPriangan::where('tanggal_muatiklanpriangan', 'like', "{$periodeKey}%")
                ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
                ->where(fn ($q) => $q->where('is_pulled_akuntansi', false)->orWhereNull('is_pulled_akuntansi'))
                ->count();

        $kasMasukIklanUnpulled = $this->kasMasukAktif()
            ->where(fn ($q) => $q->where('kode_bagian', '01')->orWhere('tipe_transaksi', 'iklan'))
            ->where(fn ($q) => $q->where('tgl_transaksi', 'like', "{$periodeKey}%")->orWhere('tanggal_terima', 'like', "{$periodeKey}%"))
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->count();

        $kasMasukSirkulasiUnpulled = $this->kasMasukAktif()
            ->where(fn ($q) => $q->where('kode_bagian', '02')->orWhere('tipe_transaksi', 'sirkulasi'))
            ->where(fn ($q) => $q->where('tgl_transaksi', 'like', "{$periodeKey}%")->orWhere('tanggal_terima', 'like', "{$periodeKey}%"))
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->count();

        $bebanUnpulledQuery = $this->kasKeluarBebanAktif()
            ->where('tanggal_keluar', 'like', "{$periodeKey}%")
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'));
        $bebanUnpulledCount = (clone $bebanUnpulledQuery)->count();
        $bebanUnpulledNominal = (float) (clone $bebanUnpulledQuery)->sum('nominal_keluar');

        $mutasiBankLainUnpulled = $this->kasMasukAktif()
            ->whereIn('kode_bagian', ['09', '14'])
            ->where(fn ($q) => $q->where('tgl_transaksi', 'like', "{$periodeKey}%")->orWhere('tanggal_terima', 'like', "{$periodeKey}%"))
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->count()
            + KasKeluar::where(fn ($q) => $q->where('status_void', false)->orWhereNull('status_void'))
                ->where('kategori_beban', 'setor_bank')
                ->where('metode_bayar', 'kas_fisik')
                ->where('tanggal_keluar', 'like', "{$periodeKey}%")
                ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
                ->count();

        $draftJurnalCount = JurnalUmum::where('tanggal', 'like', "{$periodeKey}%")
            ->where('status', 'draft')
            ->count();

        $totalPendingItems = $iklanUnpulled + $kasMasukIklanUnpulled + $kasMasukSirkulasiUnpulled + $bebanUnpulledCount + $mutasiBankLainUnpulled + $draftJurnalCount;

        return [
            'periode'                     => $periodeKey,
            'iklan_unpulled'              => $iklanUnpulled,
            'kas_masuk_iklan_unpulled'    => $kasMasukIklanUnpulled,
            'kas_masuk_sirkulasi_unpulled'=> $kasMasukSirkulasiUnpulled,
            'beban_unpulled_count'        => $bebanUnpulledCount,
            'beban_unpulled_nominal'      => $bebanUnpulledNominal,
            'mutasi_kas_bank_unpulled'    => $mutasiBankLainUnpulled,
            'draft_jurnal_count'          => $draftJurnalCount,
            'total_pending_items'         => $totalPendingItems,
        ];
    }

    /**
     * Tarik & sinkronkan data penjualan iklan dari Divisi Iklan ke sub-ledger Faktur (tanpa langsung posting GL).
     */
    public function tarikPenjualanIklan(string $tanggal, ?int $userId = null, bool $force = false): array
    {
        $periodeKey = Carbon::parse($tanggal)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Penarikan data ditolak.",
            ];
        }

        $todayStr = now('Asia/Jakarta')->toDateString();
        $currentTime = now('Asia/Jakarta')->format('H:i');
        $jamCutoff = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoff() : '14:00';

        if (!$force && $tanggal > $todayStr) {
            $tglFmt = Carbon::parse($tanggal)->format('d/m/Y');
            return [
                'success' => false,
                'message' => "Tanggal {$tglFmt} belum masuk jadwal cut-off. Data baru bisa ditarik setelah tanggal tersebut melewati jam cut-off ({$jamCutoff} WIB).",
            ];
        }

        if (!$force && $tanggal === $todayStr && !SistemConfig::isPastCutoff()) {
            return [
                'success' => false,
                'message' => "Belum melewati jam cut-off ({$jamCutoff} WIB, sekarang {$currentTime} WIB). Data hari ini belum bisa ditarik.",
            ];
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $tanggal)
                ->approvedOpen()
                ->forDivision('iklan')
                ->exists();

            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Tanggal {$tanggal} sedang dalam status Buka Kunci Iklan. Selesaikan revisi terlebih dahulu.",
                ];
            }
        }

        $unpulledScope = fn ($q) => $q->where(fn ($sub) => $sub->where('is_pulled_akuntansi', false)->orWhereNull('is_pulled_akuntansi'));

        $daftarKoran = TransaksiKoran::whereDate('tanggal_muatkoran', $tanggal)
            ->where('status_order', '!=', 'Batal')
            ->tap($unpulledScope)
            ->get();

        $daftarOnline = TransaksiOnline::where(function ($q) use ($tanggal) {
            $q->whereDate('tanggal_muatiklanonline', $tanggal)
              ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanonline')->whereDate('tanggal_transaksionline', $tanggal));
        })
            ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
            ->tap($unpulledScope)
            ->get();

        $daftarTv = TransaksiPriangan::where(function ($q) use ($tanggal) {
            $q->whereDate('tanggal_muatiklanpriangan', $tanggal)
              ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanpriangan')->whereDate('tanggal_transaksipriangan', $tanggal));
        })
            ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
            ->tap($unpulledScope)
            ->get();

        $totalBaru = $daftarKoran->count() + $daftarOnline->count() + $daftarTv->count();
        if ($totalBaru === 0) {
            $totalAktif = TransaksiKoran::whereDate('tanggal_muatkoran', $tanggal)->where('status_order', '!=', 'Batal')->count()
                + TransaksiOnline::where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_muatiklanonline', $tanggal)
                      ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanonline')->whereDate('tanggal_transaksionline', $tanggal));
                })->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))->count()
                + TransaksiPriangan::where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_muatiklanpriangan', $tanggal)
                      ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanpriangan')->whereDate('tanggal_transaksipriangan', $tanggal));
                })->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))->count();

            return [
                'success' => false,
                'message' => $totalAktif > 0
                    ? "Semua data penjualan iklan tanggal {$tanggal} sudah ditarik."
                    : "Belum ada transaksi muat iklan pada tanggal {$tanggal} untuk ditarik.",
            ];
        }

        $paketIds = collect()
            ->merge($daftarKoran->pluck('paket_id'))
            ->merge($daftarOnline->pluck('paket_id'))
            ->merge($daftarTv->pluck('paket_id'))
            ->filter()
            ->unique()
            ->values();

        $pakets = $paketIds->isNotEmpty() ? PaketIklan::whereIn('id', $paketIds)->get() : collect();
        $totalNominal = (float) $daftarKoran->sum('totaltagihan_transaksikoran')
            + (float) $daftarOnline->sum('totaltagihan_transaksionline')
            + (float) $daftarTv->sum('totaltagihan_transaksipriangan');
        $operatorId = $userId ?? (auth()->id() ?? 1);

        DB::transaction(function () use ($tanggal, $daftarKoran, $daftarOnline, $daftarTv, $totalBaru, $totalNominal, $operatorId) {
            foreach ($daftarKoran as $tk) {
                FakturSyncService::syncFromTransaksi($tk, 'koran', true);
            }
            foreach ($daftarOnline as $to) {
                FakturSyncService::syncFromTransaksi($to, 'online', true);
            }
            foreach ($daftarTv as $tt) {
                FakturSyncService::syncFromTransaksi($tt, 'tv', true);
            }

            $now = Carbon::now();
            if ($daftarKoran->isNotEmpty()) {
                TransaksiKoran::whereIn('id', $daftarKoran->pluck('id'))->update(['is_pulled_akuntansi' => true, 'pulled_at' => $now]);
            }
            if ($daftarOnline->isNotEmpty()) {
                TransaksiOnline::whereIn('id', $daftarOnline->pluck('id'))->update(['is_pulled_akuntansi' => true, 'pulled_at' => $now]);
            }
            if ($daftarTv->isNotEmpty()) {
                TransaksiPriangan::whereIn('id', $daftarTv->pluck('id'))->update(['is_pulled_akuntansi' => true, 'pulled_at' => $now]);
            }

            LogHitungAkuntansi::updateOrCreate(
                ['jenis' => 'tarik_penjualan_iklan', 'tanggal_transaksi' => $tanggal],
                [
                    'total_faktur'  => $totalBaru,
                    'total_nominal' => $totalNominal,
                    'status'        => 'sukses',
                    'user_id'       => $operatorId,
                    'catatan'       => "Tarik data penjualan iklan ({$totalBaru} transaksi).",
                ]
            );

            AuditLogAkuntansi::catat(
                'TARIK_DATA',
                'IKLAN',
                "Tarik data penjualan iklan tanggal {$tanggal} ({$totalBaru} transaksi, Rp " . number_format($totalNominal, 0, ',', '.') . ")."
            );
        });

        return [
            'success' => true,
            'message' => "Berhasil menarik {$totalBaru} transaksi iklan tanggal {$tanggal}. Silakan lanjutkan Hitung & Posting GL.",
        ];
    }

    /**
     * Eksekusi penarikan omset penjualan iklan multi-kanal dan pembentukan Jurnal Umum GL.
     * Mendukung alur Hybrid Enterprise: dipicu tombol manual Akuntansi atau background scheduler.
     * Wajib mematuhi batas jam cut-off dinamis (SistemConfig::getJamCutoff()) yang fleksibel.
     *
     * @param string $tanggal Format YYYY-MM-DD
     * @param int|null $userId User ID operator (null = sistem otomatis)
     * @param bool $isAuto Eksekusi melalui background scheduler/cron
     * @param bool $force Bypass pengecekan batas jam cut-off jika diperlukan
     * @return array [success => bool, message => string, jurnal => ?JurnalUmum]
     */
    public function prosesHitungPenjualanIklan(string $tanggal, ?int $userId = null, bool $isAuto = false, bool $force = false): array
    {
        $periodeKey = Carbon::parse($tanggal)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Pembentukan jurnal penjualan ditolak.",
                'jurnal'  => null,
            ];
        }

        $todayStr = now('Asia/Jakarta')->toDateString();
        $currentTime = now('Asia/Jakarta')->format('H:i');
        $jamCutoff = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoff() : '14:00';

        // 1. Cek Batas Tanggal & Jam Cut-Off Dinamis (Jika bukan force)
        if (!$force && $tanggal > $todayStr) {
            $tglFmt = Carbon::parse($tanggal)->format('d/m/Y');
            return [
                'success' => false,
                'message' => "Tanggal {$tglFmt} belum cut-off. Data belum bisa ditarik maupun diposting ke GL.",
                'jurnal'  => null,
            ];
        }

        if (!$force && $tanggal === $todayStr) {
            $isPastCutoff = SistemConfig::isPastCutoff();

            if (!$isPastCutoff) {
                return [
                    'success' => false,
                    'message' => "Belum melewati jam cut-off ({$jamCutoff} WIB, sekarang {$currentTime} WIB). Data belum bisa ditarik maupun diposting ke GL.",
                    'jurnal'  => null,
                ];
            }
        }

        // 2. Cek apakah ada Memo Unlock Iklan yang sudah disetujui Akuntansi & masih OPEN (tunda tarik omset)
        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $tanggal)
                ->approvedOpen()
                ->forDivision('iklan')
                ->exists();

            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Edisi {$tanggal} sedang dalam status Memo Buka Data (OPEN) yang disetujui. Penarikan omset ditunda hingga proses revisi iklan selesai dan dikunci kembali.",
                    'jurnal'  => null,
                ];
            }
        }

        // 3. Cek apakah sudah pernah dihitung sebelumnya
        if (LogHitungAkuntansi::sudahDihitung('penjualan_iklan', $tanggal)) {
            return [
                'success' => false,
                'message' => "Penjualan iklan tanggal {$tanggal} sudah pernah dihitung dan dibukukan ke GL.",
                'jurnal'  => null,
            ];
        }

        // 4. Agregasi Transaksi Multi-Kanal (Koran, Online, Priangan TV)
        $hasManualPull = LogHitungAkuntansi::where('jenis', 'tarik_penjualan_iklan')
            ->whereDate('tanggal_transaksi', $tanggal)
            ->where('status', 'sukses')
            ->exists();

        // Untuk eksekusi manual UI (!isAuto && !force), wajib sudah ditarik terlebih dahulu
        if (!$isAuto && !$force && !$hasManualPull) {
            $alreadyPulledCount = TransaksiKoran::whereDate('tanggal_muatkoran', $tanggal)->where('status_order', '!=', 'Batal')->where('is_pulled_akuntansi', true)->count()
                + TransaksiOnline::where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_muatiklanonline', $tanggal)
                      ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanonline')->whereDate('tanggal_transaksionline', $tanggal));
                })->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))->where('is_pulled_akuntansi', true)->count()
                + TransaksiPriangan::where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_muatiklanpriangan', $tanggal)
                      ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanpriangan')->whereDate('tanggal_transaksipriangan', $tanggal));
                })->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))->where('is_pulled_akuntansi', true)->count();

            if ($alreadyPulledCount === 0) {
                return [
                    'success' => false,
                    'message' => "Data tanggal {$tanggal} belum ditarik. Klik Tarik Data terlebih dahulu.",
                    'jurnal'  => null,
                ];
            }
            $hasManualPull = true;
        }

        $unpulledScope = $hasManualPull
            ? fn ($q) => $q->where('is_pulled_akuntansi', true)
            : fn ($q) => $q->where(fn ($sub) => $sub->where('is_pulled_akuntansi', false)->orWhereNull('is_pulled_akuntansi'));

        $daftarKoran = TransaksiKoran::with('iklankoran')
            ->whereDate('tanggal_muatkoran', $tanggal)
            ->where('status_order', '!=', 'Batal')
            ->tap($unpulledScope)
            ->get();

        $daftarOnline = TransaksiOnline::with('iklanonline')
            ->where(function ($q) use ($tanggal) {
                $q->whereDate('tanggal_muatiklanonline', $tanggal)
                  ->orWhere(function ($sub) use ($tanggal) {
                      $sub->whereNull('tanggal_muatiklanonline')
                          ->whereDate('tanggal_transaksionline', $tanggal);
                  });
            })
            ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
            ->tap($unpulledScope)
            ->get();

        $daftarTv = TransaksiPriangan::with('iklanpriangan')
            ->where(function ($q) use ($tanggal) {
                $q->whereDate('tanggal_muatiklanpriangan', $tanggal)
                  ->orWhere(function ($sub) use ($tanggal) {
                      $sub->whereNull('tanggal_muatiklanpriangan')
                          ->whereDate('tanggal_transaksipriangan', $tanggal);
                  });
            })
            ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
            ->tap($unpulledScope)
            ->get();

        $tagihanKoran = max(0.0, (float) $daftarKoran->sum('totaltagihan_transaksikoran'));
        $ppnKoran = min($tagihanKoran, max(0.0, (float) $daftarKoran->sum('ppn_transaksikoran')));
        $dppKoran = max(0.0, $tagihanKoran - $ppnKoran);

        $tagihanOnline = max(0.0, (float) $daftarOnline->sum('totaltagihan_transaksionline'));
        $ppnOnline = min($tagihanOnline, max(0.0, (float) $daftarOnline->sum('ppn_transaksionline')));
        $dppOnline = max(0.0, $tagihanOnline - $ppnOnline);

        $tagihanTv = max(0.0, (float) $daftarTv->sum('totaltagihan_transaksipriangan'));
        $ppnTv = min($tagihanTv, max(0.0, (float) $daftarTv->sum('ppn_transaksipriangan')));
        $dppTv = max(0.0, $tagihanTv - $ppnTv);

        $totalPpn = $ppnKoran + $ppnOnline + $ppnTv;
        $totalNominal = $totalPpn + $dppKoran + $dppOnline + $dppTv;
        $totalFaktur = $daftarKoran->count() + $daftarOnline->count() + $daftarTv->count();

        if ($totalNominal <= 0) {
            return [
                'success' => false,
                'message' => "Tidak ada transaksi muat iklan pada tanggal {$tanggal} untuk dihitung.",
                'jurnal'  => null,
            ];
        }

        $operatorId = $userId ?? (auth()->id() ?? 1);
        $operatorName = $isAuto ? "Sistem Otomatis (Cut-Off {$jamCutoff} WIB)" : "Staf Akuntansi";

        $paketIds = collect()
            ->merge($daftarKoran->pluck('paket_id'))
            ->merge($daftarOnline->pluck('paket_id'))
            ->merge($daftarTv->pluck('paket_id'))
            ->filter()
            ->unique()
            ->values();
        $pakets = $paketIds->isNotEmpty() ? PaketIklan::whereIn('id', $paketIds)->get() : collect();

        $akunUangMukaIklan = $this->getMappedAccount('uang_muka_iklan');
        $allFakturNos = array_values(array_filter(array_unique(array_merge(
            $daftarKoran->pluck('nofakturkoran')->all(),
            $daftarOnline->pluck('nofakturonline')->all(),
            $daftarTv->pluck('nofakturpriangan')->all()
        ))));

        $nominalUangMuka = 0.0;
        if (!empty($allFakturNos)) {
            $nominalUangMuka = (float) $this->kasMasukAktif()
                ->whereIn('no_faktur_ref', $allFakturNos)
                ->where('is_pulled_accounting', true)
                ->where('kode_perkiraan', $akunUangMukaIklan['kode'])
                ->sum('jumlah_dibayar');
            $nominalUangMuka = min($totalNominal, max(0.0, $nominalUangMuka));
        }
        $nominalPiutang = max(0.0, $totalNominal - $nominalUangMuka);

        $jurnalResult = DB::transaction(function () use (
            $tanggal, $totalFaktur, $totalNominal, $totalPpn, $dppKoran, $dppOnline, $dppTv,
            $tagihanKoran, $tagihanOnline, $tagihanTv, $daftarKoran, $daftarOnline, $daftarTv,
            $pakets, $paketIds, $operatorId, $operatorName, $nominalUangMuka, $nominalPiutang, $akunUangMukaIklan
        ) {
            if (LogHitungAkuntansi::where('jenis', 'penjualan_iklan')->whereDate('tanggal_transaksi', $tanggal)->where('status', 'sukses')->lockForUpdate()->exists()) {
                return null;
            }

            $gabIklan = JurnalUmum::deriveKodeGab('iklan', 'auto', "MUAT/{$tanggal}");
            $tglEntry = now()->toDateString();

            // Sinkronkan terlebih dahulu seluruh faktur satuan (Koran, Online, TV) agar 1 Faktur = 1 Jurnal
            foreach ($daftarKoran as $tk) {
                FakturSyncService::syncFromTransaksi($tk, 'koran', true);
            }
            foreach ($daftarOnline as $to) {
                FakturSyncService::syncFromTransaksi($to, 'online', true);
            }
            foreach ($daftarTv as $tt) {
                FakturSyncService::syncFromTransaksi($tt, 'tv', true);
            }

            $fakturNoList = [];
            foreach ($daftarKoran as $tk) {
                $fakturNoList[] = $tk->nofakturkoran;
            }
            foreach ($daftarOnline as $to) {
                $fakturNoList[] = $to->nofakturonline;
            }
            foreach ($daftarTv as $tt) {
                $fakturNoList[] = $tt->nofakturpriangan;
            }
            $fakturNoList = array_values(array_filter(array_unique($fakturNoList)));
            $fakturByNo = !empty($fakturNoList)
                ? Faktur::with('customer')->whereIn('no_faktur', $fakturNoList)->get()->keyBy('no_faktur')
                : collect();

            $umByFaktur = !empty($fakturNoList)
                ? $this->kasMasukAktif()
                    ->whereIn('no_faktur_ref', $fakturNoList)
                    ->where('is_pulled_accounting', true)
                    ->where('kode_perkiraan', $akunUangMukaIklan['kode'])
                    ->selectRaw('no_faktur_ref, SUM(jumlah_dibayar) as total_um')
                    ->groupBy('no_faktur_ref')
                    ->pluck('total_um', 'no_faktur_ref')
                    ->map(fn ($v) => (float) $v)
                    ->all()
                : [];

            $akunPiutangIklan = $this->getMappedAccount('piutang_iklan');
            $akunPpnKeluaran = $this->getMappedAccount('ppn_keluaran');
            $akunPendapatanKoran = $this->getMappedAccount('pendapatan_koran');
            $akunPendapatanOnline = $this->getMappedAccount('pendapatan_online');
            $akunPendapatanTv = $this->getMappedAccount('pendapatan_tv');

            // Kelompokkan baris per Nomor Faktur (Standar Odoo: 1 Faktur = 1 Journal Entry)
            $groupedByFaktur = [];
            $sisaUmPool = $nominalUangMuka;
            $collectOrderEntries = function ($items, array $akunPendapatan, string $bidang, string $fieldTagihan, string $fieldPpn, string $fieldNoFak, string $fieldTglMuat, string $fieldTglTrx, string $fieldPemasang, string $modelClass, ?string $jenisRel = null) use (
                &$groupedByFaktur, &$sisaUmPool, &$umByFaktur, $fakturByNo, $tanggal, $akunPiutangIklan, $akunUangMukaIklan, $akunPpnKeluaran
            ): void {
                foreach ($items as $item) {
                    $tagihan = max(0.0, (float) ($item->{$fieldTagihan} ?? 0));
                    if ($tagihan <= 0) {
                        continue;
                    }
                    $ppn = min($tagihan, max(0.0, (float) ($item->{$fieldPpn} ?? 0)));
                    $dpp = max(0.0, $tagihan - $ppn);

                    $rawFak = (string) ($item->{$fieldNoFak} ?? '');
                    $noBukti = $rawFak ?: "MUAT/{$tanggal}";
                    $tglOrder = $item->{$fieldTglMuat}
                        ? Carbon::parse($item->{$fieldTglMuat})->toDateString()
                        : ($item->{$fieldTglTrx} ? Carbon::parse($item->{$fieldTglTrx})->toDateString() : $tanggal);
                    $pemasang = trim((string) ($item->{$fieldPemasang} ?? ''));
                    $ketBaris = JurnalUmum::formatKeteranganStandar('JP_I', ['tanggal' => $tglOrder]);

                    $fakModel = $fakturByNo->get($noBukti);
                    $srcType = $fakModel ? Faktur::class : $modelClass;
                    $srcId = $fakModel ? $fakModel->id : $item->id;
                    $partnerIklan = $pemasang !== '' ? $pemasang : null;

                    $akunPiutangOrder = $this->resolveAccountByCodeOrFallback($fakModel?->customer?->kode_coa_piutang, $akunPiutangIklan);
                    $akunUmOrder = $this->resolveAccountByCodeOrFallback($fakModel?->customer?->kode_coa_uang_muka, $akunUangMukaIklan);
                    $jenisObj = $jenisRel ? ($item->{$jenisRel} ?? null) : null;
                    $akunPendapatanOrder = $this->resolveAccountByCodeOrFallback($jenisObj?->kode_coa_pendapatan ?? null, $akunPendapatan);

                    $umAvail = min($sisaUmPool, max(0.0, (float) ($umByFaktur[$noBukti] ?? 0)));
                    $umDipakai = min($tagihan, $umAvail);
                    $sisaUmPool = max(0.0, $sisaUmPool - $umDipakai);
                    if (isset($umByFaktur[$noBukti])) {
                        $umByFaktur[$noBukti] = max(0.0, $umByFaktur[$noBukti] - $umDipakai);
                    }
                    $piutangOrder = max(0.0, $tagihan - $umDipakai);

                    if (!isset($groupedByFaktur[$noBukti])) {
                        $groupedByFaktur[$noBukti] = [
                            'no_bukti'     => $noBukti,
                            'tgl_order'    => $tglOrder,
                            'partner'      => $partnerIklan,
                            'keterangan'   => $ketBaris,
                            'total_debet'  => 0.0,
                            'total_kredit' => 0.0,
                            'lines'        => [],
                        ];
                    }

                    $addLine = function (string $kode, string $nama, float $debet, float $kredit, string $bidangFallback) use (&$groupedByFaktur, $noBukti, $tglOrder, $ketBaris, $srcType, $srcId, $partnerIklan): void {
                        $akunRef = AkunPerkiraan::where('kode_perkiraan', $kode)
                            ->where('kode_bidang', $bidangFallback)
                            ->first()
                            ?? AkunPerkiraan::where('kode_perkiraan', $kode)->first();

                        $groupedByFaktur[$noBukti]['total_debet'] += $debet;
                        $groupedByFaktur[$noBukti]['total_kredit'] += $kredit;
                        $groupedByFaktur[$noBukti]['lines'][] = [
                            'akun_perkiraan_id' => $akunRef?->id,
                            'kode_bidang'       => $akunRef?->kode_bidang ?? $bidangFallback,
                            'kode_perkiraan'    => $kode,
                            'nomor_bukti'       => $noBukti,
                            'tanggal_transaksi' => $tglOrder,
                            'nama_perkiraan'    => $nama,
                            'partner_nama'      => $partnerIklan,
                            'debet'             => $debet,
                            'kredit'            => $kredit,
                            'keterangan_baris'  => $ketBaris,
                            'source_type'       => $srcType,
                            'source_id'         => $srcId,
                        ];
                    };

                    if ($piutangOrder > 0) {
                        $addLine($akunPiutangOrder['kode'], $akunPiutangOrder['nama'], $piutangOrder, 0, '01');
                    }
                    if ($umDipakai > 0) {
                        $addLine($akunUmOrder['kode'], $akunUmOrder['nama'], $umDipakai, 0, '01');
                    }
                    if ($ppn > 0) {
                        $addLine($akunPpnKeluaran['kode'], $akunPpnKeluaran['nama'], 0, $ppn, '05');
                    }
                    if ($dpp > 0) {
                        $addLine($akunPendapatanOrder['kode'], $akunPendapatanOrder['nama'], 0, $dpp, $bidang);
                    }
                }
            };

            $collectOrderEntries($daftarKoran, $akunPendapatanKoran, '01', 'totaltagihan_transaksikoran', 'ppn_transaksikoran', 'nofakturkoran', 'tanggal_muatkoran', 'tanggal_transaksikoran', 'nama_pemasangkoran', TransaksiKoran::class, 'iklankoran');
            $collectOrderEntries($daftarOnline, $akunPendapatanOnline, '21', 'totaltagihan_transaksionline', 'ppn_transaksionline', 'nofakturonline', 'tanggal_muatiklanonline', 'tanggal_transaksionline', 'nama_pemasangonline', TransaksiOnline::class, 'iklanonline');
            $collectOrderEntries($daftarTv, $akunPendapatanTv, '21', 'totaltagihan_transaksipriangan', 'ppn_transaksipriangan', 'nofakturpriangan', 'tanggal_muatiklanpriangan', 'tanggal_transaksipriangan', 'nama_pemasangpriangan', TransaksiPriangan::class, 'iklanpriangan');

            $createdJurnals = [];
            foreach ($groupedByFaktur as $entry) {
                $noJurnalFaktur = JurnalUmum::generateNomorJurnal($tanggal, $gabIklan);
                $noUrutFaktur = JurnalUmum::extractNoUrutFromNoJurnal($noJurnalFaktur);

                $jurnal = JurnalUmum::create([
                    'no_jurnal'       => $noJurnalFaktur,
                    'no_urut_jurnal'  => $noUrutFaktur,
                    'tanggal'         => $tanggal,
                    'tanggal_entry'   => $tglEntry,
                    'tipe'            => 'auto',
                    'sumber'          => 'iklan',
                    'kode_jurnal_gab' => 'JP_I',
                    'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab('JP_I'),
                    'referensi'       => $entry['no_bukti'],
                    'keterangan'      => $entry['keterangan'],
                    'total_debet'     => $entry['total_debet'],
                    'total_kredit'    => $entry['total_kredit'],
                    'is_balanced'     => abs($entry['total_debet'] - $entry['total_kredit']) < 0.01,
                    'status'          => 'posted',
                    'user_id'         => $operatorId,
                    'approved_by'     => $operatorId,
                    'approved_at'     => now(),
                ]);

                $urutan = 1;
                foreach ($entry['lines'] as $line) {
                    JurnalUmumDetail::create(array_merge($line, [
                        'jurnal_umum_id'  => $jurnal->id,
                        'urutan'          => $urutan++,
                        'no_jurnal_baris' => $noUrutFaktur,
                        'kode_gab_baris'  => 'JP_I',
                    ]));
                }

                $createdJurnals[] = $jurnal;
            }

            $noJurnalSummary = count($createdJurnals) > 1
                ? $createdJurnals[0]->no_jurnal . ' s/d ' . end($createdJurnals)->no_jurnal
                : ($createdJurnals[0]->no_jurnal ?? '');

            LogHitungAkuntansi::create([
                'jenis'             => 'penjualan_iklan',
                'tanggal_transaksi' => $tanggal,
                'total_faktur'      => $totalFaktur,
                'total_nominal'     => $totalNominal,
                'status'            => 'sukses',
                'nomor_jurnal'      => $noJurnalSummary,
                'user_id'           => $operatorId,
                'catatan'           => "Penarikan penjualan iklan harian {$totalFaktur} order (" . count($createdJurnals) . " jurnal) oleh {$operatorName}.",
            ]);

            $jurnal = $createdJurnals[0] ?? null;
            $noJurnal = $noJurnalSummary;

            TransaksiKoran::whereDate('tanggal_muatkoran', $tanggal)
                ->where('status_order', '!=', 'Batal')
                ->update(['is_pulled_akuntansi' => true, 'pulled_at' => Carbon::now()]);

            TransaksiOnline::where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_muatiklanonline', $tanggal)
                      ->orWhere(function ($sub) use ($tanggal) {
                          $sub->whereNull('tanggal_muatiklanonline')
                              ->whereDate('tanggal_transaksionline', $tanggal);
                      });
                })
                ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
                ->update(['is_pulled_akuntansi' => true, 'pulled_at' => Carbon::now()]);

            TransaksiPriangan::where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_muatiklanpriangan', $tanggal)
                      ->orWhere(function ($sub) use ($tanggal) {
                          $sub->whereNull('tanggal_muatiklanpriangan')
                              ->whereDate('tanggal_transaksipriangan', $tanggal);
                      });
                })
                ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
                ->update(['is_pulled_akuntansi' => true, 'pulled_at' => Carbon::now()]);

            PaketIklan::whereDate('tanggal_transaksi', $tanggal)
                ->when($paketIds->isNotEmpty(), fn ($q) => $q->orWhereIn('id', $paketIds))
                ->update(['is_pulled_akuntansi' => true, 'pulled_at' => Carbon::now()]);

            AuditLogAkuntansi::catat(
                'HITUNG_PENJUALAN',
                'IKLAN',
                "Hitung penjualan iklan tanggal {$tanggal} sebesar Rp " . number_format($totalNominal, 0, ',', '.') . " (Jurnal: {$noJurnal}) oleh {$operatorName}"
            );

            return $jurnal;
        });

        if (!$jurnalResult) {
            return [
                'success' => false,
                'message' => "Penjualan iklan tanggal {$tanggal} sudah pernah dihitung dan dibukukan ke GL.",
                'jurnal'  => null,
            ];
        }

        return [
            'success' => true,
            'message' => "Hitung penjualan iklan tanggal {$tanggal} berhasil dibukukan ke General Ledger (No Jurnal: {$jurnalResult->no_jurnal}).",
            'jurnal'  => $jurnalResult,
        ];
    }

    /**
     * Dapatkan daftar tanggal target (YYYY-MM-DD) yang sedang dalam status Buka Data Accounting
     * (MemoUnlock OPEN yang disetujui, atau ShiftKasir yang sedang dibuka kembali).
     */
    public function getOpenBukaDataDates(): array
    {
        $dates = [];

        if (Schema::hasTable('memo_unlocks')) {
            $memoDates = MemoUnlock::where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->whereNotNull('tanggal_target')
                ->pluck('tanggal_target')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->all();
            $dates = array_merge($dates, $memoDates);
        }

        if (Schema::hasTable('shift_kasirs')) {
            $reopenShifts = ShiftKasir::whereIn('status', ['open', 'aktif'])
                ->where('reopen_status', 'approved')
                ->get(['tanggal_shift', 'tgl_shift']);
            foreach ($reopenShifts as $sh) {
                $raw = $sh->tanggal_shift ?: $sh->tgl_shift;
                if ($raw) {
                    $dates[] = Carbon::parse($raw)->toDateString();
                }
            }
        }

        return array_values(array_unique($dates));
    }

    /**
     * Dapatkan konteks tanggal, bulan, dan nomor faktur yang sedang ditahan (held)
     * karena Buka Cut-Off Accounting (OPEN), Shift Kasir Reopen, atau status batal_dibuka.
     */
    public function getFakturAccountingHoldContext(): array
    {
        $openDates = $this->getOpenBukaDataDates();

        $batalDibukaDates = LogHitungAkuntansi::whereIn('jenis', ['penjualan_iklan', 'pembayaran_iklan', 'pembayaran_sirkulasi', 'mutasi_kas_bank'])
            ->where('status', 'batal_dibuka')
            ->whereNotNull('tanggal_transaksi')
            ->get(['jenis', 'tanggal_transaksi'])
            ->filter(fn ($row) => !LogHitungAkuntansi::sudahDihitung($row->jenis, Carbon::parse($row->tanggal_transaksi)->toDateString()))
            ->map(fn ($row) => Carbon::parse($row->tanggal_transaksi)->toDateString())
            ->unique()
            ->values()
            ->all();

        $heldDates = array_values(array_unique(array_merge($openDates, $batalDibukaDates)));

        $reopenedShiftIds = Schema::hasTable('shift_kasirs')
            ? ShiftKasir::whereIn('status', ['open', 'aktif'])
                ->where('reopen_status', 'approved')
                ->pluck('id')
                ->all()
            : [];

        $activeOpenFakturNos = [];
        $heldFakturNos = [];

        if (Schema::hasTable('log_hitung_akuntansi') && Schema::hasTable('sirkulasi_faktur_bulanans')) {
            $batalBulanSirk = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi')
                ->where('status', 'batal_dibuka')
                ->whereNotNull('tahun_periode')
                ->whereNotNull('bulan_periode')
                ->get(['tahun_periode', 'bulan_periode'])
                ->filter(fn ($r) => !LogHitungAkuntansi::sudahDihitung('penjualan_sirkulasi', null, (int) $r->bulan_periode, (int) $r->tahun_periode))
                ->map(fn ($r) => sprintf('%04d-%02d', (int) $r->tahun_periode, (int) $r->bulan_periode))
                ->unique()
                ->values()
                ->all();

            if (!empty($batalBulanSirk)) {
                $sirkFakturNos = SirkulasiFakturBulanan::whereIn('periode_bulan', $batalBulanSirk)
                    ->pluck('no_faktur')
                    ->filter()
                    ->all();
                $heldFakturNos = array_merge($heldFakturNos, $sirkFakturNos);
            }
        }

        if (Schema::hasTable('memo_unlocks') && Schema::hasTable('sirkulasi_faktur_bulanans')) {
            $openSirkMemos = MemoUnlock::forDivision('sirkulasi')->approvedOpen()->get();
            $openMonths = [];
            foreach ($openSirkMemos as $m) {
                if (!empty($m->periode) && preg_match('/^\d{4}-\d{2}$/', (string) $m->periode)) {
                    $openMonths[] = (string) $m->periode;
                } elseif (!empty($m->tanggal_target) && str_starts_with((string) $m->nomor_memo, 'REQ-ULK-B')) {
                    $openMonths[] = Carbon::parse($m->tanggal_target)->format('Y-m');
                }
            }
            if (!empty($openMonths)) {
                $openMonthFakturs = SirkulasiFakturBulanan::whereIn('periode_bulan', array_values(array_unique($openMonths)))
                    ->pluck('no_faktur')
                    ->filter()
                    ->all();
                $activeOpenFakturNos = array_merge($activeOpenFakturNos, $openMonthFakturs);
                $heldFakturNos = array_merge($heldFakturNos, $openMonthFakturs);
            }
        }

        if ((!empty($heldDates) || !empty($reopenedShiftIds)) && Schema::hasTable('kas_masuks')) {
            $kasQuery = KasMasuk::where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            });

            $kasQuery->where(function ($sub) use ($heldDates, $reopenedShiftIds) {
                if (!empty($reopenedShiftIds)) {
                    $sub->whereIn('shift_id', $reopenedShiftIds);
                }
                foreach ($heldDates as $tgl) {
                    $sub->orWhereDate('tgl_transaksi', $tgl)
                        ->orWhereDate('tanggal_terima', $tgl);
                }
            });

            $heldKasRows = $kasQuery->get(['no_faktur_ref', 'tipe_transaksi', 'ref_id', 'ref_type', 'kode_agen_ref', 'bulan_faktur_asal', 'tahun_faktur_asal', 'tgl_transaksi', 'tanggal_terima']);
            foreach ($heldKasRows as $km) {
                if (!empty($km->no_faktur_ref)) {
                    $heldFakturNos[] = $km->no_faktur_ref;
                } elseif ($km->tipe_transaksi === 'sirkulasi' && Schema::hasTable('sirkulasi_faktur_bulanans')) {
                    $resolvedF = $this->resolveSirkulasiFakturNoFromKas($km);
                    if ($resolvedF) {
                        $heldFakturNos[] = $resolvedF;
                    }
                }
            }

            if (!empty($openDates) || !empty($reopenedShiftIds)) {
                $openKasQuery = KasMasuk::where(function ($q) {
                    $q->where('status_void', false)->orWhereNull('status_void');
                });

                $openKasQuery->where(function ($sub) use ($openDates, $reopenedShiftIds) {
                    if (!empty($reopenedShiftIds)) {
                        $sub->whereIn('shift_id', $reopenedShiftIds);
                    }
                    foreach ($openDates as $tgl) {
                        $sub->orWhereDate('tgl_transaksi', $tgl)
                            ->orWhereDate('tanggal_terima', $tgl);
                    }
                });

                foreach ($openKasQuery->get(['no_faktur_ref', 'tipe_transaksi', 'ref_id', 'ref_type', 'kode_agen_ref', 'bulan_faktur_asal', 'tahun_faktur_asal', 'tgl_transaksi', 'tanggal_terima']) as $km) {
                    if (!empty($km->no_faktur_ref)) {
                        $activeOpenFakturNos[] = $km->no_faktur_ref;
                    } elseif ($km->tipe_transaksi === 'sirkulasi' && Schema::hasTable('sirkulasi_faktur_bulanans')) {
                        $resolvedF = $this->resolveSirkulasiFakturNoFromKas($km);
                        if ($resolvedF) {
                            $activeOpenFakturNos[] = $resolvedF;
                        }
                    }
                }
            }
        }

        return [
            'open_dates'             => $openDates,
            'batal_dibuka_dates'     => $batalDibukaDates,
            'held_dates'             => $heldDates,
            'held_faktur_nos'        => array_values(array_unique(array_filter($heldFakturNos))),
            'active_open_faktur_nos' => array_values(array_unique(array_filter($activeOpenFakturNos))),
        ];
    }

    /**
     * Resolve nomor faktur Sirkulasi bulanan dari baris KasMasuk Sirkulasi apabila no_faktur_ref kosong.
     */
    protected function resolveSirkulasiFakturNoFromKas(KasMasuk $km): ?string
    {
        $agenId = null;
        if ($km->ref_id && in_array((string) $km->ref_type, ['agen_sirkulasi', ''], true)) {
            $agenId = (int) $km->ref_id;
        } elseif (!empty($km->kode_agen_ref)) {
            $agenId = Agen::where('kode_agen', $km->kode_agen_ref)->value('id');
        }
        if (!$agenId) {
            return null;
        }

        $periodeRef = ($km->tahun_faktur_asal && $km->bulan_faktur_asal)
            ? sprintf('%04d-%02d', (int) $km->tahun_faktur_asal, (int) $km->bulan_faktur_asal)
            : Carbon::parse($km->tgl_transaksi ?? $km->tanggal_terima ?? now())->format('Y-m');

        return SirkulasiFakturBulanan::where('periode_bulan', $periodeRef)
            ->where('agen_id', $agenId)
            ->value('no_faktur');
    }

    /**
     * Terapkan guard penahanan Faktur & Piutang saat cut-off / Buka Kas masih aktif atau status batal_dibuka.
     */
    public function applyFakturAccountingHoldGuard($query, ?array $hold = null)
    {
        $hold = $hold ?? $this->getFakturAccountingHoldContext();

        if (!empty($hold['open_dates'])) {
            foreach ($hold['open_dates'] as $tglOpen) {
                $query->whereDate('tanggal_faktur', '!=', $tglOpen);
            }
        }

        if (!empty($hold['active_open_faktur_nos'])) {
            $query->whereNotIn('no_faktur', $hold['active_open_faktur_nos']);
        }

        if (!empty($hold['batal_dibuka_dates'])) {
            $query->where(function ($sub) use ($hold) {
                $sub->where('is_pulled_akuntansi', true);
                $sub->orWhere(function ($nested) use ($hold) {
                    foreach ($hold['batal_dibuka_dates'] as $tglBatal) {
                        $nested->whereDate('tanggal_faktur', '!=', $tglBatal);
                    }
                });
            });
        }

        if (!empty($hold['held_faktur_nos'])) {
            $query->where(function ($sub) use ($hold) {
                $sub->whereNotIn('no_faktur', $hold['held_faktur_nos'])
                    ->orWhere('is_pulled_akuntansi', true);
            });
        }

        return $query;
    }

    /**
     * Cek apakah satu dokumen Faktur saat ini sedang ditahan (tidak boleh ditagih/bayar/tugas) oleh Accounting.
     */
    public function isFakturHeldByAccounting(Faktur $faktur, ?array $hold = null): bool
    {
        $hold = $hold ?? $this->getFakturAccountingHoldContext();
        if (empty($hold['open_dates']) && empty($hold['active_open_faktur_nos']) && empty($hold['batal_dibuka_dates']) && empty($hold['held_faktur_nos'])) {
            return false;
        }

        return $this->applyFakturAccountingHoldGuard(Faktur::where('id', $faktur->id), $hold)->doesntExist();
    }

    /**
     * Sinkronisasi ulang status & nominal Faktur berdasarkan data terbaru sumber transaksi atau KasMasuk.
     */
    public function syncFakturFromLatestSource(string $noFaktur, bool $markPulled = true): void
    {
        if (empty($noFaktur)) {
            return;
        }

        $paket = PaketIklan::where('nofaktur_paket', $noFaktur)->first();
        if ($paket) {
            FakturSyncService::syncFromTransaksi($paket, 'paket', $markPulled);
            return;
        }

        $koran = TransaksiKoran::where('nofakturkoran', $noFaktur)->first();
        if ($koran) {
            FakturSyncService::syncFromTransaksi($koran, 'koran', $markPulled);
            return;
        }

        $online = TransaksiOnline::where('nofakturonline', $noFaktur)->first();
        if ($online) {
            FakturSyncService::syncFromTransaksi($online, 'online', $markPulled);
            return;
        }

        $tv = TransaksiPriangan::where('nofakturpriangan', $noFaktur)->first();
        if ($tv) {
            FakturSyncService::syncFromTransaksi($tv, 'tv', $markPulled);
            return;
        }

        $faktur = Faktur::where('no_faktur', $noFaktur)->first();
        if ($faktur) {
            $fBulanan = SirkulasiFakturBulanan::where('no_faktur', $noFaktur)->first();
            if ($fBulanan) {
                $faktur->update([
                    'total_tagihan'       => (float) $fBulanan->total_tagihan_bersih,
                    'total_terbayar'      => (float) $fBulanan->total_terbayar,
                    'sisa_piutang'        => (float) $fBulanan->sisa_piutang,
                    'status'              => (float) $fBulanan->sisa_piutang <= 0 ? 'lunas' : ((float) $fBulanan->total_terbayar > 0 ? 'cicilan' : 'belum_bayar'),
                    'status_bayar'        => (float) $fBulanan->sisa_piutang <= 0 ? 'lunas' : 'sebagian',
                    'is_pulled_akuntansi' => $markPulled,
                    'pulled_at'           => $markPulled ? Carbon::now() : null,
                ]);
            } else {
                $faktur->update([
                    'is_pulled_akuntansi' => $markPulled,
                    'pulled_at'           => $markPulled ? Carbon::now() : null,
                ]);
            }
        }
    }

    /**
     * Buka kunci & reverse jurnal penjualan iklan yang sebelumnya sudah ditarik pada tanggal tertentu.
     */
    public function unpullPenjualanIklanByDate(string $tanggal, string $reason = ''): void
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $ket = $reason !== '' ? $reason : "Buka data penjualan iklan tanggal {$cleanDate}";

        DB::transaction(function () use ($cleanDate, $ket) {
            $jurnals = JurnalUmum::where('sumber', 'iklan')
                ->whereNull('reversed_by_jurnal_id')
                ->where(function ($q) use ($cleanDate) {
                    $q->where('referensi', "MUAT/{$cleanDate}")
                      ->orWhere(function ($sub) use ($cleanDate) {
                          $sub->where('kode_jurnal_gab', 'JP_I')
                              ->whereDate('tanggal', $cleanDate);
                      });
                })
                ->get();

            foreach ($jurnals as $j) {
                $this->reverseJurnal($j, $ket, $cleanDate);
            }

            $fakturNos = [];
            $korans = TransaksiKoran::whereDate('tanggal_muatkoran', $cleanDate)->get();
            foreach ($korans as $k) {
                if (!empty($k->nofakturkoran)) {
                    $fakturNos[] = $k->nofakturkoran;
                }
            }
            TransaksiKoran::whereDate('tanggal_muatkoran', $cleanDate)
                ->update(['is_pulled_akuntansi' => false, 'pulled_at' => null]);

            $onlines = TransaksiOnline::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_muatiklanonline', $cleanDate)
                  ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanonline')->whereDate('tanggal_transaksionline', $cleanDate));
            })->get();
            foreach ($onlines as $o) {
                if (!empty($o->nofakturonline)) {
                    $fakturNos[] = $o->nofakturonline;
                }
            }
            TransaksiOnline::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_muatiklanonline', $cleanDate)
                  ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanonline')->whereDate('tanggal_transaksionline', $cleanDate));
            })->update(['is_pulled_akuntansi' => false, 'pulled_at' => null]);

            $tvs = TransaksiPriangan::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_muatiklanpriangan', $cleanDate)
                  ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanpriangan')->whereDate('tanggal_transaksipriangan', $cleanDate));
            })->get();
            foreach ($tvs as $t) {
                if (!empty($t->nofakturpriangan)) {
                    $fakturNos[] = $t->nofakturpriangan;
                }
            }
            TransaksiPriangan::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_muatiklanpriangan', $cleanDate)
                  ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanpriangan')->whereDate('tanggal_transaksipriangan', $cleanDate));
            })->update(['is_pulled_akuntansi' => false, 'pulled_at' => null]);

            $paketIds = collect()
                ->merge($korans->pluck('paket_id'))
                ->merge($onlines->pluck('paket_id'))
                ->merge($tvs->pluck('paket_id'))
                ->filter()
                ->unique()
                ->values();
            if ($paketIds->isNotEmpty()) {
                $paketsUnpull = PaketIklan::whereIn('id', $paketIds)->get();
                foreach ($paketsUnpull as $pk) {
                    if (!empty($pk->nofaktur_paket)) {
                        $fakturNos[] = $pk->nofaktur_paket;
                    }
                }
            }

            PaketIklan::whereDate('tanggal_transaksi', $cleanDate)
                ->when($paketIds->isNotEmpty(), fn ($q) => $q->orWhereIn('id', $paketIds))
                ->update(['is_pulled_akuntansi' => false, 'pulled_at' => null]);

            if (!empty($fakturNos)) {
                Faktur::whereIn('no_faktur', array_values(array_unique($fakturNos)))->update([
                    'is_pulled_akuntansi' => false,
                    'pulled_at'           => null,
                ]);
            }

            LogHitungAkuntansi::whereIn('jenis', ['penjualan_iklan', 'tarik_penjualan_iklan'])
                ->whereDate('tanggal_transaksi', $cleanDate)
                ->where('status', 'sukses')
                ->update(['status' => 'batal_dibuka']);
        });
    }

    /**
     * Unpull & reverse jurnal pembayaran kasir pada tanggal tertentu (iklan, sirkulasi, atau keduanya)
     * agar data kasir dapat direvisi, disembunyikan sementara dari modul Faktur, lalu ditarik ulang pasca Tutup Kas.
     */
    public function unpullPembayaranByDate(string $tanggal, ?string $jenis = null, string $reason = ''): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $ket = $reason !== '' ? $reason : "Buka kunci pembayaran kasir tanggal {$cleanDate}";
        $reversedCount = 0;

        DB::transaction(function () use ($cleanDate, $jenis, $ket, &$reversedCount) {
            if ($jenis === null || $jenis === 'iklan') {
                $jurnalsKasIklan = JurnalUmum::where('sumber', 'kasir')
                    ->where('referensi', 'like', "KAS-IKL/{$cleanDate}%")
                    ->whereNull('reversed_by_jurnal_id')
                    ->get();

                foreach ($jurnalsKasIklan as $j) {
                    $this->reverseJurnal($j, $ket, $cleanDate);
                    $reversedCount++;
                }

                $kasIklan = $this->kasMasukAktif()
                    ->with('transaksiKoran')
                    ->where(function ($q) {
                        $q->where('kode_bagian', '01')
                          ->orWhere('tipe_transaksi', 'iklan');
                    })
                    ->where(function ($q) use ($cleanDate) {
                        $q->whereDate('tgl_transaksi', $cleanDate)
                          ->orWhereDate('tanggal_terima', $cleanDate);
                    })
                    ->get();

                $fakturNos = [];
                foreach ($kasIklan as $km) {
                    $wasPulled = (bool) $km->is_pulled_accounting;
                    $km->update([
                        'is_pulled_accounting'  => false,
                        'status_tarik_akunting' => false,
                    ]);
                    $ref = $km->no_faktur_ref ?: $km->transaksiKoran?->nofakturkoran;
                    if (!empty($ref)) {
                        $fakturNos[] = $ref;
                    }

                    // Rollback dampak penerimaan Iklan (Kasir langsung & BSK Inkaso) yang diterapkan saat tarik Akuntansi
                    $setoranBsk = SetoranInkasoLapangan::where('kas_masuk_id', $km->id)->first();
                    if ($wasPulled && !empty($ref)) {
                        $kwitansiKeys = array_values(array_filter([
                            $km->no_kuitansi,
                            $km->no_kuitansi_sementara,
                            $setoranBsk ? 'BSK-' . $setoranBsk->no_bsk : null,
                            'KM-' . $km->id,
                        ]));
                        $deletedPayCount = !empty($kwitansiKeys)
                            ? PembayaranFaktur::whereIn('no_kwitansi', $kwitansiKeys)->delete()
                            : 0;

                        $fMaster = Faktur::lockForUpdate()->where('no_faktur', $ref)->first();
                        if ($fMaster && ($deletedPayCount > 0 || $setoranBsk !== null)) {
                            $nominalSetor = (float) ($km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
                            $terbayarBaru = max(0, (float) $fMaster->total_terbayar - $nominalSetor);
                            $sisaBaru = max(0, (float) $fMaster->total_tagihan - $terbayarBaru);
                            $fMaster->update([
                                'total_terbayar'      => $terbayarBaru,
                                'sisa_piutang'        => $sisaBaru,
                                'status'              => $sisaBaru <= 0 ? 'lunas' : ($terbayarBaru > 0 ? 'cicilan' : 'belum_bayar'),
                                'status_bayar'        => $sisaBaru <= 0 ? 'lunas' : ($terbayarBaru > 0 ? 'sebagian' : 'belum_bayar'),
                                'is_pulled_akuntansi' => false,
                                'pulled_at'           => null,
                            ]);
                            FakturSyncService::syncPaymentBackToSource($fMaster->fresh());

                            if ($setoranBsk && $setoranBsk->penugasan_id && $sisaBaru > 0) {
                                PenugasanInkaso::where('id', $setoranBsk->penugasan_id)->update([
                                    'status_tugas'    => 'berjalan',
                                    'hasil_kunjungan' => $terbayarBaru > 0 ? 'cicilan' : null,
                                ]);
                            }
                        }
                    }
                }

                if (!empty($fakturNos)) {
                    Faktur::whereIn('no_faktur', array_values(array_unique($fakturNos)))->update([
                        'is_pulled_akuntansi' => false,
                        'pulled_at'           => null,
                    ]);
                }

                LogHitungAkuntansi::whereIn('jenis', ['pembayaran_iklan', 'tarik_pembayaran_iklan'])
                    ->whereDate('tanggal_transaksi', $cleanDate)
                    ->where('status', 'sukses')
                    ->update(['status' => 'batal_dibuka']);
            }

            if ($jenis === null || $jenis === 'sirkulasi') {
                $jurnalsSirk = JurnalUmum::where('sumber', 'sirkulasi')
                    ->where('referensi', 'like', "SETOR-SIRK-{$cleanDate}%")
                    ->whereNull('reversed_by_jurnal_id')
                    ->get();

                foreach ($jurnalsSirk as $j) {
                    $this->reverseJurnal($j, $ket, $cleanDate);
                    $reversedCount++;
                }

                $kasSirk = $this->kasMasukAktif()
                    ->where(function ($q) {
                        $q->where('kode_bagian', '02')
                          ->orWhere('tipe_transaksi', 'sirkulasi');
                    })
                    ->where(function ($q) use ($cleanDate) {
                        $q->whereDate('tgl_transaksi', $cleanDate)
                          ->orWhereDate('tanggal_terima', $cleanDate);
                    })
                    ->orderByDesc('id')
                    ->get();

                $fakturNosSirk = [];
                foreach ($kasSirk as $km) {
                    $wasPulled = (bool) $km->is_pulled_accounting;

                    if ($wasPulled) {
                        $this->rollbackPulledSirkulasiPayment($km, $cleanDate);
                    }

                    $km->update([
                        'is_pulled_accounting'  => false,
                        'status_tarik_akunting' => false,
                    ]);

                    if (!empty($km->no_faktur_ref)) {
                        $fakturNosSirk[] = $km->no_faktur_ref;
                    } elseif ($resolvedSirkF = $this->resolveSirkulasiFakturNoFromKas($km)) {
                        $fakturNosSirk[] = $resolvedSirkF;
                    }
                }

                if (!empty($fakturNosSirk)) {
                    Faktur::whereIn('no_faktur', array_values(array_unique($fakturNosSirk)))->update([
                        'is_pulled_akuntansi' => false,
                        'pulled_at'           => null,
                    ]);
                }

                LogHitungAkuntansi::where('jenis', 'pembayaran_sirkulasi')
                    ->whereDate('tanggal_transaksi', $cleanDate)
                    ->where('status', 'sukses')
                    ->update(['status' => 'batal_dibuka']);
            }

            if ($jenis === null || $jenis === 'bank_lainnya') {
                $jurnalsMutasi = JurnalUmum::where('sumber', 'kasir')
                    ->where('referensi', 'like', "MUTASI-KASBANK/{$cleanDate}%")
                    ->whereNull('reversed_by_jurnal_id')
                    ->get();

                foreach ($jurnalsMutasi as $j) {
                    $this->reverseJurnal($j, $ket, $cleanDate);
                    $reversedCount++;
                }

                $this->kasMasukAktif()
                    ->whereIn('kode_bagian', ['09', '14'])
                    ->where(function ($q) use ($cleanDate) {
                        $q->whereDate('tgl_transaksi', $cleanDate)
                          ->orWhereDate('tanggal_terima', $cleanDate);
                    })
                    ->update([
                        'is_pulled_accounting'  => false,
                        'status_tarik_akunting' => false,
                    ]);

                KasKeluar::where(fn ($q) => $q->where('status_void', false)->orWhereNull('status_void'))
                    ->where('kategori_beban', 'setor_bank')
                    ->whereDate('tanggal_keluar', $cleanDate)
                    ->update([
                        'is_pulled_accounting'  => false,
                        'status_tarik_akunting' => false,
                    ]);

                LogHitungAkuntansi::where('jenis', 'mutasi_kas_bank')
                    ->whereDate('tanggal_transaksi', $cleanDate)
                    ->where('status', 'sukses')
                    ->update(['status' => 'batal_dibuka']);
            }

            if ($jenis === null || $jenis === 'beban') {
                $pulledBebans = KasKeluar::where(fn ($q) => $q->where('status_void', false)->orWhereNull('status_void'))
                    ->where(fn ($q) => $q->whereNull('kategori_beban')->orWhere('kategori_beban', '!=', 'setor_bank'))
                    ->where('is_pulled_accounting', true)
                    ->whereDate('tanggal_keluar', $cleanDate)
                    ->get();

                foreach ($pulledBebans as $kk) {
                    $refBkk = $kk->no_bkk ?: "BKK-{$kk->id}";
                    $jurnalsBkk = JurnalUmum::where('sumber', 'kasir')
                        ->where('referensi', $refBkk)
                        ->whereNull('reversed_by_jurnal_id')
                        ->get();

                    foreach ($jurnalsBkk as $jb) {
                        $this->reverseJurnal($jb, $ket, $cleanDate);
                        $reversedCount++;
                    }

                    $kk->update([
                        'is_pulled_accounting'  => false,
                        'status_tarik_akunting' => false,
                    ]);
                }
            }
        });

        return [
            'tanggal'        => $cleanDate,
            'reversed_count' => $reversedCount,
        ];
    }

    /**
     * Cek apakah suatu pembayaran iklan pada KasMasuk merupakan Uang Muka sebelum penjualan ditarik ke GL (PSAK 72).
     */
    protected function isPrepaidIklanBeforeRevenueRecognized(KasMasuk $km): bool
    {
        $noFaktur = $km->no_faktur_ref ?: $km->transaksiKoran?->nofakturkoran;
        if (empty($noFaktur)) {
            return false;
        }

        $paket = PaketIklan::where('nofaktur_paket', $noFaktur)->first();
        if ($paket) {
            return !((bool) $paket->is_pulled_akuntansi);
        }

        $koran = TransaksiKoran::where('nofakturkoran', $noFaktur)->first();
        if ($koran) {
            return !((bool) $koran->is_pulled_akuntansi);
        }

        $online = TransaksiOnline::where('nofakturonline', $noFaktur)->first();
        if ($online) {
            return !((bool) $online->is_pulled_akuntansi);
        }

        $tv = TransaksiPriangan::where('nofakturpriangan', $noFaktur)->first();
        if ($tv) {
            return !((bool) $tv->is_pulled_akuntansi);
        }

        return false;
    }

    /**
     * Tarik Data Pembayaran Iklan dari Kasir (Staging sebelum Hitung & Posting GL).
     * Wajib menunggu Kasir melakukan Tutup Kas (tidak ada shift open/aktif).
     */
    public function tarikPembayaranIklan(string $tanggal, ?int $userId = null, bool $force = false): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $periodeKey = Carbon::parse($cleanDate)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Penarikan data ditolak.",
            ];
        }

        $todayStr = now('Asia/Jakarta')->toDateString();
        if (!$force && $cleanDate > $todayStr) {
            $tglFmt = Carbon::parse($cleanDate)->format('d/m/Y');
            return [
                'success' => false,
                'message' => "Tanggal {$tglFmt} belum dapat ditarik.",
            ];
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->whereIn('tujuan_divisi', ['kasir', 'iklan'])
                ->exists();
            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Transaksi kasir/iklan tanggal {$cleanDate} sedang dalam status Buka Data (OPEN). Selesaikan koreksi & Tutup Kas terlebih dahulu.",
                ];
            }
        }

        $hasOpenShift = ShiftKasir::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_shift', $cleanDate)
                  ->orWhereDate('tgl_shift', $cleanDate);
            })
            ->whereIn('status', ['open', 'aktif'])
            ->exists();

        if ($hasOpenShift) {
            $tglFmt = Carbon::parse($cleanDate)->format('d/m/Y');
            return [
                'success' => false,
                'message' => "Kasir tanggal {$tglFmt} belum Tutup Kas. Penarikan pembayaran hanya dapat dilakukan setelah shift kasir ditutup.",
            ];
        }

        $daftarBelumTarik = $this->kasMasukAktif()
            ->where(function ($q) {
                $q->where('is_pulled_accounting', false)
                  ->orWhereNull('is_pulled_accounting');
            })
            ->where(function ($q) {
                $q->where('status_tarik_akunting', false)
                  ->orWhereNull('status_tarik_akunting');
            })
            ->where(function ($q) {
                $q->where('kode_bagian', '01')
                  ->orWhere('tipe_transaksi', 'iklan');
            })
            ->where(function ($q) use ($cleanDate) {
                $q->whereDate('tgl_transaksi', $cleanDate)
                  ->orWhereDate('tanggal_terima', $cleanDate);
            })
            ->get()
            ->filter(fn ($km) => (float) ($km->jumlah_dibayar ?? 0) > 0)
            ->values();

        if ($daftarBelumTarik->isEmpty()) {
            $totalAktif = $this->kasMasukAktif()
                ->where(fn ($q) => $q->where('kode_bagian', '01')->orWhere('tipe_transaksi', 'iklan'))
                ->where(fn ($q) => $q->whereDate('tgl_transaksi', $cleanDate)->orWhereDate('tanggal_terima', $cleanDate))
                ->where('jumlah_dibayar', '>', 0)
                ->count();

            return [
                'success' => false,
                'message' => $totalAktif > 0
                    ? "Semua data pembayaran iklan tanggal {$cleanDate} sudah ditarik."
                    : "Belum ada penerimaan kas iklan pada tanggal {$cleanDate} untuk ditarik.",
            ];
        }

        $totalNominal = (float) $daftarBelumTarik->sum('jumlah_dibayar');
        $totalCount = $daftarBelumTarik->count();
        $operatorId = $userId ?? (auth()->id() ?? 1);

        DB::transaction(function () use ($cleanDate, $daftarBelumTarik, $totalCount, $totalNominal, $operatorId) {
            KasMasuk::whereIn('id', $daftarBelumTarik->pluck('id'))
                ->update(['status_tarik_akunting' => true]);

            LogHitungAkuntansi::updateOrCreate(
                ['jenis' => 'tarik_pembayaran_iklan', 'tanggal_transaksi' => $cleanDate],
                [
                    'total_faktur'  => $totalCount,
                    'total_nominal' => $totalNominal,
                    'status'        => 'sukses',
                    'user_id'       => $operatorId,
                    'catatan'       => "Tarik data pembayaran iklan dari Kasir ({$totalCount} kuitansi).",
                ]
            );

            AuditLogAkuntansi::catat(
                'TARIK_PEMBAYARAN',
                'IKLAN',
                "Tarik data pembayaran iklan tanggal {$cleanDate} ({$totalCount} kuitansi, Rp " . number_format($totalNominal, 0, ',', '.') . ')'
            );
        });

        return [
            'success' => true,
            'message' => "Berhasil menarik {$totalCount} pembayaran iklan tanggal {$cleanDate}. Silakan lanjutkan Hitung & Posting GL.",
        ];
    }

    /**
     * Penarikan & Pembentukan Jurnal Penerimaan Pembayaran Iklan dari Kasir (Hybrid Enterprise).
     */
    public function prosesHitungPembayaranIklan(string $tanggal, ?int $userId = null, bool $isAuto = false): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $periodeKey = Carbon::parse($cleanDate)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Penarikan pelunasan ditolak.",
                'jurnal'  => null,
            ];
        }

        $daftarBayar = $this->kasMasukAktif()
            ->with('transaksiKoran')
            ->where(function ($q) {
                $q->where('is_pulled_accounting', false)
                  ->orWhereNull('is_pulled_accounting');
            })
            ->where(function ($q) {
                $q->where('kode_bagian', '01')
                  ->orWhere('tipe_transaksi', 'iklan');
            })
            ->where(function ($q) use ($cleanDate) {
                $q->whereDate('tgl_transaksi', $cleanDate)
                  ->orWhereDate('tanggal_terima', $cleanDate);
            })
            ->get()
            ->filter(fn ($km) => (float) ($km->jumlah_dibayar ?? 0) > 0)
            ->values();

        if (LogHitungAkuntansi::sudahDihitung('pembayaran_iklan', $cleanDate) && $daftarBayar->isEmpty()) {
            return [
                'success' => false,
                'message' => "Pembayaran tanggal {$cleanDate} sudah pernah dihitung.",
                'jurnal'  => null,
            ];
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->whereIn('tujuan_divisi', ['kasir', 'iklan'])
                ->exists();
            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Transaksi kasir/iklan tanggal {$cleanDate} sedang dalam status Buka Data (OPEN). Selesaikan koreksi & Tutup Kas ulang terlebih dahulu.",
                    'jurnal'  => null,
                ];
            }
        }

        $hasOpenShift = ShiftKasir::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_shift', $cleanDate)
                  ->orWhereDate('tgl_shift', $cleanDate);
            })
            ->whereIn('status', ['open', 'aktif'])
            ->exists();

        if ($hasOpenShift) {
            return [
                'success' => false,
                'message' => "Shift Kasir untuk tanggal {$cleanDate} masih AKTIF (belum ditutup). Sesuai standar operasional, penarikan pembayaran kas HANYA dapat dilakukan setelah kasir melakukan Tutup Kasir (Closing Shift).",
                'jurnal'  => null,
            ];
        }

        $totalBayar = (float) $daftarBayar->sum('jumlah_dibayar');
        $totalKwitansi = $daftarBayar->count();

        if ($totalBayar <= 0) {
            $batalLog = LogHitungAkuntansi::where('jenis', 'pembayaran_iklan')
                ->whereDate('tanggal_transaksi', $cleanDate)
                ->where('status', 'batal_dibuka')
                ->exists();

            if ($batalLog) {
                DB::transaction(function () use ($cleanDate, $userId) {
                    LogHitungAkuntansi::where('jenis', 'pembayaran_iklan')
                        ->whereDate('tanggal_transaksi', $cleanDate)
                        ->where('status', 'batal_dibuka')
                        ->update([
                            'status'       => 'sukses',
                            'total_faktur' => 0,
                            'total_nominal'=> 0,
                            'user_id'      => $userId ?? (auth()->id() ?? 1),
                            'catatan'      => "Penarikan ulang pasca Buka Kas selesai (nihil penerimaan aktif tanggal {$cleanDate})",
                        ]);

                    $allRefs = KasMasuk::where(fn ($q) => $q->where('kode_bagian', '01')->orWhere('tipe_transaksi', 'iklan'))
                        ->where(fn ($q) => $q->whereDate('tgl_transaksi', $cleanDate)->orWhereDate('tanggal_terima', $cleanDate))
                        ->pluck('no_faktur_ref')
                        ->filter()
                        ->unique()
                        ->all();

                    foreach ($allRefs as $noFak) {
                        $this->syncFakturFromLatestSource($noFak, true);
                    }
                });

                return [
                    'success' => true,
                    'message' => "Revisi Buka Kas tanggal {$cleanDate} disahkan selesai (0 pembayaran aktif) dan faktur terkait dirilis kembali ke daftar piutang.",
                    'jurnal'  => null,
                ];
            }

            return [
                'success' => false,
                'message' => "Tidak ada penerimaan kas pelunasan iklan pada tanggal {$cleanDate} untuk diproses.",
                'jurnal'  => null,
            ];
        }

        $operatorId = $userId ?? (auth()->id() ?? 1);
        $operatorLabel = $isAuto ? 'Sistem Otomatis (Pasca Tutup Kas)' : 'Staf Akuntansi';

        $jurnalResult = DB::transaction(function () use ($cleanDate, $daftarBayar, $operatorId, $operatorLabel) {
            $lockedDaftar = KasMasuk::whereIn('id', $daftarBayar->pluck('id'))
                ->where(function ($q) {
                    $q->where('is_pulled_accounting', false)
                      ->orWhereNull('is_pulled_accounting');
                })
                ->lockForUpdate()
                ->with('transaksiKoran')
                ->get();

            $lockedTotalBayar = (float) $lockedDaftar->sum('jumlah_dibayar');
            if ($lockedDaftar->isEmpty() || $lockedTotalBayar <= 0) {
                return null;
            }

            $gabBayarIklan = JurnalUmum::deriveKodeGab('kasir', 'auto', "KAS-IKL/{$cleanDate}", '01');
            $akunUangMuka = $this->getMappedAccount('uang_muka_iklan');
            $akunPiutang = $this->getMappedAccount('piutang_iklan');
            $akunPpnKeluaran = $this->getMappedAccount('ppn_keluaran');
            $akunPph23 = $this->getMappedAccount('piutang_pph23');
            $payFakturRefs = $lockedDaftar->pluck('no_faktur_ref')->filter()->unique()->values()->all();
            $payFakturByNo = !empty($payFakturRefs)
                ? Faktur::with('customer')->whereIn('no_faktur', $payFakturRefs)->get()->keyBy('no_faktur')
                : collect();

            $createdJurnals = [];

            foreach ($lockedDaftar as $km) {
                $gross = (float) ($km->jumlah_dibayar ?? 0);
                if ($gross <= 0) {
                    continue;
                }

                $ppnRow = (float) ($km->potongan_ppn ?? 0);
                $pphRow = (float) ($km->potongan_pph23 ?? 0);
                $pajakTotalRow = (float) ($km->potongan_pajak ?? 0);
                $ppnWapuRow = 0.0;
                $pph23Row = 0.0;

                if (($ppnRow + $pphRow) > 0) {
                    $taxRow = min($gross, $ppnRow + $pphRow);
                    $ppnWapuRow = min($taxRow, $ppnRow);
                    $pph23Row = max(0.0, $taxRow - $ppnWapuRow);
                } else {
                    $taxRow = min($gross, $pajakTotalRow);
                    $pph23Row = $taxRow;
                }

                $netRow = max(0.0, $gross - $taxRow);
                $noBuktiKm = (string) ($km->no_bkm ?: ($km->no_kuitansi ?: "KI-01-{$km->id}"));
                $tglTrxKm = $km->tgl_transaksi
                    ? $km->tgl_transaksi->toDateString()
                    : ($km->tanggal_terima ? $km->tanggal_terima->toDateString() : $cleanDate);
                $ketBarisKm = trim((string) ($km->no_faktur_ref ?: ($km->keterangan ?: ($km->terima_dari ?: 'BY IKL'))));
                $partnerKm = trim((string) ($km->terima_dari ?: $km->nama_pembayar)) ?: null;
                $fakCustomer = $km->no_faktur_ref ? ($payFakturByNo->get($km->no_faktur_ref)?->customer ?? null) : null;

                // 1 Bukti Pembayaran Iklan (KI-01) = 1 Jurnal Umum
                $noJurnalKm = JurnalUmum::generateNomorJurnal($cleanDate, $gabBayarIklan);
                $noUrutKm = JurnalUmum::extractNoUrutFromNoJurnal($noJurnalKm);
                $jurnal = JurnalUmum::create([
                    'no_jurnal'       => $noJurnalKm,
                    'no_urut_jurnal'  => $noUrutKm,
                    'tanggal'         => $cleanDate,
                    'tanggal_entry'   => now()->toDateString(),
                    'tipe'            => 'auto',
                    'sumber'          => 'kasir',
                    'kode_jurnal_gab' => 'BY_I',
                    'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab('BY_I'),
                    'referensi'       => $noBuktiKm,
                    'source_type'     => KasMasuk::class,
                    'source_id'       => $km->id,
                    'keterangan'      => JurnalUmum::formatKeteranganStandar('BY_I', ['tanggal' => $tglTrxKm]) . ($partnerKm ? " - {$partnerKm}" : ''),
                    'total_debet'     => $gross,
                    'total_kredit'    => $gross,
                    'is_balanced'     => true,
                    'status'          => 'posted',
                    'user_id'         => $operatorId,
                    'approved_by'     => $operatorId,
                    'approved_at'     => now(),
                ]);
                $createdJurnals[] = $jurnal;

                $urutan = 1;
                $createPayDetail = function (
                    string $kode,
                    string $nama,
                    float $debet,
                    float $kredit,
                    string $bidangFallback,
                    string $nomorBukti,
                    string $tglTrx,
                    string $ketBaris,
                    int $kasMasukId,
                    ?string $partnerNama = null
                ) use ($jurnal, $noUrutKm, &$urutan): void {
                    $akunRef = AkunPerkiraan::where('kode_perkiraan', $kode)->first();
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunRef?->id,
                        'kode_bidang'       => $akunRef?->kode_bidang ?? $bidangFallback,
                        'kode_perkiraan'    => $kode,
                        'nomor_bukti'       => $nomorBukti,
                        'tanggal_transaksi' => $tglTrx,
                        'nama_perkiraan'    => $nama,
                        'partner_nama'      => $partnerNama,
                        'debet'             => $debet,
                        'kredit'            => $kredit,
                        'keterangan_baris'  => $ketBaris,
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutKm,
                        'kode_gab_baris'    => 'BY_I',
                        'source_type'       => KasMasuk::class,
                        'source_id'         => $kasMasukId,
                    ]);
                };

                if ($netRow > 0) {
                    $acc = $this->resolveCashOrBankAccount($km);
                    $createPayDetail($acc['kode'], $acc['nama'], $netRow, 0, '01', $noBuktiKm, $tglTrxKm, $ketBarisKm, $km->id, $partnerKm);
                }

                if ($ppnWapuRow > 0) {
                    $createPayDetail($akunPpnKeluaran['kode'], $akunPpnKeluaran['nama'] . ' (Dipungut WAPU)', $ppnWapuRow, 0, '01', $noBuktiKm, $tglTrxKm, $ketBarisKm, $km->id, $partnerKm);
                }

                if ($pph23Row > 0) {
                    $createPayDetail($akunPph23['kode'], $akunPph23['nama'], $pph23Row, 0, '01', $noBuktiKm, $tglTrxKm, $ketBarisKm, $km->id, $partnerKm);
                }

                if ($this->isPrepaidIklanBeforeRevenueRecognized($km)) {
                    $akunUmKm = $this->resolveAccountByCodeOrFallback($fakCustomer?->kode_coa_uang_muka, $akunUangMuka);
                    $km->kode_perkiraan = $akunUmKm['kode'];
                    $km->nama_perkiraan = $akunUmKm['nama'];
                    $createPayDetail($akunUmKm['kode'], $akunUmKm['nama'], 0, $gross, '01', $noBuktiKm, $tglTrxKm, $ketBarisKm, $km->id, $partnerKm);
                } else {
                    $akunPiutangKm = $this->resolveAccountByCodeOrFallback($fakCustomer?->kode_coa_piutang, $akunPiutang);
                    $km->kode_perkiraan = $akunPiutangKm['kode'];
                    $km->nama_perkiraan = $akunPiutangKm['nama'];
                    $createPayDetail($akunPiutangKm['kode'], $akunPiutangKm['nama'], 0, $gross, '01', $noBuktiKm, $tglTrxKm, $ketBarisKm, $km->id, $partnerKm);
                }
            }

            // Flagging KasMasuk & sinkronisasi Faktur terbaru (termasuk BSK Inkaso yang ditunda sampai tarik Akuntansi)
            foreach ($lockedDaftar as $km) {
                $km->update([
                    'kode_perkiraan'        => $km->kode_perkiraan,
                    'nama_perkiraan'        => $km->nama_perkiraan,
                    'is_pulled_accounting'  => true,
                    'status_tarik_akunting' => true,
                ]);

                $noFakturRef = $km->no_faktur_ref ?: $km->transaksiKoran?->nofakturkoran;
                $setoranBsk = SetoranInkasoLapangan::where('kas_masuk_id', $km->id)->first();

                if (!empty($noFakturRef)) {
                    $fMaster = Faktur::lockForUpdate()->where('no_faktur', $noFakturRef)->first();
                    if (!$fMaster) {
                        $this->syncFakturFromLatestSource($noFakturRef, false);
                        $fMaster = Faktur::lockForUpdate()->where('no_faktur', $noFakturRef)->first();
                    }

                    if ($fMaster) {
                        $kwitansiCandidates = array_values(array_filter([
                            $km->no_kuitansi,
                            $km->no_kuitansi_sementara,
                            $setoranBsk ? 'BSK-' . $setoranBsk->no_bsk : null,
                            'KM-' . $km->id,
                        ]));
                        $alreadyApplied = !empty($kwitansiCandidates)
                            && PembayaranFaktur::whereIn('no_kwitansi', $kwitansiCandidates)->exists();
                        $nominalSetor = (float) ($km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);

                        if (!$alreadyApplied && $nominalSetor > 0) {
                            $primaryKwitansi = $km->no_kuitansi
                                ?: ($setoranBsk ? 'BSK-' . $setoranBsk->no_bsk : 'KM-' . $km->id);

                            PembayaranFaktur::firstOrCreate(
                                ['no_kwitansi' => $primaryKwitansi],
                                [
                                    'faktur_id'           => $fMaster->id,
                                    'penugasan_inkaso_id' => $setoranBsk?->penugasan_id,
                                    'tanggal_bayar'       => $km->tgl_transaksi ?? $km->tanggal_terima ?? Carbon::parse($cleanDate),
                                    'nominal_bayar'       => $nominalSetor,
                                    'metode_bayar'        => ($setoranBsk ? $setoranBsk->metode_bayar === 'transfer' : in_array($km->metode_bayar, ['transfer', 'qris'])) ? 'transfer' : 'tunai',
                                    'tipe_bayar'          => $setoranBsk ? 'cicilan_inkaso' : ($km->is_cicilan ? 'cicilan_kasir' : 'lunas_kasir'),
                                    'diterima_oleh'       => $km->kasir_id ?? $km->user_id ?? $operatorId,
                                    'catatan'             => $setoranBsk
                                        ? "Setoran Inkaso ({$setoranBsk->no_bsk}) - {$setoranBsk->keterangan_angsuran}"
                                        : ($km->keterangan ?: "Pelunasan Kasir Iklan ({$primaryKwitansi})"),
                                ]
                            );

                            $terbayarBaru = (float) $fMaster->total_terbayar + $nominalSetor;
                            $sisaBaru = max(0, (float) $fMaster->total_tagihan - $terbayarBaru);
                            $fMaster->update([
                                'total_terbayar'      => $terbayarBaru,
                                'sisa_piutang'        => $sisaBaru,
                                'status'              => $sisaBaru <= 0 ? 'lunas' : ($terbayarBaru > 0 ? 'cicilan' : 'belum_bayar'),
                                'status_bayar'        => $sisaBaru <= 0 ? 'lunas' : 'sebagian',
                                'is_pulled_akuntansi' => true,
                                'pulled_at'           => Carbon::now(),
                            ]);

                            FakturSyncService::syncPaymentBackToSource($fMaster->fresh());

                            if ($setoranBsk && $setoranBsk->penugasan_id) {
                                PenugasanInkaso::where('id', $setoranBsk->penugasan_id)->update([
                                    'status_tugas'    => $sisaBaru <= 0 ? 'selesai' : 'berjalan',
                                    'hasil_kunjungan' => $sisaBaru <= 0 ? 'lunas' : 'cicilan',
                                ]);
                            }
                        }
                    }

                    $this->syncFakturFromLatestSource($noFakturRef, true);
                }
            }

            $jurnalNos = collect($createdJurnals)->pluck('no_jurnal')->all();
            $noJurnalSummary = count($jurnalNos) > 1
                ? $jurnalNos[0] . ' s/d ' . end($jurnalNos)
                : ($jurnalNos[0] ?? '-');

            LogHitungAkuntansi::create([
                'jenis'             => 'pembayaran_iklan',
                'tanggal_transaksi' => $cleanDate,
                'total_faktur'      => $lockedDaftar->count(),
                'total_nominal'     => $lockedTotalBayar,
                'status'            => 'sukses',
                'nomor_jurnal'      => substr($noJurnalSummary, 0, 50),
                'user_id'           => $operatorId,
                'catatan'           => "Penarikan kwitansi pelunasan kasir {$lockedDaftar->count()} transaksi ({$operatorLabel}). No Jurnal: {$noJurnalSummary}",
            ]);

            AuditLogAkuntansi::catat(
                'HITUNG_PEMBAYARAN',
                'IKLAN',
                "Hitung pembayaran iklan tanggal {$cleanDate} sebesar Rp " . number_format($lockedTotalBayar, 0, ',', '.') . " (" . count($jurnalNos) . " jurnal: {$noJurnalSummary}) oleh {$operatorLabel}"
            );

            return $createdJurnals[0] ?? null;
        });

        if (!$jurnalResult) {
            return [
                'success' => false,
                'message' => "Pembayaran tanggal {$cleanDate} sudah pernah dihitung.",
                'jurnal'  => null,
            ];
        }

        return [
            'success' => true,
            'message' => "Pembayaran tanggal {$cleanDate} berhasil dihitung dan diposting ke GL.",
            'jurnal'  => $jurnalResult,
        ];
    }

    /**
     * Tarik Data Pembayaran Sirkulasi dari Kasir (Staging sebelum Hitung & Posting GL).
     * Wajib menunggu Kasir melakukan Tutup Kas (tidak ada shift open/aktif).
     */
    public function tarikPembayaranSirkulasi(string $tanggal, ?int $userId = null): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $periodeKey = Carbon::parse($cleanDate)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Penarikan data kas sirkulasi ditolak.",
            ];
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->whereIn('tujuan_divisi', ['kasir', 'sirkulasi'])
                ->exists();
            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Transaksi kasir/sirkulasi tanggal {$cleanDate} sedang dalam status Buka Kunci (OPEN). Selesaikan koreksi & Tutup Kas ulang terlebih dahulu.",
                ];
            }
        }

        $hasOpenShift = ShiftKasir::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_shift', $cleanDate)
                  ->orWhereDate('tgl_shift', $cleanDate);
            })
            ->whereIn('status', ['open', 'aktif'])
            ->exists();

        if ($hasOpenShift) {
            return [
                'success' => false,
                'message' => "Kasir tanggal {$cleanDate} belum Tutup Kas. Data kas sirkulasi baru bisa ditarik setelah Tutup Kas.",
            ];
        }

        $daftarSetoran = $this->kasMasukAktif()
            ->where(function ($q) {
                $q->where('is_pulled_accounting', false)
                  ->orWhereNull('is_pulled_accounting');
            })
            ->where(function ($q) {
                $q->where('kode_bagian', '02')
                  ->orWhere('tipe_transaksi', 'sirkulasi');
            })
            ->where(function ($q) use ($cleanDate) {
                $q->whereDate('tgl_transaksi', $cleanDate)
                  ->orWhereDate('tanggal_terima', $cleanDate);
            })
            ->get()
            ->filter(fn ($km) => (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0) > 0)
            ->values();

        if ($daftarSetoran->isEmpty()) {
            $sudahAda = $this->kasMasukAktif()
                ->where('is_pulled_accounting', true)
                ->where(fn ($q) => $q->where('kode_bagian', '02')->orWhere('tipe_transaksi', 'sirkulasi'))
                ->where(fn ($q) => $q->whereDate('tgl_transaksi', $cleanDate)->orWhereDate('tanggal_terima', $cleanDate))
                ->exists();

            return [
                'success' => false,
                'message' => $sudahAda
                    ? "Semua setoran kas sirkulasi tanggal {$cleanDate} sudah ditarik & diposting."
                    : "Belum ada setoran kas sirkulasi pada tanggal {$cleanDate} untuk ditarik.",
            ];
        }

        $totalNominal = (float) $daftarSetoran->sum(fn ($km) => (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0));
        $operatorId = $userId ?? (auth()->id() ?? 1);

        KasMasuk::whereIn('id', $daftarSetoran->pluck('id'))
            ->update(['status_tarik_akunting' => true]);

        LogHitungAkuntansi::updateOrCreate(
            ['jenis' => 'tarik_pembayaran_sirkulasi', 'tanggal_transaksi' => $cleanDate],
            [
                'bulan_periode' => (int) Carbon::parse($cleanDate)->month,
                'tahun_periode' => (int) Carbon::parse($cleanDate)->year,
                'total_faktur'  => $daftarSetoran->count(),
                'total_nominal' => $totalNominal,
                'status'        => 'sukses',
                'user_id'       => $operatorId,
                'catatan'       => "Tarik data kas sirkulasi ({$daftarSetoran->count()} bukti).",
            ]
        );

        AuditLogAkuntansi::catat(
            'TARIK_DATA',
            'KAS_SIRKULASI',
            "Tarik data kas sirkulasi tanggal {$cleanDate} ({$daftarSetoran->count()} bukti, Rp " . number_format($totalNominal, 0, ',', '.') . ")."
        );

        return [
            'success' => true,
            'message' => "Berhasil menarik {$daftarSetoran->count()} bukti kas sirkulasi tanggal {$cleanDate}. Silakan lanjutkan Hitung & Posting GL.",
        ];
    }

    /**
     * Penarikan & Pembentukan Jurnal Penerimaan Setoran Sirkulasi dari Kasir (Hybrid Enterprise).
     */
    public function prosesHitungPembayaranSirkulasi(string $tanggal, ?int $userId = null, bool $isAuto = false): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $periodeKey = Carbon::parse($cleanDate)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Penarikan setoran sirkulasi ditolak.",
                'jurnal'  => null,
            ];
        }

        $daftarSetoran = $this->kasMasukAktif()
            ->where(function ($q) {
                $q->where('is_pulled_accounting', false)
                  ->orWhereNull('is_pulled_accounting');
            })
            ->where(function ($q) {
                $q->where('kode_bagian', '02')
                  ->orWhere('tipe_transaksi', 'sirkulasi');
            })
            ->where(function ($q) use ($cleanDate) {
                $q->whereDate('tgl_transaksi', $cleanDate)
                  ->orWhereDate('tanggal_terima', $cleanDate);
            })
            ->get()
            ->filter(fn ($km) => (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0) > 0)
            ->values();

        if (LogHitungAkuntansi::sudahDihitung('pembayaran_sirkulasi', $cleanDate) && $daftarSetoran->isEmpty()) {
            return [
                'success' => false,
                'message' => "Pembayaran sirkulasi tanggal {$cleanDate} sudah pernah dihitung.",
                'jurnal'  => null,
            ];
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->whereIn('tujuan_divisi', ['kasir', 'sirkulasi'])
                ->exists();
            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Transaksi kasir/sirkulasi tanggal {$cleanDate} sedang dalam status Buka Data (OPEN). Selesaikan koreksi & Tutup Kas ulang terlebih dahulu.",
                    'jurnal'  => null,
                ];
            }
        }

        $hasOpenShift = ShiftKasir::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_shift', $cleanDate)
                  ->orWhereDate('tgl_shift', $cleanDate);
            })
            ->whereIn('status', ['open', 'aktif'])
            ->exists();

        if ($hasOpenShift) {
            return [
                'success' => false,
                'message' => "Shift Kasir untuk tanggal {$cleanDate} masih AKTIF (belum ditutup). Sesuai standar operasional, penarikan setoran sirkulasi HANYA dapat dilakukan setelah kasir melakukan Tutup Kasir (Closing Shift).",
                'jurnal'  => null,
            ];
        }

        if (!$isAuto) {
            $sudahTarikKas = LogHitungAkuntansi::where('jenis', 'tarik_pembayaran_sirkulasi')
                ->whereDate('tanggal_transaksi', $cleanDate)
                ->where('status', 'sukses')
                ->exists();

            if (!$sudahTarikKas) {
                return [
                    'success' => false,
                    'message' => "Data kas sirkulasi tanggal {$cleanDate} belum ditarik. Klik Tarik Data terlebih dahulu.",
                    'jurnal'  => null,
                ];
            }
        }

        $totalSetoran = (float) $daftarSetoran->sum(fn ($km) => (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0));
        if ($totalSetoran <= 0) {
            $batalLog = LogHitungAkuntansi::where('jenis', 'pembayaran_sirkulasi')
                ->whereDate('tanggal_transaksi', $cleanDate)
                ->where('status', 'batal_dibuka')
                ->exists();

            if ($batalLog) {
                DB::transaction(function () use ($cleanDate, $userId) {
                    LogHitungAkuntansi::where('jenis', 'pembayaran_sirkulasi')
                        ->whereDate('tanggal_transaksi', $cleanDate)
                        ->where('status', 'batal_dibuka')
                        ->update([
                            'status'       => 'sukses',
                            'total_faktur' => 0,
                            'total_nominal'=> 0,
                            'user_id'      => $userId ?? (auth()->id() ?? 1),
                            'catatan'      => "Penarikan ulang setoran sirkulasi pasca Buka Kas selesai (nihil setoran aktif tanggal {$cleanDate})",
                        ]);

                    $kms = KasMasuk::where(fn ($q) => $q->where('kode_bagian', '02')->orWhere('tipe_transaksi', 'sirkulasi'))
                        ->where(fn ($q) => $q->whereDate('tgl_transaksi', $cleanDate)->orWhereDate('tanggal_terima', $cleanDate))
                        ->get();

                    foreach ($kms as $kmRow) {
                        $fNo = $kmRow->no_faktur_ref ?: $this->resolveSirkulasiFakturNoFromKas($kmRow);
                        if ($fNo) {
                            $this->syncFakturFromLatestSource($fNo, true);
                        }
                    }
                });

                return [
                    'success' => true,
                    'message' => "Revisi Buka Kas sirkulasi tanggal {$cleanDate} disahkan selesai (0 setoran aktif) dan faktur terkait dirilis kembali.",
                    'jurnal'  => null,
                ];
            }

            return [
                'success' => false,
                'message' => "Tidak ada setoran sirkulasi pada tanggal {$cleanDate} untuk diproses.",
                'jurnal'  => null,
            ];
        }

        $operatorId = $userId ?? (auth()->id() ?? 1);
        $operatorLabel = $isAuto ? 'Sistem Otomatis (Pasca Tutup Kas)' : 'Staf Akuntansi';

        $jurnalResult = DB::transaction(function () use ($cleanDate, $daftarSetoran, $operatorId, $operatorLabel) {
            $lockedSetoran = KasMasuk::whereIn('id', $daftarSetoran->pluck('id'))
                ->where(function ($q) {
                    $q->where('is_pulled_accounting', false)
                      ->orWhereNull('is_pulled_accounting');
                })
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            if ($lockedSetoran->isEmpty()) {
                return null;
            }

            $debitByAccount = [];
            $totalPajak = 0.0;
            $totalRetur = 0.0;
            $totalPiutangKredit = 0.0;

            foreach ($lockedSetoran as $km) {
                $grossCash = (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0);
                if ($grossCash <= 0) {
                    continue;
                }

                $taxRow = min($grossCash, max(0.0, (float) ($km->potongan_pajak ?? 0)));
                $returRow = max(0.0, (float) ($km->potongan_retur ?? 0));
                $netCash = max(0.0, $grossCash - $taxRow);

                if ($netCash > 0) {
                    $acc = $this->resolveCashOrBankAccount($km);
                    if (!isset($debitByAccount[$acc['kode']])) {
                        $debitByAccount[$acc['kode']] = ['nama' => $acc['nama'], 'nominal' => 0.0];
                    }
                    $debitByAccount[$acc['kode']]['nominal'] += $netCash;
                }

                $totalPajak += $taxRow;
                $totalRetur += $returRow;
                $totalPiutangKredit += ($grossCash + $returRow);
            }

            $lockedTotal = $totalPiutangKredit;
            if ($lockedTotal <= 0) {
                return null;
            }

            $refBase = "SETOR-SIRK-{$cleanDate}";
            $gabBayarSirk = JurnalUmum::deriveKodeGab('sirkulasi', 'auto', $refBase, '02');
            $akunPph23 = $this->getMappedAccount('piutang_pph23');
            $akunPphModel = AkunPerkiraan::where('kode_perkiraan', $akunPph23['kode'])->first();
            $akunRetur = $this->getMappedAccount('retur_sirkulasi');
            $akunReturModel = AkunPerkiraan::where('kode_perkiraan', $akunRetur['kode'])->first();
            $akunPiutangSirk = $this->getMappedAccount('piutang_sirkulasi');
            $agenCodes = $lockedSetoran->pluck('kode_agen_ref')->filter()->unique()->values()->all();
            $agenByKode = !empty($agenCodes)
                ? Agen::whereIn('kode_agen', $agenCodes)->get()->keyBy('kode_agen')
                : collect();

            $createdJurnalsSirk = [];

            foreach ($lockedSetoran as $km) {
                $grossCash = (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0);
                if ($grossCash <= 0) {
                    continue;
                }

                $taxRow = min($grossCash, max(0.0, (float) ($km->potongan_pajak ?? 0)));
                $returRow = max(0.0, (float) ($km->potongan_retur ?? 0));
                $netCash = max(0.0, $grossCash - $taxRow);
                $rowTotal = $grossCash + $returRow;

                $noBuktiKm = (string) ($km->no_bkm ?: ($km->no_kuitansi ?: "KI-02-{$km->id}"));
                $tglTrxKm = $km->tgl_transaksi
                    ? $km->tgl_transaksi->toDateString()
                    : ($km->tanggal_terima ? $km->tanggal_terima->toDateString() : $cleanDate);
                $periodeAsalYm = ($km->tahun_faktur_asal && $km->bulan_faktur_asal)
                    ? sprintf('%04d-%02d', (int) $km->tahun_faktur_asal, (int) $km->bulan_faktur_asal)
                    : substr($tglTrxKm, 0, 7);
                $isCicilanSirk = in_array(strtolower((string) $km->status_bayar), ['cicilan', 'sebagian'], true)
                    || strtolower((string) $km->status_pembayaran) === 'sebagian'
                    || (bool) $km->is_cicilan;
                $ketBarisKm = trim((string) ($km->keterangan ?: (($isCicilanSirk ? 'CICILAN PIUTANG SIRK ' : 'PELUNASAN PIUTANG SIRK ') . JurnalUmum::formatBulanTahunId($periodeAsalYm))));
                $partnerKmSirk = trim((string) ($km->terima_dari ?: $km->nama_pembayar)) ?: null;
                $agenModel = $km->kode_agen_ref ? $agenByKode->get($km->kode_agen_ref) : null;
                $akunCreditSirk = $this->resolveAccountByCodeOrFallback(
                    $agenModel?->kode_coa_piutang,
                    $akunPiutangSirk
                );
                $akunCreditSirkModel = AkunPerkiraan::where('kode_perkiraan', $akunCreditSirk['kode'])->first();

                // 1 Bukti Setoran Sirkulasi (KI-02) = 1 Jurnal Umum
                $noJurnalKm = JurnalUmum::generateNomorJurnal($cleanDate, $gabBayarSirk);
                $noUrutKm = JurnalUmum::extractNoUrutFromNoJurnal($noJurnalKm);
                $jurnal = JurnalUmum::create([
                    'no_jurnal'       => $noJurnalKm,
                    'no_urut_jurnal'  => $noUrutKm,
                    'tanggal'         => $cleanDate,
                    'tanggal_entry'   => now()->toDateString(),
                    'tipe'            => 'auto',
                    'sumber'          => 'sirkulasi',
                    'kode_jurnal_gab' => 'BY_S',
                    'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab('BY_S'),
                    'referensi'       => $noBuktiKm,
                    'source_type'     => KasMasuk::class,
                    'source_id'       => $km->id,
                    'keterangan'      => JurnalUmum::formatKeteranganStandar('BY_S', ['tanggal' => $tglTrxKm]) . ($partnerKmSirk ? " - {$partnerKmSirk}" : ''),
                    'total_debet'     => $rowTotal,
                    'total_kredit'    => $rowTotal,
                    'is_balanced'     => true,
                    'status'          => 'posted',
                    'user_id'         => $operatorId,
                    'approved_by'     => $operatorId,
                    'approved_at'     => now(),
                ]);
                $createdJurnalsSirk[] = $jurnal;

                $urutan = 1;

                if ($netCash > 0) {
                    $acc = $this->resolveCashOrBankAccount($km);
                    $akunModel = AkunPerkiraan::where('kode_perkiraan', $acc['kode'])->first();
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunModel?->id,
                        'kode_bidang'       => $akunModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $acc['kode'],
                        'nomor_bukti'       => $noBuktiKm,
                        'tanggal_transaksi' => $tglTrxKm,
                        'nama_perkiraan'    => $acc['nama'],
                        'partner_nama'      => $partnerKmSirk,
                        'debet'             => $netCash,
                        'kredit'            => 0,
                        'keterangan_baris'  => $ketBarisKm,
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutKm,
                        'kode_gab_baris'    => 'BY_S',
                        'source_type'       => KasMasuk::class,
                        'source_id'         => $km->id,
                    ]);
                }

                if ($taxRow > 0) {
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPphModel?->id,
                        'kode_bidang'       => $akunPphModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $akunPph23['kode'],
                        'nomor_bukti'       => $noBuktiKm,
                        'tanggal_transaksi' => $tglTrxKm,
                        'nama_perkiraan'    => $akunPph23['nama'] . ' (Potongan Pajak Sirkulasi)',
                        'partner_nama'      => $partnerKmSirk,
                        'debet'             => $taxRow,
                        'kredit'            => 0,
                        'keterangan_baris'  => $ketBarisKm,
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutKm,
                        'kode_gab_baris'    => 'BY_S',
                        'source_type'       => KasMasuk::class,
                        'source_id'         => $km->id,
                    ]);
                }

                if ($returRow > 0) {
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunReturModel?->id,
                        'kode_bidang'       => $akunReturModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $akunRetur['kode'],
                        'nomor_bukti'       => $noBuktiKm,
                        'tanggal_transaksi' => $tglTrxKm,
                        'nama_perkiraan'    => $akunRetur['nama'] . ' (Retur Kasir)',
                        'partner_nama'      => $partnerKmSirk,
                        'debet'             => $returRow,
                        'kredit'            => 0,
                        'keterangan_baris'  => $ketBarisKm,
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutKm,
                        'kode_gab_baris'    => 'BY_S',
                        'source_type'       => KasMasuk::class,
                        'source_id'         => $km->id,
                    ]);
                }

                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunCreditSirkModel?->id,
                    'kode_bidang'       => $akunCreditSirkModel?->kode_bidang ?? '02',
                    'kode_perkiraan'    => $akunCreditSirk['kode'],
                    'nomor_bukti'       => $noBuktiKm,
                    'tanggal_transaksi' => $tglTrxKm,
                    'nama_perkiraan'    => $akunCreditSirk['nama'],
                    'partner_nama'      => $partnerKmSirk,
                    'debet'             => 0,
                    'kredit'            => $rowTotal,
                    'keterangan_baris'  => $ketBarisKm,
                    'urutan'            => $urutan++,
                    'no_jurnal_baris'   => $noUrutKm,
                    'kode_gab_baris'    => 'BY_S',
                    'source_type'       => KasMasuk::class,
                    'source_id'         => $km->id,
                ]);
            }

            foreach ($lockedSetoran as $km) {
                $this->applyPulledSirkulasiPayment($km, $cleanDate);
            }

            $jurnalNosSirk = collect($createdJurnalsSirk)->pluck('no_jurnal')->all();
            $noJurnalSirkSummary = count($jurnalNosSirk) > 1
                ? $jurnalNosSirk[0] . ' s/d ' . end($jurnalNosSirk)
                : ($jurnalNosSirk[0] ?? '-');

            LogHitungAkuntansi::create([
                'jenis'             => 'pembayaran_sirkulasi',
                'tanggal_transaksi' => $cleanDate,
                'total_faktur'      => $lockedSetoran->count(),
                'total_nominal'     => $lockedTotal,
                'status'            => 'sukses',
                'nomor_jurnal'      => substr($noJurnalSirkSummary, 0, 50),
                'user_id'           => $operatorId,
                'catatan'           => "Penarikan setoran sirkulasi {$lockedSetoran->count()} transaksi ({$operatorLabel}). No Jurnal: {$noJurnalSirkSummary}",
            ]);

            AuditLogAkuntansi::catat(
                'HITUNG_PEMBAYARAN',
                'SIRKULASI',
                "Hitung pembayaran sirkulasi tanggal {$cleanDate} sebesar Rp " . number_format($lockedTotal, 0, ',', '.') . " (" . count($jurnalNosSirk) . " jurnal: {$noJurnalSirkSummary}) oleh {$operatorLabel}"
            );

            return $createdJurnalsSirk[0] ?? null;
        });

        if (!$jurnalResult) {
            return [
                'success' => false,
                'message' => "Pembayaran sirkulasi tanggal {$cleanDate} sudah pernah dihitung.",
                'jurnal'  => null,
            ];
        }

        return [
            'success' => true,
            'message' => "Setoran sirkulasi tanggal {$cleanDate} berhasil ditarik, saldo piutang agen diperbarui, dan diposting ke GL.",
            'jurnal'  => $jurnalResult,
        ];
    }

    /**
     * Terapkan pelunasan/cicilan kas masuk sirkulasi ke saldo piutang agen & faktur bulanan saat Akuntansi menarik data.
     */
    public function applyPulledSirkulasiPayment(KasMasuk $kasMasuk, string $fallbackTanggal): void
    {
        $kmLocked = KasMasuk::lockForUpdate()->find($kasMasuk->id);
        if (!$kmLocked || $kmLocked->is_pulled_accounting || $kmLocked->status_void) {
            return;
        }

        $nominalSetor = (float) ($kmLocked->jumlah_dibayar > 0 ? $kmLocked->jumlah_dibayar : $kmLocked->jumlah_diterima);
        $nilaiRetur = (float) ($kmLocked->potongan_retur ?? 0);
        $totalPengurang = $nominalSetor + $nilaiRetur;

        $agen = null;
        if ($kmLocked->ref_id && in_array((string) $kmLocked->ref_type, ['agen_sirkulasi', ''], true)) {
            $agen = Agen::lockForUpdate()->find($kmLocked->ref_id);
        }
        if (!$agen && !empty($kmLocked->kode_agen_ref)) {
            $agen = Agen::lockForUpdate()->where('kode_agen', $kmLocked->kode_agen_ref)->first();
        }

        $fakturBulanan = null;
        if (!empty($kmLocked->no_faktur_ref)) {
            $fakturBulanan = SirkulasiFakturBulanan::lockForUpdate()
                ->where('no_faktur', $kmLocked->no_faktur_ref)
                ->first();
        }
        if (!$fakturBulanan && $agen) {
            $periodeRef = ($kmLocked->tahun_faktur_asal && $kmLocked->bulan_faktur_asal)
                ? sprintf('%04d-%02d', (int) $kmLocked->tahun_faktur_asal, (int) $kmLocked->bulan_faktur_asal)
                : Carbon::parse($kmLocked->tgl_transaksi ?? $kmLocked->tanggal_terima ?? $fallbackTanggal)->format('Y-m');

            $fakturBulanan = SirkulasiFakturBulanan::lockForUpdate()
                ->where('periode_bulan', $periodeRef)
                ->where('agen_id', $agen->id)
                ->first();
        }
        if (!$agen && $fakturBulanan && $fakturBulanan->agen_id) {
            $agen = Agen::lockForUpdate()->find($fakturBulanan->agen_id);
        }

        if ($agen && $totalPengurang > 0) {
            $agen->saldo_piutang = max(0, (float) $agen->saldo_piutang - $totalPengurang);
            $agen->save();
        }

        $setoranBsk = SetoranInkasoLapangan::where('kas_masuk_id', $kmLocked->id)->first();
        $alreadyAppliedDesktop = !empty($kmLocked->no_kuitansi_sementara)
            && PembayaranFaktur::where('no_kwitansi', $kmLocked->no_kuitansi_sementara)->exists();
        $fMaster = null;

        if ($fakturBulanan) {
            if (!$alreadyAppliedDesktop) {
                $terbayarBaru = (float) $fakturBulanan->total_terbayar + $nominalSetor;
                $sisaFaktur = max(0, (float) $fakturBulanan->total_tagihan_bersih - $terbayarBaru);

                $fakturBulanan->update([
                    'total_terbayar'    => $terbayarBaru,
                    'sisa_piutang'      => $sisaFaktur,
                    'status_pembayaran' => $sisaFaktur <= 0 ? 'lunas' : 'sebagian',
                    'tanggal_lunas'     => $sisaFaktur <= 0 ? ($fakturBulanan->tanggal_lunas ?? Carbon::now()) : null,
                ]);
            }

            $fMaster = Faktur::lockForUpdate()->where('no_faktur', $fakturBulanan->no_faktur)->first();
            if ($fMaster) {
                if (!$alreadyAppliedDesktop) {
                    $terbayarMaster = (float) $fMaster->total_terbayar + $nominalSetor;
                    $sisaMaster = max(0, (float) $fMaster->total_tagihan - $terbayarMaster);
                    $fMaster->update([
                        'total_terbayar'      => $terbayarMaster,
                        'sisa_piutang'        => $sisaMaster,
                        'status'              => $sisaMaster <= 0 ? 'lunas' : ($terbayarMaster > 0 ? 'cicilan' : 'belum_bayar'),
                        'status_bayar'        => $sisaMaster <= 0 ? 'lunas' : 'sebagian',
                        'is_pulled_akuntansi' => true,
                        'pulled_at'           => Carbon::now(),
                    ]);
                } else {
                    $fMaster->update([
                        'is_pulled_akuntansi' => true,
                        'pulled_at'           => Carbon::now(),
                    ]);
                }
            }
        } elseif (!empty($kmLocked->no_faktur_ref)) {
            $fMaster = Faktur::lockForUpdate()->where('no_faktur', $kmLocked->no_faktur_ref)->first();
            if ($fMaster) {
                if (!$alreadyAppliedDesktop) {
                    $terbayarMaster = (float) $fMaster->total_terbayar + $nominalSetor;
                    $sisaMaster = max(0, (float) $fMaster->total_tagihan - $terbayarMaster);
                    $fMaster->update([
                        'total_terbayar'      => $terbayarMaster,
                        'sisa_piutang'        => $sisaMaster,
                        'status'              => $sisaMaster <= 0 ? 'lunas' : ($terbayarMaster > 0 ? 'cicilan' : 'belum_bayar'),
                        'status_bayar'        => $sisaMaster <= 0 ? 'lunas' : 'sebagian',
                        'is_pulled_akuntansi' => true,
                        'pulled_at'           => Carbon::now(),
                    ]);
                } else {
                    $fMaster->update([
                        'is_pulled_akuntansi' => true,
                        'pulled_at'           => Carbon::now(),
                    ]);
                }
            }
        }

        if ($fMaster && !empty($kmLocked->no_kuitansi) && $nominalSetor > 0 && !$alreadyAppliedDesktop) {
            PembayaranFaktur::firstOrCreate(
                ['no_kwitansi' => $kmLocked->no_kuitansi],
                [
                    'faktur_id'           => $fMaster->id,
                    'penugasan_inkaso_id' => $setoranBsk?->penugasan_id,
                    'tanggal_bayar'       => $kmLocked->tgl_transaksi ?? $kmLocked->tanggal_terima ?? Carbon::parse($fallbackTanggal),
                    'nominal_bayar'       => $nominalSetor,
                    'metode_bayar'        => $kmLocked->metode_bayar === 'transfer' ? 'transfer' : 'tunai',
                    'tipe_bayar'          => $setoranBsk ? 'cicilan_inkaso' : 'cicilan_kasir',
                    'diterima_oleh'       => $kmLocked->kasir_id ?? $kmLocked->user_id,
                    'catatan'             => $setoranBsk
                        ? "Setoran Inkaso ({$setoranBsk->no_bsk}) - {$setoranBsk->keterangan_angsuran}"
                        : ($kmLocked->keterangan ?: 'Setoran Koran Agen via Kasir'),
                ]
            );
        }

        if ($setoranBsk && $setoranBsk->penugasan_id && $fMaster) {
            $sisaFinal = (float) $fMaster->sisa_piutang;
            PenugasanInkaso::where('id', $setoranBsk->penugasan_id)->update([
                'status_tugas'    => $sisaFinal <= 0 ? 'selesai' : 'berjalan',
                'hasil_kunjungan' => $sisaFinal <= 0 ? 'lunas' : 'cicilan',
            ]);
        }

        $kmLocked->update([
            'is_pulled_accounting'  => true,
            'status_tarik_akunting' => true,
            'sisa_piutang'          => $fakturBulanan
                ? (float) $fakturBulanan->sisa_piutang
                : ($agen ? (float) $agen->saldo_piutang : (float) $kmLocked->sisa_piutang),
        ]);
    }

    /**
     * Rollback dampak penarikan setoran sirkulasi yang pernah diterapkan ke Agen, SirkulasiFakturBulanan, dan Faktur saat Buka Kas/Unpull.
     */
    protected function rollbackPulledSirkulasiPayment(KasMasuk $kasMasuk, string $fallbackTanggal): void
    {
        $nominalSetor = (float) ($kasMasuk->jumlah_dibayar > 0 ? $kasMasuk->jumlah_dibayar : $kasMasuk->jumlah_diterima);
        $nilaiRetur = (float) ($kasMasuk->potongan_retur ?? 0);
        $totalPengurang = $nominalSetor + $nilaiRetur;

        $agen = null;
        if ($kasMasuk->ref_id && in_array((string) $kasMasuk->ref_type, ['agen_sirkulasi', ''], true)) {
            $agen = Agen::lockForUpdate()->find($kasMasuk->ref_id);
        }
        if (!$agen && !empty($kasMasuk->kode_agen_ref)) {
            $agen = Agen::lockForUpdate()->where('kode_agen', $kasMasuk->kode_agen_ref)->first();
        }

        $fakturBulanan = null;
        if (!empty($kasMasuk->no_faktur_ref)) {
            $fakturBulanan = SirkulasiFakturBulanan::lockForUpdate()
                ->where('no_faktur', $kasMasuk->no_faktur_ref)
                ->first();
        }
        if (!$fakturBulanan && $agen) {
            $periodeRef = ($kasMasuk->tahun_faktur_asal && $kasMasuk->bulan_faktur_asal)
                ? sprintf('%04d-%02d', (int) $kasMasuk->tahun_faktur_asal, (int) $kasMasuk->bulan_faktur_asal)
                : Carbon::parse($kasMasuk->tgl_transaksi ?? $kasMasuk->tanggal_terima ?? $fallbackTanggal)->format('Y-m');

            $fakturBulanan = SirkulasiFakturBulanan::lockForUpdate()
                ->where('periode_bulan', $periodeRef)
                ->where('agen_id', $agen->id)
                ->first();
        }
        if (!$agen && $fakturBulanan && $fakturBulanan->agen_id) {
            $agen = Agen::lockForUpdate()->find($fakturBulanan->agen_id);
        }

        if ($agen && $totalPengurang > 0) {
            $agen->saldo_piutang = (float) $agen->saldo_piutang + $totalPengurang;
            $agen->save();
        }

        if (!empty($kasMasuk->no_kuitansi)) {
            PembayaranFaktur::where('no_kwitansi', $kasMasuk->no_kuitansi)->delete();
        }

        $setoranBsk = SetoranInkasoLapangan::where('kas_masuk_id', $kasMasuk->id)->first();
        $fMaster = null;

        if ($fakturBulanan && $nominalSetor > 0) {
            $terbayarBaru = max(0, (float) $fakturBulanan->total_terbayar - $nominalSetor);
            $sisaFaktur = max(0, (float) $fakturBulanan->total_tagihan_bersih - $terbayarBaru);

            $fakturBulanan->update([
                'total_terbayar'    => $terbayarBaru,
                'sisa_piutang'      => $sisaFaktur,
                'status_pembayaran' => $sisaFaktur <= 0 ? 'lunas' : ($terbayarBaru > 0 ? 'sebagian' : 'belum_lunas'),
                'tanggal_lunas'     => $sisaFaktur <= 0 ? $fakturBulanan->tanggal_lunas : null,
            ]);

            $fMaster = Faktur::lockForUpdate()->where('no_faktur', $fakturBulanan->no_faktur)->first();
            if ($fMaster) {
                $terbayarMaster = max(0, (float) $fMaster->total_terbayar - $nominalSetor);
                $sisaMaster = max(0, (float) $fMaster->total_tagihan - $terbayarMaster);
                $fMaster->update([
                    'total_terbayar'      => $terbayarMaster,
                    'sisa_piutang'        => $sisaMaster,
                    'status'              => $sisaMaster <= 0 ? 'lunas' : ($terbayarMaster > 0 ? 'cicilan' : 'belum_bayar'),
                    'status_bayar'        => $sisaMaster <= 0 ? 'lunas' : ($terbayarMaster > 0 ? 'sebagian' : 'belum_bayar'),
                    'is_pulled_akuntansi' => false,
                    'pulled_at'           => null,
                ]);
            }
        } elseif (!empty($kasMasuk->no_faktur_ref) && $nominalSetor > 0) {
            $fMaster = Faktur::lockForUpdate()->where('no_faktur', $kasMasuk->no_faktur_ref)->first();
            if ($fMaster) {
                $terbayarMaster = max(0, (float) $fMaster->total_terbayar - $nominalSetor);
                $sisaMaster = max(0, (float) $fMaster->total_tagihan - $terbayarMaster);
                $fMaster->update([
                    'total_terbayar'      => $terbayarMaster,
                    'sisa_piutang'        => $sisaMaster,
                    'status'              => $sisaMaster <= 0 ? 'lunas' : ($terbayarMaster > 0 ? 'cicilan' : 'belum_bayar'),
                    'status_bayar'        => $sisaMaster <= 0 ? 'lunas' : ($terbayarMaster > 0 ? 'sebagian' : 'belum_bayar'),
                    'is_pulled_akuntansi' => false,
                    'pulled_at'           => null,
                ]);
            }
        }

        if ($setoranBsk && $setoranBsk->penugasan_id && $fMaster && (float) $fMaster->sisa_piutang > 0) {
            PenugasanInkaso::where('id', $setoranBsk->penugasan_id)->update([
                'status_tugas'    => 'berjalan',
                'hasil_kunjungan' => (float) $fMaster->total_terbayar > 0 ? 'cicilan' : null,
            ]);
        }
    }

    /**
     * Penarikan & Pembentukan Jurnal Mutasi Kas/Bank Lainnya dari Kasir:
     * - KO-09: Setor Kas Tunai ke Bank (Dr Bank BCA/BJB, Cr Kas Operasional)
     * - KI-09: Tarik Tunai Cek/LKK dari Bank (Dr Kas Operasional, Cr Bank) & Transfer Klien Langsung (Dr Bank, Cr Pendapatan Lainnya)
     * - KI-14: Koran Sisa & Tunai Lain-lain (Dr Kas/Bank, Cr Pendapatan Koran Sisa/Lainnya)
     */
    public function prosesHitungMutasiKasBankLainnya(string $tanggal, ?int $userId = null, bool $isAuto = false): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $periodeKey = Carbon::parse($cleanDate)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Penarikan mutasi kas/bank ditolak.",
                'jurnal'  => null,
            ];
        }

        $this->ensureAccountMappingsSeeded();

        $daftarKmLain = $this->kasMasukAktif()
            ->whereIn('kode_bagian', ['09', '14'])
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->where(function ($q) use ($cleanDate) {
                $q->whereDate('tgl_transaksi', $cleanDate)
                  ->orWhereDate('tanggal_terima', $cleanDate);
            })
            ->get()
            ->filter(fn ($km) => (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0) > 0)
            ->values();

        $daftarSetorBank = KasKeluar::where(fn ($q) => $q->where('status_void', false)->orWhereNull('status_void'))
            ->where('kategori_beban', 'setor_bank')
            ->where('metode_bayar', 'kas_fisik')
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->whereDate('tanggal_keluar', $cleanDate)
            ->get()
            ->filter(fn ($kk) => (float) ($kk->nominal_keluar ?: $kk->jumlah_keluar ?: 0) > 0)
            ->values();

        if ($daftarKmLain->isEmpty() && $daftarSetorBank->isEmpty()) {
            return [
                'success' => false,
                'message' => "Tidak ada mutasi kas/bank lain (KO-09/KI-09/KI-14) yang belum ditarik pada tanggal {$cleanDate}.",
                'jurnal'  => null,
            ];
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->where('tujuan_divisi', 'kasir')
                ->exists();
            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Transaksi kasir tanggal {$cleanDate} sedang dalam status Buka Data (OPEN).",
                    'jurnal'  => null,
                ];
            }
        }

        $hasOpenShift = ShiftKasir::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_shift', $cleanDate)
                  ->orWhereDate('tgl_shift', $cleanDate);
            })
            ->whereIn('status', ['open', 'aktif'])
            ->exists();

        if ($hasOpenShift) {
            return [
                'success' => false,
                'message' => "Shift Kasir untuk tanggal {$cleanDate} masih AKTIF (belum ditutup). Tutup Kasir terlebih dahulu sebelum menarik mutasi kas/bank.",
                'jurnal'  => null,
            ];
        }

        $operatorId = $userId ?? (auth()->id() ?? 1);
        $operatorLabel = $isAuto ? 'Sistem Otomatis (Pasca Tutup Kas)' : 'Staf Akuntansi';

        $jurnalResult = DB::transaction(function () use ($cleanDate, $daftarKmLain, $daftarSetorBank, $operatorId, $operatorLabel) {
            $lockedKm = $daftarKmLain->isNotEmpty()
                ? KasMasuk::whereIn('id', $daftarKmLain->pluck('id'))
                    ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
                    ->lockForUpdate()->get()
                : collect();

            $lockedSetor = $daftarSetorBank->isNotEmpty()
                ? KasKeluar::whereIn('id', $daftarSetorBank->pluck('id'))
                    ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
                    ->lockForUpdate()->get()
                : collect();

            if ($lockedKm->isEmpty() && $lockedSetor->isEmpty()) {
                return null;
            }

            $akunKas = $this->getMappedAccount('kas_operasional');
            $akunBca = $this->getMappedAccount('bank_bca');
            $akunBjb = $this->getMappedAccount('bank_bjb');
            $akunLain = $this->getMappedAccount('pendapatan_lainnya');

            $lines = [];
            $totalDebet = 0.0;

            // 1. KO-09: Setor Kas Tunai ke Bank -> Dr Bank (BCA/BJB), Cr Kas Operasional
            foreach ($lockedSetor as $kk) {
                $nom = (float) ($kk->nominal_keluar ?: $kk->jumlah_keluar ?: 0);
                if ($nom <= 0) {
                    continue;
                }
                $bankText = trim((string) ($kk->diberikan_kepada ?? '') . ' ' . ($kk->keterangan ?? ''));
                $akunBank = $this->resolveBankAccountByText($bankText, 'bank_bca');

                $tglKk = $kk->tgl_transaksi
                    ? $kk->tgl_transaksi->toDateString()
                    : ($kk->tanggal_keluar ? $kk->tanggal_keluar->toDateString() : $cleanDate);
                $noBuktiKk = (string) ($kk->no_bkk ?: "KO-09-{$kk->id}");
                $partnerKk = trim((string) ($kk->diberikan_kepada ?: $kk->nama_penerima)) ?: null;

                $lines[] = [
                    'kode_perkiraan'    => $akunBank['kode'],
                    'nama_perkiraan'    => $akunBank['nama'],
                    'partner_nama'      => $partnerKk,
                    'kode_bidang'       => '09',
                    'nomor_bukti'       => $noBuktiKk,
                    'tanggal_transaksi' => $tglKk,
                    'kode_gab_baris'    => 'TR_B',
                    'source_type'       => KasKeluar::class,
                    'source_id'         => $kk->id,
                    'debet'             => $nom,
                    'kredit'            => 0,
                    'keterangan_baris'  => trim((string) ($kk->keterangan ?: "KO-09 {$noBuktiKk}")),
                ];
                $lines[] = [
                    'kode_perkiraan'    => $akunKas['kode'],
                    'nama_perkiraan'    => $akunKas['nama'],
                    'partner_nama'      => $partnerKk,
                    'kode_bidang'       => '09',
                    'nomor_bukti'       => $noBuktiKk,
                    'tanggal_transaksi' => $tglKk,
                    'kode_gab_baris'    => 'TR_B',
                    'source_type'       => KasKeluar::class,
                    'source_id'         => $kk->id,
                    'debet'             => 0,
                    'kredit'            => $nom,
                    'keterangan_baris'  => trim((string) ($kk->keterangan ?: "Setoran Tunai Kasir ({$noBuktiKk})")),
                ];
                $totalDebet += $nom;
            }

            // 2. KI-09 (Tarik Tunai LKK / Transfer Klien) & KI-14 (Koran Sisa / Tunai Lain-lain)
            foreach ($lockedKm as $km) {
                $nom = (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0);
                if ($nom <= 0) {
                    continue;
                }
                $bankStr = strtolower((string) ($km->bank_tujuan ?? '') . ' ' . ($km->keterangan ?? ''));
                $tglKm = $km->tgl_transaksi
                    ? $km->tgl_transaksi->toDateString()
                    : ($km->tanggal_terima ? $km->tanggal_terima->toDateString() : $cleanDate);
                $noBuktiKm = (string) ($km->no_bkm ?: ($km->no_kuitansi ?: "KI-{$km->kode_bagian}-{$km->id}"));
                $partnerKmTrx = trim((string) ($km->terima_dari ?: $km->nama_pembayar)) ?: null;

                if ((string) $km->kode_bagian === '09') {
                    $akunBank = $this->resolveBankAccountByText(trim((string) ($km->bank_tujuan ?? '') . ' ' . ($km->keterangan ?? '')), 'bank_bca');
                    $isTransferKlien = strtolower((string) $km->metode_bayar) === 'transfer';

                    if ($isTransferKlien) {
                        // Transfer langsung klien ke rekening bank: Dr Bank / Cr Akun Lawan (hindari Dr=Cr rekening yang sama)
                        $creditKode = $km->kode_perkiraan;
                        $creditNama = $km->nama_perkiraan;
                        if (empty($creditKode) || $creditKode === $akunBank['kode'] || str_starts_with((string) $creditKode, '1.00.01')) {
                            $creditKode = $akunLain['kode'];
                            $creditNama = $akunLain['nama'];
                        }
                        $lines[] = [
                            'kode_perkiraan'    => $akunBank['kode'],
                            'nama_perkiraan'    => $akunBank['nama'],
                            'partner_nama'      => $partnerKmTrx,
                            'kode_bidang'       => '09',
                            'nomor_bukti'       => $noBuktiKm,
                            'tanggal_transaksi' => $tglKm,
                            'kode_gab_baris'    => 'TR_B',
                            'source_type'       => KasMasuk::class,
                            'source_id'         => $km->id,
                            'debet'             => $nom,
                            'kredit'            => 0,
                            'keterangan_baris'  => trim((string) ($km->keterangan ?: "Transfer Langsung {$km->terima_dari}")),
                        ];
                        $lines[] = [
                            'kode_perkiraan'    => $creditKode,
                            'nama_perkiraan'    => $creditNama ?: $akunLain['nama'],
                            'partner_nama'      => $partnerKmTrx,
                            'kode_bidang'       => '09',
                            'nomor_bukti'       => $noBuktiKm,
                            'tanggal_transaksi' => $tglKm,
                            'kode_gab_baris'    => 'TR_B',
                            'source_type'       => KasMasuk::class,
                            'source_id'         => $km->id,
                            'debet'             => 0,
                            'kredit'            => $nom,
                            'keterangan_baris'  => trim((string) ($km->keterangan ?: "KI-09 {$noBuktiKm}")),
                        ];

                        // Tandai KO Penyeimbang Transfer Klien terkait sebagai sudah diproses agar tidak menggantung
                        KasKeluar::where('kategori_beban', 'setor_bank')
                            ->where('metode_bayar', 'transfer')
                            ->whereDate('tanggal_keluar', $cleanDate)
                            ->when(!empty($km->no_referensi_transfer), fn ($q) => $q->where('no_bp_ref', $km->no_referensi_transfer))
                            ->update([
                                'is_pulled_accounting'  => true,
                                'status_tarik_akunting' => true,
                            ]);
                    } else {
                        // Tarik Tunai Cek/Giro Bank (LKK) ke Laci Kasir: Dr Kas Tunai / Cr Bank
                        $ketTarik = trim((string) ($km->keterangan ?: "PENARIKAN CEK/LKK ({$noBuktiKm})"));
                        $lines[] = [
                            'kode_perkiraan'    => $akunKas['kode'],
                            'nama_perkiraan'    => $akunKas['nama'],
                            'partner_nama'      => $partnerKmTrx,
                            'kode_bidang'       => '09',
                            'nomor_bukti'       => $noBuktiKm,
                            'tanggal_transaksi' => $tglKm,
                            'kode_gab_baris'    => 'TR_B',
                            'source_type'       => KasMasuk::class,
                            'source_id'         => $km->id,
                            'debet'             => $nom,
                            'kredit'            => 0,
                            'keterangan_baris'  => $ketTarik,
                        ];
                        $lines[] = [
                            'kode_perkiraan'    => $akunBank['kode'],
                            'nama_perkiraan'    => $akunBank['nama'],
                            'partner_nama'      => $partnerKmTrx,
                            'kode_bidang'       => '09',
                            'nomor_bukti'       => $noBuktiKm,
                            'tanggal_transaksi' => $tglKm,
                            'kode_gab_baris'    => 'TR_B',
                            'source_type'       => KasMasuk::class,
                            'source_id'         => $km->id,
                            'debet'             => 0,
                            'kredit'            => $nom,
                            'keterangan_baris'  => $ketTarik,
                        ];
                    }
                } else {
                    // KI-14: Koran Sisa Cetak & Penerimaan Tunai Lain-lain
                    $akunDebet = $this->resolveCashOrBankAccount($km);
                    $creditKode = $km->kode_perkiraan ?: $akunLain['kode'];
                    $akunKreditModel = AkunPerkiraan::where('kode_perkiraan', $creditKode)->first();
                    if (!$akunKreditModel) {
                        $creditKode = $akunLain['kode'];
                        $creditNama = $akunLain['nama'];
                    } else {
                        $creditNama = $akunKreditModel->nama_perkiraan;
                    }

                    $ketLain = trim((string) ($km->keterangan ?: ($km->terima_dari ?: "Penerimaan Lain-lain ({$noBuktiKm})")));
                    $lines[] = [
                        'kode_perkiraan'    => $akunDebet['kode'],
                        'nama_perkiraan'    => $akunDebet['nama'],
                        'partner_nama'      => $partnerKmTrx,
                        'kode_bidang'       => '14',
                        'nomor_bukti'       => $noBuktiKm,
                        'tanggal_transaksi' => $tglKm,
                        'kode_gab_baris'    => 'TR_L',
                        'source_type'       => KasMasuk::class,
                        'source_id'         => $km->id,
                        'debet'             => $nom,
                        'kredit'            => 0,
                        'keterangan_baris'  => $ketLain,
                    ];
                    $lines[] = [
                        'kode_perkiraan'    => $creditKode,
                        'nama_perkiraan'    => $creditNama,
                        'partner_nama'      => $partnerKmTrx,
                        'kode_bidang'       => '14',
                        'nomor_bukti'       => $noBuktiKm,
                        'tanggal_transaksi' => $tglKm,
                        'kode_gab_baris'    => 'TR_L',
                        'source_type'       => KasMasuk::class,
                        'source_id'         => $km->id,
                        'debet'             => 0,
                        'kredit'            => $nom,
                        'keterangan_baris'  => $ketLain,
                    ];
                }

                $totalDebet += $nom;
            }

            if (empty($lines) || $totalDebet <= 0) {
                return null;
            }

            $hasBankTransfer = $lockedSetor->isNotEmpty() || $lockedKm->where('kode_bagian', '09')->isNotEmpty();
            $gabMutasi = $hasBankTransfer ? 'TR_B' : 'TR_L';

            $pairSeqMutasi = 1;
            $prevMutasiKey = null;
            foreach ($lines as &$lineRef) {
                $keyMut = ($lineRef['source_type'] ?? '') . ':' . ($lineRef['source_id'] ?? '') . ':' . ($lineRef['nomor_bukti'] ?? '');
                if ($prevMutasiKey !== null && $keyMut !== $prevMutasiKey) {
                    $pairSeqMutasi++;
                }
                $lineRef['no_jurnal_baris'] = $pairSeqMutasi;
                $prevMutasiKey = $keyMut;
            }
            unset($lineRef);

            $jurnal = $this->postJurnalUmum([
                'tanggal'         => $cleanDate,
                'tanggal_entry'   => now()->toDateString(),
                'tipe'            => 'auto',
                'sumber'          => 'kasir',
                'kode_jurnal_gab' => $gabMutasi,
                'referensi'       => "MUTASI-KASBANK/{$cleanDate}",
                'keterangan'      => JurnalUmum::formatKeteranganStandar($gabMutasi, ['tanggal' => $cleanDate]),
                'status'          => 'posted',
                'user_id'         => $operatorId,
                'approved_by'     => $operatorId,
                'approved_at'     => now(),
            ], $lines, true);

            foreach ($lockedSetor as $kk) {
                $kk->update(['is_pulled_accounting' => true, 'status_tarik_akunting' => true]);
            }
            foreach ($lockedKm as $km) {
                $km->update(['is_pulled_accounting' => true, 'status_tarik_akunting' => true]);
            }

            LogHitungAkuntansi::create([
                'jenis'             => 'mutasi_kas_bank',
                'tanggal_transaksi' => $cleanDate,
                'total_faktur'      => $lockedSetor->count() + $lockedKm->count(),
                'total_nominal'     => $totalDebet,
                'status'            => 'sukses',
                'nomor_jurnal'      => $jurnal->no_jurnal,
                'user_id'           => $operatorId,
                'catatan'           => "Penarikan KO-09/KI-09/KI-14 ({$operatorLabel}). No Jurnal: {$jurnal->no_jurnal}",
            ]);

            AuditLogAkuntansi::catat(
                'HITUNG_MUTASI_KASBANK',
                'GL',
                "Posting mutasi kas/bank (KO-09/KI-09/KI-14) tanggal {$cleanDate} sebesar Rp " . number_format($totalDebet, 0, ',', '.') . " (Jurnal: {$jurnal->no_jurnal})"
            );

            return $jurnal;
        });

        if (!$jurnalResult) {
            return [
                'success' => false,
                'message' => "Mutasi kas/bank (KO-09/KI-09/KI-14) tanggal {$cleanDate} sudah ditarik atau bernilai Rp 0.",
                'jurnal'  => null,
            ];
        }

        return [
            'success' => true,
            'message' => "Mutasi kas/bank (KO-09/KI-09/KI-14) tanggal {$cleanDate} berhasil diposting ke GL ({$jurnalResult->no_jurnal}).",
            'jurnal'  => $jurnalResult,
        ];
    }

    /**
     * Agregasi realisasi beban aktual GL (JurnalUmumDetail status posted, kepala 5/6/8) per bidang & COA untuk periode YYYY-MM.
     *
     * @return array{by_bidang: array<string, float>, by_bidang_coa: array<string, array<string, float>>, by_coa: array<string, float>, total: float}
     */
    public function getGlExpenseActualByBidangAndCoa(string $periode): array
    {
        $byBidang = [];
        $byBidangCoa = [];
        $byCoa = [];
        $total = 0.0;

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) || !Schema::hasTable('jurnal_umum_detail')) {
            return compact('byBidang', 'byBidangCoa', 'byCoa', 'total');
        }

        $startDate = Carbon::parse($periode . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();

        $rows = JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted')
                  ->where(function ($r) {
                      $r->whereNull('referensi')
                        ->orWhere(fn ($x) => $x->where('referensi', 'not like', 'CLOSE-%')->where('referensi', 'not like', 'REV-CLOSE-%'));
                  })
                  ->whereDate('tanggal', '>=', $startDate)
                  ->whereDate('tanggal', '<=', $endDate);
            })
            ->where(function ($q) {
                $q->where('kode_perkiraan', 'like', '5.%')
                  ->orWhere('kode_perkiraan', 'like', '6.%')
                  ->orWhere('kode_perkiraan', 'like', '8.%');
            })
            ->selectRaw("COALESCE(kode_bidang, '') as kode_bidang, kode_perkiraan, COALESCE(SUM(debet - kredit), 0) as neto")
            ->groupBy(DB::raw("COALESCE(kode_bidang, '')"), 'kode_perkiraan')
            ->get();

        foreach ($rows as $r) {
            $neto = (float) $r->neto;
            $bid = trim((string) $r->kode_bidang) ?: '00';
            $kode = trim((string) $r->kode_perkiraan);
            $byBidang[$bid] = ($byBidang[$bid] ?? 0.0) + $neto;
            $byBidangCoa[$bid][$kode] = ($byBidangCoa[$bid][$kode] ?? 0.0) + $neto;
            $byCoa[$kode] = ($byCoa[$kode] ?? 0.0) + $neto;
            $total += $neto;
        }

        return [
            'by_bidang'     => $byBidang,
            'by_bidang_coa' => $byBidangCoa,
            'by_coa'        => $byCoa,
            'total'         => $total,
        ];
    }

    /**
     * Susun riwayat angsuran / cicilan per nomor faktur (mendukung multi-termin 1x, 2x, 3x+)
     * untuk ditampilkan secara seragam di modul Faktur dan Accounting.
     */
    public function buildFakturInstallmentMap(array $noFakturs): array
    {
        $cleanNos = array_values(array_unique(array_filter(array_map(
            fn ($v) => trim((string) $v),
            $noFakturs
        ))));

        if (empty($cleanNos)) {
            return [];
        }

        $kasMasuksByFaktur = $this->kasMasukAktif()
            ->with('kasir')
            ->whereIn('no_faktur_ref', $cleanNos)
            ->orderBy('id')
            ->get()
            ->groupBy('no_faktur_ref');

        $pembayaranByFaktur = PembayaranFaktur::with(['faktur', 'penerima'])
            ->whereHas('faktur', fn ($q) => $q->whereIn('no_faktur', $cleanNos))
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($p) => $p->faktur?->no_faktur ?? '');

        $pendingBskByFaktur = SetoranInkasoLapangan::with(['faktur', 'petugas'])
            ->where('status_approval', 'pending')
            ->whereHas('faktur', fn ($q) => $q->whereIn('no_faktur', $cleanNos))
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($s) => $s->faktur?->no_faktur ?? '');

        $map = [];
        foreach ($cleanNos as $noFaktur) {
            $kms = $kasMasuksByFaktur->get($noFaktur, collect());
            $pfs = $pembayaranByFaktur->get($noFaktur, collect());
            $bsks = $pendingBskByFaktur->get($noFaktur, collect());

            $knownKwitansi = $kms->map(fn ($km) => trim((string) ($km->no_kuitansi ?? $km->no_bkm ?? '')))
                ->filter()
                ->all();

            $rows = [];
            foreach ($pfs as $pf) {
                $kw = trim((string) $pf->no_kwitansi);
                if ($kw !== '' && in_array($kw, $knownKwitansi, true)) {
                    continue;
                }
                $nom = (float) $pf->nominal_bayar;
                $rows[] = [
                    'kas_masuk_id' => null,
                    'no_bkm'       => $kw !== '' ? $kw : ('PF-' . $pf->id),
                    'no_bsk'       => '-',
                    'tanggal'      => $pf->tanggal_bayar ? Carbon::parse($pf->tanggal_bayar)->format('d/m/Y') : '-',
                    'nominal'      => $nom,
                    'nominal_rp'   => 'Rp ' . number_format($nom, 0, ',', '.'),
                    'metode'       => strtoupper((string) ($pf->metode_bayar ?? 'tunai')),
                    'kolektor'     => '-',
                    'kasir'        => $pf->penerima->name ?? 'Kasir / Keuangan',
                    'pulled'       => true,
                    'closed'       => true,
                    'status_label' => 'Sudah Ditarik Akuntansi',
                    'keterangan'   => $pf->catatan ?: 'Pembayaran Faktur Resmi',
                ];
            }

            foreach ($kms as $km) {
                $nom = (float) ($km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
                $tgl = $km->tanggal_terima ?? $km->tgl_transaksi ?? $km->created_at;
                $pulled = (bool) $km->is_pulled_accounting;
                $closed = (bool) $km->is_closed;

                $statusLabel = $pulled
                    ? 'Sudah Ditarik Akuntansi'
                    : ($closed ? 'Kasir Tutup (Siap Tarik Akuntansi)' : 'Menunggu Tutup Kasir & Tarik Akuntansi');

                $rows[] = [
                    'kas_masuk_id' => $km->id,
                    'no_bkm'       => $km->no_kuitansi ?: ($km->no_bkm ?: ('BKM-' . $km->id)),
                    'no_bsk'       => $km->no_kuitansi_sementara ?: '-',
                    'tanggal'      => $tgl ? Carbon::parse($tgl)->format('d/m/Y') : '-',
                    'nominal'      => $nom,
                    'nominal_rp'   => 'Rp ' . number_format($nom, 0, ',', '.'),
                    'metode'       => strtoupper((string) ($km->metode_bayar ?? 'tunai')),
                    'kolektor'     => $km->penagih_inkaso ?: '-',
                    'kasir'        => $km->kasir->name ?? 'Kasir',
                    'pulled'       => $pulled,
                    'closed'       => $closed,
                    'status_label' => $statusLabel,
                    'keterangan'   => $km->keterangan ?: '-',
                ];
            }

            $items = array_values(array_map(function ($row, $idx) {
                $row['pembayaran_ke'] = $idx + 1;
                return $row;
            }, $rows, array_keys($rows)));

            $pendingBskItems = $bsks->map(function ($s) {
                $nom = (float) $s->nominal_titipan;
                return [
                    'no_bsk'     => $s->no_bsk,
                    'tanggal'    => $s->waktu_terima_lapangan ? $s->waktu_terima_lapangan->format('d/m/Y H:i') : '-',
                    'nominal'    => $nom,
                    'nominal_rp' => 'Rp ' . number_format($nom, 0, ',', '.'),
                    'metode'     => strtoupper((string) ($s->metode_bayar ?? 'tunai')),
                    'kolektor'   => $s->petugas->name ?? 'Petugas Inkaso',
                    'keterangan' => $s->keterangan_angsuran ?: '-',
                    'scanned'    => $s->scanned_at !== null,
                ];
            })->values()->all();

            $pulledItems = array_filter($items, fn ($i) => $i['pulled']);
            $unpulledItems = array_filter($items, fn ($i) => !$i['pulled']);

            $map[$noFaktur] = [
                'no_faktur'           => $noFaktur,
                'total_count'         => count($items),
                'pulled_count'        => count($pulledItems),
                'unpulled_count'      => count($unpulledItems),
                'pulled_nominal'      => array_sum(array_column($pulledItems, 'nominal')),
                'unpulled_nominal'    => array_sum(array_column($unpulledItems, 'nominal')),
                'pending_bsk_count'   => count($pendingBskItems),
                'pending_bsk_nominal' => array_sum(array_column($pendingBskItems, 'nominal')),
                'items'               => $items,
                'pending_bsk_items'   => $pendingBskItems,
                'by_kas_masuk_id'     => collect($items)->whereNotNull('kas_masuk_id')->keyBy('kas_masuk_id')->all(),
            ];
        }

        return $map;
    }
}
