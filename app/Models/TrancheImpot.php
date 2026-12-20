<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrancheImpot extends Model
{
    protected $table = 'tranches_impot';

    protected $fillable = [
        'regime_fiscal_id',
        'numero',
        'seuil_min',
        'seuil_max',
        'taux',
    ];

    protected $casts = [
        'seuil_min' => 'decimal:2',
        'seuil_max' => 'decimal:2',
        'taux' => 'decimal:2',
    ];

    public function regimeFiscal()
    {
        return $this->belongsTo(RegimeFiscal::class);
    }
}
