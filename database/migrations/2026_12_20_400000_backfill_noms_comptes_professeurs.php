<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les comptes des enseignants etaient crees sans nom ni prenom : on les recopie
 * depuis la fiche enseignant pour qu'ils s'affichent dans la liste des utilisateurs.
 * Ne touche qu'aux champs vides.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('professeurs')
            ->join('users', 'users.id', '=', 'professeurs.user_id')
            ->select('users.id as user_id', 'users.nom as u_nom', 'users.prenom as u_prenom', 'users.telephone as u_tel',
                'professeurs.nom', 'professeurs.prenom', 'professeurs.contact')
            ->orderBy('users.id')
            ->get()
            ->each(function ($row) {
                $maj = array_filter([
                    'nom' => blank($row->u_nom) ? $row->nom : null,
                    'prenom' => blank($row->u_prenom) ? $row->prenom : null,
                    'telephone' => blank($row->u_tel) ? $row->contact : null,
                ], fn ($v) => !blank($v));

                if ($maj) {
                    DB::table('users')->where('id', $row->user_id)->update($maj);
                }
            });
    }

    public function down(): void
    {
        // Rattrapage de donnees : rien a annuler
    }
};
