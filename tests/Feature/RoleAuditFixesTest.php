<?php

namespace Tests\Feature;

use App\Models\AsetTetap;
use App\Models\Customer;
use App\Models\Faktur;
use App\Models\JurnalUmum;
use App\Models\KasMasuk;
use App\Models\OrderJadwalMuat;
use App\Models\PaketIklan;
use App\Models\PembayaranFaktur;
use App\Models\SalesAe;
use App\Models\ShiftKasir;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\FakturQrService;
use App\Services\FakturSyncService;
use Carbon\Carbon;
use Database\Seeders\AkunPerkiraanSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->seed(AkunPerkiraanSeeder::class);
    }

    public function test_paket_iklan_three_channels_with_multi_terbit_bonus_and_faktur_sync(): void
    {
        $iklanUser = User::where('role', 'iklan')->firstOrFail();
        $kasirUser = User::where('role', 'kasir')->firstOrFail();
        $salesAe = SalesAe::firstOrCreate(
            ['kode_ae' => 'S01'],
            ['nama_ae' => 'Sales Test', 'jenis_kode' => 'STRUKTURAL', 'is_active' => true]
        );

        $d1 = Carbon::today()->addDays(2)->toDateString();
        $d2 = Carbon::today()->addDays(3)->toDateString();
        $d3 = Carbon::today()->addDays(4)->toDateString();

        $resp = $this->actingAs($iklanUser)->post(route('transaksipaket.store'), [
            'media_terpilih'   => ['CTK', 'ONL', 'PTV'],
            'kode_template'    => 'PKT_EKSKLUSIF',
            'nama_paket'       => 'Paket Kampanye 3 Media',
            'nama_pemasang'    => 'PT Sinergi Nusantara',
            'sales_ae_id'      => $salesAe->id,
            'jenis_pembayaran' => 'Kredit',
            'ctk_kategori_form'=> 'DISPLAY',
            'ctk_lebar_kolom'  => 2,
            'ctk_tinggi_mm'    => 100,
            'ctk_warna'        => 'BW',
            'ctk_tanggal_list' => "{$d1},{$d2},{$d3}",
            'ctk_harga_satuan' => 1000000,
            'onl_tanggal_list' => "{$d1},{$d2}",
            'onl_harga_satuan' => 500000,
            'ptv_tanggal_list' => "{$d1}",
            'ptv_harga_satuan' => 750000,
            'diskon_persen'    => 0,
            'diskon_nominal'   => 0,
            'komisi_persen'    => 10,
            'insentif_persen'  => 5,
            'jumlah_bayar'     => 0,
        ]);

        $resp->assertRedirect();
        $resp->assertSessionHasNoErrors();

        $paket = PaketIklan::with(['transaksiCetak', 'transaksiOnline', 'transaksiTv'])->latest('id')->firstOrFail();
        $this->assertNotNull($paket->transaksiCetak);
        $this->assertNotNull($paket->transaksiOnline);
        $this->assertNotNull($paket->transaksiTv);
        $this->assertGreaterThan(0, (int) $paket->komisi_nominal);
        $this->assertGreaterThan(0, (int) $paket->insentif_nominal);

        // Multi-terbit Cetak: Edisi #1 BERNILAI, Edisi #2 & #3 BONUS (nominal_muat = 0)
        $jadwal = OrderJadwalMuat::where('transaksi_id', $paket->transaksiCetak->id)
            ->orderBy('edisi_ke')
            ->get();
        $this->assertCount(3, $jadwal);
        $this->assertEquals('BERNILAI', $jadwal[0]->jenis_muat);
        $this->assertFalse((bool) $jadwal[0]->is_bonus);
        $this->assertGreaterThan(0, (float) $jadwal[0]->nominal_muat);
        $this->assertEquals('BONUS', $jadwal[1]->jenis_muat);
        $this->assertTrue((bool) $jadwal[1]->is_bonus);
        $this->assertEquals(0.0, (float) $jadwal[1]->nominal_muat);
        $this->assertEquals('BONUS', $jadwal[2]->jenis_muat);
        $this->assertTrue((bool) $jadwal[2]->is_bonus);
        $this->assertEquals(0.0, (float) $jadwal[2]->nominal_muat);

        // Harga satuan Online tidak mengalami double multiplication saat dibaca model
        $this->assertEquals(500000, (int) $paket->transaksiOnline->harga_transaksionline);
        $this->assertEquals(1000000, (int) $paket->transaksiOnline->nilai_brutto);

        // FakturSyncService mengalihkan sync anak ke Induk Paket, bukan membuat faktur anak terpisah
        $fCtk = FakturSyncService::syncFromTransaksi($paket->transaksiCetak, 'koran', false);
        $fOnl = FakturSyncService::syncFromTransaksi($paket->transaksiOnline, 'online', false);
        $fTv  = FakturSyncService::syncFromTransaksi($paket->transaksiTv, 'tv', false);

        $this->assertEquals($paket->nofaktur_paket, $fCtk->no_faktur);
        $this->assertEquals($paket->nofaktur_paket, $fOnl->no_faktur);
        $this->assertEquals($paket->nofaktur_paket, $fTv->no_faktur);
        $this->assertEquals((float) $paket->total_tagihan, (float) $fCtk->total_tagihan);
        $this->assertFalse(Faktur::where('no_faktur', $paket->transaksiCetak->nofakturkoran)->exists());
        $this->assertFalse(Faktur::where('no_faktur', $paket->transaksiOnline->nofakturonline)->exists());
        $this->assertFalse(Faktur::where('no_faktur', $paket->transaksiTv->nofakturpriangan)->exists());

        // Halaman Kasir Penerimaan Iklan tidak memunculkan anak paket secara terpisah, melainkan Induk Paket
        ShiftKasir::firstOrCreate(
            ['status' => 'open', 'tanggal_shift' => Carbon::today()->toDateString()],
            [
                'kasir_id'             => $kasirUser->id,
                'saldo_awal_fisik'     => 100000,
                'saldo_akhir_teoritis' => 100000,
                'waktu_buka'           => now(),
            ]
        );
        $kasirPage = $this->actingAs($kasirUser)->get(route('kasir.penerimaan.iklan'));
        $kasirPage->assertStatus(200);
        $kasirPage->assertSee($paket->nofaktur_paket);
        $kasirPage->assertDontSee($paket->transaksiCetak->nofakturkoran);
    }

    public function test_faktur_qr_parse_payload_and_sales_ae_generate_kode_route(): void
    {
        $iklanUser = User::where('role', 'iklan')->firstOrFail();

        SalesAe::create([
            'kode_ae'    => 'K09',
            'nama_ae'    => 'Koresponden Sembilan',
            'jenis_kode' => 'KORESPONDEN',
            'is_active'  => true,
        ]);

        // Route generate-kode harus membalas JSON kode berikutnya, bukan ter-intercept route resource
        $kodeResp = $this->actingAs($iklanUser)->getJson(route('sales-ae.generate-kode', ['jenis' => 'KORESPONDEN']));
        $kodeResp->assertStatus(200);
        $kodeResp->assertJsonStructure(['kode']);

        // Pastikan method alias FakturQrService::parseQrPayload bekerja untuk QR Paket
        $paket = PaketIklan::create([
            'nofaktur_paket'    => 'PKT/TEST/2026/001',
            'tanggal_transaksi' => Carbon::today()->toDateString(),
            'kode_template'     => 'CUSTOM',
            'nama_paket'        => 'Paket QR Test',
            'nama_pemasang'     => 'PT QR Test',
            'media_terpilih'    => ['CTK', 'ONL'],
            'nilai_brutto'      => 1000000,
            'diskon_persen'     => 0,
            'nilai_diskon'      => 0,
            'nilai_netto'       => 1000000,
            'ppn_persen'        => 11,
            'nilai_ppn'         => 110000,
            'total_tagihan'     => 1110000,
            'jumlah_bayar'      => 0,
            'piutang'           => 1110000,
            'jenis_pembayaran'  => 'Kredit',
            'status_order'      => 'Aktif',
        ]);

        $qr = FakturQrService::generate($paket, 'paket');
        $parsed = FakturQrService::parseQrPayload($qr->payload_qr);

        $this->assertTrue($parsed['valid']);
        $this->assertEquals('PKT/TEST/2026/001', $parsed['no_faktur']);
        $this->assertEquals($qr->id, $parsed['qr_id']);
    }

    public function test_posting_penyusutan_aset_tetap_succeeds_and_posts_balanced_gl(): void
    {
        $accountingUser = User::where('role', 'accounting')->firstOrFail();
        $service = app(AccountingService::class);
        $service->ensureSystemAccountsExist();

        AsetTetap::create([
            'kode'               => 'AST-TEST-01',
            'nama'               => 'Mesin Cetak Test',
            'kategori'           => 'Mesin Produksi',
            'tgl_perolehan'      => Carbon::now()->subMonths(2)->startOfMonth()->toDateString(),
            'harga_beli'         => 12000000,
            'tarif_susut'        => 25,
            'susut_tahunan'      => 3000000,
            'susut_bulanan'      => 250000,
            'kode_perkiraan_aset'=> '1.01.02.01.01.00.00001',
            'status'             => 'aktif',
        ]);

        $bulanLalu = Carbon::now()->subMonth()->format('Y-m');
        $resp = $this->actingAs($accountingUser)->post(route('accounting.beban.aset-tetap.penyusutan'), [
            'bulan' => $bulanLalu,
        ]);

        $resp->assertRedirect();
        $resp->assertSessionHas('success');

        $jurnal = JurnalUmum::where('referensi', "SUSUT-{$bulanLalu}")->firstOrFail();
        $this->assertEquals(250000.0, (float) $jurnal->total_debet);
        $this->assertEquals(250000.0, (float) $jurnal->total_kredit);
    }

    public function test_inkaso_desktop_store_setoran_sets_cicilan_and_prevents_double_deduction_on_gl_pull(): void
    {
        $keuanganUser = User::where('role', 'keuangan')->firstOrFail();
        $service = app(AccountingService::class);
        $service->ensureSystemAccountsExist();

        $customer = Customer::create([
            'nama_customer' => 'CV Pembayar Inkaso',
            'tipe'          => 'sirkulasi',
            'kota'          => 'Tasikmalaya',
        ]);

        $faktur = Faktur::create([
            'no_faktur'     => 'FAK-INK-DBL-01',
            'kategori'      => 'sirkulasi',
            'tipe_faktur'   => 'susulan',
            'customer_id'   => $customer->id,
            'tanggal_faktur'=> Carbon::today(),
            'jatuh_tempo'   => Carbon::today()->addDays(14),
            'total_tagihan' => 2000000,
            'total_terbayar'=> 0,
            'sisa_piutang'  => 2000000,
            'status'        => 'belum_bayar',
            'status_bayar'  => 'belum_bayar',
            'created_by'    => $keuanganUser->id,
        ]);

        $resp = $this->actingAs($keuanganUser)->post(route('keuangan.inkaso.setoran.store'), [
            'faktur_id'       => $faktur->id,
            'nominal_setoran' => 750000,
            'tanggal_bayar'   => Carbon::today()->toDateString(),
            'metode_bayar'    => 'tunai',
            'catatan'         => 'Cicilan 1',
        ]);

        $resp->assertRedirect();
        $resp->assertSessionHas('success');

        $faktur->refresh();
        $this->assertEquals('cicilan', $faktur->status);
        $this->assertEquals(750000.0, (float) $faktur->total_terbayar);
        $this->assertEquals(1250000.0, (float) $faktur->sisa_piutang);

        $km = KasMasuk::where('no_faktur_ref', 'FAK-INK-DBL-01')->firstOrFail();
        $this->assertNotEmpty($km->no_kuitansi_sementara);

        // Simulasi tarik Akuntansi memanggil applyPulledSirkulasiPayment -> tidak boleh memotong ulang
        $service->applyPulledSirkulasiPayment($km, Carbon::today()->toDateString());

        $faktur->refresh();
        $this->assertEquals(750000.0, (float) $faktur->total_terbayar);
        $this->assertEquals(1250000.0, (float) $faktur->sisa_piutang);
        $this->assertEquals(1, PembayaranFaktur::where('faktur_id', $faktur->id)->count());
    }

    public function test_kasir_iklan_table_view_only_and_piutang_updates_only_after_accounting_pull(): void
    {
        $kasirUser = User::where('role', 'kasir')->firstOrFail();
        $accountingUser = User::where('role', 'accounting')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $customer = Customer::create([
            'nama_customer' => 'PT Pemasang Iklan Sync',
            'tipe'          => 'iklan',
            'kota'          => 'Tasikmalaya',
        ]);

        $koran = TransaksiKoran::create([
            'nofakturkoran'               => 'FK-DEFER-001',
            'nama_pemasangkoran'          => 'PT Pemasang Iklan Sync',
            'alamat_pemasangkoran'        => 'Jl. HZ Mustofa Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'FO',
            'tanggal_transaksikoran'      => $today,
            'tanggal_muatkoran'           => $today,
            'judul_iklankoran'            => 'Iklan View-Only Sync',
            'harga_dasarkoran'            => 1000000,
            'diskon_transaksikoran'       => 0,
            'ppn_transaksikoran'          => 0,
            'totaltagihan_transaksikoran' => 1000000,
            'jumlahbayar_transaksikoran'  => 0,
            'piutang_transaksikoran'      => 1000000,
            'status_order'                => 'Menunggu_Bayar',
            'is_pulled_akuntansi'         => true,
        ]);

        $faktur = Faktur::create([
            'no_faktur'           => 'FK-DEFER-001',
            'kategori'            => 'iklan',
            'tipe_faktur'         => 'reguler',
            'customer_id'         => $customer->id,
            'tanggal_faktur'      => $today,
            'jatuh_tempo'         => Carbon::today()->addDays(14)->toDateString(),
            'total_tagihan'       => 1000000,
            'total_terbayar'      => 0,
            'sisa_piutang'        => 1000000,
            'status'              => 'belum_bayar',
            'status_bayar'        => 'belum_bayar',
            'is_pulled_akuntansi' => true,
            'created_by'          => $accountingUser->id,
        ]);

        $this->actingAs($kasirUser)->get(route('kasir.dashboard'))->assertOk();

        // 1. Kasir input pelunasan -> KasMasuk tersimpan (is_pulled_accounting = false),
        //    tetapi piutang resmi di TransaksiKoran & Faktur tetap utuh sebelum ditarik Akuntansi.
        $this->actingAs($kasirUser)->post(route('kasir.penerimaan.iklan.store'), [
            'type'              => 'koran',
            'id'                => $koran->id,
            'nominal_bayar'     => 1000000,
            'metode_pembayaran' => 'tunai',
        ])->assertSessionHas('success');

        $koran->refresh();
        $faktur->refresh();
        $this->assertEquals(0.0, (float) $koran->jumlahbayar_transaksikoran);
        $this->assertEquals(1000000.0, (float) $koran->piutang_transaksikoran);
        $this->assertEquals(0.0, (float) $faktur->total_terbayar);
        $this->assertEquals(1000000.0, (float) $faktur->sisa_piutang);
        $this->assertEquals('belum_bayar', $faktur->status);

        // Input ganda sebelum ditarik harus ditolak oleh validasi piutang efektif
        $this->actingAs($kasirUser)->post(route('kasir.penerimaan.iklan.store'), [
            'type'              => 'koran',
            'id'                => $koran->id,
            'nominal_bayar'     => 100000,
            'metode_pembayaran' => 'tunai',
        ])->assertSessionHas('error');

        // Halaman utama Iklan tetap view-only dan menampilkan status Belum Lunas + catatan belum ditarik
        $this->actingAs($kasirUser)->get(route('kasir.penerimaan.iklan'))
            ->assertOk()
            ->assertSee('Hanya View')
            ->assertSee('Status Piutang')
            ->assertSee('FK-DEFER-001')
            ->assertSee('(Belum ditarik)');

        // 2. Tutup Kas lalu Akuntansi tarik data -> piutang Faktur & TransaksiKoran resmi berubah menjadi Lunas
        $this->actingAs($kasirUser)->post(route('kasir.utilitas.closing.store'), [
            'pecahan_100k' => 10,
        ])->assertRedirect(route('kasir.dashboard'));

        $this->actingAs($accountingUser)->post(route('accounting.iklan.proses-hitung-pembayaran'), [
            'tanggal' => $today,
        ])->assertSessionHas('success');

        $koran->refresh();
        $faktur->refresh();
        $km = KasMasuk::where('no_faktur_ref', 'FK-DEFER-001')->firstOrFail();

        $this->assertTrue((bool) $km->is_pulled_accounting);
        $this->assertEquals(1000000.0, (float) $koran->jumlahbayar_transaksikoran);
        $this->assertEquals(0.0, (float) $koran->piutang_transaksikoran);
        $this->assertEquals('Lunas', $koran->status_order);
        $this->assertTrue((bool) $koran->siap_cair_kh_insentif);
        $this->assertEquals(1000000.0, (float) $faktur->total_terbayar);
        $this->assertEquals(0.0, (float) $faktur->sisa_piutang);
        $this->assertEquals('lunas', $faktur->status);

        $this->travel(1)->day();
        $this->actingAs($kasirUser)->get(route('kasir.dashboard'))->assertOk();
        $this->actingAs($kasirUser)->get(route('kasir.penerimaan.iklan', ['status_piutang' => 'lunas']))
            ->assertOk()
            ->assertSee('FK-DEFER-001');
    }
}
