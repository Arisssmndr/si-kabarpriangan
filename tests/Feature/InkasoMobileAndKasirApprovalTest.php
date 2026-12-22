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
use App\Services\AccountingService;
use Carbon\Carbon;
use Database\Seeders\AkunPerkiraanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InkasoMobileAndKasirApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles & user
        User::factory()->create([
            'id' => 1,
            'name' => 'Administrator',
            'email' => 'admin@kabar-priangan.com',
            'role' => 'administrator',
        ]);
    }

    public function test_inkaso_mobile_page_renders_for_authenticated_petugas_inkaso()
    {
        $petugas = User::factory()->create([
            'name' => 'Randi Kurnia',
            'email' => 'randi@kabar-priangan.com',
            'role' => 'petugas_inkaso',
        ]);

        $response = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile'));
        $response->assertStatus(200);
        $response->assertSee('Randi Kurnia');
        $response->assertSee('Kolektor Lapangan');
        $response->assertSee('Surat Tugas');
        $response->assertSee('Tagihan Aktif');
        $response->assertSee('Setoran BSK');
        $response->assertSee('Riwayat');
    }

    public function test_inkaso_can_accept_and_reject_assignment()
    {
        $petugas = User::factory()->create([
            'name' => 'Asep Saepuloh',
            'email' => 'asep@kabar-priangan.com',
            'role' => 'petugas_inkaso',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'Agen Sariksa Agency',
            'tipe' => 'sirkulasi',
            'kota' => 'Kota Tasikmalaya',
        ]);

        $faktur1 = Faktur::create([
            'no_faktur' => 'FAK-SRK-104-202611-AG002',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(14),
            'total_tagihan' => 30000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 30000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $tugas1 = PenugasanInkaso::create([
            'no_tugas' => 'TGS-INK-202611-0001',
            'faktur_id' => $faktur1->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'menunggu',
            'status_tugas' => 'berjalan',
        ]);

        // 1. Terima Tugas
        $response = $this->actingAs($petugas)->post(route('keuangan.inkaso.penugasan.konfirmasi', $tugas1->id), [
            'aksi' => 'terima',
        ]);
        $response->assertSessionHas('success');

        $tugas1->refresh();
        $this->assertEquals('diterima', $tugas1->status_konfirmasi);
        $this->assertEquals('berjalan', $tugas1->status_tugas);

        // 2. Tolak Tugas pada faktur kedua
        $faktur2 = Faktur::create([
            'no_faktur' => 'FAK-SRK-104-202611-AG003',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(14),
            'total_tagihan' => 15000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 15000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $tugas2 = PenugasanInkaso::create([
            'no_tugas' => 'TGS-INK-202611-0002',
            'faktur_id' => $faktur2->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'menunggu',
            'status_tugas' => 'berjalan',
        ]);

        $response2 = $this->actingAs($petugas)->post(route('keuangan.inkaso.penugasan.konfirmasi', $tugas2->id), [
            'aksi' => 'tolak',
            'alasan_penolakan' => 'Toko tutup permanen dan agen pindah rute',
        ]);
        $response2->assertSessionHas('warning');

        $tugas2->refresh();
        $this->assertEquals('ditolak', $tugas2->status_konfirmasi);
        $this->assertEquals('batal', $tugas2->status_tugas);
        $this->assertEquals('Toko tutup permanen dan agen pindah rute', $tugas2->alasan_penolakan);
    }

    public function test_inkaso_field_payment_and_kasir_scan_approval_lifecycle()
    {
        $petugas = User::factory()->create([
            'name' => 'Randi Kurnia',
            'email' => 'randi@kabar-priangan.com',
            'role' => 'petugas_inkaso',
        ]);

        $kasir = User::factory()->create([
            'name' => 'Siti Kasir',
            'email' => 'siti@kabar-priangan.com',
            'role' => 'kasir',
        ]);

        // Buat Shift Kasir Aktif
        $shift = ShiftKasir::create([
            'kasir_id' => $kasir->id,
            'nama_shift' => 'Shift Pagi',
            'tanggal_shift' => Carbon::today(),
            'saldo_awal' => 500000,
            'total_kas_masuk' => 0,
            'total_kas_keluar' => 0,
            'saldo_akhir' => 500000,
            'status' => 'open',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'Sariksa Agency',
            'tipe' => 'sirkulasi',
            'kota' => 'Kota Tasikmalaya',
        ]);

        // Faktur 30 Juta
        $faktur = Faktur::create([
            'no_faktur' => 'FAK-SRK-104-202611-AG002',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(14),
            'total_tagihan' => 30000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 30000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $tugas = PenugasanInkaso::create([
            'no_tugas' => 'TGS-INK-202611-0010',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'berjalan',
        ]);

        // 1. Petugas Inkaso mencatat pembayaran di lapangan: 10 Juta dari 30 Juta (Cicilan pertama)
        $responseBayar = $this->actingAs($petugas)->post(route('keuangan.inkaso.setoran-lapangan.store'), [
            'faktur_id' => $faktur->id,
            'penugasan_id' => $tugas->id,
            'nominal_bayar' => 10000000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Pembayaran pertama agen Sariksa',
        ]);

        $responseBayar->assertStatus(302);
        
        $setoran = SetoranInkasoLapangan::where('faktur_id', $faktur->id)->latest('id')->first();
        $this->assertNotNull($setoran);
        $this->assertEquals(10000000, (float) $setoran->nominal_titipan);
        $this->assertEquals('pending', $setoran->status_approval);
        $this->assertStringStartsWith('BSK-INK-', $setoran->no_bsk);

        // 2. Layar BSK Digital dapat diakses dengan Barcode & QR Code
        $responseBsk = $this->actingAs($petugas)->get(route('keuangan.inkaso.bsk.show', $setoran->no_bsk));
        $responseBsk->assertStatus(200);
        $responseBsk->assertSee($setoran->no_bsk);
        $responseBsk->assertSee('Rp 10.000.000');
        $responseBsk->assertSee('Tunjukkan QR Code BSK ini ke Kasir');

        // 3. Kasir scan API Barcode BSK
        $responseScan = $this->actingAs($kasir)->get(route('kasir.api.scan-bsk', $setoran->barcode_token));
        $responseScan->assertStatus(200);
        $responseScan->assertJson([
            'success' => true,
            'data' => [
                'no_bsk' => $setoran->no_bsk,
                'nominal_titipan' => 10000000,
                'no_faktur' => 'FAK-SRK-104-202611-AG002',
            ]
        ]);

        // 4. Kasir memverifikasi fisik uang dan klik APPROVE
        $responseApprove = $this->actingAs($kasir)->post(route('kasir.penerimaan.inkaso.approve', $setoran->id), [
            'catatan_kasir' => 'Uang fisik pas Rp 10.000.000 (100 lembar Rp 100.000) diverifikasi sah.',
        ]);
        $responseApprove->assertSessionHas('success');

        // 5. Verifikasi Efek Setelah Approve Kasir: HANYA kas masuk sementara & riwayat, piutang faktur BELUM berubah
        $setoran->refresh();
        $this->assertEquals('approved', $setoran->status_approval);
        $this->assertNotNull($setoran->no_kuitansi_kasir);
        $this->assertStringStartsWith('KI-02-', $setoran->no_kuitansi_kasir);

        $faktur->refresh();
        $this->assertEquals(0, (float) $faktur->total_terbayar);
        $this->assertEquals(30000000, (float) $faktur->sisa_piutang);
        $this->assertEquals('belum_bayar', $faktur->status);
        $this->assertDatabaseMissing('pembayaran_faktur', ['no_kwitansi' => $setoran->no_kuitansi_kasir]);

        // Kas Masuk sementara tercatat di Kasir
        $kasMasuk = KasMasuk::where('no_kuitansi', $setoran->no_kuitansi_kasir)->first();
        $this->assertNotNull($kasMasuk);
        $this->assertFalse((bool) $kasMasuk->is_pulled_accounting);
        $this->assertEquals(10000000, (float) $kasMasuk->jumlah_dibayar);
        $this->assertEquals('02', $kasMasuk->kode_bagian);
        $this->assertEquals($kasir->id, $kasMasuk->kasir_id);

        // 6. Tutup Kasir + Tarik Akuntansi -> BARU mengurangi piutang Faktur & menerbitkan PembayaranFaktur resmi
        $this->seed(AkunPerkiraanSeeder::class);
        $accounting = User::factory()->create(['role' => 'accounting']);
        $this->actingAs($kasir)->post(route('kasir.tutup-kasir'), [
            'fisik_kas'            => 10000000,
            'catatan_serah_terima' => 'Tutup kasir BSK',
        ])->assertSessionHas('success');

        $pullRes = app(AccountingService::class)->prosesHitungPembayaranSirkulasi(Carbon::today()->toDateString(), $accounting->id);
        $this->assertTrue($pullRes['success']);

        $faktur->refresh();
        $this->assertEquals(10000000, (float) $faktur->total_terbayar);
        $this->assertEquals(20000000, (float) $faktur->sisa_piutang);
        $this->assertEquals('cicilan', $faktur->status);
        $this->assertDatabaseHas('pembayaran_faktur', ['no_kwitansi' => $setoran->no_kuitansi_kasir, 'nominal_bayar' => 10000000]);
    }

    public function test_dashboard_redirects_petugas_inkaso_directly_to_mobile_inkaso(): void
    {
        $petugas = User::factory()->create([
            'email' => 'inkaso@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $response = $this->actingAs($petugas)->get(route('dashboard'));
        $response->assertRedirect(route('keuangan.inkaso.mobile'));
    }

    public function test_keuangan_dashboard_redirects_petugas_inkaso_to_mobile_inkaso(): void
    {
        $petugas = User::factory()->create([
            'email' => 'inkaso2@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $response = $this->actingAs($petugas)->get(route('keuangan.dashboard'));
        $response->assertRedirect(route('keuangan.inkaso.mobile'));
    }

    public function test_inkaso_root_redirects_to_mobile(): void
    {
        $petugas = User::factory()->create([
            'email' => 'inkaso3@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $response = $this->actingAs($petugas)->get(route('inkaso.root'));
        $response->assertRedirect(route('keuangan.inkaso.mobile'));
    }

    public function test_petugas_inkaso_cannot_access_desktop_assignment_page_and_is_redirected_to_mobile(): void
    {
        $petugas = User::factory()->create([
            'email' => 'inkaso4@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        // Karena route dilindungi role admin faktur/keuangan atau controller guard
        $response = $this->actingAs($petugas)->get(route('keuangan.inkaso.index'));
        $this->assertTrue(in_array($response->status(), [302, 403]));
        if ($response->status() === 302) {
            $response->assertRedirect(route('keuangan.inkaso.mobile'));
        }
    }

    public function test_petugas_inkaso_cannot_call_assign_route(): void
    {
        $petugas = User::factory()->create([
            'email' => 'inkaso5@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $response = $this->actingAs($petugas)->post(route('keuangan.inkaso.assign'), [
            'faktur_id' => 1,
            'tanggal_tugas' => Carbon::today()->toDateString(),
        ]);

        $response->assertRedirect(route('keuangan.inkaso.mobile'));
    }

    public function test_admin_faktur_can_assign_invoices_which_appear_in_inkaso_mobile_surat_tugas(): void
    {
        $adminFaktur = User::factory()->create([
            'email' => 'faktur@kabarpriangan.co.id',
            'role' => 'faktur',
        ]);

        $petugas = User::factory()->create([
            'name' => 'Budi Penagih',
            'email' => 'budi.inkaso@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'PT Semesta Priangan',
            'tipe' => 'iklan',
            'kota' => 'Kota Tasikmalaya',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-IKL-202611-099',
            'kategori' => 'iklan',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 5000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 5000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        // 1. Admin Faktur menugaskan faktur ke Petugas Inkaso
        $assignResponse = $this->actingAs($adminFaktur)->post(route('keuangan.inkaso.assign'), [
            'faktur_ids' => [$faktur->id],
            'petugas_id' => $petugas->id,
            'petugas_nama' => $petugas->name,
            'tanggal_tugas' => Carbon::today()->toDateString(),
            'catatan' => 'Segera tagih ke bagian keuangan PT Semesta Priangan',
        ]);

        $assignResponse->assertSessionHas('success');

        // 2. Petugas Inkaso membuka portal mobile dan faktur langsung ada di Surat Tugas
        $mobileResponse = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile'));
        $mobileResponse->assertStatus(200);
        $mobileResponse->assertSee('PT Semesta Priangan');
        $mobileResponse->assertSee('FAK-IKL-202611-099');
        $mobileResponse->assertSee('Terima Tugas');
        $mobileResponse->assertSee('Tolak Faktur Ini');
    }

    public function test_petugas_inkaso_visiting_other_division_is_redirected_to_mobile_without_403(): void
    {
        $petugas = User::factory()->create([
            'name' => 'Kolektor Riki',
            'email' => 'riki.inkaso@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        // Saat Petugas Inkaso mencoba membuka dashboard divisi lain (misal iklan/kasir/accounting), sistem tidak melempar 403 melainkan redirect aman ke mobile
        $response = $this->actingAs($petugas)->get('/iklan/dashboard');
        $response->assertRedirect(route('keuangan.inkaso.mobile'));
    }

    public function test_petugas_inkaso_partial_reject_only_rejects_selected_invoice(): void
    {
        $adminFaktur = User::factory()->create([
            'email' => 'faktur2@kabarpriangan.co.id',
            'role' => 'faktur',
        ]);

        $petugas = User::factory()->create([
            'name' => 'Ahmad Supardi',
            'email' => 'ahmad@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $customer1 = Customer::create([
            'nama_customer' => 'Agen Singaparna Barat',
            'tipe' => 'sirkulasi',
            'kota' => 'Kabupaten Tasikmalaya',
        ]);

        $customer2 = Customer::create([
            'nama_customer' => 'Agen Cihideung',
            'tipe' => 'sirkulasi',
            'kota' => 'Kota Tasikmalaya',
        ]);

        $faktur1 = Faktur::create([
            'no_faktur' => 'FAK-SRK-202611-001',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer1->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 2000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 2000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        $faktur2 = Faktur::create([
            'no_faktur' => 'FAK-SRK-202611-002',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer2->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 3000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 3000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        // Ditugaskan bersamaan dalam 1 batch
        $tugas1 = PenugasanInkaso::create([
            'no_tugas' => 'TGS-INK-202611-8888',
            'faktur_id' => $faktur1->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'menunggu',
            'status_tugas' => 'berjalan',
        ]);

        $tugas2 = PenugasanInkaso::create([
            'no_tugas' => 'TGS-INK-202611-8889',
            'faktur_id' => $faktur2->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'menunggu',
            'status_tugas' => 'berjalan',
        ]);

        // 1. Petugas menolak Faktur 1 saja (karena beda arah)
        $rejectResponse = $this->actingAs($petugas)->post(route('keuangan.inkaso.penugasan.konfirmasi', $tugas1->id), [
            'aksi' => 'tolak',
            'alasan_penolakan' => 'Beda arah rute (Singaparna terlalu jauh dari trayek hari ini)',
        ]);
        $rejectResponse->assertSessionHas('warning');

        $tugas1->refresh();
        $this->assertEquals('ditolak', $tugas1->status_konfirmasi);
        $this->assertEquals('batal', $tugas1->status_tugas);
        $this->assertEquals('Beda arah rute (Singaparna terlalu jauh dari trayek hari ini)', $tugas1->alasan_penolakan);

        // Faktur 2 harus TETAP menunggu dan TIDAK ikut terbatal!
        $tugas2->refresh();
        $this->assertEquals('menunggu', $tugas2->status_konfirmasi);
        $this->assertEquals('berjalan', $tugas2->status_tugas);

        // 2. Petugas menerima Faktur 2
        $acceptResponse = $this->actingAs($petugas)->post(route('keuangan.inkaso.penugasan.konfirmasi', $tugas2->id), [
            'aksi' => 'terima',
        ]);
        $acceptResponse->assertSessionHas('success');

        $tugas2->refresh();
        $this->assertEquals('diterima', $tugas2->status_konfirmasi);
        $this->assertEquals('berjalan', $tugas2->status_tugas);
    }

    public function test_inkaso_can_update_profile_name_telepon_and_foto_but_cannot_change_password(): void
    {
        $oldPasswordHash = bcrypt('passwordAwal123');
        $petugas = User::factory()->create([
            'name' => 'Kolektor Lapangan Asli',
            'email' => 'kolektor.asli@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
            'telepon' => '081234567890',
            'password' => $oldPasswordHash,
        ]);

        $fakePhoto = \Illuminate\Http\UploadedFile::fake()->image('profil_kolektor.jpg', 200, 200);

        $response = $this->actingAs($petugas)->post(route('keuangan.inkaso.profile.update'), [
            'name' => 'Ahmad Supardi, S.E.',
            'telepon' => '089988776655',
            'foto' => $fakePhoto,
            'password' => 'cobaGantiPasswordBaru123',
            'password_confirmation' => 'cobaGantiPasswordBaru123',
        ]);

        $response->assertRedirect(route('keuangan.inkaso.mobile', ['tab' => 'profil']));
        $response->assertSessionHas('success');

        $petugas->refresh();
        $this->assertEquals('Ahmad Supardi, S.E.', $petugas->name);
        $this->assertEquals('089988776655', $petugas->telepon);
        $this->assertNotNull($petugas->foto);
        $this->assertFileExists(public_path('uploads/avatars/' . $petugas->foto));

        // Verifikasi bahwa password TIDAK berubah sesuai kebijakan keamanan korporat
        $this->assertEquals($oldPasswordHash, $petugas->password);

        // Cleanup test uploaded file
        if (file_exists(public_path('uploads/avatars/' . $petugas->foto))) {
            @unlink(public_path('uploads/avatars/' . $petugas->foto));
        }
    }

    public function test_inkaso_mobile_renders_circular_whatsapp_style_avatar_and_profile_tab(): void
    {
        $petugas = User::factory()->create([
            'name' => 'Randi Penagih',
            'email' => 'randi.penagih@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
            'foto' => null, // Tanpa foto
        ]);

        $response = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile', ['tab' => 'profil']));
        $response->assertStatus(200);
        $response->assertSee('Randi Penagih');
        $response->assertSee('Profil');
        $response->assertSee('Nama Lengkap Petugas');
        $response->assertSee('Nomor HP / WhatsApp');
        // Assert keberadaan siluet bulat avatar WhatsApp default saat tanpa foto
        $response->assertSee('bg-[#CFD8DC]');
        $response->assertSee('WhatsApp Style Default Avatar', false);
        // Kebijakan keamanan korporat: form password ditiadakan
        $response->assertSee('Kebijakan Keamanan Akun Korporat');
        $response->assertDontSee('Ganti Kata Sandi');
        $response->assertDontSee('Kata Sandi Baru');
    }

    public function test_surat_penugasan_grup_binds_multiple_invoices_updates_dashboard_target_and_allows_partial_selesai(): void
    {
        $adminFaktur = User::factory()->create([
            'email' => 'admin.faktur.grup@kabarpriangan.co.id',
            'role' => 'faktur',
        ]);

        $petugas = User::factory()->create([
            'name' => 'Randi Grup Kolektor',
            'email' => 'randi.grup@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $kasir = User::factory()->create([
            'name' => 'Siti Kasir Grup',
            'email' => 'siti.grup@kabarpriangan.co.id',
            'role' => 'kasir',
        ]);

        ShiftKasir::create([
            'kasir_id' => $kasir->id,
            'nama_shift' => 'Shift Pagi',
            'tanggal_shift' => Carbon::today(),
            'saldo_awal' => 500000,
            'total_kas_masuk' => 0,
            'total_kas_keluar' => 0,
            'saldo_akhir' => 500000,
            'status' => 'open',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'Agen Berkah Grup',
            'tipe' => 'iklan',
            'kota' => 'Kota Tasikmalaya',
        ]);

        $faktur1 = Faktur::create([
            'no_faktur' => 'FAK-GRP-001',
            'kategori' => 'iklan',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 2000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 2000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        $faktur2 = Faktur::create([
            'no_faktur' => 'FAK-GRP-002',
            'kategori' => 'iklan',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 3000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 3000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        $faktur3 = Faktur::create([
            'no_faktur' => 'FAK-GRP-003',
            'kategori' => 'iklan',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 1000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 1000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        // 1. Admin assign 3 faktur sekaligus -> harus terikat 1 no_surat_grup (ST-YYYYMM-001)
        $this->actingAs($adminFaktur)->post(route('keuangan.inkaso.assign'), [
            'faktur_ids' => [$faktur1->id, $faktur2->id],
            'petugas_id' => $petugas->id,
            'petugas_nama' => $petugas->name,
            'tanggal_tugas' => Carbon::today()->toDateString(),
        ])->assertSessionHas('success');

        // Assign faktur ke-3 di hari yang sama ke petugas yang sama -> ikut terikat ke nomor surat aktif yg sama
        $this->actingAs($adminFaktur)->post(route('keuangan.inkaso.assign'), [
            'faktur_id' => $faktur3->id,
            'petugas_id' => $petugas->id,
            'petugas_nama' => $petugas->name,
            'tanggal_tugas' => Carbon::today()->toDateString(),
        ])->assertSessionHas('success');

        $tugasAll = PenugasanInkaso::whereIn('faktur_id', [$faktur1->id, $faktur2->id, $faktur3->id])->get();
        $this->assertCount(3, $tugasAll);
        $grupNumbers = $tugasAll->pluck('no_surat_grup')->unique();
        $this->assertCount(1, $grupNumbers);
        $noSuratGrup = $grupNumbers->first();
        $this->assertStringStartsWith('ST-', $noSuratGrup);

        // Sebelum surat diterima: Target Piutang Hari Ini masih Rp 0
        $beforeAccept = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile'));
        $beforeAccept->assertStatus(200);
        $beforeAccept->assertSee($noSuratGrup);
        $beforeAccept->assertSee('Terima Semua Surat Ini');
        $beforeAccept->assertSee('Rp 0');

        // 2. Petugas langsung terima seluruh surat grup
        $this->actingAs($petugas)
            ->post(route('keuangan.inkaso.penugasan.grup.konfirmasi', $noSuratGrup))
            ->assertSessionHas('success');

        // Target Piutang Hari Ini naik jadi Rp 6.000.000 (2jt + 3jt + 1jt)
        $afterAccept = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile'));
        $afterAccept->assertStatus(200);
        $afterAccept->assertSee('Rp 6.000.000');
        $afterAccept->assertSee('Selesai Penagihan Surat Ini');

        // 3. Faktur 1 dibayar Rp 1.500.000 -> status BSK pending & QR siap, masih bisa di-update sebelum surat disimpan
        $tugas1 = PenugasanInkaso::where('faktur_id', $faktur1->id)->first();
        $this->actingAs($petugas)->post(route('keuangan.inkaso.setoran-lapangan.store'), [
            'faktur_id' => $faktur1->id,
            'penugasan_id' => $tugas1->id,
            'nominal_bayar' => 1500000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Cicilan awal faktur 1',
        ]);

        $setoran1 = SetoranInkasoLapangan::where('faktur_id', $faktur1->id)->first();
        $penagihanView = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile', ['tab' => 'penagihan']));
        $penagihanView->assertStatus(200);
        $penagihanView->assertSee('QR Siap');
        $penagihanView->assertSee('Lihat QR');
        $penagihanView->assertSee('Ubah');

        // Update pembayaran BSK saat surat BELUM disimpan -> berhasil ubah jadi Rp 2.000.000
        $this->actingAs($petugas)->put(route('keuangan.inkaso.setoran-lapangan.update', $setoran1->id), [
            'nominal_bayar' => 2000000,
            'metode_bayar' => 'transfer',
            'keterangan_angsuran' => 'Revisi lunas faktur 1',
        ])->assertSessionHas('success');

        $setoran1->refresh();
        $this->assertEquals(2000000, (float) $setoran1->nominal_titipan);
        $this->assertEquals('transfer', $setoran1->metode_bayar);

        // Input BSK pada Faktur 2 juga (Rp 1.000.000), biarkan pending saat surat disimpan
        $tugas2 = PenugasanInkaso::where('faktur_id', $faktur2->id)->first();
        $this->actingAs($petugas)->post(route('keuangan.inkaso.setoran-lapangan.store'), [
            'faktur_id' => $faktur2->id,
            'penugasan_id' => $tugas2->id,
            'nominal_bayar' => 1000000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Cicilan faktur 2',
        ]);
        $setoran2 = SetoranInkasoLapangan::where('faktur_id', $faktur2->id)->first();

        // Kasir approve BSK faktur 1 -> target piutang berkurang jadi Rp 4.000.000
        $this->actingAs($kasir)
            ->post(route('kasir.penerimaan.inkaso.approve', $setoran1->id))
            ->assertSessionHas('success');

        $afterApprove = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile'));
        $afterApprove->assertStatus(200);
        $afterApprove->assertSee('Rp 4.000.000');
        $afterApprove->assertSee('FAK-GRP-001'); // Rincian surat tetap menampilkan faktur 1 yang lunas
        $afterApprove->assertSee('Selesai Penagihan Surat Ini');

        // Halaman Khusus Rincian Surat Penugasan bisa dibuka langsung & punya tombol Kembali
        $suratDetail = $this->actingAs($petugas)->get(route('keuangan.inkaso.surat-penugasan.show', $noSuratGrup));
        $suratDetail->assertStatus(200);
        $suratDetail->assertSee('Kembali');
        $suratDetail->assertSee('FAK-GRP-001');
        $suratDetail->assertSee('FAK-GRP-002');
        $suratDetail->assertSee('FAK-GRP-003');
        $suratDetail->assertSee('Selesai Penagihan Surat Ini');

        // 4. Petugas simpan & selesaikan surat grup walau Faktur 2 masih pending BSK & Faktur 3 belum bayar
        $selesaiRes = $this->actingAs($petugas)
            ->post(route('keuangan.inkaso.penugasan.grup.selesai', $noSuratGrup));
        $selesaiRes->assertRedirect(route('keuangan.inkaso.mobile', ['tab' => 'riwayat']));
        $selesaiRes->assertSessionHas('success');

        $this->assertEquals(0, PenugasanInkaso::where('no_surat_grup', $noSuratGrup)->where('status_tugas', 'berjalan')->count());

        // Setelah surat disimpan/selesai, BSK pending Faktur 2 TIDAK bisa di-update lagi!
        $this->actingAs($petugas)->put(route('keuangan.inkaso.setoran-lapangan.update', $setoran2->id), [
            'nominal_bayar' => 1500000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Coba ubah setelah disimpan',
        ])->assertSessionHas('error');

        $setoran2->refresh();
        $this->assertEquals(1000000, (float) $setoran2->nominal_titipan);

        // Kasir tetap bisa approve BSK Faktur 2 setelah surat disimpan & status_tugas tetap 'selesai'
        $this->actingAs($kasir)
            ->post(route('kasir.penerimaan.inkaso.approve', $setoran2->id))
            ->assertSessionHas('success');
        $tugas2->refresh();
        $this->assertEquals('selesai', $tugas2->status_tugas);

        $riwayatPage = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile', ['tab' => 'riwayat']));
        $riwayatPage->assertStatus(200);
        $riwayatPage->assertSee('Arsip Surat Penugasan Selesai');
        $riwayatPage->assertSee('Semua Faktur');
        $riwayatPage->assertSee('Surat Penugasan');
        $riwayatPage->assertSee('Total Tagihan');
        $riwayatPage->assertSee('Jumlah Bayar');
        $riwayatPage->assertSee($noSuratGrup);
        $riwayatPage->assertSee('FAK-GRP-001');
        $riwayatPage->assertSee('FAK-GRP-002');
        $riwayatPage->assertSee('FAK-GRP-003');

        // Detail surat di Riwayat juga punya tombol Kembali, mode Rincian Faktur & Format Resmi KOP
        $riwayatDetail = $this->actingAs($petugas)->get(route('keuangan.inkaso.surat-penugasan.show', [$noSuratGrup, 'from' => 'riwayat']));
        $riwayatDetail->assertStatus(200);
        $riwayatDetail->assertSee('Kembali');
        $riwayatDetail->assertSee('Rincian Faktur');
        $riwayatDetail->assertSee('Surat Resmi');
        $riwayatDetail->assertSee('FAK-GRP-001');
        $riwayatDetail->assertSee('FAK-GRP-002');
        $riwayatDetail->assertSee('FAK-GRP-003');
        $riwayatDetail->assertSee('Total Tagihan');
    }

    public function test_kasir_double_scan_and_duplicate_approve_are_rejected_with_validation_alert(): void
    {
        $petugas = User::factory()->create([
            'name' => 'Randi Anti Double',
            'email' => 'randi.double@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $kasir = User::factory()->create([
            'name' => 'Siti Kasir Strict',
            'email' => 'siti.strict@kabarpriangan.co.id',
            'role' => 'kasir',
        ]);

        ShiftKasir::create([
            'kasir_id' => $kasir->id,
            'nama_shift' => 'Shift Pagi',
            'tanggal_shift' => Carbon::today(),
            'saldo_awal' => 500000,
            'total_kas_masuk' => 0,
            'total_kas_keluar' => 0,
            'saldo_akhir' => 500000,
            'status' => 'open',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'Agen Anti Double',
            'tipe' => 'iklan',
            'kota' => 'Tasikmalaya',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-DBL-001',
            'kategori' => 'iklan',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 5000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 5000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $setoran = SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-INK-20261125-9001',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_pembayar' => 'Agen Anti Double',
            'nominal_titipan' => 1500000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Cicilan 1',
            'barcode_token' => 'BSK-INK-20261125-9001',
            'waktu_terima_lapangan' => Carbon::now(),
            'status_approval' => 'pending',
        ]);

        // Scan pertama berhasil (pending)
        $this->actingAs($kasir)
            ->getJson(route('kasir.api.scan-bsk', $setoran->barcode_token))
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // Approve pertama berhasil
        $this->actingAs($kasir)
            ->post(route('kasir.penerimaan.inkaso.approve', $setoran->id))
            ->assertSessionHas('success');

        // Scan ke-2 pada barcode yang sama -> harus ditolak 409 + already_scanned = true
        $secondScan = $this->actingAs($kasir)
            ->getJson(route('kasir.api.scan-bsk', $setoran->barcode_token));
        $secondScan->assertStatus(409);
        $secondScan->assertJson([
            'success' => false,
            'already_scanned' => true,
            'status_approval' => 'approved',
        ]);

        // Submit approve ke-2 -> ditolak dan saldo tidak terpotong 2 kali
        $this->actingAs($kasir)
            ->post(route('kasir.penerimaan.inkaso.approve', $setoran->id))
            ->assertSessionHas('error');

        $this->actingAs($kasir)
            ->postJson(route('kasir.penerimaan.inkaso.approve', $setoran->id))
            ->assertStatus(409)
            ->assertJson(['success' => false, 'already_scanned' => true]);

        $faktur->refresh();
        $this->assertEquals(0, (float) $faktur->total_terbayar);
        $this->assertEquals(5000000, (float) $faktur->sisa_piutang);
        $this->assertEquals(1, KasMasuk::where('no_kuitansi_sementara', $setoran->no_bsk)->count());

        // BSK view juga menandai SUDAH DISETUJUI KASIR
        $this->actingAs($petugas)
            ->get(route('keuangan.inkaso.bsk.show', $setoran->no_bsk))
            ->assertStatus(200)
            ->assertSee('SUDAH DISETUJUI KASIR');
    }

    public function test_keterangan_wajib_diisi_dan_riwayat_filter_serta_label_total_piutang_tampil(): void
    {
        $petugas = User::factory()->create([
            'name' => 'Randi Validasi UI',
            'email' => 'randi.validasi@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $customerTanpaTelp = Customer::create([
            'nama_customer' => 'Pelanggan Tanpa Nomor',
            'tipe' => 'iklan',
            'kota' => 'Tasikmalaya',
            'no_telepon' => null,
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-KTR-001',
            'kategori' => 'iklan',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customerTanpaTelp->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 2500000,
            'total_terbayar' => 0,
            'sisa_piutang' => 2500000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $tugas = PenugasanInkaso::create([
            'no_tugas' => 'TGS-KTR-001',
            'no_surat_grup' => 'ST-202611-777',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'target_nominal' => 2500000,
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'berjalan',
            'waktu_konfirmasi' => Carbon::now(),
        ]);

        // Simpan tanpa keterangan harus ditolak validasi
        $this->actingAs($petugas)
            ->post(route('keuangan.inkaso.setoran-lapangan.store'), [
                'faktur_id' => $faktur->id,
                'penugasan_id' => $tugas->id,
                'nominal_bayar' => 500000,
                'metode_bayar' => 'tunai',
                'keterangan_angsuran' => '',
            ])
            ->assertSessionHasErrors('keterangan_angsuran');

        // Simpan dengan keterangan berhasil
        $this->actingAs($petugas)
            ->post(route('keuangan.inkaso.setoran-lapangan.store'), [
                'faktur_id' => $faktur->id,
                'penugasan_id' => $tugas->id,
                'nominal_bayar' => 500000,
                'metode_bayar' => 'tunai',
                'keterangan_angsuran' => 'Cicilan ke-1',
            ])
            ->assertSessionHas('success');

        $setoran = SetoranInkasoLapangan::where('faktur_id', $faktur->id)->firstOrFail();

        // Update tanpa keterangan harus ditolak validasi
        $this->actingAs($petugas)
            ->put(route('keuangan.inkaso.setoran-lapangan.update', $setoran->id), [
                'nominal_bayar' => 750000,
                'metode_bayar' => 'transfer',
                'keterangan_angsuran' => '',
            ])
            ->assertSessionHasErrors('keterangan_angsuran');

        // Mobile view & surat detail view menampilkan UI selaras (Hubungi, Total Piutang, Filter Riwayat)
        $mobileResp = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile', ['tab' => 'riwayat']));
        $mobileResp->assertStatus(200);
        $mobileResp->assertSee('Filter Periode');
        $mobileResp->assertSee('1 Hari');
        $mobileResp->assertSee('3 Hari');
        $mobileResp->assertSee('1 Bulan');
        $mobileResp->assertSee('1 Tahun');
        $mobileResp->assertSee('Total Piutang');
        $mobileResp->assertDontSee('Maksimal Piutang:');

        $detailResp = $this->actingAs($petugas)->get(route('keuangan.inkaso.surat-penugasan.show', 'ST-202611-777'));
        $detailResp->assertStatus(200);
        $detailResp->assertSee('Total Piutang');
        $detailResp->assertDontSee('Maksimal Piutang:');
    }

    public function test_surat_penugasan_resmi_kop_faktur_dan_approve_redirect_ke_penagihan(): void
    {
        $adminFaktur = User::factory()->create([
            'name' => 'Admin Faktur Kop',
            'email' => 'admin.kop@kabarpriangan.co.id',
            'role' => 'faktur',
        ]);

        $petugas = User::factory()->create([
            'name' => 'Randi Kop Surat',
            'email' => 'randi.kop@kabarpriangan.co.id',
            'role' => 'petugas_inkaso',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'Toko Koran Priangan',
            'tipe' => 'sirkulasi',
            'kota' => 'Tasikmalaya',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-KOP-001',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 4200000,
            'total_terbayar' => 0,
            'sisa_piutang' => 4200000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        // 1. Admin Faktur membuka halaman Surat Penugasan Resmi (tab=surat_resmi)
        $fakturIndex = $this->actingAs($adminFaktur)->get(route('keuangan.inkaso.index', ['tab' => 'surat_resmi']));
        $fakturIndex->assertStatus(200);
        $fakturIndex->assertSee('5. Surat Penugasan Resmi (ST)');
        $fakturIndex->assertSee('Terbitkan Surat Penugasan Resmi');
        $fakturIndex->assertSee('FAK-KOP-001');

        // 2. Admin Faktur menerbitkan surat dengan redirect_cetak=1 -> langsung menuju surat resmi
        $assignRes = $this->actingAs($adminFaktur)->post(route('keuangan.inkaso.assign'), [
            'faktur_ids' => (string) $faktur->id,
            'petugas_id' => $petugas->id,
            'tanggal_tugas' => Carbon::today()->toDateString(),
            'redirect_cetak' => '1',
            'buat_surat_baru' => '1',
        ]);
        $tugas = PenugasanInkaso::where('faktur_id', $faktur->id)->firstOrFail();
        $assignRes->assertRedirect(route('keuangan.inkaso.surat-penugasan.show', [
            'noSuratGrup' => $tugas->no_surat_grup,
            'from' => 'faktur',
        ]));

        // 3. Halaman surat resmi menampilkan Kop Kabar Priangan untuk role faktur maupun petugas inkaso
        $fakturPaper = $this->actingAs($adminFaktur)->get(route('keuangan.inkaso.surat-penugasan.show', [$tugas->no_surat_grup, 'from' => 'faktur']));
        $fakturPaper->assertStatus(200);
        $fakturPaper->assertSee('HARIAN UMUM KABAR PRIANGAN');
        $fakturPaper->assertSee('SURAT PENUGASAN PENAGIHAN LAPANGAN (INKASO)');
        $fakturPaper->assertSee($tugas->no_surat_grup);
        $fakturPaper->assertSee('FAK-KOP-001');
        $fakturPaper->assertSee('Cetak Surat');

        $inkasoPaper = $this->actingAs($petugas)->get(route('keuangan.inkaso.surat-penugasan.show', $tugas->no_surat_grup));
        $inkasoPaper->assertStatus(200);
        $inkasoPaper->assertSee('HARIAN UMUM KABAR PRIANGAN');
        $inkasoPaper->assertSee($tugas->no_surat_grup);
        $inkasoPaper->assertSee('Setujui Surat &amp; Masuk Halaman Penagihan', false);

        // 4. Ketika petugas inkaso approve, langsung diarahkan ke halaman Penagihan (tab=penagihan&sub=semua_faktur)
        $approveRes = $this->actingAs($petugas)->post(route('keuangan.inkaso.penugasan.konfirmasi', $tugas->id), [
            'aksi' => 'terima',
        ]);
        $approveRes->assertRedirect(route('keuangan.inkaso.mobile', ['tab' => 'penagihan', 'sub' => 'semua_faktur']));
        $approveRes->assertSessionHas('success');
    }

    public function test_kasir_approve_creates_pembayaran_faktur_so_sinkronkan_status_preserves_paid_amount(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas_inkaso']);
        $kasir = User::factory()->create(['role' => 'kasir']);
        ShiftKasir::create([
            'kasir_id' => $kasir->id,
            'nama_shift' => 'Shift Pagi',
            'tanggal_shift' => Carbon::today(),
            'saldo_awal' => 0,
            'total_kas_masuk' => 0,
            'total_kas_keluar' => 0,
            'saldo_akhir' => 0,
            'status' => 'open',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'CV Sinar Jurnal',
            'tipe' => 'iklan',
            'kota' => 'Tasikmalaya',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-SYNC-001',
            'kategori' => 'iklan',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(10),
            'total_tagihan' => 5000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 5000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $tugas = PenugasanInkaso::create([
            'no_tugas' => 'TGS-SYNC-001',
            'no_surat_grup' => 'ST-202611-881',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'berjalan',
        ]);

        $this->actingAs($petugas)->post(route('keuangan.inkaso.setoran-lapangan.store'), [
            'faktur_id' => $faktur->id,
            'penugasan_id' => $tugas->id,
            'nominal_bayar' => 2000000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Angsuran ke-1',
        ]);

        $setoran = SetoranInkasoLapangan::where('faktur_id', $faktur->id)->firstOrFail();

        $this->actingAs($kasir)->post(route('kasir.penerimaan.inkaso.approve', $setoran->id), [
            'catatan_kasir' => 'Diterima pas',
        ])->assertSessionHas('success');

        $setoran->refresh();
        $faktur->refresh();
        // Sebelum Tutup Kasir & Tarik Akuntansi: belum masuk ke PembayaranFaktur & Faktur belum berubah
        $this->assertDatabaseMissing('pembayaran_faktur', ['no_kwitansi' => $setoran->no_kuitansi_kasir]);
        $this->assertEquals(0, (float) $faktur->total_terbayar);

        // Tutup Kasir & Tarik Akuntansi Iklan
        $this->seed(AkunPerkiraanSeeder::class);
        $accounting = User::factory()->create(['role' => 'accounting']);
        $this->actingAs($kasir)->post(route('kasir.tutup-kasir'), [
            'fisik_kas'            => 2000000,
            'catatan_serah_terima' => 'Tutup kasir iklan BSK',
        ])->assertSessionHas('success');

        $pullRes = app(AccountingService::class)->prosesHitungPembayaranIklan(Carbon::today()->toDateString(), $accounting->id);
        $this->assertTrue($pullRes['success']);

        $pembayaran = PembayaranFaktur::where('faktur_id', $faktur->id)
            ->where('no_kwitansi', $setoran->no_kuitansi_kasir)
            ->first();

        $this->assertNotNull($pembayaran);
        $this->assertEquals(2000000, (float) $pembayaran->nominal_bayar);

        // Panggil sinkronkanStatus() — memastikan total_terbayar tidak ter-reset jadi 0
        $faktur->refresh()->sinkronkanStatus();
        $faktur->refresh();

        $this->assertEquals(2000000, (float) $faktur->total_terbayar);
        $this->assertEquals(3000000, (float) $faktur->sisa_piutang);
        $this->assertEquals('cicilan', $faktur->status);

        // Accounting Iklan Hitung Pembayaran menampilkan riwayat pembayaran faktur
        $this->actingAs($accounting)
            ->get(route('accounting.iklan.hitung-pembayaran', ['tanggal' => Carbon::today()->toDateString()]))
            ->assertStatus(200)
            ->assertSee('FAK-SYNC-001')
            ->assertSee('Lihat 1 Riwayat');

        // Unpull Buka Data Iklan mengembalikan piutang & menghapus PembayaranFaktur BSK tersebut
        app(AccountingService::class)->unpullPembayaranByDate(Carbon::today()->toDateString(), 'iklan', 'Uji rollback iklan BSK');
        $faktur->refresh();
        $this->assertEquals(0, (float) $faktur->total_terbayar);
        $this->assertEquals(5000000, (float) $faktur->sisa_piutang);
        $this->assertEquals(0, PembayaranFaktur::where('faktur_id', $faktur->id)->count());
    }

    public function test_kasir_reject_rolls_back_nominal_diterima_prevents_double_reject_and_shows_alert_on_mobile(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas_inkaso']);
        $kasir = User::factory()->create(['role' => 'kasir']);

        $customer = Customer::create([
            'nama_customer' => 'Toko Koran Barat',
            'tipe' => 'sirkulasi',
            'kota' => 'Ciamis',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-REJ-001',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 4000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 4000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $tugas = PenugasanInkaso::create([
            'no_tugas' => 'TGS-REJ-001',
            'no_surat_grup' => 'ST-202611-882',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'berjalan',
        ]);

        $this->actingAs($petugas)->post(route('keuangan.inkaso.setoran-lapangan.store'), [
            'faktur_id' => $faktur->id,
            'penugasan_id' => $tugas->id,
            'nominal_bayar' => 1500000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Titipan tunai',
        ]);

        $tugas->refresh();
        $this->assertEquals(1500000, (float) $tugas->nominal_diterima);

        $setoran = SetoranInkasoLapangan::where('faktur_id', $faktur->id)->firstOrFail();

        $this->actingAs($kasir)->post(route('kasir.penerimaan.inkaso.reject', $setoran->id), [
            'alasan_penolakan' => 'Nominal uang fisik kurang Rp 100.000',
        ])->assertSessionHas('warning');

        $setoran->refresh();
        $tugas->refresh();

        $this->assertEquals('rejected', $setoran->status_approval);
        $this->assertEquals(0, (float) $tugas->nominal_diterima);
        $this->assertStringContainsString('Nominal uang fisik kurang Rp 100.000', (string) $tugas->keterangan_hasil);

        // Reject ulang harus ditolak dengan error
        $this->actingAs($kasir)->post(route('kasir.penerimaan.inkaso.reject', $setoran->id), [
            'alasan_penolakan' => 'Double reject',
        ])->assertSessionHas('error');

        // Di mobile portal petugas inkaso tampil pemberitahuan penolakan
        $mobileResp = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile', [
            'tab' => 'penagihan',
            'sub' => 'semua_faktur',
        ]));
        $mobileResp->assertStatus(200);
        $mobileResp->assertSee('BSK Ditolak Kasir');
        $mobileResp->assertSee('Nominal uang fisik kurang Rp 100.000');
    }

    public function test_nominal_terkumpul_isolates_prior_faktur_payments_from_new_assignment(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas_inkaso']);
        $customer = Customer::create([
            'nama_customer' => 'Agen Prior Payment',
            'tipe' => 'sirkulasi',
            'kota' => 'Tasikmalaya',
        ]);

        // Faktur tagihan 10jt, sebelumnya sudah pernah terbayar 6jt langsung ke kasir -> sisa 4jt
        $faktur = Faktur::create([
            'no_faktur' => 'FAK-ISO-001',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today()->subDays(10),
            'jatuh_tempo' => Carbon::today()->addDays(5),
            'total_tagihan' => 10000000,
            'total_terbayar' => 6000000,
            'sisa_piutang' => 4000000,
            'status' => 'cicilan',
            'status_bayar' => 'cicilan',
            'created_by' => 1,
        ]);

        $tugas = PenugasanInkaso::create([
            'no_tugas' => 'TGS-ISO-001',
            'no_surat_grup' => 'ST-202611-883',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'selesai',
            'nominal_diterima' => 0,
        ]);

        $this->assertEquals(0.0, $tugas->nominal_terkumpul);

        $riwayatResp = $this->actingAs($petugas)->get(route('keuangan.inkaso.mobile', [
            'tab' => 'riwayat',
            'sub_riwayat' => 'surat_penugasan',
        ]));
        $riwayatResp->assertStatus(200);
        $riwayatResp->assertSee('ST-202611-883');
        $riwayatResp->assertSee('Terkumpul');
        $riwayatResp->assertDontSee('Rp 6.000.000');
    }

    public function test_collector_cannot_access_or_modify_another_collectors_assignment_or_bsk(): void
    {
        $petugasA = User::factory()->create(['role' => 'petugas_inkaso', 'name' => 'Kolektor A']);
        $petugasB = User::factory()->create(['role' => 'petugas_inkaso', 'name' => 'Kolektor B']);

        $customer = Customer::create([
            'nama_customer' => 'CV Rahasia',
            'tipe' => 'iklan',
            'kota' => 'Tasikmalaya',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-IDOR-001',
            'kategori' => 'iklan',
            'tipe_faktur' => 'biasa',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 3000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 3000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $tugasA = PenugasanInkaso::create([
            'no_tugas' => 'TGS-IDOR-001',
            'no_surat_grup' => 'ST-202611-884',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugasA->id,
            'nama_petugas' => $petugasA->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'menunggu',
            'status_tugas' => 'berjalan',
        ]);

        // Kolektor B tidak boleh konfirmasi tugas Kolektor A
        $this->actingAs($petugasB)->post(route('keuangan.inkaso.penugasan.konfirmasi', $tugasA->id), [
            'aksi' => 'terima',
        ])->assertStatus(403);

        // Kolektor B tidak boleh catat setoran ke tugas Kolektor A
        $this->actingAs($petugasB)->post(route('keuangan.inkaso.setoran-lapangan.store'), [
            'faktur_id' => $faktur->id,
            'penugasan_id' => $tugasA->id,
            'nominal_bayar' => 1000000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Percobaan IDOR',
        ])->assertStatus(403);

        // Kolektor A setoran sah -> Kolektor B tidak boleh lihat BSK milik Kolektor A
        $tugasA->update(['status_konfirmasi' => 'diterima']);
        $this->actingAs($petugasA)->post(route('keuangan.inkaso.setoran-lapangan.store'), [
            'faktur_id' => $faktur->id,
            'penugasan_id' => $tugasA->id,
            'nominal_bayar' => 1000000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Setoran sah A',
        ])->assertStatus(302);

        $bskA = SetoranInkasoLapangan::where('penugasan_id', $tugasA->id)->firstOrFail();

        $this->actingAs($petugasB)->get(route('keuangan.inkaso.bsk.show', $bskA->no_bsk))
            ->assertStatus(403);
    }

    public function test_assign_blocks_overwriting_pending_bsk_and_marks_old_collector_task_batal_on_reassign(): void
    {
        $adminFaktur = User::factory()->create(['role' => 'faktur']);
        $petugasA = User::factory()->create(['role' => 'petugas_inkaso', 'name' => 'Petugas Awal']);
        $petugasB = User::factory()->create(['role' => 'petugas_inkaso', 'name' => 'Petugas Pengganti']);

        $customer = Customer::create([
            'nama_customer' => 'Toko Reassign',
            'tipe' => 'sirkulasi',
            'kota' => 'Garut',
        ]);

        $faktur1 = Faktur::create([
            'no_faktur' => 'FAK-ASG-001',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 2500000,
            'total_terbayar' => 0,
            'sisa_piutang' => 2500000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        $faktur2 = Faktur::create([
            'no_faktur' => 'FAK-ASG-002',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 3500000,
            'total_terbayar' => 0,
            'sisa_piutang' => 3500000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $adminFaktur->id,
        ]);

        $tugas1 = PenugasanInkaso::create([
            'no_tugas' => 'TGS-ASG-001',
            'faktur_id' => $faktur1->id,
            'petugas_id' => $petugasA->id,
            'nama_petugas' => $petugasA->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'berjalan',
        ]);

        SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-INK-TEST-991',
            'barcode_token' => 'TOKEN-TEST-991',
            'penugasan_id' => $tugas1->id,
            'faktur_id' => $faktur1->id,
            'petugas_id' => $petugasA->id,
            'nama_pembayar' => $customer->nama_customer,
            'nominal_titipan' => 1000000,
            'metode_bayar' => 'tunai',
            'status_approval' => 'pending',
            'waktu_terima_lapangan' => now(),
        ]);

        // Reassign faktur1 yang masih punya BSK pending harus ditolak dengan error
        $this->actingAs($adminFaktur)->post(route('keuangan.inkaso.assign'), [
            'faktur_ids' => (string) $faktur1->id,
            'petugas_id' => $petugasB->id,
            'tanggal_tugas' => Carbon::today()->toDateString(),
            'buat_surat_baru' => '1',
        ])->assertSessionHas('error');

        $tugas2 = PenugasanInkaso::create([
            'no_tugas' => 'TGS-ASG-002',
            'faktur_id' => $faktur2->id,
            'petugas_id' => $petugasA->id,
            'nama_petugas' => $petugasA->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'menunggu',
            'status_tugas' => 'berjalan',
        ]);

        // Reassign faktur2 dari Petugas A (belum diterima, tanpa BSK pending) ke Petugas B harus menandai tugas lama batal
        $this->actingAs($adminFaktur)->post(route('keuangan.inkaso.assign'), [
            'faktur_ids' => (string) $faktur2->id,
            'petugas_id' => $petugasB->id,
            'tanggal_tugas' => Carbon::today()->toDateString(),
            'buat_surat_baru' => '1',
        ])->assertSessionHas('success');

        $tugas2->refresh();
        $this->assertEquals('batal', $tugas2->status_tugas);

        $tugas2Baru = PenugasanInkaso::where('faktur_id', $faktur2->id)
            ->where('petugas_id', $petugasB->id)
            ->where('status_tugas', 'berjalan')
            ->first();
        $this->assertNotNull($tugas2Baru);
    }

    public function test_admin_dashboard_inkaso_metrics_use_valid_status_columns(): void
    {
        $admin = User::findOrFail(1);
        $petugas = User::factory()->create(['role' => 'petugas_inkaso']);
        $customer = Customer::create([
            'nama_customer' => 'Klien Dashboard',
            'tipe' => 'sirkulasi',
            'kota' => 'Tasikmalaya',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-DASH-001',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 6000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 6000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $admin->id,
        ]);

        $tugas = PenugasanInkaso::create([
            'no_tugas' => 'TGS-DASH-001',
            'no_surat_grup' => 'ST-202611-885',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'diterima',
            'status_tugas' => 'berjalan',
        ]);

        SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-INK-DASH-001',
            'barcode_token' => 'TOKEN-DASH-001',
            'penugasan_id' => $tugas->id,
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_pembayar' => $customer->nama_customer,
            'nominal_titipan' => 2500000,
            'metode_bayar' => 'tunai',
            'status_approval' => 'pending',
            'waktu_terima_lapangan' => now(),
        ]);

        $dashResp = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashResp->assertStatus(200);
        $dashResp->assertViewHas('setoranMenungguKasir', 2500000);
        $dashResp->assertViewHas('fakturAktifLapangan', 1);
    }

    public function test_live_sync_endpoint_returns_valid_fingerprint_and_detects_new_assignments_silently()
    {
        $petugas = User::factory()->create([
            'name' => 'Kolektor Realtime',
            'email' => 'kolektor_rt@kabar-priangan.com',
            'role' => 'petugas_inkaso',
        ]);

        $admin = User::factory()->create([
            'name' => 'Admin Faktur Realtime',
            'email' => 'admin_rt@kabar-priangan.com',
            'role' => 'faktur',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'Toko Buku Priangan',
            'tipe' => 'sirkulasi',
            'alamat' => 'Tasikmalaya',
            'no_telepon' => '08123456789',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'FAK-RT-001',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'bulanan',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(7),
            'total_tagihan' => 3000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 3000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => $admin->id,
        ]);

        // 1. Initial poll by collector before any assignment
        $resp1 = $this->actingAs($petugas)->get(route('keuangan.inkaso.live-sync', ['scope' => 'mobile']));
        $resp1->assertStatus(200);
        $resp1->assertJsonStructure(['status', 'fingerprint', 'timestamp']);
        $fp1 = $resp1->json('fingerprint');
        $this->assertNotEmpty($fp1);

        // 2. Repeated poll with no changes returns identical fingerprint
        $resp2 = $this->actingAs($petugas)->get(route('keuangan.inkaso.live-sync', ['scope' => 'mobile']));
        $resp2->assertStatus(200);
        $fp2 = $resp2->json('fingerprint');
        $this->assertEquals($fp1, $fp2);

        // 3. Admin Faktur assigns task to this collector
        PenugasanInkaso::create([
            'no_tugas' => 'TGS-RT-001',
            'no_surat_grup' => 'ST-202611-991',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_petugas' => $petugas->name,
            'tanggal_tugas' => Carbon::today(),
            'status_konfirmasi' => 'menunggu',
            'status_tugas' => 'berjalan',
        ]);

        // 4. Collector polls again - fingerprint MUST CHANGE immediately without refresh!
        $resp3 = $this->actingAs($petugas)->get(route('keuangan.inkaso.live-sync', ['scope' => 'mobile']));
        $resp3->assertStatus(200);
        $fp3 = $resp3->json('fingerprint');
        $this->assertNotEquals($fp1, $fp3, 'Fingerprint must update when new task is assigned');

        // 5. Check desktop scope
        $respDesk = $this->actingAs($admin)->get(route('keuangan.inkaso.live-sync', ['scope' => 'desktop']));
        $respDesk->assertStatus(200);
        $this->assertNotEmpty($respDesk->json('fingerprint'));

        // 6. Check surat scope
        $respSurat = $this->actingAs($petugas)->get(route('keuangan.inkaso.live-sync', ['scope' => 'surat', 'surat_grup' => 'ST-202611-991']));
        $respSurat->assertStatus(200);
        $this->assertNotEmpty($respSurat->json('fingerprint'));
    }

    public function test_bsk_show_displays_only_qr_code_and_excludes_line_barcode(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas_inkaso']);
        $customer = Customer::create([
            'nama_customer' => 'Agen QR Tunggal',
            'tipe' => 'sirkulasi',
            'kota' => 'Tasikmalaya',
        ]);
        $faktur = Faktur::create([
            'no_faktur' => 'INV-QRONLY-001',
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'reguler',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(10),
            'total_tagihan' => 1500000,
            'total_terbayar' => 0,
            'sisa_piutang' => 1500000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $setoran = SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-QRONLY-0001',
            'barcode_token' => 'BSK-QRONLY-0001',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_pembayar' => 'Agen QR Tunggal',
            'nominal_titipan' => 500000,
            'metode_bayar' => 'tunai',
            'waktu_terima_lapangan' => Carbon::now(),
            'status_approval' => 'pending',
        ]);

        $resp = $this->actingAs($petugas)->get(route('keuangan.inkaso.bsk.show', $setoran->no_bsk));
        $resp->assertStatus(200);
        $resp->assertSee('QR Code BSK ini ke Kasir');
        $resp->assertSee('BSK-QRONLY-0001');
        $resp->assertDontSee('Barcode Code 128');
        $resp->assertDontSee('QR Code Cadangan');
    }

    public function test_full_e2e_3x_installment_bsk_deferred_until_closing_and_accounting_pull_and_visible_everywhere(): void
    {
        $this->seed(AkunPerkiraanSeeder::class);

        $petugas = User::factory()->create(['name' => 'Inkaso E2E', 'role' => 'petugas_inkaso']);
        $kasir = User::factory()->create(['name' => 'Kasir E2E', 'role' => 'kasir']);
        $fakturUser = User::factory()->create(['name' => 'Faktur E2E', 'role' => 'faktur']);
        $accounting = User::factory()->create(['name' => 'Akuntan E2E', 'role' => 'accounting']);

        $agen = Agen::create([
            'kode_agen' => '0099',
            'nama_agen' => 'Agen Cicil 3x Cihideung',
            'kategori' => '11',
            'rute_kode' => 'R-09',
            'wilayah' => 'Cihideung Tasikmalaya',
            'alamat' => 'Jl. HZ Mustofa No. 99',
            'telepon' => '081122334455',
            'jatah_default' => 100,
            'plafon_piutang' => 10000000,
            'saldo_piutang' => 3000000,
            'status' => 'aktif',
        ]);

        $customer = Customer::create([
            'nama_customer' => $agen->nama_agen,
            'identitas' => $agen->kode_agen,
            'no_telepon' => $agen->telepon,
            'alamat' => $agen->alamat,
            'kota' => $agen->wilayah,
            'tipe' => 'sirkulasi',
        ]);

        $noFaktur = 'FKT-202612-0099';
        $faktur = Faktur::create([
            'no_faktur' => $noFaktur,
            'kategori' => 'sirkulasi',
            'tipe_faktur' => 'reguler',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(14),
            'total_tagihan' => 3000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 3000000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $fBulanan = SirkulasiFakturBulanan::create([
            'no_faktur' => $noFaktur,
            'periode_bulan' => Carbon::today()->format('Y-m'),
            'agen_id' => $agen->id,
            'kode_agen' => $agen->kode_agen,
            'nama_agen' => $agen->nama_agen,
            'kategori_agen' => '11',
            'wilayah' => $agen->wilayah,
            'total_oplah_kirim' => 1000,
            'total_retur_eks' => 0,
            'oplah_bersih' => 1000,
            'tarif_per_eks' => 3000,
            'total_tagihan_kotor' => 3000000,
            'total_potongan_retur' => 0,
            'total_tagihan_bersih' => 3000000,
            'total_terbayar' => 0,
            'sisa_piutang' => 3000000,
            'status_pembayaran' => 'belum_lunas',
            'tanggal_faktur' => Carbon::today()->toDateString(),
            'jatuh_tempo' => Carbon::today()->addDays(14)->toDateString(),
        ]);

        $shift = ShiftKasir::create([
            'kasir_id' => $kasir->id,
            'tanggal_shift' => Carbon::today()->toDateString(),
            'tgl_shift' => Carbon::today()->toDateString(),
            'saldo_awal_fisik' => 0,
            'total_ki' => 0,
            'total_ko' => 0,
            'saldo_akhir_teoritis' => 0,
            'total_masuk' => 0,
            'total_keluar' => 0,
            'saldo_akhir_fisik' => 0,
            'status' => 'open',
        ]);

        // Cicilan 1, 2, 3 masing-masing Rp 1.000.000 via Inkaso -> Kasir Scan -> Kasir Approve
        $bsks = [];
        for ($i = 1; $i <= 3; $i++) {
            $tugas = PenugasanInkaso::create([
                'no_tugas' => "TGS-3X-00{$i}",
                'no_surat_grup' => "ST-3X-00{$i}",
                'faktur_id' => $faktur->id,
                'petugas_id' => $petugas->id,
                'nama_petugas' => $petugas->name,
                'tanggal_tugas' => Carbon::today(),
                'status_konfirmasi' => 'diterima',
                'status_tugas' => 'berjalan',
            ]);

            $setoran = SetoranInkasoLapangan::create([
                'no_bsk' => "BSK-3X-202612-000{$i}",
                'barcode_token' => "BSK-3X-202612-000{$i}",
                'faktur_id' => $faktur->id,
                'penugasan_id' => $tugas->id,
                'petugas_id' => $petugas->id,
                'nama_pembayar' => $agen->nama_agen,
                'nominal_titipan' => 1000000,
                'metode_bayar' => 'tunai',
                'keterangan_angsuran' => "Cicilan ke-{$i}",
                'waktu_terima_lapangan' => Carbon::now(),
                'status_approval' => 'pending',
            ]);
            $bsks[] = $setoran;

            // Scan ke tabel antrean kasir
            $stageResp = $this->actingAs($kasir)->postJson(route('kasir.penerimaan.inkaso.scan-queue'), [
                'token' => $setoran->barcode_token,
            ]);
            $stageResp->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.alamat_pembayar', 'Jl. HZ Mustofa No. 99')
                ->assertJsonPath('data.telepon_pembayar', '081122334455')
                ->assertJsonPath('data.pembayaran_ke', $i);
        }

        // Batch approve ke-3 setoran sekaligus di Kasir
        $this->actingAs($kasir)->post(route('kasir.penerimaan.inkaso.approve-batch'), [
            'setoran_ids' => array_map(fn ($s) => $s->id, $bsks),
            'catatan_kasir' => 'Diterima 3 cicilan sekaligus',
        ])->assertSessionHas('success');

        // SETELAH APPROVE KASIR & SEBELUM TUTUP KASIR + TARIK AKUNTANSI:
        // Piutang di Agen, Faktur, dan SirkulasiFakturBulanan HARUS TETAP 3.000.000!
        $agen->refresh();
        $faktur->refresh();
        $fBulanan->refresh();
        $this->assertEquals(3000000, (float) $agen->saldo_piutang);
        $this->assertEquals(0, (float) $faktur->total_terbayar);
        $this->assertEquals(3000000, (float) $faktur->sisa_piutang);
        $this->assertEquals(0, (float) $fBulanan->total_terbayar);
        $this->assertEquals(0, PembayaranFaktur::where('faktur_id', $faktur->id)->count());

        // Scan ulang BSK yang sudah di-approve harus memberi notifikasi yang jelas & ditolak (409)
        $this->actingAs($kasir)->postJson(route('kasir.penerimaan.inkaso.scan-queue'), [
            'token' => $bsks[0]->barcode_token,
        ])->assertStatus(409)->assertJsonPath('already_scanned', true);

        // Halaman Faktur & Accounting sebelum ditarik sudah memperlihatkan 3x bayar menunggu tarik Akuntansi
        $fakturShowPending = $this->actingAs($fakturUser)->get(route('keuangan.faktur.show', $faktur->id));
        $fakturShowPending->assertStatus(200)
            ->assertSee('3x Pembayaran')
            ->assertSee('Bayar ke-1')
            ->assertSee('Bayar ke-2')
            ->assertSee('Bayar ke-3')
            ->assertSee('Menunggu Tarik Akuntansi');

        // TUTUP KASIR
        $this->actingAs($kasir)->post(route('kasir.tutup-kasir'), [
            'fisik_kas'            => 3000000,
            'catatan_serah_terima' => 'Tutup kasir 3x cicilan',
        ])->assertSessionHas('success');

        // Piutang tetap belum berubah sebelum Akuntansi menarik
        $this->assertEquals(3000000, (float) $faktur->fresh()->sisa_piutang);

        // TARIK AKUNTANSI
        $pullResult = app(AccountingService::class)->prosesHitungPembayaranSirkulasi(
            Carbon::today()->toDateString(),
            $accounting->id
        );
        $this->assertTrue($pullResult['success']);

        // SETELAH TARIK AKUNTANSI: Agen, SirkulasiFakturBulanan, Faktur -> LUNAS, dan 3 PembayaranFaktur resmi tercatat!
        $agen->refresh();
        $faktur->refresh();
        $fBulanan->refresh();
        $this->assertEquals(0, (float) $agen->saldo_piutang);
        $this->assertEquals(3000000, (float) $faktur->total_terbayar);
        $this->assertEquals(0, (float) $faktur->sisa_piutang);
        $this->assertEquals('lunas', $faktur->status);
        $this->assertTrue((bool) $faktur->is_pulled_akuntansi);
        $this->assertEquals(3000000, (float) $fBulanan->total_terbayar);
        $this->assertEquals(0, (float) $fBulanan->sisa_piutang);
        $this->assertEquals('lunas', $fBulanan->status_pembayaran);
        $this->assertEquals(3, PembayaranFaktur::where('faktur_id', $faktur->id)->count());

        // Cek halaman Accounting (Hitung Pembayaran & Faktur Bulanan) + Faktur Detail memperlihatkan riwayat 3x bayar
        $accPayView = $this->actingAs($accounting)->get(route('accounting.sirkulasi.hitung-pembayaran', ['tanggal' => Carbon::today()->toDateString()]));
        $accPayView->assertStatus(200)
            ->assertSee($noFaktur)
            ->assertSee('Lihat 3 Riwayat');

        $accBulananView = $this->actingAs($accounting)->get(route('accounting.sirkulasi.faktur-bulanan', ['bulan' => Carbon::today()->format('Y-m')]));
        $accBulananView->assertStatus(200)
            ->assertSee($noFaktur)
            ->assertSee('3x Bayar');

        $fakturShowPulled = $this->actingAs($fakturUser)->get(route('keuangan.faktur.show', $faktur->id));
        $fakturShowPulled->assertStatus(200)
            ->assertSee('3x Pembayaran')
            ->assertSee('Sudah Ditarik Akuntansi');

        // BUKA DATA / UNPULL dari Accounting mengembalikan saldo piutang dengan bersih!
        app(AccountingService::class)->unpullPembayaranByDate(Carbon::today()->toDateString(), 'sirkulasi', 'Audit rollback');
        $agen->refresh();
        $faktur->refresh();
        $fBulanan->refresh();
        $this->assertEquals(3000000, (float) $agen->saldo_piutang);
        $this->assertEquals(3000000, (float) $faktur->sisa_piutang);
        $this->assertEquals(0, (float) $faktur->total_terbayar);
        $this->assertEquals(3000000, (float) $fBulanan->sisa_piutang);
        $this->assertEquals(0, PembayaranFaktur::where('faktur_id', $faktur->id)->count());
    }

    public function test_kasir_penerimaan_iklan_recognizes_bsk_inkaso_and_blocks_double_scan(): void
    {
        $petugas = User::factory()->create(['name' => 'Inkaso Iklan', 'role' => 'petugas_inkaso']);
        $kasir = User::factory()->create(['name' => 'Kasir Iklan', 'role' => 'kasir']);

        ShiftKasir::create([
            'kasir_id' => $kasir->id,
            'tanggal_shift' => Carbon::today()->toDateString(),
            'tgl_shift' => Carbon::today()->toDateString(),
            'saldo_awal_fisik' => 0,
            'total_ki' => 0,
            'total_ko' => 0,
            'saldo_akhir_teoritis' => 0,
            'total_masuk' => 0,
            'total_keluar' => 0,
            'saldo_akhir_fisik' => 0,
            'status' => 'open',
        ]);

        $customer = Customer::create([
            'nama_customer' => 'PT Pemasang Iklan Utama',
            'no_telepon' => '081299990001',
            'alamat' => 'Jl. Raya Ciamis No. 10',
            'kota' => 'Ciamis',
            'tipe' => 'iklan',
        ]);

        $faktur = Faktur::create([
            'no_faktur' => 'INV-IKL-202611-001',
            'kategori' => 'iklan',
            'tipe_faktur' => 'reguler',
            'customer_id' => $customer->id,
            'tanggal_faktur' => Carbon::today(),
            'jatuh_tempo' => Carbon::today()->addDays(14),
            'total_tagihan' => 4500000,
            'total_terbayar' => 0,
            'sisa_piutang' => 4500000,
            'status' => 'belum_bayar',
            'status_bayar' => 'belum_bayar',
            'created_by' => 1,
        ]);

        $setoran = SetoranInkasoLapangan::create([
            'no_bsk' => 'BSK-INK-20261125-0001',
            'barcode_token' => 'BSK-INK-20261125-0001',
            'faktur_id' => $faktur->id,
            'petugas_id' => $petugas->id,
            'nama_pembayar' => $customer->nama_customer,
            'nominal_titipan' => 4500000,
            'metode_bayar' => 'tunai',
            'keterangan_angsuran' => 'Pelunasan iklan',
            'waktu_terima_lapangan' => Carbon::now(),
            'status_approval' => 'pending',
        ]);

        // 1. Halaman Input Setoran Iklan bersih tanpa menu sidebar tambahan dan memuat 1 tombol notif Approve Inkaso
        $pageIklan = $this->actingAs($kasir)->get(route('kasir.penerimaan.iklan'));
        $pageIklan->assertStatus(200)
            ->assertDontSee('Setoran Inkaso (Scan BSK)')
            ->assertSee('Approve Inkaso')
            ->assertSee(route('kasir.penerimaan.iklan.approve-inkaso'));

        // Sebelum di-scan di Kasir, notif Approve Inkaso harus 0 dan belum masuk antrean
        $this->actingAs($kasir)->getJson(route('kasir.penerimaan.inkaso.badge-counts'))
            ->assertStatus(200)
            ->assertJsonPath('iklan_pending', 0);

        $this->actingAs($kasir)->get(route('kasir.penerimaan.iklan.approve-inkaso'))
            ->assertStatus(200)
            ->assertDontSee('BSK-INK-20261125-0001');

        // 2. Endpoint scan-iklan maupun scan-queue mengenali BSK Inkaso (tidak lagi 404 "Faktur iklan tidak ditemukan")
        $scanApi = $this->actingAs($kasir)->getJson(route('kasir.api.scan-iklan', ['barcode' => 'BSK-INK-20261125-0001']));
        $scanApi->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_bsk', true)
            ->assertJsonPath('data.no_bsk', 'BSK-INK-20261125-0001');

        $stageResp = $this->actingAs($kasir)->postJson(route('kasir.penerimaan.inkaso.scan-queue'), [
            'token' => 'BSK-INK-20261125-0001',
        ]);
        $stageResp->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.kategori', 'iklan');

        // Setelah di-scan di Kasir, notif Approve Inkaso baru menjadi 1
        $this->actingAs($kasir)->getJson(route('kasir.penerimaan.inkaso.badge-counts'))
            ->assertStatus(200)
            ->assertJsonPath('iklan_pending', 1);

        // Halaman tunggal Approve Inkaso Iklan langsung menampilkan Tunggu Approve dan Riwayat Approve sekaligus
        $this->actingAs($kasir)->get(route('kasir.penerimaan.iklan.approve-inkaso'))
            ->assertStatus(200)
            ->assertSee('Tunggu Approve')
            ->assertSee('Riwayat Approve')
            ->assertSee('BSK-INK-20261125-0001');

        // 3. Approve BSK, tetap tampil dalam 1 halaman Approve & Riwayat dan scan ulang ditolak 409
        $this->actingAs($kasir)->post(route('kasir.penerimaan.inkaso.approve', $setoran->id))
            ->assertSessionHas('success');

        $this->actingAs($kasir)->get(route('kasir.penerimaan.iklan.approve-inkaso'))
            ->assertStatus(200)
            ->assertSee('Tunggu Approve')
            ->assertSee('Riwayat Approve')
            ->assertSee('BSK-INK-20261125-0001');

        $doubleApi = $this->actingAs($kasir)->getJson(route('kasir.api.scan-iklan', ['barcode' => 'BSK-INK-20261125-0001']));
        $doubleApi->assertStatus(409)
            ->assertJsonPath('already_scanned', true)
            ->assertJsonPath('status_approval', 'approved');

        $doubleQueue = $this->actingAs($kasir)->postJson(route('kasir.penerimaan.inkaso.scan-queue'), [
            'token' => 'BSK-INK-20261125-0001',
        ]);
        $doubleQueue->assertStatus(409)
            ->assertJsonPath('already_scanned', true);
    }
}
