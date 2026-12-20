<?php

namespace App\Models;

use App\Traits\HasHashidRouting;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Devoir de maison publié par un enseignant pour un de ses cours.
 *
 * A ne pas confondre avec une Evaluation de type "devoir" (épreuve notée) :
 * ici il s'agit d'un travail à faire à la maison, avec des consignes et une
 * date de rendu, sans dépôt en ligne.
 */
class DevoirMaison extends Model
{
    use HasFactory, HasHashidRouting;

    protected $table = 'devoirs_maison';

    protected $fillable = [
        'cours_id',
        'titre',
        'consignes',
        'date_limite',
        'fichier_path',
        'fichier_nom',
        'created_by',
    ];

    protected $casts = [
        'date_limite' => 'date',
    ];

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Devoirs dont la date de rendu n'est pas encore passée. */
    public function scopeAVenir($query)
    {
        return $query->whereDate('date_limite', '>=', today());
    }

    /** Devoirs à rendre entre deux dates incluses. */
    public function scopeEntre($query, Carbon $debut, Carbon $fin)
    {
        return $query->whereBetween('date_limite', [$debut->toDateString(), $fin->toDateString()]);
    }

    public function aUnFichier(): bool
    {
        return !empty($this->fichier_path);
    }

    /** Libellé court de proximité : "Aujourd'hui", "Demain" ou null. */
    public function getEcheanceProcheAttribute(): ?string
    {
        return match (true) {
            $this->date_limite->isToday() => "Aujourd'hui",
            $this->date_limite->isTomorrow() => 'Demain',
            default => null,
        };
    }
}
