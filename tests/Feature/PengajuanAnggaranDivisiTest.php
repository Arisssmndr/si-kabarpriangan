<?php

namespace Tests\Feature;

use App\Models\BuktiPengeluaran;
use App\Models\PengajuanAnggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengajuanAnggaranDivisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_nine_requesting_divisions_can_access_portal_and_see_sidebar_menu(): void
    {
        $divisionDashboards = [
            ['role' => 'iklan',          'dashboard' => 'iklan.dashboard',            'bidang' => '01 - Iklan',      'redirect' => false],
            ['role' => 'sirkulasi',      'dashboard' => 'sirkulasi.dashboard',        'bidang' => '02 - Sirkulasi',  'redirect' => false],
            ['role' => 'billing',        'dashboard' => null,                         'bidang' => '02 - Sirkulasi',  'redirect' => false],
            ['role' => 'accounting',     'dashboard' => 'accounting.dashboard',       'bidang' => '04 - Akuntansi',  'redirect' => false],
            ['role' => 'keuangan',       'dashboard' => 'keuangan.dashboard',         'bidang' => '05 - Keuangan',   'redirect' => false],
            ['role' => 'faktur',         'dashboard' => 'keuangan.faktur.iklan.index','bidang' => '05 - Keuangan',   'redirect' => false],
            ['role' => 'sekum',          'dashboard' => null,                         'bidang' => '03 - Umum & SDM', 'redirect' => true],
            ['role' => 'redaksi',        'dashboard' => null,                         'bidang' => '06 - Redaksi',    'redirect' => true],
            ['role' => 'pimpinan',       'dashboard' => null,                         'bidang' => '07 - Pimpinan',   'redirect' => true],
            ['role' => 'teknik_redaksi', 'dashboard' => null,                         'bidang' => '08 - Tehnik Redaksi', 'redirect' => true],
            ['role' => 'online',         'dashboard' => null,                         'bidang' => '21 - On Line',    'redirect' => true],
        ];

        foreach ($divisionDashboards as $case) {
            $user = User::factory()->create([
                'role'   => $case['role'],
                'status' => 'active',
            ]);

            if ($case['dashboard'] !== null) {
                $dashResp = $this->actingAs($user)->get(route($case['dashboard']));
                $dashResp->assertStatus(200);
                $dashResp->assertSee('Pengajuan Anggaran');
                $dashResp->assertSee(route('pengajuan-anggaran.create'));
            } elseif ($case['redirect']) {
                $dashResp = $this->actingAs($user)->get(route('dashboard'));
                $dashResp->assertRedirect(route('pengajuan-anggaran.index'));
            }

            $indexResp = $this->actingAs($user)->get(route('pengajuan-anggaran.index'));
            $indexResp->assertStatus(200);
            $indexResp->assertSee($case['bidang']);
            $indexResp->assertSee('Pengajuan Anggaran');

            $createResp = $this->actingAs($user)->get(route('pengajuan-anggaran.create'));
            $createResp->assertStatus(200);
            $createResp->assertSee($case['bidang']);
            if ($case['role'] === 'sekum') {
                $createResp->assertSee('20 - Sekretariat');
            }
        }
    }

    public function test_each_division_submits_budget_request_scoped_and_always_pending(): void
    {
        $submissions = [
            ['role' => 'iklan',          'kode' => '01', 'slug' => 'iklan'],
            ['role' => 'sirkulasi',      'kode' => '02', 'slug' => 'sirkulasi'],
            ['role' => 'sekum',          'kode' => '03', 'slug' => 'umum_sdm'],
            ['role' => 'sekum',          'kode' => '20', 'slug' => 'sekretariat'],
            ['role' => 'accounting',     'kode' => '04', 'slug' => 'akuntansi'],
            ['role' => 'keuangan',       'kode' => '05', 'slug' => 'keuangan'],
            ['role' => 'faktur',         'kode' => '05', 'slug' => 'keuangan'],
            ['role' => 'redaksi',        'kode' => '06', 'slug' => 'redaksi'],
            ['role' => 'pimpinan',       'kode' => '07', 'slug' => 'pimpinan'],
            ['role' => 'teknik_redaksi', 'kode' => '08', 'slug' => 'tehnik_redaksi'],
            ['role' => 'online',         'kode' => '21', 'slug' => 'on_line'],
        ];

        foreach ($submissions as $idx => $item) {
            $user = User::factory()->create([
                'role'   => $item['role'],
                'status' => 'active',
            ]);

            $noPengajuan = 'ANG-TEST-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);

            $response = $this->actingAs($user)->post(route('pengajuan-anggaran.store'), [
                'no_pengajuan'       => $noPengajuan,
                'divisi'             => $item['kode'],
                'tanggal_pengajuan'  => now()->toDateString(),
                'nominal_diajukan'   => 250000,
                'pemohon'            => $user->name,
                'metode_pencairan'   => 'tunai',
                'keterangan'         => 'Kebutuhan operasional ' . $item['role'],
                'status_persetujuan' => 'approved', // Must be ignored for regular requesters
            ]);

            $response->assertRedirect(route('pengajuan-anggaran.index'));
            $response->assertSessionHas('success');

            $pengajuan = PengajuanAnggaran::where('no_pengajuan', $noPengajuan)->firstOrFail();
            $this->assertSame('pending', $pengajuan->status);
            $this->assertSame($item['slug'], $pengajuan->divisi);
            $this->assertNull($pengajuan->approved_by);

            $bp = BuktiPengeluaran::where('pengajuan_anggaran_id', $pengajuan->id)->firstOrFail();
            $this->assertSame($item['kode'], $bp->kode_bagian);
            $this->assertSame('pending', $bp->status);
        }
    }

    public function test_division_submission_enters_anggaran_queue_and_tracks_approval_status(): void
    {
        $redaksi = User::factory()->create(['role' => 'redaksi', 'status' => 'active', 'name' => 'Kepala Redaksi']);
        $keuangan = User::factory()->create(['role' => 'keuangan', 'status' => 'active', 'name' => 'Manajer Keuangan']);
        $anggaran = User::factory()->create(['role' => 'anggaran', 'status' => 'active', 'name' => 'Staf Anggaran']);

        $this->actingAs($redaksi)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-RED-001',
            'divisi'            => '06',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 500000,
            'pemohon'           => 'Kepala Redaksi',
            'metode_pencairan'  => 'tunai',
            'keterangan'        => 'Liputan khusus berita daerah',
        ])->assertRedirect(route('pengajuan-anggaran.index'));

        $pengajuan = PengajuanAnggaran::where('no_pengajuan', 'ANG-RED-001')->firstOrFail();

        // Divisi Anggaran sees pending submission
        $this->actingAs($anggaran)->get(route('keuangan.anggaran.index'))
            ->assertStatus(200)
            ->assertSee('ANG-RED-001')
            ->assertSee('Liputan khusus berita daerah');

        // Keuangan approves and issues PR register number
        $this->actingAs($keuangan)->post(route('keuangan.anggaran.approve', $pengajuan->id), [
            'nominal_disetujui' => 500000,
        ])->assertSessionHas('success');

        $pengajuan->refresh();
        $this->assertSame('approved', $pengajuan->status);

        // Redaksi sees approved status + can print own voucher
        $this->actingAs($redaksi)->get(route('pengajuan-anggaran.index'))
            ->assertStatus(200)
            ->assertSee('ANG-RED-001')
            ->assertSee('Disetujui (PR Terbit)');

        $this->actingAs($redaksi)->get(route('pengajuan-anggaran.voucher', $pengajuan->id))
            ->assertStatus(200)
            ->assertSee('ANG-RED-001');
    }

    public function test_division_isolation_blocks_forged_bidang_other_vouchers_and_anggaran_admin_routes(): void
    {
        $iklan = User::factory()->create(['role' => 'iklan', 'status' => 'active']);
        $redaksi = User::factory()->create(['role' => 'redaksi', 'status' => 'active']);
        $online = User::factory()->create(['role' => 'online', 'status' => 'active']);

        // Forging submission to another division fails 403
        $this->actingAs($iklan)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-FORGE-01',
            'divisi'            => '06',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 100000,
            'keterangan'        => 'Coba lintas bidang',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('pengajuan_anggaran', ['no_pengajuan' => 'ANG-FORGE-01']);

        // Iklan submits valid own request
        $this->actingAs($iklan)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-IKL-001',
            'divisi'            => '01',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 300000,
            'keterangan'        => 'Promosi iklan daerah',
        ])->assertRedirect(route('pengajuan-anggaran.index'));

        $iklanPengajuan = PengajuanAnggaran::where('no_pengajuan', 'ANG-IKL-001')->firstOrFail();

        // Clear flash session before switching to another user session
        $this->flushSession();

        // Redaksi cannot see Iklan request or print Iklan voucher
        $this->actingAs($redaksi)->get(route('pengajuan-anggaran.index'))
            ->assertStatus(200)
            ->assertDontSee('ANG-IKL-001');

        $this->actingAs($redaksi)->get(route('pengajuan-anggaran.voucher', $iklanPengajuan->id))
            ->assertStatus(403);

        // Regular units cannot access Anggaran control tables / approvals
        foreach ([$redaksi, $online] as $unitUser) {
            $this->actingAs($unitUser)->get(route('keuangan.anggaran.index'))->assertStatus(403);
            $this->actingAs($unitUser)->get(route('keuangan.anggaran.tabel.bidang'))->assertStatus(403);
            $this->actingAs($unitUser)->get(route('keuangan.anggaran.entry.rab'))->assertStatus(403);
        }
    }

    public function test_kasir_and_petugas_inkaso_are_excluded_from_pengajuan_anggaran(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'status' => 'active']);
        $inkaso = User::factory()->create(['role' => 'petugas_inkaso', 'status' => 'active']);

        // Kasir forbidden from portal and has no Pengajuan Anggaran menu in Kasir sidebar
        $this->actingAs($kasir)->get(route('pengajuan-anggaran.index'))->assertStatus(403);
        $this->actingAs($kasir)->get(route('pengajuan-anggaran.create'))->assertStatus(403);
        $this->actingAs($kasir)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-KASIR-01',
            'divisi'            => '05',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 100000,
            'keterangan'        => 'Kasir harus ditolak',
        ])->assertStatus(403);

        $kasirDash = $this->actingAs($kasir)->get(route('kasir.dashboard'));
        $kasirDash->assertStatus(200);
        $kasirDash->assertDontSee(route('pengajuan-anggaran.index'));
        $kasirDash->assertDontSee('+ Ajukan Anggaran');

        // Petugas Inkaso is redirected to mobile inkaso and cannot submit
        $this->actingAs($inkaso)->get(route('pengajuan-anggaran.index'))
            ->assertRedirect(route('keuangan.inkaso.mobile'));
        $this->actingAs($inkaso)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-INK-01',
            'divisi'            => '05',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 100000,
            'keterangan'        => 'Inkaso harus ditolak',
        ])->assertRedirect(route('keuangan.inkaso.mobile'));

        $this->assertDatabaseCount('pengajuan_anggaran', 0);
    }

    public function test_plafon_guard_rejects_request_exceeding_rab_plafon(): void
    {
        $online = User::factory()->create(['role' => 'online', 'status' => 'active']);

        $response = $this->actingAs($online)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-OVER-01',
            'divisi'            => '21',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 999999999,
            'keterangan'        => 'Melebihi plafon RAB',
        ]);

        $response->assertSessionHasErrors('nominal_diajukan');
        $this->assertDatabaseMissing('pengajuan_anggaran', ['no_pengajuan' => 'ANG-OVER-01']);
    }

    public function test_administrator_can_register_users_for_new_division_roles(): void
    {
        $admin = User::factory()->create(['role' => 'administrator', 'status' => 'active']);

        foreach (['sekum', 'redaksi', 'pimpinan', 'teknik_redaksi', 'online'] as $idx => $role) {
            $email = "test.{$role}@kabarpriangan.co.id";
            $this->actingAs($admin)->post(route('admin.users.store'), [
                'name'     => 'Staf ' . strtoupper($role),
                'email'    => $email,
                'role'     => $role,
                'status'   => 'active',
                'password' => 'Kabar@2026!',
            ])->assertRedirect(route('admin.users.index'));

            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('Kabar@2026!', $user->password));
        }
    }
}
