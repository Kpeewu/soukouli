<?php

namespace App\Models;

use App\Traits\HasHashidRouting;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Professeur extends Model
{
    use HasFactory, HasHashidRouting;

    const TYPE_PERMANENT = 'permanent';
    const TYPE_VACATAIRE = 'vacataire';

    protected $fillable = [
        'nom',
        'prenom',
        'contact',
        'sexe',
        'matricule',
        'date_embauche',
        'type',
        'montant_salaire',
        'personnes_a_charge',
        'marie',
        'user_id',
        'cycle_id'
    ];

    protected $casts = [
        'montant_salaire' => 'decimal:2',
        'personnes_a_charge' => 'integer',
        'marie' => 'boolean',
        'date_embauche' => 'date',
    ];

    // Le champ contact est juste un numéro de téléphone (string simple)

    /**
     * Type de salaire derive du type de professeur : mensuel pour un permanent,
     * horaire pour un vacataire.
     */
    public function getTypeSalaireAttribute(): string
    {
        return $this->type === self::TYPE_VACATAIRE ? 'horaire' : 'mensuel';
    }

    /**
     * Total d'heures d'enseignement par semaine, toutes classes confondues.
     */
    public function getHeuresHebdomadairesAttribute(): float
    {
        $this->loadMissing('cours');

        return (float) $this->cours->sum('heures_semaine');
    }

    /**
     * Estimation de salaire hebdomadaire pour un vacataire (heures x taux horaire).
     * Non pertinent pour un permanent (salaire mensuel fixe).
     */
    public function getEstimationSalaireHebdomadaireAttribute(): ?float
    {
        if ($this->type !== self::TYPE_VACATAIRE) {
            return null;
        }

        return $this->heures_hebdomadaires * (float) ($this->montant_salaire ?? 0);
    }

    public function heuresMensuellesPrevues(Carbon $mois): float
    {
        $seances = SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->where('professeur_id', $this->id))
            ->whereNotNull('cours_id')
            ->get();

        if ($seances->isEmpty()) {
            return $this->heures_hebdomadaires * ($mois->copy()->endOfMonth()->day / 7);
        }

        $joursFr = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi'];
        $debut = $mois->copy()->startOfMonth();
        $nbJours = $debut->copy()->endOfMonth()->day;

        $occurrences = array_fill_keys(array_values($joursFr), 0);
        for ($d = 1; $d <= $nbJours; $d++) {
            $iso = Carbon::create($debut->year, $debut->month, $d)->dayOfWeekIso;
            if (isset($joursFr[$iso])) {
                $occurrences[$joursFr[$iso]]++;
            }
        }

        $totalMinutes = 0;
        foreach ($seances as $seance) {
            $nbFois = $occurrences[$seance->jour] ?? 0;
            $parts = explode(':', $seance->heure_debut);
            $debutMin = (int) $parts[0] * 60 + (int) ($parts[1] ?? 0);
            $parts = explode(':', $seance->heure_fin);
            $finMin = (int) $parts[0] * 60 + (int) ($parts[1] ?? 0);
            $totalMinutes += ($finMin - $debutMin) * $nbFois;
        }

        return $totalMinutes / 60;
    }

    public function getEstimationSalaireMensuelleAttribute(): ?float
    {
        if ($this->type !== self::TYPE_VACATAIRE) {
            return null;
        }

        return $this->heuresMensuellesPrevues(Carbon::now()) * (float) ($this->montant_salaire ?? 0);
    }

    public function cours()
    {
        return $this->hasMany(Cours::class);
    }

    public function disponibilites()
    {
        return $this->hasMany(DisponibiliteProfesseur::class);
    }

    /**
     * Un permanent est disponible toute la journee, sans configuration. Un vacataire
     * n'est disponible que dans les plages qu'il a declarees pour ce jour, et seulement
     * si l'une d'elles couvre entierement l'intervalle demande.
     */
    public function estDisponiblePour(string $jour, string $heureDebut, string $heureFin): bool
    {
        if ($this->type !== self::TYPE_VACATAIRE) {
            return true;
        }

        return $this->disponibilites()
            ->where('jour', $jour)
            ->where('heure_debut', '<=', $heureDebut)
            ->where('heure_fin', '>=', $heureFin)
            ->exists();
    }

    /**
     * Vrai si ce professeur est vacataire et n'a declare aucune disponibilite : a ne
     * jamais traiter silencieusement comme disponible toute la journee (voir
     * EmploiDuTempsGenerationService).
     */
    public function getDisponibiliteNonConfigureeAttribute(): bool
    {
        return $this->type === self::TYPE_VACATAIRE && $this->disponibilites()->count() === 0;
    }

    public function pointages()
    {
        return $this->hasMany(Pointage::class);
    }

    public function heuresValideesMois(Carbon $mois): float
    {
        return Pointage::pourProfesseur($this->id)
            ->pourMois($mois)
            ->valide()
            ->present()
            ->sum('duree_minutes') / 60;
    }

    public function salaireMoisPointage(Carbon $mois): ?float
    {
        if ($this->type !== self::TYPE_VACATAIRE) {
            return null;
        }

        return $this->heuresValideesMois($mois) * (float) ($this->montant_salaire ?? 0);
    }

    public function aDesPointagesEnAttentePourMois(Carbon $mois): bool
    {
        return Pointage::pourProfesseur($this->id)
            ->pourMois($mois)
            ->where('valide', false)
            ->exists();
    }

    public function aDesPointagesValidesPourMois(Carbon $mois): bool
    {
        return Pointage::pourProfesseur($this->id)
            ->pourMois($mois)
            ->valide()
            ->exists();
    }

    public function paiementsSalaire()
    {
        return $this->hasMany(PaiementSalaire::class);
    }

    public function historiqueSalaires()
    {
        return $this->hasMany(HistoriqueSalaire::class)->latest();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function classes()
    {
        return $this->hasMany(Classe::class);
    }

    /**
     * Relation avec le cycle
     */
    public function cycle()
    {
        return $this->belongsTo(Cycle::class);
    }

    /**
     * Scope pour filtrer les professeurs associes a un cycle : leur cycle de rattachement,
     * mais aussi tout professeur qui enseigne un cours ou est titulaire d'une classe dans ce
     * cycle. Un professeur peut intervenir dans plusieurs cycles alors que son cycle de
     * rattachement (cycle_id) n'en retient qu'un seul.
     */
    public function scopeForCycle($query, $cycleId)
    {
        return $query->where(function ($q) use ($cycleId) {
            $q->where('cycle_id', $cycleId)
                ->orWhereHas('cours.classe.promotion', fn ($q2) => $q2->where('cycle_id', $cycleId))
                ->orWhereHas('classes.promotion', fn ($q2) => $q2->where('cycle_id', $cycleId));
        });
    }

    /**
     * Scope pour filtrer par cycles multiples (voir scopeForCycle)
     */
    public function scopeForCycles($query, array $cycleIds)
    {
        return $query->where(function ($q) use ($cycleIds) {
            $q->whereIn('cycle_id', $cycleIds)
                ->orWhereHas('cours.classe.promotion', fn ($q2) => $q2->whereIn('cycle_id', $cycleIds))
                ->orWhereHas('classes.promotion', fn ($q2) => $q2->whereIn('cycle_id', $cycleIds));
        });
    }

    /**
     * Vérifie si ce professeur est rattaché, enseigne un cours, ou est titulaire d'une classe
     * dans le cycle donné.
     */
    public function intervientDansCycle(int $cycleId): bool
    {
        if ($this->cycle_id === $cycleId) {
            return true;
        }

        if ($this->cours()->whereHas('classe.promotion', fn ($q) => $q->where('cycle_id', $cycleId))->exists()) {
            return true;
        }

        return $this->classes()->whereHas('promotion', fn ($q) => $q->where('cycle_id', $cycleId))->exists();
    }

    /**
     * Retourne les IDs de tous les cycles ou ce professeur intervient : son cycle de
     * rattachement, les cycles ou il enseigne un cours, et les cycles des classes dont il
     * est titulaire (un professeur peut intervenir dans plusieurs cycles).
     */
    public function getCycleIds(): array
    {
        $this->loadMissing(['cours.classe.promotion', 'classes.promotion']);

        return collect([$this->cycle_id])
            ->merge($this->cours->pluck('classe.promotion.cycle_id'))
            ->merge($this->classes->pluck('promotion.cycle_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
