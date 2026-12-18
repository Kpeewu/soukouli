<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaiementSalaire extends Model
{
    use SoftDeletes;

    protected $table = 'paiements_salaires';

    protected $fillable = [
        'professeur_id',
        'user_id',
        'mois',
        'montant',
        'montant_prevu',
        'date_paiement',
        'commentaire',
        'supprime_par_id',
    ];

    protected $casts = [
        'mois' => 'date',
        'date_paiement' => 'date',
        'montant' => 'decimal:2',
        'montant_prevu' => 'decimal:2',
    ];

    public function professeur()
    {
        return $this->belongsTo(Professeur::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function supprimePar()
    {
        return $this->belongsTo(User::class, 'supprime_par_id');
    }
}
