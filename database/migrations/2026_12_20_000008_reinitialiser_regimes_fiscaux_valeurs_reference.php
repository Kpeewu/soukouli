<?php

use Database\Seeders\RegimeFiscalSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Remplace les valeurs indicatives initiales des 4 regimes par les valeurs de
     * reference (parametres, tranches, cotisations), sans toucher au regime actif.
     */
    public function up(): void
    {
        (new RegimeFiscalSeeder())->appliquer(ecraser: true);
    }

    public function down(): void
    {
    }
};
