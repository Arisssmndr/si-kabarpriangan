<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemoUnlock extends Model
{
    use HasFactory;

    protected $table = 'memo_unlocks';

    protected $fillable = [
        'tanggal_target',
        'nomor_memo',
        'kategori_urgensi',
        'nama_pemasang',
        'spesifikasi_iklan',
        'estimasi_nominal',
        'alasan',
        'catatan_akuntansi',
        'tujuan_divisi',
        'status_akuntansi',
        'diketahui_oleh',
        'dibuka_oleh_user_id',
        'direspon_oleh_user_id',
        'status',
        'dibuka_pada',
        'ditutup_kembali_pada',
        'diterima_akuntansi_pada',
        'ditolak_pada',
    ];

    protected $casts = [
        'tanggal_target'          => 'date',
        'estimasi_nominal'        => 'integer',
        'dibuka_pada'             => 'datetime',
        'ditutup_kembali_pada'    => 'datetime',
        'diterima_akuntansi_pada' => 'datetime',
        'ditolak_pada'            => 'datetime',
    ];

    public function dibukaOleh()
    {
        return $this->belongsTo(User::class, 'dibuka_oleh_user_id');
    }

    public function diresponOleh()
    {
        return $this->belongsTo(User::class, 'direspon_oleh_user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'dibuka_oleh_user_id');
    }

    public function getPeriodeAttribute(): string
    {
        return $this->tanggal_target ? \Carbon\Carbon::parse($this->tanggal_target)->format('Y-m-d') : '-';
    }

    // Compatibility accessors
    public function getNoMemoAttribute(): ?string
    {
        return $this->nomor_memo;
    }

    public function getAlasanBukaAttribute(): ?string
    {
        return $this->alasan;
    }

    public function getDiajukanOlehAttribute(): ?string
    {
        return $this->diketahui_oleh ?: 'User';
    }

    public function getStatusPersetujuanAttribute(): string
    {
        return $this->status ?: 'Disetujui';
    }

    /**
     * Generate Nomor Memo Digital Otomatis Standar Pers: MEMO/IKL/YYYY/MM/XXXX
     */
    public static function generateNomorMemo(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $prefix = "MEMO/IKL/{$year}/{$month}/";

        $lastMemo = self::where('nomor_memo', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($lastMemo && preg_match('/(\d{3,4})$/', $lastMemo->nomor_memo, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        while (self::where('nomor_memo', $candidate)->exists()) {
            $nextNumber++;
            $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Generate Nomor Memo Digital Otomatis Standar Pers Sirkulasi: MEMO/SRK/YYYY/MM/XXXX
     */
    public static function generateNomorMemoSirkulasi(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $prefix = "MEMO/SRK/{$year}/{$month}/";

        $lastMemo = self::where(function ($q) use ($prefix, $year, $month) {
                $q->where('nomor_memo', 'like', $prefix . '%')
                  ->orWhere('nomor_memo', 'like', "MEMO/SIRK/{$year}/{$month}/%");
            })
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($lastMemo && preg_match('/(\d{3,4})$/', $lastMemo->nomor_memo, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        } else {
            $nextNumber = self::where(function ($q) {
                $q->where('tujuan_divisi', 'sirkulasi')
                  ->orWhere('nomor_memo', 'like', '%SRK%')
                  ->orWhere('nomor_memo', 'like', '%SIRK%');
            })->whereYear('created_at', $year)->count() + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate Nomor Memo Digital Otomatis Standar Pers Kasir: MEMO/KAS/YYYY/MM/XXXX
     */
    public static function generateNomorMemoKasir(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $prefix = "MEMO/KAS/{$year}/{$month}/";

        $lastMemo = self::where('nomor_memo', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($lastMemo && preg_match('/(\d{3,4})$/', $lastMemo->nomor_memo, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        } else {
            $nextNumber = self::where(function ($q) {
                $q->where('tujuan_divisi', 'kasir')
                  ->orWhere('nomor_memo', 'like', '%KAS%');
            })->whereYear('created_at', $year)->count() + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public static function approvedAccountingStatuses(): array
    {
        return ['APPROVED', 'OPEN', 'DISETUJUI'];
    }

    public function scopeForDivision($query, string $divisi = 'iklan')
    {
        return $query->where(function ($q) use ($divisi) {
            $q->where('tujuan_divisi', $divisi);
            if ($divisi === 'iklan') {
                $q->orWhere('tujuan_divisi', 'Divisi Akuntansi')
                  ->orWhere(function ($sub) {
                      $sub->whereNull('tujuan_divisi')
                          ->where('nomor_memo', 'like', 'MEMO/%')
                          ->where('nomor_memo', 'not like', 'MEMO/SRK/%')
                          ->where('nomor_memo', 'not like', 'MEMO/SIRK/%')
                          ->where('nomor_memo', 'not like', 'MEMO/KSR/%')
                          ->where('nomor_memo', 'not like', 'MEMO/KAS/%');
                  });
            } elseif ($divisi === 'sirkulasi') {
                $q->orWhere('nomor_memo', 'like', '%SRK%')
                  ->orWhere('nomor_memo', 'like', '%SIRK%')
                  ->orWhere('nomor_memo', 'like', 'REQ-ULK-%');
            } elseif ($divisi === 'kasir') {
                $q->orWhere('nomor_memo', 'like', '%KAS%')
                  ->orWhere('nomor_memo', 'like', '%KSR%');
            }
        });
    }

    public function scopeApprovedOpen($query)
    {
        return $query->where('status', 'OPEN')
            ->whereIn('status_akuntansi', self::approvedAccountingStatuses());
    }

    public function isPending(): bool
    {
        return strtoupper((string) ($this->status_akuntansi ?: 'PENDING')) === 'PENDING';
    }

    public function isApproved(): bool
    {
        return in_array(strtoupper((string) $this->status_akuntansi), self::approvedAccountingStatuses(), true);
    }

    public function isRejected(): bool
    {
        return in_array(strtoupper((string) $this->status_akuntansi), ['REJECTED', 'DITOLAK'], true);
    }

    public function isOpenActive(): bool
    {
        return $this->isApproved() && strtoupper((string) $this->status) === 'OPEN';
    }

    public function isClosedCompleted(): bool
    {
        return $this->isApproved() && strtoupper((string) $this->status) !== 'OPEN';
    }
}
