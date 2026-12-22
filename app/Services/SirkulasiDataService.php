<?php

namespace App\Services;

use App\Models\Agen;
use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\LogHitungAkuntansi;
use App\Models\MemoUnlock;
use App\Models\PeriodeAkuntansi;
use App\Models\Rute;
use App\Models\SirkulasiFakturBulanan;
use App\Models\SirkulasiJatahHarian;
use App\Models\SistemConfig;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SirkulasiDataService
{
    /**
     * Ambil pengaturan tarif, standar pengepakan, cut-off, dan komposisi oplah Sirkulasi dari database.
     */
    public function getConfig(): array
    {
        $hasConfigTable = Schema::hasTable('sistem_configs');
        $getCfg = fn(string $key, mixed $default) => $hasConfigTable ? SistemConfig::get($key, $default) : $default;

        return [
            'harga_eceran'    => max(0, (int) $getCfg('sirkulasi_harga_eceran', 3000)),
            'harga_langganan' => max(0, (int) $getCfg('sirkulasi_harga_langganan', 3000)),
            'jam_cutoff'      => (string) $getCfg('sirkulasi_jam_cutoff', $hasConfigTable ? SistemConfig::getJamCutoffSirkulasi() : '17:00'),
        ];
    }

    /**
     * Cek apakah pengguna memiliki hak kelola Master Agen & Otorisasi Langsung (Divisi Akuntansi & Admin).
     */
    public function canManageAgen(): bool
    {
        $user = auth()->user();
        return $user && ($user->isAdmin() || $user->hasRole('accounting', 'akuntansi'));
    }

    /**
     * Eksekusi penutupan & penguncian data penjualan harian sirkulasi (otomatis maupun manual).
     */
    public static function executeTutupHarian(string $tanggal, ?string $operator = null): bool
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $nowStr = Carbon::now()->format('Y-m-d H:i:s');
        $cutoffTime = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoffSirkulasi() : '17:00';
        $operator = $operator ?: "Sistem Otomatis (Cut-Off {$cutoffTime} WIB)";

        if (Schema::hasTable('daily_cutoffs')) {
            DailyCutoff::markClosed(
                $cleanDate,
                auth()->id() ?? 1,
                'Tutup transaksi penjualan harian Sirkulasi oleh ' . $operator
            );
        }

        if (Schema::hasTable('memo_unlocks')) {
            MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->forDivision('sirkulasi')
                ->where('status', 'OPEN')
                ->update([
                    'status'               => 'CLOSED',
                    'ditutup_kembali_pada' => now(),
                ]);
        }

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            AuditLogAkuntansi::catat('TUTUP_BUKU_HARIAN', 'SIRKULASI', "Tutup data penjualan sirkulasi edisi {$cleanDate} oleh {$operator}");
        }

        return true;
    }

    public static function getBulananLockMeta(string $periode): ?array
    {
        if (!Schema::hasTable('sistem_configs')) {
            return null;
        }
        $raw = SistemConfig::get('sirkulasi_locked_bulanan_' . $periode, null);
        if (!$raw) {
            return null;
        }
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($decoded) || empty($decoded['locked'])) {
            return null;
        }
        return $decoded;
    }

    public static function isBulananLockedInDb(string $periode): bool
    {
        return self::getBulananLockMeta($periode) !== null;
    }

    public static function setBulananLockedInDb(string $periode, string $operator): void
    {
        if (!Schema::hasTable('sistem_configs')) {
            return;
        }
        SistemConfig::set('sirkulasi_locked_bulanan_' . $periode, json_encode([
            'locked'    => true,
            'closed_at' => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'closed_by' => $operator,
        ]), "Status Tutup Buku Bulanan Sirkulasi periode {$periode}");
    }

    public static function clearBulananLockedInDb(string $periode): void
    {
        if (!Schema::hasTable('sistem_configs')) {
            return;
        }
        SistemConfig::where('key', 'sirkulasi_locked_bulanan_' . $periode)->delete();
    }

    /**
     * Cek alasan penguncian tanggal edisi jatah sirkulasi (null jika terbuka untuk diedit).
     */
    public function getLockReasonTanggalJatah(string $tanggal): ?string
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $periode = substr($cleanDate, 0, 7);

        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periode)) {
            return "Periode akuntansi {$periode} sudah ditutup permanen.";
        }

        if (Schema::hasTable('log_hitung_akuntansi')
            && (LogHitungAkuntansi::sudahDihitung('penjualan_sirkulasi', null, (int) substr($periode, 5, 2), (int) substr($periode, 0, 4))
                || LogHitungAkuntansi::sudahDihitung('penjualan_sirkulasi_harian', $cleanDate))) {
            return "Data penjualan edisi {$cleanDate} sudah ditarik & diposting oleh Divisi Akuntansi.";
        }

        if (self::isBulananLockedInDb($periode)) {
            return "Buku bulanan sirkulasi periode {$periode} sudah ditutup.";
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasApprovedMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->forDivision('sirkulasi')
                ->approvedOpen()
                ->exists();

            if ($hasApprovedMemo) {
                return null;
            }
        }

        if (Schema::hasTable('daily_cutoffs')) {
            $cutoff = DailyCutoff::whereDate('tanggal_edisi', $cleanDate)->first();
            if ($cutoff && $cutoff->is_closed) {
                return "Data harian edisi {$cleanDate} sudah ditutup di Tutup Buku Harian.";
            }
        }

        $jamCutoffSirkulasi = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoffSirkulasi() : '17:00';
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $isPastCutoffToday = class_exists(SistemConfig::class)
            ? SistemConfig::hasTimePassed($jamCutoffSirkulasi)
            : (Carbon::now('Asia/Jakarta')->format('H:i') >= $jamCutoffSirkulasi);

        if ($cleanDate === $todayStr && $isPastCutoffToday) {
            self::executeTutupHarian($cleanDate, "Sistem Otomatis (Cut-Off {$jamCutoffSirkulasi} WIB)");
            return "Data harian edisi hari ini ({$cleanDate}) telah melewati jam Cut-Off ({$jamCutoffSirkulasi} WIB) dan ditutup otomatis.";
        }

        if ($cleanDate < $todayStr) {
            return "Data harian edisi lampau ({$cleanDate}) sudah melewati Cut-Off jadwal distribusi dan ditutup.";
        }

        return null;
    }

    /**
     * Cek apakah tanggal edisi jatah sirkulasi terkunci dan tidak boleh diedit.
     */
    public function isTanggalJatahLocked(string $tanggal): bool
    {
        return $this->getLockReasonTanggalJatah($tanggal) !== null;
    }

    /**
     * Cek apakah data sirkulasi pada tanggal tertentu sudah ditutup (siap ditarik Akuntansi).
     */
    public static function isTanggalClosedForAccounting(string $tanggal): bool
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $periode = substr($cleanDate, 0, 7);

        if ($cleanDate > $todayStr) {
            return false;
        }

        if (Schema::hasTable('memo_unlocks')) {
            $hasOpenMemo = MemoUnlock::whereDate('tanggal_target', $cleanDate)
                ->forDivision('sirkulasi')
                ->approvedOpen()
                ->exists();
            if ($hasOpenMemo) {
                return false;
            }
        }

        if (self::isBulananLockedInDb($periode)) {
            return true;
        }

        if (Schema::hasTable('daily_cutoffs')) {
            $cutoff = DailyCutoff::whereDate('tanggal_edisi', $cleanDate)->first();
            if ($cutoff && $cutoff->is_closed) {
                return true;
            }
        }

        $jamCutoff = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoffSirkulasi() : '17:00';
        $isPastCutoffToday = class_exists(SistemConfig::class)
            ? SistemConfig::hasTimePassed($jamCutoff)
            : (Carbon::now('Asia/Jakarta')->format('H:i') >= $jamCutoff);
        if ($cleanDate === $todayStr && $isPastCutoffToday) {
            return true;
        }

        return $cleanDate < $todayStr;
    }

    /**
     * Buka kembali kunci hari ini bila sebelumnya ditutup otomatis dan jam cut-off baru belum terlewati.
     */
    public static function reopenAutoClosedTodayIfNeeded(string $newCutoff): void
    {
        if (class_exists(SistemConfig::class) && SistemConfig::hasTimePassed($newCutoff)) {
            return;
        }

        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        if (Schema::hasTable('daily_cutoffs')) {
            $cutoffRow = DailyCutoff::whereDate('tanggal_edisi', $todayStr)->first();
            if ($cutoffRow && str_contains((string) $cutoffRow->catatan, 'Sistem Otomatis')) {
                $cutoffRow->update(['is_closed' => false]);
            }
        }
    }

    /**
     * Daftar Wilayah Pemasaran Resmi (tersimpan di SistemConfig agar dapat dikelola Sirkulasi).
     */
    public function getDefaultWilayahRows(): array
    {
        return [
            ['kode' => '01', 'nama' => 'Kota Tasikmalaya', 'inisial' => 'T', 'keterangan' => 'Wilayah Distribusi Kota Tasikmalaya', 'tipe' => 'Komersil'],
            ['kode' => '02', 'nama' => 'Kabupaten Tasikmalaya', 'inisial' => 'KT', 'keterangan' => 'Wilayah Distribusi Kabupaten Tasikmalaya', 'tipe' => 'Komersil'],
            ['kode' => '03', 'nama' => 'Garut', 'inisial' => 'G', 'keterangan' => 'Wilayah Distribusi Garut', 'tipe' => 'Komersil'],
            ['kode' => '04', 'nama' => 'Ciamis', 'inisial' => 'C', 'keterangan' => 'Wilayah Distribusi Ciamis', 'tipe' => 'Komersil'],
            ['kode' => '05', 'nama' => 'Banjar', 'inisial' => 'B', 'keterangan' => 'Wilayah Distribusi Banjar', 'tipe' => 'Komersil'],
            ['kode' => '06', 'nama' => 'Pangandaran', 'inisial' => 'P', 'keterangan' => 'Wilayah Distribusi Pangandaran', 'tipe' => 'Komersil'],
            ['kode' => '07', 'nama' => 'Sumedang', 'inisial' => 'S', 'keterangan' => 'Wilayah Distribusi Sumedang', 'tipe' => 'Komersil'],
            ['kode' => '08', 'nama' => 'Bandung', 'inisial' => 'BDG', 'keterangan' => 'Wilayah Distribusi Bandung', 'tipe' => 'Komersil'],
            ['kode' => '09', 'nama' => 'Gratis', 'inisial' => 'GRT', 'keterangan' => 'Sampel Bukti Iklan, Redaksi & Arsip', 'tipe' => 'Non-Komersil (Gratis)'],
            ['kode' => '10', 'nama' => 'Insidentil', 'inisial' => 'INS', 'keterangan' => 'Pesanan Eksemplar Tambahan & Acara Khusus', 'tipe' => 'Insidentil'],
        ];
    }

    public function getDaftarWilayah(): Collection
    {
        $rows = null;
        if (Schema::hasTable('sistem_configs')) {
            $raw = SistemConfig::get('sirkulasi_wilayah_master', null);
            if ($raw) {
                $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
                if (is_array($decoded) && !empty($decoded)) {
                    $rows = $decoded;
                }
            }
        }
        if ($rows === null) {
            $rows = $this->getDefaultWilayahRows();
        }

        $defaultByKode = collect($this->getDefaultWilayahRows())->keyBy('kode');
        $agenCounts = Schema::hasTable('agens')
            ? Agen::selectRaw('LOWER(wilayah) as wil_key, COUNT(*) as cnt')->groupBy('wil_key')->pluck('cnt', 'wil_key')
            : collect();

        return collect($rows)->map(function ($w) use ($agenCounts, $defaultByKode) {
            $kode = (string) ($w['kode'] ?? '');
            $nama = $w['nama'] ?? '-';
            $defInisial = $defaultByKode->get($kode)['inisial'] ?? strtoupper(substr(trim($nama), 0, 1));
            $count = (int) ($agenCounts[strtolower(trim($nama))] ?? 0);
            return (object)[
                'kode'            => $kode,
                'nama'            => $nama,
                'inisial'         => (string) ($w['inisial'] ?? $defInisial),
                'keterangan'      => (string) ($w['keterangan'] ?? '-'),
                'total_agen'      => $count,
                'tipe'            => (string) ($w['tipe'] ?? 'Komersil'),
            ];
        })->sortBy('kode')->values();
    }

    /**
     * Standar Pengepakan Sirkulasi.
     */
    public function getDaftarPengepakan(): Collection
    {
        return collect([
            (object)['kode' => '01', 'unit' => 'Bendel Standar Agen (50 Eks)', 'kategori' => 'Distribusi Reguler', 'standar_bendel' => '50 Eks / Ikat', 'toleransi_ikat' => 'Maks. 50 Eks per Ikat Tali Rafia Silang Ganda Kencang', 'waktu_muat' => '01:30 - 02:30 WIB', 'pic_checker' => 'Koordinator Ekspedisi Gudang', 'keterangan' => 'Standar wajib untuk drop point agen besar dan sub agen.', 'status' => 'Standar Utama', 'badge_color' => 'emerald'],
            (object)['kode' => '02', 'unit' => 'Koran Lepas & Pecahan Eceran', 'kategori' => 'Sisa Jatah Agen', 'standar_bendel' => '1 s.d. 49 Eks', 'toleransi_ikat' => 'Label pita kertas khusus mencantumkan sisa pesanan per agen', 'waktu_muat' => '02:00 - 02:45 WIB', 'pic_checker' => 'Tim Checker & Sortir Sisa', 'keterangan' => 'Untuk pesanan agen yang bukan kelipatan 50 eksemplar.', 'status' => 'Pecahan Jatah', 'badge_color' => 'sky'],
            (object)['kode' => '03', 'unit' => 'Ekspedisi Jarak Jauh (Waterproof)', 'kategori' => 'Tahan Cuaca / Hujan', 'standar_bendel' => '50 / 100 Eks', 'toleransi_ikat' => 'Bungkus plastik tebal kedap air anti-hujan & debu jalanan', 'waktu_muat' => '01:00 - 02:00 WIB', 'pic_checker' => 'Petugas Ekspedisi Luar Kota', 'keterangan' => 'Prioritas rute luar kota dan pengiriman jarak jauh.', 'status' => 'Proteksi Cuaca', 'badge_color' => 'amber'],
            (object)['kode' => '04', 'unit' => 'Langganan Khusus / Instansi', 'kategori' => 'Home Delivery / Kantor', 'standar_bendel' => 'Per Paket Alamat', 'toleransi_ikat' => 'Kantong transparan berstempel alamat dinas / instansi pemda', 'waktu_muat' => '02:30 - 03:30 WIB', 'pic_checker' => 'Petugas Loper Pengantar', 'keterangan' => 'Pelanggan korporat, kantor dinas, bank, dan perhotelan.', 'status' => 'Langganan Tetap', 'badge_color' => 'purple'],
            (object)['kode' => '05', 'unit' => 'Bukti Muat Iklan & Arsip', 'kategori' => 'Internal & Rekanan', 'standar_bendel' => '10 s.d. 25 Eks', 'toleransi_ikat' => 'Stempel khusus Bukti Muat Iklan Priangan & arsip perpustakaan', 'waktu_muat' => '07:00 - 08:30 WIB', 'pic_checker' => 'Staf Administrasi Sirkulasi', 'keterangan' => 'Voucher bukti tayang pemasang iklan dan arsip redaksi.', 'status' => 'Internal & Iklan', 'badge_color' => 'slate'],
        ]);
    }

    /**
     * Daftar Klasifikasi / Jenis Agen (tersimpan di SistemConfig agar dapat dikelola Sirkulasi).
     */
    public function getDefaultJenisAgenRows(): array
    {
        $cfg = $this->getConfig();
        $hargaEceranFmt = number_format($cfg['harga_eceran'], 0, ',', '.');

        return [
            ['kode' => '00', 'nama' => 'Agen Non Aktif', 'harga_satuan' => 0, 'ketentuan' => 'Terkunci dari alokasi jatah harian. Data dipertahankan untuk audit kartu piutang akuntansi.', 'sistem_distribusi' => 'Dihentikan / Non-Aktif', 'badge_color' => 'rose', 'status_aturan' => 'Dilarang Hard Delete'],
            ['kode' => '11', 'nama' => 'Agen Besar', 'harga_satuan' => $cfg['harga_eceran'], 'ketentuan' => "Mitra distribusi langsung drop point subuh (Tarif Eceran Rp {$hargaEceranFmt}/eks).", 'sistem_distribusi' => 'Drop Point Distribusi Utama', 'badge_color' => 'blue', 'status_aturan' => 'Komersil Utama'],
            ['kode' => '99', 'nama' => 'Sub Agen / Pengecer', 'harga_satuan' => $cfg['harga_eceran'], 'ketentuan' => "Pengecer, kios pasar, dan loper keliling (Konsinyasi Rp {$hargaEceranFmt}/eks).", 'sistem_distribusi' => 'Eceran & Loper Kios', 'badge_color' => 'emerald', 'status_aturan' => 'Pengecer Resmi'],
        ];
    }

    public function getDaftarJenisAgen(): Collection
    {
        $rows = null;
        if (Schema::hasTable('sistem_configs')) {
            $raw = SistemConfig::get('sirkulasi_jenis_agen_master', null);
            if ($raw) {
                $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
                if (is_array($decoded) && !empty($decoded)) {
                    $rows = $decoded;
                }
            }
        }
        if ($rows === null) {
            $rows = $this->getDefaultJenisAgenRows();
        }

        return collect($rows)->map(function ($j) {
            $kode = (string) ($j['kode'] ?? '');
            $nama = (string) ($j['nama'] ?? '');
            return (object)[
                'kode'              => $kode,
                'nama'              => $nama,
                'label'             => "{$kode} - {$nama}",
                'harga_satuan'      => (int) ($j['harga_satuan'] ?? 0),
                'ketentuan'         => (string) ($j['ketentuan'] ?? '-'),
                'sistem_distribusi' => (string) ($j['sistem_distribusi'] ?? '-'),
                'badge_color'       => (string) ($j['badge_color'] ?? 'blue'),
                'status_aturan'     => (string) ($j['status_aturan'] ?? 'Aktif'),
            ];
        })->sortBy('kode')->values();
    }

    /**
     * Daftar Jurusan Armada Distribusi (dari database rutes dengan fallback default).
     */
    public function getDaftarJurusan(): Collection
    {
        if (Schema::hasTable('rutes')) {
            $routes = Rute::orderBy('kode')->get();
            if ($routes->isNotEmpty()) {
                return $routes->map(function ($r) {
                    $totalAgen = Agen::where('rute_kode', $r->kode)->count();
                    return (object)[
                        'id'            => $r->id,
                        'kode'          => $r->kode,
                        'kode_jurusan'  => $r->kode,
                        'nama_jurusan'  => $r->nama_rute,
                        'nama_rute'     => $r->nama_rute,
                        'armada'        => $r->armada ?? '-',
                        'sopir'         => $r->sopir ?? '-',
                        'jam_berangkat' => $r->jam_berangkat ?? '02:30 WIB',
                        'titik_tujuan'  => $r->titik_tujuan ?? '-',
                        'total_agen'    => $totalAgen > 0 ? $totalAgen : (int) ($r->total_agen ?? 10),
                        'alokasi_oplah' => (int) $r->alokasi_oplah,
                        'status'        => $r->status === 'aktif' ? 'Siap Jalan' : 'Non-Aktif',
                    ];
                });
            }
        }

        return collect([
            (object)['id' => 1, 'kode' => '01', 'kode_jurusan' => '01', 'nama_jurusan' => 'Ciamis - Pangandaran', 'armada' => 'Mobil L300 Box 01 (Z 8344 KC)', 'sopir' => 'Pak Tatang Supriatna', 'jam_berangkat' => '02:00 WIB', 'titik_tujuan' => 'Ciamis, Banjarsari, Kalipucang, Pangandaran, Parigi, Cijulang', 'total_agen' => 16, 'alokasi_oplah' => 2200, 'status' => 'Siap Jalan'],
            (object)['id' => 2, 'kode' => '02', 'kode_jurusan' => '02', 'nama_jurusan' => 'Tasikmalaya - Cipatujah', 'armada' => 'Mobil L300 Box 02 (Z 8190 HN)', 'sopir' => 'Pak Dedi Sutisna', 'jam_berangkat' => '02:15 WIB', 'titik_tujuan' => 'Sukawening, Karangnunggal, Cibalong, Pamijahan, Cipatujah', 'total_agen' => 14, 'alokasi_oplah' => 1650, 'status' => 'Siap Jalan'],
            (object)['id' => 3, 'kode' => '03', 'kode_jurusan' => '03', 'nama_jurusan' => 'Garut - Pameungpeuk', 'armada' => 'Mobil Gran Max Box 03 (Z 8621 DA)', 'sopir' => 'Kang Agus Mulyadi', 'jam_berangkat' => '02:15 WIB', 'titik_tujuan' => 'Tarogong, Garut Kota, Bayongbong, Cikajang, Cisurupan, Pameungpeuk', 'total_agen' => 15, 'alokasi_oplah' => 1950, 'status' => 'Siap Jalan'],
            (object)['id' => 4, 'kode' => '04', 'kode_jurusan' => '04', 'nama_jurusan' => 'NPTS Bandung - Panjalu', 'armada' => 'Mobil Carry Box 04 (Z 8812 HP)', 'sopir' => 'Kang Asep Kurniawan', 'jam_berangkat' => '02:30 WIB', 'titik_tujuan' => 'Rajapolah, Jamanis, Cihaurbeuti, Sukamantri, Situ Panjalu', 'total_agen' => 12, 'alokasi_oplah' => 1400, 'status' => 'Siap Jalan'],
            (object)['id' => 5, 'kode' => '05', 'kode_jurusan' => '05', 'nama_jurusan' => 'Bandung - Cirebon', 'armada' => 'Mobil Isuzu Elf 05 (Z 7720 EA)', 'sopir' => 'Pak Hendra Gunawan', 'jam_berangkat' => '01:45 WIB', 'titik_tujuan' => 'Cileunyi, Sumedang, Tomo, Kadipaten, Majalengka, Sumber Cirebon', 'total_agen' => 13, 'alokasi_oplah' => 1550, 'status' => 'Siap Jalan'],
            (object)['id' => 6, 'kode' => '06', 'kode_jurusan' => '06', 'nama_jurusan' => 'Tasikmalaya Kota - Singaparna', 'armada' => 'Mobil Carry Box 06 (Z 8421 HB)', 'sopir' => 'Kang Iwan Ridwan', 'jam_berangkat' => '03:00 WIB', 'titik_tujuan' => 'Mitra Batik, Pasar Wetan, Cihideung, Alun-alun Singaparna, Kudang', 'total_agen' => 24, 'alokasi_oplah' => 3800, 'status' => 'Siap Jalan'],
            (object)['id' => 7, 'kode' => '07', 'kode_jurusan' => '07', 'nama_jurusan' => 'Ciamis Kota - Kawali', 'armada' => 'Mobil Luxio Box 07 (Z 1450 TA)', 'sopir' => 'Kang Yana Suryana', 'jam_berangkat' => '02:45 WIB', 'titik_tujuan' => 'Alun-alun Ciamis, Pasar Manis, Baregbeg, Kawali, Lumbung', 'total_agen' => 17, 'alokasi_oplah' => 2100, 'status' => 'Siap Jalan'],
            (object)['id' => 8, 'kode' => '08', 'kode_jurusan' => '08', 'nama_jurusan' => 'Banjar Patroman - Banjarsari', 'armada' => 'Mobil Carry Box 08 (Z 8091 KA)', 'sopir' => 'Pak Nanang Sumarna', 'jam_berangkat' => '02:30 WIB', 'titik_tujuan' => 'Terminal Banjar, Langensari, Pataruman, Pamarican, Banjarsari', 'total_agen' => 11, 'alokasi_oplah' => 1300, 'status' => 'Siap Jalan'],
            (object)['id' => 9, 'kode' => '09', 'kode_jurusan' => '09', 'nama_jurusan' => 'Malangbong - Garut Kota', 'armada' => 'Mobil Gran Max 09 (Z 8234 DG)', 'sopir' => 'Kang Cecep Solihin', 'jam_berangkat' => '02:20 WIB', 'titik_tujuan' => 'Gentong, Malangbong, Bandrek, Cibatu, Wanaraja, Garut Kota', 'total_agen' => 12, 'alokasi_oplah' => 1250, 'status' => 'Siap Jalan'],
            (object)['id' => 10, 'kode' => '10', 'kode_jurusan' => '10', 'nama_jurusan' => 'Rajapolah - Cihaurbeuti - Panjalu', 'armada' => 'Mobil Carry Box 10 (Z 8555 TA)', 'sopir' => 'Pak Oding Rohidin', 'jam_berangkat' => '03:15 WIB', 'titik_tujuan' => 'Pasar Rajapolah, Ciawi, Sukamantri, Alun-alun Panjalu', 'total_agen' => 10, 'alokasi_oplah' => 950, 'status' => 'Siap Jalan'],
            (object)['id' => 11, 'kode' => '11', 'kode_jurusan' => '11', 'nama_jurusan' => 'Karangnunggal - Cibalong', 'armada' => 'Mobil L300 Box 11 (Z 8667 HP)', 'sopir' => 'Kang Ujang Mulyana', 'jam_berangkat' => '02:10 WIB', 'titik_tujuan' => 'Simpang, Karangnunggal, Bantarkalong, Cipatujah Pesisir', 'total_agen' => 9, 'alokasi_oplah' => 850, 'status' => 'Siap Jalan'],
            (object)['id' => 12, 'kode' => '12', 'kode_jurusan' => '12', 'nama_jurusan' => 'Sumedang - Wado - Darmaraja', 'armada' => 'Mobil Gran Max 12 (Z 8112 SD)', 'sopir' => 'Pak Encep Suhendar', 'jam_berangkat' => '02:00 WIB', 'titik_tujuan' => 'Kirihim, Wado, Waduk Jatigede, Darmaraja, Situraja, Sumedang', 'total_agen' => 10, 'alokasi_oplah' => 1100, 'status' => 'Siap Jalan'],
            (object)['id' => 13, 'kode' => '13', 'kode_jurusan' => '13', 'nama_jurusan' => 'Majalengka - Kuningan', 'armada' => 'Mobil Luxio Box 13 (Z 8712 MJ)', 'sopir' => 'Kang Rudi Hermawan', 'jam_berangkat' => '01:50 WIB', 'titik_tujuan' => 'Cikijing, Talaga, Maja, Majalengka Kota, Kadugede, Kuningan', 'total_agen' => 11, 'alokasi_oplah' => 1200, 'status' => 'Siap Jalan'],
            (object)['id' => 14, 'kode' => '14', 'kode_jurusan' => '14', 'nama_jurusan' => 'Bandung Timur - Cileunyi', 'armada' => 'Mobil Gran Max Box 14 (D 8452 BD)', 'sopir' => 'Pak Bambang Irawan', 'jam_berangkat' => '01:45 WIB', 'titik_tujuan' => 'Rancaekek, Jatinangor, Cileunyi, Ujungberung, Cibiru Bandung', 'total_agen' => 13, 'alokasi_oplah' => 1450, 'status' => 'Siap Jalan'],
            (object)['id' => 15, 'kode' => '15', 'kode_jurusan' => '15', 'nama_jurusan' => 'Jalur Khusus Kantor / Ekspedisi Subuh', 'armada' => 'Mobil Operasional Kantor 15 (Z 1001 KP)', 'sopir' => 'Tim Ekspedisi Internal KP', 'jam_berangkat' => '03:30 WIB', 'titik_tujuan' => 'Bale Kota, Gedung DPRD, Polres, Kodim, Kejaksaan, Agen Khusus', 'total_agen' => 8, 'alokasi_oplah' => 750, 'status' => 'Siap Jalan'],
        ]);
    }

    /**
     * Master Agen Kabar Priangan (membaca real-time langsung dari tabel `agens` yang dikelola Akuntansi).
     */
    public function getDaftarAgen(): Collection
    {
        if (!Schema::hasTable('agens')) {
            return collect();
        }

        $metaMap = Cache::get('sirkulasi_agen_meta', []);
        $wilayahByKode = $this->getDaftarWilayah()->keyBy('kode');
        $wilayahByNama = $this->getDaftarWilayah()->keyBy(fn ($w) => strtolower($w->nama));
        $jurusanByKode = $this->getDaftarJurusan()->keyBy('kode');

        return Agen::orderBy('kode_agen')->get()->map(function (Agen $dbAgen) use ($metaMap, $wilayahByKode, $wilayahByNama, $jurusanByKode) {
            $meta = $metaMap[$dbAgen->kode_agen] ?? [];

            $isNonAktif = ($dbAgen->status !== 'aktif' || $dbAgen->kategori === '00');
            $kategori = $isNonAktif ? '00' : ($dbAgen->kategori ?: '11');
            $kategoriLabel = match ($kategori) {
                '00' => '00 - Agen Non Aktif',
                '99' => '99 - Sub Agen',
                default => '11 - Agen Besar',
            };

            $jurusanKode = $dbAgen->rute_kode ?: ($meta['jurusan_kode'] ?? '-');
            if (str_starts_with((string) $jurusanKode, 'R-')) {
                $jurusanKode = substr((string) $jurusanKode, 2);
            }
            $jurusanObj = $jurusanKode !== '-' ? $jurusanByKode->get($jurusanKode) : null;
            $jurusanNama = $jurusanObj->nama_jurusan ?? ($jurusanKode !== '-' ? ($meta['jurusan_nama'] ?? $jurusanKode) : '-');

            $wilayahNamaRaw = trim((string) ($dbAgen->wilayah ?? ''));
            $foundWil = $wilayahNamaRaw !== '' ? $wilayahByNama->get(strtolower($wilayahNamaRaw)) : null;
            if (!$foundWil && $wilayahNamaRaw !== '') {
                $wilLower = strtolower($wilayahNamaRaw);
                $foundWil = $wilayahByNama->first(fn ($w) => str_contains(strtolower($w->nama), $wilLower) || str_contains($wilLower, strtolower($w->nama)));
            }
            $wilayahKode = $foundWil->kode ?? ($meta['wilayah_kode'] ?? '01');
            $wilayahObj = $wilayahByKode->get($wilayahKode);
            $wilayahNama = $foundWil->nama ?? ($wilayahNamaRaw !== '' ? $wilayahNamaRaw : ($wilayahObj->nama ?? 'Kota Tasikmalaya'));

            $alamat = trim((string) ($dbAgen->alamat ?? '')) ?: '-';
            $tanggalDaftar = $meta['tanggal_daftar'] ?? ($dbAgen->created_at ? $dbAgen->created_at->format('Y-m-d') : date('Y-m-d'));

            return (object)[
                'id'             => $dbAgen->id,
                'tanggal_daftar' => $tanggalDaftar,
                'kode_agen'      => $dbAgen->kode_agen,
                'nama_agen'      => $dbAgen->nama_agen,
                'alamat'         => $alamat,
                'kota'           => $dbAgen->kota ?: '-',
                'kategori'       => $kategori,
                'kategori_label' => $kategoriLabel,
                'wilayah_kode'   => $wilayahKode,
                'wilayah_nama'   => $wilayahNama,
                'jurusan_kode'   => $jurusanKode ?: '-',
                'jurusan_nama'   => $jurusanNama,
                'telepon'        => trim((string) ($dbAgen->telepon ?? '')) ?: '-',
                'saldo_piutang'  => (float) $dbAgen->saldo_piutang,
                'status'         => $isNonAktif ? 'non-aktif' : 'aktif',
                'status_label'   => $isNonAktif ? 'Non-Aktif (Terkunci)' : 'Aktif',
            ];
        })->values();
    }

    /**
     * Helper lookup Faktur Sirkulasi berdasarkan nomor faktur untuk integrasi scan Kasir.
     */
    public function getFakturPayloadByNo(string $noFaktur): ?array
    {
        $fakturBulanan = SirkulasiFakturBulanan::where('no_faktur', $noFaktur)->first();
        if ($fakturBulanan) {
            $agen = Agen::find($fakturBulanan->agen_id);
            return [
                'app'             => 'SI-KABARPRIANGAN',
                'tipe'            => 'FAKTUR_SIRKULASI',
                'sumber'          => 'sirkulasi',
                'no_faktur'       => $fakturBulanan->no_faktur,
                'faktur'          => $fakturBulanan->no_faktur,
                'nama_agen'       => $fakturBulanan->nama_agen,
                'kode_agen'       => $fakturBulanan->kode_agen,
                'penjualan_masuk' => (float) $fakturBulanan->total_tagihan_bersih,
                'harga_bayar'     => (float) $fakturBulanan->total_tagihan_bersih,
                'total_tagihan'   => (float) $fakturBulanan->total_tagihan_bersih,
                'total_penjualan' => (float) $fakturBulanan->total_tagihan_bersih,
                'terjual_eks'     => (int) $fakturBulanan->oplah_bersih,
                'nett_sales'      => (int) $fakturBulanan->oplah_bersih,
                'kirim_eks'       => (int) $fakturBulanan->total_oplah_kirim,
                'retur_eks'       => (int) $fakturBulanan->total_retur_eks,
                'harga_satuan'    => (float) $fakturBulanan->tarif_per_eks,
                'saldo_piutang'   => (float) $fakturBulanan->sisa_piutang,
                'customer'        => $fakturBulanan->nama_agen,
                'alamat'          => $agen ? $agen->alamat : '',
                'telepon'         => $agen ? $agen->telepon : '',
                'wilayah'         => $agen ? ($agen->wilayah ?? '') : '',
                'jurusan'         => $agen ? ($agen->rute_kode ?? '') : '',
                'kategori'        => 'sirkulasi',
                'status'          => $fakturBulanan->status_pembayaran === 'lunas' ? 'lunas' : 'belum_bayar',
                'periode'         => $fakturBulanan->periode_bulan,
                'ringkasan_kasir' => "FAKTUR: {$fakturBulanan->no_faktur} | AGEN: {$fakturBulanan->nama_agen} | TAGIHAN BERSIH: Rp " . number_format($fakturBulanan->total_tagihan_bersih, 0, ',', '.') . " ({$fakturBulanan->oplah_bersih} EKS NETTO)",
                'keterangan'      => "Tagihan Sirkulasi Koran Bulanan {$fakturBulanan->periode_bulan} Netto Rp " . number_format($fakturBulanan->total_tagihan_bersih, 0, ',', '.'),
                'rincian_pesanan' => [
                    [
                        'item'     => "Koran Harian Kabar Priangan ({$fakturBulanan->oplah_bersih} eks netto)",
                        'qty'      => $fakturBulanan->oplah_bersih,
                        'harga'    => $fakturBulanan->tarif_per_eks,
                        'subtotal' => $fakturBulanan->total_tagihan_bersih,
                    ],
                ],
                'api_url'         => url('/api/faktur/' . rawurlencode($fakturBulanan->no_faktur)),
            ];
        }

        $daftarAgen = $this->getDaftarAgen();
        if (preg_match('/FKT-SRK-(\d{4})(\d{2})-(\d+)/', $noFaktur, $matches)) {
            $tahun = $matches[1];
            $bulan = $matches[2];
            $idAgen = (int) $matches[3];
            $bulanPilihan = "{$tahun}-{$bulan}";

            $agen = $daftarAgen->firstWhere('id', $idAgen);
            if ($agen) {
                $cfg = $this->getConfig();
                $hargaLangganan = (int) ($cfg['harga_langganan'] ?? 3000);
                $hargaEceran = (int) ($cfg['harga_eceran'] ?? 3000);
                $bStart = Carbon::parse($bulanPilihan . '-01')->startOfMonth()->toDateString();
                $bEnd = Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString();
                $agg = Schema::hasTable('sirkulasi_jatah_harians')
                    ? SirkulasiJatahHarian::where('agen_id', $agen->id)
                        ->whereBetween('tanggal', [$bStart, $bEnd])
                        ->selectRaw('COALESCE(SUM(langganan),0) as l, COALESCE(SUM(konsinyasi),0) as k, COALESCE(SUM(pengenalan),0) as p, COALESCE(SUM(gratis),0) as g')
                        ->first()
                    : null;
                $l = (int) ($agg->l ?? 0);
                $k = (int) ($agg->k ?? 0);
                $p = (int) ($agg->p ?? 0);
                $g = (int) ($agg->g ?? 0);
                $kirim = $l + $k + $p + $g;
                $nett = $l + $k;
                $retur = 0;
                $nilaiTagihan = ($l * $hargaLangganan) + ($k * $hargaEceran);
                $harga = $nett > 0 ? round($nilaiTagihan / $nett, 2) : $hargaEceran;

                return [
                    'app'             => 'SI-KABARPRIANGAN',
                    'tipe'            => 'FAKTUR_SIRKULASI',
                    'sumber'          => 'sirkulasi',
                    'no_faktur'       => $noFaktur,
                    'faktur'          => $noFaktur,
                    'nama_agen'       => $agen->nama_agen,
                    'kode_agen'       => $agen->kode_agen,
                    'penjualan_masuk' => (float) $nilaiTagihan,
                    'harga_bayar'     => (float) $nilaiTagihan,
                    'total_tagihan'   => (float) $nilaiTagihan,
                    'total_penjualan' => (float) $nilaiTagihan,
                    'terjual_eks'     => $nett,
                    'nett_sales'      => $nett,
                    'kirim_eks'       => $kirim,
                    'retur_eks'       => $retur,
                    'harga_satuan'    => $harga,
                    'saldo_piutang'   => (float) $agen->saldo_piutang,
                    'customer'        => $agen->nama_agen,
                    'alamat'          => $agen->alamat,
                    'telepon'         => $agen->telepon,
                    'wilayah'         => $agen->wilayah_nama,
                    'jurusan'         => $agen->jurusan_nama,
                    'kategori'        => 'sirkulasi',
                    'status'          => $agen->status === 'aktif' ? 'belum_bayar' : 'terkunci',
                    'periode'         => $bulanPilihan,
                    'ringkasan_kasir' => "FAKTUR: {$noFaktur} | AGEN: {$agen->nama_agen} | PENJUALAN MASUK: Rp " . number_format($nilaiTagihan, 0, ',', '.') . " ({$nett} EKS TERJUAL)",
                    'keterangan'      => "Penjualan koran masuk sebesar Rp " . number_format($nilaiTagihan, 0, ',', '.') . " ({$nett} eks)",
                    'rincian_pesanan' => [
                        [
                            'item'     => "Koran Harian Kabar Priangan ({$nett} eks)",
                            'qty'      => $nett,
                            'harga'    => $harga,
                            'subtotal' => $nilaiTagihan,
                        ],
                    ],
                    'api_url'         => url('/api/faktur/' . rawurlencode($noFaktur)),
                ];
            }
        }

        return null;
    }

    /**
     * Ambil map jatah harian per agen dari database permanen `sirkulasi_jatah_harians`
     * (dengan fallback otomatis ke Cache agar kompatibel dengan data sementara).
     */
    public static function getJatahHarianMap(string $tanggal): array
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $map = Cache::get('jatah_harian_' . $cleanDate, []);
        if (!is_array($map)) {
            $map = [];
        }

        if (Schema::hasTable('sirkulasi_jatah_harians')) {
            $rows = SirkulasiJatahHarian::whereDate('tanggal', $cleanDate)->get();
            foreach ($rows as $row) {
                $map[$row->agen_id] = [
                    'langganan'  => (int) $row->langganan,
                    'konsinyasi' => (int) $row->konsinyasi,
                    'gratis'     => (int) $row->gratis,
                    'pengenalan' => (int) $row->pengenalan,
                ];
            }
        }

        return $map;
    }

    /**
     * Simpan map jatah harian ke database permanen `sirkulasi_jatah_harians` sekaligus sinkron ke Cache.
     */
    public static function saveJatahHarianMap(string $tanggal, array $map, ?int $userId = null): void
    {
        $cleanDate = Carbon::parse($tanggal)->toDateString();
        $uid = $userId ?? (auth()->id() ?? null);

        if (Schema::hasTable('sirkulasi_jatah_harians')) {
            foreach ($map as $agenId => $row) {
                if (!is_numeric($agenId) || !is_array($row)) {
                    continue;
                }
                SirkulasiJatahHarian::updateOrCreate(
                    [
                        'tanggal' => $cleanDate,
                        'agen_id' => (int) $agenId,
                    ],
                    [
                        'langganan'  => max(0, (int) ($row['langganan'] ?? 0)),
                        'konsinyasi' => max(0, (int) ($row['konsinyasi'] ?? 0)),
                        'gratis'     => max(0, (int) ($row['gratis'] ?? 0)),
                        'pengenalan' => max(0, (int) ($row['pengenalan'] ?? 0)),
                        'updated_by' => $uid,
                    ]
                );
            }
        }

        Cache::put('jatah_harian_' . $cleanDate, $map, now()->addDays(30));
    }
}
