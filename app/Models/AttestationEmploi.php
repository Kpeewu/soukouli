<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AttestationEmploi extends Model
{
    protected $table = 'attestations_emploi';

    protected $fillable = [
        'numero',
        'token',
        'user_id',
        'professeur_id',
        'snapshot',
        'generated_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'generated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function professeur(): BelongsTo
    {
        return $this->belongsTo(Professeur::class);
    }

    /**
     * Numero sequentiel annuel : ATT-YYYY-XXXXX
     */
    public static function genererNumero(): string
    {
        $annee = date('Y');
        $derniere = self::where('numero', 'like', "ATT-{$annee}-%")
            ->orderBy('id', 'desc')
            ->lockForUpdate()
            ->first();

        $numero = $derniere ? intval(substr($derniere->numero, -5)) + 1 : 1;

        return sprintf('ATT-%s-%05d', $annee, $numero);
    }

    /**
     * Jeton aleatoire non devinable utilise dans l'URL de verification (QR code).
     */
    public static function genererToken(): string
    {
        do {
            $token = Str::random(40);
        } while (self::where('token', $token)->exists());

        return $token;
    }
}
