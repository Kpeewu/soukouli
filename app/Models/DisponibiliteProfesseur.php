<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisponibiliteProfesseur extends Model
{
    use HasFactory;

    const JOURS = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

    protected $table = 'disponibilites_professeur';

    protected $fillable = [
        'professeur_id',
        'jour',
        'heure_debut',
        'heure_fin',
    ];

    public function professeur()
    {
        return $this->belongsTo(Professeur::class);
    }
}
