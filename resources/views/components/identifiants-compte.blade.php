{{--
    Identifiants d'un compte qui vient d'être créé (élève ou enseignant), affichés une fois
    après la création. Données flashées en session sous la clé "identifiantsCompte" :
    ['nom' => ..., 'username' => ..., 'password' => ..., 'note' => ... (facultatif)]
--}}
@if ($identifiants = Session::get('identifiantsCompte'))
    <div class="alert alert-info alert-dismissable" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Fermer">
            <span aria-hidden="true">&times;</span>
        </button>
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
