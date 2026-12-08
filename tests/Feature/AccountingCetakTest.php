<?php

namespace Tests\Feature;

use App\Models\KasMasuk;
use App\Models\TransaksiKoran;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingCetakTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->user = User::where('role', 'accounting')->firstOrFail();
    }

    public function test_all_10_accounting_cetak_routes_render_official_document(): void
    {
        $routes = [
            'accounting.laporan.neraca.cetak',
            'accounting.laporan.laba-rugi.cetak',
            'accounting.laporan.arus-kas.cetak',
            'accounting.laporan.ekuitas.cetak',
            'accounting.laporan.rincian-beban.cetak',
            'accounting.gl.jurnal.cetak',
            'accounting.gl.buku-besar.cetak',
            'accounting.gl.neraca-lajur.cetak',
            'accounting.cetak.iklan.cetak',
            'accounting.cetak.sirkulasi.cetak',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($this->user)->get(route($routeName));

            $response->assertStatus(200);
            $response->assertSee('PT. BERKAH PIKIRAN RAKYAT');
            $response->assertSee('HARIAN UMUM KABAR PRIANGAN');
            $response->assertSee('window.print()', false);
            $response->assertSee('Disusun Oleh', false);
            $response->assertSee('Diperiksa Oleh', false);
            $response->assertSee('Disetujui Oleh', false);
        }
    }

    public function test_sirkulasi_pages_render_without_error(): void
    {
        $sirkulasiUser = User::where('role', 'sirkulasi')->first() ?? $this->user;

        $routes200 = [
            'sirkulasi.dashboard',
            'sirkulasi.tabel.agen',
            'sirkulasi.tabel.wilayah',
            'sirkulasi.tabel.pengepakan',
            'sirkulasi.tabel.jenis-agen',
            'sirkulasi.jatah.edit',
            'sirkulasi.jatah.copy',
            'sirkulasi.jatah.hitung',
            'sirkulasi.jatah.tutup',
            'sirkulasi.cetak.pemasaran',
            'sirkulasi.cetak.penjualan',
            'sirkulasi.cetak.nota-distribusi',
            'sirkulasi.cetak.alamat-agen',
        ];

        foreach ($routes200 as $routeName) {
            $response = $this->actingAs($sirkulasiUser)->get(route($routeName));
            $response->assertStatus(200);
        }

        $routesAliases = [
            'sirkulasi.jatah.harian',
            'sirkulasi.logistik.retur',
            'sirkulasi.logistik.surat-jalan',
            'sirkulasi.master.agen',
            'sirkulasi.master.pelanggan',
            'sirkulasi.laporan.pemasaran',
            'sirkulasi.laporan.penjualan',
        ];

        foreach ($routesAliases as $routeName) {
            $response = $this->actingAs($sirkulasiUser)->get(route($routeName));
            $response->assertStatus(302);
        }
    }

    public function test_subledger_iklan_default_hanya_tampilkan_data_sudah_cutoff_dan_sesuai_tgl_muat(): void
    {
        $orderDate = '2026-11-18';
        $muatDate = '2026-11-21';

        TransaksiKoran::create([
            'nofakturkoran'               => 'FK-CUTOFF-01',
            'tanggal_transaksikoran'      => $orderDate,
            'tanggal_muatkoran'           => $muatDate,
            'nama_pemasangkoran'          => 'PT Sudah Cutoff',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE Alpha',
            'insentif_transaksikoran'     => 50000,
            'totaltagihan_transaksikoran' => 1110000,
            'ppn_transaksikoran'          => 110000,
            'piutang_transaksikoran'      => 1110000,
            'status_order'                => 'Selesai',
            'is_pulled_akuntansi'         => true,
        ]);

        TransaksiKoran::create([
            'nofakturkoran'               => 'FK-OPEN-02',
            'tanggal_transaksikoran'      => $orderDate,
            'tanggal_muatkoran'           => $muatDate,
            'nama_pemasangkoran'          => 'PT Belum Cutoff',
            'alamat_pemasangkoran'        => 'Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'AE Beta',
            'insentif_transaksikoran'     => 25000,
            'totaltagihan_transaksikoran' => 555000,
            'ppn_transaksikoran'          => 55000,
            'piutang_transaksikoran'      => 555000,
            'status_order'                => 'Diproses',
            'is_pulled_akuntansi'         => false,
        ]);

        $baseQuery = [
            'tgl_mulai'   => '2026-11-20',
            'tgl_selesai' => '2026-11-25',
        ];

        foreach (['penjualan', 'piutang', 'saldo_piutang', 'insentif_ae', 'space_iklan'] as $tab) {
            $res = $this->actingAs($this->user)->get(route('accounting.cetak.iklan', array_merge($baseQuery, ['tab' => $tab])));
            $res->assertStatus(200);
            $res->assertSee('FK-CUTOFF-01');
            $res->assertDontSee('FK-OPEN-02');
        }

        $resAe = $this->actingAs($this->user)->get(route('accounting.cetak.iklan', array_merge($baseQuery, ['tab' => 'piutang_ae'])));
        $resAe->assertStatus(200);
        $resAe->assertSee('AE Alpha');
        $resAe->assertDontSee('AE Beta');

        // Saat memilih opsi Semua (all), transaksi yang belum cut-off ikut tampil
        $resAll = $this->actingAs($this->user)->get(route('accounting.cetak.iklan', array_merge($baseQuery, [
            'tab'           => 'penjualan',
            'status_cutoff' => 'all',
        ])));
        $resAll->assertStatus(200);
        $resAll->assertSee('FK-CUTOFF-01');
        $resAll->assertSee('FK-OPEN-02');

        // Mode cetak resmi menunjukkan status SUDAH CUT-OFF (GL) secara default
        $resCetak = $this->actingAs($this->user)->get(route('accounting.cetak.iklan.cetak', $baseQuery));
        $resCetak->assertStatus(200);
        $resCetak->assertSee('SUDAH CUT-OFF (GL)');
        $resCetak->assertSee('FK-CUTOFF-01');
        $resCetak->assertDontSee('FK-OPEN-02');
    }

    public function test_subledger_pembayaran_iklan_dan_sirkulasi_default_hanya_tampilkan_sudah_cutoff(): void
    {
        $tgl = Carbon::today()->toDateString();

        KasMasuk::create([
            'no_kuitansi'          => 'BKM-IKL-CUTOFF',
            'no_bkm'               => 'BKM-IKL-CUTOFF',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $tgl,
            'tgl_transaksi'        => $tgl,
            'kode_bagian'          => '01',
            'tipe_transaksi'       => 'iklan',
            'terima_dari'          => 'Klien Iklan Posted',
            'nama_pembayar'        => 'Klien Iklan Posted',
            'jumlah_dibayar'       => 500000,
            'jumlah_diterima'      => 500000,
            'is_pulled_accounting' => true,
        ]);

        KasMasuk::create([
            'no_kuitansi'          => 'BKM-IKL-OPEN',
            'no_bkm'               => 'BKM-IKL-OPEN',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $tgl,
            'tgl_transaksi'        => $tgl,
            'kode_bagian'          => '01',
            'tipe_transaksi'       => 'iklan',
            'terima_dari'          => 'Klien Iklan Unpulled',
            'nama_pembayar'        => 'Klien Iklan Unpulled',
            'jumlah_dibayar'       => 300000,
            'jumlah_diterima'      => 300000,
            'is_pulled_accounting' => false,
        ]);

        KasMasuk::create([
            'no_kuitansi'          => 'BKM-SIR-CUTOFF',
            'no_bkm'               => 'BKM-SIR-CUTOFF',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $tgl,
            'tgl_transaksi'        => $tgl,
            'kode_bagian'          => '02',
            'tipe_transaksi'       => 'sirkulasi',
            'terima_dari'          => 'Agen Sirkulasi Posted',
            'nama_pembayar'        => 'Agen Sirkulasi Posted',
            'jumlah_dibayar'       => 400000,
            'jumlah_diterima'      => 400000,
            'is_pulled_accounting' => true,
        ]);

        KasMasuk::create([
            'no_kuitansi'          => 'BKM-SIR-OPEN',
            'no_bkm'               => 'BKM-SIR-OPEN',
            'jenis_dokumen'        => 'BKM',
            'tanggal_terima'       => $tgl,
            'tgl_transaksi'        => $tgl,
            'kode_bagian'          => '02',
            'tipe_transaksi'       => 'sirkulasi',
            'terima_dari'          => 'Agen Sirkulasi Unpulled',
            'nama_pembayar'        => 'Agen Sirkulasi Unpulled',
            'jumlah_dibayar'       => 200000,
            'jumlah_diterima'      => 200000,
            'is_pulled_accounting' => false,
        ]);

        $resIklan = $this->actingAs($this->user)->get(route('accounting.cetak.iklan', [
            'tab'         => 'pembayaran',
            'tgl_mulai'   => $tgl,
            'tgl_selesai' => $tgl,
        ]));
        $resIklan->assertStatus(200);
        $resIklan->assertSee('BKM-IKL-CUTOFF');
        $resIklan->assertDontSee('BKM-IKL-OPEN');

        $resIklanAll = $this->actingAs($this->user)->get(route('accounting.cetak.iklan', [
            'tab'           => 'pembayaran',
            'tgl_mulai'     => $tgl,
            'tgl_selesai'   => $tgl,
            'status_cutoff' => 'all',
        ]));
        $resIklanAll->assertStatus(200);
        $resIklanAll->assertSee('BKM-IKL-CUTOFF');
        $resIklanAll->assertSee('BKM-IKL-OPEN');

        $resSirk = $this->actingAs($this->user)->get(route('accounting.cetak.sirkulasi', [
            'tab'         => 'pembayaran',
            'tgl_mulai'   => $tgl,
            'tgl_selesai' => $tgl,
        ]));
        $resSirk->assertStatus(200);
        $resSirk->assertSee('BKM-SIR-CUTOFF');
        $resSirk->assertDontSee('BKM-SIR-OPEN');
    }
}
