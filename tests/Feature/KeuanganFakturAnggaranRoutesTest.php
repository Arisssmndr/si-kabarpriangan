<?php

namespace Tests\Feature;

use App\Models\User;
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
            route('keuangan.invoice.index'),
            route('keuangan.invoice.create'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($userFaktur)->get($url);
            $response->assertStatus(200);
        }

        // Uji simpan, tampil, edit, dan cetak Invoice & Kwitansi Iklan (modul dev-riki)
        $resStore = $this->actingAs($userFaktur)->post(route('keuangan.invoice.store'), [
            'no_invoice'            => '001/INV/KP/XII/2026',
            'kepada'                => 'PT Uji Coba Iklan',
            'tanggal_invoice'       => now()->toDateString(),
            'deskripsi'             => 'Pemasangan Iklan Display Halaman Utama',
            'qty'                   => 1,
            'unit_price'            => 1000000,
            'subtotal'              => 1000000,
            'dpp'                   => 1000000,
            'ppn_persen'            => 11,
            'ppn_nominal'           => 110000,
            'total_amount'          => 1110000,
            'kota_terbit'           => 'Tasikmalaya',
            'nama_penandatangan'    => 'Eli Yulianti',
            'jabatan_penandatangan' => 'Manager Keuangan',
            'status_pembayaran'     => 'belum_lunas',
        ]);
        $invoice = \App\Models\InvoiceIklan::where('no_invoice', '001/INV/KP/XII/2026')->firstOrFail();
        $resStore->assertRedirect(route('keuangan.invoice.show', $invoice->id));

        $this->actingAs($userFaktur)->get(route('keuangan.invoice.show', $invoice->id))->assertStatus(200);
        $this->actingAs($userFaktur)->get(route('keuangan.invoice.edit', $invoice->id))->assertStatus(200);
        $this->actingAs($userFaktur)->get(route('keuangan.invoice.cetak-invoice', $invoice->id))->assertStatus(200);
        $this->actingAs($userFaktur)->get(route('keuangan.invoice.cetak-kwitansi', $invoice->id))->assertStatus(200);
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

        // Uji filter bidang & 17 bidang resmi pada Tabel Master Perkiraan
        $resPerkiraanFiltered = $this->actingAs($userAnggaran)->get(route('keuangan.anggaran.tabel.perkiraan', ['bidang' => '21']));
        $resPerkiraanFiltered->assertStatus(200);
        $resPerkiraanFiltered->assertSee('21 - On Line');

        // Uji simpan plafon RAB per kode perkiraan (fitur dev-riki)
        $periode = date('Y-m');
        $resStoreRab = $this->actingAs($userAnggaran)->post(route('keuangan.anggaran.entry.rab.store'), [
            'periode'         => $periode,
            'kode_bagian'     => '01',
            'kode_perkiraan'  => '6.00.01.00.01.02.00.00',
            'plafon_anggaran' => 7500000,
            'keterangan'      => 'Penyesuaian RAB Gaji Iklan',
        ]);
        $resStoreRab->assertRedirect();
        $this->assertDatabaseHas('anggaran_rabs', [
            'periode'        => $periode,
            'kode_bagian'    => '01',
            'kode_perkiraan' => '6.00.01.00.01.02.00.00',
        ]);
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
}
