<?php

namespace Tests\Feature;

use App\Models\AnggaranRab;
use App\Models\BuktiPengeluaran;
use App\Models\PengajuanAnggaran;
use App\Models\User;
use App\Services\AnggaranPengajuanService;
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

            $rabAwalResp = $this->actingAs($user)->get(route('pengajuan-anggaran.rab-awal'));
            $rabAwalResp->assertStatus(200);
            $rabAwalResp->assertSee($case['bidang']);
            $rabAwalResp->assertSee('Pengajuan Awal RAB');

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
        $kasirDash->assertDontSee('Ajukan Anggaran');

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

    public function test_divisions_can_submit_pengajuan_awal_rab_and_shows_before_rab_without_overwriting_rab(): void
    {
        $iklan = User::factory()->create(['role' => 'iklan', 'status' => 'active']);
        $anggaran = User::factory()->create(['role' => 'anggaran', 'status' => 'active']);
        $kasir = User::factory()->create(['role' => 'kasir', 'status' => 'active']);
        $inkaso = User::factory()->create(['role' => 'petugas_inkaso', 'status' => 'active']);
        $periode = date('Y-m');

        // Baseline summary plafon before initial proposal
        $baselineSummary = app(AnggaranPengajuanService::class)->computeBidangBudgetSummary('01', $periode);
        $baselinePlafon = $baselineSummary['plafon'];

        // Iklan submits Pengajuan Awal for COA 1.00.04.01.01.01
        $this->actingAs($iklan)->post(route('pengajuan-anggaran.rab-awal.store'), [
            'periode'     => $periode,
            'kode_bagian' => '01',
            'items'       => [
                [
                    'kode_perkiraan'    => '1.00.04.01.01.01',
                    'pengajuan_awal'    => 3500000,
                    'usulan_keterangan' => 'Usulan awal rapat edisi khusus',
                ],
            ],
        ])->assertRedirect(route('pengajuan-anggaran.rab-awal', [
            'periode'     => $periode,
            'kode_bagian' => '01',
        ]))->assertSessionHas('success');

        $rabRow = AnggaranRab::where('periode', $periode)
            ->where('kode_bagian', '01')
            ->where('kode_perkiraan', '1.00.04.01.01.01')
            ->firstOrFail();

        $this->assertSame(3500000.0, (float) $rabRow->pengajuan_awal);
        $this->assertNull($rabRow->plafon_anggaran);
        $this->assertFalse($rabRow->rab_ditetapkan);
        $this->assertSame('Usulan awal rapat edisi khusus', $rabRow->usulan_keterangan);
        $this->assertSame($iklan->id, $rabRow->diusulkan_oleh);

        // Active RAB plafon must NOT drop to zero while waiting for budget meeting
        $afterProposalSummary = app(AnggaranPengajuanService::class)->computeBidangBudgetSummary('01', $periode);
        $this->assertSame($baselinePlafon, $afterProposalSummary['plafon']);
        $this->assertSame(3500000.0, $afterProposalSummary['pengajuan_awal']);

        // Cross-division initial proposal is blocked with 403
        $this->actingAs($iklan)->post(route('pengajuan-anggaran.rab-awal.store'), [
            'periode'     => $periode,
            'kode_bagian' => '06',
            'items'       => [
                ['kode_perkiraan' => '5.00.01.01.02.00', 'pengajuan_awal' => 1000000],
            ],
        ])->assertStatus(403);

        // Kasir and Inkaso remain excluded from initial proposal endpoint
        $this->actingAs($kasir)->get(route('pengajuan-anggaran.rab-awal'))->assertStatus(403);
        $this->actingAs($inkaso)->get(route('pengajuan-anggaran.rab-awal'))
            ->assertRedirect(route('keuangan.inkaso.mobile'));

        // Divisi Anggaran sees PENGAJUAN AWAL right before RAB on entry/rab
        $entryRabResp = $this->actingAs($anggaran)->get(route('keuangan.anggaran.entry.rab', [
            'periode'     => $periode,
            'kode_bagian' => '01',
            'tab'         => 'perkiraan',
        ]));
        $entryRabResp->assertStatus(200);
        $entryRabResp->assertSee('PENGAJUAN AWAL');
        $entryRabResp->assertSee('Rp 3.500.000');
        $entryRabResp->assertSee('Usulan awal rapat edisi khusus');
    }

    public function test_anggaran_can_edit_rab_individually_and_batch_after_rapat_and_preserve_pengajuan_awal(): void
    {
        $iklan = User::factory()->create(['role' => 'iklan', 'status' => 'active']);
        $anggaran = User::factory()->create(['role' => 'anggaran', 'status' => 'active']);
        $periode = date('Y-m');

        // 1. Iklan proposes initial RAB before meeting
        $this->actingAs($iklan)->post(route('pengajuan-anggaran.rab-awal.store'), [
            'periode'     => $periode,
            'kode_bagian' => '01',
            'items'       => [
                [
                    'kode_perkiraan'    => '1.00.04.01.01.01',
                    'pengajuan_awal'    => 3500000,
                    'usulan_keterangan' => 'Agenda promosi awal tahun',
                ],
                [
                    'kode_perkiraan'    => '1.00.04.01.01.02',
                    'pengajuan_awal'    => 2500000,
                    'usulan_keterangan' => 'Kampanye portal online',
                ],
            ],
        ])->assertRedirect();

        // 2. Divisi Anggaran batch-edits RAB during/after budget meeting
        $this->actingAs($anggaran)->post(route('keuangan.anggaran.entry.rab.batch'), [
            'periode'     => $periode,
            'kode_bagian' => '01',
            'items'       => [
                [
                    'kode_perkiraan'  => '1.00.04.01.01.01',
                    'plafon_anggaran' => 3000000,
                    'keterangan'      => 'Disetujui rapat senilai 3 jt',
                ],
                [
                    'kode_perkiraan'  => '1.00.04.01.01.02',
                    'plafon_anggaran' => 2500000,
                    'keterangan'      => 'Disetujui penuh sesuai usulan',
                ],
            ],
        ])->assertRedirect(route('keuangan.anggaran.entry.rab', [
            'periode'     => $periode,
            'kode_bagian' => '01',
            'tab'         => 'perkiraan',
        ]))->assertSessionHas('success');

        $row1 = AnggaranRab::where('periode', $periode)->where('kode_bagian', '01')->where('kode_perkiraan', '1.00.04.01.01.01')->firstOrFail();
        $this->assertSame(3500000.0, (float) $row1->pengajuan_awal);
        $this->assertSame(3000000.0, (float) $row1->plafon_anggaran);
        $this->assertTrue($row1->rab_ditetapkan);
        $this->assertSame($anggaran->id, $row1->disetujui_rab_oleh);

        // 3. Single-row modal edit works cleanly and also updates RAB
        $this->actingAs($anggaran)->post(route('keuangan.anggaran.entry.rab.store'), [
            'periode'         => $periode,
            'kode_bagian'     => '01',
            'kode_perkiraan'  => '1.00.04.01.01.02',
            'plafon_anggaran' => 1750000,
            'keterangan'      => 'Revisi akhir rapat',
        ])->assertRedirect();

        $row2 = AnggaranRab::where('periode', $periode)->where('kode_bagian', '01')->where('kode_perkiraan', '1.00.04.01.01.02')->firstOrFail();
        $this->assertSame(2500000.0, (float) $row2->pengajuan_awal);
        $this->assertSame(1750000.0, (float) $row2->plafon_anggaran);
        $this->assertTrue($row2->rab_ditetapkan);

        // 4. Subsequent division update to pengajuan_awal must NEVER overwrite finalized RAB
        $this->actingAs($iklan)->post(route('pengajuan-anggaran.rab-awal.store'), [
            'periode'     => $periode,
            'kode_bagian' => '01',
            'items'       => [
                [
                    'kode_perkiraan'    => '1.00.04.01.01.01',
                    'pengajuan_awal'    => 4000000,
                    'usulan_keterangan' => 'Revisi catatan usulan',
                ],
            ],
        ])->assertRedirect();

        $row1->refresh();
        $this->assertSame(4000000.0, (float) $row1->pengajuan_awal);
        $this->assertSame(3000000.0, (float) $row1->plafon_anggaran);
        $this->assertTrue($row1->rab_ditetapkan);

        // 5. Division sees Ditetapkan Rapat & updated RAB on their rab-awal page
        $divView = $this->actingAs($iklan)->get(route('pengajuan-anggaran.rab-awal', ['periode' => $periode]));
        $divView->assertStatus(200);
        $divView->assertSee('Ditetapkan Rapat');
        $divView->assertSee('Rp 3.000.000');
    }

    public function test_pending_spam_and_forged_coa_codes_are_rejected(): void
    {
        $online = User::factory()->create(['role' => 'online', 'status' => 'active']);
        $periode = date('Y-m');
        $summary = app(AnggaranPengajuanService::class)->computeBidangBudgetSummary('21', $periode);
        $plafon = (float) $summary['plafon'];

        // Forged COA belonging to Bidang 01 cannot be submitted by Bidang 21
        $this->actingAs($online)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-BADCOA-01',
            'divisi'            => '21',
            'kode_perkiraan'    => '1.00.04.01.01.01',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 100000,
            'keterangan'        => 'COA lintas bidang',
        ])->assertSessionHasErrors('kode_perkiraan');

        // First pending request using 60% of plafon passes
        $firstNominal = floor($plafon * 0.6);
        $this->actingAs($online)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-SPAM-01',
            'divisi'            => '21',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => $firstNominal,
            'keterangan'        => 'Pengajuan pending pertama',
        ])->assertRedirect(route('pengajuan-anggaran.index'));

        // Second pending request pushing pending+approved over 100% plafon must be blocked
        $secondNominal = floor($plafon * 0.5);
        $this->actingAs($online)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-SPAM-02',
            'divisi'            => '21',
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => $secondNominal,
            'keterangan'        => 'Pengajuan pending kedua melebihi kuota efektif',
        ])->assertSessionHasErrors('nominal_diajukan');
    }
}
