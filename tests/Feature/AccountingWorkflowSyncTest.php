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
use App\Models\PeriodeAkuntansi;
use App\Models\ShiftKasir;
use App\Models\SirkulasiFakturBulanan;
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

        $baselineFakturPiutang = (float) Faktur::where('kategori', 'iklan')->sum('sisa_piutang');
        $baselineInkasoPiutang = (float) Faktur::where('sisa_piutang', '>', 0)->sum('sisa_piutang');
        $baselineSirkPiutang = (float) Faktur::where('kategori', 'sirkulasi')->sum('sisa_piutang');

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

        // Sebelum ditarik, tidak muncul di Hitung Penjualan; setelah Tarik Data pada tanggal muat, HARUS muncul hanya di tanggal muat
        $tarikRes = app(\App\Services\AccountingService::class)->tarikPenjualanIklan($publishDate, $this->accountingUser->id);
        $this->assertTrue($tarikRes['success'], $tarikRes['message'] ?? '');

        $this->actingAs($this->accountingUser)
            ->get(route('accounting.iklan.hitung-penjualan', ['tanggal' => $orderDate]))
            ->assertOk()
            ->assertDontSee('FK-ONL-NODUP')
            ->assertDontSee('FK-PTV-NODUP');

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

    public function test_kasir_reopen_holds_inkaso_and_faktur_kpi_to_zero_and_releases_on_zero_receipt_repull(): void
    {
        $today = Carbon::today()->toDateString();
        $customer = Customer::create([
            'nama_customer' => 'CV Pelanggan Hold Kasir',
            'tipe'          => 'iklan',
            'alamat'        => 'Jl. Tentara Pelajar Tasikmalaya',
        ]);

        $koran = TransaksiKoran::create([
            'nofakturkoran'              => 'FK-HOLD-001',
            'nama_pemasangkoran'         => $customer->nama_customer,
            'alamat_pemasangkoran'       => 'Jl. Tentara Pelajar Tasikmalaya',
            'id_iklankoran'              => 1,
            'sales_iklankoran'           => 'FO',
            'tanggal_transaksikoran'     => $today,
            'tanggal_muatkoran'          => $today,
            'totaltagihan_transaksikoran'=> 1200000,
            'ppn_transaksikoran'         => 0,
            'jumlahbayar_transaksikoran' => 0,
            'piutang_transaksikoran'     => 1200000,
            'status_order'               => 'Menunggu_Bayar',
            'is_pulled_akuntansi'        => true,
        ]);

        $baselineFakturPiutang = (float) Faktur::where('kategori', 'iklan')->sum('sisa_piutang');
        $baselineInkasoPiutang = (float) Faktur::where('sisa_piutang', '>', 0)->sum('sisa_piutang');
        $baselineSirkPiutang = (float) Faktur::where('kategori', 'sirkulasi')->sum('sisa_piutang');

        $faktur = Faktur::create([
            'no_faktur'           => 'FK-HOLD-001',
            'customer_id'         => $customer->id,
            'kategori'            => 'iklan',
            'tipe_faktur'         => 'reguler',
            'tanggal_faktur'      => $today,
            'jatuh_tempo'         => $today,
            'total_tagihan'       => 1200000,
            'total_terbayar'      => 0,
            'sisa_piutang'        => 1200000,
            'status'              => 'belum_bayar',
            'status_bayar'        => 'belum_bayar',
            'is_pulled_akuntansi' => true,
            'created_by'          => $this->accountingUser->id,
        ]);

        $this->actingAs($this->kasirUser)->get(route('kasir.dashboard'))->assertOk();
        $shift = ShiftKasir::whereDate('tanggal_shift', $today)->orWhereDate('tgl_shift', $today)->latest('id')->firstOrFail();

        // Kasir input bayar DP 300rb -> Tutup Kas -> Accounting tarik pembayaran
        $this->actingAs($this->kasirUser)->post(route('kasir.penerimaan.iklan.store'), [
            'type'              => 'koran',
            'id'                => $koran->id,
            'nominal_bayar'     => 300000,
            'metode_pembayaran' => 'tunai',
        ])->assertSessionHas('success');

        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.closing.store'), ['pecahan_100k' => 3])->assertRedirect(route('kasir.dashboard'));
        $this->actingAs($this->accountingUser)->post(route('accounting.iklan.proses-hitung-pembayaran'), ['tanggal' => $today])->assertSessionHas('success');

        // Sebelum Buka Kas: Inkaso & Faktur melihat sisa piutang bertambah Rp 900.000
        $this->actingAs($this->fakturUser)->get(route('keuangan.faktur.index'))
            ->assertViewHas('totalPiutangSum', $baselineFakturPiutang + 900000.0)
            ->assertSee('FK-HOLD-001');
        $this->actingAs($this->fakturUser)->get(route('keuangan.inkaso.index'))
            ->assertViewHas('totalPiutangBerjalan', $baselineInkasoPiutang + 900000.0)
            ->assertSee('FK-HOLD-001');

        // Ajukan Buka Kas & Setujui
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.buka-kas.ajukan', $shift->id), ['alasan' => 'Input salah, pelanggan belum jadi bayar'])->assertSessionHas('success');
        $this->actingAs($this->accountingUser)->post(route('kasir.utilitas.buka-kas.setujui', $shift->id), ['catatan' => 'ACC Batal Bayar'])->assertSessionHas('success');

        // Saat dibuka: Kontribusi piutang FK-HOLD-001 pada Faktur & Inkaso menjadi 0 & FK-HOLD-001 ditahan
        $this->actingAs($this->fakturUser)->get(route('keuangan.faktur.index'))
            ->assertViewHas('totalPiutangSum', $baselineFakturPiutang)
            ->assertDontSee('FK-HOLD-001');
        $this->actingAs($this->fakturUser)->get(route('keuangan.inkaso.index'))
            ->assertViewHas('totalPiutangBerjalan', $baselineInkasoPiutang)
            ->assertDontSee('FK-HOLD-001')
            ->assertSee('Data Sedang Dibuka oleh Accounting');

        // Penagihan/pembayaran langsung pada faktur ditahan harus ditolak
        $this->actingAs($this->fakturUser)->post(route('keuangan.faktur.bayar', $faktur->id), [
            'nominal_bayar' => 100000,
            'tanggal_bayar' => $today,
            'metode_bayar'  => 'tunai',
        ])->assertSessionHas('error');

        $this->actingAs($this->fakturUser)->post(route('keuangan.inkaso.assign'), [
            'faktur_id'     => $faktur->id,
            'petugas_nama'  => 'Ahmad Supardi',
            'tanggal_tugas' => $today,
        ])->assertSessionHas('error');

        // Kasir void kuitansi tsb (jadi 0 bayar aktif hari ini) lalu Tutup Kas ulang
        $km = KasMasuk::where('no_faktur_ref', 'FK-HOLD-001')->firstOrFail();
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.koreksi.void', $km->id), [
            'tipe_dokumen' => 'KI',
            'alasan_void'  => 'Batal pembayaran karena cek ditolak klien',
        ])->assertSessionHas('success');
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.closing.store'), ['pecahan_100k' => 0])->assertRedirect(route('kasir.dashboard'));

        // Accounting konfirmasi tarik ulang (meski 0 bayar) -> status batal_dibuka selesai & FK-HOLD-001 muncul lagi dengan piutang penuh Rp 1.200.000
        $this->actingAs($this->accountingUser)->post(route('accounting.iklan.proses-hitung-pembayaran'), ['tanggal' => $today])->assertSessionHas('success');

        $this->actingAs($this->fakturUser)->get(route('keuangan.faktur.index'))
            ->assertViewHas('totalPiutangSum', $baselineFakturPiutang + 1200000.0)
            ->assertSee('FK-HOLD-001');
        $this->actingAs($this->fakturUser)->get(route('keuangan.inkaso.index'))
            ->assertViewHas('totalPiutangBerjalan', $baselineInkasoPiutang + 1200000.0)
            ->assertSee('FK-HOLD-001');
    }

    public function test_kasir_sirkulasi_multi_reopen_rolls_back_agen_piutang_reverses_suffixed_gl_and_respects_close_book(): void
    {
        $today = Carbon::today()->toDateString();
        $periode = substr($today, 0, 7);
        $baselineSirkPiutang = (float) Faktur::where('kategori', 'sirkulasi')->sum('sisa_piutang');

        $custSirk = Customer::create([
            'nama_customer' => 'Agen Multi Reopen Tasik',
            'tipe'          => 'sirkulasi',
            'alamat'        => 'Kota Tasikmalaya',
        ]);

        $agen = Agen::create([
            'kode_agen'     => '0098',
            'nama_agen'     => 'Agen Multi Reopen Tasik',
            'kategori'      => '11',
            'wilayah'       => 'Tasikmalaya',
            'jatah_default' => 100,
            'saldo_piutang' => 2000000,
            'status'        => 'aktif',
        ]);

        $fb = SirkulasiFakturBulanan::create([
            'no_faktur'            => 'FAK-SRK-REOPEN-01',
            'periode_bulan'        => $periode,
            'agen_id'              => $agen->id,
            'kode_agen'            => $agen->kode_agen,
            'nama_agen'            => $agen->nama_agen,
            'kategori_agen'        => '11',
            'wilayah'              => 'Tasikmalaya',
            'total_oplah_kirim'    => 1000,
            'total_retur_eks'      => 0,
            'oplah_bersih'         => 1000,
            'tarif_per_eks'        => 2000,
            'total_tagihan_kotor'  => 2000000,
            'total_potongan_retur' => 0,
            'total_tagihan_bersih' => 2000000,
            'total_terbayar'       => 0,
            'sisa_piutang'         => 2000000,
            'status_pembayaran'    => 'belum_lunas',
            'tanggal_faktur'       => $today,
            'jatuh_tempo'          => Carbon::today()->addDays(14)->toDateString(),
        ]);

        $fakturMaster = Faktur::create([
            'no_faktur'           => 'FAK-SRK-REOPEN-01',
            'customer_id'         => $custSirk->id,
            'kategori'            => 'sirkulasi',
            'tipe_faktur'         => 'reguler',
            'tanggal_faktur'      => $today,
            'jatuh_tempo'         => $today,
            'total_tagihan'       => 2000000,
            'total_terbayar'      => 0,
            'sisa_piutang'        => 2000000,
            'status'              => 'belum_bayar',
            'status_bayar'        => 'belum_bayar',
            'is_pulled_akuntansi' => true,
            'created_by'          => $this->accountingUser->id,
        ]);

        $this->actingAs($this->kasirUser)->get(route('kasir.dashboard'))->assertOk();
        $shift = ShiftKasir::whereDate('tanggal_shift', $today)->orWhereDate('tgl_shift', $today)->latest('id')->firstOrFail();

        // Siklus 1: Kasir terima Rp 500.000 -> Closing -> Accounting Tarik Setoran Sirkulasi
        $this->actingAs($this->kasirUser)->post(route('kasir.penerimaan.sirkulasi.store'), [
            'agen_id'           => $agen->id,
            'kode_agen'         => $agen->kode_agen,
            'periode'           => $periode,
            'no_faktur'         => $fb->no_faktur,
            'nominal_setoran'   => 500000,
            'metode_pembayaran' => 'tunai',
        ])->assertSessionHas('success');

        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.closing.store'), ['pecahan_100k' => 5])->assertRedirect(route('kasir.dashboard'));
        $this->actingAs($this->accountingUser)->post(route('accounting.sirkulasi.hitung-pembayaran.proses'), ['tanggal' => $today])->assertSessionHas('success');

        $agen->refresh();
        $fb->refresh();
        $fakturMaster->refresh();
        $this->assertEquals(1500000.0, (float) $agen->saldo_piutang);
        $this->assertEquals(500000.0, (float) $fb->total_terbayar);

        // Buka Kas Siklus 1 -> Saldo Agen & SirkulasiFakturBulanan harus kembali ke Rp 2.000.000 dan Faktur Sirkulasi tertahan (piutang = 0)
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.buka-kas.ajukan', $shift->id), ['alasan' => 'Koreksi setoran agen jadi Rp 800.000'])->assertSessionHas('success');
        $this->actingAs($this->accountingUser)->post(route('kasir.utilitas.buka-kas.setujui', $shift->id), ['catatan' => 'Reopen Sirkulasi 1'])->assertSessionHas('success');

        $agen->refresh();
        $fb->refresh();
        $this->assertEquals(2000000.0, (float) $agen->saldo_piutang);
        $this->assertEquals(0.0, (float) $fb->total_terbayar);
        $this->actingAs($this->fakturUser)->get(route('keuangan.faktur.sirkulasi.index'))
            ->assertViewHas('totalSirkulasiPiutang', $baselineSirkPiutang)
            ->assertDontSee('FAK-SRK-REOPEN-01');

        // Edit nominal setoran menjadi Rp 800.000 -> Tutup Kas -> Tarik ulang Accounting (membuat jurnal -B2)
        $kmSirk = KasMasuk::where('kode_agen_ref', '0098')->firstOrFail();
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.koreksi.update', $kmSirk->id), [
            'tipe_dokumen'   => 'KI',
            'alasan_koreksi' => 'Revisi nominal setoran agen menjadi 800rb',
            'jumlah_nominal' => 800000,
        ])->assertSessionHas('success');
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.closing.store'), ['pecahan_100k' => 8])->assertRedirect(route('kasir.dashboard'));
        $this->actingAs($this->accountingUser)->post(route('accounting.sirkulasi.hitung-pembayaran.proses'), ['tanggal' => $today])->assertSessionHas('success');

        $agen->refresh();
        $fb->refresh();
        $this->assertEquals(1200000.0, (float) $agen->saldo_piutang);
        $this->assertEquals(800000.0, (float) $fb->total_terbayar);
        $this->assertEquals(1200000.0, (float) $fb->sisa_piutang);

        $jurnalB2 = JurnalUmum::where('referensi', 'like', "SETOR-SIRK-{$today}%")
            ->whereNull('reversed_by_jurnal_id')
            ->latest('id')
            ->firstOrFail();
        $this->assertEquals(800000.0, (float) $jurnalB2->total_debet);

        // Buka Kas Siklus 2 -> harus membalik jurnal -B2 juga & mengembalikan piutang ke Rp 2.000.000
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.buka-kas.ajukan', $shift->id), ['alasan' => 'Uji reopen kedua kali'])->assertSessionHas('success');
        $this->actingAs($this->accountingUser)->post(route('kasir.utilitas.buka-kas.setujui', $shift->id), ['catatan' => 'Reopen Sirkulasi 2'])->assertSessionHas('success');

        $jurnalB2->refresh();
        $agen->refresh();
        $this->assertNotNull($jurnalB2->reversed_by_jurnal_id);
        $this->assertEquals(2000000.0, (float) $agen->saldo_piutang);

        // Tutup shift & uji Close Book mencegah pengajuan Buka Kas
        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.closing.store'), ['pecahan_100k' => 8])->assertRedirect(route('kasir.dashboard'));
        PeriodeAkuntansi::updateOrCreate(
            ['periode_key' => $periode],
            [
                'tahun'                => (int) substr($periode, 0, 4),
                'bulan'                => (int) substr($periode, 5, 2),
                'status'               => 'terkunci',
                'ditutup_oleh_user_id' => $this->accountingUser->id,
                'ditutup_pada'         => now(),
            ]
        );

        $this->actingAs($this->kasirUser)->post(route('kasir.utilitas.buka-kas.ajukan', $shift->id), [
            'alasan' => 'Coba buka saat close book',
        ])->assertSessionHas('error');
    }
}
