<?php

namespace Tests\Feature;

use App\Models\AkunPerkiraan;
use App\Models\AsetTetap;
use App\Models\Customer;
use App\Models\DailyCutoff;
use App\Models\Faktur;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasMasuk;
use App\Models\MemoUnlock;
use App\Models\PaketIklan;
use App\Models\TransaksiKoran;
use App\Models\User;
use App\Models\VendorTagihan;
use App\Services\AccountingService;
use App\Services\FakturSyncService;
use Carbon\Carbon;
use Database\Seeders\AkunPerkiraanSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $accountingUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->seed(AkunPerkiraanSeeder::class);

        $this->accountingUser = User::where('role', 'accounting')->firstOrFail();
    }

    public function test_paket_iklan_sync_and_penarikan_penjualan_posts_balanced_gl(): void
    {
        $tanggal = Carbon::today()->subDays(45)->toDateString();

        $paket = PaketIklan::create([
            'nofaktur_paket'      => 'PKT-AUDIT-001',
            'tanggal_transaksi'   => $tanggal,
            'kode_template'       => 'PKT-01',
            'nama_paket'          => 'Paket Lintas Media',
            'nama_pemasang'       => 'PT Paket Sejahtera',
            'alamat_pemasang'     => 'Tasikmalaya',
            'telepon_pemasang'    => '08123456789',
            'sales_nama'          => 'Sales Paket',
            'media_terpilih'      => ['koran', 'online'],
            'nilai_brutto'        => 2000000,
            'diskon_persen'       => 0,
            'nilai_diskon'        => 0,
            'nilai_netto'         => 2000000,
            'ppn_persen'          => 11,
            'nilai_ppn'           => 220000,
            'total_tagihan'       => 2220000,
            'jumlah_bayar'        => 0,
            'piutang'             => 2220000,
            'jenis_pembayaran'    => 'piutang',
            'jatuh_tempo'         => $tanggal,
            'status_order'        => 'Aktif',
            'is_pulled_akuntansi' => false,
            'created_by'          => $this->accountingUser->id,
        ]);

        $faktur = FakturSyncService::syncFromPaketIklan($paket, false);
        $this->assertInstanceOf(Faktur::class, $faktur);
        $this->assertEquals('PKT-AUDIT-001', $faktur->no_faktur);

        TransaksiKoran::create([
            'nofakturkoran'              => 'PKT-AUDIT-001',
            'paket_id'                   => $paket->id,
            'tanggal_transaksikoran'     => $tanggal,
            'tanggal_muatkoran'          => $tanggal,
            'nama_pemasangkoran'         => 'PT Paket Sejahtera',
            'alamat_pemasangkoran'       => 'Tasikmalaya',
            'id_iklankoran'              => 1,
            'sales_iklankoran'           => 'Sales Paket',
            'totaltagihan_transaksikoran' => 2220000,
            'ppn_transaksikoran'         => 220000,
            'piutang_transaksikoran'     => 2220000,
            'status_order'               => 'Selesai',
            'is_pulled_akuntansi'        => false,
        ]);

        $service = app(AccountingService::class);
        $result = $service->prosesHitungPenjualanIklan($tanggal, $this->accountingUser->id, false, true);

        $this->assertTrue($result['success'], $result['message'] ?? '');
        $this->assertNotNull($result['jurnal']);
        $this->assertEquals(2220000.0, (float) $result['jurnal']->total_debet);
        $this->assertTrue((bool) $paket->fresh()->is_pulled_akuntansi);

        $jurnal = JurnalUmum::where('referensi', $paket->nofaktur_paket)->first();
        $this->assertNotNull($jurnal);
        $this->assertEquals((float) $jurnal->total_debet, (float) $jurnal->total_kredit);
    }

    public function test_pembayaran_iklan_multi_shift_does_not_double_count_or_skip_second_pull(): void
    {
        $tanggal = Carbon::today()->subDays(45)->toDateString();

        // Pembayaran shift 1
        $km1 = KasMasuk::create([
            'no_kuitansi'          => 'BKM-SHIFT1-001',
            'no_bkm'               => 'BKM-SHIFT1-001',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $tanggal,
            'tgl_transaksi'        => $tanggal,
            'kode_bagian'          => '01',
            'kode_perkiraan'       => '1.00.04.01.01.00',
            'nama_perkiraan'       => 'Piutang Iklan',
            'terima_dari'          => 'PT Shift Satu',
            'tipe_transaksi'       => 'iklan',
            'metode_bayar'         => 'tunai',
            'jumlah_tagihan'       => 500000,
            'jumlah_diterima'      => 500000,
            'jumlah_dibayar'       => 500000,
            'status_bayar'         => 'lunas',
            'status_pembayaran'    => 'lunas',
            'is_closed'            => true,
            'is_pulled_accounting' => false,
            'kasir_user_id'        => $this->accountingUser->id,
        ]);

        $service = app(AccountingService::class);
        $pull1 = $service->prosesHitungPembayaranIklan($tanggal, $this->accountingUser->id);
        $this->assertTrue($pull1['success'], $pull1['message'] ?? '');
        $this->assertEquals(500000.0, (float) $pull1['jurnal']->total_debet);
        $this->assertTrue((bool) $km1->fresh()->is_pulled_accounting);

        // Pembayaran shift 2 di tanggal yang sama (misal juga merupakan pelunasan atas tagihan yang dulu masuk Uang Muka)
        $km2 = KasMasuk::create([
            'no_kuitansi'          => 'BKM-SHIFT2-002',
            'no_bkm'               => 'BKM-SHIFT2-002',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $tanggal,
            'tgl_transaksi'        => $tanggal,
            'kode_bagian'          => '01',
            'kode_perkiraan'       => '2.00.01.01.01.00',
            'nama_perkiraan'       => 'Uang Muka Iklan',
            'terima_dari'          => 'PT Shift Dua',
            'no_faktur_ref'        => 'FK-SHIFT2-999',
            'tipe_transaksi'       => 'iklan',
            'metode_bayar'         => 'tunai',
            'jumlah_tagihan'       => 750000,
            'jumlah_diterima'      => 750000,
            'jumlah_dibayar'       => 750000,
            'status_bayar'         => 'lunas',
            'status_pembayaran'    => 'lunas',
            'is_closed'            => true,
            'is_pulled_accounting' => false,
            'kasir_user_id'        => $this->accountingUser->id,
        ]);

        // Simulasikan faktur sudah pernah ditarik penualannya (post-revenue)
        $customer = Customer::create([
            'nama_customer' => 'PT Shift Dua',
            'identitas'     => 'CUST-SHIFT2-999',
            'no_telepon'    => '08123456789',
            'alamat'        => 'Tasikmalaya',
            'kota'          => 'Tasikmalaya',
            'tipe'          => 'iklan',
        ]);

        Faktur::create([
            'customer_id'         => $customer->id,
            'no_faktur'           => 'FK-SHIFT2-999',
            'kategori'            => 'iklan',
            'tipe_faktur'         => 'reguler',
            'tanggal_faktur'      => Carbon::yesterday()->toDateString(),
            'jatuh_tempo'         => $tanggal,
            'total_tagihan'       => 750000,
            'total_terbayar'      => 750000,
            'sisa_piutang'        => 0,
            'status'              => 'lunas',
            'is_pulled_akuntansi' => true,
            'created_by'          => $this->accountingUser->id,
        ]);

        $pull2 = $service->prosesHitungPembayaranIklan($tanggal, $this->accountingUser->id);
        $this->assertTrue($pull2['success'], $pull2['message'] ?? '');
        $this->assertEquals(750000.0, (float) $pull2['jurnal']->total_debet);
        $this->assertTrue((bool) $km2->fresh()->is_pulled_accounting);
        $this->assertStringStartsWith('1.00.04', (string) $km2->fresh()->kode_perkiraan);
    }

    public function test_neraca_classifies_bank_deposito_um_dibayar_dimuka_and_contra_asset_properly(): void
    {
        $service = app(AccountingService::class);
        $service->ensureSystemAccountsExist();

        // Pastikan kode 1.00.02 (Bank), 1.00.06 (Uang Muka Biaya / Pajak Dibayar Dimuka), 1.00.11 (Akumulasi Penyusutan) ada dan punya saldo
        $bank = AkunPerkiraan::firstOrCreate(
            ['kode_perkiraan' => '1.00.02.01.01.00'],
            [
                'kode_bagian' => '00',
                'kepala' => 1,
                'kode_lengkap' => '00.1.00.02.01.01.00',
                'nama_perkiraan' => 'Bank BRI Operasional',
                'saldo_normal' => 'debet',
                'saldo_awal' => 10000000,
                'is_active' => true,
            ]
        );
        $bank->update(['saldo_awal' => 10000000]);

        $umBiaya = AkunPerkiraan::where('kode_perkiraan', 'like', '1.00.06%')->firstOrFail();
        $umBiaya->update(['saldo_awal' => 2500000]);

        $asetTetap = AkunPerkiraan::where('kode_perkiraan', 'like', '1.00.10%')->firstOrFail();
        $asetTetap->update(['saldo_awal' => 50000000]);

        $akumSusut = AkunPerkiraan::where('kode_perkiraan', 'like', '1.00.11%')->firstOrFail();
        $akumSusut->update(['saldo_awal' => 5000000, 'saldo_normal' => 'kredit']);

        $response = $this->actingAs($this->accountingUser)
            ->get(route('accounting.laporan.neraca', ['periode' => now()->format('Y-m')]));

        $response->assertStatus(200);
        $response->assertViewHas('asetLancarLain', fn ($v) => (float) $v >= 2500000.0);
        $response->assertViewHas('kasOperasional', fn ($v) => (float) $v >= 10000000.0);
        $response->assertViewHas('akumulasiPenyusutan', fn ($v) => (float) $v >= 5000000.0);
        $response->assertViewHas('nilaiBukuAset', fn ($v) => (float) $v <= 45000000.0 + (float) AsetTetap::sum('harga_perolehan'));
    }

    public function test_neraca_lajur_multi_month_remains_balanced_after_unclosed_and_closed_prior_month(): void
    {
        $service = app(AccountingService::class);
        $service->ensureSystemAccountsExist();

        $prevMonth = Carbon::now()->subMonth()->format('Y-m');
        $currMonth = Carbon::now()->format('Y-m');

        // Buat 1 jurnal balanced di bulan lalu + 1 jurnal closing CLOSE- di bulan lalu + 1 jurnal di bulan ini
        $service->postJurnalUmum([
            'tanggal'   => $prevMonth . '-15',
            'referensi' => 'PREV-REV-01',
            'keterangan' => 'Pendapatan bulan lalu',
            'status'    => 'posted',
        ], [
            ['kode_perkiraan' => '1.00.00.01.01', 'nama_perkiraan' => 'KAS SK PRI', 'debet' => 1000000, 'kredit' => 0],
            ['kode_perkiraan' => '4.00.01.01.01.00.00001', 'nama_perkiraan' => 'Pendapatan Iklan Kolom Koran', 'debet' => 0, 'kredit' => 1000000],
        ], true);

        $service->postJurnalUmum([
            'tanggal'    => $prevMonth . '-28',
            'referensi'  => 'CLOSE-' . $prevMonth,
            'keterangan' => 'Penutup bulan lalu',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => '4.00.01.01.01.00.00001', 'nama_perkiraan' => 'Pendapatan Iklan Kolom Koran', 'debet' => 1000000, 'kredit' => 0],
            ['kode_perkiraan' => '3.00.02.01.01.00.00001', 'nama_perkiraan' => 'Laba Ditahan', 'debet' => 0, 'kredit' => 1000000],
        ], true);

        $service->postJurnalUmum([
            'tanggal'    => $currMonth . '-05',
            'referensi'  => 'CURR-EXP-01',
            'keterangan' => 'Beban bulan berjalan',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => '6.00.01.01.01.00.00001', 'nama_perkiraan' => 'Beban Operasional Iklan', 'debet' => 250000, 'kredit' => 0],
            ['kode_perkiraan' => '1.00.00.01.01', 'nama_perkiraan' => 'KAS SK PRI', 'debet' => 0, 'kredit' => 250000],
        ], true);

        $response = $this->actingAs($this->accountingUser)
            ->get(route('accounting.gl.neraca-lajur', ['periode' => $currMonth]));

        $response->assertStatus(200);
        $this->assertEqualsWithDelta(
            (float) $response->viewData('totalMutasiDebet'),
            (float) $response->viewData('totalMutasiKredit'),
            0.01
        );
        $this->assertEqualsWithDelta(
            (float) $response->viewData('totalDebet'),
            (float) $response->viewData('totalKredit'),
            0.01
        );
    }

    public function test_hutang_vendor_post_gl_draft_creates_balanced_journal_and_updates_status(): void
    {
        $service = app(AccountingService::class);
        $service->ensureSystemAccountsExist();

        $bebanAccount = AkunPerkiraan::where('kepala', 6)->firstOrFail();
        $utangAccount = AkunPerkiraan::where('kode_perkiraan', 'like', '2.00.01%')->first()
            ?? AkunPerkiraan::where('kepala', 2)->firstOrFail();

        $tagihan = VendorTagihan::create([
            'no_tagihan'           => 'AP-DRAFT-001',
            'no_invoice_vendor'    => 'INV-VDR-99',
            'nama_vendor'          => 'CV Kertas Mandiri',
            'kategori_beban'       => 'Kertas Koran',
            'tanggal_tagihan'      => now()->toDateString(),
            'jatuh_tempo'          => now()->addDays(14)->toDateString(),
            'kode_perkiraan_beban' => $bebanAccount->kode_perkiraan,
            'kode_perkiraan_utang' => $utangAccount->kode_perkiraan,
            'dpp'                  => 1000000,
            'ppn'                  => 110000,
            'pph23'                => 20000,
            'total_tagihan'        => 1090000,
            'total_terbayar'       => 0,
            'sisa_utang'           => 1090000,
            'status'               => 'draft',
            'user_id'              => $this->accountingUser->id,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->post(route('accounting.beban.hutang-vendor.post-gl', $tagihan->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $fresh = $tagihan->fresh();
        $this->assertEquals('tercatat', $fresh->status);
        $this->assertNotNull($fresh->jurnal_akui_id);

        $jurnal = JurnalUmum::findOrFail($fresh->jurnal_akui_id);
        $this->assertEquals((float) $jurnal->total_debet, (float) $jurnal->total_kredit);
    }

    public function test_daily_cutoff_memo_unlock_is_isolated_by_division(): void
    {
        $targetDate = Carbon::yesterday()->toDateString();

        // Buka memo hanya untuk divisi 'sirkulasi'
        MemoUnlock::create([
            'tanggal_target'      => $targetDate,
            'nomor_memo'          => 'MEMO/SRK/2026/12/001',
            'tujuan_divisi'       => 'sirkulasi',
            'alasan'              => 'Susulan Sirkulasi',
            'status_akuntansi'    => 'APPROVED',
            'status'              => 'OPEN',
            'dibuka_oleh_user_id' => $this->accountingUser->id,
            'dibuka_pada'         => now(),
        ]);

        // Divisi sirkulasi terbuka, tetapi divisi iklan HARUS tetap terkunci
        $this->assertFalse(DailyCutoff::isDateLocked($targetDate, 'sirkulasi'));
        $this->assertTrue(DailyCutoff::isDateLocked($targetDate, 'iklan'));
    }
}
