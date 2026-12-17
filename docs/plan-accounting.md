# PLAN: Rancangan & Penyempurnaan Role Accounting (SiKAPRI)
## General Ledger • Sub-Ledger Iklan & Sirkulasi • Integrasi Kasir, Faktur & Buka Data

**Versi:** 1.1  
**Tanggal:** 03 Desember 2026  
**Status:** ✅ **Prioritas 1, Prioritas 2, & Hybrid Enterprise Kasir/Sirkulasi DB Diterapkan** *(Sisa: rekonsiliasi FO `pembayaran_iklans` & aktivasi cron server produksi)*

---

## 1. Tujuan & Prinsip Arsitektur Akuntansi

Dokumen ini menjadi cetak biru teknis (*engineering & accounting blueprint*) untuk merancang, mengaudit, dan menyempurnakan seluruh alur kerja pada **Role Accounting** di Sistem Informasi Kabar Priangan (**SiKAPRI**).

### 1.1 Prinsip Dasar (Standar Industri Media & PSAK 72)
1. **Pemisahan Sub-Ledger vs General Ledger (*Segregation of Duties*)**:
   - Divisi operasional (**Iklan**, **Sirkulasi**, **Kasir**) menginput transaksi harian ke tabel **Sub-Ledger** masing-masing (`transaksi_koran`, `transaksi_onlines`, `transaksi_priangans`, `paket_iklans`, `kas_masuks`, `kas_keluars`), **tidak** langsung menulis ke Buku Besar (`jurnal_umums`).
   - **General Ledger (`JurnalUmum` & `JurnalUmumDetail`)** hanya dibentuk oleh modul Accounting (via tombol manual terotorisasi atau background scheduler pasca Cut-Off).
2. **Pengakuan Pendapatan Pasca Cut-Off (PSAK 72)**:
   - Order iklan diakui menjadi pendapatan & piutang di GL setelah **Jam Cut-Off** operasional dinamis (`SistemConfig::getJamCutoff()`) tercapai atau tanggal muat/tayang selesai — bukan saat loket baru membuat draft order yang masih bisa diedit/dibatalkan.
3. **Immutable Ledger (*No Hard-Delete / No Silent Edit*)**:
   - Jurnal GL berstatus `posted` tidak boleh diedit atau dihapus diam-diam. Setiap koreksi setelah jurnal terbentuk wajib melalui **Buka Data (`MemoUnlock`)**, **Jurnal Pembalik (`AccountingService::reverseJurnal`)**, atau **Nota Kredit (`KoreksiPiutang`)** yang tercatat di `AuditLogAkuntansi`.
4. **Satu Pintu Data Final untuk Modul Faktur**:
   - Data tagihan/pelunasan yang tampil di modul **Faktur (`Keuangan/FakturController`)** harus berasal dari data yang **sudah ditarik Accounting (`is_pulled_akuntansi = true`)** dan **tidak sedang dibuka kembali** oleh Accounting.

---

## 2. Alur Kunci: Buka Data Kasir / Iklan $\leftrightarrow$ Penahanan di Faktur $\leftrightarrow$ Tutup Ulang & Tarik Terbaru

Berdasarkan ketentuan operasional tim Accounting Kabar Priangan:
> *"Jika data di Kasir sedang dibuka oleh Accounting (`Buka Data`), maka data terkait di modul Faktur tidak muncul / ditahan sementara karena sedang dalam revisi oleh Accounting. Setelah Kasir selesai memperbaiki lalu **Tutup Kas Ulang**, dan Accounting melakukan **Tarik Ulang**, maka data di Faktur dan General Ledger otomatis ter-update dengan angka terbaru."*

### 2.1 Diagram Siklus End-to-End

