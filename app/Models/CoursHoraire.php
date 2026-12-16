<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
