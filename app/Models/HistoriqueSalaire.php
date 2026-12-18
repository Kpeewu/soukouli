<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoriqueSalaire extends Model
{
    protected $table = 'historiques_salaires';

    protected $fillable = [
        'professeur_id',
        'user_id',
        'ancien_type',
        'nouveau_type',
        'ancien_montant',
        'nouveau_montant',
        'modifie_par_id',
    ];

    protected $casts = [
        'ancien_montant' => 'decimal:2',
        'nouveau_montant' => 'decimal:2',
    ];

    public function professeur()
    {
        return $this->belongsTo(Professeur::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function modifiePar()
    {
        return $this->belongsTo(User::class, 'modifie_par_id');
    }
}
