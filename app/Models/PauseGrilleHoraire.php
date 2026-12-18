<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PauseGrilleHoraire extends Model
{
    use HasFactory;

    protected $table = 'pauses_grille_horaire';

    protected $fillable = [
        'grille_horaire_niveau_id',
        'nom',
        'heure_debut',
        'duree_minutes',
    ];

    public function grilleHoraireNiveau()
    {
        return $this->belongsTo(GrilleHoraireNiveau::class);
    }
}
