<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Cycle;
use App\Models\Professeur;
use App\Support\UserManagementAuthorizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private function isProfesseurRole(?string $roleName): bool
    {
        return $roleName === 'professeur' || str_starts_with((string) $roleName, 'professeur_');
    }

    public function index()
    {
        $this->authorize('viewAny', User::class);

        $actor = auth()->user();
        // Les comptes élèves sont gérés depuis l'inscription des élèves, pas ici
        $query = User::with('roles', 'professeur')
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'eleve'));

        if (!$actor->isAdmin()) {
            $allowedRoles = UserManagementAuthorizer::assignableRoleNames(
                $actor,
                Role::pluck('name')
            );
            $query->whereHas('roles', fn ($q) => $q->whereIn('name', $allowedRoles));
        }

        $users = $query->get();
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $this->authorize('create', User::class);

        // Les comptes professeur sont crees automatiquement depuis la gestion des enseignants
        $roles = Role::all()->reject(fn ($role) => $this->isProfesseurRole($role->name) || $role->name === 'eleve')->values();

        if (!auth()->user()->isAdmin()) {
            $allowedNames = UserManagementAuthorizer::assignableRoleNames(auth()->user(), $roles->pluck('name'));
            $roles = $roles->whereIn('name', $allowedNames)->values();
        }

        $cycles = Cycle::orderBy('ordre')->get();
        return view('admin.users.create', compact('roles', 'cycles'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', User::class);

        $validationRules = [
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|exists:roles,name',
            'nom' => 'nullable|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'civilite' => 'nullable|in:M,Mme',
        ];

        // Si le rôle est professeur, le professeur_id est requis
        if ($this->isProfesseurRole($request->role)) {
            $validationRules['professeur_id'] = 'required|exists:professeurs,id';
        }

        $request->validate($validationRules);

        if (!UserManagementAuthorizer::canAssignRole(auth()->user(), $request->role)) {
            abort(403);
        }

        $user = User::create([
            'username' => $request->username,
            'password' => $request->password,
            'nom' => $request->nom,
            'prenom' => $request->prenom,
            'telephone' => $request->telephone,
            'civilite' => $request->civilite,
        ]);

        $user->assignRole($request->role);

        // Si c'est un professeur, lier le compte utilisateur au professeur
        if ($this->isProfesseurRole($request->role) && $request->professeur_id) {
            $professeur = Professeur::find($request->professeur_id);
            $professeur->update(['user_id' => $user->id]);
        }

        return redirect()->route('users.index')
            ->with('notification', ['type' => 'success', 'message' => 'Utilisateur créé avec succès']);
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);

        $roles = Role::where('name', '!=', 'eleve')->get();

        if (!auth()->user()->isAdmin()) {
            $allowedNames = UserManagementAuthorizer::assignableRoleNames(auth()->user(), $roles->pluck('name'));
            $roles = $roles->whereIn('name', $allowedNames)->values();
        }

        $cycles = Cycle::orderBy('ordre')->get();
        // Récupérer les professeurs disponibles (sans user_id ou avec l'user_id actuel)
        $professeursDisponibles = Professeur::where(function ($query) use ($user) {
            $query->whereNull('user_id')
                  ->orWhere('user_id', $user->id);
        })->get();
        return view('admin.users.edit', compact('user', 'roles', 'cycles', 'professeursDisponibles'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $validationRules = [
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'role' => 'required|exists:roles,name',
            'nom' => 'nullable|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'civilite' => 'nullable|in:M,Mme',
        ];

        // Si le rôle est professeur, le professeur_id est requis
        if ($this->isProfesseurRole($request->role)) {
            $validationRules['professeur_id'] = 'required|exists:professeurs,id';
        }

        $request->validate($validationRules);

        if (!UserManagementAuthorizer::canAssignRole(auth()->user(), $request->role)) {
            abort(403);
        }

        $user->update([
            'username' => $request->username,
            'nom' => $request->nom,
            'prenom' => $request->prenom,
            'telephone' => $request->telephone,
            'civilite' => $request->civilite,
        ]);

        if ($request->filled('password')) {
            $request->validate(['password' => 'string|min:8|confirmed']);
            $user->update(['password' => $request->password]);
        }

        // Gestion du changement de rôle
        $oldRole = $user->roles->first()?->name;
        $newRole = $request->role;

        // Si l'ancien rôle était professeur, délier le professeur
        if ($this->isProfesseurRole($oldRole) && !$this->isProfesseurRole($newRole)) {
            if ($user->professeur) {
                $user->professeur->update(['user_id' => null]);
            }
        }

        $user->syncRoles([$newRole]);

        // Si le nouveau rôle est professeur, lier le professeur
        if ($this->isProfesseurRole($newRole) && $request->professeur_id) {
            // D'abord, délier l'ancien professeur si différent
            if ($user->professeur && $user->professeur->id != $request->professeur_id) {
                $user->professeur->update(['user_id' => null]);
            }
            // Lier le nouveau professeur
            $professeur = Professeur::find($request->professeur_id);
            $professeur->update(['user_id' => $user->id]);
        }

        return redirect()->route('users.index')
            ->with('notification', ['type' => 'success', 'message' => 'Utilisateur modifié avec succès']);
    }

    public function destroy(User $user)
    {
        // Empêcher la suppression de l'admin principal
        if ($user->username === 'monavenir') {
            return redirect()->route('users.index')
                ->with('notification', ['type' => 'danger', 'message' => 'Impossible de supprimer l\'administrateur principal']);
        }

        $this->authorize('delete', $user);

        $user->delete();

        return redirect()->route('users.index')
            ->with('notification', ['type' => 'success', 'message' => 'Utilisateur supprimé avec succès']);
    }
}
