<?php

namespace Tests\Feature;

use App\Models\Agen;
use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\Faktur;
use App\Models\JurnalUmum;
use App\Models\LogHitungAkuntansi;
use App\Models\MemoUnlock;
use App\Models\PeriodeAkuntansi;
use App\Models\SistemConfig;
use App\Models\TransaksiKoran;
use App\Models\User;
use App\Services\AccountingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingBukaDataTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->user = User::where('role', 'accounting')->firstOrFail();
    }

    public function test_buka_data_page_renders_cleanly_with_modal(): void
    {
        $response = $this->actingAs($this->user)->get(route('accounting.iklan.buka-data'));

        $response->assertStatus(200);
        $response->assertSee('Buka Kunci Data Iklan');
        $response->assertSee('Otorisasi Buka Data');
        $response->assertSee('modalBukaData');
    }

    public function test_otorisasi_buka_data_creates_approved_memo(): void
    {
        $faktur = TransaksiKoran::first();

        $response = $this->actingAs($this->user)->post(route('accounting.iklan.proses-buka-data'), [
            'no_faktur'        => $faktur ? $faktur->nofakturkoran : 'FK-TEST-2026',
            'tanggal_target'   => now()->toDateString(),
            'alasan'           => 'Perubahan tarif atas persetujuan pimpinan',
            'kategori_urgensi' => 'MENDESAK',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('memo_unlocks', [
            'status_akuntansi' => 'APPROVED',
            'status'           => 'OPEN',
            'alasan'           => 'Perubahan tarif atas persetujuan pimpinan',
        ]);
    }

    public function test_approve_existing_memo(): void
    {
        $memo = MemoUnlock::create([
            'nomor_memo'          => 'MEMO/IKL/TEST/001',
            'tanggal_target'      => now()->toDateString(),
            'alasan'              => 'Pengajuan perubahan tanggal',
            'status'              => 'CLOSED',
            'status_akuntansi'    => 'PENDING',
            'dibuka_oleh_user_id' => $this->user->id,
            'tujuan_divisi'       => 'Divisi Akuntansi',
        ]);

        $response = $this->actingAs($this->user)->post(route('accounting.iklan.proses-buka-data'), [
            'memo_id' => $memo->id,
            'alasan'  => 'Disetujui untuk cetak ulang',
        ]);

        $response->assertSessionHas('success');
        $memo->refresh();
        $this->assertEquals('APPROVED', $memo->status_akuntansi);
        $this->assertEquals('OPEN', $memo->status);
    }

    protected function createKoranTrx(string $noFaktur, string $tanggal, string $nama, float $tagihan = 1110000, float $ppn = 110000): TransaksiKoran
    {
        return TransaksiKoran::create([
            'nofakturkoran'               => $noFaktur,
            'tanggal_transaksikoran'      => $tanggal,
            'tanggal_muatkoran'           => $tanggal,
            'nama_pemasangkoran'          => $nama,
            'alamat_pemasangkoran'        => 'Jl. Sutisna Senjaya No. 120, Tasikmalaya',
            'id_iklankoran'               => 1,
            'sales_iklankoran'            => 'Sales Lapangan',
            'totaltagihan_transaksikoran' => $tagihan,
            'ppn_transaksikoran'          => $ppn,
            'piutang_transaksikoran'      => $tagihan,
            'status_order'                => 'Belum Bayar',
        ]);
    }

    public function test_pending_and_rejected_memo_from_iklan_do_not_unlock_cutoff_or_reverse_gl(): void
    {
        $iklanUser = User::where('role', 'iklan')->firstOrFail();
        $targetDate = now('Asia/Jakarta')->toDateString();

        DailyCutoff::updateOrCreate(
            ['tanggal_edisi' => $targetDate],
            ['jam_cutoff' => '14:00', 'is_closed' => true, 'closed_at' => now()]
        );

        SistemConfig::set('jam_cutoff_iklan', '00:01');
        $this->createKoranTrx('FK-MEMO-TEST-001', $targetDate, 'PT Uji Memo');

        $pullRes = app(AccountingService::class)->prosesHitungPenjualanIklan($targetDate, $this->user->id, true);
        $this->assertTrue($pullRes['success']);
        $jurnalAsli = $pullRes['jurnal'];
        $this->assertNotNull($jurnalAsli);
        $this->assertNull($jurnalAsli->reversed_by_jurnal_id);

        // 1. Iklan mengajukan memo: status harus PENDING & CLOSED, GL & Cut-Off tetap terkunci!
        $submitRes = $this->actingAs($iklanUser)->post(route('iklan.cutoff.memo-unlock'), [
            'tanggal_target'   => $targetDate,
            'kategori_urgensi' => 'Iklan Dukacita',
            'nama_pemasang'    => 'Keluarga Besar Test',
            'alasan'           => 'Iklan dukacita mendadak setelah jam tutup.',
        ]);
        $submitRes->assertSessionHas('success');

        $memo = MemoUnlock::latest('id')->firstOrFail();
        $this->assertEquals('PENDING', $memo->status_akuntansi);
        $this->assertEquals('CLOSED', $memo->status);
        $this->assertTrue(DailyCutoff::isDateLocked($targetDate));

        $jurnalAsli->refresh();
        $this->assertNull($jurnalAsli->reversed_by_jurnal_id);

        // Di halaman Accounting, memo PENDING tampil Menunggu (bukan Disetujui) dengan tombol Setujui & Tolak
        $accPage = $this->actingAs($this->user)->get(route('accounting.iklan.buka-data'));
        $accPage->assertStatus(200);
        $accPage->assertSee($memo->nomor_memo);
        $accPage->assertSee('Menunggu');
        $accPage->assertSee('Setujui Buka Kunci');
        $accPage->assertSee('Tolak Permohonan');

        // 2. Accounting menolak memo: status REJECTED & CLOSED, GL & Cut-Off tetap aman
        $rejectRes = $this->actingAs($this->user)->post(route('accounting.iklan.proses-buka-data'), [
            'memo_id'          => $memo->id,
            'action'           => 'reject',
            'alasan_penolakan' => 'Edisi cetak sudah naik mesin, alihkan ke besok.',
        ]);
        $rejectRes->assertSessionHas('success');

        $memo->refresh();
        $this->assertEquals('REJECTED', $memo->status_akuntansi);
        $this->assertEquals('CLOSED', $memo->status);
        $this->assertTrue(DailyCutoff::isDateLocked($targetDate));

        $jurnalAsli->refresh();
        $this->assertNull($jurnalAsli->reversed_by_jurnal_id);

        $this->assertDatabaseHas('audit_log_akuntansi', [
            'aksi'  => 'TOLAK_CUTOFF',
            'modul' => 'IKLAN',
        ]);

        // Di halaman Accounting tampil status Ditolak, dan di riwayat Iklan tampil Ditolak beserta alasannya
        $this->actingAs($this->user)->get(route('accounting.iklan.buka-data'))
            ->assertStatus(200)
            ->assertSee('Ditolak');

        $this->actingAs($iklanUser)->get(route('iklan.memo.history'))
            ->assertStatus(200)
            ->assertSee('Ditolak')
            ->assertSee('Edisi cetak sudah naik mesin, alihkan ke besok.');
    }

    public function test_approved_memo_reverses_gl_unlocks_cutoff_then_closing_allows_repull_with_new_order(): void
    {
        $iklanUser = User::where('role', 'iklan')->firstOrFail();
        $fakturUser = User::where('role', 'faktur')->firstOrFail();
        $targetDate = now('Asia/Jakarta')->toDateString();

        DailyCutoff::updateOrCreate(
            ['tanggal_edisi' => $targetDate],
            ['jam_cutoff' => '14:00', 'is_closed' => true, 'closed_at' => now()]
        );

        SistemConfig::set('jam_cutoff_iklan', '00:01');
        $this->createKoranTrx('FK-MEMO-REV-001', $targetDate, 'PT Awal Muat');

        $pull1 = app(AccountingService::class)->prosesHitungPenjualanIklan($targetDate, $this->user->id, true);
        $this->assertTrue($pull1['success']);
        $jurnal1 = $pull1['jurnal'];

        $this->actingAs($iklanUser)->post(route('iklan.cutoff.memo-unlock'), [
            'tanggal_target'   => $targetDate,
            'kategori_urgensi' => 'Iklan Dukacita',
            'nama_pemasang'    => 'Keluarga Susulan',
            'alasan'           => 'Tambah order susulan malam hari',
        ])->assertSessionHas('success');

        $memo = MemoUnlock::latest('id')->firstOrFail();

        // Accounting menyetujui -> Cut-off terbuka, GL dibalik (pembalik), faktur ditahan
        $this->actingAs($this->user)->post(route('accounting.iklan.proses-buka-data'), [
            'memo_id' => $memo->id,
            'alasan'  => 'Disetujui untuk order susulan malam',
        ])->assertSessionHas('success');

        $memo->refresh();
        $this->assertEquals('APPROVED', $memo->status_akuntansi);
        $this->assertEquals('OPEN', $memo->status);
        $this->assertFalse(DailyCutoff::isDateLocked($targetDate));

        $jurnal1->refresh();
        $this->assertNotNull($jurnal1->reversed_by_jurnal_id);
        $jurnalPembalik = JurnalUmum::findOrFail($jurnal1->reversed_by_jurnal_id);
        $this->assertEquals('pembalik', $jurnalPembalik->tipe);
        $this->assertEquals("REV-MUAT/{$targetDate}", $jurnalPembalik->referensi);

        $this->actingAs($fakturUser)->get(route('keuangan.faktur.index'))
            ->assertStatus(200)
            ->assertDontSee('FK-MEMO-REV-001');

        // Saat masih OPEN, Hitung Penjualan harus ditahan
        $blockedPull = app(AccountingService::class)->prosesHitungPenjualanIklan($targetDate, $this->user->id, true);
        $this->assertFalse($blockedPull['success']);

        // Tambah order susulan selama memo OPEN
        $this->createKoranTrx('FK-MEMO-REV-002', $targetDate, 'Keluarga Susulan', 555000, 55000);

        // Iklan klik Kunci Kembali -> cut-off terkunci lagi & Accounting bisa tarik ulang
        $this->actingAs($iklanUser)->post(route('iklan.cutoff.memo-unlock.tutup', $memo->id))
            ->assertSessionHas('success');

        $memo->refresh();
        $this->assertEquals('CLOSED', $memo->status);
        $this->assertTrue(DailyCutoff::isDateLocked($targetDate));

        $pull2 = app(AccountingService::class)->prosesHitungPenjualanIklan($targetDate, $this->user->id, true);
        $this->assertTrue($pull2['success']);
        $this->assertEquals((float) $jurnal1->total_debet + 555000.0, (float) $pull2['jurnal']->total_debet);

        $fakturSusulan = Faktur::where('no_faktur', 'FK-MEMO-REV-002')->firstOrFail();
        $this->assertEquals('susulan', $fakturSusulan->tipe_faktur);
    }

    public function test_locked_accounting_period_blocks_memo_submission_and_approval(): void
    {
        $iklanUser = User::where('role', 'iklan')->firstOrFail();
        $targetDate = now('Asia/Jakarta')->toDateString();
        $periodeKey = now('Asia/Jakarta')->format('Y-m');

        PeriodeAkuntansi::create([
            'periode_key'          => $periodeKey,
            'tahun'                => (int) now('Asia/Jakarta')->format('Y'),
            'bulan'                => (int) now('Asia/Jakarta')->format('m'),
            'status'               => 'terkunci',
            'ditutup_oleh_user_id' => $this->user->id,
            'ditutup_pada'         => now(),
        ]);

        $resSubmit = $this->actingAs($iklanUser)->post(route('iklan.cutoff.memo-unlock'), [
            'tanggal_target'   => $targetDate,
            'kategori_urgensi' => 'Iklan Dukacita',
            'nama_pemasang'    => 'Pemasang Terkunci',
            'alasan'           => 'Coba ajukan pada periode tutup buku',
        ]);
        $resSubmit->assertSessionHas('error');

        $memo = MemoUnlock::create([
            'nomor_memo'          => 'MEMO/IKL/LOCKED/001',
            'tanggal_target'      => $targetDate,
            'alasan'              => 'Memo sebelum tutup buku',
            'status'              => 'CLOSED',
            'status_akuntansi'    => 'PENDING',
            'dibuka_oleh_user_id' => $iklanUser->id,
            'tujuan_divisi'       => 'iklan',
        ]);

        $resApprove = $this->actingAs($this->user)->post(route('accounting.iklan.proses-buka-data'), [
            'memo_id' => $memo->id,
            'alasan'  => 'Coba setujui saat periode locked',
        ]);
        $resApprove->assertSessionHas('error');

        $memo->refresh();
        $this->assertEquals('PENDING', $memo->status_akuntansi);
        $this->assertEquals('CLOSED', $memo->status);
    }

    public function test_sirkulasi_memo_unlock_reverses_pulled_gl_and_requires_reclose_before_repull(): void
    {
        $sirkulasiUser = User::where('role', 'sirkulasi')->firstOrFail();
        $targetDate = now('Asia/Jakarta')->toDateString();
        $bulan = substr($targetDate, 0, 7);

        // 1. Sirkulasi tutup harian & Akuntansi tarik penjualan sirkulasi bulanan (post GL + tambah saldo_piutang agen)
        DailyCutoff::markClosed($targetDate, $sirkulasiUser->id, 'Tutup harian awal sirkulasi');
        $agenSample = Agen::where('status', 'aktif')->firstOrFail();
        $saldoAwalAgen = (float) $agenSample->saldo_piutang;

        $this->actingAs($this->user)->post(route('accounting.sirkulasi.hitung-penjualan'), [
            'bulan' => $bulan,
        ])->assertSessionHas('success');

        $jurnalAwal = JurnalUmum::where('sumber', 'sirkulasi')
            ->where('referensi', "SIRK-{$bulan}")
            ->whereNull('reversed_by_jurnal_id')
            ->firstOrFail();
        $this->assertEquals('posted', $jurnalAwal->status);

        $agenSample->refresh();
        $saldoSetelahTarik = (float) $agenSample->saldo_piutang;
        $this->assertGreaterThan($saldoAwalAgen, $saldoSetelahTarik);

        // 2. Uji Close Book memblokir pengajuan & persetujuan memo sirkulasi
        $periodeLocked = PeriodeAkuntansi::create([
            'periode_key'          => $bulan,
            'tahun'                => (int) substr($bulan, 0, 4),
            'bulan'                => (int) substr($bulan, 5, 2),
            'status'               => 'terkunci',
            'ditutup_oleh_user_id' => $this->user->id,
            'ditutup_pada'         => now(),
        ]);

        $this->actingAs($sirkulasiUser)->post(route('sirkulasi.jatah.tutup.request-unlock'), [
            'mode'               => 'harian',
            'tanggal'            => $targetDate,
            'kategori_alasan'    => 'Revisi Jatah Agen',
            'estimasi_eksemplar' => 50,
            'estimasi_nominal'   => 150000,
            'alasan'             => 'Coba ajukan saat periode tutup buku',
        ])->assertSessionHas('error');

        $periodeLocked->update(['status' => 'terbuka']);

        // 3. Ajukan memo buka cut-off sirkulasi
        $this->actingAs($sirkulasiUser)->post(route('sirkulasi.jatah.tutup.request-unlock'), [
            'mode'               => 'harian',
            'tanggal'            => $targetDate,
            'kategori_alasan'    => 'Revisi Retur & Oplah Agen',
            'estimasi_eksemplar' => 50,
            'estimasi_nominal'   => 150000,
            'alasan'             => 'Susulan koreksi retur agen wilayah timur',
        ])->assertSessionHas('success');

        $memo = MemoUnlock::forDivision('sirkulasi')
            ->whereDate('tanggal_target', $targetDate)
            ->latest('id')
            ->firstOrFail();
        $this->assertEquals('PENDING', $memo->status_akuntansi);

        // 4. Akuntansi menyetujui -> Memo APPROVED+OPEN, DailyCutoff dibuka, GL SIRK-YYYY-MM di-reverse, piutang agen di-rollback
        $this->actingAs($this->user)->post(route('accounting.sirkulasi.buka-data.proses'), [
            'memo_id' => $memo->id,
            'alasan'  => 'Disetujui koreksi retur agen',
        ])->assertSessionHas('success');

        $memo->refresh();
        $this->assertEquals('APPROVED', $memo->status_akuntansi);
        $this->assertEquals('OPEN', $memo->status);
        $this->assertFalse(DailyCutoff::isDateLocked($targetDate, 'sirkulasi'));

        $jurnalAwal->refresh();
        $this->assertNotNull($jurnalAwal->reversed_by_jurnal_id);
        $jurnalPembalik = JurnalUmum::findOrFail($jurnalAwal->reversed_by_jurnal_id);
        $this->assertEquals('pembalik', $jurnalPembalik->tipe);

        $agenSample->refresh();
        $this->assertEquals($saldoAwalAgen, (float) $agenSample->saldo_piutang);

        $this->assertDatabaseHas('log_hitung_akuntansi', [
            'jenis'         => 'penjualan_sirkulasi',
            'bulan_periode' => (int) substr($bulan, 5, 2),
            'tahun_periode' => (int) substr($bulan, 0, 4),
            'status'        => 'batal_dibuka',
        ]);

        // 5. Selama memo masih OPEN, tarik ulang penjualan ke GL harus ditahan
        $this->actingAs($this->user)->post(route('accounting.sirkulasi.hitung-penjualan'), [
            'bulan' => $bulan,
        ])->assertSessionHas('error');

        // 6. Akuntansi menutup & mengunci kembali memo -> bisa tarik ulang penjualan ke GL
        $this->actingAs($this->user)->post(route('accounting.sirkulasi.buka-data.tutup'), [
            'memo_id' => $memo->id,
        ])->assertSessionHas('success');

        $memo->refresh();
        $this->assertEquals('CLOSED', $memo->status);
        $this->assertTrue(DailyCutoff::isDateLocked($targetDate, 'sirkulasi'));

        $this->actingAs($this->user)->post(route('accounting.sirkulasi.hitung-penjualan'), [
            'bulan' => $bulan,
        ])->assertSessionHas('success');

        $jurnalBaru = JurnalUmum::where('sumber', 'sirkulasi')
            ->where('referensi', "SIRK-{$bulan}")
            ->whereNull('reversed_by_jurnal_id')
            ->first();
        $this->assertNotNull($jurnalBaru);
        $this->assertNotEquals($jurnalAwal->id, $jurnalBaru->id);
    }
}

