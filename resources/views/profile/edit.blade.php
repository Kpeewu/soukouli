@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('dashboard')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">Mon Profil</h1>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] === 'success' ? 'success' : 'danger' }} alert-dismissable"
                role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $notification['message'] }}</p>
            </div>
        @endif

        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">{{ $user->nomAvecRole() }}</h3>
            </div>
            <div class="block-content">
                <form action="{{ route('profile.update') }}" method="POST" id="form-profile">
                    @csrf
                    @method('PUT')

                    @unless ($user->isEleve())
                    <div class="block block-rounded block-bordered mb-4 pb-4">
                        <div class="block-header block-header-default">
                            <h3 class="block-title"><i class="fa fa-address-card mr-2 text-primary"
                                    aria-hidden="true"></i>Identité</h3>
                        </div>
                        <div class="block-content">
                            <div class="row">
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="civilite">Civilité</label>
                                        <select class="form-control @error('civilite') is-invalid @enderror"
                                            id="civilite" name="civilite">
                                            <option value="">—</option>
                                            <option value="M" @selected(old('civilite', $user->civilite) == 'M')>M.
                                            </option>
                                            <option value="Mme" @selected(old('civilite', $user->civilite) == 'Mme')>
                                                Mme</option>
                                        </select>
                                        @error('civilite')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="nom">Nom</label>
                                        <input type="text" class="form-control @error('nom') is-invalid @enderror"
                                            id="nom" name="nom" value="{{ old('nom', $user->nom) }}">
                                        @error('nom')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="prenom">Prénom</label>
                                        <input type="text" class="form-control @error('prenom') is-invalid @enderror"
                                            id="prenom" name="prenom" value="{{ old('prenom', $user->prenom) }}">
                                        @error('prenom')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-0">
                                        <label for="telephone">Téléphone</label>
                                        <input type="text"
                                            class="form-control @error('telephone') is-invalid @enderror"
                                            id="telephone" name="telephone"
                                            value="{{ old('telephone', $user->telephone) }}">
                                        @error('telephone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endunless

                    <div class="block block-rounded block-bordered mb-4 pb-4">
                        <div class="block-header block-header-default">
                            <h3 class="block-title"><i class="fa fa-lock mr-2 text-primary" aria-hidden="true"></i>
                                Mot de passe</h3>
                        </div>
                        <div class="block-content">
                            <small class="form-text text-muted mb-2">Laissez ces champs vides pour conserver le mot
                                de passe actuel.</small>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="current_password">Mot de passe actuel</label>
                                        <div class="input-group">
                                            <input type="password"
                                                class="form-control @error('current_password') is-invalid @enderror"
                                                id="current_password" name="current_password">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-alt-secondary js-toggle-password"
                                                    data-target="current_password" tabindex="-1">
                                                    <i class="fa fa-eye" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                        @error('current_password')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="password">Nouveau mot de passe</label>
                                        <div class="input-group">
                                            <input type="password"
                                                class="form-control @error('password') is-invalid @enderror"
                                                id="password" name="password">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-alt-secondary js-toggle-password"
                                                    data-target="password" tabindex="-1">
                                                    <i class="fa fa-eye" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                        @error('password')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">8 caractères minimum.</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-0">
                                        <label for="password_confirmation">Confirmer le mot de passe</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="password_confirmation"
                                                name="password_confirmation">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-alt-secondary js-toggle-password"
                                                    data-target="password_confirmation" tabindex="-1">
                                                    <i class="fa fa-eye" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>

        @if ($user->peutAvoirSignature())
            <div class="block block-rounded" id="signature">
                <div class="block-header">
                    <h3 class="block-title"><i class="fa fa-signature mr-2 text-primary" aria-hidden="true"></i>Ma signature</h3>
                </div>
                <div class="block-content pb-4">
                    <p class="text-muted mb-3">
                        Votre signature est apposée, avec le cachet de l'établissement, sur les reçus que vous émettez.
                        Utilisez de préférence une image PNG à fond transparent (2 Mo max).
                    </p>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <div class="border rounded p-3 text-center bg-body-light" style="min-height: 120px;">
                                @if ($user->signaturePath())
                                    <img src="{{ route('profile.signature.show') }}?v={{ filemtime($user->signaturePath()) }}"
                                        alt="Signature actuelle" class="img-fluid" style="max-height: 100px;">
                                @else
                                    <span class="text-muted d-block pt-4">Aucune signature enregistrée</span>
                                @endif
                            </div>
                            @if ($user->signaturePath())
                                <form action="{{ route('profile.signature.destroy') }}" method="POST" class="mt-2"
                                    onsubmit="return confirm('Supprimer votre signature ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0">
                                        <i class="fa fa-trash-alt mr-1"></i>Supprimer la signature
                                    </button>
                                </form>
                            @endif
                        </div>
                        <div class="col-md-7">
                            <form action="{{ route('profile.signature.update') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="form-group">
                                    <label for="signature">{{ $user->signaturePath() ? 'Remplacer la signature' : 'Ajouter une signature' }}</label>
                                    <input type="file" class="form-control-file @error('signature') is-invalid @enderror"
                                        id="signature" name="signature" accept="image/png,image/jpeg" required>
                                    @error('signature')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    <img id="signature-preview" src="#" alt="Aperçu" class="img-fluid d-none mt-2 border rounded p-1" style="max-height: 100px;">
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fa fa-upload mr-1"></i>Enregistrer la signature</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        document.querySelectorAll('.js-toggle-password').forEach((button) => {
            button.addEventListener('click', () => {
                const field = document.getElementById(button.dataset.target);
                const icon = button.querySelector('i');
                const isHidden = field.type === 'password';
                field.type = isHidden ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !isHidden);
                icon.classList.toggle('fa-eye-slash', isHidden);
            });
        });

        const signatureInput = document.getElementById('signature');
        if (signatureInput) {
            signatureInput.addEventListener('change', () => {
                const preview = document.getElementById('signature-preview');
                const file = signatureInput.files[0];
                if (!file) {
                    preview.classList.add('d-none');
                    return;
                }
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('d-none');
            });
        }
    </script>
@endsection
