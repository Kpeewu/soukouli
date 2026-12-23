<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Jeton de verification (QR code) des recus et signature personnelle du personnel,
 * apposee sur les recus qu'il emet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recus', function (Blueprint $table) {
            $table->string('token', 64)->nullable()->unique()->after('numero');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('signature_path')->nullable();
        });

        // Les recus existants recoivent aussi un jeton : leur reimpression portera un QR code
        DB::table('recus')->whereNull('token')->orderBy('id')->chunkById(500, function ($recus) {
            foreach ($recus as $recu) {
                DB::table('recus')->where('id', $recu->id)->update(['token' => Str::random(40)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('recus', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn('token');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('signature_path');
        });
    }
};
