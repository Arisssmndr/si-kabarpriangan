<?php

namespace Tests\Feature;

use App\Models\AkunPerkiraan;
use App\Models\DailyCutoff;
use App\Models\JurnalUmum;
use App\Models\LogHitungAkuntansi;
use App\Models\MemoUnlock;
use App\Models\PeriodeAkuntansi;
use App\Models\SistemConfig;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use App\Models\User;
use App\Services\AccountingService;
use Carbon\Carbon;
use Database\Seeders\AkunPerkiraanSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AccountingIklanAutoTarikTest extends TestCase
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

    protected function createTransaksiKoran(string $noFaktur, string $tanggal, float $tagihan, float $ppn): TransaksiKoran
    {
        return TransaksiKoran::create([
            'nofakturkoran' => $noFaktur,
            'tanggal_transaksikoran' => $tanggal,
            'tanggal_muatkoran' => $tanggal,
            'nama_pemasangkoran' => 'PT Advertindo Test',
            'alamat_pemasangkoran' => 'Jl. Merdeka No. 1, Tasikmalaya',
            'id_iklankoran' => 1,
            'sales_iklankoran' => 'Sales Lapangan',
            'totaltagihan_transaksikoran' => $tagihan,
            'ppn_transaksikoran' => $ppn,
            'piutang_transaksikoran' => $tagihan,
            'status_order' => 'Selesai',
        ]);
    }

    public function test_ui_hitung_penjualan_shows_dynamic_cutoff_badge(): void
    {
        SistemConfig::set('jam_cutoff_iklan', '15:30');

        $response = $this->actingAs($this->accountingUser)
            ->get(route('accounting.iklan.hitung-penjualan'));

        $response->assertStatus(200);
        $response->assertSee('Cut-Off Iklan:');
        $response->assertSee('15:30 WIB');
        $response->assertSee('Tarik Data');
    }

    public function test_penarikan_gagal_jika_belum_mencapai_jam_cutoff_tanpa_force(): void
    {
        // Set jam cutoff di masa depan hari ini (misal 23:59)
        SistemConfig::set('jam_cutoff_iklan', '23:59');

        $today = Carbon::today()->toDateString();

        // Buat 1 transaksi iklan koran hari ini
        $this->createTransaksiKoran('FK-TEST-001', $today, 1110000, 110000);

        $service = app(AccountingService::class);
        $tarikRes = $service->tarikPenjualanIklan($today, $this->accountingUser->id, force: false);
        $this->assertFalse($tarikRes['success']);
        $this->assertStringContainsString('Belum melewati jam cut-off', $tarikRes['message']);

        $result = $service->prosesHitungPenjualanIklan($today, $this->accountingUser->id, isAuto: false, force: false);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Belum melewati jam cut-off', $result['message']);
    }

    public function test_penarikan_berhasil_saat_lewat_cutoff_atau_dengan_force(): void
    {
        // Set cutoff di masa lalu (misal 01:00)
        SistemConfig::set('jam_cutoff_iklan', '01:00');

        $today = Carbon::today()->toDateString();

        $this->createTransaksiKoran('FK-TEST-002', $today, 1110000, 110000);

        $service = app(AccountingService::class);
        $tarikRes = $service->tarikPenjualanIklan($today, $this->accountingUser->id, force: false);
        $this->assertTrue($tarikRes['success'], $tarikRes['message'] ?? '');

        $result = $service->prosesHitungPenjualanIklan($today, $this->accountingUser->id, isAuto: false, force: false);

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['jurnal']);
        $this->assertGreaterThan(0, (float) $result['jurnal']->total_debet);
        $this->assertEquals((float) $result['jurnal']->total_debet, (float) $result['jurnal']->total_kredit);

        // Pastikan terekam di log hitung akuntansi
        $this->assertTrue(LogHitungAkuntansi::sudahDihitung('penjualan_iklan', $today));
    }

    public function test_artisan_command_auto_tarik_penjualan_iklan_runs_successfully(): void
    {
        SistemConfig::set('jam_cutoff_iklan', '01:00');
        $today = Carbon::today()->toDateString();

        $this->createTransaksiKoran('FK-TEST-003', $today, 2220000, 220000);

        $exitCode = Artisan::call('accounting:auto-tarik-penjualan-iklan', ['--force' => true]);
        $this->assertEquals(0, $exitCode);

        $output = Artisan::output();
        $this->assertStringContainsString('Berhasil', $output);
    }
}
