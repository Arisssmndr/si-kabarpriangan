<?php

namespace Tests\Feature;

use App\Models\Agen;
use App\Models\AkunPerkiraan;
use App\Models\AsetTetap;
use App\Models\BuktiPengeluaran;
use App\Models\Customer;
use App\Models\DpKasbon;
use App\Models\Faktur;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\KasTransaksi;
use App\Models\KoreksiPiutang;
use App\Models\PengajuanAnggaran;
use App\Models\PeriodeAkuntansi;
use App\Models\ShiftKasir;
use App\Models\SistemConfig;
use App\Models\TransaksiKoran;
use App\Models\User;
use App\Models\VendorTagihan;
use App\Services\AccountingService;
use App\Services\AnggaranPengajuanService;
use Carbon\Carbon;
use Database\Seeders\AkunPerkiraanSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingEnterpriseCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected User $accountingUser;
    protected User $kasirUser;
    protected User $fakturUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->seed(AkunPerkiraanSeeder::class);

        $this->accountingUser = User::where('role', 'accounting')->firstOrFail();
        $this->kasirUser = User::where('role', 'kasir')->firstOrFail();
        $this->fakturUser = User::where('role', 'faktur')->first() ?? $this->accountingUser;
    }

    public function test_ko09_ki09_ki14_mutasi_kas_bank_post_to_gl_and_unpull_cleanly(): void
    {
        $tgl = Carbon::today()->subDays(30)->toDateString();

        // KO-09: Setor kas tunai ke Bank BCA Rp 1.000.000
        $ko09 = KasKeluar::create([
            'no_bkk'                => 'KO-TEST-0901',
            'jenis_dokumen'         => 'BKK',
            'tanggal_keluar'        => $tgl,
            'tgl_transaksi'         => $tgl,
            'kode_bagian'           => '09',
            'kode_perkiraan'        => '1.02.01.01.01',
            'nama_perkiraan'        => 'Setoran Kas Tunai ke Bank',
            'diberikan_kepada'      => 'Bank BCA Giro',
            'kategori_beban'        => 'setor_bank',
            'kategori'              => 'umum',
            'jumlah_keluar'         => 1000000,
            'nominal_keluar'        => 1000000,
            'metode_bayar'          => 'kas_fisik',
            'is_tax_offset'         => false,
            'is_closed'             => true,
            'is_pulled_accounting'  => false,
            'kasir_id'              => $this->kasirUser->id,
            'user_id'               => $this->kasirUser->id,
        ]);

        // KI-09: Tarik tunai LKK Bank BJB Rp 500.000
        $ki09 = KasMasuk::create([
            'no_kuitansi'           => 'KI-09-TEST-01',
            'no_bkm'                => 'KI-09-TEST-01',
            'jenis_dokumen'         => 'BKM',
            'tanggal_terima'        => $tgl,
            'tgl_transaksi'         => $tgl,
            'kode_bagian'           => '09',
            'kode_perkiraan'        => '1.00.01.01.01.00',
            'nama_perkiraan'        => 'Tarik Tunai LKK BJB',
            'terima_dari'           => 'Bank BJB Cabang Tasikmalaya',
            'nama_pembayar'         => 'Bank BJB',
            'tipe_transaksi'        => 'bank',
            'metode_bayar'          => 'tunai',
            'bank_tujuan'           => 'Bank BJB',
            'jumlah_tagihan'        => 500000,
            'jumlah_diterima'       => 500000,
            'jumlah_dibayar'        => 500000,
            'status_bayar'          => 'lunas',
            'is_closed'             => true,
            'is_pulled_accounting'  => false,
            'kasir_user_id'         => $this->kasirUser->id,
        ]);

        // KI-14: Penjualan koran sisa Rp 150.000
        $ki14 = KasMasuk::create([
            'no_kuitansi'           => 'KI-14-TEST-01',
            'no_bkm'                => 'KI-14-TEST-01',
            'jenis_dokumen'         => 'BKM',
            'tanggal_terima'        => $tgl,
            'tgl_transaksi'         => $tgl,
            'kode_bagian'           => '14',
            'kode_perkiraan'        => '7.00.02.01.02',
            'nama_perkiraan'        => 'Penjualan Koran Sisa Cetak',
            'terima_dari'           => 'Pembeli Eceran',
            'nama_pembayar'         => 'Pembeli Eceran',
            'tipe_transaksi'        => 'tunai',
            'metode_bayar'          => 'tunai',
            'jumlah_tagihan'        => 150000,
            'jumlah_diterima'       => 150000,
            'jumlah_dibayar'        => 150000,
            'status_bayar'          => 'lunas',
            'is_closed'             => true,
            'is_pulled_accounting'  => false,
            'kasir_user_id'         => $this->kasirUser->id,
        ]);

        $res = $this->actingAs($this->accountingUser)->post(route('accounting.beban.mutasi-bank.pull'), [
            'tanggal' => $tgl,
        ]);
        $res->assertSessionHas('success');

        $this->assertTrue((bool) $ko09->fresh()->is_pulled_accounting);
        $this->assertTrue((bool) $ki09->fresh()->is_pulled_accounting);
        $this->assertTrue((bool) $ki14->fresh()->is_pulled_accounting);

        $jurnal = JurnalUmum::where('referensi', "MUTASI-KASBANK/{$tgl}")->firstOrFail();
        $this->assertEquals(1650000.0, (float) $jurnal->total_debet);
        $this->assertEquals(1650000.0, (float) $jurnal->total_kredit);

        // Uji unpull pembayaran kasir ikut membalik mutasi kas/bank
        $service = app(AccountingService::class);
        $unpull = $service->unpullPembayaranByDate($tgl, 'bank_lainnya', 'Uji Reopen');
        $this->assertEquals(1, $unpull['reversed_count']);
        $this->assertFalse((bool) $ko09->fresh()->is_pulled_accounting);
        $this->assertNotNull($jurnal->fresh()->reversed_by_jurnal_id);
    }

    public function test_pembayaran_iklan_loket_and_faktur_create_kas_masuk_for_gl(): void
    {
        $trx = TransaksiKoran::create([
            'nofakturkoran'               => 'FK-LOKET-001',
            'tanggal_transaksikoran'      => now()->toDateString(),
            'tanggal_muatkoran'           => now()->toDateString(),
            'nama_pemasangkoran'          => 'PT Loket Nusantara',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE Test',
            'totaltagihan_transaksikoran' => 1110000,
            'ppn_transaksikoran'          => 110000,
            'jumlahbayar_transaksikoran'  => 0,
            'piutang_transaksikoran'      => 1110000,
            'status_order'                => 'Menunggu_Bayar',
        ]);

        $iklanUser = User::where('role', 'iklan')->first() ?? User::factory()->create(['role' => 'iklan', 'status' => 'active']);
        $res = $this->actingAs($iklanUser)->post(route('pembayaran-iklan.store'), [
            'transaksi_id'   => $trx->id,
            'media_type'     => 'koran',
            'nominal_bayar'  => '500000',
            'potongan_pph23' => '0',
            'metode_bayar'   => 'Tunai_Kasir',
            'nama_penyetor'  => 'Budi Loket',
        ]);
        $res->assertRedirect();

        $km = KasMasuk::where('no_faktur_ref', 'FK-LOKET-001')->first();
        $this->assertNotNull($km);
        $this->assertEquals(500000.0, (float) $km->jumlah_dibayar);
        $this->assertFalse((bool) $km->is_pulled_accounting);

        // Uji pelunasan lewat modul Faktur / Kasir type=faktur tidak tertimpa saat Akuntansi menarik pembayaran
        $faktur = Faktur::where('no_faktur', 'FK-LOKET-001')->firstOrFail();
        $this->actingAs($this->fakturUser)->post(route('keuangan.faktur.bayar', $faktur->id), [
            'nominal_bayar' => 610000,
            'tanggal_bayar' => now()->toDateString(),
            'metode_bayar'  => 'tunai',
        ])->assertSessionHas('success');

        $faktur->refresh();
        $this->assertEquals(1110000.0, (float) $faktur->total_terbayar);
        $this->assertEquals(0.0, (float) $faktur->sisa_piutang);
        $this->assertEquals('lunas', $faktur->status);

        $service = app(AccountingService::class);
        $service->ensureAccountMappingsSeeded();
        $service->syncFakturFromLatestSource('FK-LOKET-001', true);

        $faktur->refresh();
        $this->assertEquals(1110000.0, (float) $faktur->total_terbayar);
        $this->assertEquals(0.0, (float) $faktur->sisa_piutang);
        $this->assertTrue((bool) $faktur->is_pulled_akuntansi);
    }

    public function test_hutang_vendor_ppn_masukan_and_bayar_syncs_kas_keluar_and_treasury(): void
    {
        $service = app(AccountingService::class);
        $service->ensureAccountMappingsSeeded();

        $tgl = now()->toDateString();
        $akunBeban = AkunPerkiraan::whereIn('kepala', [5, 6])->firstOrFail();

        $storeRes = $this->actingAs($this->accountingUser)->post(route('accounting.beban.hutang-vendor.store'), [
            'nama_vendor'          => 'PT PPN Masukan',
            'no_invoice_vendor'    => 'INV-PKP-001',
            'kategori_beban'       => 'Percetakan',
            'tanggal_tagihan'      => $tgl,
            'jatuh_tempo'          => now()->addDays(14)->toDateString(),
            'kode_perkiraan_beban' => $akunBeban->kode_perkiraan,
            'dpp'                  => 1000000,
            'ppn'                  => 110000,
            'pph23'                => 20000,
            'kreditkan_ppn'        => 1,
            'post_gl_now'          => 1,
        ]);
        $storeRes->assertSessionHas('success');

        $tagihan = VendorTagihan::where('nama_vendor', 'PT PPN Masukan')->firstOrFail();
        $this->assertEquals(1090000.0, (float) $tagihan->total_tagihan);

        $kodePpnMasukan = $service->getMappedAccount('ppn_masukan')['kode'];
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $tagihan->jurnal_akui_id,
            'kode_perkiraan' => $kodePpnMasukan,
            'debet'          => 110000,
        ]);
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $tagihan->jurnal_akui_id,
            'kode_perkiraan' => $akunBeban->kode_perkiraan,
            'debet'          => 1000000,
        ]);

        // Bayar AP dan pastikan KasKeluar & KasTransaksi terbuat serta tidak double-pull di kasKeluarBebanAktif
        $bayarRes = $this->actingAs($this->accountingUser)->post(route('accounting.beban.hutang-vendor.bayar', $tagihan->id), [
            'tanggal_bayar'           => $tgl,
            'nominal_bayar'           => 1090000,
            'kode_perkiraan_kas_bank' => $service->getMappedAccount('bank_bca')['kode'],
            'metode_bayar'            => 'transfer',
            'keterangan'              => 'Pelunasan PKP',
        ]);
        $bayarRes->assertSessionHas('success');

        $kkAp = KasKeluar::where('no_bp_ref', $tagihan->no_tagihan)->first();
        $this->assertNotNull($kkAp);
        $this->assertTrue((bool) $kkAp->is_pulled_accounting);
        $this->assertTrue(KasTransaksi::where('keterangan', 'like', "%{$tagihan->no_tagihan}%")->exists());
    }

    public function test_arus_kas_reconciles_100_percent_with_neraca_and_ekuitas_tie_out(): void
    {
        $service = app(AccountingService::class);
        $service->ensureAccountMappingsSeeded();

        $periode = now()->format('Y-m');
        $tgl = now()->toDateString();

        // Modal awal via Jurnal Memorial (Pendanaan) + Pendapatan Tunai + Setor Bank internal + Biaya Admin Bank
        $service->postJurnalUmum([
            'tanggal'    => $tgl,
            'referensi'  => 'MODAL-01',
            'keterangan' => 'Setoran Modal Disetor Tunai',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => $service->getMappedAccount('kas_operasional')['kode'], 'nama_perkiraan' => 'Kas', 'debet' => 5000000, 'kredit' => 0],
            ['kode_perkiraan' => $service->getMappedAccount('modal_disetor')['kode'], 'nama_perkiraan' => 'Modal', 'debet' => 0, 'kredit' => 5000000],
        ]);

        // Transfer internal Kas -> Bank BCA (tidak boleh mengubah total net arus kas akhir)
        $service->postJurnalUmum([
            'tanggal'    => $tgl,
            'referensi'  => 'KO09-INTERNAL',
            'keterangan' => 'Setor Bank Internal',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => $service->getMappedAccount('bank_bca')['kode'], 'nama_perkiraan' => 'BCA', 'debet' => 2000000, 'kredit' => 0],
            ['kode_perkiraan' => $service->getMappedAccount('kas_operasional')['kode'], 'nama_perkiraan' => 'Kas', 'debet' => 0, 'kredit' => 2000000],
        ]);

        // Penyesuaian Admin Bank Rp 25.000
        $service->postJurnalUmum([
            'tanggal'    => $tgl,
            'referensi'  => 'REKON-BCA-01',
            'keterangan' => 'Biaya Admin Bank BCA',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => $service->getMappedAccount('beban_admin_bank')['kode'], 'nama_perkiraan' => 'Adm Bank', 'debet' => 25000, 'kredit' => 0],
            ['kode_perkiraan' => $service->getMappedAccount('bank_bca')['kode'], 'nama_perkiraan' => 'BCA', 'debet' => 0, 'kredit' => 25000],
        ]);

        $neracaRes = $this->actingAs($this->accountingUser)->get(route('accounting.laporan.neraca', ['periode' => $periode]));
        $arusKasRes = $this->actingAs($this->accountingUser)->get(route('accounting.laporan.arus-kas', ['periode' => $periode]));
        $ekuitasRes = $this->actingAs($this->accountingUser)->get(route('accounting.laporan.ekuitas', ['periode' => $periode]));

        $neracaRes->assertStatus(200);
        $arusKasRes->assertStatus(200);
        $ekuitasRes->assertStatus(200);

        $kasNeraca = (float) $neracaRes->viewData('kasOperasional');
        $kasAkhirArusKas = (float) $arusKasRes->viewData('saldoAkhirKas');
        $this->assertEqualsWithDelta($kasNeraca, $kasAkhirArusKas, 0.01);
        $this->assertTrue((bool) $arusKasRes->viewData('isRekonsiliasiKlop'));
        $this->assertEquals(5000000.0, (float) $arusKasRes->viewData('arusKasPendanaan'));
        $this->assertEqualsWithDelta((float) $neracaRes->viewData('totalEkuitas'), (float) $ekuitasRes->viewData('modalAkhir'), 0.01);
    }

    public function test_year_end_closing_transfers_laba_tahun_berjalan_to_laba_ditahan(): void
    {
        $service = app(AccountingService::class);
        $service->ensureAccountMappingsSeeded();

        $year = Carbon::now()->year;
        $decPeriode = "{$year}-12";

        $service->postJurnalUmum([
            'tanggal'    => "{$year}-12-15",
            'referensi'  => 'REV-DEC-01',
            'keterangan' => 'Pendapatan Desember',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => $service->getMappedAccount('kas_operasional')['kode'], 'nama_perkiraan' => 'Kas', 'debet' => 3000000, 'kredit' => 0],
            ['kode_perkiraan' => $service->getMappedAccount('pendapatan_koran')['kode'], 'nama_perkiraan' => 'Pendapatan', 'debet' => 0, 'kredit' => 3000000],
        ], true);

        $resClose = $this->actingAs($this->accountingUser)->post(route('accounting.pengaturan.tutup-buku.proses'), [
            'periode_key'        => $decPeriode,
            'post_closing_entry' => 1,
            'tutup_tahun'        => 1,
        ]);
        $resClose->assertSessionHas('success');

        $this->assertDatabaseHas('jurnal_umum', ['referensi' => "CLOSE-{$decPeriode}"]);
        $this->assertDatabaseHas('jurnal_umum', ['referensi' => "CLOSE-YEAR-{$year}"]);

        // Reopen Desember harus membalik CLOSE-YYYY-12 dan CLOSE-YEAR-YYYY
        $resReopen = $this->actingAs($this->accountingUser)->post(route('accounting.pengaturan.tutup-buku.buka'), [
            'periode_key' => $decPeriode,
            'alasan'      => 'Koreksi akhir tahun audit',
        ]);
        $resReopen->assertSessionHas('success');

        $yearClose = JurnalUmum::where('referensi', "CLOSE-YEAR-{$year}")->firstOrFail();
        $this->assertNotNull($yearClose->reversed_by_jurnal_id);
    }

    public function test_aset_tetap_psak16_disposal_posts_derecognition_journal(): void
    {
        $service = app(AccountingService::class);
        $service->ensureAccountMappingsSeeded();

        $tgl = now()->toDateString();
        $this->actingAs($this->accountingUser)->post(route('accounting.beban.aset-tetap.store'), [
            'nama'              => 'Komputer Layout Editorial',
            'kategori'          => 'Peralatan Kantor',
            'tgl_perolehan'     => $tgl,
            'harga_beli'        => 12000000,
            'tarif_susut'       => 25,
            'posting_perolehan' => 1,
            'sumber_pembayaran' => 'bank_bca',
        ])->assertSessionHas('success');

        $aset = AsetTetap::where('nama', 'Komputer Layout Editorial')->firstOrFail();
        $this->assertNotNull($aset->jurnal_perolehan_id);

        $resDisp = $this->actingAs($this->accountingUser)->delete(route('accounting.beban.aset-tetap.destroy', $aset->kode), [
            'tgl_disposal'      => $tgl,
            'nilai_disposal'    => 8000000,
            'rekening_disposal' => 'bank_bca',
        ]);
        $resDisp->assertSessionHas('success');

        $fresh = $aset->fresh();
        $this->assertEquals('disposed', $fresh->status);
        $this->assertNotNull($fresh->jurnal_disposal_id);

        $jurnalDisp = JurnalUmum::findOrFail($fresh->jurnal_disposal_id);
        $this->assertEquals(12000000.0, (float) $jurnalDisp->total_debet);
        $this->assertEquals(12000000.0, (float) $jurnalDisp->total_kredit);
    }

    public function test_sirkulasi_faktur_bulanan_cn_sir_sync_agen_besar_and_beban_anggaran_filter(): void
    {
        SistemConfig::set('sirkulasi_harga_agen_besar', 2800, 'test');
        SistemConfig::set('sirkulasi_harga_langganan', 3000, 'test');
        SistemConfig::set('sirkulasi_harga_eceran', 3000, 'test');

        $agen = Agen::create([
            'kode_agen'     => 'AG-BSR-01',
            'nama_agen'     => 'Agen Besar Audit',
            'wilayah'       => 'Tasikmalaya',
            'kategori'      => '11',
            'jatah_default' => 100,
            'saldo_piutang' => 0,
            'status'        => 'aktif',
        ]);

        \App\Models\SirkulasiJatahHarian::create([
            'tanggal'    => now()->toDateString(),
            'agen_id'    => $agen->id,
            'langganan'  => 10,
            'konsinyasi' => 0,
            'pengenalan' => 0,
            'gratis'     => 0,
        ]);
        app(\App\Services\SirkulasiDataService::class)->executeTutupHarian(now()->toDateString(), 'Test Sirkulasi');

        // Terbitkan CN-SIR untuk agen ini
        $this->actingAs($this->accountingUser)->post(route('accounting.sirkulasi.koreksi.store'), [
            'agen_id'          => $agen->id,
            'tanggal'          => now()->toDateString(),
            'jumlah_eksemplar' => 5,
            'harga_eksemplar'  => 2800,
            'alasan'           => 'Kompensasi susulan CN-SIR',
        ])->assertSessionHas('success');

        $bulan = now()->format('Y-m');
        $resGen = $this->actingAs($this->accountingUser)->post(route('accounting.sirkulasi.faktur-bulanan.generate'), [
            'bulan' => $bulan,
        ]);
        $resGen->assertSessionHas('success');

        $faktur = \App\Models\SirkulasiFakturBulanan::where('periode_bulan', $bulan)->where('agen_id', $agen->id)->firstOrFail();
        $this->assertEquals(14000.0, (float) $faktur->total_potongan_retur);

        // Uji pencarian & filter divisi di Beban Anggaran tidak error SQL
        PengajuanAnggaran::create([
            'no_pengajuan'      => 'PA-TEST-001',
            'divisi'            => 'iklan',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 500000,
            'nominal_disetujui' => 500000,
            'status'            => 'approved',
            'keterangan'        => 'Biaya Promosi Iklan',
            'created_by'        => $this->accountingUser->id,
        ]);

        $resAng = $this->actingAs($this->accountingUser)->get(route('accounting.beban.anggaran', [
            'q'      => 'PA-TEST-001',
            'divisi' => 'iklan',
            'bulan'  => $bulan,
        ]));
        $resAng->assertStatus(200);
        $resAng->assertSee('PA-TEST-001');
    }

    public function test_anggaran_coa_uses_akun_perkiraan_and_period_lock_blocks_anggaran_mutations(): void
    {
        $anggaranUser = User::where('role', 'anggaran')->first()
            ?? User::factory()->create(['role' => 'anggaran', 'status' => 'active']);

        // 1. Tambah COA baru lewat /accounting/pengaturan/coa langsung muncul di BuktiPengeluaran::getCoaPerBidang('01') & tabelPerkiraan
        $this->actingAs($this->accountingUser)->post(route('accounting.pengaturan.coa.store'), [
            'kode_bidang'    => '01',
            'nama_bidang'    => 'BIDANG 01 IKLAN',
            'kode_perkiraan' => '6.00.01.99.01',
            'nama_perkiraan' => 'Beban Event Iklan Khusus',
        ])->assertSessionHas('success');

        $coas01 = BuktiPengeluaran::getCoaPerBidang('01');
        $this->assertTrue(collect($coas01)->contains(fn ($c) => $c['kode'] === '6.00.01.99.01' && $c['nama'] === 'Beban Event Iklan Khusus'));

        // Pastikan halaman tabelPerkiraan Anggaran membaca dari Master COA AkunPerkiraan
        $tabelRes = $this->actingAs($anggaranUser)->get(route('keuangan.anggaran.tabel.perkiraan', ['bidang' => '01', 'q' => '6.00.01.99.01']));
        $tabelRes->assertStatus(200);
        $tabelRes->assertSee('Beban Event Iklan Khusus');

        // 2. Kunci periode bulan ini -> mutasi RAB / Pengajuan / Tutup Anggaran harus ditolak
        $periode = now()->format('Y-m');
        PeriodeAkuntansi::updateOrCreate(
            ['periode_key' => $periode],
            [
                'tahun'                => (int) substr($periode, 0, 4),
                'bulan'                => (int) substr($periode, 5, 2),
                'status'               => 'terkunci',
                'ditutup_pada'         => now(),
                'ditutup_oleh_user_id' => $this->accountingUser->id,
            ]
        );

        $rabLocked = $this->actingAs($anggaranUser)->post(route('keuangan.anggaran.entry.rab.store'), [
            'periode'         => $periode,
            'kode_bagian'     => '01',
            'kode_perkiraan'  => '6.00.01.99.01',
            'plafon_anggaran' => 5000000,
        ]);
        $rabLocked->assertSessionHasErrors('periode');

        $tutupLocked = $this->actingAs($anggaranUser)->post(route('keuangan.anggaran.entry.tutup-anggaran.proses'), [
            'periode' => $periode,
        ]);
        $tutupLocked->assertSessionHas('error');
    }

    public function test_dp_kasbon_posts_uang_muka_and_lpj_reclassifies_to_beban_gl_and_cash_return(): void
    {
        $anggaranUser = User::where('role', 'anggaran')->first()
            ?? User::factory()->create(['role' => 'anggaran', 'status' => 'active']);
        $tgl = now()->toDateString();
        $akunBeban = AkunPerkiraan::where('kode_bidang', '06')->where('kepala', 6)->first()
            ?? AkunPerkiraan::whereIn('kepala', [5, 6])->firstOrFail();

        // 1. Daftarkan DP Kasbon Rp 1.000.000 -> catat KasKeluar + GL Dr Uang Muka / Cr Kas
        $this->actingAs($anggaranUser)->post(route('keuangan.anggaran.entry.dp-kasbon.store'), [
            'no_kasbon'       => 'KB-TEST-001',
            'tanggal_kasbon'  => $tgl,
            'divisi'          => 'redaksi',
            'penerima'        => 'Wartawan Lapangan',
            'nominal'         => 1000000,
            'keperluan'       => 'Liputan Luar Kota',
            'tgl_jatuh_tempo' => now()->addDays(5)->toDateString(),
        ])->assertSessionHas('success');

        $kasbon = DpKasbon::where('no_kasbon', 'KB-TEST-001')->firstOrFail();
        $this->assertNotNull($kasbon->kas_keluar_id);
        $this->assertNotNull($kasbon->jurnal_umum_id);

        $umKode = app(AccountingService::class)->getMappedAccount('uang_muka_kasbon')['kode'];
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $kasbon->jurnal_umum_id,
            'kode_perkiraan' => $umKode,
            'debet'          => 1000000,
        ]);

        // 2. Selesaikan / LPJ realisasi Rp 800.000 + sisa Rp 200.000 kembali ke Kas
        $this->actingAs($anggaranUser)->post(route('keuangan.anggaran.entry.dp-kasbon.selesai', $kasbon->id), [
            'tanggal_lpj'          => $tgl,
            'nominal_lpj'          => 800000,
            'kode_perkiraan_beban' => $akunBeban->kode_perkiraan,
        ])->assertSessionHas('success');

        $kasbon->refresh();
        $this->assertEquals('selesai', $kasbon->status);
        $this->assertEquals(800000.0, (float) $kasbon->nominal_lpj);
        $this->assertNotNull($kasbon->jurnal_lpj_id);

        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $kasbon->jurnal_lpj_id,
            'kode_perkiraan' => $akunBeban->kode_perkiraan,
            'debet'          => 800000,
        ]);
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $kasbon->jurnal_lpj_id,
            'kode_perkiraan' => $umKode,
            'kredit'         => 1000000,
        ]);
        $this->assertDatabaseHas('kas_masuks', [
            'no_faktur_ref'  => 'KB-TEST-001',
            'jumlah_dibayar' => 200000,
        ]);
    }

    public function test_ap_vendor_void_kas_keluar_and_budget_vs_actual_gl_reconcile(): void
    {
        $service = app(AccountingService::class);
        $service->ensureAccountMappingsSeeded();

        $bulan = now()->format('Y-m');
        $tgl = now()->toDateString();
        $akunBeban03 = AkunPerkiraan::where('kode_bidang', '03')->where('kepala', 6)->firstOrFail();

        // Set plafon RAB Bidang 03 sebesar Rp 5.000.000
        $anggaranSvc = app(AnggaranPengajuanService::class);
        $anggaranSvc->saveFinalRabBatch('03', $bulan, [[
            'kode_perkiraan'  => $akunBeban03->kode_perkiraan,
            'plafon_anggaran' => 5000000,
        ]], $this->accountingUser->id);

        $summaryBefore = $anggaranSvc->computeBidangBudgetSummary('03', $bulan);
        $plafonBefore = (float) $summaryBefore['plafon'];
        $sisaBefore = (float) $summaryBefore['sisa'];

        // Input AP Vendor Rp 1.500.000 untuk Bidang 03 dengan enforce_rab=1
        $this->actingAs($this->accountingUser)->post(route('accounting.beban.hutang-vendor.store'), [
            'nama_vendor'          => 'PT Kertas Priangan',
            'kategori_beban'       => 'ATK & Operasional',
            'kode_bidang'          => '03',
            'tanggal_tagihan'      => $tgl,
            'kode_perkiraan_beban' => $akunBeban03->kode_perkiraan,
            'dpp'                  => 1500000,
            'ppn'                  => 0,
            'enforce_rab'          => 1,
            'post_gl_now'          => 1,
        ])->assertSessionHas('success');

        // AP berikutnya melebihi sisa pagu Bidang 03 harus ditolak oleh enforce_rab
        $overNominal = max(100000, $sisaBefore);
        $this->actingAs($this->accountingUser)->post(route('accounting.beban.hutang-vendor.store'), [
            'nama_vendor'          => 'PT Over Budget',
            'kategori_beban'       => 'ATK & Operasional',
            'kode_bidang'          => '03',
            'tanggal_tagihan'      => $tgl,
            'kode_perkiraan_beban' => $akunBeban03->kode_perkiraan,
            'dpp'                  => $overNominal,
            'ppn'                  => 0,
            'enforce_rab'          => 1,
            'post_gl_now'          => 1,
        ])->assertSessionHas('error');

        // Cek ringkasan budget & halaman Budget vs Actual
        $summary = $anggaranSvc->computeBidangBudgetSummary('03', $bulan);
        $this->assertEquals($plafonBefore, (float) $summary['plafon']);
        $this->assertEquals(1500000.0, (float) $summary['ap_komitmen']);
        $this->assertEquals(1500000.0, (float) $summary['gl_realisasi_total']);
        $this->assertEquals($sisaBefore - 1500000.0, (float) $summary['sisa']);

        $resBudget = $this->actingAs($this->accountingUser)->get(route('accounting.beban.anggaran', ['bulan' => $bulan, 'divisi' => 'sekum']));
        $resBudget->assertStatus(200);
        $resBudget->assertSee('Bidang / Cost Center');
    }

    public function test_cn_sirkulasi_splits_langganan_and_eceran_and_posts_to_gl_with_cross_month_billing(): void
    {
        $agen = \App\Models\Agen::create([
            'kode_agen'     => '0099',
            'nama_agen'     => 'Agen Cihideung Sirkulasi',
            'wilayah'       => 'Tasikmalaya',
            'kategori'      => '99',
            'jatah_default' => 70,
            'saldo_piutang' => 140000,
            'status'        => 'aktif',
        ]);

        $periodeLalu = now()->subMonth()->format('Y-m');
        $tglSekarang = now()->toDateString();

        // Buat faktur bulanan periode bulan lalu (misal November ditagih di Desember)
        $fakturLalu = \App\Models\SirkulasiFakturBulanan::create([
            'no_faktur'            => 'FAK-SRK-TEST-099',
            'periode_bulan'        => $periodeLalu,
            'agen_id'              => $agen->id,
            'kode_agen'            => $agen->kode_agen,
            'nama_agen'            => $agen->nama_agen,
            'kategori_agen'        => '99',
            'wilayah'              => 'Tasikmalaya',
            'total_oplah_kirim'    => 70,
            'total_retur_eks'      => 0,
            'oplah_bersih'         => 70,
            'tarif_per_eks'        => 2000,
            'total_tagihan_kotor'  => 140000,
            'total_potongan_retur' => 0,
            'total_tagihan_bersih' => 140000,
            'total_terbayar'       => 120000,
            'sisa_piutang'         => 20000,
            'status_pembayaran'    => 'sebagian',
            'tanggal_faktur'       => now()->subMonth()->endOfMonth()->toDateString(),
            'jatuh_tempo'          => now()->toDateString(),
        ]);

        // Uji endpoint saldo mengembalikan periode_detail terpisah Langganan & Eceran
        $resSaldo = $this->actingAs($this->accountingUser)->getJson(
            route('accounting.sirkulasi.agen-saldo', ['id' => $agen->id, 'periode' => $periodeLalu])
        );
        $resSaldo->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('periode_detail.periode', $periodeLalu)
            ->assertJsonPath('periode_detail.faktur_bulanan.no_faktur', 'FAK-SRK-TEST-099');

        // Input CN terpisah: Langganan 50 kirim - 45 terjual = 5 @ Rp 2.000 = 10.000
        //                    Eceran    20 kirim - 15 terjual = 5 @ Rp 2.000 = 10.000
        $resStore = $this->actingAs($this->accountingUser)->post(route('accounting.sirkulasi.koreksi.store'), [
            'agen_id'               => $agen->id,
            'tanggal'               => $tglSekarang,
            'periode_tagihan'       => $periodeLalu,
            'kirim_langganan_eks'   => 50,
            'terjual_langganan_eks' => 45,
            'harga_langganan'       => 2000,
            'kirim_eceran_eks'      => 20,
            'terjual_eceran_eks'    => 15,
            'harga_eceran'          => 2000,
            'alasan'                => 'BAPR retur langganan 5 eks & eceran 5 eks',
        ]);
        $resStore->assertSessionHas('success');

        $cn = \App\Models\KoreksiPiutang::where('jenis', 'sirkulasi')
            ->where('faktur_id', $agen->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertEquals($periodeLalu, $cn->periode_tagihan);
        $this->assertEquals(50, $cn->kirim_langganan_eks);
        $this->assertEquals(45, $cn->terjual_langganan_eks);
        $this->assertEquals(5, $cn->eksemplar_langganan);
        $this->assertEquals(10000.0, (float) $cn->nominal_koreksi_langganan);
        $this->assertEquals(20, $cn->kirim_eceran_eks);
        $this->assertEquals(15, $cn->terjual_eceran_eks);
        $this->assertEquals(5, $cn->eksemplar_eceran);
        $this->assertEquals(10000.0, (float) $cn->nominal_koreksi_eceran);
        $this->assertEquals(20000.0, (float) $cn->jumlah_koreksi);
        $this->assertEquals(120000.0, (float) $cn->saldo_setelah_koreksi);

        // Pastikan Jurnal Umum berkode referensi CN-SIR & memisahkan pasangan jurnal Langganan (.00) dan Eceran (.01)
        $jurnal = \App\Models\JurnalUmum::with('details')->findOrFail($cn->jurnal_umum_id);
        $this->assertStringStartsWith('CN-SIR-', $jurnal->referensi);
        $this->assertEquals(20000.0, (float) $jurnal->total_debet);
        $this->assertEquals(20000.0, (float) $jurnal->total_kredit);
        $this->assertCount(4, $jurnal->details);
        $detCnL = $jurnal->details->first(fn ($d) => str_ends_with((string) $d->kode_perkiraan, '.00') && (float) $d->debet > 0);
        $detCnE = $jurnal->details->first(fn ($d) => str_ends_with((string) $d->kode_perkiraan, '.01') && (float) $d->debet > 0);
        $this->assertNotNull($detCnL);
        $this->assertNotNull($detCnE);
        $this->assertEquals(10000.0, (float) $detCnL->debet);
        $this->assertEquals(10000.0, (float) $detCnE->debet);
        $this->assertNotEquals($detCnL->no_jurnal_baris, $detCnE->no_jurnal_baris);

        // Pastikan Faktur Bulanan periode bulan lalu otomatis tersinkron & sisa piutang jadi 0 (lunas)
        $fakturLalu->refresh();
        $this->assertEquals(10, (int) $fakturLalu->total_retur_eks);
        $this->assertEquals(20000.0, (float) $fakturLalu->total_potongan_retur);
        $this->assertEquals(0.0, (float) $fakturLalu->sisa_piutang);
        $this->assertSame('lunas', $fakturLalu->status_pembayaran);

        // Cek halaman daftar CN & cetak CN merender rincian terpisah cleanly
        $this->actingAs($this->accountingUser)->get(route('accounting.sirkulasi.koreksi'))
            ->assertStatus(200)
            ->assertSee('CN Langganan')
            ->assertSee('CN Eceran')
            ->assertSee($cn->no_bukti);

        $this->actingAs($this->accountingUser)->get(route('accounting.sirkulasi.koreksi.cetak', $cn->id))
            ->assertStatus(200)
            ->assertSee('Retur / Sisa Langganan')
            ->assertSee('Retur / Sisa Eceran');
    }

    public function test_sirkulasi_hanya_menghitung_langganan_dan_eceran_dan_cn_langsung_menggunakan_tarif_dinamis(): void
    {
        // 1. Accounting update tarif dinamis dari menu Tarif & Harga Sirkulasi
        $this->actingAs($this->accountingUser)->post(route('accounting.pengaturan.tarif-sirkulasi.update'), [
            'sirkulasi_harga_langganan'    => 2100,
            'sirkulasi_harga_eceran'       => 2300,
            'sirkulasi_harga_agen_besar'   => 2100,
            'sirkulasi_harga_cover_het'    => 3000,
            'sirkulasi_isi_bendel'         => 25,
            'sirkulasi_jam_cutoff'         => '14:00',
            'sirkulasi_batas_retur_persen' => 20,
            'sirkulasi_rasio_langganan'    => 60,
            'sirkulasi_rasio_konsinyasi'   => 30,
            'sirkulasi_rasio_gratis'       => 10,
        ])->assertSessionHas('success');

        $agen = \App\Models\Agen::create([
            'kode_agen'     => 'AGN260101',
            'nama_agen'     => 'Agen BAPR Dinamis',
            'wilayah'       => 'Kota Tasikmalaya',
            'kategori'      => '12',
            'saldo_piutang' => 0,
            'status'        => 'aktif',
        ]);

        // 2. Pengenalan dan gratis tidak dihitung ke nilai tagihan (hanya langganan & konsinyasi)
        $svc = app(\App\Services\AccountingService::class);
        $pricing = $svc->getSirkulasiPricing();
        $nilai = $svc->hitungNilaiJatahAgenHarian($agen, [
            'langganan'  => 10,
            'konsinyasi' => 5,
            'pengenalan' => 10,
            'gratis'     => 5,
        ], $pricing);

        $this->assertEquals(30, $nilai['eks_total']);
        $this->assertEquals(15, $nilai['eks_berbayar']);
        $this->assertEquals(21000.0, (float) $nilai['nominal_langganan']);
        $this->assertEquals(11500.0, (float) $nilai['nominal_eceran']);
        $this->assertEquals(32500.0, (float) $nilai['nominal']);

        // 3. Proses hitung penjualan memisahkan baris Kredit Langganan & Eceran di Jurnal Umum
        $bulan = now()->format('Y-m');
        \App\Models\SirkulasiJatahHarian::create([
            'tanggal'    => now()->toDateString(),
            'agen_id'    => $agen->id,
            'langganan'  => 10,
            'konsinyasi' => 5,
            'insidentil' => 15,
            'pengenalan' => 10,
            'gratis'     => 5,
        ]);

        app(\App\Services\SirkulasiDataService::class)->executeTutupHarian(now()->toDateString(), 'Test Sirkulasi');

        $this->actingAs($this->accountingUser)
            ->post(route('accounting.sirkulasi.tarik-penjualan'), ['bulan' => $bulan])
            ->assertSessionHas('success');

        $this->actingAs($this->accountingUser)
            ->post(route('accounting.sirkulasi.hitung-penjualan.proses'), ['bulan' => $bulan])
            ->assertSessionHas('success');

        $jurnalPenjualan = \App\Models\JurnalUmum::with('details')
            ->where('referensi', "SIRK-{$bulan}")
            ->latest('id')
            ->firstOrFail();

        $this->assertStringStartsWith('SIRK ', (string) $jurnalPenjualan->keterangan);
        $this->assertStringNotContainsString('BLN', (string) $jurnalPenjualan->keterangan);
        $this->assertEquals((float) $jurnalPenjualan->total_debet, (float) $jurnalPenjualan->total_kredit);
        $detailAgenL = $jurnalPenjualan->details->first(fn ($d) => $d->partner_nama === 'Agen BAPR Dinamis' && str_ends_with((string) $d->kode_perkiraan, '.00') && (float) $d->kredit > 0);
        $detailAgenE = $jurnalPenjualan->details->first(fn ($d) => $d->partner_nama === 'Agen BAPR Dinamis' && str_ends_with((string) $d->kode_perkiraan, '.01') && (float) $d->kredit > 0);
        $this->assertNotNull($detailAgenL);
        $this->assertNotNull($detailAgenE);
        $this->assertEquals(21000.0, (float) $detailAgenL->kredit);
        $this->assertEquals(11500.0, (float) $detailAgenE->kredit);
        $this->assertNotEquals($detailAgenL->no_jurnal_baris, $detailAgenE->no_jurnal_baris);

        // Pastikan baris Debet Piutang Agen juga dipisah per pasangan Langganan & Eceran
        $debetPairL = $jurnalPenjualan->details->first(fn ($d) => $d->partner_nama === 'Agen BAPR Dinamis' && $d->no_jurnal_baris === $detailAgenL->no_jurnal_baris && (float) $d->debet > 0);
        $debetPairE = $jurnalPenjualan->details->first(fn ($d) => $d->partner_nama === 'Agen BAPR Dinamis' && $d->no_jurnal_baris === $detailAgenE->no_jurnal_baris && (float) $d->debet > 0);
        $this->assertEquals(21000.0, (float) $debetPairL?->debet);
        $this->assertEquals(11500.0, (float) $debetPairE?->debet);

        // 4. Input langsung Retur Langganan & Eceran di CN tanpa kirim/harga manual memakai tarif config
        $resCn = $this->actingAs($this->accountingUser)->post(route('accounting.sirkulasi.koreksi.store'), [
            'agen_id'             => $agen->id,
            'tanggal'             => now()->toDateString(),
            'periode_tagihan'     => $bulan,
            'eksemplar_langganan' => 4,
            'eksemplar_eceran'    => 3,
            'alasan'              => 'Input langsung retur BAPR tanpa kirim/terjual',
        ]);
        $resCn->assertSessionHas('success');

        $cn = \App\Models\KoreksiPiutang::where('jenis', 'sirkulasi')
            ->where('faktur_id', $agen->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertEquals(4, $cn->eksemplar_langganan);
        $this->assertEquals(8400.0, (float) $cn->nominal_koreksi_langganan);
        $this->assertEquals(3, $cn->eksemplar_eceran);
        $this->assertEquals(6900.0, (float) $cn->nominal_koreksi_eceran);
        $this->assertEquals(15300.0, (float) $cn->jumlah_koreksi);

        $jurnalCn = \App\Models\JurnalUmum::with('details')->findOrFail($cn->jurnal_umum_id);
        $this->assertCount(4, $jurnalCn->details);
        $cnDetL = $jurnalCn->details->first(fn ($d) => str_ends_with((string) $d->kode_perkiraan, '.00') && (float) $d->debet > 0);
        $cnDetE = $jurnalCn->details->first(fn ($d) => str_ends_with((string) $d->kode_perkiraan, '.01') && (float) $d->debet > 0);
        $this->assertEquals(8400.0, (float) $cnDetL->debet);
        $this->assertEquals(6900.0, (float) $cnDetE->debet);
        $this->assertNotEquals($cnDetL->no_jurnal_baris, $cnDetE->no_jurnal_baris);
    }
}
