@extends('layouts.app')


@section('content')
    <div id="page-container">

        <!-- Main Container -->
        <main id="main-container">
            <!-- Page Content -->
            <div class="bg-image" style="background-image: url('{{ $schoolSettings['login_background_url'] ?? asset('assets/images/background.png') }}');">
                <div class="hero-static d-flex align-items-center">
                    <div class="w-100">
                        <!-- Unlock Section -->
                        <div class="bg-white">
                            <div class="content content-full">
                                <div class="row justify-content-center">
                                    <div class="col-md-8 col-lg-6 col-xl-4 py-4">

                                        <!---- Header ---->
                                        <div class="text-center">
                                            <div class="d-flex justify-content-center py-5">
                                                <img style="width: 125px;" src="{{ $schoolSettings['school_logo_url'] ?? asset('assets/images/logo.png') }}"
                                                    alt="{{ $schoolSettings['school_name'] ?? 'Logo' }}" srcset="">
                                            </div>
                                            <h1 class="h4 mb-1">
                                                Connexion
                                            </h1>
                                            <h2 class="h6 font-w400 text-muted mb-3">
                                                {{ $schoolSettings['school_name'] ?? 'Mon Avenir' }}
                                            </h2>
                                        </div>
                                        <!-- END Header -->


                                        <form class="js-validation-signin" action="{{ route('login') }}" method="POST">
                                            @csrf
                                            <div class="py-3">
                                                <div class="form-group">
                                                    <input type="text"
                                                        class="form-control form-control-alt form-control-lg @error('username') is-invalid @enderror"
                                                        value="{{ old('username') }}" id="username" name="username"
                                                        placeholder="Nom d'utilisateur" required autocomplete="username"
                                                        autofocus>
                                                    @error('username')
                                                        <span class="invalid-feedback" role="alert">
                                                            <strong>{{ $message }}</strong>
                                                        </span>
                                                    @enderror
                                                </div>
                                                <div class="form-group">
                                                    <div class="input-group">
                                                        <input type="password"
                                                            class="form-control form-control-alt form-control-lg @error('password') is-invalid @enderror"
                                                            id="password" name="password"
                                                            placeholder="Mot de passe" required autocomplete="current-password">
                                                        <div class="input-group-append">
                                                            <button type="button" class="btn btn-alt-secondary js-toggle-password"
                                                                data-target="password" title="Afficher le mot de passe"
                                                                aria-label="Afficher le mot de passe">
                                                                <i class="fa fa-fw fa-eye" aria-hidden="true"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    @error('password')
                                                        <span class="invalid-feedback d-block" role="alert">
                                                            <strong>{{ $message }}</strong>
                                                        </span>
                                                    @enderror
                                                </div>
                                                <div class="form-group">
                                                    <div class="custom-control custom-checkbox">
                                                        <input type="checkbox" class="custom-control-input" name="remember"
                                                            id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                                                        <label class="custom-control-label font-w400" for="remember">Se
                                                            rappeler de moi ?</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group row justify-content-center mb-0">
                                                <div class="col-md-6 col-xl-5">
                                                    <button type="submit" class="btn btn-block btn-success">
                                                        <i class="fa fa-fw fa-sign-in-alt mr-1"></i> Connexion
                                                    </button>
                                                </div>
                                            </div>
                                        </form>

                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- END Unlock Section -->

                        <!-- Footer -->
                        <div class="font-size-sm text-center text-white py-3">
                            <strong>{{ $schoolSettings['system_name'] ?? 'Soukouli' }} v{{ $schoolSettings['system_version'] ?? '1.0' }}</strong> &copy; <span data-toggle="year-copy"></span>
                        </div>
                        <!-- END Footer -->
                    </div>
                </div>
            </div>
            <!-- END Page Content -->
        </main>
        <!-- END Main Container -->
    </div>

    <script>
        document.querySelectorAll('.js-toggle-password').forEach((button) => {
            button.addEventListener('click', () => {
                const field = document.getElementById(button.dataset.target);
                const icon = button.querySelector('i');
                const isHidden = field.type === 'password';
                const label = isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
                field.type = isHidden ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !isHidden);
                icon.classList.toggle('fa-eye-slash', isHidden);
                button.title = label;
                button.setAttribute('aria-label', label);
                field.focus();
            });
        });
    </script>
@endsection
