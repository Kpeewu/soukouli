{{-- Formulaire partagé création / modification d'un devoir de maison --}}
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0 pl-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="form-group col-lg-6">
        <label for="cours_id">Classe et matière <span class="text-danger">*</span></label>
        <select class="form-control form-control-alt @error('cours_id') is-invalid @enderror" id="cours_id" name="cours_id" required>
            <option value="">Choisissez un cours…</option>
            @foreach ($cours as $c)
                <option value="{{ $c->id }}" @selected((string) old('cours_id', $devoir->cours_id) === (string) $c->id)>
                    {{ $c->classe->nom ?? '—' }} — {{ $c->matiere->intitule ?? $c->nom }}
                </option>
            @endforeach
        </select>
        @if ($cours->isEmpty())
            <small class="form-text text-warning">Aucun cours ne vous est attribué pour l'année scolaire en cours.</small>
        @endif
    </div>
    <div class="form-group col-lg-3">
        <label for="date_limite">Date de rendu <span class="text-danger">*</span></label>
        <input type="date" class="form-control form-control-alt @error('date_limite') is-invalid @enderror"
            id="date_limite" name="date_limite" required
            @unless ($devoir->exists) min="{{ today()->toDateString() }}" @endunless
            value="{{ old('date_limite', $devoir->date_limite?->toDateString()) }}">
    </div>
</div>

<div class="form-group">
    <label for="titre">Titre <span class="text-danger">*</span></label>
    <input type="text" class="form-control form-control-alt @error('titre') is-invalid @enderror" id="titre" name="titre"
        maxlength="255" required placeholder="Ex. : Exercices 3 à 7 page 42"
        value="{{ old('titre', $devoir->titre) }}">
</div>

<div class="form-group">
    <label for="consignes">Consignes <span class="text-danger">*</span></label>
    <textarea class="form-control form-control-alt @error('consignes') is-invalid @enderror" id="consignes" name="consignes"
        rows="8" maxlength="10000" required placeholder="Décrivez le travail à faire, la présentation attendue…">{{ old('consignes', $devoir->consignes) }}</textarea>
</div>

<div class="form-group">
    <label for="fichier">Fichier joint <small class="text-muted">(facultatif — PDF, Word ou image, 10 Mo max)</small></label>
    @if ($devoir->aUnFichier())
        <div class="mb-2">
            <a href="{{ route('devoir_maison.fichier', $devoir) }}"><i class="fa fa-paperclip mr-1"></i>{{ $devoir->fichier_nom }}</a>
            <div class="custom-control custom-checkbox mt-1">
                <input type="checkbox" class="custom-control-input" id="retirer_fichier" name="retirer_fichier" value="1">
                <label class="custom-control-label" for="retirer_fichier">Retirer ce fichier</label>
            </div>
        </div>
    @endif
    <input type="file" class="form-control-file @error('fichier') is-invalid @enderror" id="fichier" name="fichier"
        accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
    @if ($devoir->aUnFichier())
        <small class="form-text text-muted">Choisir un nouveau fichier remplace l'actuel.</small>
    @endif
</div>
