<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CotisationSociale extends Model
{
    const ASSIETTE_BRUT = 'brut';
    const ASSIETTE_NET_APRES_IMPOT = 'net_apres_impot';

    protected $table = 'cotisations_sociales';

    protected $fillable = [
        'regime_fiscal_id',
        'nom',
        'taux_salarial',
        'taux_patronal',
        'plafond_mensuel',
        'assiette',
        'deductible_impot',
        'ordre',
    ];

    protected $casts = [
        'taux_salarial' => 'decimal:2',
        'taux_patronal' => 'decimal:2',
        'plafond_mensuel' => 'decimal:2',
        'deductible_impot' => 'boolean',
    ];

    public function regimeFiscal()
    {
        return $this->belongsTo(RegimeFiscal::class);
    }
}
