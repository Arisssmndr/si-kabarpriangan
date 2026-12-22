<?php

namespace Database\Seeders;

use App\Models\Agen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AgenAktifSirkulasiSeeder extends Seeder
{
    public function run(): void
    {
        $rawAgents = [
            // SENIN 07-12-2026 — WILAYAH KOTA TASIKMALAYA (sementara sesuai catatan kertas)
            ['nama_agen' => 'SARIKSA AGENCY', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UAS SUJANA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'EDDI RUSWANDI', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UJANG RUSMANA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'ADE DAUD', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => "MAMAN SURYAMAN (AGEN 'PR')", 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'YAYAT/ACHDAT', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'ASEP/DL', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'HERLIANTO (TASIK)', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'HAMDANI D/A.TOKO IBU DEDEH', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'YANA SUPRIATNA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD CIPATUJAH', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD CISAYONG', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD RAJAPOLAH', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD CIAWI', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD PAGERAGEUNG', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD BOJONGGAMBIR', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD SINGAPARNA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD SUKARAJA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'ALI MUNAR', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'H.SAEFUL YAMIN/SUB SARIKSA AGC', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD PANCATENGAH', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD CIKATOMAS', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD PARUNGPONTENG', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD CULAMEGA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD SALOPA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD JATI WARAS', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD CINEAM', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD MANONJAYA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD MANGUNREJA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD LEUWISARI', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD PADAKEMBANG', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD SARIWANGI', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'UPTD SUKARATU', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'NAGA', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'AGEN YADI-CIAWI', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],
            ['nama_agen' => 'DIRUT/TU RSUD DR.SUKARJO TSM', 'wilayah' => 'Kota Tasikmalaya', 'kota' => 'Kota Tasikmalaya'],

            // SENIN 07-12-2026 & SELASA 08-12-2026 — WILAYAH GARUT
            ['nama_agen' => 'H.ASEP DAHYAN', 'wilayah' => 'Garut', 'kota' => 'Garut'],
            ['nama_agen' => 'DEPOT ECERAN GRT (UJANG)', 'wilayah' => 'Garut', 'kota' => 'Garut'],
            ['nama_agen' => 'ADAD HADIANSYAH', 'wilayah' => 'Garut', 'kota' => 'Garut'],
            ['nama_agen' => 'DENI PERMADI/CECEP ZAENAL A.', 'wilayah' => 'Garut', 'kota' => 'Garut'],

            // SENIN 07-12-2026 — WILAYAH CIAMIS
            ['nama_agen' => 'HASAN GUNADI', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'ENO', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'DEDE KARMAN', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'MUSA', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'KPRI HIBAR', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD CIKONENG', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD SINDANGKASIH', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD PAMARICAN', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD BANJARSARI', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD PURWADADI', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD CISAGA', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD CIJEUNGJING', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD RAJADESA', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD JATINAGARA', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD MANGUNJAYA', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD BAREGBEG', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD PANJALU', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD SUKAMANTRI', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD CIMERAK', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD CIHAURBEUTI', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD PANUMBANGAN', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD KAWALI', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD PANAWANGAN', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD KALIPUCANG', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD PANGANDARAN', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD CIJULANG', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD PARIGI', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD CIGUGUR', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD SIDAMULIH', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD SUKADANA', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD LUMBUNG', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'UPTD CIPAKU', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'DEDE NURMANTO', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'DIDI ABLEH', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'DESA-DESA KEC KAWALI', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'DESA-DESA KEC PANAWANGAN', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'DESA-DESA KEC PANJALU', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'MAMAN WASMAN', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],
            ['nama_agen' => 'KUSDAMAN', 'wilayah' => 'Ciamis', 'kota' => 'Ciamis'],

            // SENIN 07-12-2026 — WILAYAH BANJAR
            ['nama_agen' => 'DADAY / HERMAN', 'wilayah' => 'Banjar', 'kota' => 'Banjar'],
            ['nama_agen' => 'AYEP/ATO', 'wilayah' => 'Banjar', 'kota' => 'Banjar'],

            // SENIN 07-12-2026 & SELASA 08-12-2026 — WILAYAH SUMEDANG
            ['nama_agen' => 'DEPOT ECERAN WIL.SUMEDANG', 'wilayah' => 'Sumedang', 'kota' => 'Sumedang'],
            ['nama_agen' => 'BUDI SUPRIAWAN', 'wilayah' => 'Sumedang', 'kota' => 'Sumedang'],
            ['nama_agen' => 'MAMAT', 'wilayah' => 'Sumedang', 'kota' => 'Sumedang'],
            ['nama_agen' => 'DEDI GUNARDI', 'wilayah' => 'Sumedang', 'kota' => 'Sumedang'],
            ['nama_agen' => 'ODIK SODIKIN', 'wilayah' => 'Sumedang', 'kota' => 'Sumedang'],

            // SENIN 07-12-2026 — WILAYAH GRATIS
            ['nama_agen' => 'BUKTI IKLAN TASIK', 'wilayah' => 'Gratis', 'kota' => 'Kota Tasikmalaya'],
        ];

        // Deduplicate by uppercase nama_agen, then sort A-Z like school attendance
        $unique = collect($rawAgents)
            ->unique(fn ($item) => strtoupper(trim($item['nama_agen'])))
            ->sortBy(fn ($item) => strtoupper(trim($item['nama_agen'])), SORT_NATURAL)
            ->values();

        Schema::disableForeignKeyConstraints();
        DB::table('agens')->truncate();
        Schema::enableForeignKeyConstraints();

        foreach ($unique as $index => $row) {
            
            $seq = $index + 1;
            Agen::create([
                'kode_agen'     => 'AGN26' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'nama_agen'     => $row['nama_agen'],
                'kategori'      => '11',
                'rute_kode'     => '-',
                'wilayah'       => $row['wilayah'],
                'kota'          => $row['kota'],
                'alamat'        => '-',
                'telepon'       => '-',
                'saldo_piutang' => 0,
                'status'        => 'aktif',
            ]);
        }
    }
}
