<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SirkulasiJatahHarian extends Model
{
    use HasFactory;

    protected $table = 'sirkulasi_jatah_harians';

    protected $fillable = [
        'tanggal',
        'agen_id',
        'langganan',
        'konsinyasi',
        'gratis',
        'pengenalan',
        'insidentil',
        'updated_by',
    ];

    protected $casts = [
        'tanggal'    => 'date',
        'agen_id'    => 'integer',
        'langganan'  => 'integer',
        'konsinyasi' => 'integer',
        'gratis'     => 'integer',
        'pengenalan' => 'integer',
        'insidentil' => 'integer',
    ];

    public function agen()
    {
        return $this->belongsTo(Agen::class, 'agen_id');
    }
}
