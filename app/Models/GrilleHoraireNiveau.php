<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrilleHoraireNiveau extends Model
{
    use HasFactory;

    protected $table = 'grilles_horaires_niveaux';

    protected $fillable = [
        'cycle_id',
        'niveau',
        'heure_debut',
        'heure_fin',
        'duree_creneau_minutes',
    ];

    public function cycle()
    {
        return $this->belongsTo(Cycle::class);
    }

    public function pauses()
    {
        return $this->hasMany(PauseGrilleHoraire::class)->orderBy('heure_debut');
    }

    /**
     * Grille horaire d'une promotion : clee par (cycle_id, niveau) plutot que par
     * promotion_id pour survivre a la regeneration annuelle des Promotion (voir
     * ConfigurationFrais, meme principe).
     */
    public static function pourPromotion(Promotion $promotion): ?self
    {
        if (!$promotion->cycle_id) {
            return null;
        }

        return static::pourCycleEtNiveau($promotion->cycle_id, $promotion->nom);
    }

    public static function pourCycleEtNiveau(int $cycleId, string $niveau): ?self
    {
        return static::where('cycle_id', $cycleId)->where('niveau', $niveau)->first();
    }
}
