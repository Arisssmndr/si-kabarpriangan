<?php

namespace Tests\Feature;

use App\Models\Agen;
use App\Models\Customer;
use App\Models\Faktur;
use App\Models\JurnalUmum;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\LogHitungAkuntansi;
use App\Models\MemoUnlock;
use App\Models\ShiftKasir;
use App\Models\SistemConfig;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Database\Seeders\AkunPerkiraanSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AccountingWorkflowSyncTest extends TestCase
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
        $this->kasirUser = User::where('role', 'kasir')->first()
            ?? User::factory()->create(['role' => 'kasir', 'status' => 'active']);
        $this->fakturUser = User::where('role', 'faktur')->first()
            ?? User::factory()->create(['role' => 'faktur', 'status' => 'active']);
    }

    public function test_buka_data_kasir_menahan_faktur_lalu_tutup_ulang_dan_tarik_ulang_memperbarui_faktur_dan_gl(): void
    {
        $today = Carbon::today()->toDateString();

        $customer = Customer::create([
            'nama_customer' => 'PT Priangan Sejahtera',
            'tipe'          => 'iklan',
            'alamat'        => 'Jl. HZ Mustofa Tasikmalaya',
        ]);

        $koran = TransaksiKoran::create([
            'nofakturkoran'               => 'FK-SYNC-001',
            'tanggal_transaksikoran'      => $today,
            'tanggal_muatkoran'           => $today,
            'nama_pemasangkoran'          => 'PT Priangan Sejahtera',
            'alamat_pemasangkoran'        => 'Jl. HZ Mustofa Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'FO',
            'totaltagihan_transaksikoran' => 1000000,
            'ppn_transaksikoran'          => 0,
            'jumlahbayar_transaksikoran'  => 0,
            'piutang_transaksikoran'      => 1000000,
            'status_order'                => 'Menunggu_Bayar',
            'is_pulled_akuntansi'         => true,
        ]);

        $faktur = Faktur::create([
            'no_faktur'           => 'FK-SYNC-001',
            'customer_id'         => $customer->id,
            'kategori'            => 'iklan',
            'tipe_faktur'         => 'reguler',
            'tanggal_faktur'      => $today,
            'jatuh_tempo'         => Carbon::today()->addDays(14),
            'total_tagihan'       => 1000000,
            'total_terbayar'      => 0,
            'sisa_piutang'        => 1000000,
            'status'              => 'belum_bayar',
            'status_bayar'        => 'belum_bayar',
            'is_pulled_akuntansi' => true,
            'created_by'          => $this->fakturUser->id,
        ]);

        $this->actingAs($this->kasirUser)->get(route('kasir.dashboard'))->assertOk();
        $shift = ShiftKasir::whereDate('tanggal_shift', $today)
            ->orWhereDate('tgl_shift', $today)
            ->latest('id')
            ->firstOrFail();

        // 1. Kasir input pembayaran awal Rp 400.000 lalu Tutup Kas
        $this->actingAs($this->kasirUser)->post(route('kasir.penerimaan.iklan.store'), [
            'type'              => 'koran',
            'id'                => $koran->id,
            'nominal_bayar'     => 400000,
            'metode_pembayaran' => 'tunai',
        ])->assertSessionHas('success');

        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.closing.store'), [
            'pecahan_100k' => 4,
        ])->assertRedirect(route('kasir.dashboard'));

        // 2. Accounting tarik pembayaran -> Faktur muncul dengan Rp 400.000 terbayar
        $this->actingAs($this->accountingUser)->post(route('accounting.iklan.proses-hitung-pembayaran'), [
            'tanggal' => $today,
        ])->assertSessionHas('success');

        $faktur->refresh();
        $this->assertTrue((bool) $faktur->is_pulled_akuntansi);
        $this->assertEquals(400000.0, (float) $faktur->total_terbayar);

        $fakturPageBefore = $this->actingAs($this->fakturUser)->get(route('keuangan.faktur.index'));
        $fakturPageBefore->assertOk()->assertSee('FK-SYNC-001');

        $jurnalAwal = JurnalUmum::where('referensi', "KAS-IKL/{$today}")->whereNull('reversed_by_jurnal_id')->firstOrFail();
        $this->assertEquals(400000.0, (float) $jurnalAwal->total_debet);

        // 3. Kasir ajukan Buka Kas & Accounting setujui -> Faktur HILANG sementara dari modul Faktur & Jurnal lama di-reverse
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.buka-kas.ajukan', $shift->id), [
            'alasan' => 'Salah nominal setoran, seharusnya lunas Rp 1.000.000',
        ])->assertSessionHas('success');

        $this->actingAs($this->accountingUser)->post(route('kasir.utilitas.buka-kas.setujui', $shift->id), [
            'catatan' => 'Disetujui koreksi nominal pelunasan',
        ])->assertSessionHas('success');

        $jurnalAwal->refresh();
        $this->assertNotNull($jurnalAwal->reversed_by_jurnal_id);

        $faktur->refresh();
        $this->assertFalse((bool) $faktur->is_pulled_akuntansi);

        $fakturPageDuringOpen = $this->actingAs($this->fakturUser)->get(route('keuangan.faktur.index'));
        $fakturPageDuringOpen->assertOk()
            ->assertDontSee('FK-SYNC-001')
            ->assertSee('Data Sedang Dibuka oleh Accounting');

        // 4. Kasir koreksi pembayaran jadi Rp 1.000.000 lalu Tutup Kas Ulang
        $kasMasuk = KasMasuk::where('no_faktur_ref', 'FK-SYNC-001')->firstOrFail();
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.koreksi.update', $kasMasuk->id), [
            'tipe_dokumen'   => 'KI',
            'alasan_koreksi' => 'Revisi nominal menjadi lunas penuh',
            'jumlah_nominal' => 1000000,
        ])->assertSessionHas('success');

        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.closing.store'), [
            'pecahan_100k' => 10,
        ])->assertRedirect(route('kasir.dashboard'));

        $this->assertDatabaseHas('memo_unlocks', [
            'tujuan_divisi' => 'kasir',
            'status'        => 'CLOSED',
        ]);

        // Selama belum ditarik ulang setelah batal_dibuka, faktur tetap ditahan
        $this->actingAs($this->fakturUser)->get(route('keuangan.faktur.index'))
            ->assertDontSee('FK-SYNC-001');

        // 5. Accounting tarik ulang -> Jurnal baru Rp 1.000.000 & Faktur muncul kembali dengan status LUNAS terbaru
        $this->actingAs($this->accountingUser)->post(route('accounting.iklan.proses-hitung-pembayaran'), [
            'tanggal' => $today,
        ])->assertSessionHas('success');

        $jurnalBaru = JurnalUmum::where('referensi', "KAS-IKL/{$today}")->whereNull('reversed_by_jurnal_id')->latest('id')->firstOrFail();
        $this->assertNotEquals($jurnalAwal->id, $jurnalBaru->id);
        $this->assertEquals(1000000.0, (float) $jurnalBaru->total_debet);

        $faktur->refresh();
        $this->assertTrue((bool) $faktur->is_pulled_akuntansi);
        $this->assertEquals(1000000.0, (float) $faktur->total_terbayar);
        $this->assertEquals(0.0, (float) $faktur->sisa_piutang);
        $this->assertEquals('lunas', $faktur->status);

        $this->actingAs($this->fakturUser)->get(route('keuangan.faktur.index'))
            ->assertOk()
            ->assertSee('FK-SYNC-001');
    }

    public function test_online_and_tv_ads_not_double_counted_when_publish_date_differs_from_order_date(): void
    {
        $orderDate = '2026-11-25';
        $publishDate = '2026-11-28';

        TransaksiOnline::create([
            'nofakturonline'               => 'FK-ONL-NODUP',
            'tanggal_transaksionline'      => $orderDate,
            'tanggal_muatiklanonline'      => $publishDate,
            'nama_pemasangonline'          => 'Klien Online Berjadwal',
            'alamat_pemasangonline'        => 'Jl. Pemuda Tasikmalaya',
            'id_iklanonline'               => 1,
            'sales_iklanonline'            => 'AE 1',
            'total_muatiklanonline'        => 1,
            'harga_transaksionline'        => 500000,
            'diskon_transaksionline'       => 0,
            'insentif_transaksionline'     => 0,
            'totaltagihan_transaksionline' => 555000,
            'ppn_transaksionline'          => 55000,
            'jumlahbayar_transaksionline'  => 0,
            'piutang_transaksionline'      => 555000,
        ]);

        TransaksiPriangan::create([
            'nofakturpriangan'               => 'FK-PTV-NODUP',
            'tanggal_transaksipriangan'      => $orderDate,
            'tanggal_muatiklanpriangan'      => $publishDate,
            'nama_pemasangpriangan'          => 'Klien TV Berjadwal',
            'alamat_pemasangpriangan'        => 'Jl. Sutisna Senjaya Tasikmalaya',
            'id_iklanpriangan'               => 1,
            'sales_iklanpriangan'            => 'AE 2',
            'harga_transaksipriangan'        => 700000,
            'totaltagihan_transaksipriangan' => 777000,
            'ppn_transaksipriangan'          => 77000,
            'jumlahbayar_transaksipriangan'  => 0,
            'piutang_transaksipriangan'      => 777000,
        ]);

        // Pada tanggal order, TIDAK boleh muncul di Hitung Penjualan
        $this->actingAs($this->accountingUser)
            ->get(route('accounting.iklan.hitung-penjualan', ['tanggal' => $orderDate]))
            ->assertOk()
            ->assertDontSee('FK-ONL-NODUP')
            ->assertDontSee('FK-PTV-NODUP');

        // Pada tanggal muat, HARUS muncul di Hitung Penjualan
        $this->actingAs($this->accountingUser)
            ->get(route('accounting.iklan.hitung-penjualan', ['tanggal' => $publishDate]))
            ->assertOk()
            ->assertSee('FK-ONL-NODUP')
            ->assertSee('FK-PTV-NODUP');
    }

    public function test_wapu_tax_splits_ppn_and_pph23_and_excludes_tax_offset_from_beban_verifikasi(): void
    {
        $today = Carbon::today()->toDateString();

        KasMasuk::create([
            'no_kuitansi'          => 'KI-01-WAPU-01',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $today,
            'tgl_transaksi'        => $today,
            'kode_bagian'          => '01',
            'tipe_transaksi'       => 'iklan',
            'terima_dari'          => 'Dinas Kominfo',
            'nama_pembayar'        => 'Dinas Kominfo',
            'metode_bayar'         => 'transfer',
            'bank_tujuan'          => 'Bank BJB',
            'is_instansi_tax'      => true,
            'potongan_ppn'         => 110000,
            'potongan_pph23'       => 20000,
            'potongan_pajak'       => 130000,
            'jumlah_diterima'      => 980000,
            'jumlah_dibayar'       => 1110000,
            'is_pulled_accounting' => false,
            'status_void'          => false,
            'user_id'              => $this->kasirUser->id,
        ]);

        KasKeluar::create([
            'no_bkk'               => 'KO-TAX-999',
            'tanggal_keluar'       => $today,
            'tgl_transaksi'        => $today,
            'kode_bagian'          => '01',
            'kode_perkiraan'       => '2.00.03.01.01',
            'kategori_beban'       => 'pajak_instansi',
            'diberikan_kepada'     => 'KAS NEGARA',
            'nominal_keluar'       => 130000,
            'jumlah_keluar'        => 130000,
            'is_tax_offset'        => true,
            'is_pulled_accounting' => false,
            'status_void'          => false,
            'user_id'              => $this->kasirUser->id,
        ]);

        ShiftKasir::query()->update(['status' => 'closed']);

        $this->actingAs($this->accountingUser)
            ->post(route('accounting.iklan.proses-hitung-pembayaran'), ['tanggal' => $today])
            ->assertSessionHas('success');

        $jurnal = JurnalUmum::where('referensi', "KAS-IKL/{$today}")->firstOrFail();
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $jurnal->id,
            'kode_perkiraan' => '1.00.01.01.01.00',
            'debet'          => 980000,
        ]);
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $jurnal->id,
            'kode_perkiraan' => '2.00.03.01.01.00.01',
            'debet'          => 110000,
        ]);
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $jurnal->id,
            'kode_perkiraan' => '1.00.06.01.01.00.00001',
            'debet'          => 20000,
        ]);

        // BKK tax offset tidak boleh muncul sebagai beban operasional di Verifikasi Beban
        $this->actingAs($this->accountingUser)
            ->get(route('accounting.beban.verifikasi'))
            ->assertOk()
            ->assertDontSee('KO-TAX-999');
    }

    public function test_psak72_prepayment_credits_uang_muka_then_reclassifies_upon_publish_pull(): void
    {
        $payDate = '2026-11-20';
        $publishDate = '2026-11-25';

        TransaksiKoran::create([
            'nofakturkoran'               => 'FK-UM-72',
            'tanggal_transaksikoran'      => $payDate,
            'tanggal_muatkoran'           => $publishDate,
            'nama_pemasangkoran'          => 'Klien Bayar Di Muka',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'FO',
            'totaltagihan_transaksikoran' => 1110000,
            'ppn_transaksikoran'          => 110000,
            'jumlahbayar_transaksikoran'  => 1110000,
            'piutang_transaksikoran'      => 0,
            'jenis_pembayaran'            => 'Tunai',
            'status_order'                => 'Lunas',
            'is_pulled_akuntansi'         => false,
        ]);

        KasMasuk::create([
            'no_kuitansi'          => 'KI-01-UM-01',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $payDate,
            'tgl_transaksi'        => $payDate,
            'kode_bagian'          => '01',
            'tipe_transaksi'       => 'iklan',
            'no_faktur_ref'        => 'FK-UM-72',
            'terima_dari'          => 'Klien Bayar Di Muka',
            'nama_pembayar'        => 'Klien Bayar Di Muka',
            'metode_bayar'         => 'tunai',
            'jumlah_diterima'      => 1110000,
            'jumlah_dibayar'       => 1110000,
            'is_pulled_accounting' => false,
            'status_void'          => false,
            'user_id'              => $this->kasirUser->id,
        ]);

        ShiftKasir::query()->update(['status' => 'closed']);

        // 1. Pembayaran ditarik lebih dulu sebelum iklan muat -> Kredit Uang Muka Iklan (2.00.01...)
        $service = app(AccountingService::class);
        $resPay = $service->prosesHitungPembayaranIklan($payDate, $this->accountingUser->id);
        $this->assertTrue($resPay['success']);

        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $resPay['jurnal']->id,
            'kode_perkiraan' => '2.00.01.01.01.01',
            'kredit'         => 1110000,
        ]);

        // 2. Saat tanggal muat tiba & penjualan ditarik -> Debet Uang Muka Iklan (menutup saldo 0)
        $resSales = $service->prosesHitungPenjualanIklan($publishDate, $this->accountingUser->id, false, true);
        $this->assertTrue($resSales['success']);

        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $resSales['jurnal']->id,
            'kode_perkiraan' => '2.00.01.01.01.01',
            'debet'          => 1110000,
        ]);
    }

    public function test_sirkulasi_jatah_harian_persists_in_database_after_cache_cleared(): void
    {
        $agen = Agen::create([
            'kode_agen'     => 'AG-DB-01',
            'nama_agen'     => 'Agen Permanen DB',
            'kategori'      => '11',
            'jatah_default' => 100,
            'status'        => 'aktif',
        ]);

        $tgl = '2026-11-18';
        SirkulasiDataService::saveJatahHarianMap($tgl, [
            $agen->id => [
                'langganan'  => 80,
                'konsinyasi' => 40,
                'gratis'     => 5,
                'pengenalan' => 0,
                'insidentil' => 10,
            ],
        ], $this->accountingUser->id);

        Cache::forget('jatah_harian_' . $tgl);

        $loaded = SirkulasiDataService::getJatahHarianMap($tgl);
        $this->assertArrayHasKey($agen->id, $loaded);
        $this->assertEquals(80, $loaded[$agen->id]['langganan']);
        $this->assertEquals(10, $loaded[$agen->id]['insidentil']);
    }

    public function test_hybrid_command_auto_tarik_pembayaran_kasir_posts_closed_shift(): void
    {
        $today = Carbon::today()->toDateString();

        KasMasuk::create([
            'no_kuitansi'          => 'KI-01-HYB-01',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $today,
            'tgl_transaksi'        => $today,
            'kode_bagian'          => '01',
            'tipe_transaksi'       => 'iklan',
            'terima_dari'          => 'Klien Hybrid',
            'nama_pembayar'        => 'Klien Hybrid',
            'metode_bayar'         => 'qris',
            'jumlah_diterima'      => 250000,
            'jumlah_dibayar'       => 250000,
            'is_pulled_accounting' => false,
            'status_void'          => false,
            'user_id'              => $this->kasirUser->id,
        ]);

        ShiftKasir::query()->update(['status' => 'closed']);

        $exitCode = Artisan::call('accounting:auto-tarik-pembayaran-kasir', ['--date' => $today]);
        $this->assertEquals(0, $exitCode);

        $this->assertTrue(LogHitungAkuntansi::sudahDihitung('pembayaran_iklan', $today));
        $this->assertDatabaseHas('jurnal_umum', [
            'referensi' => "KAS-IKL/{$today}",
            'status'    => 'posted',
        ]);
    }
}
