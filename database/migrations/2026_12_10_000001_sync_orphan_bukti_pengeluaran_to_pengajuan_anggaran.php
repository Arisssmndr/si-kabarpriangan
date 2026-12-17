<?php

use App\Models\BuktiPengeluaran;
use App\Models\PengajuanAnggaran;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('bukti_pengeluarans') || !\Illuminate\Support\Facades\Schema::hasTable('pengajuan_anggaran')) {
            return;
        }

        $master21 = BuktiPengeluaran::getMaster21Bidang();

        DB::transaction(function () use ($master21): void {
            $orphans = BuktiPengeluaran::whereNull('pengajuan_anggaran_id')
                ->orderBy('id')
                ->get();

            foreach ($orphans as $bp) {
                $rawDiv = strtolower(trim((string) ($bp->kode_bagian ?: $bp->divisi ?: '')));
                $matched = null;

                foreach ($master21 as $kode => $info) {
                    if (
                        strtolower($kode) === $rawDiv
                        || strtolower($info['slug']) === $rawDiv
                        || strtolower($info['nama']) === $rawDiv
                        || str_contains(strtolower($info['nama_lengkap']), $rawDiv)
                    ) {
                        $matched = $info;
                        break;
                    }
                }

                $kodeBagian = $bp->kode_bagian ?: ($matched['kode'] ?? '05');
                $divisiSlug = $matched['slug'] ?? ($rawDiv !== '' ? $rawDiv : 'keuangan');

                $paStatus = match ($bp->status) {
                    'dicairkan_kasir', 'cair' => 'cair',
                    'ditolak', 'rejected'     => 'rejected',
                    'approved'                => 'approved',
                    default                   => 'pending',
                };

                $nominalDiajukan = (float) ($bp->nominal_pengajuan ?: $bp->nominal_acc ?: 0);
                $nominalDisetujui = in_array($paStatus, ['approved', 'cair'], true)
                    ? (float) ($bp->nominal_acc ?: $nominalDiajukan)
                    : null;

                $tanggalPengajuan = $bp->tanggal_pengajuan
                    ? Carbon::parse($bp->tanggal_pengajuan)->toDateString()
                    : ($bp->created_at ? Carbon::parse($bp->created_at)->toDateString() : now()->toDateString());

                $tanggalCair = $paStatus === 'cair'
                    ? ($bp->dicairkan_at ? Carbon::parse($bp->dicairkan_at)->toDateString() : $tanggalPengajuan)
                    : null;

                $baseNo = 'ANG-' . preg_replace('/[^A-Za-z0-9]/', '', (string) ($bp->no_bp ?: ('BP' . $bp->id)));
                $noPengajuan = $baseNo;
                $suffix = 1;
                while (PengajuanAnggaran::where('no_pengajuan', $noPengajuan)->exists()) {
                    $noPengajuan = $baseNo . '-' . $suffix;
                    $suffix++;
                }

                $pengajuan = PengajuanAnggaran::create([
                    'no_pengajuan'      => $noPengajuan,
                    'divisi'            => $divisiSlug,
                    'tanggal_pengajuan' => $tanggalPengajuan,
                    'nominal_diajukan'  => $nominalDiajukan,
                    'nominal_disetujui' => $nominalDisetujui,
                    'status'            => $paStatus,
                    'approved_by'       => $bp->approved_by,
                    'cair_by'           => $bp->dicairkan_oleh,
                    'tanggal_cair'      => $tanggalCair,
                    'keterangan'        => $bp->keperluan ?: ('Pengajuan BP ' . $bp->no_bp),
                    'created_by'        => $bp->approved_by ?: 1,
                ]);

                $bp->pengajuan_anggaran_id = $pengajuan->id;
                if (empty($bp->kode_bagian)) {
                    $bp->kode_bagian = $kodeBagian;
                }
                if (empty($bp->nominal_pengajuan) && $nominalDiajukan > 0) {
                    $bp->nominal_pengajuan = $nominalDiajukan;
                }
                if (is_null($bp->nominal_acc)) {
                    $bp->nominal_acc = $nominalDisetujui ?? 0;
                }
                $bp->save();
            }
        });
    }

    public function down(): void
    {
        // Backfill data migration intentionally preserves linked records cleanly.
    }
};
