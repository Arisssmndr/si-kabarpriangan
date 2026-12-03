<?php

namespace App\Services;

use App\Models\AccountingAccountMapping;
use App\Models\Agen;
use App\Models\AkunPerkiraan;
use App\Models\AsetTetap;
use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\Faktur;
use App\Models\LogHitungAkuntansi;
use App\Models\MemoUnlock;
use App\Models\PaketIklan;
use App\Models\PeriodeAkuntansi;
use App\Models\ShiftKasir;
use App\Models\SirkulasiFakturBulanan;
use App\Services\FakturSyncService;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\SistemConfig;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingService
{
    /**
     * Definisi default mapping akun COA 7-segmen standar perusahaan.
     */
    public function getDefaultAccountMappings(): array
    {
        return [
            'kas_operasional' => [
                'label'          => 'Kas Tunai Operasional / Kasir',
                'kategori_modul' => 'Kas & Bank',
                'kode_perkiraan' => '1.00.00.01.01',
                'nama_perkiraan' => 'KAS SK PRI',
                'keterangan'     => 'Penampung setoran tunai fisik kasir harian.',
            ],
            'bank_bca' => [
                'label'          => 'Bank BCA Giro Tasikmalaya',
                'kategori_modul' => 'Kas & Bank',
                'kode_perkiraan' => '1.00.01.01.01.05',
                'nama_perkiraan' => 'BANK BCA Cab Tasikmalaya',
                'keterangan'     => 'Rekening penerimaan transfer & giro BCA serta QRIS utama.',
            ],
            'bank_bjb' => [
                'label'          => 'Bank BJB Giro Tasik',
                'kategori_modul' => 'Kas & Bank',
                'kode_perkiraan' => '1.00.01.01.01.00',
                'nama_perkiraan' => 'BANK JABAR TSM A/C 6270-SETOR',
                'keterangan'     => 'Rekening penerimaan transfer Bank BJB.',
            ],
            'piutang_iklan' => [
                'label'          => 'Piutang Usaha Iklan Umum',
                'kategori_modul' => 'Piutang (AR)',
                'kode_perkiraan' => '1.00.04.01.01.01',
                'nama_perkiraan' => 'IKLAN SK.PRI',
                'keterangan'     => 'Sub-ledger piutang iklan Koran, Online, TV & Paket.',
            ],
            'piutang_sirkulasi' => [
                'label'          => 'Piutang Usaha Koran Sirkulasi',
                'kategori_modul' => 'Piutang (AR)',
                'kode_perkiraan' => '1.00.04.01.01.00',
                'nama_perkiraan' => 'SIRKULASI SK.PRI',
                'keterangan'     => 'Sub-ledger piutang agen & distribusi koran.',
            ],
            'piutang_pph23' => [
                'label'          => 'Piutang Pajak PPh Pasal 23',
                'kategori_modul' => 'Pajak & Piutang',
                'kode_perkiraan' => '1.00.06.01.01.00.00001',
                'nama_perkiraan' => 'Piutang Pajak PPh Pasal 23',
                'keterangan'     => 'Kredit bukti potong PPh 23 dari pemasang iklan instansi/PT.',
            ],
            'uang_muka_iklan' => [
                'label'          => 'Uang Muka / Pendapatan Diterima Di Muka',
                'kategori_modul' => 'Kewajiban & Pajak',
                'kode_perkiraan' => '2.00.01.01.01.01',
                'nama_perkiraan' => 'HUTANG IKLAN',
                'keterangan'     => 'DP atau bayar di muka iklan sebelum tanggal terbit (PSAK 72).',
            ],
            'ppn_keluaran' => [
                'label'          => 'Utang Pajak PPN Keluaran',
                'kategori_modul' => 'Kewajiban & Pajak',
                'kode_perkiraan' => '2.00.03.01.01.00.01',
                'nama_perkiraan' => 'Hutang PPn Iklan SK PRI',
                'keterangan'     => 'PPN yang dipungut atas faktur penjualan iklan.',
            ],
            'utang_pph23' => [
                'label'          => 'Utang Pajak PPh Pasal 23',
                'kategori_modul' => 'Kewajiban & Pajak',
                'kode_perkiraan' => '2.00.03.01.01.01',
                'nama_perkiraan' => 'Hutang PPh',
                'keterangan'     => 'Potongan PPh 23 atas tagihan jasa vendor/percetakan.',
            ],
            'utang_usaha_ap' => [
                'label'          => 'Utang Usaha Vendor / Supplier (AP)',
                'kategori_modul' => 'Utang Usaha (AP)',
                'kode_perkiraan' => '2.00.00.01.01',
                'nama_perkiraan' => 'HUTANG USAHA SK PRI',
                'keterangan'     => 'Utang usaha tagihan supplier kertas, tinta, percetakan & jasa.',
            ],
            'modal_disetor' => [
                'label'          => 'Modal Disetor Pemegang Saham',
                'kategori_modul' => 'Ekuitas',
                'kode_perkiraan' => '3.00.01.01.01.00.00001',
                'nama_perkiraan' => 'Modal Disetor PT Berkah Pikiran Rakyat',
                'keterangan'     => 'Akun modal dasar & disetor perusahaan.',
            ],
            'laba_ditahan' => [
                'label'          => 'Laba Ditahan',
                'kategori_modul' => 'Ekuitas',
                'kode_perkiraan' => '3.00.02.01.01.00.00001',
                'nama_perkiraan' => 'Laba Ditahan',
                'keterangan'     => 'Akumulasi laba ditahan lintas periode tutup buku.',
            ],
            'laba_tahun_berjalan' => [
                'label'          => 'Laba Tahun Berjalan (Closing)',
                'kategori_modul' => 'Ekuitas',
                'kode_perkiraan' => '3.00.03.01.01.00.00001',
                'nama_perkiraan' => 'Laba Tahun Berjalan',
                'keterangan'     => 'Penampung jurnal penutup Laba Rugi akhir periode.',
            ],
            'pendapatan_koran' => [
                'label'          => 'Pendapatan Iklan Koran',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.01.01.01.00.00001',
                'nama_perkiraan' => 'Pendapatan Iklan Kolom Koran',
                'keterangan'     => 'Pengakuan omset DPP iklan cetak koran.',
            ],
            'pendapatan_online' => [
                'label'          => 'Pendapatan Iklan Media Online',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.02.01.01.00.00001',
                'nama_perkiraan' => 'Pendapatan Iklan Media Online',
                'keterangan'     => 'Pengakuan omset DPP iklan web/portal online.',
            ],
            'pendapatan_tv' => [
                'label'          => 'Pendapatan Iklan Priangan TV',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.03.01.01.00.00001',
                'nama_perkiraan' => 'Pendapatan Iklan Priangan TV',
                'keterangan'     => 'Pengakuan omset DPP iklan siaran/konten TV.',
            ],
            'pendapatan_sirkulasi' => [
                'label'          => 'Pendapatan Sirkulasi Koran Cetak',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.04.01.01.00.00001',
                'nama_perkiraan' => 'Pendapatan Sirkulasi Koran Cetak',
                'keterangan'     => 'Pengakuan penjualan koran ke agen & pelanggan.',
            ],
            'retur_iklan' => [
                'label'          => 'Koreksi & Diskon Penjualan Iklan (CN-IKL)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.05.01.01.00.00001',
                'nama_perkiraan' => 'Koreksi & Diskon Penjualan Iklan (CN-IKL)',
                'keterangan'     => 'Akun kontra pendapatan nota kredit koreksi iklan.',
            ],
            'retur_sirkulasi' => [
                'label'          => 'Retur & Koreksi Sirkulasi Koran (CN-SIR / BAPR)',
                'kategori_modul' => 'Pendapatan',
                'kode_perkiraan' => '4.00.05.01.02.00.00001',
                'nama_perkiraan' => 'Retur & Koreksi Sirkulasi Koran (CN-SIR)',
                'keterangan'     => 'Akun kontra pendapatan retur fisik BAPR & nota kredit agen.',
            ],
            'aset_tetap_default' => [
                'label'          => 'Aset Tetap Mesin, Bangunan & Peralatan',
                'kategori_modul' => 'Aset & Penyusutan',
                'kode_perkiraan' => '1.00.10.01.01.00.00001',
                'nama_perkiraan' => 'Aset Tetap Mesin Cetak & Komputer',
                'keterangan'     => 'Akun perolehan aset tetap perusahaan.',
            ],
            'akumulasi_penyusutan' => [
                'label'          => 'Akumulasi Penyusutan Aktiva Tetap',
                'kategori_modul' => 'Aset & Penyusutan',
                'kode_perkiraan' => '1.00.11.01.01.00.00001',
                'nama_perkiraan' => 'Akumulasi Penyusutan Aktiva Tetap',
                'keterangan'     => 'Kontra-aset akumulasi depresiasi bulanan.',
            ],
            'beban_penyusutan' => [
                'label'          => 'Beban Penyusutan Aset Tetap',
                'kategori_modul' => 'Aset & Penyusutan',
                'kode_perkiraan' => '6.00.22.01.01.00.00001',
                'nama_perkiraan' => 'Beban Penyusutan Aset Tetap',
                'keterangan'     => 'Beban depresiasi bulanan aset tetap ke GL.',
            ],
            'beban_admin_bank' => [
                'label'          => 'Beban Administrasi & Biaya Bank',
                'kategori_modul' => 'Rekonsiliasi Bank',
                'kode_perkiraan' => '6.00.01.01.01.02.02.05',
                'nama_perkiraan' => 'BY.ADM.BANK',
                'keterangan'     => 'Penyesuaian biaya admin rekening koran bank.',
            ],
            'pendapatan_bunga_bank' => [
                'label'          => 'Pendapatan Jasa Giro / Bunga Bank',
                'kategori_modul' => 'Rekonsiliasi Bank',
                'kode_perkiraan' => '7.00.01.01.01',
                'nama_perkiraan' => 'JASA GIRO / TABUNGAN',
                'keterangan'     => 'Penyesuaian jasa giro / bunga rekening koran bank.',
            ],
        ];
    }

    /**
     * Seed tabel mapping COA secara otomatis bila masih kosong.
     */
    public function ensureAccountMappingsSeeded(): void
    {
        if (!Schema::hasTable('accounting_account_mappings')) {
            return;
        }

        if (AccountingAccountMapping::count() > 0) {
            return;
        }

        foreach ($this->getDefaultAccountMappings() as $key => $cfg) {
            $akun = AkunPerkiraan::where('kode_perkiraan', $cfg['kode_perkiraan'])->first();
            AccountingAccountMapping::firstOrCreate(
                ['mapping_key' => $key],
                [
                    'label'          => $cfg['label'],
                    'kategori_modul' => $cfg['kategori_modul'],
                    'kode_perkiraan' => $cfg['kode_perkiraan'],
                    'nama_perkiraan' => $akun ? $akun->nama_perkiraan : $cfg['nama_perkiraan'],
                    'keterangan'     => $cfg['keterangan'],
                ]
            );
        }
    }

    /**
     * Ambil pasangan kode & nama COA berdasarkan kunci mapping dinamis.
     */
    public function getMappedAccount(string $key): array
    {
        $defaults = $this->getDefaultAccountMappings();
        $fallback = $defaults[$key] ?? [
            'kode_perkiraan' => '1.00.00.01.01.00.00001',
            'nama_perkiraan' => 'Kas Operasional / Kasir',
        ];

        if (!Schema::hasTable('accounting_account_mappings')) {
            return [
                'kode' => $fallback['kode_perkiraan'],
                'nama' => $fallback['nama_perkiraan'],
            ];
        }

        $this->ensureAccountMappingsSeeded();
        $row = AccountingAccountMapping::where('mapping_key', $key)->first();
        if (!$row) {
            return [
                'kode' => $fallback['kode_perkiraan'],
                'nama' => $fallback['nama_perkiraan'],
            ];
        }

        return [
            'kode' => $row->kode_perkiraan,
            'nama' => $row->nama_perkiraan,
        ];
    }

    /**
     * Gateway terpusat pembuatan Jurnal Umum dengan Imbalance Guard & Period Lock Check.
     *
     * @param  array<string, mixed>  $header
     * @param  array<int, array<string, mixed>>  $lines
     */
    public function postJurnalUmum(array $header, array $lines, bool $skipPeriodCheck = false): JurnalUmum
    {
        $tanggal = $header['tanggal'] ?? Carbon::today()->toDateString();
        $periodeKey = Carbon::parse($tanggal)->format('Y-m');

        if (!$skipPeriodCheck && PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            throw new \RuntimeException("Periode {$periodeKey} sudah terkunci. Posting jurnal ditolak.");
        }

        if (empty($lines)) {
            throw new \RuntimeException('Jurnal harus memiliki minimal 1 baris detail.');
        }

        $totalDebet = 0.0;
        $totalKredit = 0.0;
        foreach ($lines as $line) {
            $totalDebet += (float) ($line['debet'] ?? 0);
            $totalKredit += (float) ($line['kredit'] ?? 0);
        }

        if ($totalDebet <= 0 || abs($totalDebet - $totalKredit) >= 0.01) {
            throw new \RuntimeException(
                'Jurnal tidak seimbang (Debet: ' . number_format($totalDebet, 2, '.', '') . ', Kredit: ' . number_format($totalKredit, 2, '.', '') . ').'
            );
        }

        return DB::transaction(function () use ($header, $lines, $tanggal, $totalDebet, $totalKredit) {
            $noJurnal = $header['no_jurnal'] ?? JurnalUmum::generateNomorJurnal($tanggal);
            $status = $header['status'] ?? 'posted';
            $isPosted = $status === 'posted';

            $jurnal = JurnalUmum::create([
                'no_jurnal'    => $noJurnal,
                'tanggal'      => $tanggal,
                'tipe'         => $header['tipe'] ?? 'auto',
                'sumber'       => $header['sumber'] ?? 'manual',
                'referensi'    => $header['referensi'] ?? null,
                'keterangan'   => $header['keterangan'] ?? '-',
                'total_debet'  => $totalDebet,
                'total_kredit' => $totalKredit,
                'is_balanced'  => true,
                'status'       => $status,
                'user_id'      => $header['user_id'] ?? (auth()->id() ?? 1),
                'approved_by'  => $header['approved_by'] ?? ($isPosted ? (auth()->id() ?? 1) : null),
                'approved_at'  => $header['approved_at'] ?? ($isPosted ? now() : null),
            ]);

            $urutan = 1;
            foreach ($lines as $line) {
                $kode = (string) $line['kode_perkiraan'];
                $akunId = $line['akun_perkiraan_id'] ?? null;
                $kodeBidang = $line['kode_bidang'] ?? null;

                if (!$akunId || !$kodeBidang) {
                    $akunQuery = AkunPerkiraan::where('kode_perkiraan', $kode);
                    if ($kodeBidang) {
                        $akunQuery->where('kode_bidang', $kodeBidang);
                    }
                    $akunModel = $akunQuery->first();
                    $akunId = $akunId ?? $akunModel?->id;
                    $kodeBidang = $kodeBidang ?? $akunModel?->kode_bidang;
                }

                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunId,
                    'kode_bidang'       => $kodeBidang,
                    'kode_perkiraan'    => $kode,
                    'nama_perkiraan'    => $line['nama_perkiraan'] ?? 'Akun Perkiraan',
                    'debet'             => (float) ($line['debet'] ?? 0),
                    'kredit'            => (float) ($line['kredit'] ?? 0),
                    'keterangan_baris'  => $line['keterangan_baris'] ?? null,
                    'urutan'            => $line['urutan'] ?? $urutan++,
                ]);
            }

            return $jurnal;
        });
    }

    /**
     * Tentukan akun Kas / Bank (Tunai Kasir, Bank BCA, atau Bank BJB) secara otomatis dari data KasMasuk.
     */
    public function resolveCashOrBankAccount(KasMasuk $km): array
    {
        $metode = strtolower((string) ($km->metode_bayar ?? 'tunai'));
        $bank = strtolower((string) ($km->bank_tujuan ?? ''));

        if (str_contains($bank, 'bjb')) {
            return $this->getMappedAccount('bank_bjb');
        }

        if (str_contains($bank, 'bca')) {
            return $this->getMappedAccount('bank_bca');
        }

        if (in_array($metode, ['transfer', 'qris', 'giro'], true) || (!empty($bank) && !str_contains($bank, 'kasir') && !str_contains($bank, 'tunai'))) {
            return $this->getMappedAccount('bank_bca');
        }

        return $this->getMappedAccount('kas_operasional');
    }

    /**
     * Buat Jurnal Pembalik (Reversal Journal) tanpa menghapus jurnal asli agar jejak audit tetap utuh (immutable ledger).
     */
    public function reverseJurnal(JurnalUmum $original, string $reason, ?string $tanggalReversal = null): ?JurnalUmum
    {
        if ($original->reversed_by_jurnal_id) {
            return JurnalUmum::find($original->reversed_by_jurnal_id);
        }

        $original->loadMissing('details');
        $tglRev = $tanggalReversal ?: Carbon::today()->toDateString();

        return DB::transaction(function () use ($original, $reason, $tglRev) {
            $noRev = JurnalUmum::generateNomorJurnal($tglRev);

            $rev = JurnalUmum::create([
                'no_jurnal'             => $noRev,
                'tanggal'               => $tglRev,
                'tipe'                  => 'pembalik',
                'sumber'                => $original->sumber,
                'referensi'             => 'REV-' . ($original->referensi ?: $original->no_jurnal),
                'keterangan'            => "Pembalik ({$original->no_jurnal}): {$reason}",
                'total_debet'           => $original->total_kredit,
                'total_kredit'          => $original->total_debet,
                'is_balanced'           => true,
                'status'                => 'posted',
                'user_id'               => auth()->id() ?? 1,
                'reversal_of_jurnal_id' => $original->id,
                'approved_by'           => auth()->id() ?? 1,
                'approved_at'           => now(),
                'approval_notes'        => $reason,
            ]);

            $urutan = 1;
            foreach ($original->details as $det) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $rev->id,
                    'akun_perkiraan_id' => $det->akun_perkiraan_id,
                    'kode_perkiraan'    => $det->kode_perkiraan,
                    'nama_perkiraan'    => $det->nama_perkiraan,
                    'debet'             => $det->kredit,
                    'kredit'            => $det->debet,
                    'keterangan_baris'  => 'Pembalik: ' . ($det->keterangan_baris ?: $original->no_jurnal),
                    'urutan'            => $urutan++,
                ]);
            }

            $original->update([
                'reversed_by_jurnal_id' => $rev->id,
            ]);

            return $rev;
        });
    }

    /**
     * Ambil tarif & komposisi Sirkulasi dari SistemConfig (selaras SirkulasiDataService).
     */
    public function getSirkulasiPricing(): array
    {
        $hasConfig = Schema::hasTable('sistem_configs');
        $getCfg = fn (string $key, mixed $default) => $hasConfig ? SistemConfig::get($key, $default) : $default;

        $rasioL = (float) $getCfg('sirkulasi_rasio_langganan', 60);
        $rasioK = (float) $getCfg('sirkulasi_rasio_konsinyasi', 35);
        $rasioG = (float) $getCfg('sirkulasi_rasio_gratis', 5);
        $sumR = max(1, $rasioL + $rasioK + $rasioG);

        return [
            'harga_agen_besar' => max(0, (int) $getCfg('sirkulasi_harga_agen_besar', 2800)),
            'harga_eceran'     => max(0, (int) $getCfg('sirkulasi_harga_eceran', 3000)),
            'harga_langganan'  => max(0, (int) $getCfg('sirkulasi_harga_langganan', 3000)),
            'harga_cover_het'  => max(0, (int) $getCfg('sirkulasi_harga_cover_het', 3500)),
            'pct_langganan'    => $rasioL / $sumR,
            'pct_konsinyasi'   => $rasioK / $sumR,
            'pct_gratis'       => $rasioG / $sumR,
        ];
    }

    /**
     * Hitung omset harian satu agen dari jatah custom (Cache) atau komposisi default SistemConfig.
     */
    public function hitungNilaiJatahAgenHarian(Agen $agen, ?array $custom, array $pricing): array
    {
        $l = isset($custom['langganan']) ? (int) $custom['langganan'] : (int) ($agen->jatah_default * $pricing['pct_langganan']);
        $k = isset($custom['konsinyasi']) ? (int) $custom['konsinyasi'] : (int) ($agen->jatah_default * $pricing['pct_konsinyasi']);
        $g = isset($custom['gratis']) ? (int) $custom['gratis'] : (int) ($agen->jatah_default * $pricing['pct_gratis']);
        $p = isset($custom['pengenalan']) ? (int) $custom['pengenalan'] : 0;
        $i = isset($custom['insidentil']) ? (int) $custom['insidentil'] : 0;

        $isAgenBesar = (string) ($agen->kategori ?? '') === '11';
        $tarifJual = $isAgenBesar ? $pricing['harga_agen_besar'] : $pricing['harga_eceran'];
        $tarifLangganan = $pricing['harga_langganan'];

        $eksemplarBerbayar = $l + $k + $i;
        $totalEks = $l + $k + $g + $p + $i;
        $nominal = ($l * $tarifLangganan) + (($k + $i) * $tarifJual);

        return [
            'eks_total'    => $totalEks,
            'eks_berbayar' => $eksemplarBerbayar,
            'nominal'      => $nominal,
        ];
    }

    /**
     * Hitung rekap omset Sirkulasi dalam rentang tanggal (membaca jatah harian tersimpan atau proyeksi aktif).
     */
    public function hitungOmsetSirkulasiRange(string $startDate, string $endDate): array
    {
        $pricing = $this->getSirkulasiPricing();
        $daftarAgen = Agen::where('status', 'aktif')->orderBy('nama_agen')->get();
        $perAgen = [];
        foreach ($daftarAgen as $agen) {
            $perAgen[$agen->id] = ['eks_total' => 0, 'eks_berbayar' => 0, 'nominal' => 0.0];
        }

        $cursor = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $hari = 0;

        while ($cursor->lte($end)) {
            $tglStr = $cursor->toDateString();
            $savedMap = SirkulasiDataService::getJatahHarianMap($tglStr);
            foreach ($daftarAgen as $agen) {
                $calc = $this->hitungNilaiJatahAgenHarian($agen, $savedMap[$agen->id] ?? null, $pricing);
                $perAgen[$agen->id]['eks_total'] += $calc['eks_total'];
                $perAgen[$agen->id]['eks_berbayar'] += $calc['eks_berbayar'];
                $perAgen[$agen->id]['nominal'] += $calc['nominal'];
            }
            $hari++;
            $cursor->addDay();
        }

        return [
            'pricing'        => $pricing,
            'daftar_agen'    => $daftarAgen,
            'per_agen'       => $perAgen,
            'hari'           => $hari,
            'total_eks'      => array_sum(array_column($perAgen, 'eks_total')),
            'total_berbayar' => array_sum(array_column($perAgen, 'eks_berbayar')),
            'total_nominal'  => array_sum(array_column($perAgen, 'nominal')),
            'harga_rata'     => $pricing['harga_eceran'],
        ];
    }

    protected function getDefaultAsetSeeds(): array
    {
        return [
            [
                'kode'          => 'AST-001',
                'nama'          => 'Gedung Kantor Jl. Dr. Sukardjo',
                'kategori'      => 'Bangunan Permanen',
                'tgl_perolehan' => '2015-01-01',
                'harga_beli'    => 1200000000,
                'tarif_susut'   => 5.0,
                'susut_tahunan' => 60000000,
                'susut_bulanan' => 5000000,
            ],
            [
                'kode'          => 'AST-002',
                'nama'          => 'Mesin Cetak Web Offset Goss Community',
                'kategori'      => 'Mesin Produksi',
                'tgl_perolehan' => '2018-06-01',
                'harga_beli'    => 850000000,
                'tarif_susut'   => 12.5,
                'susut_tahunan' => 106250000,
                'susut_bulanan' => 8854167,
            ],
            [
                'kode'          => 'AST-003',
                'nama'          => 'Server & Perangkat Redaksi Komputer',
                'kategori'      => 'Peralatan Kantor',
                'tgl_perolehan' => '2023-01-15',
                'harga_beli'    => 180000000,
                'tarif_susut'   => 25.0,
                'susut_tahunan' => 45000000,
                'susut_bulanan' => 3750000,
            ],
            [
                'kode'          => 'AST-004',
                'nama'          => 'Armada Distribusi Sirkulasi (Mobil Box)',
                'kategori'      => 'Kendaraan',
                'tgl_perolehan' => '2022-04-10',
                'harga_beli'    => 240000000,
                'tarif_susut'   => 12.5,
                'susut_tahunan' => 30000000,
                'susut_bulanan' => 2500000,
            ],
        ];
    }

    /**
     * Pastikan tabel relasional aset_tetaps terisi dari data JSON lama atau default perusahaan.
     */
    public function ensureAsetTetapSeeded(): void
    {
        if (!Schema::hasTable('aset_tetaps') || AsetTetap::count() > 0) {
            return;
        }

        $seedSource = $this->getDefaultAsetSeeds();
        if (Schema::hasTable('sistem_configs')) {
            $raw = SistemConfig::get('accounting_aset_tetap_json');
            if ($raw) {
                $decoded = json_decode((string) $raw, true);
                if (is_array($decoded) && count($decoded) > 0) {
                    $seedSource = $decoded;
                }
            }
        }

        $defaultCoaAset = $this->getMappedAccount('aset_tetap_default')['kode'];

        foreach ($seedSource as $row) {
            AsetTetap::firstOrCreate(
                ['kode' => $row['kode']],
                [
                    'nama'                => $row['nama'] ?? 'Aset Tetap',
                    'kategori'            => $row['kategori'] ?? 'Peralatan Kantor',
                    'tgl_perolehan'       => $row['tgl_perolehan'] ?? Carbon::today()->toDateString(),
                    'harga_beli'          => (float) ($row['harga_beli'] ?? 0),
                    'tarif_susut'         => (float) ($row['tarif_susut'] ?? 10),
                    'susut_tahunan'       => (float) ($row['susut_tahunan'] ?? 0),
                    'susut_bulanan'       => (float) ($row['susut_bulanan'] ?? 0),
                    'kode_perkiraan_aset' => $row['kode_perkiraan_aset'] ?? $defaultCoaAset,
                    'status'              => $row['status'] ?? 'aktif',
                ]
            );
        }
    }

    /**
     * Ambil daftar Aset Tetap aktif dari tabel relasional `aset_tetaps` (atau fallback SistemConfig).
     */
    public function getDaftarAsetTetap(bool $includeDisposed = false): array
    {
        if (Schema::hasTable('aset_tetaps')) {
            $this->ensureAsetTetapSeeded();
            $query = AsetTetap::orderBy('kode');
            if (!$includeDisposed) {
                $query->where('status', 'aktif');
            }
            return $query->get()->map(fn (AsetTetap $a) => [
                'id'                  => $a->id,
                'kode'                => $a->kode,
                'nama'                => $a->nama,
                'kategori'            => $a->kategori,
                'tgl_perolehan'       => $a->tgl_perolehan?->format('Y-m-d'),
                'harga_beli'          => (float) $a->harga_beli,
                'tarif_susut'         => (float) $a->tarif_susut,
                'susut_tahunan'       => (float) $a->susut_tahunan,
                'susut_bulanan'       => (float) $a->susut_bulanan,
                'kode_perkiraan_aset' => $a->kode_perkiraan_aset,
                'status'              => $a->status,
                'tgl_disposal'        => $a->tgl_disposal?->format('Y-m-d'),
                'nilai_disposal'      => $a->nilai_disposal !== null ? (float) $a->nilai_disposal : null,
                'jurnal_perolehan_id' => $a->jurnal_perolehan_id,
                'jurnal_disposal_id'  => $a->jurnal_disposal_id,
            ])->values()->all();
        }

        $defaults = $this->getDefaultAsetSeeds();
        if (!Schema::hasTable('sistem_configs')) {
            return $defaults;
        }

        $raw = SistemConfig::get('accounting_aset_tetap_json');
        if ($raw === null || $raw === '') {
            SistemConfig::set('accounting_aset_tetap_json', json_encode($defaults), 'Daftar Register Aset Tetap Perusahaan');
            return $defaults;
        }

        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? array_values($decoded) : $defaults;
    }

    public function saveDaftarAsetTetap(array $assets): void
    {
        if (Schema::hasTable('sistem_configs')) {
            SistemConfig::set('accounting_aset_tetap_json', json_encode(array_values($assets)), 'Daftar Register Aset Tetap Perusahaan');
        }
    }

    /**
     * Hitung akumulasi penyusutan seluruh aset tetap aktif hingga akhir bulan periode.
     */
    public function hitungAkumulasiSusutHingga(array $assets, string $endDate): float
    {
        $end = Carbon::parse($endDate)->endOfMonth();
        $akumulasi = 0.0;

        foreach ($assets as $aset) {
            if (($aset['status'] ?? 'aktif') !== 'aktif') {
                continue;
            }
            $tgl = Carbon::parse($aset['tgl_perolehan'] ?? $endDate)->startOfMonth();
            if ($tgl->gt($end)) {
                continue;
            }
            $bulanBerjalan = max(0, ($end->year - $tgl->year) * 12 + ($end->month - $tgl->month) + 1);
            $harga = (float) ($aset['harga_beli'] ?? 0);
            $susutBulanan = (float) ($aset['susut_bulanan'] ?? 0);
            $akumulasi += min($harga, $bulanBerjalan * $susutBulanan);
        }

        return $akumulasi;
    }

    /**
     * Scope KasMasuk aktif (tidak void).
     */
    public function kasMasukAktif(): Builder
    {
        return KasMasuk::where(function ($q) {
            $q->where('status_void', false)->orWhereNull('status_void');
        });
    }

    /**
     * Scope KasKeluar aktif (tidak void) dan mengecualikan mutasi internal Setor Kas ke Bank (KO-09)
     * serta offset pajak instansi WAPU (is_tax_offset = true) agar tidak dihitung ganda sebagai beban operasional.
     */
    public function kasKeluarBebanAktif(): Builder
    {
        return KasKeluar::where(function ($q) {
            $q->where('status_void', false)->orWhereNull('status_void');
        })->where(function ($q) {
            $q->whereNull('kategori_beban')
              ->orWhere('kategori_beban', '!=', 'setor_bank');
        })->where(function ($q) {
            $q->whereNull('kode_perkiraan')
              ->orWhere('kode_perkiraan', '!=', '1.02.01.01.01');
        })->where(function ($q) {
            $q->where('is_tax_offset', false)
              ->orWhereNull('is_tax_offset');
        });
    }

    /**
     * Ringkasan transaksi operasional (Sub-Ledger) yang belum ditarik/diposting ke General Ledger (GL).
     */
    public function getUnpostedSubledgerSummary(?string $periode = null): array
    {
        $periodeKey = $periode ?: Carbon::now()->format('Y-m');

        $iklanUnpulled = TransaksiKoran::where('tanggal_muatkoran', 'like', "{$periodeKey}%")
            ->where('status_order', '!=', 'Batal')
            ->where(fn ($q) => $q->where('is_pulled_akuntansi', false)->orWhereNull('is_pulled_akuntansi'))
            ->count()
            + TransaksiOnline::where('tanggal_muatiklanonline', 'like', "{$periodeKey}%")
                ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
                ->where(fn ($q) => $q->where('is_pulled_akuntansi', false)->orWhereNull('is_pulled_akuntansi'))
                ->count()
            + TransaksiPriangan::where('tanggal_muatiklanpriangan', 'like', "{$periodeKey}%")
                ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
                ->where(fn ($q) => $q->where('is_pulled_akuntansi', false)->orWhereNull('is_pulled_akuntansi'))
                ->count();

        $kasMasukIklanUnpulled = $this->kasMasukAktif()
            ->where(fn ($q) => $q->where('kode_bagian', '01')->orWhere('tipe_transaksi', 'iklan'))
            ->where(fn ($q) => $q->where('tgl_transaksi', 'like', "{$periodeKey}%")->orWhere('tanggal_terima', 'like', "{$periodeKey}%"))
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->count();

        $kasMasukSirkulasiUnpulled = $this->kasMasukAktif()
            ->where(fn ($q) => $q->where('kode_bagian', '02')->orWhere('tipe_transaksi', 'sirkulasi'))
            ->where(fn ($q) => $q->where('tgl_transaksi', 'like', "{$periodeKey}%")->orWhere('tanggal_terima', 'like', "{$periodeKey}%"))
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->count();

        $bebanUnpulledQuery = $this->kasKeluarBebanAktif()
            ->where('tanggal_keluar', 'like', "{$periodeKey}%")
            ->where(fn ($q) => $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'));
        $bebanUnpulledCount = (clone $bebanUnpulledQuery)->count();
        $bebanUnpulledNominal = (float) (clone $bebanUnpulledQuery)->sum('nominal_keluar');

        $draftJurnalCount = JurnalUmum::where('tanggal', 'like', "{$periodeKey}%")
            ->where('status', 'draft')
            ->count();

        $totalPendingItems = $iklanUnpulled + $kasMasukIklanUnpulled + $kasMasukSirkulasiUnpulled + $bebanUnpulledCount + $draftJurnalCount;

        return [
            'periode'                     => $periodeKey,
            'iklan_unpulled'              => $iklanUnpulled,
            'kas_masuk_iklan_unpulled'    => $kasMasukIklanUnpulled,
            'kas_masuk_sirkulasi_unpulled'=> $kasMasukSirkulasiUnpulled,
            'beban_unpulled_count'        => $bebanUnpulledCount,
            'beban_unpulled_nominal'      => $bebanUnpulledNominal,
            'draft_jurnal_count'          => $draftJurnalCount,
            'total_pending_items'         => $totalPendingItems,
        ];
    }

    /**
     * Eksekusi penarikan omset penjualan iklan multi-kanal dan pembentukan Jurnal Umum GL.
     * Mendukung alur Hybrid Enterprise: dipicu tombol manual Akuntansi atau background scheduler.
     * Wajib mematuhi batas jam cut-off dinamis (SistemConfig::getJamCutoff()) yang fleksibel.
     *
     * @param string $tanggal Format YYYY-MM-DD
     * @param int|null $userId User ID operator (null = sistem otomatis)
     * @param bool $isAuto Eksekusi melalui background scheduler/cron
     * @param bool $force Bypass pengecekan batas jam cut-off jika diperlukan
     * @return array [success => bool, message => string, jurnal => ?JurnalUmum]
     */
    public function prosesHitungPenjualanIklan(string $tanggal, ?int $userId = null, bool $isAuto = false, bool $force = false): array
    {
        $periodeKey = Carbon::parse($tanggal)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Pembentukan jurnal penjualan ditolak.",
                'jurnal'  => null,
            ];
        }

        $todayStr = now('Asia/Jakarta')->toDateString();
        $currentTime = now('Asia/Jakarta')->format('H:i');
        $jamCutoff = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoff() : '14:00';

        // 1. Cek Batas Jam Cut-Off Dinamis (Jika tanggal hari ini dan belum force)
        if (!$force && $tanggal === $todayStr) {
            $isPastCutoff = SistemConfig::isPastCutoff();

            if (!$isPastCutoff) {
                return [
                    'success' => false,
                    'message' => "Penjualan tanggal hari ini ({$tanggal}) belum melewati jam cut-off dinamis ({$jamCutoff} WIB, waktu server saat ini: {$currentTime} WIB). Penarikan omset iklan hanya dapat dilakukan setelah batas cut-off tercapai atau tanggal berganti.",
                    'jurnal'  => null,
                ];
            }
        }

        // 2. Cek apakah ada Memo Unlock yang sedang OPEN (Jika ada, tunda auto-pull)
        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $tanggal)
                ->where('status', 'OPEN')
                ->where(function ($q) {
                    $q->where('tujuan_divisi', 'iklan')
                      ->orWhere('tujuan_divisi', 'Divisi Akuntansi')
                      ->orWhere(function ($sub) {
                          $sub->where('nomor_memo', 'like', 'MEMO/%')
                              ->where('nomor_memo', 'not like', 'MEMO/SRK/%')
                              ->where('nomor_memo', 'not like', 'MEMO/KSR/%');
                      });
                })
                ->exists();

            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Edisi {$tanggal} sedang dalam status Memo Buka Data (OPEN) yang disetujui. Penarikan omset ditunda hingga proses revisi iklan selesai.",
                    'jurnal'  => null,
                ];
            }
        }

        // 3. Cek apakah sudah pernah dihitung sebelumnya
        if (LogHitungAkuntansi::sudahDihitung('penjualan_iklan', $tanggal)) {
            return [
                'success' => false,
                'message' => "Penjualan iklan tanggal {$tanggal} sudah pernah dihitung dan dibukukan ke GL.",
                'jurnal'  => null,
            ];
        }

        // 4. Agregasi Transaksi Multi-Kanal (Koran, Online, Priangan TV)
        $daftarKoran = TransaksiKoran::whereDate('tanggal_muatkoran', $tanggal)
            ->where('status_order', '!=', 'Batal')
            ->get();

        $daftarOnline = TransaksiOnline::where(function ($q) use ($tanggal) {
                $q->whereDate('tanggal_muatiklanonline', $tanggal)
                  ->orWhere(function ($sub) use ($tanggal) {
                      $sub->whereNull('tanggal_muatiklanonline')
                          ->whereDate('tanggal_transaksionline', $tanggal);
                  });
            })
            ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
            ->get();

        $daftarTv = TransaksiPriangan::where(function ($q) use ($tanggal) {
                $q->whereDate('tanggal_muatiklanpriangan', $tanggal)
                  ->orWhere(function ($sub) use ($tanggal) {
                      $sub->whereNull('tanggal_muatiklanpriangan')
                          ->whereDate('tanggal_transaksipriangan', $tanggal);
                  });
            })
            ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
            ->get();

        $tagihanKoran = (float) $daftarKoran->sum('totaltagihan_transaksikoran');
        $ppnKoran = (float) $daftarKoran->sum('ppn_transaksikoran');
        $dppKoran = max(0, $tagihanKoran - $ppnKoran);

        $tagihanOnline = (float) $daftarOnline->sum('totaltagihan_transaksionline');
        $ppnOnline = (float) $daftarOnline->sum('ppn_transaksionline');
        $dppOnline = max(0, $tagihanOnline - $ppnOnline);

        $tagihanTv = (float) $daftarTv->sum('totaltagihan_transaksipriangan');
        $ppnTv = (float) $daftarTv->sum('ppn_transaksipriangan');
        $dppTv = max(0, $tagihanTv - $ppnTv);

        $totalNominal = $tagihanKoran + $tagihanOnline + $tagihanTv;
        $totalPpn = $ppnKoran + $ppnOnline + $ppnTv;
        $totalFaktur = $daftarKoran->count() + $daftarOnline->count() + $daftarTv->count();

        if ($totalNominal <= 0) {
            return [
                'success' => false,
                'message' => "Tidak ada transaksi muat iklan pada tanggal {$tanggal} untuk dihitung.",
                'jurnal'  => null,
            ];
        }

        $operatorId = $userId ?? (auth()->id() ?? 1);
        $operatorName = $isAuto ? "Sistem Otomatis (Cut-Off {$jamCutoff} WIB)" : "Staf Akuntansi";

        $akunUangMukaIklan = $this->getMappedAccount('uang_muka_iklan');
        $allFakturNos = array_values(array_filter(array_unique(array_merge(
            $daftarKoran->pluck('nofakturkoran')->all(),
            $daftarOnline->pluck('nofakturonline')->all(),
            $daftarTv->pluck('nofakturpriangan')->all()
        ))));

        $nominalUangMuka = 0.0;
        if (!empty($allFakturNos)) {
            $nominalUangMuka = (float) $this->kasMasukAktif()
                ->whereIn('no_faktur_ref', $allFakturNos)
                ->where('is_pulled_accounting', true)
                ->where('kode_perkiraan', $akunUangMukaIklan['kode'])
                ->sum('jumlah_dibayar');
            $nominalUangMuka = min($totalNominal, max(0.0, $nominalUangMuka));
        }
        $nominalPiutang = max(0.0, $totalNominal - $nominalUangMuka);

        $jurnalResult = DB::transaction(function () use (
            $tanggal, $totalFaktur, $totalNominal, $totalPpn, $dppKoran, $dppOnline, $dppTv,
            $tagihanKoran, $tagihanOnline, $tagihanTv, $daftarKoran, $daftarOnline, $daftarTv,
            $operatorId, $operatorName, $nominalUangMuka, $nominalPiutang, $akunUangMukaIklan
        ) {
            $noJurnal = JurnalUmum::generateNomorJurnal($tanggal);

            LogHitungAkuntansi::create([
                'jenis'             => 'penjualan_iklan',
                'tanggal_transaksi' => $tanggal,
                'total_faktur'      => $totalFaktur,
                'total_nominal'     => $totalNominal,
                'status'            => 'sukses',
                'nomor_jurnal'      => $noJurnal,
                'user_id'           => $operatorId,
                'catatan'           => "Penarikan penjualan iklan harian {$totalFaktur} order oleh {$operatorName} (Koran: Rp " . number_format($tagihanKoran, 0, ',', '.') . ", Online: Rp " . number_format($tagihanOnline, 0, ',', '.') . ", TV: Rp " . number_format($tagihanTv, 0, ',', '.') . ").",
            ]);

            $jurnal = JurnalUmum::create([
                'no_jurnal'    => $noJurnal,
                'tanggal'      => $tanggal,
                'tipe'         => 'auto',
                'sumber'       => 'iklan',
                'referensi'    => "MUAT/{$tanggal}",
                'keterangan'   => "Penjualan Iklan Multi-Kanal Tanggal {$tanggal} ({$operatorName})",
                'total_debet'  => $totalNominal,
                'total_kredit' => $totalNominal,
                'is_balanced'  => true,
                'status'       => 'posted',
                'user_id'      => $operatorId,
            ]);

            $urutan = 1;
            $akunPiutangIklan = $this->getMappedAccount('piutang_iklan');
            $akunPpnKeluaran = $this->getMappedAccount('ppn_keluaran');
            $akunPendapatanKoran = $this->getMappedAccount('pendapatan_koran');
            $akunPendapatanOnline = $this->getMappedAccount('pendapatan_online');
            $akunPendapatanTv = $this->getMappedAccount('pendapatan_tv');

            if ($nominalPiutang > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunPiutangIklan['kode'],
                    'nama_perkiraan' => $akunPiutangIklan['nama'],
                    'debet'          => $nominalPiutang,
                    'kredit'         => 0,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($nominalUangMuka > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunUangMukaIklan['kode'],
                    'nama_perkiraan' => $akunUangMukaIklan['nama'],
                    'debet'          => $nominalUangMuka,
                    'kredit'         => 0,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($totalPpn > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunPpnKeluaran['kode'],
                    'nama_perkiraan' => $akunPpnKeluaran['nama'],
                    'debet'          => 0,
                    'kredit'         => $totalPpn,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($dppKoran > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunPendapatanKoran['kode'],
                    'nama_perkiraan' => $akunPendapatanKoran['nama'],
                    'debet'          => 0,
                    'kredit'         => $dppKoran,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($dppOnline > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunPendapatanOnline['kode'],
                    'nama_perkiraan' => $akunPendapatanOnline['nama'],
                    'debet'          => 0,
                    'kredit'         => $dppOnline,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($dppTv > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunPendapatanTv['kode'],
                    'nama_perkiraan' => $akunPendapatanTv['nama'],
                    'debet'          => 0,
                    'kredit'         => $dppTv,
                    'urutan'         => $urutan++,
                ]);
            }

            TransaksiKoran::whereDate('tanggal_muatkoran', $tanggal)
                ->where('status_order', '!=', 'Batal')
                ->update(['is_pulled_akuntansi' => true, 'pulled_at' => Carbon::now()]);

            foreach ($daftarKoran as $tk) {
                if (empty($tk->paket_id)) {
                    FakturSyncService::syncFromTransaksi($tk, 'koran', true);
                }
            }
            foreach ($daftarOnline as $to) {
                if (empty($to->paket_id)) {
                    FakturSyncService::syncFromTransaksi($to, 'online', true);
                }
            }
            foreach ($daftarTv as $tt) {
                if (empty($tt->paket_id)) {
                    FakturSyncService::syncFromTransaksi($tt, 'tv', true);
                }
            }

            // Sinkronkan induk PaketIklan (hindari double-sync faktur anak + induk)
            $paketIds = collect()
                ->merge($daftarKoran->pluck('paket_id'))
                ->merge($daftarOnline->pluck('paket_id'))
                ->merge($daftarTv->pluck('paket_id'))
                ->filter()
                ->unique()
                ->values();
            if ($paketIds->isNotEmpty()) {
                $pakets = PaketIklan::whereIn('id', $paketIds)->get();
                foreach ($pakets as $paket) {
                    FakturSyncService::syncFromPaketIklan($paket, true);
                }
            }

            TransaksiOnline::where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_muatiklanonline', $tanggal)
                      ->orWhere(function ($sub) use ($tanggal) {
                          $sub->whereNull('tanggal_muatiklanonline')
                              ->whereDate('tanggal_transaksionline', $tanggal);
                      });
                })
                ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
                ->update(['is_pulled_akuntansi' => true, 'pulled_at' => Carbon::now()]);

            TransaksiPriangan::where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_muatiklanpriangan', $tanggal)
                      ->orWhere(function ($sub) use ($tanggal) {
                          $sub->whereNull('tanggal_muatiklanpriangan')
                              ->whereDate('tanggal_transaksipriangan', $tanggal);
                      });
                })
                ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
                ->update(['is_pulled_akuntansi' => true, 'pulled_at' => Carbon::now()]);

            PaketIklan::whereDate('tanggal_transaksi', $tanggal)
                ->update(['is_pulled_akuntansi' => true, 'pulled_at' => Carbon::now()]);

            AuditLogAkuntansi::catat(
                'HITUNG_PENJUALAN',
                'IKLAN',
                "Hitung penjualan iklan tanggal {$tanggal} sebesar Rp " . number_format($totalNominal, 0, ',', '.') . " (Jurnal: {$noJurnal}) oleh {$operatorName}"
            );

            return $jurnal;
        });

        return [
            'success' => true,
            'message' => "Hitung penjualan iklan tanggal {$tanggal} berhasil dibukukan ke General Ledger (No Jurnal: {$jurnalResult->no_jurnal}).",
            'jurnal'  => $jurnalResult,
        ];
    }

    /**
     * Dapatkan daftar tanggal target (YYYY-MM-DD) yang sedang dalam status Buka Data Accounting
     * (MemoUnlock OPEN yang disetujui, atau ShiftKasir yang sedang dibuka kembali).
     */
    public function getOpenBukaDataDates(): array
    {
        $dates = [];

        if (Schema::hasTable('memo_unlocks')) {
            $memoDates = MemoUnlock::where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->whereNotNull('tanggal_target')
                ->pluck('tanggal_target')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->all();
            $dates = array_merge($dates, $memoDates);
        }

        if (Schema::hasTable('shift_kasirs')) {
            $reopenShifts = ShiftKasir::whereIn('status', ['open', 'aktif'])
                ->where('reopen_status', 'approved')
                ->get(['tanggal_shift', 'tgl_shift']);
            foreach ($reopenShifts as $sh) {
                $raw = $sh->tanggal_shift ?: $sh->tgl_shift;
                if ($raw) {
                    $dates[] = Carbon::parse($raw)->toDateString();
                }
            }
        }

        return array_values(array_unique($dates));
    }

    /**
     * Sinkronisasi ulang status & nominal Faktur berdasarkan data terbaru sumber transaksi atau KasMasuk.
     */
    public function syncFakturFromLatestSource(string $noFaktur, bool $markPulled = true): void
    {
        if (empty($noFaktur)) {
            return;
        }

        $koran = TransaksiKoran::where('nofakturkoran', $noFaktur)->first();
        if ($koran) {
            FakturSyncService::syncFromTransaksi($koran, 'koran', $markPulled);
            return;
        }

        $online = TransaksiOnline::where('nofakturonline', $noFaktur)->first();
        if ($online) {
            FakturSyncService::syncFromTransaksi($online, 'online', $markPulled);
            return;
        }

        $tv = TransaksiPriangan::where('nofakturpriangan', $noFaktur)->first();
        if ($tv) {
            FakturSyncService::syncFromTransaksi($tv, 'tv', $markPulled);
            return;
        }

        $faktur = Faktur::where('no_faktur', $noFaktur)->first();
        if ($faktur) {
            $fBulanan = SirkulasiFakturBulanan::where('no_faktur', $noFaktur)->first();
            if ($fBulanan) {
                $faktur->update([
                    'total_tagihan'       => (float) $fBulanan->total_tagihan_bersih,
                    'total_terbayar'      => (float) $fBulanan->total_terbayar,
                    'sisa_piutang'        => (float) $fBulanan->sisa_piutang,
                    'status'              => (float) $fBulanan->sisa_piutang <= 0 ? 'lunas' : ((float) $fBulanan->total_terbayar > 0 ? 'cicilan' : 'belum_bayar'),
                    'status_bayar'        => (float) $fBulanan->sisa_piutang <= 0 ? 'lunas' : 'sebagian',
                    'is_pulled_akuntansi' => $markPulled,
                    'pulled_at'           => $markPulled ? Carbon::now() : null,
                ]);
            } else {
                $faktur->update([
                    'is_pulled_akuntansi' => $markPulled,
                    'pulled_at'           => $markPulled ? Carbon::now() : null,
                ]);
            }
        }
    }

    /**
     * Buka kunci & reverse jurnal penjualan iklan yang sebelumnya sudah ditarik pada tanggal tertentu.
     */
    public function unpullPenjualanIklanByDate(string $tanggal, string $reason = ''): void
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $ket = $reason !== '' ? $reason : "Buka data penjualan iklan tanggal {$cleanDate}";

        DB::transaction(function () use ($cleanDate, $ket) {
            $jurnals = JurnalUmum::where('sumber', 'iklan')
                ->where('referensi', "MUAT/{$cleanDate}")
                ->whereNull('reversed_by_jurnal_id')
                ->get();

            foreach ($jurnals as $j) {
                $this->reverseJurnal($j, $ket, $cleanDate);
            }

            $fakturNos = [];
            $korans = TransaksiKoran::whereDate('tanggal_muatkoran', $cleanDate)->get();
            foreach ($korans as $k) {
                if (!empty($k->nofakturkoran)) {
                    $fakturNos[] = $k->nofakturkoran;
                }
            }
            TransaksiKoran::whereDate('tanggal_muatkoran', $cleanDate)
                ->update(['is_pulled_akuntansi' => false, 'pulled_at' => null]);

            $onlines = TransaksiOnline::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_muatiklanonline', $cleanDate)
                  ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanonline')->whereDate('tanggal_transaksionline', $cleanDate));
            })->get();
            foreach ($onlines as $o) {
                if (!empty($o->nofakturonline)) {
                    $fakturNos[] = $o->nofakturonline;
                }
            }
            TransaksiOnline::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_muatiklanonline', $cleanDate)
                  ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanonline')->whereDate('tanggal_transaksionline', $cleanDate));
            })->update(['is_pulled_akuntansi' => false, 'pulled_at' => null]);

            $tvs = TransaksiPriangan::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_muatiklanpriangan', $cleanDate)
                  ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanpriangan')->whereDate('tanggal_transaksipriangan', $cleanDate));
            })->get();
            foreach ($tvs as $t) {
                if (!empty($t->nofakturpriangan)) {
                    $fakturNos[] = $t->nofakturpriangan;
                }
            }
            TransaksiPriangan::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_muatiklanpriangan', $cleanDate)
                  ->orWhere(fn ($sub) => $sub->whereNull('tanggal_muatiklanpriangan')->whereDate('tanggal_transaksipriangan', $cleanDate));
            })->update(['is_pulled_akuntansi' => false, 'pulled_at' => null]);

            PaketIklan::whereDate('tanggal_transaksi', $cleanDate)
                ->update(['is_pulled_akuntansi' => false, 'pulled_at' => null]);

            if (!empty($fakturNos)) {
                Faktur::whereIn('no_faktur', array_values(array_unique($fakturNos)))->update([
                    'is_pulled_akuntansi' => false,
                    'pulled_at'           => null,
                ]);
            }

            LogHitungAkuntansi::where('jenis', 'penjualan_iklan')
                ->whereDate('tanggal_transaksi', $cleanDate)
                ->where('status', 'sukses')
                ->update(['status' => 'batal_dibuka']);
        });
    }

    /**
     * Unpull & reverse jurnal pembayaran kasir pada tanggal tertentu (iklan, sirkulasi, atau keduanya)
     * agar data kasir dapat direvisi, disembunyikan sementara dari modul Faktur, lalu ditarik ulang pasca Tutup Kas.
     */
    public function unpullPembayaranByDate(string $tanggal, ?string $jenis = null, string $reason = ''): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $ket = $reason !== '' ? $reason : "Buka kunci pembayaran kasir tanggal {$cleanDate}";
        $reversedCount = 0;

        DB::transaction(function () use ($cleanDate, $jenis, $ket, &$reversedCount) {
            if ($jenis === null || $jenis === 'iklan') {
                $jurnalsIklan = JurnalUmum::where('sumber', 'kasir')
                    ->where('referensi', "KAS-IKL/{$cleanDate}")
                    ->whereNull('reversed_by_jurnal_id')
                    ->get();

                foreach ($jurnalsIklan as $j) {
                    $this->reverseJurnal($j, $ket, $cleanDate);
                    $reversedCount++;
                }

                $kasIklan = $this->kasMasukAktif()
                    ->with('transaksiKoran')
                    ->where(function ($q) {
                        $q->where('kode_bagian', '01')
                          ->orWhere('tipe_transaksi', 'iklan');
                    })
                    ->where(function ($q) use ($cleanDate) {
                        $q->whereDate('tgl_transaksi', $cleanDate)
                          ->orWhereDate('tanggal_terima', $cleanDate);
                    })
                    ->get();

                $fakturNos = [];
                foreach ($kasIklan as $km) {
                    $km->update([
                        'is_pulled_accounting'  => false,
                        'status_tarik_akunting' => false,
                    ]);
                    $ref = $km->no_faktur_ref ?: $km->transaksiKoran?->nofakturkoran;
                    if (!empty($ref)) {
                        $fakturNos[] = $ref;
                    }
                }

                if (!empty($fakturNos)) {
                    Faktur::whereIn('no_faktur', array_values(array_unique($fakturNos)))->update([
                        'is_pulled_akuntansi' => false,
                        'pulled_at'           => null,
                    ]);
                }

                LogHitungAkuntansi::where('jenis', 'pembayaran_iklan')
                    ->whereDate('tanggal_transaksi', $cleanDate)
                    ->where('status', 'sukses')
                    ->update(['status' => 'batal_dibuka']);
            }

            if ($jenis === null || $jenis === 'sirkulasi') {
                $jurnalsSirk = JurnalUmum::where('sumber', 'sirkulasi')
                    ->where('referensi', "SETOR-SIRK-{$cleanDate}")
                    ->whereNull('reversed_by_jurnal_id')
                    ->get();

                foreach ($jurnalsSirk as $j) {
                    $this->reverseJurnal($j, $ket, $cleanDate);
                    $reversedCount++;
                }

                $kasSirk = $this->kasMasukAktif()
                    ->where(function ($q) {
                        $q->where('kode_bagian', '02')
                          ->orWhere('tipe_transaksi', 'sirkulasi');
                    })
                    ->where(function ($q) use ($cleanDate) {
                        $q->whereDate('tgl_transaksi', $cleanDate)
                          ->orWhereDate('tanggal_terima', $cleanDate);
                    })
                    ->get();

                $fakturNosSirk = [];
                foreach ($kasSirk as $km) {
                    $km->update([
                        'is_pulled_accounting'  => false,
                        'status_tarik_akunting' => false,
                    ]);
                    if (!empty($km->no_faktur_ref)) {
                        $fakturNosSirk[] = $km->no_faktur_ref;
                    }
                }

                if (!empty($fakturNosSirk)) {
                    Faktur::whereIn('no_faktur', array_values(array_unique($fakturNosSirk)))->update([
                        'is_pulled_akuntansi' => false,
                        'pulled_at'           => null,
                    ]);
                }

                LogHitungAkuntansi::where('jenis', 'pembayaran_sirkulasi')
                    ->whereDate('tanggal_transaksi', $cleanDate)
                    ->where('status', 'sukses')
                    ->update(['status' => 'batal_dibuka']);
            }
        });

        return [
            'tanggal'        => $cleanDate,
            'reversed_count' => $reversedCount,
        ];
    }

    /**
     * Cek apakah suatu pembayaran iklan pada KasMasuk merupakan Uang Muka sebelum penjualan ditarik ke GL (PSAK 72).
     */
    protected function isPrepaidIklanBeforeRevenueRecognized(KasMasuk $km): bool
    {
        $noFaktur = $km->no_faktur_ref ?: $km->transaksiKoran?->nofakturkoran;
        if (empty($noFaktur)) {
            return false;
        }

        $koran = TransaksiKoran::where('nofakturkoran', $noFaktur)->first();
        if ($koran) {
            return !((bool) $koran->is_pulled_akuntansi);
        }

        $online = TransaksiOnline::where('nofakturonline', $noFaktur)->first();
        if ($online) {
            return !((bool) $online->is_pulled_akuntansi);
        }

        $tv = TransaksiPriangan::where('nofakturpriangan', $noFaktur)->first();
        if ($tv) {
            return !((bool) $tv->is_pulled_akuntansi);
        }

        return false;
    }

    /**
     * Penarikan & Pembentukan Jurnal Penerimaan Pembayaran Iklan dari Kasir (Hybrid Enterprise).
     */
    public function prosesHitungPembayaranIklan(string $tanggal, ?int $userId = null, bool $isAuto = false): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $periodeKey = Carbon::parse($cleanDate)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Penarikan pelunasan ditolak.",
                'jurnal'  => null,
            ];
        }

        if (LogHitungAkuntansi::sudahDihitung('pembayaran_iklan', $cleanDate)) {
            return [
                'success' => false,
                'message' => "Pembayaran tanggal {$cleanDate} sudah pernah dihitung.",
                'jurnal'  => null,
            ];
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->whereIn('tujuan_divisi', ['kasir', 'iklan'])
                ->exists();
            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Transaksi kasir/iklan tanggal {$cleanDate} sedang dalam status Buka Data (OPEN). Selesaikan koreksi & Tutup Kas ulang terlebih dahulu.",
                    'jurnal'  => null,
                ];
            }
        }

        $hasOpenShift = ShiftKasir::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_shift', $cleanDate)
                  ->orWhereDate('tgl_shift', $cleanDate);
            })
            ->whereIn('status', ['open', 'aktif'])
            ->exists();

        if ($hasOpenShift) {
            return [
                'success' => false,
                'message' => "Shift Kasir untuk tanggal {$cleanDate} masih AKTIF (belum ditutup). Sesuai standar operasional, penarikan pembayaran kas HANYA dapat dilakukan setelah kasir melakukan Tutup Kasir (Closing Shift).",
                'jurnal'  => null,
            ];
        }

        $daftarBayar = $this->kasMasukAktif()
            ->with('transaksiKoran')
            ->where(function ($q) {
                $q->where('kode_bagian', '01')
                  ->orWhere('tipe_transaksi', 'iklan');
            })
            ->where(function ($q) use ($cleanDate) {
                $q->whereDate('tgl_transaksi', $cleanDate)
                  ->orWhereDate('tanggal_terima', $cleanDate);
            })
            ->get();

        $totalBayar = (float) $daftarBayar->sum('jumlah_dibayar');
        $totalKwitansi = $daftarBayar->count();

        if ($totalBayar <= 0) {
            return [
                'success' => false,
                'message' => "Tidak ada penerimaan kas pelunasan iklan pada tanggal {$cleanDate} untuk diproses.",
                'jurnal'  => null,
            ];
        }

        $operatorId = $userId ?? (auth()->id() ?? 1);
        $operatorLabel = $isAuto ? 'Sistem Otomatis (Pasca Tutup Kas)' : 'Staf Akuntansi';

        $jurnalResult = DB::transaction(function () use ($cleanDate, $totalKwitansi, $totalBayar, $daftarBayar, $operatorId, $operatorLabel) {
            $noJurnal = JurnalUmum::generateNomorJurnal($cleanDate);
            $jurnal = JurnalUmum::create([
                'no_jurnal'    => $noJurnal,
                'tanggal'      => $cleanDate,
                'tipe'         => 'auto',
                'sumber'       => 'kasir',
                'referensi'    => "KAS-IKL/{$cleanDate}",
                'keterangan'   => "Penerimaan Kasir Pelunasan Iklan {$cleanDate} ({$operatorLabel})",
                'total_debet'  => $totalBayar,
                'total_kredit' => $totalBayar,
                'is_balanced'  => true,
                'status'       => 'posted',
                'user_id'      => $operatorId,
            ]);

            $urutan = 1;
            $debitByAccount = [];
            $totalPpnWapu = 0.0;
            $totalPph23 = 0.0;
            $creditUangMuka = 0.0;
            $creditPiutang = 0.0;

            $akunUangMuka = $this->getMappedAccount('uang_muka_iklan');
            $akunPiutang = $this->getMappedAccount('piutang_iklan');

            foreach ($daftarBayar as $km) {
                $gross = (float) ($km->jumlah_dibayar ?? 0);
                if ($gross <= 0) {
                    continue;
                }

                $ppnRow = (float) ($km->potongan_ppn ?? 0);
                $pphRow = (float) ($km->potongan_pph23 ?? 0);
                $pajakTotalRow = (float) ($km->potongan_pajak ?? 0);

                if (($ppnRow + $pphRow) > 0) {
                    $taxRow = min($gross, $ppnRow + $pphRow);
                    $totalPpnWapu += min($taxRow, $ppnRow);
                    $totalPph23 += max(0.0, $taxRow - min($taxRow, $ppnRow));
                } else {
                    $taxRow = min($gross, $pajakTotalRow);
                    $totalPph23 += $taxRow;
                }

                $netRow = max(0.0, $gross - $taxRow);
                if ($netRow > 0) {
                    $acc = $this->resolveCashOrBankAccount($km);
                    if (!isset($debitByAccount[$acc['kode']])) {
                        $debitByAccount[$acc['kode']] = ['nama' => $acc['nama'], 'nominal' => 0.0];
                    }
                    $debitByAccount[$acc['kode']]['nominal'] += $netRow;
                }

                if ($this->isPrepaidIklanBeforeRevenueRecognized($km)) {
                    $creditUangMuka += $gross;
                    $km->kode_perkiraan = $akunUangMuka['kode'];
                } else {
                    $creditPiutang += $gross;
                }
            }

            $totalTaxAll = $totalPpnWapu + $totalPph23;
            $totalNettoKas = max(0.0, $totalBayar - $totalTaxAll);
            if (empty($debitByAccount) && $totalNettoKas > 0) {
                $accKas = $this->getMappedAccount('kas_operasional');
                $debitByAccount[$accKas['kode']] = ['nama' => $accKas['nama'], 'nominal' => $totalNettoKas];
            }

            foreach ($debitByAccount as $kodeDebet => $rowDebet) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $kodeDebet,
                    'nama_perkiraan' => $rowDebet['nama'],
                    'debet'          => $rowDebet['nominal'],
                    'kredit'         => 0,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($totalPpnWapu > 0) {
                $akunPpnKeluaran = $this->getMappedAccount('ppn_keluaran');
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunPpnKeluaran['kode'],
                    'nama_perkiraan' => $akunPpnKeluaran['nama'] . ' (Dipungut WAPU)',
                    'debet'          => $totalPpnWapu,
                    'kredit'         => 0,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($totalPph23 > 0) {
                $akunPph23 = $this->getMappedAccount('piutang_pph23');
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunPph23['kode'],
                    'nama_perkiraan' => $akunPph23['nama'],
                    'debet'          => $totalPph23,
                    'kredit'         => 0,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($creditPiutang > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunPiutang['kode'],
                    'nama_perkiraan' => $akunPiutang['nama'],
                    'debet'          => 0,
                    'kredit'         => $creditPiutang,
                    'urutan'         => $urutan++,
                ]);
            }

            if ($creditUangMuka > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $akunUangMuka['kode'],
                    'nama_perkiraan' => $akunUangMuka['nama'],
                    'debet'          => 0,
                    'kredit'         => $creditUangMuka,
                    'urutan'         => $urutan++,
                ]);
            }

            // Flagging KasMasuk & sinkronisasi Faktur terbaru tanpa double-decrement sisa_piutang
            foreach ($daftarBayar as $km) {
                $km->update([
                    'kode_perkiraan'        => $km->kode_perkiraan,
                    'is_pulled_accounting'  => true,
                    'status_tarik_akunting' => true,
                ]);

                $noFakturRef = $km->no_faktur_ref ?: $km->transaksiKoran?->nofakturkoran;
                if (!empty($noFakturRef)) {
                    $this->syncFakturFromLatestSource($noFakturRef, true);
                }
            }

            LogHitungAkuntansi::create([
                'jenis'             => 'pembayaran_iklan',
                'tanggal_transaksi' => $cleanDate,
                'total_faktur'      => $totalKwitansi,
                'total_nominal'     => $totalBayar,
                'status'            => 'sukses',
                'nomor_jurnal'      => $noJurnal,
                'user_id'           => $operatorId,
                'catatan'           => "Penarikan kwitansi pelunasan kasir {$totalKwitansi} transaksi ({$operatorLabel}). No Jurnal: {$noJurnal}",
            ]);

            AuditLogAkuntansi::catat(
                'HITUNG_PEMBAYARAN',
                'IKLAN',
                "Hitung pembayaran iklan tanggal {$cleanDate} sebesar Rp " . number_format($totalBayar, 0, ',', '.') . " (Jurnal: {$noJurnal}) oleh {$operatorLabel}"
            );

            return $jurnal;
        });

        return [
            'success' => true,
            'message' => "Pembayaran tanggal {$cleanDate} berhasil dihitung dan diposting ke GL.",
            'jurnal'  => $jurnalResult,
        ];
    }

    /**
     * Penarikan & Pembentukan Jurnal Penerimaan Setoran Sirkulasi dari Kasir (Hybrid Enterprise).
     */
    public function prosesHitungPembayaranSirkulasi(string $tanggal, ?int $userId = null, bool $isAuto = false): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $periodeKey = Carbon::parse($cleanDate)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return [
                'success' => false,
                'message' => "Periode {$periodeKey} sudah ditutup (terkunci). Penarikan setoran sirkulasi ditolak.",
                'jurnal'  => null,
            ];
        }

        if (LogHitungAkuntansi::sudahDihitung('pembayaran_sirkulasi', $cleanDate)) {
            return [
                'success' => false,
                'message' => "Pembayaran sirkulasi tanggal {$cleanDate} sudah pernah dihitung.",
                'jurnal'  => null,
            ];
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->where('status', 'OPEN')
                ->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])
                ->whereIn('tujuan_divisi', ['kasir', 'sirkulasi'])
                ->exists();
            if ($hasOpenMemo) {
                return [
                    'success' => false,
                    'message' => "Transaksi kasir/sirkulasi tanggal {$cleanDate} sedang dalam status Buka Data (OPEN). Selesaikan koreksi & Tutup Kas ulang terlebih dahulu.",
                    'jurnal'  => null,
                ];
            }
        }

        $hasOpenShift = ShiftKasir::where(function ($q) use ($cleanDate) {
                $q->whereDate('tanggal_shift', $cleanDate)
                  ->orWhereDate('tgl_shift', $cleanDate);
            })
            ->whereIn('status', ['open', 'aktif'])
            ->exists();

        if ($hasOpenShift) {
            return [
                'success' => false,
                'message' => "Shift Kasir untuk tanggal {$cleanDate} masih AKTIF (belum ditutup). Sesuai standar operasional, penarikan setoran sirkulasi HANYA dapat dilakukan setelah kasir melakukan Tutup Kasir (Closing Shift).",
                'jurnal'  => null,
            ];
        }

        $daftarSetoran = $this->kasMasukAktif()
            ->where(function ($q) {
                $q->where('kode_bagian', '02')
                  ->orWhere('tipe_transaksi', 'sirkulasi');
            })
            ->where(function ($q) use ($cleanDate) {
                $q->whereDate('tgl_transaksi', $cleanDate)
                  ->orWhereDate('tanggal_terima', $cleanDate);
            })
            ->get();

        $totalSetoran = (float) $daftarSetoran->sum(fn ($km) => (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0));
        if ($totalSetoran <= 0) {
            return [
                'success' => false,
                'message' => "Tidak ada setoran sirkulasi pada tanggal {$cleanDate} untuk diproses.",
                'jurnal'  => null,
            ];
        }

        $operatorId = $userId ?? (auth()->id() ?? 1);
        $operatorLabel = $isAuto ? 'Sistem Otomatis (Pasca Tutup Kas)' : 'Staf Akuntansi';

        $jurnalResult = DB::transaction(function () use ($cleanDate, $totalSetoran, $daftarSetoran, $operatorId, $operatorLabel) {
            $noJurnal = JurnalUmum::generateNomorJurnal($cleanDate);

            $jurnal = JurnalUmum::create([
                'no_jurnal'    => $noJurnal,
                'tanggal'      => $cleanDate,
                'tipe'         => 'auto',
                'sumber'       => 'sirkulasi',
                'referensi'    => "SETOR-SIRK-{$cleanDate}",
                'keterangan'   => "Penerimaan Kas Setoran Agen Sirkulasi {$cleanDate} ({$operatorLabel})",
                'total_debet'  => $totalSetoran,
                'total_kredit' => $totalSetoran,
                'is_balanced'  => true,
                'status'       => 'posted',
                'user_id'      => $operatorId,
            ]);

            $urutan = 1;
            $debitByAccount = [];
            foreach ($daftarSetoran as $km) {
                $nominalRow = (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0);
                if ($nominalRow <= 0) {
                    continue;
                }
                $acc = $this->resolveCashOrBankAccount($km);
                if (!isset($debitByAccount[$acc['kode']])) {
                    $debitByAccount[$acc['kode']] = ['nama' => $acc['nama'], 'nominal' => 0.0];
                }
                $debitByAccount[$acc['kode']]['nominal'] += $nominalRow;
            }

            if (empty($debitByAccount)) {
                $accBca = $this->getMappedAccount('bank_bca');
                $debitByAccount[$accBca['kode']] = ['nama' => $accBca['nama'], 'nominal' => $totalSetoran];
            }

            foreach ($debitByAccount as $kodeDebet => $rowDebet) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'kode_perkiraan' => $kodeDebet,
                    'nama_perkiraan' => $rowDebet['nama'],
                    'debet'          => $rowDebet['nominal'],
                    'kredit'         => 0,
                    'urutan'         => $urutan++,
                ]);
            }

            $akunPiutangSirk = $this->getMappedAccount('piutang_sirkulasi');
            JurnalUmumDetail::create([
                'jurnal_umum_id' => $jurnal->id,
                'kode_perkiraan' => $akunPiutangSirk['kode'],
                'nama_perkiraan' => $akunPiutangSirk['nama'],
                'debet'          => 0,
                'kredit'         => $totalSetoran,
                'urutan'         => $urutan++,
            ]);

            foreach ($daftarSetoran as $km) {
                $km->update([
                    'is_pulled_accounting'  => true,
                    'status_tarik_akunting' => true,
                ]);

                if (!empty($km->no_faktur_ref)) {
                    $this->syncFakturFromLatestSource($km->no_faktur_ref, true);
                }
            }

            LogHitungAkuntansi::create([
                'jenis'             => 'pembayaran_sirkulasi',
                'tanggal_transaksi' => $cleanDate,
                'total_faktur'      => $daftarSetoran->count(),
                'total_nominal'     => $totalSetoran,
                'status'            => 'sukses',
                'nomor_jurnal'      => $noJurnal,
                'user_id'           => $operatorId,
                'catatan'           => "Penarikan setoran sirkulasi {$daftarSetoran->count()} transaksi ({$operatorLabel}). No Jurnal: {$noJurnal}",
            ]);

            AuditLogAkuntansi::catat(
                'HITUNG_PEMBAYARAN',
                'SIRKULASI',
                "Hitung pembayaran sirkulasi tanggal {$cleanDate} sebesar Rp " . number_format($totalSetoran, 0, ',', '.') . " (Jurnal: {$noJurnal}) oleh {$operatorLabel}"
            );

            return $jurnal;
        });

        return [
            'success' => true,
            'message' => "Pembayaran sirkulasi tanggal {$cleanDate} berhasil dihitung dan diposting ke GL.",
            'jurnal'  => $jurnalResult,
        ];
    }
}
