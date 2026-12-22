<?php

namespace Tests\Feature;

use App\Models\Agen;
use App\Models\AkunPerkiraan;
use App\Models\AuditLogAkuntansi;
use App\Models\JurnalUmum;
use App\Models\KasKeluar;
use App\Models\MemoUnlock;
use App\Models\PeriodeAkuntansi;
use App\Models\SistemConfig;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AccountingDashboardAndFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::where('role', 'accounting')->firstOrFail();
    }

    public function test_dashboard_accounting_renders_with_charts_and_real_data(): void
    {
        $response = $this->actingAs($this->user)->get(route('accounting.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard Akuntansi');
        $response->assertSee('accountingFlowChart');
        $response->assertSee('Komposisi Pendapatan Perusahaan');
        $response->assertSee('Laba Operasional Riil');
        $response->assertSee('revenueShareChart');
        $response->assertSee('Kalender Pembukuan');
        $response->assertSee('Jurnal Umum Terbaru');
        $response->assertDontSee('Performa Sales / AE');
    }

    public function test_sirkulasi_hitung_penjualan_uses_dynamic_sistem_config_and_7_segment_coa(): void
    {
        SistemConfig::set('sirkulasi_harga_agen_besar', 2800, 'test');
        SistemConfig::set('sirkulasi_harga_eceran', 3000, 'test');
        SistemConfig::set('sirkulasi_harga_langganan', 3000, 'test');

        $bulan = now()->format('Y-m');
        $resGet = $this->actingAs($this->user)->get(route('accounting.sirkulasi.hitung-penjualan', ['bulan' => $bulan]));
        $resGet->assertStatus(200);

        // Posting sebelum Tarik Data wajib ditolak
        $this->actingAs($this->user)->post(route('accounting.sirkulasi.hitung-penjualan.proses'), [
            'bulan' => $bulan,
        ])->assertSessionHas('error');

        // Tarik Data terlebih dahulu, baru Hitung & Posting GL sukses
        $this->actingAs($this->user)->post(route('accounting.sirkulasi.tarik-penjualan'), [
            'bulan' => $bulan,
        ])->assertSessionHas('success');

        $resPost = $this->actingAs($this->user)->post(route('accounting.sirkulasi.hitung-penjualan.proses'), [
            'bulan' => $bulan,
        ]);
        $resPost->assertSessionHas('success');

        $jurnal = JurnalUmum::where('referensi', 'SIRK-' . $bulan)->first();
        $this->assertNotNull($jurnal);
        $this->assertEquals((float) $jurnal->total_debet, (float) $jurnal->total_kredit);

        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $jurnal->id,
            'kode_perkiraan' => '1.00.04.01.01.00',
        ]);
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $jurnal->id,
            'kode_perkiraan' => '4.00.04.01.01.00',
        ]);
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $jurnal->id,
            'kode_perkiraan' => '4.00.04.01.01.01',
        ]);
    }

    public function test_aset_tetap_crud_and_monthly_depreciation_posting(): void
    {
        $bulan = now()->format('Y-m');

        // Store new asset
        $resStore = $this->actingAs($this->user)->post(route('accounting.beban.aset-tetap.store'), [
            'nama'          => 'Unit Kamera Liputan 4K',
            'kategori'      => 'Peralatan Kantor',
            'tgl_perolehan' => now()->toDateString(),
            'harga_beli'    => 24000000,
            'tarif_susut'   => 25,
        ]);
        $resStore->assertSessionHas('success');

        $page = $this->actingAs($this->user)->get(route('accounting.beban.aset-tetap', ['bulan' => $bulan]));
        $page->assertStatus(200);
        $page->assertSee('Unit Kamera Liputan 4K');

        // Post monthly depreciation to GL
        $resDep = $this->actingAs($this->user)->post(route('accounting.beban.aset-tetap.penyusutan'), [
            'bulan' => $bulan,
        ]);
        $resDep->assertSessionHas('success');

        $jurnal = JurnalUmum::where('referensi', 'SUSUT-' . $bulan)->first();
        $this->assertNotNull($jurnal);
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $jurnal->id,
            'kode_perkiraan' => '6.00.22.01.01.00.00001',
        ]);
        $this->assertDatabaseHas('jurnal_umum_detail', [
            'jurnal_umum_id' => $jurnal->id,
            'kode_perkiraan' => '1.00.11.01.01.00.00001',
        ]);

        // Duplicate depreciation in the same month must be rejected
        $resDup = $this->actingAs($this->user)->post(route('accounting.beban.aset-tetap.penyusutan'), [
            'bulan' => $bulan,
        ]);
        $resDup->assertSessionHas('error');

        // Delete newly added asset AST-005
        $resDel = $this->actingAs($this->user)->delete(route('accounting.beban.aset-tetap.destroy', 'AST-005'));
        $resDel->assertSessionHas('success');
    }

    public function test_coa_csv_import_and_filter(): void
    {
        $csv = "kode_perkiraan,nama_perkiraan,kepala,kategori,saldo_normal\n"
             . "6.00.99.01.01.00.00001,Beban Listrik Redaksi,6,Beban Operasional,debet\n"
             . "4.00.99.01.01.00.00001,Pendapatan Event Off-Print,4,Pendapatan Usaha,kredit\n";

        $file = UploadedFile::fake()->createWithContent('coa.csv', $csv);

        $response = $this->actingAs($this->user)->post(route('accounting.pengaturan.coa.import'), [
            'file' => $file,
        ]);
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('akun_perkiraan', [
            'kode_perkiraan' => '6.00.99.01.01.00.00001',
            'nama_perkiraan' => 'Beban Listrik Redaksi',
        ]);
        $this->assertDatabaseHas('audit_log_akuntansi', [
            'aksi'  => 'IMPORT_COA',
            'modul' => 'MASTER',
        ]);

        $resFilter = $this->actingAs($this->user)->get(route('accounting.pengaturan.coa', ['q' => 'Listrik', 'kepala' => '6']));
        $resFilter->assertStatus(200);
        $resFilter->assertSee('Beban Listrik Redaksi');
    }

    public function test_official_17_bidang_coa_seeded_and_rendered_without_kepala(): void
    {
        // Re-run official seeder (purges old dummy COA and inserts 17 Bidang)
        $this->seed(\Database\Seeders\AkunPerkiraanSeeder::class);

        $this->assertEquals(348, AkunPerkiraan::count());
        $this->assertEquals(17, AkunPerkiraan::whereNotNull('kode_bidang')->distinct('kode_bidang')->count('kode_bidang'));

        // Old dummy code must not exist
        $this->assertDatabaseMissing('akun_perkiraan', ['kode_perkiraan' => '1.00.00.01.01.00.00001']);

        // Shared code between Bidang 01 Iklan & Bidang 21 On Line coexists
        $this->assertDatabaseHas('akun_perkiraan', [
            'kode_bidang'    => '01',
            'nama_bidang'    => 'BIDANG 01 IKLAN',
            'kode_perkiraan' => '6.00.01.00.01.02.00.00',
            'nama_perkiraan' => 'Gaji / Honor tetap',
        ]);
        $this->assertDatabaseHas('akun_perkiraan', [
            'kode_bidang'    => '21',
            'nama_bidang'    => 'BIDANG 21 ON LINE',
            'kode_perkiraan' => '6.00.01.00.01.02.00.00',
            'nama_perkiraan' => 'Gaji/Honor Struktural',
        ]);

        // Bidang 16 Koreksi Kwitansi
        $this->assertDatabaseHas('akun_perkiraan', [
            'kode_bidang'    => '16',
            'kode_perkiraan' => '99',
            'nama_perkiraan' => 'KOREKSI KWITANSI',
        ]);

        // Page displays clean Bidang name ("IKLAN", no repeated "BIDANG"), standard Accounting columns, and Iklan-style table without group row, RAB, or Kepala
        $res = $this->actingAs($this->user)->get(route('accounting.pengaturan.coa', ['bidang' => '01']));
        $res->assertStatus(200);
        $res->assertSee('01 - IKLAN');
        $res->assertSee('IKLAN SK.PRI');
        $res->assertSee('Saldo Normal');
        $res->assertSee('Saldo Awal (Rp)');
        $res->assertDontSee('BIDANG 01 IKLAN');
        $res->assertDontSee('Total RAB');
        $res->assertDontSee('Sisa RAB');
        $res->assertDontSee('Kepala Akun (Klasifikasi)');
        $res->assertDontSee('>Kepala<', false);
    }

    public function test_tutup_buku_lock_and_controlled_unlock(): void
    {
        $periodeKey = '2026-10';

        $resClose = $this->actingAs($this->user)->post(route('accounting.pengaturan.tutup-buku.proses'), [
            'periode_key' => $periodeKey,
        ]);
        $resClose->assertSessionHas('success');
        $this->assertTrue(PeriodeAkuntansi::isPeriodeLocked($periodeKey));

        $resOpen = $this->actingAs($this->user)->post(route('accounting.pengaturan.tutup-buku.buka'), [
            'periode_key' => $periodeKey,
            'alasan'      => 'Revisi bukti kas keluar operasional akhir bulan',
        ]);
        $resOpen->assertSessionHas('success');
        $this->assertFalse(PeriodeAkuntansi::isPeriodeLocked($periodeKey));

        $this->assertDatabaseHas('audit_log_akuntansi', [
            'aksi'  => 'BUKA_PERIODE',
            'modul' => 'PERIODE',
        ]);
    }

    public function test_sirkulasi_daily_memo_unlock_approval_and_beban_double_post_guard(): void
    {
        $memo = MemoUnlock::create([
            'nomor_memo'          => 'MEMO/SIRK/DAILY/001',
            'tanggal_target'      => now()->toDateString(),
            'periode'             => now()->toDateString(),
            'alasan'              => 'Koreksi jatah agen Cipatujah',
            'status'              => 'CLOSED',
            'status_akuntansi'    => 'PENDING',
            'dibuka_oleh_user_id' => $this->user->id,
            'tujuan_divisi'       => 'sirkulasi',
        ]);

        $resApprove = $this->actingAs($this->user)->post(route('accounting.sirkulasi.buka-data.proses'), [
            'memo_id' => $memo->id,
            'alasan'  => 'Disetujui koreksi harian',
        ]);
        $resApprove->assertSessionHas('success');
        $memo->refresh();
        $this->assertEquals('APPROVED', $memo->status_akuntansi);

        $bkk = KasKeluar::create([
            'no_bkk'               => 'BKK-TEST-001',
            'tanggal_keluar'       => now()->toDateString(),
            'diberikan_kepada'     => 'PLN Tasikmalaya',
            'keterangan'           => 'Token Listrik Redaksi',
            'nominal_keluar'       => 500000,
            'is_pulled_accounting' => false,
            'status_void'          => false,
            'user_id'              => $this->user->id,
        ]);

        $resPost1 = $this->actingAs($this->user)->post(route('accounting.beban.verifikasi.post', $bkk->id), [
            'kode_perkiraan' => '6.00.22.01.01.00.00001',
        ]);
        $resPost1->assertSessionHas('success');

        $resPost2 = $this->actingAs($this->user)->post(route('accounting.beban.verifikasi.post', $bkk->id), [
            'kode_perkiraan' => '6.00.22.01.01.00.00001',
        ]);
        $resPost2->assertSessionHas('error');
    }

    public function test_all_accounting_pages_render_status_200(): void
    {
        $routes = [
            'accounting.dashboard',
            'accounting.iklan.hitung-penjualan',
            'accounting.iklan.hitung-pembayaran',
            'accounting.iklan.koreksi',
            'accounting.iklan.buka-data',
            'accounting.iklan.belanja',
            'accounting.sirkulasi.hitung-penjualan',
            'accounting.sirkulasi.hitung-pembayaran',
            'accounting.sirkulasi.koreksi',
            'accounting.sirkulasi.buka-data',
            'accounting.cetak.iklan',
            'accounting.cetak.sirkulasi',
            'accounting.beban.verifikasi',
            'accounting.beban.mutasi-bank',
            'accounting.beban.akrual',
            'accounting.beban.aset-tetap',
            'accounting.beban.anggaran',
            'accounting.gl.jurnal',
            'accounting.gl.memorial',
            'accounting.gl.buku-besar',
            'accounting.gl.neraca-lajur',
            'accounting.laporan.laba-rugi',
            'accounting.laporan.neraca',
            'accounting.laporan.arus-kas',
            'accounting.laporan.ekuitas',
            'accounting.laporan.rincian-beban',
            'accounting.pengaturan.coa',
            'accounting.pengaturan.tutup-buku',
            'accounting.pengaturan.audit-log',
        ];

        foreach ($routes as $name) {
            $res = $this->actingAs($this->user)->get(route($name));
            $res->assertStatus(200);
        }
    }

    public function test_master_data_agen_permission_accounting_can_crud_and_sirkulasi_is_readonly(): void
    {
        // 1. Staf Akuntansi: Full CRUD
        $accRes = $this->actingAs($this->user)->get(route('sirkulasi.tabel.agen'));
        $accRes->assertStatus(200);
        $accRes->assertSee('Tambah Agen');

        // Test create agen by accounting
        $uniqueCode = 'AG-11-UJI' . rand(100, 999);
        $storeRes = $this->actingAs($this->user)->post(route('sirkulasi.tabel.agen.store'), [
            'kode_agen'      => $uniqueCode,
            'nama_agen'      => 'Agen Uji Coba Akuntansi',
            'kategori'       => '11',
            'wilayah_kode'   => '01',
            'jurusan_kode'   => '01',
            'alamat'         => 'Jl. Uji Akuntansi No. 1',
            'telepon'        => '081234567890',
            'jatah_default'  => 50,
            'plafon_piutang' => 1000000,
        ]);
        $storeRes->assertRedirect(route('sirkulasi.tabel.agen'));
        $storeRes->assertSessionHas('success');

        // 2. Staf Sirkulasi: Read-Only
        $sirkulasiUser = User::where('role', 'sirkulasi')->first() ?? User::factory()->create([
            'role' => 'sirkulasi',
            'password' => bcrypt('password'),
        ]);

        $sirkRes = $this->actingAs($sirkulasiUser)->get(route('sirkulasi.tabel.agen'));
        $sirkRes->assertStatus(200);
        $sirkRes->assertDontSee('Tambah Agen');
        $sirkRes->assertSee('Mode Baca (Sirkulasi)');

        // Test block create agen by sirkulasi
        $blockStore = $this->actingAs($sirkulasiUser)->post(route('sirkulasi.tabel.agen.store'), [
            'kode_agen'      => 'AG-11-ILEGAL',
            'nama_agen'      => 'Agen Ilegal Sirkulasi',
            'kategori'       => '11',
            'wilayah_kode'   => '01',
            'jurusan_kode'   => '01',
            'alamat'         => 'Jl. Ilegal',
            'jatah_default'  => 50,
        ]);
        $blockStore->assertRedirect(route('sirkulasi.tabel.agen'));
        $blockStore->assertSessionHas('error');
    }

    public function test_tambah_akun_coa_pada_bidang_yang_sama_tidak_menduplikasi_filter_bidang(): void
    {
        $this->seed(\Database\Seeders\AkunPerkiraanSeeder::class);

        $bidangAwal = AkunPerkiraan::getDistinctBidang();
        $jumlahBidangAwal = $bidangAwal->count();
        $this->assertGreaterThan(0, $jumlahBidangAwal);

        $namaBidangResmi = AkunPerkiraan::where('kode_bidang', '01')
            ->orderBy('id')
            ->value('nama_bidang');
        $this->assertNotEmpty($namaBidangResmi);

        // Simulasikan bila sebelumnya sudah terlanjur ada variasi nama_bidang di bidang 21
        AkunPerkiraan::create([
            'kode_bidang'    => '21',
            'nama_bidang'    => 'ON LINE',
            'kode_perkiraan' => '6.21.99.99.01',
            'nama_perkiraan' => 'Beban Variasi Nama Bidang 21',
            'kepala'         => 6,
            'saldo_normal'   => 'debet',
            'saldo_awal'     => 0,
            'status_aktif'   => true,
        ]);

        $resStore = $this->actingAs($this->user)->post(route('accounting.pengaturan.coa.store'), [
            'kode_bidang'    => '01',
            'nama_bidang'    => 'IKLAN',
            'kode_perkiraan' => '6.00.01.99.99.01',
            'nama_perkiraan' => 'Beban Uji Bidang Sama',
            'saldo_normal'   => 'debet',
            'saldo_awal'     => 0,
        ]);

        $resStore->assertRedirect();
        $resStore->assertSessionHas('success');

        $akunBaru = AkunPerkiraan::where('kode_perkiraan', '6.00.01.99.99.01')->firstOrFail();
        $this->assertSame('01', $akunBaru->kode_bidang);
        $this->assertSame($namaBidangResmi, $akunBaru->nama_bidang);

        $bidangSesudah = AkunPerkiraan::getDistinctBidang();
        $this->assertCount($jumlahBidangAwal, $bidangSesudah);
        $this->assertCount(1, $bidangSesudah->where('kode_bidang', '01'));
        $this->assertCount(1, $bidangSesudah->where('kode_bidang', '21'));

        $coaPage = $this->actingAs($this->user)->get(route('accounting.pengaturan.coa'));
        $coaPage->assertStatus(200);
        $coaPage->assertSee("Semua Bidang ({$jumlahBidangAwal})");
    }

    public function test_semua_dropdown_coa_akuntansi_mendukung_live_search(): void
    {
        KasKeluar::create([
            'no_bkk'               => 'BKK-SEARCH-001',
            'tanggal_keluar'       => now()->toDateString(),
            'diberikan_kepada'     => 'Vendor Kertas',
            'keterangan'           => 'Pembelian kertas koran',
            'nominal_keluar'       => 250000,
            'is_pulled_accounting' => false,
            'status_void'          => false,
            'user_id'              => $this->user->id,
        ]);

        $routes = [
            'accounting.gl.buku-besar',
            'accounting.gl.memorial',
            'accounting.beban.akrual',
            'accounting.beban.verifikasi',
            'accounting.beban.hutang-vendor',
            'accounting.pengaturan.mapping',
        ];

        foreach ($routes as $routeName) {
            $res = $this->actingAs($this->user)->get(route($routeName));
            $res->assertStatus(200);
            $res->assertSee('initCoaSearchSelects', false);
            $res->assertSee('js-coa-select', false);
        }

        $verifikasiRes = $this->actingAs($this->user)->get(route('accounting.beban.verifikasi'));
        $verifikasiRes->assertStatus(200);
        $verifikasiRes->assertSee('data-compact="true"', false);
    }

    public function test_hierarki_level_coa_berdasarkan_titik_dan_guard_posting_akun_header(): void
    {
        // Verifikasi rumus segment/titik sesuai standar PDF Jurnal GL Kabar Priangan
        $this->assertSame(1, AkunPerkiraan::deriveLevelFromKode('1'));
        $this->assertSame(4, AkunPerkiraan::deriveLevelFromKode('1.00.04.01'));
        $this->assertSame(5, AkunPerkiraan::deriveLevelFromKode('1.00.00.01.01'));      // 4 titik = LEVEL 5 (Kas SK Priangan)
        $this->assertSame(6, AkunPerkiraan::deriveLevelFromKode('4.00.01.00.01.00'));   // 5 titik = LEVEL 6 (Pendapatan Langganan)
        $this->assertSame(7, AkunPerkiraan::deriveLevelFromKode('1.00.04.01.01.00.0002')); // 6 titik = LEVEL 7 (Agen Sirkulasi)
        $this->assertSame(8, AkunPerkiraan::deriveLevelFromKode('6.00.01.01.01.04.03.03')); // 7 titik = LEVEL 8 (Beban Bidang)
        $this->assertSame(9, AkunPerkiraan::deriveLevelFromKode('6.00.01.00.01.02.00.02.00')); // 8 titik = LEVEL 9 (Sub-rincian)

        $this->assertTrue(AkunPerkiraan::deriveIsHeaderFromKode('1.00.04.01'));
        $this->assertFalse(AkunPerkiraan::deriveIsHeaderFromKode('1.00.00.01.01'));
        $this->assertFalse(AkunPerkiraan::deriveIsHeaderFromKode('99'));

        // Simpan akun Header Level 4 via form COA -> level=4, kode_induk='1.00.04', is_header=true
        $resHeader = $this->actingAs($this->user)->post(route('accounting.pengaturan.coa.store'), [
            'kode_bidang'    => '02',
            'nama_bidang'    => 'SIRKULASI',
            'kode_perkiraan' => '1.00.04.01',
            'nama_perkiraan' => 'PIUTANG USAHA SIRKULASI (HEADER)',
            'saldo_normal'   => 'debet',
            'saldo_awal'     => 0,
        ]);
        $resHeader->assertRedirect();
        $resHeader->assertSessionHas('success');

        $akunHeader = AkunPerkiraan::where('kode_perkiraan', '1.00.04.01')->firstOrFail();
        $this->assertSame(4, (int) $akunHeader->level);
        $this->assertSame('1.00.04', $akunHeader->kode_induk);
        $this->assertTrue((bool) $akunHeader->is_header);

        // Simpan akun Detail Level 7 -> otomatis postable (is_header=false)
        $resDetail = $this->actingAs($this->user)->post(route('accounting.pengaturan.coa.store'), [
            'kode_bidang'    => '02',
            'nama_bidang'    => 'SIRKULASI',
            'kode_perkiraan' => '1.00.04.01.01.00.0099',
            'nama_perkiraan' => 'AGEN UJI HIERARKI',
            'saldo_normal'   => 'debet',
            'saldo_awal'     => 0,
        ]);
        $resDetail->assertRedirect();
        $akunDetail = AkunPerkiraan::where('kode_perkiraan', '1.00.04.01.01.00.0099')->firstOrFail();
        $this->assertSame(7, (int) $akunDetail->level);
        $this->assertSame('1.00.04.01.01.00', $akunDetail->kode_induk);
        $this->assertFalse((bool) $akunDetail->is_header);

        // Filter COA berdasarkan level=7
        $coaFilter = $this->actingAs($this->user)->get(route('accounting.pengaturan.coa', ['level' => '7']));
        $coaFilter->assertStatus(200);
        $coaFilter->assertSee('AGEN UJI HIERARKI');
        $coaFilter->assertDontSee('PIUTANG USAHA SIRKULASI (HEADER)');

        // Filter Neraca Lajur berdasarkan level=header & level=7
        $nlHeader = $this->actingAs($this->user)->get(route('accounting.gl.neraca-lajur', ['level' => 'header']));
        $nlHeader->assertStatus(200);
        $nlHeader->assertSee('PIUTANG USAHA SIRKULASI (HEADER)');
        $nlHeader->assertDontSee('AGEN UJI HIERARKI');

        // Guard: Posting Memorial GL langsung ke akun Header harus ditolak
        $akunKas = AkunPerkiraan::firstOrCreate(
            ['kode_bidang' => '05', 'kode_perkiraan' => '1.00.00.01.01'],
            ['nama_bidang' => 'KEUANGAN', 'nama_perkiraan' => 'KAS SK PRI', 'kepala' => 1, 'saldo_normal' => 'debet', 'status_aktif' => true]
        );

        $resPostHeader = $this->actingAs($this->user)->post(route('accounting.gl.memorial.store'), [
            'tanggal'     => now()->toDateString(),
            'keterangan'  => 'Uji posting ke akun header harus gagal',
            'akun_debet'  => '02|1.00.04.01',
            'akun_kredit' => $akunKas->kode_bidang . '|' . $akunKas->kode_perkiraan,
            'nominal'     => 100000,
        ]);
        $resPostHeader->assertRedirect();
        $resPostHeader->assertSessionHas('error');

        // Halaman cetak GL Jurnal menampilkan kolom LEVEL
        $cetakRes = $this->actingAs($this->user)->get(route('accounting.gl.jurnal.cetak'));
        $cetakRes->assertStatus(200);
        $cetakRes->assertSee('LEVEL');
    }

    public function test_jurnal_umum_memisahkan_tgl_entry_tgl_transaksi_gab_dan_relasi_nomor_bukti(): void
    {
        $tglTrxIklan = \Carbon\Carbon::today()->subDays(5)->toDateString();
        $tglBatch = \Carbon\Carbon::parse($tglTrxIklan)->format('d-m');
        $tglEntryToday = \Carbon\Carbon::today()->toDateString();

        $tkTest = \App\Models\TransaksiKoran::create([
            'nofakturkoran'               => 'REK-TEST-0716',
            'tanggal_transaksikoran'      => $tglTrxIklan,
            'tanggal_muatkoran'           => $tglTrxIklan,
            'nama_pemasangkoran'          => 'PT Relasi Media',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE Test',
            'totaltagihan_transaksikoran' => 1110000,
            'ppn_transaksikoran'          => 110000,
            'piutang_transaksikoran'      => 1110000,
            'status_order'                => 'Selesai',
            'is_pulled_akuntansi'         => false,
        ]);
        $actualNoFaktur = (string) $tkTest->fresh()->nofakturkoran;

        $service = app(\App\Services\AccountingService::class);
        $pullIklan = $service->prosesHitungPenjualanIklan($tglTrxIklan, $this->user->id, false, true);
        $this->assertTrue($pullIklan['success'], $pullIklan['message'] ?? '');

        $jurnalIklan = \App\Models\JurnalUmum::with('details.source')
            ->where('referensi', $actualNoFaktur)
            ->firstOrFail();
        $this->assertSame('JP_I', $jurnalIklan->kode_jurnal_gab);
        $this->assertSame($tglTrxIklan, $jurnalIklan->tanggal->toDateString());
        $this->assertSame($tglEntryToday, $jurnalIklan->tanggal_entry->toDateString());
        $this->assertSame($tglBatch, $jurnalIklan->no_jurnal_batch);
        $this->assertNotNull($jurnalIklan->no_urut_jurnal);
        $this->assertSame(4, (int) $jurnalIklan->jurnal_id_kode);

        $relasiDet = $jurnalIklan->details->firstWhere('nomor_bukti', $actualNoFaktur);
        $this->assertNotNull($relasiDet);
        $this->assertSame($actualNoFaktur, $relasiDet->nomor_bukti);
        $this->assertSame($tglTrxIklan, $relasiDet->tanggal_transaksi->toDateString());
        $this->assertSame('JP_I', $relasiDet->kode_gab_baris);
        $this->assertSame('IKL ' . \Carbon\Carbon::parse($tglTrxIklan)->format('d-m-Y'), (string) $relasiDet->keterangan_baris);
        $this->assertStringNotContainsString('PT Relasi Media', (string) $relasiDet->keterangan_baris);
        $this->assertSame('PT Relasi Media', $relasiDet->partner_nama);
        $this->assertSame('PT Relasi Media', $relasiDet->effective_partner);
        $this->assertNotNull($relasiDet->source);

        // Uji Pembayaran Kasir Iklan (BY_I) terhubung ke KasMasuk & no_bkm asli serta partner_nama
        $kmIklan = \App\Models\KasMasuk::create([
            'no_kuitansi'          => 'KI-01-20269991',
            'no_bkm'               => 'KI-01-20269991',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $tglTrxIklan,
            'tgl_transaksi'        => $tglTrxIklan,
            'kode_bagian'          => '01',
            'kode_perkiraan'       => '1.00.04.01.01.00',
            'nama_perkiraan'       => 'Piutang Iklan',
            'terima_dari'          => 'PT Relasi Media',
            'no_faktur_ref'        => $actualNoFaktur,
            'tipe_transaksi'       => 'iklan',
            'metode_bayar'         => 'tunai',
            'jumlah_tagihan'       => 500000,
            'jumlah_diterima'      => 500000,
            'jumlah_dibayar'       => 500000,
            'status_bayar'         => 'lunas',
            'status_pembayaran'    => 'lunas',
            'is_closed'            => true,
            'is_pulled_accounting' => false,
            'kasir_user_id'        => $this->user->id,
        ]);

        $pullBayar = $service->prosesHitungPembayaranIklan($tglTrxIklan, $this->user->id, false);
        $this->assertTrue($pullBayar['success'], $pullBayar['message'] ?? '');

        $jurnalBayar = $pullBayar['jurnal']->fresh(['details.source']);
        $this->assertSame('BY_I', $jurnalBayar->kode_jurnal_gab);
        $detBayar = $jurnalBayar->details->first();
        $this->assertSame('KI-01-20269991', $detBayar->nomor_bukti);
        $this->assertSame('BY_I', $detBayar->kode_gab_baris);
        $this->assertSame('PT Relasi Media', $detBayar->partner_nama);
        $this->assertSame(\App\Models\KasMasuk::class, $detBayar->source_type);
        $this->assertSame($kmIklan->id, (int) $detBayar->source_id);

        // Uji filter lengkap: q, gab, sumber, status, dari/sampai & Cetak Jurnal
        $jurnalPage = $this->actingAs($this->user)->get(route('accounting.gl.jurnal', [
            'q'      => 'PT Relasi Media',
            'gab'    => 'JP_I',
            'sumber' => 'iklan',
            'status' => 'posted',
            'dari'   => $tglTrxIklan,
            'sampai' => $tglTrxIklan,
        ]));
        $jurnalPage->assertStatus(200);
        $jurnalPage->assertSee($actualNoFaktur);
        $jurnalPage->assertSee('PT Relasi Media');
        $jurnalPage->assertSee('Pemasang / Agen / Pihak');
        $jurnalPage->assertSee('JP_I');

        // Filter sumber/tanggal tidak cocok harus menyembunyikan hasil
        $this->actingAs($this->user)->get(route('accounting.gl.jurnal', [
            'sumber' => 'sirkulasi',
            'gab'    => 'JP_I',
        ]))->assertStatus(200)->assertDontSee($actualNoFaktur);

        // Filter status draft & reversed berjalan tanpa error
        $this->actingAs($this->user)->get(route('accounting.gl.jurnal', [
            'status' => 'draft',
        ]))->assertStatus(200)->assertDontSee($actualNoFaktur);

        $this->actingAs($this->user)->get(route('accounting.gl.jurnal', [
            'status' => 'reversed',
        ]))->assertStatus(200)->assertDontSee($actualNoFaktur);

        $cetakPage = $this->actingAs($this->user)->get(route('accounting.gl.jurnal.cetak', ['gab' => 'JP_I']));
        $cetakPage->assertStatus(200);
        $cetakPage->assertSee('TGL ENTRY');
        $cetakPage->assertSee('NOMOR BUKTI');
        $cetakPage->assertSee('PEMASANG / AGEN / PIHAK');
        $cetakPage->assertSee('PT Relasi Media');
        $cetakPage->assertSee('NOJRL');
        $cetakPage->assertSee('GAB');
        $cetakPage->assertSee($actualNoFaktur);

        // Default /accounting/gl/jurnal wajib mengarah ke filter Harian (Hari Ini) dan menyembunyikan data 5 hari lalu
        $this->actingAs($this->user)->get(route('accounting.gl.jurnal'))
            ->assertStatus(200)
            ->assertViewHas('range', 'today')
            ->assertSee('Hari Ini')
            ->assertDontSee($actualNoFaktur);

        // Saat memilih preset 7days / all, data 5 hari lalu muncul kembali sesuai database
        $this->actingAs($this->user)->get(route('accounting.gl.jurnal', ['range' => '7days']))
            ->assertStatus(200)
            ->assertViewHas('range', '7days')
            ->assertSee($actualNoFaktur);
    }

    public function test_dynamic_gab_bagian_masters_nojrl_pairs_and_concise_descriptions(): void
    {
        $this->actingAs($this->user)->get(route('accounting.pengaturan.master-gl'))->assertOk();

        // CRUD Master GAB & Bagian Kas
        $this->actingAs($this->user)->post(route('accounting.pengaturan.master-gl.gab.store'), [
            'kode_gab'          => 'EV_I',
            'nama_gab'          => 'Jurnal Event & Sponsorship',
            'jurnal_id_kode'    => 4,
            'referensi_prefixes'=> 'EVT-',
            'format_keterangan' => 'EVT {dd-mm-yyyy}',
        ])->assertSessionHas('success');

        $this->assertSame('EV_I', \App\Models\JurnalUmum::deriveKodeGab('manual', 'auto', 'EVT-2026-01'));
        $this->assertSame('EVT 15-07-2026', \App\Models\JurnalUmum::formatKeteranganStandar('EV_I', ['tanggal' => '2026-07-15']));
        $this->assertSame('TUTUP BLN DES 2026', \App\Models\JurnalUmum::formatKeteranganStandar('CLS', ['periode' => '2026-12'], false));
        $this->assertSame('TUTUP THN 2026', \App\Models\JurnalUmum::formatKeteranganStandar('CLS', ['tahun' => 2026], true));

        $this->actingAs($this->user)->post(route('accounting.pengaturan.master-gl.bagian.store'), [
            'kode_bagian' => '19',
            'nama_bagian' => 'Event Off-Air',
            'nama_divisi' => 'Divisi Event Off-Air',
            'arah'        => 'BOTH',
            'kode_gab_ki' => 'EV_I',
            'kode_gab_ko' => 'TR_L',
        ])->assertSessionHas('success');

        $noBkkBank = \App\Models\KasKeluar::generateNoBkk('09', '2026-07-08');
        $this->assertMatchesRegularExpression('/^KO-09-202607\d{4,}$/', $noBkkBank);
        $this->assertSame('Divisi Event Off-Air', \App\Models\KasBagianMaster::resolveNamaDivisi('19'));

        // Uji multi-faktur JP_I menghasilkan NOJRL berurutan berbeda tiap pasangan transaksi
        $tglMulti = \Carbon\Carbon::today()->subDays(4)->toDateString();
        \App\Models\TransaksiKoran::create([
            'nofakturkoran'               => 'REK-PAIR-0001',
            'tanggal_transaksikoran'      => $tglMulti,
            'tanggal_muatkoran'           => $tglMulti,
            'nama_pemasangkoran'          => 'PT Pair Satu',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE 1',
            'totaltagihan_transaksikoran' => 500000,
            'ppn_transaksikoran'          => 0,
            'piutang_transaksikoran'      => 500000,
            'status_order'                => 'Selesai',
            'is_pulled_akuntansi'         => false,
        ]);
        \App\Models\TransaksiKoran::create([
            'nofakturkoran'               => 'REK-PAIR-0002',
            'tanggal_transaksikoran'      => $tglMulti,
            'tanggal_muatkoran'           => $tglMulti,
            'nama_pemasangkoran'          => 'PT Pair Dua',
            'alamat_pemasangkoran'        => 'Ciamis',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE 2',
            'totaltagihan_transaksikoran' => 750000,
            'ppn_transaksikoran'          => 0,
            'piutang_transaksikoran'      => 750000,
            'status_order'                => 'Selesai',
            'is_pulled_akuntansi'         => false,
        ]);

        $resMulti = app(\App\Services\AccountingService::class)->prosesHitungPenjualanIklan($tglMulti, $this->user->id, false, true);
        $this->assertTrue($resMulti['success'], $resMulti['message'] ?? '');
        $j1 = \App\Models\JurnalUmum::with('details')->where('referensi', 'REK-PAIR-0001')->firstOrFail();
        $j2 = \App\Models\JurnalUmum::with('details')->where('referensi', 'REK-PAIR-0002')->firstOrFail();
        $this->assertStringStartsWith('IKL ' . \Carbon\Carbon::parse($tglMulti)->format('d-m-Y'), $j1->keterangan);
        $this->assertNotEquals($j1->no_jurnal, $j2->no_jurnal);
        $this->assertNotEquals($j1->no_urut_jurnal, $j2->no_urut_jurnal);
        $det1 = $j1->details->firstWhere('partner_nama', 'PT Pair Satu');
        $det2 = $j2->details->firstWhere('partner_nama', 'PT Pair Dua');
        $this->assertNotNull($det1);
        $this->assertNotNull($det2);
    }

    public function test_memorial_page_full_width_and_multiline_compound_journal_psak(): void
    {
        $page = $this->actingAs($this->user)->get(route('accounting.gl.memorial'));
        $page->assertStatus(200);
        $page->assertDontSee('max-w-3xl', false);
        $page->assertSee('Total Jurnal');
        $page->assertSee('Daftar Akun');
        $page->assertSee('Daftar Saldo Uang Muka');

        $akunKas = AkunPerkiraan::firstOrCreate(
            ['kode_bidang' => '05', 'kode_perkiraan' => '1.00.00.01.01'],
            ['nama_bidang' => 'KEUANGAN', 'nama_perkiraan' => 'KAS SK PRI', 'kepala' => 1, 'saldo_normal' => 'debet', 'status_aktif' => true]
        );
        $akunBebanA = AkunPerkiraan::firstOrCreate(
            ['kode_bidang' => '01', 'kode_perkiraan' => '6.00.01.01.01.00.00001'],
            ['nama_bidang' => 'IKLAN', 'nama_perkiraan' => 'Beban Operasional Iklan', 'kepala' => 6, 'saldo_normal' => 'debet', 'status_aktif' => true]
        );
        $akunBebanB = AkunPerkiraan::firstOrCreate(
            ['kode_bidang' => '02', 'kode_perkiraan' => '6.00.01.01.02.00.00001'],
            ['nama_bidang' => 'SIRKULASI', 'nama_perkiraan' => 'Beban Operasional Sirkulasi', 'kepala' => 6, 'saldo_normal' => 'debet', 'status_aktif' => true]
        );

        // Guard: multi-baris tidak seimbang harus ditolak
        $badRes = $this->actingAs($this->user)->post(route('accounting.gl.memorial.store'), [
            'tanggal'    => now()->toDateString(),
            'keterangan' => 'Uji Memorial Tidak Seimbang',
            'lines'      => [
                ['akun' => $akunBebanA->kode_bidang . '|' . $akunBebanA->kode_perkiraan, 'debet' => 300000, 'kredit' => 0],
                ['akun' => $akunKas->kode_bidang . '|' . $akunKas->kode_perkiraan, 'debet' => 0, 'kredit' => 250000],
            ],
        ]);
        $badRes->assertRedirect();
        $badRes->assertSessionHas('error');

        // Compound / majemuk 3 baris (2 Debet = 1 Kredit) sukses diposting dengan GAB MEM & partner_nama
        $goodRes = $this->actingAs($this->user)->post(route('accounting.gl.memorial.store'), [
            'tanggal'      => now()->toDateString(),
            'partner_nama' => 'PT Mitra Listrik',
            'keterangan'   => 'Alokasi Beban Listrik Lintas Bidang',
            'action_mode'  => 'posted',
            'lines'        => [
                ['akun' => $akunBebanA->kode_bidang . '|' . $akunBebanA->kode_perkiraan, 'debet' => 300000, 'kredit' => 0, 'keterangan_baris' => 'Porsi Iklan'],
                ['akun' => $akunBebanB->kode_bidang . '|' . $akunBebanB->kode_perkiraan, 'debet' => 200000, 'kredit' => 0, 'keterangan_baris' => 'Porsi Sirkulasi'],
                ['akun' => $akunKas->kode_bidang . '|' . $akunKas->kode_perkiraan, 'debet' => 0, 'kredit' => 500000, 'keterangan_baris' => 'Kas Operasional'],
            ],
        ]);
        $goodRes->assertRedirect(route('accounting.gl.jurnal'));
        $goodRes->assertSessionHas('success');

        $jurnal = \App\Models\JurnalUmum::with('details')->where('keterangan', 'Alokasi Beban Listrik Lintas Bidang')->firstOrFail();
        $this->assertSame('MEM', $jurnal->kode_jurnal_gab);
        $this->assertStringStartsWith('MEM-', (string) $jurnal->referensi);
        $this->assertCount(3, $jurnal->details);
        $this->assertSame(500000.0, (float) $jurnal->total_debet);
        $this->assertSame(500000.0, (float) $jurnal->total_kredit);
        $this->assertSame('PT Mitra Listrik', $jurnal->details->first()->partner_nama);
    }

    public function test_official_neraca_kabar_priangan_odoo_format_dynamic_gl(): void
    {
        $service = app(\App\Services\AccountingService::class);
        $service->ensureSystemAccountsExist();
        $tgl = now()->toDateString();
        $periode = now()->format('Y-m');

        // Post sample dynamic GL entries across official lines: Kas, Bank, Piutang PRMN, Hutang Konsumen, Hutang Afiliasi, Kendaraan, Akum Susut, Modal
        $service->postJurnalUmum([
            'tanggal'    => $tgl,
            'referensi'  => 'MEM-NERACA-01',
            'keterangan' => 'Uji pos resmi neraca',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => '1.00.00.01.01', 'nama_perkiraan' => 'KAS SK PRI', 'debet' => 1000000, 'kredit' => 0],
            ['kode_perkiraan' => '1.00.01.01.01.05', 'nama_perkiraan' => 'BANK BCA', 'debet' => 2500000, 'kredit' => 0],
            ['kode_perkiraan' => '1.00.04.01.01.02', 'nama_perkiraan' => 'IKLAN ONLINE', 'debet' => 750000, 'kredit' => 0],
            ['kode_perkiraan' => '1.00.10.01.01.02.00001', 'nama_perkiraan' => 'Kendaraan', 'debet' => 5000000, 'kredit' => 0],
            ['kode_perkiraan' => '1.00.11.01.01.02.00001', 'nama_perkiraan' => 'Akumulasi Penyusutan Kendaraan', 'debet' => 0, 'kredit' => 500000],
            ['kode_perkiraan' => '2.00.01.01.01.01', 'nama_perkiraan' => 'HUTANG IKLAN', 'debet' => 0, 'kredit' => 1250000],
            ['kode_perkiraan' => '2.04.00.01.01', 'nama_perkiraan' => 'Hutang Afiliasi SK PRI', 'debet' => 0, 'kredit' => 2500000],
            ['kode_perkiraan' => '3.00.01.01.01.00.00001', 'nama_perkiraan' => 'Modal Disetor', 'debet' => 0, 'kredit' => 5000000],
        ], true);

        $res = $this->actingAs($this->user)->get(route('accounting.laporan.neraca', ['periode' => $periode]));
        $res->assertStatus(200);
        $res->assertSee('Piutang Iklan Online PRMN');
        $res->assertSee('Hutang Kepada Konsumen');
        $res->assertSee('Hutang Usaha Afiliasi PRB');
        $res->assertSee('Kendaraan Leasing');
        $res->assertSee('Aset Pajak Tangguhan');
        $res->assertSee('Buka Rincian Akun');

        $this->assertEquals(1000000.0, (float) $res->viewData('kas'));
        $this->assertEquals(2500000.0, (float) $res->viewData('bank'));
        $this->assertEquals(750000.0, (float) $res->viewData('piutangIklanOnline'));
        $this->assertEquals(5000000.0, (float) $res->viewData('kendaraan'));
        $this->assertEquals(500000.0, (float) $res->viewData('akumKendaraan'));
        $this->assertEquals(1250000.0, (float) $res->viewData('hutangKonsumen'));
        $this->assertEquals(2500000.0, (float) $res->viewData('hutangAfiliasi'));
        $this->assertEquals(8750000.0, (float) $res->viewData('totalAset'));
        $this->assertTrue((bool) $res->viewData('isSeimbang'));
    }

    public function test_official_laba_rugi_kabar_priangan_odoo_format_dynamic_by_bidang(): void
    {
        $service = app(\App\Services\AccountingService::class);
        $service->ensureSystemAccountsExist();
        $tgl = now()->toDateString();
        $periode = now()->format('Y-m');

        $service->postJurnalUmum([
            'tanggal'    => $tgl,
            'referensi'  => 'MEM-LR-01',
            'keterangan' => 'Uji pos resmi laba rugi per bidang',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => '1.00.00.01.01', 'kode_bidang' => '05', 'nama_perkiraan' => 'KAS SK PRI', 'debet' => 3000000, 'kredit' => 0],
            ['kode_perkiraan' => '4.00.04.01.01.00', 'kode_bidang' => '02', 'nama_perkiraan' => 'Pendapatan Sirkulasi Langganan', 'debet' => 0, 'kredit' => 2000000],
            ['kode_perkiraan' => '4.00.01.01.01.00.00001', 'kode_bidang' => '01', 'nama_perkiraan' => 'Pendapatan Iklan Kolom Koran', 'debet' => 0, 'kredit' => 2500000],
            ['kode_perkiraan' => '7.00.01.01.07', 'kode_bidang' => '05', 'nama_perkiraan' => 'PENERIMAAN IKLAN ONLINE', 'debet' => 0, 'kredit' => 500000],
            ['kode_perkiraan' => '5.00.01.01.01', 'kode_bidang' => '06', 'nama_perkiraan' => 'Biaya Redaksi Harian', 'debet' => 800000, 'kredit' => 0],
            ['kode_perkiraan' => '6.00.01.00.01.02.00.00', 'kode_bidang' => '10', 'nama_perkiraan' => 'Gaji Promosi Pemasaran', 'debet' => 400000, 'kredit' => 0],
            ['kode_perkiraan' => '6.00.01.00.01.02.00.00', 'kode_bidang' => '04', 'nama_perkiraan' => 'Gaji Akuntansi', 'debet' => 300000, 'kredit' => 0],
            ['kode_perkiraan' => '8.00.01.01.02', 'kode_bidang' => '14', 'nama_perkiraan' => 'BY.MANAGEMENT PT.BERKAH PIKIRAN RAKYAT', 'debet' => 500000, 'kredit' => 0],
        ], true);

        $res = $this->actingAs($this->user)->get(route('accounting.laporan.laba-rugi', ['periode' => $periode]));
        $res->assertStatus(200);
        $res->assertSee('Penjualan Koran KP');
        $res->assertSee('Penjualan Iklan KP');
        $res->assertSee('Biaya Teknik Redaksi');
        $res->assertSee('Beban Promosi');
        $res->assertSee('Beban Akuntansi');
        $res->assertSee('Beban SDM dan Sekretariat Umum');
        $res->assertSee('Pendapatan Portal Kabar Priangan Grup');
        $res->assertSee('Biaya Management PT. Berkah Pikiran Rakyat');

        $this->assertEquals(2000000.0, (float) $res->viewData('penjualanKoranNet'));
        $this->assertEquals(2500000.0, (float) $res->viewData('penjualanIklanNet'));
        $this->assertEquals(800000.0, (float) $res->viewData('biayaRedaksi'));
        $this->assertEquals(400000.0, (float) $res->viewData('bebanPromosi'));
        $this->assertEquals(300000.0, (float) $res->viewData('bebanAkuntansi'));
        $this->assertEquals(500000.0, (float) $res->viewData('pendapatanOnlineLain'));
        $this->assertEquals(500000.0, (float) $res->viewData('bebanManajemenBpr'));
        // Net profit: (2.0M + 2.5M) - 0.8M - (0.4M + 0.3M) + (0.5M - 0.5M) = 3.0M
        $this->assertEquals(3000000.0, (float) $res->viewData('labaBersih'));
    }

    public function test_master_coa_guard_rejects_unregistered_and_header_accounts_on_journal_posting(): void
    {
        $service = app(\App\Services\AccountingService::class);
        $service->ensureSystemAccountsExist();

        $headerAkun = AkunPerkiraan::firstOrCreate(
            ['kode_bidang' => '01', 'kode_perkiraan' => '1.00.04.01'],
            ['nama_bidang' => 'IKLAN', 'nama_perkiraan' => 'HEADER PIUTANG', 'kepala' => 1, 'saldo_normal' => 'debet', 'is_header' => true, 'status_aktif' => true]
        );
        if (! $headerAkun->is_header) {
            $headerAkun->update(['is_header' => true]);
        }

        // 1. Unregistered COA code must be rejected with a clear message
        try {
            $service->postJurnalUmum([
                'tanggal'    => now()->toDateString(),
                'referensi'  => 'MEM-GUARD-01',
                'keterangan' => 'Uji guard COA tidak terdaftar',
                'status'     => 'posted',
            ], [
                ['kode_perkiraan' => '9.99.99.99.99', 'debet' => 100000, 'kredit' => 0],
                ['kode_perkiraan' => '1.00.00.01.01', 'debet' => 0, 'kredit' => 100000],
            ], true);
            $this->fail('Expected RuntimeException for unregistered COA code.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('tidak terdaftar pada Master Bagan Akun (COA)', $e->getMessage());
        }

        // 2. Header COA account (is_header = true) must be rejected
        try {
            $service->postJurnalUmum([
                'tanggal'    => now()->toDateString(),
                'referensi'  => 'MEM-GUARD-02',
                'keterangan' => 'Uji guard akun header',
                'status'     => 'posted',
            ], [
                ['kode_perkiraan' => $headerAkun->kode_perkiraan, 'debet' => 100000, 'kredit' => 0],
                ['kode_perkiraan' => '1.00.00.01.01', 'debet' => 0, 'kredit' => 100000],
            ], true);
            $this->fail('Expected RuntimeException for header COA code.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('merupakan akun induk (Header)', $e->getMessage());
        }

        // 3. Valid detail COA auto-populates akun_perkiraan_id and Master COA name
        $valid = $service->postJurnalUmum([
            'tanggal'    => now()->toDateString(),
            'referensi'  => 'MEM-GUARD-03',
            'keterangan' => 'Uji guard akun valid',
            'status'     => 'posted',
        ], [
            ['kode_perkiraan' => '1.00.00.01.01', 'debet' => 100000, 'kredit' => 0],
            ['kode_perkiraan' => '4.00.01.01.01.00.00001', 'debet' => 0, 'kredit' => 100000],
        ], true);

        $firstDetail = $valid->details()->orderBy('urutan')->first();
        $this->assertNotNull($firstDetail->akun_perkiraan_id);
        $this->assertSame('KAS SK PRI', $firstDetail->nama_perkiraan);
    }

    public function test_manual_tarik_data_button_for_iklan_and_sirkulasi_then_posting_gl(): void
    {
        app(\App\Services\AccountingService::class)->ensureSystemAccountsExist();

        $tgl = \Carbon\Carbon::yesterday()->toDateString();
        \App\Models\TransaksiKoran::create([
            'nofakturkoran'               => 'REK-TARIK-001',
            'tanggal_transaksikoran'      => $tgl,
            'tanggal_muatkoran'           => $tgl,
            'nama_pemasangkoran'          => 'PT Uji Tarik Iklan',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE 1',
            'harga_transaksikoran'        => 1000000,
            'totaltagihan_transaksikoran' => 1110000,
            'ppn_transaksikoran'          => 110000,
            'piutang_transaksikoran'      => 1110000,
            'status_order'                => 'Selesai',
            'is_pulled_akuntansi'         => false,
        ]);

        // 0. Tanggal masa depan (belum cut-off): data tidak tampil, tarik & posting ditolak
        $tglBesok = \Carbon\Carbon::tomorrow('Asia/Jakarta')->toDateString();
        \App\Models\TransaksiKoran::create([
            'nofakturkoran'               => 'REK-FUTURE-001',
            'tanggal_transaksikoran'      => $tgl,
            'tanggal_muatkoran'           => $tglBesok,
            'nama_pemasangkoran'          => 'PT Besok Belum Cutoff',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE 1',
            'harga_transaksikoran'        => 500000,
            'totaltagihan_transaksikoran' => 555000,
            'ppn_transaksikoran'          => 55000,
            'piutang_transaksikoran'      => 555000,
            'status_order'                => 'Selesai',
            'is_pulled_akuntansi'         => false,
        ]);

        $resFuture = $this->actingAs($this->user)->get(route('accounting.iklan.hitung-penjualan', ['tanggal' => $tglBesok]));
        $resFuture->assertStatus(200);
        $resFuture->assertSee('Belum cut-off');
        $resFuture->assertDontSee('REK-FUTURE-001');

        $resTarikFuture = $this->actingAs($this->user)->post(route('accounting.iklan.tarik-penjualan'), ['tanggal' => $tglBesok]);
        $resTarikFuture->assertSessionHas('error');

        // 1. Iklan (sudah cut-off, belum ditarik): data belum muncul di tabel, posting GL ditolak sebelum ditarik
        $resBefore = $this->actingAs($this->user)->get(route('accounting.iklan.hitung-penjualan', ['tanggal' => $tgl]));
        $resBefore->assertStatus(200);
        $resBefore->assertSee('belum ditarik');
        $resBefore->assertSee('Tarik Data');
        $resBefore->assertDontSee('REK-TARIK-001');

        $resPostBeforeTarik = $this->actingAs($this->user)->post(route('accounting.iklan.proses-hitung-penjualan'), ['tanggal' => $tgl]);
        $resPostBeforeTarik->assertSessionHas('error');

        // 2. Klik Tarik Data Iklan -> baru muncul di tabel Akuntansi & siap posting
        $resTarikIklan = $this->actingAs($this->user)->post(route('accounting.iklan.tarik-penjualan'), ['tanggal' => $tgl]);
        $resTarikIklan->assertRedirect(route('accounting.iklan.hitung-penjualan', ['tanggal' => $tgl]));
        $resTarikIklan->assertSessionHas('success');

        $resAfterTarik = $this->actingAs($this->user)->get(route('accounting.iklan.hitung-penjualan', ['tanggal' => $tgl]));
        $resAfterTarik->assertSee('Sudah ditarik');
        $resAfterTarik->assertSee('REK-TARIK-001');
        $resAfterTarik->assertSee('Siap Hitung &amp; Posting GL', false);

        // 3. Lanjut Hitung & Posting GL harus sukses tanpa terblokir oleh flag is_pulled_akuntansi
        $resPostIklan = $this->actingAs($this->user)->post(route('accounting.iklan.proses-hitung-penjualan'), ['tanggal' => $tgl]);
        $resPostIklan->assertRedirect(route('accounting.iklan.hitung-penjualan', ['tanggal' => $tgl]));
        $resPostIklan->assertSessionHas('success');

        // 4. Sirkulasi: sebelum tarik muncul alert Belum ditarik
        $bulan = now()->format('Y-m');
        \App\Models\Agen::create([
            'kode_agen'       => 'AGN-TARIK-01',
            'nama_agen'       => 'Agen Uji Tarik',
            'wilayah'         => 'Tasikmalaya',
            'jatah_default'   => 10,
            'saldo_piutang'   => 0,
            'status_aktif'    => true,
        ]);

        $resSirkBefore = $this->actingAs($this->user)->get(route('accounting.sirkulasi.hitung-penjualan', ['bulan' => $bulan]));
        $resSirkBefore->assertStatus(200);
        $resSirkBefore->assertSee('Belum ditarik');
        $resSirkBefore->assertSee('Tarik Data');

        // 5. Klik Tarik Data Sirkulasi
        $resTarikSirk = $this->actingAs($this->user)->post(route('accounting.sirkulasi.tarik-penjualan'), ['bulan' => $bulan]);
        $resTarikSirk->assertRedirect(route('accounting.sirkulasi.hitung-penjualan', ['bulan' => $bulan]));
        $resTarikSirk->assertSessionHas('success');

        $resSirkAfter = $this->actingAs($this->user)->get(route('accounting.sirkulasi.hitung-penjualan', ['bulan' => $bulan]));
        $resSirkAfter->assertSee('Sudah ditarik');
    }

    public function test_nomor_dokumen_paket_iklan_sequences_independently_from_cetak_online_tv(): void
    {
        $date = \Carbon\Carbon::create(2026, 12, 17);

        $ctk1 = \App\Services\NomorDokumenService::generateFaktur($date, 'CTK');
        $onl2 = \App\Services\NomorDokumenService::generateFaktur($date, 'ONL');
        $ptv3 = \App\Services\NomorDokumenService::generateFaktur($date, 'PTV');

        $this->assertSame('FK/CTK/2026/12/0001', $ctk1);
        $this->assertSame('FK/ONL/2026/12/0002', $onl2);
        $this->assertSame('FK/PTV/2026/12/0003', $ptv3);

        // Paket must start at 0001 independently, not 0004
        $this->assertSame('FK/PKT/2026/12/0001', \App\Services\NomorDokumenService::previewFaktur($date, 'PKT'));
        $pkt1 = \App\Services\NomorDokumenService::generateFaktur($date, 'PKT');
        $this->assertSame('FK/PKT/2026/12/0001', $pkt1);

        // Cetak/Online/TV continues at 0004, Paket continues at 0002
        $ctk4 = \App\Services\NomorDokumenService::generateFaktur($date, 'CTK');
        $pkt2 = \App\Services\NomorDokumenService::generateFaktur($date, 'PKT');
        $this->assertSame('FK/CTK/2026/12/0004', $ctk4);
        $this->assertSame('FK/PKT/2026/12/0002', $pkt2);
    }

    public function test_tarik_pembayaran_iklan_wajib_tutup_kas_dan_penomoran_memo_per_divisi(): void
    {
        $ym = now()->format('Y/m');

        // 1. Penomoran Memo per divisi independen dari 0001
        \App\Models\MemoUnlock::create([
            'nomor_memo'          => \App\Models\MemoUnlock::generateNomorMemoKasir(),
            'tujuan_divisi'       => 'kasir',
            'tanggal_target'      => now()->subDay()->toDateString(),
            'alasan'              => 'Uji kasir 1',
            'status'              => 'CLOSED',
            'dibuka_oleh_user_id' => $this->user->id,
        ]);
        $this->assertSame("MEMO/IKL/{$ym}/0001", \App\Models\MemoUnlock::generateNomorMemo());
        $this->assertSame("MEMO/SRK/{$ym}/0001", \App\Models\MemoUnlock::generateNomorMemoSirkulasi());
        $this->assertSame("MEMO/KAS/{$ym}/0002", \App\Models\MemoUnlock::generateNomorMemoKasir());

        // 2. Tarik Pembayaran Iklan: ditolak saat shift kasir masih open, sukses setelah Tutup Kas
        $tgl = now()->toDateString();
        $shift = \App\Models\ShiftKasir::create([
            'kasir_id'      => $this->user->id,
            'tanggal_shift' => $tgl,
            'tgl_shift'     => $tgl,
            'status'        => 'open',
            'saldo_awal'    => 100000,
        ]);

        \App\Models\KasMasuk::create([
            'no_kuitansi'           => 'KI-01-TEST-TARIK-1',
            'no_bkm'                => 'KI-01-TEST-TARIK-1',
            'jenis_dokumen'         => 'BKM',
            'tanggal_terima'        => $tgl,
            'tgl_transaksi'         => $tgl,
            'kode_bagian'           => '01',
            'kode_perkiraan'        => '1.00.04.01.01.00',
            'nama_perkiraan'        => 'Piutang Iklan',
            'terima_dari'           => 'PT Uji Bayar Iklan',
            'no_faktur_ref'         => 'FK-TEST-BAYAR-01',
            'tipe_transaksi'        => 'iklan',
            'metode_bayar'          => 'tunai',
            'jumlah_diterima'       => 500000,
            'jumlah_dibayar'        => 500000,
            'is_pulled_accounting'  => false,
            'status_tarik_akunting' => false,
            'kasir_user_id'         => $this->user->id,
        ]);

        // Saat shift open: halaman menampilkan banner Kasir Belum Tutup Kas dan tidak menampilkan baris sebelum ditarik
        $resOpen = $this->actingAs($this->user)->get(route('accounting.iklan.hitung-pembayaran', ['tanggal' => $tgl]));
        $resOpen->assertStatus(200);
        $resOpen->assertSee('Kasir Belum Tutup Kas');
        $resOpen->assertDontSee('KI-01-TEST-TARIK-1');

        // Tarik data ditolak saat shift open
        $resTarikOpen = $this->actingAs($this->user)->post(route('accounting.iklan.tarik-pembayaran'), ['tanggal' => $tgl]);
        $resTarikOpen->assertSessionHas('error');

        // Kasir Tutup Kas -> Tarik Data sukses -> siap Hitung & Posting GL
        \App\Models\ShiftKasir::whereDate('tanggal_shift', $tgl)
            ->orWhereDate('tgl_shift', $tgl)
            ->update(['status' => 'closed']);
        $resTarikClosed = $this->actingAs($this->user)->post(route('accounting.iklan.tarik-pembayaran'), ['tanggal' => $tgl]);
        $this->assertNull(session('error'), 'Unexpected error: ' . (string) session('error'));
        $resTarikClosed->assertSessionHas('success');

        $resAfterTarik = $this->actingAs($this->user)->get(route('accounting.iklan.hitung-pembayaran', ['tanggal' => $tgl]));
        $resAfterTarik->assertStatus(200);
        $resAfterTarik->assertSee('KI-01-TEST-TARIK-1');
        $resAfterTarik->assertSee('Sudah ditarik');

        $resPost = $this->actingAs($this->user)->post(route('accounting.iklan.proses-hitung-pembayaran'), ['tanggal' => $tgl]);
        $resPost->assertSessionHas('success');

        $this->assertDatabaseHas('jurnal_umum', [
            'kode_jurnal_gab' => 'BY_I',
            'referensi'       => "KAS-IKL/{$tgl}",
            'status'          => 'posted',
        ]);
    }

    public function test_unpulled_iklan_invoice_hidden_from_faktur_kasir_and_belanja_until_accounting_pulls(): void
    {
        $tgl = now()->subDay()->toDateString();
        $fakturUser = \App\Models\User::create([
            'name'     => 'Faktur Tester',
            'email'    => 'faktur-visibility@test.local',
            'password' => bcrypt('password'),
            'role'     => 'faktur',
        ]);
        $kasirUser = \App\Models\User::create([
            'name'     => 'Kasir Tester',
            'email'    => 'kasir-visibility@test.local',
            'password' => bcrypt('password'),
            'role'     => 'kasir',
        ]);

        $customer = \App\Models\Customer::create([
            'kode_customer' => 'CUST-VIS-01',
            'nama_customer' => 'DUTA COM VISIBILITY',
            'kategori'      => 'iklan',
        ]);

        \App\Models\TransaksiKoran::create([
            'nofakturkoran'               => 'FK-VIS-001',
            'nama_pemasangkoran'          => 'DUTA COM VISIBILITY',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE 1',
            'tanggal_transaksikoran'      => $tgl,
            'tanggal_muatkoran'           => $tgl,
            'harga_transaksikoran'        => 1000000,
            'totaltagihan_transaksikoran' => 1120000,
            'ppn_transaksikoran'          => 120000,
            'piutang_transaksikoran'      => 1120000,
            'status_order'                => 'Terbit',
            'is_pulled_akuntansi'         => false,
        ]);

        \App\Models\Faktur::create([
            'no_faktur'           => 'FK-VIS-001',
            'kategori'            => 'iklan',
            'tipe_faktur'         => 'reguler',
            'customer_id'         => $customer->id,
            'tanggal_faktur'      => $tgl,
            'jatuh_tempo'         => now()->addDays(14)->toDateString(),
            'total_tagihan'       => 1120000,
            'total_terbayar'      => 0,
            'sisa_piutang'        => 1120000,
            'status'              => 'belum_bayar',
            'status_bayar'        => 'belum_bayar',
            'is_pulled_akuntansi' => false,
            'created_by'          => $fakturUser->id,
        ]);

        // Sebelum ditarik Akuntansi: TIDAK muncul di Faktur, Kasir, maupun Belanja Pemasang
        $this->actingAs($fakturUser)->get(route('keuangan.faktur.index'))
            ->assertOk()->assertDontSee('FK-VIS-001');
        $this->actingAs($kasirUser)->get(route('kasir.penerimaan.iklan'))
            ->assertOk()->assertDontSee('FK-VIS-001');
        $this->actingAs($this->user)->get(route('accounting.iklan.belanja'))
            ->assertOk()->assertDontSee('FK-VIS-001');

        // Setelah Akuntansi Tarik Data & Posting GL (JP_I): muncul resmi di Faktur, Kasir, Belanja Pemasang, dan Sub-Ledger
        $this->actingAs($this->user)->post(route('accounting.iklan.tarik-penjualan'), ['tanggal' => $tgl])
            ->assertSessionHas('success');
        $this->actingAs($this->user)->post(route('accounting.iklan.proses-hitung-penjualan'), ['tanggal' => $tgl])
            ->assertSessionHas('success');

        $this->actingAs($fakturUser)->get(route('keuangan.faktur.index'))
            ->assertOk()->assertSee('FK-VIS-001');
        $this->actingAs($kasirUser)->get(route('kasir.penerimaan.iklan'))
            ->assertOk()->assertSee('FK-VIS-001');
        $this->actingAs($this->user)->get(route('accounting.iklan.belanja'))
            ->assertOk()->assertSee('FK-VIS-001');
        $this->actingAs($this->user)->get(route('accounting.cetak.iklan', ['tab' => 'piutang', 'tgl_mulai' => $tgl, 'tgl_selesai' => $tgl]))
            ->assertOk()->assertSee('FK-VIS-001');
    }
}

