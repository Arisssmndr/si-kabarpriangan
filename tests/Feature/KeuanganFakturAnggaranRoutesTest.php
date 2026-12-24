<?php

namespace Tests\Feature;

use App\Models\BuktiPengeluaran;
use App\Models\Customer;
use App\Models\Faktur;
use App\Models\KasKeluar;
use App\Models\KasTransaksi;
use App\Models\PengajuanAnggaran;
use App\Models\TransaksiKoran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganFakturAnggaranRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\AkunPerkiraanSeeder::class);
    }

    public function test_faktur_routes_accessible_by_faktur_role(): void
    {
        $userFaktur = User::factory()->create([
            'role' => 'faktur',
            'status' => 'active',
        ]);

        $routes = [
            route('keuangan.faktur.index'),
            route('keuangan.faktur.create'),
            route('keuangan.faktur.stok-opname'),
            route('keuangan.faktur.sirkulasi.index'),
            route('keuangan.faktur.sirkulasi.susulan'),
            route('keuangan.faktur.sirkulasi.rekap'),
            route('keuangan.faktur.sirkulasi.insidentil'),
            route('keuangan.faktur.cetak-rekap'),
            route('keuangan.inkaso.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($userFaktur)->get($url);
            $response->assertStatus(200);
        }
    }

    public function test_anggaran_routes_accessible_by_anggaran_role(): void
    {
        $userAnggaran = User::factory()->create([
            'role' => 'anggaran',
            'status' => 'active',
        ]);

        $routes = [
            route('keuangan.anggaran.index'),
            route('keuangan.anggaran.create'),
            route('keuangan.anggaran.tabel.bidang'),
            route('keuangan.anggaran.tabel.perkiraan'),
            route('keuangan.anggaran.tabel.rekening-bank'),
            route('keuangan.anggaran.entry.rab'),
            route('keuangan.anggaran.entry.dp-kasbon'),
            route('keuangan.anggaran.entry.tutup-anggaran'),
            route('keuangan.anggaran.rekap-bp'),
            route('keuangan.anggaran.cetak.index'),
            route('keuangan.anggaran.cetak.seluruh-bidang'),
            route('keuangan.anggaran.cetak.per-bidang'),
            route('keuangan.anggaran.cetak.bp-tanggal'),
            route('keuangan.anggaran.cetak.bp-bulan'),
            route('keuangan.anggaran.cetak.rekap-bidang-coa'),
            route('keuangan.anggaran.cetak.cetak-ulang-bp'),
            route('keuangan.anggaran.cetak.tahunan'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($userAnggaran)->get($url);
            $response->assertStatus(200);
        }
    }

    public function test_keuangan_dashboard_accessible_by_admin_keuangan(): void
    {
        $userKeuangan = User::factory()->create([
            'role' => 'admin_keuangan',
            'status' => 'active',
        ]);

        $routes = [
            route('keuangan.dashboard'),
            route('keuangan.alur'),
            route('keuangan.kas.index'),
            route('keuangan.kas.harian'),
            route('keuangan.kas.bulanan'),
            route('keuangan.laporan', ['tab' => 'harian']),
            route('keuangan.laporan', ['tab' => 'bulanan']),
            route('keuangan.laporan', ['tab' => 'inkaso']),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($userKeuangan)->get($url);
            $response->assertStatus(200);
        }
    }

    public function test_manajer_keuangan_roles_have_full_keuangan_access_and_unified_sidebar(): void
    {
        foreach (['keuangan', 'manajer_keuangan', 'admin_keuangan', 'kepala_divisi'] as $role) {
            $manager = User::factory()->create([
                'role' => $role,
                'status' => 'active',
            ]);

            $this->assertTrue($manager->isManajerKeuangan(), "Expected {$role} to pass isManajerKeuangan()");
            $this->actingAs($manager)->get('/dashboard')->assertRedirect(route('keuangan.dashboard'));

            $routes = [
                route('keuangan.dashboard'),
                route('keuangan.alur'),
                route('keuangan.faktur.index'),
                route('keuangan.faktur.create'),
                route('keuangan.invoice.index'),
                route('keuangan.inkaso.index'),
                route('keuangan.anggaran.index'),
                route('keuangan.anggaran.tabel.perkiraan'),
                route('keuangan.anggaran.tabel.rekening-bank'),
                route('keuangan.anggaran.cetak.rekap-bidang-coa'),
                route('keuangan.kas.index'),
                route('keuangan.laporan'),
                route('laporan.aging-piutang'),
                route('kasir.utilitas.buka-kas'),
                route('kasir.laporan.posisi-kas'),
            ];

            foreach ($routes as $url) {
                $this->actingAs($manager)->get($url)->assertStatus(200);
            }

            $dash = $this->actingAs($manager)->get(route('keuangan.dashboard'));
            $dash->assertStatus(200)
                ->assertSee('Dashboard Keuangan')
                ->assertSee('Approval BP (Menunggu ACC)')
                ->assertSee('Buku Kas (Treasury)')
                ->assertSee('Otorisasi Buka Kas (Kasir)')
                ->assertDontSee('Dashboard Faktur');
        }
    }

    public function test_faktur_cetak_handles_lunas_without_pembayaran_and_cari_iklan_returns_flat_fields(): void
    {
        $user = User::factory()->create(['role' => 'keuangan', 'status' => 'active']);
        $customer = Customer::create([
            'nama_customer' => 'CV Sinar Priangan',
            'tipe'          => 'iklan',
            'alamat'        => 'Jl. HZ Mustofa Tasikmalaya',
        ]);

        $faktur = Faktur::create([
            'no_faktur'      => 'FK/CTK/2026/12/0010',
            'customer_id'    => $customer->id,
            'kategori'       => 'iklan',
            'tipe_faktur'    => 'reguler',
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo'    => Carbon::today()->addDays(14),
            'total_tagihan'  => 555000,
            'total_terbayar' => 555000,
            'sisa_piutang'   => 0,
            'status'         => 'lunas',
            'status_bayar'   => 'lunas',
            'created_by'     => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('keuangan.faktur.cetak', $faktur->id))
            ->assertStatus(200)
            ->assertSee('L U N A S');

        TransaksiKoran::create([
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'FO',
            'nofakturkoran'               => 'FK/CTK/2026/12/0011',
            'tanggal_transaksikoran'      => Carbon::today()->toDateString(),
            'tanggal_muatkoran'           => Carbon::today()->toDateString(),
            'nama_pemasangkoran'          => 'CV Sinar Priangan',
            'alamat_pemasangkoran'        => 'Jl. HZ Mustofa Tasikmalaya',
            'totaltagihan_transaksikoran' => 750000,
            'ppn_transaksikoran'          => 0,
            'jumlahbayar_transaksikoran'  => 0,
            'piutang_transaksikoran'      => 750000,
            'status_order'                => 'Menunggu_Bayar',
        ]);

        $this->actingAs($user)
            ->getJson(route('keuangan.faktur.cari-iklan', ['no_faktur' => 'FK/CTK/2026/12/0011']))
            ->assertStatus(200)
            ->assertJson([
                'success'       => true,
                'no_faktur'     => 'FK/CTK/2026/12/0011',
                'total_tagihan' => 750000,
            ])
            ->assertJsonStructure(['items']);
    }

    public function test_keuangan_dashboard_excludes_canceled_transactions(): void
    {
        $user = User::factory()->create(['role' => 'manajer_keuangan', 'status' => 'active']);
        $today = Carbon::today()->toDateString();

        TransaksiKoran::create([
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'FO',
            'nofakturkoran'               => 'FK/CTK/2026/12/0101',
            'tanggal_transaksikoran'      => $today,
            'tanggal_muatkoran'           => $today,
            'nama_pemasangkoran'          => 'Klien Aktif',
            'alamat_pemasangkoran'        => 'Jl. Sutisna Senjaya',
            'totaltagihan_transaksikoran' => 500000,
            'ppn_transaksikoran'          => 0,
            'jumlahbayar_transaksikoran'  => 500000,
            'piutang_transaksikoran'      => 0,
            'status_order'                => 'Lunas',
        ]);

        TransaksiKoran::create([
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'FO',
            'nofakturkoran'               => 'FK/CTK/2026/12/0102',
            'tanggal_transaksikoran'      => $today,
            'tanggal_muatkoran'           => $today,
            'nama_pemasangkoran'          => 'Klien Batal',
            'alamat_pemasangkoran'        => 'Jl. Sutisna Senjaya',
            'totaltagihan_transaksikoran' => 9000000,
            'ppn_transaksikoran'          => 0,
            'jumlahbayar_transaksikoran'  => 0,
            'piutang_transaksikoran'      => 9000000,
            'status_order'                => 'Batal',
        ]);

        $this->actingAs($user)
            ->get(route('keuangan.dashboard'))
            ->assertStatus(200)
            ->assertSee('500.000')
            ->assertDontSee('9.000.000')
            ->assertDontSee('Klien Batal');
    }

    public function test_inkaso_partial_setoran_marks_faktur_as_cicilan(): void
    {
        $manager = User::factory()->create(['role' => 'keuangan', 'status' => 'active']);
        $customer = Customer::create(['nama_customer' => 'Toko Berkah', 'tipe' => 'iklan']);

        $faktur = Faktur::create([
            'no_faktur'      => 'FK/CTK/2026/12/0201',
            'customer_id'    => $customer->id,
            'kategori'       => 'iklan',
            'tipe_faktur'    => 'reguler',
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo'    => Carbon::today()->addDays(14),
            'total_tagihan'  => 1000000,
            'total_terbayar' => 0,
            'sisa_piutang'   => 1000000,
            'status'         => 'belum_bayar',
            'status_bayar'   => 'belum_bayar',
            'created_by'     => $manager->id,
        ]);

        $this->actingAs($manager)->post(route('keuangan.inkaso.setoran.store'), [
            'faktur_id'       => $faktur->id,
            'nominal_setoran' => 400000,
            'tanggal_bayar'   => Carbon::today()->toDateString(),
            'metode_bayar'    => 'tunai',
            'catatan'         => 'Cicilan tahap 1',
        ])->assertSessionHasNoErrors();

        $faktur->refresh();
        $this->assertEquals('cicilan', $faktur->status);
        $this->assertEquals(600000, (float) $faktur->sisa_piutang);
    }

    public function test_anggaran_approval_rbac_and_cairkan_resolves_bidang_code(): void
    {
        $stafAnggaran = User::factory()->create(['role' => 'anggaran', 'status' => 'active']);
        $manajerKeuangan = User::factory()->create(['role' => 'manajer_keuangan', 'status' => 'active']);

        // Saldo kas awal agar proses pencairan BP dapat dieksekusi
        KasTransaksi::create([
            'tanggal'      => Carbon::today()->toDateString(),
            'jenis'        => 'masuk',
            'kategori_kas' => 'modal',
            'nominal'      => 5000000,
            'keterangan'   => 'Saldo awal pengujian',
            'created_by'   => $manajerKeuangan->id,
        ]);

        // Non-approver (anggaran) cannot force status_persetujuan = 'approved'
        $this->actingAs($stafAnggaran)->post(route('keuangan.anggaran.store'), [
            'no_pengajuan'      => 'ANG-TST-001',
            'divisi'            => 'redaksi',
            'tanggal_pengajuan' => Carbon::today()->toDateString(),
            'nominal_diajukan'  => 250000,
            'keterangan'        => 'Liputan khusus daerah',
            'status_persetujuan'=> 'approved',
        ])->assertRedirect(route('keuangan.anggaran.index'));

        $pengajuan = PengajuanAnggaran::where('no_pengajuan', 'ANG-TST-001')->firstOrFail();
        $this->assertEquals('pending', $pengajuan->status);

        // Staf Anggaran cannot hit approve endpoint
        $this->actingAs($stafAnggaran)->post(route('keuangan.anggaran.approve', $pengajuan->id))
            ->assertStatus(403);

        // Manajer Keuangan can approve and disburse, preserving Redaksi code '06'
        $this->actingAs($manajerKeuangan)->post(route('keuangan.anggaran.approve', $pengajuan->id), [
            'nominal_disetujui' => 250000,
        ])->assertSessionHasNoErrors();

        $this->assertEquals('approved', $pengajuan->fresh()->status);

        $this->actingAs($manajerKeuangan)->post(route('keuangan.anggaran.cairkan', $pengajuan->id), [
            'tanggal_cair' => Carbon::today()->toDateString(),
            'metode_bayar' => 'tunai',
        ])->assertSessionHasNoErrors();

        $this->assertEquals('cair', $pengajuan->fresh()->status);
        $bp = BuktiPengeluaran::where('pengajuan_anggaran_id', $pengajuan->id)->firstOrFail();
        $this->assertEquals('06', $bp->kode_bagian);
        $this->assertDatabaseHas('kas_keluars', [
            'bp_id'       => $bp->id,
            'kode_bagian' => '06',
        ]);
    }

    public function test_manajer_keuangan_sees_prominent_anggaran_approval_ui_and_bidang_filter(): void
    {
        $stafAnggaran = User::factory()->create(['role' => 'anggaran', 'status' => 'active']);
        $manajerKeuangan = User::factory()->create(['role' => 'keuangan', 'status' => 'active']);
        $adminKeuangan = User::factory()->create(['role' => 'admin_keuangan', 'status' => 'active']);

        $this->actingAs($stafAnggaran)->post(route('keuangan.anggaran.store'), [
            'no_pengajuan'      => 'ANG-APR-001',
            'divisi'            => 'iklan',
            'tanggal_pengajuan' => Carbon::today()->toDateString(),
            'nominal_diajukan'  => 900000,
            'keterangan'        => 'Biaya promosi event iklan',
        ])->assertRedirect(route('keuangan.anggaran.index'));

        $pengajuan = PengajuanAnggaran::where('no_pengajuan', 'ANG-APR-001')->firstOrFail();

        // Manajer Keuangan & Admin Keuangan see prominent approval panel + ACC/Tolak buttons on both all and pending tabs
        foreach ([$manajerKeuangan, $adminKeuangan] as $approver) {
            foreach ([route('keuangan.anggaran.index'), route('keuangan.anggaran.index', ['tab' => 'pending'])] as $url) {
                $resp = $this->actingAs($approver)->get($url);
                $resp->assertStatus(200);
                $resp->assertSee('id="panel-approval-keuangan"', false);
                $resp->assertSee('Setujui (ACC)');
                $resp->assertSee('Tolak');
                $resp->assertSee('ANG-APR-001');
                $resp->assertSee('Filter Bidang (01 s/d 21)');
            }

            // Voucher page for pending request also exposes approve/reject action bar
            $this->actingAs($approver)->get(route('keuangan.anggaran.voucher', $pengajuan->id))
                ->assertStatus(200)
                ->assertSee('Setujui (ACC)')
                ->assertSee('MENUNGGU PERSETUJUAN (ACC)');
        }

        // Filtering by Bidang code '01' matches stored slug 'iklan'
        $filtered = $this->actingAs($manajerKeuangan)->get(route('keuangan.anggaran.index', ['divisi' => '01']));
        $filtered->assertStatus(200)->assertSee('ANG-APR-001');

        // Staf Anggaran cannot see ACC approval queue or approve buttons
        $stafView = $this->actingAs($stafAnggaran)->get(route('keuangan.anggaran.index', ['tab' => 'pending']));
        $stafView->assertStatus(200);
        $stafView->assertDontSee('id="panel-approval-keuangan"', false);
        $stafView->assertSee('Menunggu ACC Keuangan');
        $stafView->assertDontSee('Buku Kas (Treasury)');
        $stafView->assertDontSee('Kas &amp; Perbendaharaan', false);

        // Divisi Anggaran tidak memiliki akses menu atau route Kas (Buku Kas / Harian / Bulanan)
        foreach ([
            route('keuangan.kas.index'),
            route('keuangan.kas.harian'),
            route('keuangan.kas.bulanan'),
            route('keuangan.kas.cetak'),
        ] as $kasUrl) {
            $this->actingAs($stafAnggaran)->get($kasUrl)->assertStatus(403);
        }

        // Dashboard Anggaran tidak menampilkan kartu Buka Buku Kas
        $this->actingAs($stafAnggaran)->get(route('keuangan.dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Buka Buku Kas');

        // Setelah Manajer Keuangan ACC, pengajuan masuk otomatis ke halaman Kas (Siap Dicairkan di Kas)
        // dan Divisi Anggaran tidak memiliki tombol/akses cairkan di halaman Anggaran
        $this->actingAs($manajerKeuangan)->post(route('keuangan.anggaran.approve', $pengajuan->id), [
            'nominal_disetujui' => 900000,
        ])->assertSessionHasNoErrors();

        $this->actingAs($stafAnggaran)->post(route('keuangan.anggaran.cairkan', $pengajuan->id), [
            'tanggal_cair' => Carbon::today()->toDateString(),
            'metode_bayar' => 'kas_fisik',
        ])->assertStatus(403);

        $this->actingAs($stafAnggaran)->get(route('keuangan.anggaran.index', ['tab' => 'approved']))
            ->assertStatus(200)
            ->assertDontSee('Cairkan ke Kasir')
            ->assertDontSee('Saldo Kas Tersedia')
            ->assertSee('Masuk Antrean Kas');

        $this->actingAs($manajerKeuangan)->get(route('keuangan.kas.index'))
            ->assertStatus(200)
            ->assertSee('id="panel-siap-cair-kas"', false)
            ->assertSee('ANG-APR-001')
            ->assertSee('Terbitkan BKK');
    }

    public function test_anggaran_coa_reads_and_writes_directly_from_accounting_akun_perkiraan(): void
    {
        $stafAnggaran = User::factory()->create(['role' => 'anggaran', 'status' => 'active']);

        // Tambah akun baru langsung di tabel Accounting (akun_perkiraan)
        \App\Models\AkunPerkiraan::create([
            'kode_bidang'    => '01',
            'nama_bidang'    => 'BIDANG 01 IKLAN',
            'kode_perkiraan' => '6.00.01.00.01.02.99.01',
            'nama_perkiraan' => 'Beban Promosi Sinkron Accounting',
            'kepala'         => 6,
            'kategori'       => 'BIDANG 01 IKLAN',
            'saldo_normal'   => 'debit',
            'status_aktif'   => true,
        ]);

        // Otomatis terbaca di helper getCoaPerBidang, Tabel Perkiraan Priangan, dan Entry RAB
        $coas = BuktiPengeluaran::getCoaPerBidang('01');
        $this->assertTrue(collect($coas)->contains('kode', '6.00.01.00.01.02.99.01'));

        $this->actingAs($stafAnggaran)->get(route('keuangan.anggaran.tabel.perkiraan', ['bidang' => '01']))
            ->assertStatus(200)
            ->assertSee('6.00.01.00.01.02.99.01')
            ->assertSee('Beban Promosi Sinkron Accounting');

        $this->actingAs($stafAnggaran)->get(route('keuangan.anggaran.entry.rab', ['kode_bagian' => '01', 'tab' => 'perkiraan']))
            ->assertStatus(200)
            ->assertSee('6.00.01.00.01.02.99.01');

        // Tambah akun dari Anggaran juga langsung tersimpan di akun_perkiraan Accounting
        $this->actingAs($stafAnggaran)->post(route('keuangan.anggaran.tabel.perkiraan.store'), [
            'kode'        => '6.00.01.00.01.02.99.02',
            'nama'        => 'Beban Riset Iklan Baru',
            'kode_bagian' => '01',
            'kategori'    => 'BIDANG 01 IKLAN',
            'tipe'        => 'DEBIT',
        ])->assertRedirect(route('keuangan.anggaran.tabel.perkiraan'));

        $this->assertDatabaseHas('akun_perkiraan', [
            'kode_bidang'    => '01',
            'kode_perkiraan' => '6.00.01.00.01.02.99.02',
            'nama_perkiraan' => 'Beban Riset Iklan Baru',
            'status_aktif'   => true,
        ]);
    }
}
