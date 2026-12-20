{{-- Charges de famille d'un salarié. Attend $payee (Professeur|User) et $editable (bool). --}}
@if ($editable)
    <div class="row">
        <div class="col-sm-6">
            <div class="form-group">
                <label for="personnes_a_charge">Personnes à charge</label>
                <input type="number" step="1" min="0" max="20" name="personnes_a_charge" id="personnes_a_charge"
                       class="form-control @error('personnes_a_charge') is-invalid @enderror"
                       value="{{ old('personnes_a_charge', $payee->personnes_a_charge ?? 0) }}">
                @error('personnes_a_charge')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label class="d-block">&nbsp;</label>
                <div class="custom-control custom-checkbox mt-2">
                    <input type="checkbox" class="custom-control-input" id="marie" name="marie" value="1"
                           @checked(old('marie', $payee->marie ?? false))>
                    <label class="custom-control-label" for="marie">Marié(e)</label>
                </div>
            </div>
        </div>
    </div>
@else
    <p class="text-muted mb-0 mt-2">
        {{ (int) ($payee->personnes_a_charge ?? 0) }} personne(s) à charge · {{ ($payee->marie ?? false) ? 'Marié(e)' : 'Non marié(e)' }}
    </p>
@endif
