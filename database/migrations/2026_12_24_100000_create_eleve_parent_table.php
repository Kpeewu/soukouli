<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Comptes parents : lien entre un élève et les comptes de son père, de sa mère et de son tuteur,
 * mot de passe initial (chiffré) consultable par l'élève tant que le parent ne l'a pas changé,
 * et rôle "parent".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eleve_parent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('lien', 10); // pere | mere | tuteur
            $table->timestamps();

            $table->unique(['eleve_id', 'lien']);
            $table->index('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('mot_de_passe_initial')->nullable()->after('password');
        });

        Role::firstOrCreate(['name' => 'parent', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('eleve_parent');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('mot_de_passe_initial');
        });

        Role::where('name', 'parent')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
