@php
    $canDelete = $canEdit && $user->username !== 'monavenir';
    $isLinkedAccount = $user->eleve || $user->professeur;
@endphp
@if ($canEdit)
    <div class="row-actions">
        <x-action-link :href="route('users.edit', $user)" />
        @if ($canDelete)
            <x-action-button :action="route('users.destroy', $user)"
                :confirm="$isLinkedAccount
                    ? 'Supprimer le compte de connexion ? La fiche ' . ($user->eleve ? 'de l\'élève' : 'de l\'enseignant') . ' est conservée.'
                    : 'Voulez-vous supprimer cet utilisateur ?'" />
        @endif
    </div>
@else
    <span class="text-muted">—</span>
@endif
