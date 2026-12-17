<?php

namespace Tests\Feature;

use App\Models\Agen;
use App\Models\Customer;
use App\Models\Faktur;
use App\Models\KasMasuk;
use App\Models\PembayaranFaktur;
use App\Models\PenugasanInkaso;
use App\Models\SetoranInkasoLapangan;
use App\Models\ShiftKasir;
use App\Models\SirkulasiFakturBulanan;
use App\Models\User;
use Database\Seeders\AkunPerkiraanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirSirkulasiPiutangFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $kasirUser;

    private User $accountingUser;

    private User $inkasoUser;

    private ShiftKasir $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AkunPerkiraanSeeder::class);

        $this->kasirUser = User::factory()->create([
            'name' => 'Staf Kasir Sirkulasi',
            'role' => 'kasir',
        ]);

        $this->accountingUser = User::factory()->create([
            'name' => 'Staf Akuntansi',
            'role' => 'accounting',
        ]);

        $this->inkasoUser = User::factory()->create([
            'name' => 'Kolektor Lapangan',
            'role' => 'keuangan',
        ]);

        $this->shift = ShiftKasir::create([
            'kasir_id' => $this->kasirUser->id,
            'tanggal_shift' => now()->toDateString(),
            'tgl_shift' => now()->toDateString(),
            'saldo_awal_fisik' => 1000000,
            'total_ki' => 0,
            'total_ko' => 0,
            'saldo_akhir_teoritis' => 1000000,
            'total_masuk' => 0,
            'total_keluar' => 0,
            'saldo_akhir_fisik' => 1000000,
            'status' => 'open',
        ]);
    }

    public function test_penerimaan_sirkulasi_view_only_table_and_top_input_buttons(): void
    {
        Agen::create([
            'kode_agen' => 'AG-VIEW-001',
            'nama_agen' => 'Kios Koran View Only',
            'kategori' => '11',
            'rute_kode' => 'R-01',
            'wilayah' => 'Kota Tasikmalaya',
            'jatah_default' => 200,
            'plafon_piutang' => 10000000,
            'saldo_piutang' => 3500000,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->kasirUser)
            ->get(route('kasir.penerimaan.sirkulasi'));

        $response->assertStatus(200);
        $response->assertSee('Input Kas Masuk');
        $response->assertSee('Scan Setoran Inkaso');
        $response->assertSee('Hanya View');
        $response->assertSee('Kode Agen');
        $response->assertSee('Nama Agen');
        $response->assertSee('AG-VIEW-001');
        $response->assertSee('Kios Koran View Only');
        $response->assertSee(route('kasir.penerimaan.sirkulasi.riwayat', ['kodeAgen' => 'AG-VIEW-001']), false);

        // Tabel riwayat tidak tampil langsung di halaman index (pindah ke halaman khusus per kode agen)
        $response->assertDontSee('Riwayat Pembayaran (Data Kas Masuk Agen)');

        // Tabel daftar piutang agen tidak boleh punya aksi ubah / hapus / input setoran di baris
        $response->assertDontSee('Aksi Setor');
        $response->assertDontSee('openSirkulasiModal(');
        $response->assertDontSee('>Edit<', false);
        $response->assertDontSee('>Hapus<', false);
    }

    public function test_lookup_agen_by_kode_agen_and_manual_mode_candidates(): void
    {
        Agen::create([
            'kode_agen' => 'AG-11-001',
            'nama_agen' => 'Kios Koran Test A',
            'kategori' => '11',
            'rute_kode' => 'R-01',
            'wilayah' => 'Kota Tasikmalaya',
            'jatah_default' => 450,
            'plafon_piutang' => 15000000,
            'saldo_piutang' => 3850000,
            'status' => 'aktif',
        ]);

        Agen::create([
            'kode_agen' => 'AG-11-002',
            'nama_agen' => 'Agen Test B',
            'kategori' => '11',
            'rute_kode' => 'R-02',
            'wilayah' => 'Kab. Ciamis',
            'jatah_default' => 300,
            'plafon_piutang' => 12000000,
            'saldo_piutang' => 2500000,
            'status' => 'aktif',
        ]);

        // 1. Lookup exact kode_agen (case-insensitive)
        $exactResponse = $this->actingAs($this->kasirUser)->getJson(
            route('kasir.api.scan-sirkulasi', [
                'barcode' => 'ag-11-001',
                'mode' => 'manual',
                'periode' => now()->format('Y-m'),
            ])
        );

        $exactResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.kode_agen', 'AG-11-001')
            ->assertJsonPath('data.nama_agen', 'Kios Koran Test A')
            ->assertJsonPath('data.next_pembayaran_ke', 1)
            ->assertJsonPath('data.pending_unpulled_total', 0);

        $this->assertNotEmpty($exactResponse->json('data.default_keterangan'));

        // 2. Lookup partial kode_agen pada mode manual mengembalikan daftar kandidat
        $partialResponse = $this->actingAs($this->kasirUser)->getJson(
            route('kasir.api.scan-sirkulasi', [
                'barcode' => 'AG-11-',
                'mode' => 'manual',
                'periode' => now()->format('Y-m'),
            ])
        );

        $partialResponse->assertStatus(200)
            ->assertJsonPath('success', false)
            ->assertJsonPath('multiple', true);

        $this->assertGreaterThanOrEqual(2, count($partialResponse->json('candidates')));
    }

    public function test_multiple_payments_by_kode_agen_stay_in_history_until_accounting_pulls(): void
    {
        $periode = now()->format('Y-m');

        $agen = Agen::create([
            'kode_agen' => 'AG-11-777',
            'nama_agen' => 'Agen Multi Angsuran',
            'kategori' => '11',
            'rute_kode' => 'R-05',
            'wilayah' => 'Kab. Garut',
            'jatah_default' => 500,
            'plafon_piutang' => 10000000,
            'saldo_piutang' => 5000000,
            'status' => 'aktif',
        ]);

        $fakturBulanan = SirkulasiFakturBulanan::create([
            'no_faktur' => 'FK-SIR-'.now()->format('Ym').'-0777',
            'periode_bulan' => $periode,
            'agen_id' => $agen->id,
            'kode_agen' => $agen->kode_agen,
            'nama_agen' => $agen->nama_agen,
            'kategori_agen' => '11',
            'wilayah' => $agen->wilayah,
            'total_oplah_kirim' => 2500,
            'total_retur_eks' => 0,
            'oplah_bersih' => 2500,
            'tarif_per_eks' => 2000,
            'total_tagihan_kotor' => 5000000,
            'total_potongan_retur' => 0,
            'total_tagihan_bersih' => 5000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 5000000,
            'status_pembayaran' => 'belum_lunas',
            'tanggal_faktur' => now()->startOfMonth()->toDateString(),
            'jatuh_tempo' => now()->endOfMonth()->toDateString(),
        ]);

        // 1. Pembayaran pertama Rp 400.000 hanya via kode_agen
        $pay1 = $this->actingAs($this->kasirUser)->post(route('kasir.penerimaan.sirkulasi.store'), [
            'kode_agen' => 'AG-11-777',
            'nominal_setoran' => 400000,
            'metode_pembayaran' => 'tunai',
            'periode' => $periode,
            'keterangan' => 'Pembayaran pertama agen 777',
        ]);
        $pay1->assertRedirect();
        $pay1->assertSessionMissing('error');

        // Cek saldo agen & faktur BELUM berubah
        $agen->refresh();
        $fakturBulanan->refresh();
        $this->assertEquals(5000000.0, (float) $agen->saldo_piutang);
        $this->assertEquals(5000000.0, (float) $fakturBulanan->sisa_piutang);

        // Cek lookup API menampilkan antrean belum ditarik + pembayaran ke-2
        $lookupAfterPay1 = $this->actingAs($this->kasirUser)->getJson(
            route('kasir.api.scan-sirkulasi', [
                'barcode' => 'AG-11-777',
                'mode' => 'manual',
                'periode' => $periode,
            ])
        );
        $lookupAfterPay1->assertStatus(200)
            ->assertJsonPath('data.pending_unpulled_total', 400000)
            ->assertJsonPath('data.pending_unpulled_count', 1)
            ->assertJsonPath('data.next_pembayaran_ke', 2)
            ->assertJsonPath('data.saldo_piutang', 5000000);

        // 2. Pembayaran kedua Rp 3.000.000
        $pay2 = $this->actingAs($this->kasirUser)->post(route('kasir.penerimaan.sirkulasi.store'), [
            'kode_agen' => 'AG-11-777',
            'nominal_setoran' => 3000000,
            'metode_pembayaran' => 'transfer',
            'bank_tujuan' => 'Bank BJB Giro 6270',
            'periode' => $periode,
            'keterangan' => 'Pembayaran kedua agen 777',
        ]);
        $pay2->assertRedirect();
        $pay2->assertSessionMissing('error');

        // Kedua input tersimpan sebagai KasMasuk unpulled, namun tabel piutang tetap Rp 5.000.000
        $kasMasuks = KasMasuk::where('kode_agen_ref', 'AG-11-777')
            ->where('tipe_transaksi', 'sirkulasi')
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $kasMasuks);
        $this->assertFalse((bool) $kasMasuks[0]->is_pulled_accounting);
        $this->assertFalse((bool) $kasMasuks[1]->is_pulled_accounting);

        $agen->refresh();
        $fakturBulanan->refresh();
        $this->assertEquals(5000000.0, (float) $agen->saldo_piutang);
        $this->assertEquals(5000000.0, (float) $fakturBulanan->sisa_piutang);

        // Halaman index tetap menampilkan piutang Rp 5.000.000, sedangkan halaman riwayat per kode agen menampilkan ke-1 & ke-2 (Belum Ditarik Akuntansi)
        $indexBeforePull = $this->actingAs($this->kasirUser)
            ->get(route('kasir.penerimaan.sirkulasi', ['bulan' => $periode]));
        $indexBeforePull->assertStatus(200);
        $indexBeforePull->assertSee('5.000.000');
        $indexBeforePull->assertDontSee('Riwayat Pembayaran (Data Kas Masuk Agen)');

        $beforePullHistory = $this->actingAs($this->kasirUser)
            ->get(route('kasir.penerimaan.sirkulasi.riwayat', ['kodeAgen' => 'AG-11-777', 'bulan' => $periode]));
        $beforePullHistory->assertStatus(200);
        $beforePullHistory->assertSee('Pembayaran ke-1');
        $beforePullHistory->assertSee('Pembayaran ke-2');
        $beforePullHistory->assertSee('400.000');
        $beforePullHistory->assertSee('3.000.000');
        $beforePullHistory->assertSee('Belum Ditarik Akuntansi');

        // 3. Tutup shift kasir & Akuntansi menarik data kas masuk sirkulasi
        ShiftKasir::query()->update(['status' => 'closed']);

        $pullResponse = $this->actingAs($this->accountingUser)->post(
            route('accounting.sirkulasi.hitung-pembayaran.proses'),
            ['tanggal' => now()->toDateString()]
        );
        $pullResponse->assertRedirect();
        $pullResponse->assertSessionMissing('error');

        // Setelah ditarik Akuntansi, kedua kas masuk flagged pulled dan piutang berkurang Rp 3.400.000 -> Rp 1.600.000
        $kasMasuks[0]->refresh();
        $kasMasuks[1]->refresh();
        $agen->refresh();
        $fakturBulanan->refresh();

        $this->assertTrue((bool) $kasMasuks[0]->is_pulled_accounting);
        $this->assertTrue((bool) $kasMasuks[1]->is_pulled_accounting);
        $this->assertEquals(1600000.0, (float) $agen->saldo_piutang);
        $this->assertEquals(3400000.0, (float) $fakturBulanan->total_terbayar);
        $this->assertEquals(1600000.0, (float) $fakturBulanan->sisa_piutang);
        $this->assertEquals('sebagian', $fakturBulanan->status_pembayaran);

        // Halaman Akuntansi menampilkan status Sudah Ditarik, dan setelah shift kasir dibuka kembali tabel kasir menampilkan saldo terbaru
        $accountingView = $this->actingAs($this->accountingUser)
            ->get(route('accounting.sirkulasi.hitung-pembayaran', ['tanggal' => now()->toDateString()]));
        $accountingView->assertStatus(200);
        $accountingView->assertSee('Sudah Ditarik');

        ShiftKasir::query()->update(['status' => 'open', 'reopen_status' => 'approved']);

        $afterPullIndex = $this->actingAs($this->kasirUser)
            ->get(route('kasir.penerimaan.sirkulasi', ['bulan' => $periode]));
        $afterPullIndex->assertStatus(200);
        $afterPullIndex->assertSee('1.600.000');

        $afterPullHistory = $this->actingAs($this->kasirUser)
            ->get(route('kasir.penerimaan.sirkulasi.riwayat', ['kodeAgen' => 'AG-11-777', 'bulan' => $periode]));
        $afterPullHistory->assertStatus(200);
        $afterPullHistory->assertSee('Sudah Ditarik Akuntansi');
        $afterPullHistory->assertSee('1.600.000');
    }

    public function test_void_unpulled_sirkulasi_payment_does_not_restore_undeducted_saldo_piutang(): void
    {
        $agen = Agen::create([
            'kode_agen' => 'AG-11-888',
            'nama_agen' => 'Agen Void Test',
            'kategori' => '11',
            'rute_kode' => 'R-08',
            'wilayah' => 'Kota Banjar',
            'jatah_default' => 150,
            'plafon_piutang' => 5000000,
            'saldo_piutang' => 2000000,
            'status' => 'aktif',
        ]);

        $this->actingAs($this->kasirUser)->post(route('kasir.penerimaan.sirkulasi.store'), [
            'kode_agen' => 'AG-11-888',
            'nominal_setoran' => 500000,
            'metode_pembayaran' => 'tunai',
            'periode' => now()->format('Y-m'),
        ])->assertSessionMissing('error');

        $kasMasuk = KasMasuk::where('kode_agen_ref', 'AG-11-888')->latest('id')->first();
        $this->assertNotNull($kasMasuk);
        $this->assertFalse((bool) $kasMasuk->is_pulled_accounting);

        $agen->refresh();
        $this->assertEquals(2000000.0, (float) $agen->saldo_piutang);

        $voidResponse = $this->actingAs($this->kasirUser)->post(
            route('kasir.utilitas.koreksi.void', $kasMasuk->id),
            [
                'tipe_dokumen' => 'KI',
                'alasan_void' => 'Salah input nominal setoran agen',
            ]
        );
        $voidResponse->assertRedirect();
        $voidResponse->assertSessionMissing('error');

        $kasMasuk->refresh();
        $agen->refresh();

        $this->assertTrue((bool) $kasMasuk->status_void);
        $this->assertEquals(2000000.0, (float) $agen->saldo_piutang);
    }

    public function test_approve_bsk_inkaso_for_sirkulasi_defers_agen_and_faktur_bulanan_until_accounting_pull(): void
    {
        $periode = now()->format('Y-m');
        $noFaktur = 'FK-SIR-'.now()->format('Ym').'-0999';

        $customer = Customer::create([
            'nama_customer' => 'Agen Inkaso BSK Test',
            'identitas' => 'AG-11-999',
            'no_telepon' => '081200009999',
            'alamat' => 'Jl. Raya Ciamis No. 99',
            'kota' => 'Kab. Ciamis',
            'tipe' => 'sirkulasi',
        ]);

        $agen = Agen::create([
            'kode_agen' => 'AG-11-999',
            'nama_agen' => 'Agen Inkaso BSK Test',
            'kategori' => '11',
            'rute_kode' => 'R-09',
            'wilayah' => 'Kab. Ciamis',
            'jatah_default' => 400,
            'plafon_piutang' => 10000000,
            'saldo_piutang' => 4000000,
            'status' => 'aktif',
        ]);

        $fakturBulanan = SirkulasiFakturBulanan::create([
            'no_faktur' => $noFaktur,
            'periode_bulan' => $periode,
            'agen_id' => $agen->id,
            'kode_agen' => $agen->kode_agen,
            'nama_agen' => $agen->nama_agen,
            'kategori_agen' => '11',
            'wilayah' => $agen->wilayah,
            'total_oplah_kirim' => 2000,
            'total_retur_eks' => 0,
            'oplah_bersih' => 2000,
            'tarif_per_eks' => 2000,
            'total_tagihan_kotor' => 4000000,
            'total_potongan_retur' => 0,
            'total_tagihan_bersih' => 4000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 4000000,
            'status_pembayaran' => 'belum_lunas',
            'tanggal_faktur' => now()->startOfMonth()->toDateString(),
            'jatuh_tempo' => now()->endOfMonth()->toDateString(),
        ]);

        $faktur = Faktur::create([
            'no_faktur' => $noFaktur,
            'customer_id' => $customer->id,
            'kategori' => 'sirkulasi',
            'tanggal_faktur' => now()->startOfMonth()->toDateString(),
            'jatuh_tempo' => now()->endOfMonth()->toDateString(),
            'total_tagihan' => 4000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 4000000,
            'status' => 'belum_bayar',
            'created_by' => $this->accountingUser->id,
        ]);

        $penugasan = PenugasanInkaso::create([
            'no_tugas' => 'TGS-TEST-999',
            'faktur_id' => $faktur->id,
            'petugas_id' => $this->inkasoUser->id,
            'nama_petugas' => $this->inkasoUser->name,
            'tanggal_tugas' => now()->toDateString(),
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'berjalan',
        ]);

        $setoran = SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-TEST-001',
            'penugasan_id' => $penugasan->id,
            'faktur_id' => $faktur->id,
            'petugas_id' => $this->inkasoUser->id,
            'nama_pembayar' => $agen->nama_agen,
            'nominal_titipan' => 1500000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Cicilan ke-1 lapangan agen 999',
            'barcode_token' => 'BSK-TEST-001',
            'waktu_terima_lapangan' => now(),
            'status_approval' => 'pending',
        ]);

        // 1. Kasir menyetujui setoran BSK Inkaso
        $approveResponse = $this->actingAs($this->kasirUser)->post(
            route('kasir.penerimaan.inkaso.approve', $setoran->id)
        );
        $approveResponse->assertRedirect();
        $approveResponse->assertSessionMissing('error');

        $setoran->refresh();
        $agen->refresh();
        $fakturBulanan->refresh();
        $faktur->refresh();

        $this->assertEquals('approved', $setoran->status_approval);
        $kasMasuk = KasMasuk::find($setoran->kas_masuk_id);
        $this->assertNotNull($kasMasuk);
        $this->assertEquals($agen->id, (int) $kasMasuk->ref_id);
        $this->assertEquals('AG-11-999', $kasMasuk->kode_agen_ref);
        $this->assertFalse((bool) $kasMasuk->is_pulled_accounting);
        $this->assertFalse(PembayaranFaktur::where('no_kwitansi', $kasMasuk->no_kuitansi)->exists());

        // Saat BSK baru disetujui Kasir: master Agen, SirkulasiFakturBulanan, dan Faktur BELUM berkurang
        $this->assertEquals(4000000.0, (float) $agen->saldo_piutang);
        $this->assertEquals(4000000.0, (float) $fakturBulanan->sisa_piutang);
        $this->assertEquals(4000000.0, (float) $faktur->sisa_piutang);

        // 2. Tutup shift & Akuntansi menarik data kas masuk sirkulasi
        ShiftKasir::query()->update(['status' => 'closed']);

        $pullResponse = $this->actingAs($this->accountingUser)->post(
            route('accounting.sirkulasi.hitung-pembayaran.proses'),
            ['tanggal' => now()->toDateString()]
        );
        $pullResponse->assertRedirect();
        $pullResponse->assertSessionMissing('error');

        $kasMasuk->refresh();
        $agen->refresh();
        $fakturBulanan->refresh();
        $faktur->refresh();

        $this->assertTrue((bool) $kasMasuk->is_pulled_accounting);
        $this->assertEquals(2500000.0, (float) $agen->saldo_piutang);
        $this->assertEquals(1500000.0, (float) $fakturBulanan->total_terbayar);
        $this->assertEquals(2500000.0, (float) $fakturBulanan->sisa_piutang);
        $this->assertEquals('sebagian', $fakturBulanan->status_pembayaran);

        // Pastikan Faktur master tidak terpotong dua kali (tetap 2.500.000, bukan 1.000.000)
        $this->assertEquals(2500000.0, (float) $faktur->sisa_piutang);
        $this->assertTrue((bool) $faktur->is_pulled_akuntansi);
    }

    public function test_scan_and_approve_bsk_inkaso_immediately_displays_data_in_kasir_sirkulasi(): void
    {
        $prevMonthDate = now()->subMonth()->startOfMonth();
        $noFaktur = 'FK-SIR-'.$prevMonthDate->format('Ym').'-0555';

        // Customer memakai prefix AGN- seperti yang dibuat saat generate faktur bulanan
        $customer = Customer::create([
            'nama_customer' => 'Agen Prior Month Nama Beda',
            'identitas' => 'AGN-AG-11-555',
            'no_telepon' => '081200005555',
            'alamat' => 'Jl. Cihideung No. 55',
            'kota' => 'Kota Tasikmalaya',
            'tipe' => 'sirkulasi',
        ]);

        $agen = Agen::create([
            'kode_agen' => 'AG-11-555',
            'nama_agen' => 'Toko Koran Harapan 555',
            'kategori' => '11',
            'rute_kode' => 'R-05',
            'wilayah' => 'Kota Tasikmalaya',
            'jatah_default' => 250,
            'plafon_piutang' => 8000000,
            'saldo_piutang' => 2750000,
            'status' => 'aktif',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => $noFaktur,
            'customer_id' => $customer->id,
            'kategori' => 'sirkulasi',
            'tanggal_faktur' => $prevMonthDate->toDateString(),
            'jatuh_tempo' => $prevMonthDate->copy()->endOfMonth()->toDateString(),
            'total_tagihan' => 2750000,
            'total_terbayar' => 0,
            'sisa_piutang' => 2750000,
            'status' => 'belum_bayar',
            'created_by' => $this->accountingUser->id,
        ]);

        $penugasan = PenugasanInkaso::create([
            'no_tugas' => 'TGS-TEST-555',
            'faktur_id' => $faktur->id,
            'petugas_id' => $this->inkasoUser->id,
            'nama_petugas' => $this->inkasoUser->name,
            'tanggal_tugas' => now()->toDateString(),
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'berjalan',
        ]);

        $setoran = SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-INK-20261211-0555',
            'penugasan_id' => $penugasan->id,
            'faktur_id' => $faktur->id,
            'petugas_id' => $this->inkasoUser->id,
            'nama_pembayar' => $customer->nama_customer,
            'nominal_titipan' => 1250000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Setoran lapangan koran agen 555',
            'barcode_token' => 'BSK-INK-20261211-0555',
            'waktu_terima_lapangan' => now(),
            'status_approval' => 'pending',
        ]);

        // 1. Scan API BSK (case-insensitive) mengembalikan kode_agen & wilayah meski customer pakai prefix AGN-
        $scanResponse = $this->actingAs($this->kasirUser)->getJson(
            route('kasir.api.scan-bsk', 'bsk-ink-20261211-0555')
        );
        $scanResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.no_bsk', 'BSK-INK-20261211-0555')
            ->assertJsonPath('data.kode_agen', 'AG-11-555')
            ->assertJsonPath('data.nama_pembayar', 'Toko Koran Harapan 555')
            ->assertJsonPath('data.wilayah', 'Kota Tasikmalaya');

        // 2. Kasir dari halaman Input Setoran Koran Agen menyetujui BSK hasil scan
        $approveResponse = $this->actingAs($this->kasirUser)
            ->from(route('kasir.penerimaan.sirkulasi'))
            ->post(route('kasir.penerimaan.inkaso.approve', $setoran->id), [
                'catatan_kasir' => 'Uang fisik pas diterima kasir.',
            ]);

        $approveResponse->assertRedirect(route('kasir.penerimaan.sirkulasi'));
        $approveResponse->assertSessionHas('cetak_sirkulasi');
        $approveResponse->assertSessionHas('highlight_kas_masuk_id');

        $setoran->refresh();
        $kasMasuk = KasMasuk::find($setoran->kas_masuk_id);
        $this->assertNotNull($kasMasuk);
        $this->assertEquals($agen->id, (int) $kasMasuk->ref_id);
        $this->assertEquals('AG-11-555', $kasMasuk->kode_agen_ref);

        // 3. Halaman Input Setoran Koran Agen ringkas tanpa menu sidebar tambahan & menyediakan 1 tombol notif Approve Inkaso
        $indexResponse = $this->actingAs($this->kasirUser)
            ->get(route('kasir.penerimaan.sirkulasi'));

        $indexResponse->assertStatus(200)
            ->assertDontSee('Setoran Inkaso (Scan BSK)')
            ->assertSee('Approve Inkaso')
            ->assertSee(route('kasir.penerimaan.sirkulasi.approve-inkaso'))
            ->assertDontSee('Riwayat Pembayaran (Data Kas Masuk Agen)');

        // Tunggu Approve dan Riwayat Approve tampil dalam 1 halaman di /kasir/penerimaan/sirkulasi/approve-inkaso
        $riwayatPage = $this->actingAs($this->kasirUser)
            ->get(route('kasir.penerimaan.sirkulasi.approve-inkaso'));
        $riwayatPage->assertStatus(200)
            ->assertSee('Tunggu Approve')
            ->assertSee('Riwayat Approve')
            ->assertSee('BSK-INK-20261211-0555')
            ->assertSee($kasMasuk->no_kuitansi)
            ->assertSee('Toko Koran Harapan 555')
            ->assertSee('1.250.000')
            ->assertSee('Menunggu Tarik Akuntansi');
    }

    public function test_scan_multiple_bsk_into_table_queue_then_batch_approve(): void
    {
        $agen1 = Agen::create([
            'kode_agen' => 'AG-11-601',
            'nama_agen' => 'Agen Koran Utama Cihideung',
            'kategori' => '11',
            'rute_kode' => 'R-01',
            'wilayah' => 'Kota Tasikmalaya',
            'jatah_default' => 200,
            'plafon_piutang' => 5000000,
            'saldo_piutang' => 1500000,
            'status' => 'aktif',
        ]);

        $agen2 = Agen::create([
            'kode_agen' => 'AG-11-602',
            'nama_agen' => 'Agen Koran Indihiang',
            'kategori' => '11',
            'rute_kode' => 'R-02',
            'wilayah' => 'Kota Tasikmalaya',
            'jatah_default' => 150,
            'plafon_piutang' => 4000000,
            'saldo_piutang' => 800000,
            'status' => 'aktif',
        ]);

        $cust1 = Customer::create([
            'nama_customer' => $agen1->nama_agen,
            'identitas' => 'AGN-' . $agen1->kode_agen,
            'tipe' => 'sirkulasi',
            'kota' => 'Kota Tasikmalaya',
        ]);
        $cust2 = Customer::create([
            'nama_customer' => $agen2->nama_agen,
            'identitas' => 'AGN-' . $agen2->kode_agen,
            'tipe' => 'sirkulasi',
            'kota' => 'Kota Tasikmalaya',
        ]);

        $faktur1 = Faktur::create([
            'no_faktur' => 'INV-SRK-SUS-202610-001',
            'customer_id' => $cust1->id,
            'kategori' => 'sirkulasi',
            'tanggal_faktur' => now()->toDateString(),
            'jatuh_tempo' => now()->addDays(14)->toDateString(),
            'total_tagihan' => 1500000,
            'total_terbayar' => 0,
            'sisa_piutang' => 1500000,
            'status' => 'belum_bayar',
            'created_by' => $this->accountingUser->id,
        ]);

        $faktur2 = Faktur::create([
            'no_faktur' => 'INV-SRK-SUS-202610-002',
            'customer_id' => $cust2->id,
            'kategori' => 'sirkulasi',
            'tanggal_faktur' => now()->toDateString(),
            'jatuh_tempo' => now()->addDays(14)->toDateString(),
            'total_tagihan' => 800000,
            'total_terbayar' => 0,
            'sisa_piutang' => 800000,
            'status' => 'belum_bayar',
            'created_by' => $this->accountingUser->id,
        ]);

        $setoran1 = SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-INK-20261211-0601',
            'faktur_id' => $faktur1->id,
            'petugas_id' => $this->inkasoUser->id,
            'nama_pembayar' => $agen1->nama_agen,
            'nominal_titipan' => 1000000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Pembayaran pertama',
            'barcode_token' => 'BSK-INK-20261211-0601',
            'waktu_terima_lapangan' => now(),
            'status_approval' => 'pending',
        ]);

        $setoran2 = SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-INK-20261211-0602',
            'faktur_id' => $faktur2->id,
            'petugas_id' => $this->inkasoUser->id,
            'nama_pembayar' => $agen2->nama_agen,
            'nominal_titipan' => 500000,
            'metode_bayar' => 'transfer',
            'keterangan_angsuran' => 'Transfer agen indihiang',
            'barcode_token' => 'BSK-INK-20261211-0602',
            'waktu_terima_lapangan' => now(),
            'status_approval' => 'pending',
        ]);

        // 1. Scan pertama & kedua hanya masuk ke antrean tabel (BELUM approve)
        $stage1 = $this->actingAs($this->kasirUser)->postJson(route('kasir.penerimaan.inkaso.scan-queue'), [
            'token' => 'BSK-INK-20261211-0601',
        ]);
        $stage1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('already_staged', false)
            ->assertJsonPath('data.no_bsk', 'BSK-INK-20261211-0601')
            ->assertJsonPath('data.kode_agen', 'AG-11-601');

        $stage2 = $this->actingAs($this->kasirUser)->postJson(route('kasir.penerimaan.inkaso.scan-queue'), [
            'token' => 'BSK-INK-20261211-0602',
        ]);
        $stage2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('already_staged', false)
            ->assertJsonPath('data.no_bsk', 'BSK-INK-20261211-0602');

        // Scan ulang BSK yang masih pending terdeteksi already_staged
        $stageDup = $this->actingAs($this->kasirUser)->postJson(route('kasir.penerimaan.inkaso.scan-queue'), [
            'token' => 'BSK-INK-20261211-0601',
        ]);
        $stageDup->assertStatus(200)->assertJsonPath('already_staged', true);

        $setoran1->refresh();
        $setoran2->refresh();
        $this->assertEquals('pending', $setoran1->status_approval);
        $this->assertEquals('pending', $setoran2->status_approval);
        $this->assertNotNull($setoran1->scanned_at);
        $this->assertNotNull($setoran2->scanned_at);

        // 2. Kedua BSK muncul di halaman khusus Tunggu Approve Inkaso sebelum di-approve (tidak memenuhi halaman utama)
        $pageBeforeApprove = $this->actingAs($this->kasirUser)->get(route('kasir.penerimaan.inkaso', ['tab' => 'antrean']));
        $pageBeforeApprove->assertStatus(200);
        $pageBeforeApprove->assertSee('Tunggu Approve');
        $pageBeforeApprove->assertSee('BSK-INK-20261211-0601');
        $pageBeforeApprove->assertSee('BSK-INK-20261211-0602');

        // 3. Test unstage (keluarkan tanpa menolak) lalu scan lagi
        $this->actingAs($this->kasirUser)
            ->deleteJson(route('kasir.penerimaan.inkaso.unstage', $setoran2->id))
            ->assertStatus(200)
            ->assertJsonPath('success', true);
        $setoran2->refresh();
        $this->assertNull($setoran2->scanned_at);
        $this->assertEquals('pending', $setoran2->status_approval);

        $this->actingAs($this->kasirUser)->postJson(route('kasir.penerimaan.inkaso.scan-queue'), [
            'token' => 'BSK-INK-20261211-0602',
        ])->assertStatus(200);

        // 4. Approve sekaligus setelah cek & analisis
        $batchApprove = $this->actingAs($this->kasirUser)
            ->from(route('kasir.penerimaan.sirkulasi'))
            ->post(route('kasir.penerimaan.inkaso.approve-batch'), [
                'setoran_ids' => [$setoran1->id, $setoran2->id],
                'catatan_kasir' => 'Uang fisik dan transfer terverifikasi cocok.',
            ]);

        $batchApprove->assertRedirect(route('kasir.penerimaan.sirkulasi'));
        $batchApprove->assertSessionHas('success');
        $batchApprove->assertSessionHas('highlight_kas_masuk_ids');

        $setoran1->refresh();
        $setoran2->refresh();
        $faktur1->refresh();
        $faktur2->refresh();

        $this->assertEquals('approved', $setoran1->status_approval);
        $this->assertEquals('approved', $setoran2->status_approval);
        // Sebelum Tutup Kasir & Tarik Akuntansi, piutang Faktur BELUM berkurang
        $this->assertEquals(1500000.0, (float) $faktur1->sisa_piutang);
        $this->assertEquals(800000.0, (float) $faktur2->sisa_piutang);

        $km1 = KasMasuk::find($setoran1->kas_masuk_id);
        $km2 = KasMasuk::find($setoran2->kas_masuk_id);
        $this->assertNotNull($km1);
        $this->assertNotNull($km2);

        $riwayatApprove = $this->actingAs($this->kasirUser)->get(route('kasir.penerimaan.inkaso', ['tab' => 'riwayat']));
        $riwayatApprove->assertStatus(200);
        $riwayatApprove->assertSee($km1->no_kuitansi);
        $riwayatApprove->assertSee($km2->no_kuitansi);
        $riwayatApprove->assertSee('1.000.000');
        $riwayatApprove->assertSee('500.000');
    }
}
