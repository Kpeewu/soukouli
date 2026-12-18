<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Cache derive, en lecture seule pour l'utilisateur : une ligne (cours_id, jour)
 * = heures effectivement PLACEES dans l'emploi du temps ce jour-la pour ce cours,
 * recalculee automatiquement depuis SeanceEmploiDuTemps par CoursHoraireSyncService
 * a chaque modification de l'emploi du temps (generation auto, ajout/suppression
 * manuel de creneau, "vider la classe"). N'est plus jamais ecrite directement par
 * CoursController ni par aucun formulaire : le volume cible saisi par l'utilisateur
 * est Cours::heures_semaine.
 */
class CoursHoraire extends Model
{
    use HasFactory;

    const JOURS = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

    protected $fillable = [
        'cours_id',
        'jour',
        'heures',
    ];

    protected $casts = [
        'heures' => 'decimal:2',
    ];

    public function cours()
    {
        return $this->belongsTo(Cours::class);
    }
}