```mermaid
flowchart TD
    A["1. Kondisi Normal: Shift Kasir CLOSED & Sudah Ditarik Accounting<br/>(is_pulled_accounting=true, Faktur.is_pulled_akuntansi=true)"] --> B["Data tampil normal & final di Modul Faktur + GL Posted"]
    B --> C["2. Ada Kesalahan Input di Kasir/Iklan -> Pengajuan Buka Data (MemoUnlock)<br/>Atau Accounting menyetujui Re-Open Shift Kasir"]
    C --> D["3. Eksekusi Buka Data oleh Accounting:<br/>- Jurnal GL lama tanggal tsb di-Reverse (reverseJurnal)<br/>- KasMasuk/KasKeluar: is_closed=false, is_pulled_accounting=false<br/>- Faktur terkait: is_pulled_akuntansi=false<br/>- LogHitungAkuntansi: status='batal_dibuka'<br/>- MemoUnlock: status='OPEN', status_akuntansi='APPROVED'"]
    D --> E["4. Dampak ke Modul Faktur:<br/>Faktur tanggal/shift yang sedang OPEN disembunyikan/ditahan dari antrean Faktur & Inkaso<br/>(Status internal: Sedang Dibuka oleh Accounting)"]
    E --> F["5. Kasir/Iklan Melakukan Perbaikan Data:<br/>Edit nominal/metode bayar, void kwitansi salah, atau revisi faktur"]
    F --> G["6. Kasir Tutup Kas Ulang (prosesClosing):<br/>- ShiftKasir.status='closed'<br/>- KasMasuk/KasKeluar: is_closed=true, status_tarik_akunting=true<br/>- MemoUnlock terkait Kasir otomatis ditutup (status='CLOSED')"]
    G --> H["7. Accounting Melakukan Tarik Ulang:<br/>- Hitung Penjualan &/atau Hitung Pembayaran pada tanggal tsb<br/>- Sinkronisasi ulang Faktur (FakturSyncService) dgn nilai terbaru<br/>- Set Faktur.is_pulled_akuntansi=true & KasMasuk.is_pulled_accounting=true<br/>- Posting Jurnal GL baru dengan nominal terbaru"]
    H --> I["8. Data Terbaru Kembali Tampil di Modul Faktur & Laporan Keuangan"]
```

### 2.2 Aturan State & Database per Tahap

| Tahap | `ShiftKasir.status` | `MemoUnlock.status` | `KasMasuk.is_pulled_accounting` | `Faktur.is_pulled_akuntansi` | Tampil di Modul Faktur (`FakturController`)? | Status GL (`JurnalUmum`) |
|---|---|---|---|---|---|---|
| **Sebelum Tutup / Belum Ditarik** | `open` | — | `false` | `false` | **Tidak Tampil** *(menunggu cut-off / closing & tarik Accounting)* | Belum ada |
| **Normal (Sudah Ditarik)** | `closed` | `CLOSED` / tidak ada | `true` | `true` | **Tampil** *(data final terverifikasi)* | `posted` |
| **Sedang Dibuka Accounting** | `open` *(re-open)* | `OPEN` (`APPROVED`) | `false` | `false` | **Tidak Tampil / Ditahan** *(sedang dibuka oleh Accounting)* | Jurnal lama sudah di-`reverseJurnal` |
| **Sudah Tutup Ulang (Belum Tarik Ulang)** | `closed` | `CLOSED` | `false` | `false` | **Belum Tampil** *(siap ditarik ulang oleh Accounting)* | Menunggu tarik ulang |
| **Sudah Ditarik Ulang** | `closed` | `CLOSED` | `true` | `true` | **Tampil dengan Data Terbaru** | `posted` *(jurnal baru sesuai revisi)* |

### 2.3 Detail Perilaku di Setiap Role Terkait

1. **Di Role Accounting (`KartuIklanController`, `KartuSirkulasiController`, `AccountingService`)**:
   - **Persetujuan Buka Data Kasir (`setujuiBukaKembaliKas` / menu `Buka Data`)**:
     - Saat Accounting menyetujui pembukaan kembali kas tanggal $T$ (yang sebelumnya sudah ditarik), sistem **otomatis menjalankan unpull**:
       - Me-reverse seluruh `JurnalUmum` terkait tanggal $T$ yang belum memiliki `reversed_by_jurnal_id` (sumber `'kasir'` / `'sirkulasi'` pembayaran).
       - Mengubah `LogHitungAkuntansi` (`pembayaran_iklan` / `pembayaran_sirkulasi` tanggal $T$) menjadi `status = 'batal_dibuka'`.
       - Mengeset `KasMasuk.is_pulled_accounting = false` dan `Faktur.is_pulled_akuntansi = false` untuk faktur-faktur pada shift/tanggal tersebut.
   - **Penarikan Ulang Setelah Tutup Kas**:
     - Karena `LogHitungAkuntansi` berstatus `'batal_dibuka'` (bukan `'sukses'`), fungsi `LogHitungAkuntansi::sudahDihitung(...)` otomatis mengembalikan `false`.
     - Accounting bisa langsung menekan **Hitung & Posting** ulang pada tanggal $T$.
     - Saat proses tarik ulang berjalan, sistem mengambil data `KasMasuk` dan `Transaksi*` **terbaru** (setelah diedit/void oleh Kasir), memperbarui `Faktur` via `FakturSyncService` dan `is_pulled_akuntansi = true`, serta membentuk jurnal GL baru.
