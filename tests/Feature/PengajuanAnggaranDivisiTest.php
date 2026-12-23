<?php

namespace Tests\Feature;

use App\Models\AnggaranRab;
use App\Models\BuktiPengeluaran;
use App\Models\MasterPerkiraan;
use App\Models\PengajuanAnggaran;
use App\Models\User;
use App\Services\AnggaranPengajuanService;
use Database\Seeders\MasterPerkiraanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengajuanAnggaranDivisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_nine_requesting_divisions_can_access_portal_and_see_sidebar_menu(): void
    {
        $divisionDashboards = [
            ['role' => 'iklan',                 'dashboard' => 'iklan.dashboard',      'bidang' => '01 - Iklan',                 'redirect' => false],
            ['role' => 'sirkulasi',             'dashboard' => 'sirkulasi.dashboard',  'bidang' => '02 - Sirkulasi',             'redirect' => false],
            ['role' => 'umum_sdm',              'dashboard' => null,                   'bidang' => '03 - Umum & SDM',            'redirect' => true],
            ['role' => 'accounting',            'dashboard' => 'accounting.dashboard', 'bidang' => '04 - Akuntansi',             'redirect' => false],
            ['role' => 'redaksi',               'dashboard' => null,                   'bidang' => '06 - Redaksi',               'redirect' => true],
            ['role' => 'pimpinan',              'dashboard' => null,                   'bidang' => '07 - Pimpinan',              'redirect' => true],
            ['role' => 'teknik_redaksi',        'dashboard' => null,                   'bidang' => '08 - Tehnik Redaksi',        'redirect' => true],
            ['role' => 'bank_penerbitan',       'dashboard' => null,                   'bidang' => '09 - Bank Penerbitan',       'redirect' => true],
            ['role' => 'pemasaran',             'dashboard' => null,                   'bidang' => '10 - Pemasaran',             'redirect' => true],
            ['role' => 'beban_lain_usaha',      'dashboard' => null,                   'bidang' => '14 - Beban Lain-Lain Usaha', 'redirect' => true],
            ['role' => 'koreksi_kwitansi',      'dashboard' => null,                   'bidang' => '16 - Koreksi Kwitansi',      'redirect' => true],
            ['role' => 'hutang_pajak',          'dashboard' => null,                   'bidang' => '17 - Hutang Pajak',          'redirect' => true],
            ['role' => 'hutang_hubungan_usaha', 'dashboard' => null,                   'bidang' => '18 - Hutang Hubungan Usaha', 'redirect' => true],
            ['role' => 'hutang_afiliasi',       'dashboard' => null,                   'bidang' => '19 - Hutang Afiliasi',       'redirect' => true],
            ['role' => 'sekretariat',           'dashboard' => null,                   'bidang' => '20 - Sekretariat',           'redirect' => true],
            ['role' => 'online',                'dashboard' => null,                   'bidang' => '21 - On Line',               'redirect' => true],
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
            ['role' => 'iklan',                 'kode' => '01', 'slug' => 'iklan'],
            ['role' => 'sirkulasi',             'kode' => '02', 'slug' => 'sirkulasi'],
            ['role' => 'umum_sdm',              'kode' => '03', 'slug' => 'umum_sdm'],
            ['role' => 'accounting',            'kode' => '04', 'slug' => 'akuntansi'],
            ['role' => 'redaksi',               'kode' => '06', 'slug' => 'redaksi'],
            ['role' => 'pimpinan',              'kode' => '07', 'slug' => 'pimpinan'],
            ['role' => 'teknik_redaksi',        'kode' => '08', 'slug' => 'tehnik_redaksi'],
            ['role' => 'bank_penerbitan',       'kode' => '09', 'slug' => 'bank_penerbitan'],
            ['role' => 'pemasaran',             'kode' => '10', 'slug' => 'pemasaran'],
            ['role' => 'beban_lain_usaha',      'kode' => '14', 'slug' => 'beban_lain_usaha'],
            ['role' => 'koreksi_kwitansi',      'kode' => '16', 'slug' => 'koreksi_kwitansi'],
            ['role' => 'hutang_pajak',          'kode' => '17', 'slug' => 'hutang_pajak'],
            ['role' => 'hutang_hubungan_usaha', 'kode' => '18', 'slug' => 'hutang_hubungan_usaha'],
            ['role' => 'hutang_afiliasi',       'kode' => '19', 'slug' => 'hutang_afiliasi'],
            ['role' => 'sekretariat',           'kode' => '20', 'slug' => 'sekretariat'],
            ['role' => 'online',                'kode' => '21', 'slug' => 'on_line'],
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

        // Keuangan, Faktur & Kasir forbidden from portal pengajuan anggaran mandiri
        $keuangan = User::factory()->create(['role' => 'keuangan', 'status' => 'active']);
        $faktur = User::factory()->create(['role' => 'faktur', 'status' => 'active']);
        foreach ([$keuangan, $faktur, $kasir] as $excludedUser) {
            $this->actingAs($excludedUser)->get(route('pengajuan-anggaran.index'))->assertStatus(403);
            $this->actingAs($excludedUser)->get(route('pengajuan-anggaran.create'))->assertStatus(403);
        }

        // Kasir forbidden from portal and has no Pengajuan Anggaran menu in Kasir sidebar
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

    public function test_bidang_iklan_coa_list_is_complete_and_isolated_from_bidang_online_after_seeding(): void
    {
        $this->seed(MasterPerkiraanSeeder::class);

        $this->assertSame(40, MasterPerkiraan::where('kode_bagian', '01')->count());
        $this->assertSame(16, MasterPerkiraan::where('kode_bagian', '21')->count());

        // Shared dot-matrix codes remain intact for both 01 - Iklan and 21 - On Line
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '01',
            'kode'        => '6.00.01.00.01.02.02.00',
            'nama'        => 'Insentif Salesman',
        ]);
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '21',
            'kode'        => '6.00.01.00.01.02.02.00',
            'nama'        => 'Insentif Iklan Online',
        ]);

        $anggaran = User::factory()->create(['role' => 'anggaran', 'status' => 'active']);
        $iklan = User::factory()->create(['role' => 'iklan', 'status' => 'active']);
        $periode = date('Y-m');

        $expectedCoas = [
            '6.00.01.00.01.02.00.02.03' => 'Piket/Kelebihan jam kerja',
            '6.00.01.00.01.02.01.01.00' => 'Sewa',
            '6.00.01.00.01.02.01.01.02' => 'Servic/Suku Cadang/Oli',
            '6.00.01.00.01.02.01.02.00' => 'Perlengkapan kantor / Alat tulis',
            '6.00.01.00.01.02.02.00'    => 'Insentif Salesman',
            '6.00.01.00.01.02.02.01'    => 'Komisi Humas',
            '6.00.01.00.01.02.02.02'    => 'Komisi Biro Iklan',
            '6.00.01.00.01.02.02.03'    => 'Sarana Biro Iklan',
            '6.00.01.00.01.02.02.04'    => 'Potongan Harga',
            '6.00.01.00.01.02.02.05'    => 'Ongkos Kirim bukti iklan',
            '6.00.01.00.01.02.02.06'    => 'Iklan Gratis',
            '6.00.01.00.01.02.02.07'    => 'Iklan Barter',
            '6.00.01.00.01.02.02.08'    => 'Iklan Stopper',
            '6.00.01.00.01.02.02.09'    => 'Iklan Intern / Relasi',
            '6.00.01.00.01.02.02.10'    => 'Insentif Desain Iklan',
            '6.00.01.00.01.02.03.00'    => 'Cash Discount',
            '6.00.01.01.01.02.04'       => 'LANGG.KORAN/MAJALAH',
            '6.00.01.01.06'             => 'BEBAN IKLAN ONLINE',
        ];

        $rabResp = $this->actingAs($anggaran)->get(route('keuangan.anggaran.entry.rab', [
            'periode'     => $periode,
            'kode_bagian' => '01',
            'tab'         => 'perkiraan',
        ]));
        $rabResp->assertStatus(200);

        $rabAwalResp = $this->actingAs($iklan)->get(route('pengajuan-anggaran.rab-awal', [
            'periode' => $periode,
        ]));
        $rabAwalResp->assertStatus(200);

        foreach ($expectedCoas as $kode => $nama) {
            $rabResp->assertSee($kode);
            $rabResp->assertSee($nama);
            $rabAwalResp->assertSee($kode);
            $rabAwalResp->assertSee($nama);
        }

        // Verify previously mismatched accounts in other Bidangs now match video printouts
        $this->assertSame(347, MasterPerkiraan::count());
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '03',
            'kode'        => '6.00.01.01.01.04.00.02.05',
            'nama'        => 'Tunjangan Hari Raya',
        ]);
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '04',
            'kode'        => '6.00.01.01.01.03.00.02.05',
            'nama'        => 'INSENTIF PIUTANG LAMA',
        ]);
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '05',
            'kode'        => '6.00.01.01.02.00.02.07',
            'nama'        => 'Tunjangan Natura',
        ]);
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '09',
            'kode'        => '1.00.01.01.01.12',
            'nama'        => 'Bank BMI 1530002427',
        ]);
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '14',
            'kode'        => '8.00.01.01.02',
            'nama'        => 'BY.MANAGEMENT PT.BERKAH PIKIRAN RAKYAT',
        ]);
        $this->assertDatabaseMissing('master_perkiraans', [
            'kode_bagian' => '14',
            'kode'        => '6.00.01.01.02',
        ]);
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '20',
            'kode'        => '6.00.01.01.01.05.00',
            'nama'        => 'Beban Karyawan',
        ]);
        $this->assertDatabaseHas('master_perkiraans', [
            'kode_bagian' => '20',
            'kode'        => '6.00.01.01.01.05.01.02.05',
            'nama'        => 'Bantuan Mobilitas',
        ]);
        $this->assertDatabaseMissing('master_perkiraans', [
            'kode_bagian' => '20',
            'kode'        => '6.00.01.01.01.05',
        ]);

        // Duplicate code allowed across different divisions, blocked within the same division
        $this->actingAs($anggaran)->post(route('keuangan.anggaran.tabel.perkiraan.store'), [
            'kode'        => '6.00.01.99.99.01',
            'nama'        => 'Uji Lintas Bidang',
            'kode_bagian' => '02',
            'tipe'        => 'DEBIT',
        ])->assertRedirect(route('keuangan.anggaran.tabel.perkiraan'));

        $this->actingAs($anggaran)->post(route('keuangan.anggaran.tabel.perkiraan.store'), [
            'kode'        => '6.00.01.99.99.01',
            'nama'        => 'Uji Bidang Sama',
            'kode_bagian' => '02',
            'tipe'        => 'DEBIT',
        ])->assertSessionHasErrors('kode');
    }

    public function test_per_coa_plafon_enforces_limit_and_allows_re_submission_of_remaining_balance(): void
    {
        $sdm = User::factory()->create(['role' => 'umum_sdm', 'status' => 'active']);
        $anggaran = User::factory()->create(['role' => 'anggaran', 'status' => 'active']);
        $keuangan = User::factory()->create(['role' => 'keuangan', 'status' => 'active']);
        $periode = date('Y-m');
        $kodeGaji = '6.00.01.01.01.04.00.00';
        $kodeHonor = '6.00.01.01.01.04.00.01';

        // 1. Divisi Anggaran menetapkan plafon per perkiraan untuk 03 - Umum & SDM:
        //    Gaji = Rp 1.000.000, Honor = Rp 5.000.000 (total bidang Rp 6.000.000)
        $this->actingAs($anggaran)->post(route('keuangan.anggaran.entry.rab.batch'), [
            'periode'     => $periode,
            'kode_bagian' => '03',
            'items'       => [
                ['kode_perkiraan' => $kodeGaji,  'plafon_anggaran' => 1000000],
                ['kode_perkiraan' => $kodeHonor, 'plafon_anggaran' => 5000000],
            ],
        ])->assertRedirect();

        // 2. SDM mencoba mengajukan Rp 1.200.000 pada perkiraan Gaji (di bawah total bidang, tapi melebihi plafon perkiraan Rp 1.000.000) -> DITOLAK
        $this->actingAs($sdm)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-SDM-OVER-01',
            'divisi'            => '03',
            'kode_perkiraan'    => $kodeGaji,
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 1200000,
            'keterangan'        => 'Pengajuan gaji melebihi plafon perkiraan',
        ])->assertSessionHasErrors('nominal_diajukan');

        // 3. SDM mengajukan Rp 1.000.000 pada perkiraan Gaji -> DITERIMA, lalu Keuangan hanya menyetujui/merealisasikan Rp 500.000
        $this->actingAs($sdm)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-SDM-001',
            'divisi'            => '03',
            'kode_perkiraan'    => $kodeGaji,
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 1000000,
            'keterangan'        => 'Pengajuan gaji tahap 1',
        ])->assertRedirect(route('pengajuan-anggaran.index'));

        $pa1 = PengajuanAnggaran::where('no_pengajuan', 'ANG-SDM-001')->firstOrFail();
        $this->actingAs($keuangan)->post(route('keuangan.anggaran.approve', $pa1->id), [
            'nominal_disetujui' => 500000,
        ])->assertSessionHasNoErrors();

        // 4. Sisa plafon perkiraan Gaji otomatis menjadi Rp 500.000 (1.000.000 - 500.000)
        //    Coba ajukan lagi Rp 600.000 -> DITOLAK
        $this->actingAs($sdm)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-SDM-OVER-02',
            'divisi'            => '03',
            'kode_perkiraan'    => $kodeGaji,
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 600000,
            'keterangan'        => 'Pengajuan ulang gaji melebihi sisa plafon',
        ])->assertSessionHasErrors('nominal_diajukan');

        // 5. Ajukan lagi sebesar sisa plafon Rp 500.000 -> DITERIMA
        $this->actingAs($sdm)->post(route('pengajuan-anggaran.store'), [
            'no_pengajuan'      => 'ANG-SDM-002',
            'divisi'            => '03',
            'kode_perkiraan'    => $kodeGaji,
            'tanggal_pengajuan' => now()->toDateString(),
            'nominal_diajukan'  => 500000,
            'keterangan'        => 'Pengajuan sisa plafon gaji tahap 2',
        ])->assertRedirect(route('pengajuan-anggaran.index'));

        $this->assertDatabaseHas('pengajuan_anggaran', [
            'no_pengajuan'     => 'ANG-SDM-002',
            'nominal_diajukan' => 500000,
            'status'           => 'pending',
        ]);
    }
}
