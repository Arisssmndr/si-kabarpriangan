<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnggaranRab extends Model
{
    use HasFactory;

    protected $table = 'anggaran_rabs';

    protected $fillable = [
        'periode',
        'kode_bagian',
        'kode_perkiraan',
        'divisi',
        'pengajuan_awal',
        'plafon_anggaran',
        'rab_ditetapkan',
        'keterangan',
        'usulan_keterangan',
        'diusulkan_oleh',
        'diusulkan_at',
        'created_by',
        'disetujui_rab_oleh',
        'disetujui_rab_at',
    ];

    protected $casts = [
        'pengajuan_awal'   => 'decimal:2',
        'plafon_anggaran'  => 'decimal:2',
        'rab_ditetapkan'   => 'boolean',
        'diusulkan_at'     => 'datetime',
        'disetujui_rab_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diusulkan_oleh');
    }

    public function approverRab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_rab_oleh');
    }
}