2. **Di Role Kasir (`KasirController`)**:
   - Selama shift dibuka kembali (`is_closed = false`, `MemoUnlock.status = 'OPEN'`), Kasir dapat melakukan koreksi/edit/void melalui menu `utilitasKoreksi`.
   - Saat Kasir menekan **Tutup Kas Harian (`prosesClosing`)**, sistem:
     - Menghitung ulang total KI, KO, saldo teoritis, dan fisik laci berdasarkan data revisi terbaru.
     - Mengunci kembali shift (`status = 'closed'`), `KasMasuk`/`KasKeluar` (`is_closed = true`, `status_tarik_akunting = true`).
     - Menutup otomatis `MemoUnlock` (`tujuan_divisi = 'kasir'`) pada tanggal shift tersebut menjadi `status = 'CLOSED'`, `ditutup_kembali_pada = now()`.
3. **Di Role Keuangan / Faktur (`Keuangan/FakturController`)**:
   - `FakturController::index()` dan `FakturController::sirkulasiIndex()` wajib menambahkan filter dasar:
     - Hanya menampilkan faktur yang `is_pulled_akuntansi = true` (sudah ditarik Accounting), **DAN**
     - Mengecualikan faktur yang tanggal/referensinya sedang dalam status **Buka Data (`MemoUnlock` `OPEN` untuk `tujuan_divisi IN ['iklan', 'sirkulasi', 'kasir']`)** atau shift kasir-nya sedang re-open.
   - *(Opsional UI)*: Tampilkan banner informasi di halaman Faktur jika ada tanggal yang sedang dibuka Accounting (*"Data tanggal dd/mm/yyyy sedang dibuka oleh Accounting untuk koreksi Kasir/Iklan dan akan tampil kembali setelah ditutup ulang & ditarik"*).
   - Catatan: Pastikan saat `FakturController` mengupdate piutang dari proses penagihan/inkaso atau stok opname, data yang ditahan tidak ikut tercetak dalam Surat Tugas Penagihan Inkaso baru.

---

## 3. Arsitektur Menu & Cakupan Kerja Role Accounting

