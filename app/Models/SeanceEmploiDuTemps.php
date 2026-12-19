<?php

namespace App\Models;

use App\Traits\HasHashidRouting;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeanceEmploiDuTemps extends Model
{
    use HasFactory, HasHashidRouting;

    const ORIGINE_MANUEL = 'manuel';
    const ORIGINE_AUTO = 'auto';

    protected $table = 'seances_emploi_du_temps';

    protected $fillable = [
        'cours_id',
        'classe_id',
        'jour',
        'heure_debut',
        'heure_fin',
        'origine',
        'libelle_devoir',
    ];

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function isDevoir(): bool
    {
        return $this->cours_id === null;
    }

    public function scopeAuto($query)
    {
        return $query->where('origine', self::ORIGINE_AUTO);
    }

    public function scopeManuel($query)
    {
        return $query->where('origine', self::ORIGINE_MANUEL);
    }

    public function pointages()
    {
        return $this->hasMany(Pointage::class, 'seance_id');
    }
}
