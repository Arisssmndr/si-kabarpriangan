<?php

namespace Tests\Feature;

use App\Models\Agen;
use App\Models\Rute;
use App\Models\SirkulasiFakturBulanan;
use App\Models\SirkulasiRetur;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SirkulasiRuteDanAgenAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $userSirkulasi;
    protected User $userAccounting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userSirkulasi = User::factory()->create([
            'role'   => 'sirkulasi',
            'status' => 'active',
        ]);

        $this->userAccounting = User::factory()->create([
            'role'   => 'accounting',
            'status' => 'active',
        ]);
    }

    public function test_laporan_penjualan_sirkulasi_loads_fast_without_qr_code_overhead()
    {
        $response = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.penjualan'));

        $response->assertStatus(200);
        $response->assertSee('Laporan Penjualan Koran (Eksemplar)');
        $response->assertDontSee('Barcode QR');
        $response->assertDontSee('showQrModal');
        $response->assertDontSee('qr-svg');
        $response->assertDontSee('Sisa Piutang');

        $printResp = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.penjualan.print'));
        $printResp->assertStatus(200);
        $printResp->assertSee('LAPORAN PENJUALAN KORAN BULANAN HU. KABAR PRIANGAN');
        $printResp->assertSee('YANA SUPRIATNA');
        $printResp->assertSee('MOCH. AI NURDIN');
    }

    public function test_sirkulasi_dashboard_renders_status_200(): void
    {
        Agen::create([
            'kode_agen' => 'AGN260001',
            'nama_agen' => 'Agen Dashboard Test',
            'kategori'  => '11',
            'wilayah'   => 'Kota Tasikmalaya',
            'rute_kode' => '01',
            'status'    => 'aktif',
        ]);

        $this->actingAs($this->userSirkulasi)
            ->get(route('sirkulasi.dashboard'))
            ->assertStatus(200);
    }

    public function test_jam_cutoff_supports_midnight_00_00_flexibly(): void
    {
        $this->assertFalse(\App\Models\SistemConfig::hasTimePassed('00:00', '09:00'));
        $this->assertFalse(\App\Models\SistemConfig::hasTimePassed('00:00', '23:59'));
        $this->assertFalse(\App\Models\SistemConfig::hasTimePassed('23:30', '23:00'));
        $this->assertTrue(\App\Models\SistemConfig::hasTimePassed('17:00', '17:01'));

        $this->actingAs($this->userSirkulasi)
            ->get(route('sirkulasi.pengaturan.index'))
            ->assertStatus(200)
            ->assertDontSee('Preset Cepat');
    }

    public function test_tutup_buku_harian_uses_real_database_oplah_instead_of_hardcoded_numbers(): void
    {
        $agen = Agen::create([
            'kode_agen' => 'AGN260001',
            'nama_agen' => 'Agen Tutup Real Test',
            'kategori'  => '11',
            'wilayah'   => 'Kota Tasikmalaya',
            'rute_kode' => '01',
            'status'    => 'aktif',
        ]);

        \App\Services\SirkulasiDataService::saveJatahHarianMap('2027-03-05', [
            $agen->id => ['langganan' => 50, 'konsinyasi' => 30, 'gratis' => 6, 'pengenalan' => 5],
        ]);

        $resp = $this->actingAs($this->userSirkulasi)
            ->get(route('sirkulasi.jatah.tutup', ['mode' => 'semua', 'tanggal' => '2027-03-05', 'bulan' => '2027-03']));
        $resp->assertStatus(200);
        $resp->assertSee('91 eks');
        $resp->assertDontSee('12.500 eks');
        $resp->assertDontSee('185.000 eks');
    }

    public function test_salin_oplah_harian_rejects_empty_source_and_auto_latest_picks_most_recent_non_empty_date(): void
    {
        Cache::forget('locked_harian_2027-02-22');
        Cache::forget('jatah_harian_2027-02-21');
        Cache::forget('jatah_harian_2027-02-22');

        $agen = Agen::create([
            'kode_agen' => 'AGN260001',
            'nama_agen' => 'Agen Copy Test',
            'kategori'  => '11',
            'wilayah'   => 'Kota Tasikmalaya',
            'rute_kode' => '01',
            'status'    => 'aktif',
        ]);

        \App\Services\SirkulasiDataService::saveJatahHarianMap('2027-02-19', [
            $agen->id => ['langganan' => 10, 'konsinyasi' => 5, 'gratis' => 1, 'pengenalan' => 0],
        ]);
        \App\Services\SirkulasiDataService::saveJatahHarianMap('2027-02-20', [
            $agen->id => ['langganan' => 25, 'konsinyasi' => 15, 'gratis' => 2, 'pengenalan' => 0],
        ]);

        // 1. Tanggal 21 kosong -> salin manual 21 ke 22 harus ditolak
        $this->actingAs($this->userSirkulasi)->post(route('sirkulasi.jatah.copy.process'), [
            'sumber_tanggal' => '2027-02-21',
            'target_tanggal' => '2027-02-22',
            'jurusan'        => 'all',
        ])->assertSessionHas('error');

        $this->assertEmpty(\App\Services\SirkulasiDataService::getJatahHarianMap('2027-02-22'));

        // 2. Salin Terbaru (auto_latest=1) ke 22 harus otomatis ambil dari 20 (bukan 19)
        $resp = $this->actingAs($this->userSirkulasi)->post(route('sirkulasi.jatah.copy.process'), [
            'auto_latest'    => '1',
            'target_tanggal' => '2027-02-22',
            'jurusan'        => 'all',
        ]);
        $this->assertNull(session('error'), (string) session('error'));
        $resp->assertSessionHas('success');

        $copied = \App\Services\SirkulasiDataService::getJatahHarianMap('2027-02-22');
        $this->assertSame(25, $copied[$agen->id]['langganan']);
        $this->assertSame(15, $copied[$agen->id]['konsinyasi']);
        $this->assertSame(2, $copied[$agen->id]['gratis']);
    }

    public function test_sirkulasi_can_manage_master_rute()
    {
        // 1. Sirkulasi can view master rute list
        $response = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.tabel.rute'));
        $response->assertStatus(200);
        $response->assertSee('Master Rute');

        // 2. Sirkulasi can create a new route
        $storeResponse = $this->actingAs($this->userSirkulasi)->post(route('sirkulasi.tabel.rute.store'), [
            'kode'          => '99',
            'nama_rute'     => 'Jalur Uji Coba Cipatujah Timur',
            'armada'        => 'Mobil Box Testing (Z 9999 KP)',
            'sopir'         => 'Kru Testing',
            'jam_berangkat' => '02:00 WIB',
            'titik_tujuan'  => 'Cipatujah, Pamijahan',
            'alokasi_oplah' => 1200,
        ]);

        $storeResponse->assertRedirect(route('sirkulasi.tabel.rute'));
        $this->assertDatabaseHas('rutes', ['kode' => '99', 'nama_rute' => 'Jalur Uji Coba Cipatujah Timur']);

        // 3. Sirkulasi can update the route
        $rute = Rute::where('kode', '99')->first();
        $updateResponse = $this->actingAs($this->userSirkulasi)->put(route('sirkulasi.tabel.rute.update', $rute->id), [
            'nama_rute'     => 'Jalur Uji Coba Diperbarui',
            'armada'        => 'Mobil Box Testing Edit',
            'sopir'         => 'Kru Testing Edit',
            'jam_berangkat' => '02:30 WIB',
            'titik_tujuan'  => 'Cipatujah Baru',
            'alokasi_oplah' => 1500,
        ]);

        $updateResponse->assertRedirect(route('sirkulasi.tabel.rute'));
        $this->assertDatabaseHas('rutes', ['kode' => '99', 'nama_rute' => 'Jalur Uji Coba Diperbarui']);

        // 4. Sirkulasi can toggle status
        $this->actingAs($this->userSirkulasi)->patch(route('sirkulasi.tabel.rute.toggle', $rute->id));
        $this->assertEquals('nonaktif', $rute->fresh()->status);

        // 5. Sirkulasi can delete the route
        $deleteResponse = $this->actingAs($this->userSirkulasi)->delete(route('sirkulasi.tabel.rute.destroy', $rute->id));
        $deleteResponse->assertRedirect(route('sirkulasi.tabel.rute'));
        $this->assertDatabaseMissing('rutes', ['kode' => '99']);
    }

    public function test_sirkulasi_is_strictly_read_only_on_data_agen()
    {
        // View as Sirkulasi
        $response = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.tabel.agen'));
        $response->assertStatus(200);
        $response->assertSee('Mode Baca');
        $response->assertDontSee('modalTambahAgen');

        // Trying to POST as Sirkulasi must be rejected
        $postResponse = $this->actingAs($this->userSirkulasi)->post(route('sirkulasi.tabel.agen.store'), [
            'nama_agen'     => 'Agen Ilegal Sirkulasi',
            'kategori'      => '11',
            'wilayah_kode'  => '01',
            'jurusan_kode'  => '01',
            'jatah_default' => 50,
        ]);

        $postResponse->assertSessionHas('error');
        $this->assertDatabaseMissing('agens', ['nama_agen' => 'Agen Ilegal Sirkulasi']);
    }

    public function test_akuntansi_has_full_crud_authority_over_data_agen()
    {
        // 1. Akuntansi view agen management page
        $response = $this->actingAs($this->userAccounting)->get(route('accounting.sirkulasi.agen'));
        $response->assertStatus(200);
        $response->assertSee('Kelola Mitra Agen Sirkulasi');

        // 2. Akuntansi can add a new agent with proper master relations
        $storeResponse = $this->actingAs($this->userAccounting)->post(route('accounting.sirkulasi.agen.store'), [
            'kode_agen'      => 'AG-11-999',
            'nama_agen'      => 'Agen Baru Akuntansi',
            'kategori'       => '11',
            'wilayah_kode'   => '01',
            'jurusan_kode'   => '01',
            'alamat'         => 'Jl. Dr. Sukardjo No. 45 Tasikmalaya',
            'telepon'        => '081234567890',
        ]);

        $storeResponse->assertRedirect(route('accounting.sirkulasi.agen'));
        $this->assertDatabaseHas('agens', [
            'kode_agen'     => 'AG-11-999',
            'nama_agen'     => 'Agen Baru Akuntansi',
            'kategori'      => '11',
        ]);

        $agen = Agen::where('kode_agen', 'AG-11-999')->first();

        // 3. Akuntansi can update the agent
        $updateResponse = $this->actingAs($this->userAccounting)->put(route('accounting.sirkulasi.agen.update', $agen->id), [
            'nama_agen'      => 'Agen Akuntansi Sukses',
            'kategori'       => '11',
            'wilayah_kode'   => '01',
            'jurusan_kode'   => '01',
            'alamat'         => 'Jl. Baru No. 100',
            'telepon'        => '081234567899',
        ]);

        $updateResponse->assertRedirect(route('accounting.sirkulasi.agen'));
        $this->assertDatabaseHas('agens', [
            'kode_agen'     => 'AG-11-999',
            'nama_agen'     => 'Agen Akuntansi Sukses',
        ]);

        // 4. Akuntansi can toggle status
        $this->actingAs($this->userAccounting)->patch(route('accounting.sirkulasi.agen.toggle', $agen->id));
        $this->assertEquals('nonaktif', $agen->fresh()->status);

        // 5. Akuntansi can delete the agent
        $deleteResponse = $this->actingAs($this->userAccounting)->delete(route('accounting.sirkulasi.agen.destroy', $agen->id));
        $deleteResponse->assertRedirect(route('accounting.sirkulasi.agen'));
        $this->assertDatabaseMissing('agens', ['kode_agen' => 'AG-11-999']);
    }

    public function test_laporan_pemasaran_renders_all_eight_sirk_reports_with_flexible_filters_and_db_sync(): void
    {
        $agenTasik = Agen::create([
            'kode_agen'      => 'AG-11-771',
            'nama_agen'      => 'Agen Priangan Tasik',
            'kategori'       => '11',
            'rute_kode'      => '01',
            'wilayah'        => 'Tasikmalaya',
            'saldo_piutang'  => 500000,
            'status'         => 'aktif',
        ]);

        $agenGarut = Agen::create([
            'kode_agen'      => 'AG-11-772',
            'nama_agen'      => 'Agen Intan Garut',
            'kategori'       => '11',
            'rute_kode'      => '02',
            'wilayah'        => 'Garut',
            'saldo_piutang'  => 0,
            'status'         => 'aktif',
        ]);

        $tglTarget = '2026-11-26';
        Cache::put('jatah_harian_' . $tglTarget, [
            $agenTasik->id => ['langganan' => 70, 'konsinyasi' => 40, 'gratis' => 10, 'pengenalan' => 5, 'insidentil' => 0],
        ], now()->addDay());

        SirkulasiRetur::create([
            'no_bapr'                => 'BAPR-SRK-202611-901',
            'periode_bulan'          => '2026-11',
            'agen_id'                => $agenTasik->id,
            'kode_agen'              => $agenTasik->kode_agen,
            'nama_agen'              => $agenTasik->nama_agen,
            'tanggal_retur'          => $tglTarget,
            'jumlah_retur_fisik'     => 15,
            'jumlah_retur_disetujui' => 15,
            'status'                 => 'disetujui',
        ]);

        SirkulasiFakturBulanan::create([
            'no_faktur'            => 'FAK-SRK-202611-771',
            'periode_bulan'        => '2026-11',
            'agen_id'              => $agenTasik->id,
            'kode_agen'            => $agenTasik->kode_agen,
            'nama_agen'            => $agenTasik->nama_agen,
            'kategori_agen'        => '11',
            'wilayah'              => 'Tasikmalaya',
            'total_oplah_kirim'    => 3000,
            'total_retur_eks'      => 15,
            'oplah_bersih'         => 2985,
            'tarif_per_eks'        => 2800,
            'total_tagihan_kotor'  => 8400000,
            'total_potongan_retur' => 42000,
            'total_tagihan_bersih' => 8358000,
            'total_terbayar'       => 8358000,
            'sisa_piutang'         => 0,
            'status_pembayaran'    => 'lunas',
            'tanggal_faktur'       => '2026-11-26',
            'jatuh_tempo'          => '2026-12-10',
        ]);

        $tabs = [
            'distribusi-harian',
            'rekap-harian',
            'agen-besar',
            'sub-agen',
            'rekap-terbit-bulan',
            'rekap-jurusan',
            'oplah-tahun',
            'rekap-bln-wilayah',
        ];

        foreach ($tabs as $tab) {
            $resp = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.pemasaran', [
                'tab'          => $tab,
                'mode_periode' => 'harian',
                'tanggal'      => $tglTarget,
            ]));
            $resp->assertStatus(200);
            $resp->assertSee('Cetak Laporan Pemasaran');
            $resp->assertDontSee('Distribusi Koran');
        }

        // Verifikasi filter wilayah + pencarian + harian bekerja sekaligus pada tampilan & print
        $filteredResp = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.pemasaran', [
            'tab'          => 'agen-besar',
            'mode_periode' => 'harian',
            'tanggal'      => $tglTarget,
            'wilayah'      => '01',
            'q'            => 'Priangan Tasik',
        ]));
        $filteredResp->assertStatus(200);
        $filteredResp->assertSee('Agen Priangan Tasik');
        $filteredResp->assertSee('125 eks'); // 70+40+10+5 dari cache harian
        $filteredResp->assertDontSee('Agen Intan Garut');

        // Verifikasi judul print Distribusi & Rekapitulasi dinamis sesuai mode_periode
        $rekapMingguanPrint = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.pemasaran.print', [
            'tab'          => 'rekap-harian',
            'mode_periode' => 'mingguan',
            'tanggal'      => $tglTarget,
        ]));
        $rekapMingguanPrint->assertStatus(200);
        $rekapMingguanPrint->assertSee('LAPORAN REKAPITULASI MINGGUAN DISTRIBUSI AGEN BESAR/LANGSUNG HU. KABAR PRIANGAN');

        // Verifikasi cetak rekap harian continuous form dot matrix
        $rekapPrintResp = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.pemasaran.print', [
            'tab'          => 'rekap-harian',
            'mode_periode' => 'harian',
            'tanggal'      => $tglTarget,
        ]));
        $rekapPrintResp->assertStatus(200);
        $rekapPrintResp->assertSee('LAPORAN REKAPITULASI HARIAN DISTRIBUSI AGEN BESAR/LANGSUNG HU. KABAR PRIANGAN');
        $rekapPrintResp->assertSee('YANA SUPRIATNA');
        $rekapPrintResp->assertSee('MOCH. AI NURDIN');

        // Verifikasi halaman Cetak Fleksibel mencetak strictly sesuai filter aktif dengan format dot-matrix
        $printResp = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.pemasaran.print', [
            'tab'          => 'agen-besar',
            'mode_periode' => 'custom',
            'dari'         => $tglTarget,
            'sampai'       => $tglTarget,
            'wilayah'      => '01',
            'jurusan'      => '01',
            'q'            => 'Priangan Tasik',
        ]));
        $printResp->assertStatus(200);
        $printResp->assertSee('LAPORAN DISTRIBUSI AGEN BESAR HU. KABAR PRIANGAN');
        $printResp->assertSee('Agen Priangan Tasik');
        $printResp->assertDontSee('Agen Intan Garut');
        $printResp->assertSee('125 eks');
        $printResp->assertSee('YANA SUPRIATNA');

        // Verifikasi sinkronisasi default mode_periode per tab & tampilan web bersih tanpa blok TTD
        $webRekapResp = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.pemasaran', [
            'tab' => 'rekap-harian',
        ]));
        $webRekapResp->assertStatus(200);
        $webRekapResp->assertSee("mode: 'harian'", false);
        $webRekapResp->assertDontSee('YANA SUPRIATNA');
        $webRekapResp->assertDontSee('MOCH. AI NURDIN');

        $webOplahResp = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.pemasaran', [
            'tab' => 'oplah-tahun',
        ]));
        $webOplahResp->assertStatus(200);
        $webOplahResp->assertSee("mode: 'tahunan'", false);

        $printBlnWilResp = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.cetak.pemasaran.print', [
            'tab' => 'rekap-bln-wilayah',
        ]));
        $printBlnWilResp->assertStatus(200);
        $printBlnWilResp->assertSee('LAPORAN BULANAN PER WILAYAH HU. KABAR PRIANGAN');
        $printBlnWilResp->assertSee('YANA SUPRIATNA');
    }

    public function test_auto_kode_agen_generates_sequential_four_digits_from_0001(): void
    {
        $yy = now('Asia/Jakarta')->format('y');
        $this->actingAs($this->userAccounting)->post(route('accounting.sirkulasi.agen.store'), [
            'kode_agen'     => '',
            'nama_agen'     => 'Agen Urut Pertama',
            'kategori'      => '11',
            'wilayah_kode'  => '01',
            'jurusan_kode'  => '01',
        ])->assertRedirect(route('accounting.sirkulasi.agen'));

        $this->assertDatabaseHas('agens', [
            'kode_agen' => "AGN{$yy}0001",
            'nama_agen' => 'Agen Urut Pertama',
        ]);

        // Agen kedua otomatis mendapat AGN{YY}0002
        $this->actingAs($this->userAccounting)->post(route('accounting.sirkulasi.agen.store'), [
            'nama_agen'     => 'Agen Urut Kedua',
            'kategori'      => '11',
            'wilayah_kode'  => '01',
            'jurusan_kode'  => '01',
        ])->assertRedirect(route('accounting.sirkulasi.agen'));

        $this->assertDatabaseHas('agens', [
            'kode_agen' => "AGN{$yy}0002",
            'nama_agen' => 'Agen Urut Kedua',
        ]);

        // Input angka pendek 1-4 digit di-pad otomatis menjadi AGN{YY}0005
        $this->actingAs($this->userAccounting)->post(route('accounting.sirkulasi.agen.store'), [
            'kode_agen'     => '5',
            'nama_agen'     => 'Agen Pad Lima',
            'kategori'      => '99',
            'wilayah_kode'  => '01',
            'jurusan_kode'  => '01',
        ])->assertRedirect(route('accounting.sirkulasi.agen'));

        $this->assertDatabaseHas('agens', [
            'kode_agen' => "AGN{$yy}0005",
            'nama_agen' => 'Agen Pad Lima',
        ]);
    }

    public function test_tarif_sirkulasi_crud_hanya_di_accounting_dan_sirkulasi_view_only(): void
    {
        \App\Models\SistemConfig::set('sirkulasi_harga_langganan', 2100, 'init');
        \App\Models\SistemConfig::set('sirkulasi_harga_eceran', 2100, 'init');

        // 1. Role Sirkulasi hanya bisa View-Only pada /sirkulasi/pengaturan
        $resSirkGet = $this->actingAs($this->userSirkulasi)->get(route('sirkulasi.pengaturan.index'));
        $resSirkGet->assertStatus(200);
        $resSirkGet->assertSee('Mode Baca (View-Only)');
        $resSirkGet->assertSee('<fieldset disabled', false);
        $resSirkGet->assertDontSee('Simpan Pengaturan');

        // 2. Role Sirkulasi ditolak jika memaksa POST update tarif
        $resSirkPost = $this->actingAs($this->userSirkulasi)->post(route('sirkulasi.pengaturan.update'), [
            'sirkulasi_harga_langganan'    => 9999,
            'sirkulasi_harga_eceran'       => 9999,
            'sirkulasi_harga_agen_besar'   => 9999,
            'sirkulasi_harga_cover_het'    => 9999,
            'sirkulasi_isi_bendel'         => 25,
            'sirkulasi_jam_cutoff'         => '14:00',
            'sirkulasi_batas_retur_persen' => 20,
            'sirkulasi_rasio_langganan'    => 60,
            'sirkulasi_rasio_konsinyasi'   => 30,
            'sirkulasi_rasio_gratis'       => 10,
        ]);
        $resSirkPost->assertRedirect();
        $resSirkPost->assertSessionHas('error');
        $this->assertEquals('2100', (string) \App\Models\SistemConfig::get('sirkulasi_harga_langganan'));

        // 3. Role Accounting bisa membuka halaman CRUD & mengubah tarif
        $this->actingAs($this->userAccounting)
            ->get(route('accounting.pengaturan.tarif-sirkulasi'))
            ->assertStatus(200)
            ->assertSee('Tarif');

        $this->actingAs($this->userAccounting)->post(route('accounting.pengaturan.tarif-sirkulasi.update'), [
            'sirkulasi_harga_langganan'    => 2200,
            'sirkulasi_harga_eceran'       => 2400,
            'sirkulasi_harga_agen_besar'   => 2150,
            'sirkulasi_harga_cover_het'    => 3500,
            'sirkulasi_isi_bendel'         => 25,
            'sirkulasi_jam_cutoff'         => '14:00',
            'sirkulasi_batas_retur_persen' => 20,
            'sirkulasi_rasio_langganan'    => 60,
            'sirkulasi_rasio_konsinyasi'   => 30,
            'sirkulasi_rasio_gratis'       => 10,
        ])->assertSessionHas('success');

        $this->assertEquals('2200', (string) \App\Models\SistemConfig::get('sirkulasi_harga_langganan'));
        $this->assertEquals('2400', (string) \App\Models\SistemConfig::get('sirkulasi_harga_eceran'));
    }
}
