<?php

namespace App\Http\Controllers;

use App\Services\Notifications\Notifiers\CompteNotifier;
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
        return UserManagementAuthorizer::isProfesseurRole($roleName);
    }

    public function index()
    {
        $this->authorize('viewAny', User::class);

        // Le tableau est charge page par page via data() (pagination cote serveur)
        return view('admin.users.index', [
            'filtresRole' => self::FILTRES_ROLE,
            'cycles' => Cycle::orderBy('ordre')->get(),
        ]);
    }

    /**
     * Endpoint DataTables (serverSide) : pagination, recherche et tri faits en base.
     */
    public function data(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $actor = auth()->user();

        $base = User::query();
        UserManagementAuthorizer::scopeVisibleAccounts($base, $actor);
        $recordsTotal = (clone $base)->count();

        $this->applyFilters($base, (string) $request->input('role', ''), (string) $request->input('cycle', ''));

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $this->applySearch($base, $search);
        }
        $recordsFiltered = (clone $base)->count();

        // Tri : 1 = nom et prenom, 2 = identifiant, 3 = role (les autres colonnes ne sont pas triables)
        $dir = strtolower((string) $request->input('order.0.dir')) === 'desc' ? 'desc' : 'asc';
        switch ((int) $request->input('order.0.column', 1)) {
            case 2:
                $base->orderBy('username', $dir);
                break;
            case 3:
                $base->orderBy(
                    Role::select('roles.name')
                        ->join('model_has_roles', 'roles.id', '=', 'model_has_roles.role_id')
                        ->whereColumn('model_has_roles.model_id', 'users.id')
                        ->where('model_has_roles.model_type', User::class)
                        ->limit(1),
                    $dir
                );
                break;
            default:
                $base->orderBy('nom', $dir)->orderBy('prenom', $dir);
        }
        $base->orderBy('id');

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $length = $length > 0 ? min($length, 100) : 10;

        $users = $base->with('roles', 'eleve:id,user_id,nom,prenom', 'professeur:id,user_id,nom,prenom')
            ->skip($start)->take($length)->get();

        $cyclesByCode = Cycle::all()->keyBy(fn ($c) => strtolower($c->code));
        $manageableIds = UserManagementAuthorizer::manageableIds($actor, $users);

        $rows = $users->values()->map(fn (User $user, int $i) => [
            '<span class="text-primary" style="font-weight: 700;">' . ($start + $i + 1) . '</span>',
            e(trim($user->nom . ' ' . $user->prenom)
                ?: trim(($user->professeur?->nom ?? $user->eleve?->nom ?? '') . ' ' . ($user->professeur?->prenom ?? $user->eleve?->prenom ?? ''))
                ?: $user->nomComplet()),
            '<span class="text-muted">' . e($user->username) . '</span>',
            view('admin.users._role', ['user' => $user, 'cyclesByCode' => $cyclesByCode])->render(),
            view('admin.users._actions', [
                'user' => $user,
                'canEdit' => isset($manageableIds[$user->id]),
            ])->render(),
        ]);

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ]);
    }

    /**
     * Recherche sur le nom, le prenom, l'identifiant et le role (nom technique ou libelle :
     * "comptable", "lycee", "eleve"/"élève", "enseignant").
     */
    private function applySearch($query, string $search): void
    {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
        $plain = \Illuminate\Support\Str::ascii(mb_strtolower($search));
        $roleLike = '%' . str_replace(['\\', '%', '_', ' '], ['\\\\', '\\%', '\\_', '%'], $plain) . '%';

        $query->where(function ($q) use ($like, $plain, $roleLike) {
            $nomLike = fn ($p) => $p->whereRaw("concat_ws(' ', nom, prenom) ilike ?", [$like])
                ->orWhereRaw("concat_ws(' ', prenom, nom) ilike ?", [$like]);

            $q->where($nomLike)
                ->orWhereHas('professeur', $nomLike)
                ->orWhereHas('eleve', $nomLike)
                ->orWhere('username', 'ilike', $like)
                ->orWhereHas('roles', fn ($r) => $r->where('name', 'ilike', $roleLike));

            if (str_starts_with('eleve', $plain) || str_contains($plain, 'eleve')) {
                $q->orWhereHas('roles', fn ($r) => $r->where('name', 'eleve'));
            }
            if (str_starts_with('enseignant', $plain) || str_contains($plain, 'enseignant')) {
                $q->orWhereHas('roles', fn ($r) => $r->where('name', 'like', 'professeur%'));
            }
        });
    }

    /** Familles de roles proposees dans le filtre de la liste. */
    public const FILTRES_ROLE = [
        'admin' => 'Administrateur',
        'directeur' => 'Directeur',
        'secretaire' => 'Secrétaire',
        'comptable' => 'Comptable',
        'surveillant' => 'Surveillant',
        'professeur' => 'Enseignant',
        'eleve' => 'Élève',
        'parent' => 'Parent',
    ];

    /**
     * Filtres de la liste : famille de role et cycle.
     * Cycle : suffixe du role pour le personnel ("general" = direction generale),
     * cycle de la fiche pour les enseignants, cycle de la classe actuelle pour les eleves.
     */
    private function applyFilters($query, string $role, string $cycle): void
    {
        if (array_key_exists($role, self::FILTRES_ROLE)) {
            $query->whereHas('roles', fn ($r) => $r->where(fn ($n) => in_array($role, ['admin', 'eleve', 'parent'], true)
                ? $n->where('name', $role)
                : $n->where('name', $role)->orWhere('name', 'like', $role . '\_%')));
        }

        if ($cycle === '') {
            return;
        }

        if ($cycle === 'general') {
            $query->whereHas('roles', fn ($r) => $r->where('name', 'like', '%\_general'));
            return;
        }

        $cycleModel = Cycle::whereRaw('lower(code) = ?', [strtolower($cycle)])->first();
        if (!$cycleModel) {
            return;
        }

        $anneeId = \App\Models\AnneeScolaire::getAnneeScolaireActive()?->id;

        $query->where(function ($q) use ($cycleModel, $anneeId) {
            $q->whereHas('roles', fn ($r) => $r->where('name', 'like', '%\_' . strtolower($cycleModel->code)))
                ->orWhereHas('professeur', fn ($p) => $p->where('cycle_id', $cycleModel->id))
                ->orWhereHas('eleve.classes.promotion', fn ($p) => $p->where('cycle_id', $cycleModel->id)
                    ->when($anneeId, fn ($p) => $p->where('annee_scolaire_id', $anneeId)));
        });
    }

    public function create()
    {
        $this->authorize('create', User::class);

        // Les comptes professeur sont crees automatiquement depuis la gestion des enseignants
        $roles = Role::all()->reject(fn ($role) => $this->isProfesseurRole($role->name) || in_array($role->name, ['eleve', 'parent'], true))->values();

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
            'matricule' => 'nullable|string|max:50|unique:users,matricule',
            'date_embauche' => 'nullable|date|before_or_equal:today',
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
            'matricule' => $request->matricule ?: null,
            'date_embauche' => $request->date_embauche ?: null,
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

        $roles = Role::whereNotIn('name', ['eleve', 'parent'])->get();

        if (!auth()->user()->isAdmin()) {
            $allowedNames = UserManagementAuthorizer::assignableRoleNames(auth()->user(), $roles->pluck('name'));
            $roles = $roles->whereIn('name', $allowedNames)->values();
        }

        $cycles = Cycle::orderBy('ordre')->get();
        // Le role d'un compte eleve/enseignant est verrouille : il est gere depuis
        // l'inscription des eleves / la gestion des enseignants.
        $currentRoleName = $user->roles->first()?->name;
        $roleLocked = UserManagementAuthorizer::isEleveOrProfesseurRole($currentRoleName);
        $roleLockedLabel = UserManagementAuthorizer::roleLabel($currentRoleName);
        // Récupérer les professeurs disponibles (sans user_id ou avec l'user_id actuel)
        $professeursDisponibles = Professeur::where(function ($query) use ($user) {
            $query->whereNull('user_id')
                  ->orWhere('user_id', $user->id);
        })->get();
        return view('admin.users.edit', compact('user', 'roles', 'cycles', 'professeursDisponibles', 'roleLocked', 'roleLockedLabel'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $oldRole = $user->roles->first()?->name;
        $roleLocked = UserManagementAuthorizer::isEleveOrProfesseurRole($oldRole);

        $validationRules = [
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'role' => $roleLocked ? 'nullable' : 'required|exists:roles,name',
            'nom' => 'nullable|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'civilite' => 'nullable|in:M,Mme',
            'matricule' => 'nullable|string|max:50|unique:users,matricule,' . $user->id,
            'date_embauche' => 'nullable|date|before_or_equal:today',
        ];

        // Si le rôle est professeur, le professeur_id est requis
        if (!$roleLocked && $this->isProfesseurRole($request->role)) {
            $validationRules['professeur_id'] = 'required|exists:professeurs,id';
        }

        $request->validate($validationRules);

        if (!$roleLocked && !UserManagementAuthorizer::canAssignRole(auth()->user(), $request->role)) {
            abort(403);
        }

        $user->update([
            'username' => $request->username,
            'nom' => $request->nom,
            'prenom' => $request->prenom,
            'telephone' => $request->telephone,
            'civilite' => $request->civilite,
            'matricule' => $request->matricule ?: null,
            'date_embauche' => $request->date_embauche ?: null,
        ]);

        if ($request->filled('password')) {
            $request->validate(['password' => 'string|min:8|confirmed']);
            $user->update(['password' => $request->password]);

            if ($user->id !== auth()->id()) {
                app(CompteNotifier::class)->motDePasseReinitialise($user);
            }
        }

        // Compte eleve/enseignant : le role et le lien avec la fiche ne changent pas ici
        if ($roleLocked) {
            return redirect()->route('users.index')
                ->with('notification', ['type' => 'success', 'message' => 'Utilisateur modifié avec succès']);
        }

        // Gestion du changement de rôle
        $newRole = $request->role;

        // Si l'ancien rôle était professeur, délier le professeur
        if ($this->isProfesseurRole($oldRole) && !$this->isProfesseurRole($newRole)) {
            if ($user->professeur) {
                $user->professeur->update(['user_id' => null]);
            }
        }

        $user->syncRoles([$newRole]);

        if ($oldRole !== $newRole) {
            app(CompteNotifier::class)->roleModifie($user);
        }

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

        // eleves.user_id et professeurs.user_id sont en ON DELETE CASCADE : on detache
        // d'abord la fiche pour ne supprimer que le compte de connexion, pas l'eleve/enseignant.
        $user->eleve?->update(['user_id' => null]);
        $user->professeur?->update(['user_id' => null]);

        $user->delete();

        return redirect()->route('users.index')
            ->with('notification', ['type' => 'success', 'message' => 'Utilisateur supprimé avec succès']);
    }
}