Seluruh menu di sidebar Accounting mengikuti standar UI/UX [`docs/style.md`](file:///d:/My%20Projects/KKI/si-kabarapriangan/docs/style.md) (Palet 60-30-10, header KOP logo KP, toolbar filter 1 baris `sm:col-span-12`, tabel `whitespace-nowrap` + `tabular-nums`):

| Kelompok Menu | Halaman & Rute | Sumber Data Utama | Output Jurnal GL / Efek |
|---|---|---|---|
| **Dashboard** | `accounting.dashboard` | `JurnalUmum` posted + Summary unpulled Sub-Ledger | Monitoring antrean unpulled & KPI real-time |
| **Kartu Iklan** | `accounting.iklan.hitung-penjualan` | `TransaksiKoran`, `TransaksiOnline`, `TransaksiPriangan` | Debet Piutang/Uang Muka, Kredit PPN 11% + Pendapatan per Kanal |
| | `accounting.iklan.hitung-pembayaran` | `KasMasuk` (`kode_bagian='01'` / `tipe_transaksi='iklan'`) | Debet Kas/Bank + Pajak, Kredit Piutang Iklan *(wajib Shift Closed)* |
| | `accounting.iklan.koreksi` | `KoreksiPiutang` (`jenis='iklan'`) | Nota Kredit (CN-IKL): Debet Kontra Pendapatan + PPN, Kredit Piutang |
| | `accounting.iklan.buka-data` | `MemoUnlock` (Iklan & Kasir) | Approval/Penolakan Buka Data, Unpull & Reversal GL |
| | `accounting.iklan.belanja` | `TransaksiKoran` & sub-ledger klien | Riwayat belanja & status piutang per pemasang |
| **Kartu Sirkulasi** | `accounting.sirkulasi.saldo-awal` | `Agen` | Penetapan & audit saldo awal piutang agen |
| | `accounting.sirkulasi.hitung-penjualan` | `Agen` + `SistemConfig` + Data Harian Sirkulasi | Debet Piutang Sirkulasi, Kredit Pendapatan Sirkulasi |
| | `accounting.sirkulasi.hitung-pembayaran` | `KasMasuk` (`kode_bagian='02'` / `tipe_transaksi='sirkulasi'`) | Debet Kas/Bank, Kredit Piutang Sirkulasi *(wajib Shift Closed)* |
| | `accounting.sirkulasi.koreksi` | `SirkulasiRetur` & `KoreksiPiutang` | Retur fisik BAPR & CN-SIR |
| | `accounting.sirkulasi.faktur-bulanan` | `SirkulasiFakturBulanan` + `Faktur` | Konsolidasi tagihan bulanan agen netto pasca retur |
| | `accounting.sirkulasi.buka-data` | `MemoUnlock` (Sirkulasi) | Otorisasi buka data jatah harian sirkulasi |
| | `accounting.sirkulasi.agen` | `Agen` | Master data agen, kategori, wilayah, rute, plafon |
| **Laporan Sub-Ledger** | `accounting.cetak.iklan` / `sirkulasi` | Sub-Ledger Iklan, Pembayaran, & Sirkulasi | Cetak laporan rincian sub-ledger |
| **Beban & Kas** | `accounting.beban.verifikasi` | `KasKeluar` aktif (non mutasi/tax-offset) | Verifikasi BKK kasir $\rightarrow$ Debet Beban COA, Kredit Kas/Bank |
| | `accounting.beban.mutasi-bank` | `RekonsiliasiBank` & GL Kas/Bank | Rekonsiliasi rekening koran BCA/BJB, biaya admin & jasa giro |
| | `accounting.beban.akrual` | `VendorTagihan` & `VendorPembayaran` | Akrual beban & hutang usaha AP (`2.00.05...`) |
| | `accounting.beban.aset-tetap` | `AsetTetap` | Register aset & posting penyusutan bulanan |
| | `accounting.beban.anggaran` | `PengajuanAnggaran` / RAB | Monitoring realisasi anggaran vs GL |
| **General Ledger** | `accounting.gl.jurnal`, `buku-besar`, `neraca-lajur`, `memorial` | `JurnalUmum` & `JurnalUmumDetail` | Jurnal Umum, Buku Besar per COA, Neraca Lajur, Jurnal Memorial |
| **Laporan Keuangan** | `accounting.laporan.laba-rugi`, `neraca`, `arus-kas`, `ekuitas`, `rincian-beban` | `JurnalUmum` (`status='posted'` ) | Laporan Keuangan resmi berbasis 100% GL |
| **Pengaturan** | `accounting.pengaturan.coa`, `mapping`, `tutup-buku`, `audit-log`, `memo.history` | `AkunPerkiraan`, `AccountingAccountMapping`, `PeriodeAkuntansi`, `AuditLogAkuntansi` | Master COA 7 segmen, mapping otomatis, tutup buku bulanan, jejak audit |

---

## 4. Rencana Pengerjaan & Perbaikan Teknis (*Actionable Backlog*)

Berikut daftar pekerjaan terurut prioritas untuk menyempurnakan Role Accounting berdasarkan audit codebase terkini:

### Prioritas 1 (Kritis — Sinkronisasi Buka Data Kasir $\leftrightarrow$ Faktur $\leftrightarrow$ Tarik Ulang)
- [x] **1.1. Filter & Hold Faktur di `Keuangan/FakturController` saat Data Dibuka Accounting**
  - File target: `app/Http/Controllers/Keuangan/FakturController.php` (`index`, `sirkulasiIndex`, `sirkulasiSusulan`, `cariFakturIklan`, `store`).
  - Implementasi:
    - Guard penahanan otomatis (`applyAccountingHoldGuard()`) menyembunyikan faktur pada tanggal dengan `MemoUnlock OPEN` (`APPROVED`), `ShiftKasir` yang sedang di-reopen (`approved`), atau tanggal `batal_dibuka` (`is_pulled_akuntansi = false`), serta menampilkan banner notifikasi pada `pages/keuangan/faktur/index.blade.php`.
- [x] **1.2. Auto-Unpull & Reversal Saat Accounting Menyetujui Re-Open Kasir (`setujuiBukaKembaliKas`)**
  - File target: `app/Http/Controllers/KasirController.php` (`setujuiBukaKembaliKas`), `app/Services/AccountingService.php` (`unpullPembayaranByDate()`).
  - Implementasi:
    - Saat Accounting menyetujui buka kembali shift kasir tanggal $T$, jurnal GL pembayaran lama otomatis di-reverse, `LogHitungAkuntansi` menjadi `'batal_dibuka'`, `KasMasuk.is_pulled_accounting = false`, dan `Faktur.is_pulled_akuntansi = false`.
- [x] **1.3. Auto-Close `MemoUnlock` Kasir Saat Kasir Tutup Kas Ulang (`prosesClosing`)**
  - File target: `app/Http/Controllers/KasirController.php` (`prosesClosing`, `updateTransaksi`, `voidTransaksi`).
  - Implementasi:
    - Saat `prosesClosing()` dijalankan, seluruh `MemoUnlock` `tujuan_divisi = 'kasir'` yang `OPEN` otomatis ditutup (`CLOSED`) dan `edit/void` Kasir otomatis menyinkronkan `Faktur` & `SirkulasiFakturBulanan`.
- [x] **1.4. Tarik Ulang (`Hitung Pembayaran` / `Hitung Penjualan`) Meng-update Faktur dengan Data Terbaru**
  - File target: `app/Services/AccountingService.php` (`prosesHitungPembayaranIklan()`, `prosesHitungPembayaranSirkulasi()`, `syncFakturFromLatestSource()`), `app/Console/Commands/AutoTarikPembayaranKasir.php` (Hybrid schedule setiap 5 menit di `routes/console.php`).
  - Implementasi:
    - Mendukung Hybrid (otomatis pasca Tutup Kas via scheduler maupun manual klik), menyinkronkan angka terbaru `Faktur` dan mengembalikan `is_pulled_akuntansi = true`.
- [x] **1.5. Integrasi Pengajuan Buka Data Kasir di Menu Buka Data Accounting**
  - File target: `app/Http/Controllers/Accounting/KartuIklanController.php` (`iklanBukaData`, `prosesIklanBukaData`) & `resources/views/pages/accounting/iklan/buka_data.blade.php`.
  - Implementasi:
    - `MemoUnlock` Kasir tampil dengan badge `Kasir` dan memicu buka shift + `unpullPembayaranByDate()` saat disetujui; Memo Iklan juga memicu `unpullPenjualanIklanByDate()` jika penjualan tanggal tsb sudah ditarik.

### Prioritas 2 (Akurasi Data Penjualan, Pembayaran & Pajak di GL)
- [x] **2.1. Perbaikan Query Tanggal Fallback `TransaksiOnline` & `TransaksiPriangan`**
  - File target: `app/Http/Controllers/Accounting/KartuIklanController.php` & `app/Services/AccountingService.php` — memakai `whereNull('tanggal_muat...')` sebelum fallback `tanggal_transaksi`.
- [x] **2.2. Pemisahan Akun Pajak Instansi WAPU (PPN 11% vs PPh 23 2%) & Guard `is_tax_offset`**
  - File target: `app/Services/AccountingService.php` (`prosesHitungPembayaranIklan()` memisah `potongan_ppn` ke `ppn_keluaran` dan `potongan_pph23` ke `piutang_pph23`; `kasKeluarBebanAktif()` mengecualikan `is_tax_offset = true`).
- [x] **2.3. Tambah Filter `QRIS` di Halaman Hitung Pembayaran Iklan & Sirkulasi**
  - File target: `KartuIklanController.php`, `KartuSirkulasiController.php`, `hitung_pembayaran.blade.php` (Iklan & Sirkulasi).

### Prioritas 3 (Kepatuhan PSAK 72, Persistensi Sirkulasi & Operasional Scheduler)
- [x] **3.1. Sinkronisasi Pengakuan Uang Muka Iklan (PSAK 72) antara UI & Jurnal GL**
  - Implementasi: Pembayaran iklan sebelum penjualan muat ditarik GL mengkredit `uang_muka_iklan` (`2.00.01...`), lalu otomatis direklasifikasi (`Dr. uang_muka_iklan`) saat `prosesHitungPenjualanIklan()` dijalankan pada tanggal muat.
- [ ] **3.2. Rekonsiliasi Jalur Pembayaran Loket Iklan (`pembayaran_iklans`) dengan `kas_masuks`**
  - Masalah: Pembayaran DP/tunai yang diinput lewat Front Office Iklan (`TransaksiKoranController` / `PaketIklanController` / `PembayaranIklanController`) masuk ke `pembayaran_iklans`, sedangkan menu `hitung-pembayaran` Accounting membaca `kas_masuks`.
  - Solusi: Standarisasi agar setiap penerimaan uang tunai/transfer terhubung ke Kasir (`kas_masuks`) atau buat rekonsiliasi/validasi otomatis antara `pembayaran_iklans` dan `kas_masuks` agar tidak ada uang masuk yang terlewat dari GL.
- [x] **3.3. Persistensi Database untuk Jatah Harian Sirkulasi (Pengganti Cache 30 Hari)**
  - File target: Migrasi `sirkulasi_jatah_harians`, model `SirkulasiJatahHarian`, `SirkulasiDataService::getJatahHarianMap()` / `saveJatahHarianMap()`, `JatahEditController`, `JatahCopyController`, `AccountingService`, `KartuSirkulasiController`, serta perbaikan `SirkulasiDataService::getLockReasonTanggalJatah()` ke tabel `log_hitung_akuntansi`.
- [ ] **3.4. Aktivasi Scheduler Cron Server Produksi**
  - Pastikan task scheduler server menjalankan `php artisan schedule:run` setiap menit agar command `accounting:auto-tarik-penjualan-iklan`, `accounting:auto-tarik-pembayaran-kasir`, dan `sirkulasi:auto-tutup-harian` berjalan otomatis di server produksi.

---

## 5. Skenario Pengujian (*Feature Test Plan*)

Untuk memastikan rancangan Buka Data Kasir $\leftrightarrow$ Faktur $\leftrightarrow$ Tarik Ulang berjalan tanpa cacat, siapkan/perluas pengujian otomatis (`tests/Feature/`):
1. **Test Buka Data Kasir Menyembunyikan Faktur**:
   - Kondisi awal: Faktur A tanggal `T` sudah ditarik Accounting (`is_pulled_akuntansi = true`), `ShiftKasir` closed, jurnal GL posted, Faktur A tampil di `route('keuangan.faktur.index')`.
   - Accounting menyetujui buka kembali shift kasir tanggal `T` (`setujuiBukaKembaliKas`).
   - Ekspektasi: Jurnal GL lama berstatus memiliki `reversed_by_jurnal_id`, `Faktur.is_pulled_akuntansi = false`, dan Faktur A **tidak muncul** di `route('keuangan.faktur.index')`.
2. **Test Tutup Ulang & Tarik Ulang Memperbarui Data di Faktur & GL**:
   - Kasir mengedit nominal pembayaran / void transaksi di shift yang terbuka, lalu menjalankan `prosesClosing`.
   - Ekspektasi: `MemoUnlock` kasir berubah menjadi `CLOSED`, `ShiftKasir` kembali `closed`.
   - Accounting menjalankan `prosesIklanHitungPembayaran` pada tanggal `T`.
   - Ekspektasi: Jurnal GL baru terbentuk dengan nominal revisi terbaru, `Faktur.is_pulled_akuntansi = true`, dan Faktur A **muncul kembali** di Modul Faktur dengan total terbayar & sisa piutang terbaru.
3. **Test Anti-Double-Count Online & TV + Pemisahan Pajak WAPU**:
   - Transaksi Online/TV dengan `tanggal_transaksi != tanggal_muat` hanya tertarik 1 kali pada `tanggal_muat`.
   - Transaksi WAPU mendebet `ppn_keluaran` + `piutang_pph23` secara terpisah dan `KasKeluar` `is_tax_offset = true` tidak tampil di `accounting.beban.verifikasi`.
