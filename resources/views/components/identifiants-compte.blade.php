{{--
    Identifiants de comptes qui viennent d'être créés (élève, enseignant, parents), affichés une fois
    après la création. Données flashées en session sous la clé "identifiantsCompte" :
    [
        'nom' => ..., 'username' => ... (facultatif), 'password' => ..., 'note' => ... (facultatif),
        'comptes' => [['nom' => ..., 'username' => ..., 'password' => ... (null : compte existant)], ...] (facultatif)
    ]
--}}
@if ($identifiants = Session::get('identifiantsCompte'))
    <div class="alert alert-info alert-dismissable" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Fermer">
            <span aria-hidden="true">&times;</span>
        </button>

        @if (!empty($identifiants['username']))
            <h4 class="alert-heading font-size-h5 mb-2">
                <i class="fa fa-key mr-1"></i> Identifiants de connexion de {{ $identifiants['nom'] }}
            </h4>
            <p class="mb-1">Nom d'utilisateur : <code class="font-size-base font-w600">{{ $identifiants['username'] }}</code></p>
            <p class="mb-2">
                Mot de passe : <code class="font-size-base font-w600">{{ $identifiants['password'] }}</code>
                <button type="button" class="btn btn-sm btn-alt-info ml-2 js-copier-identifiants"
                    data-copie="Nom d'utilisateur : {{ $identifiants['username'] }} / Mot de passe : {{ $identifiants['password'] }}">
                    <i class="fa fa-copy mr-1"></i> Copier
                </button>
            </p>
            <p class="mb-0 font-size-sm">
                <i class="fa fa-exclamation-triangle mr-1"></i>
                {{ $identifiants['note'] ?? "Notez ces identifiants et transmettez-les : ce mot de passe ne sera plus affiché." }}
            </p>
        @endif

        @if (!empty($identifiants['comptes']))
            <h4 class="alert-heading font-size-h5 mb-2 {{ !empty($identifiants['username']) ? 'mt-3' : '' }}">
                <i class="fa fa-users mr-1"></i> Comptes des parents de {{ $identifiants['nom'] }}
            </h4>
            <ul class="mb-2 pl-3">
                @foreach ($identifiants['comptes'] as $compte)
                    <li class="mb-1">
                        <span class="font-w600">{{ $compte['nom'] }}</span> :
                        <code class="font-size-base">{{ $compte['username'] }}</code>
                        @if ($compte['password'])
                            / <code class="font-size-base font-w600">{{ $compte['password'] }}</code>
                            <button type="button" class="btn btn-sm btn-alt-info ml-1 js-copier-identifiants"
                                data-copie="Nom d'utilisateur : {{ $compte['username'] }} / Mot de passe : {{ $compte['password'] }}">
                                <i class="fa fa-copy"></i>
                            </button>
                        @else
                            <span class="font-size-sm text-muted">(compte existant, rattaché à cet élève)</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="mb-0 font-size-sm">
                <i class="fa fa-info-circle mr-1"></i>
                Ces identifiants restent consultables par l'élève dans son espace tant que le parent n'a pas changé son mot de passe.
            </p>
        @endif
    </div>
    <script>
        document.addEventListener('click', function (e) {
            var bouton = e.target.closest('.js-copier-identifiants');
            if (!bouton || !navigator.clipboard) return;
            navigator.clipboard.writeText(bouton.dataset.copie).then(function () {
                bouton.innerHTML = '<i class="fa fa-check mr-1"></i> Copié';
            });
        });
    </script>
@endif
