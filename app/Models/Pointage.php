<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Pointage extends Model
{
    const STATUT_PRESENT = 'present';
    const STATUT_ABSENT = 'absent';

    protected $fillable = [
        'seance_id',
        'professeur_id',
        'date',
        'statut',
        'duree_minutes',
        'commentaire',
        'saisi_par_id',
        'valide',
        'valide_par_id',
        'valide_le',
    ];

    protected $casts = [
        'date' => 'date',
        'duree_minutes' => 'integer',
        'valide' => 'boolean',
        'valide_le' => 'datetime',
    ];

    public function seance(): BelongsTo
    {
        return $this->belongsTo(SeanceEmploiDuTemps::class, 'seance_id');
    }

    public function professeur(): BelongsTo
    {
        return $this->belongsTo(Professeur::class);
    }

    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par_id');
    }

    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par_id');
    }

    public function getDureeHeuresAttribute(): float
    {
        return $this->duree_minutes / 60;
    }

    public function scopePourMois($query, Carbon $mois)
    {
        return $query->whereBetween('date', [
            $mois->copy()->startOfMonth()->toDateString(),
            $mois->copy()->endOfMonth()->toDateString(),
        ]);
    }

    public function scopePresent($query)
    {
        return $query->where('statut', self::STATUT_PRESENT);
    }

    public function scopeValide($query)
    {
        return $query->where('valide', true);
    }

    public function scopePourProfesseur($query, int $professeurId)
    {
        return $query->where('professeur_id', $professeurId);
    }
}
