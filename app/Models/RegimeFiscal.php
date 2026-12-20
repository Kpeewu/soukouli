<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegimeFiscal extends Model
{
    protected $table = 'regimes_fiscaux';

    const PERIODICITE_MENSUEL = 'mensuel';
    const PERIODICITE_ANNUEL = 'annuel';

    const ARRONDI_PLUS_PROCHE = 'plus_proche';
    const ARRONDI_INFERIEUR = 'inferieur';

    protected $fillable = [
        'pays',
        'nom_impot',
        'nom_affichage',
        'periodicite_bareme',
        'taux_abattement_forfaitaire',
        'plafond_abattement_forfaitaire',
        'abattement_apres_cotisations',
        'arrondi_base_imposable',
        'arrondi_impot_pas',
        'arrondi_impot_mode',
        'reduction_impot_taux_revenu',
        'deduction_par_personne_a_charge',
        'max_personnes_a_charge',
        'reduction_impot_taux_marie',
        'reductions_charges_famille',
        'conjoint_a_charge',
        'actif',
        'notes',
    ];

    protected $casts = [
        'taux_abattement_forfaitaire' => 'decimal:2',
        'plafond_abattement_forfaitaire' => 'decimal:2',
        'abattement_apres_cotisations' => 'boolean',
        'arrondi_base_imposable' => 'integer',
        'arrondi_impot_pas' => 'integer',
        'reduction_impot_taux_revenu' => 'decimal:2',
        'deduction_par_personne_a_charge' => 'decimal:2',
        'max_personnes_a_charge' => 'integer',
        'reduction_impot_taux_marie' => 'decimal:2',
        'reductions_charges_famille' => 'array',
        'conjoint_a_charge' => 'boolean',
        'actif' => 'boolean',
    ];

    public function estAnnuel(): bool
    {
        return $this->periodicite_bareme === self::PERIODICITE_ANNUEL;
    }

    public function tranches()
    {
        return $this->hasMany(TrancheImpot::class)->orderBy('numero');
    }

    public function cotisations()
    {
        return $this->hasMany(CotisationSociale::class)->orderBy('ordre');
    }

    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Regime fiscal actuellement en vigueur, avec ses tranches et cotisations
     * chargees, ou null si aucun regime n'est actif (ex: avant toute configuration).
     */
    public static function actifOuNull(): ?self
    {
        return static::actif()->with(['tranches', 'cotisations'])->first();
    }
}
