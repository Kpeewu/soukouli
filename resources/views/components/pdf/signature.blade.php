@props(['ville', 'date', 'titre' => null, 'nom' => null, 'cachet' => null, 'signature' => null])
{{-- Bloc signataire : cachet et signature superposes, zone vide si absents (signature manuelle) --}}
<div class="doc-signature">
    Fait à {{ ucfirst(mb_strtolower($ville)) }}, le {{ $date }}<br>
    @if ($titre)<strong>{{ $titre }}</strong>@endif
    <div class="zone-signature">
        @if ($cachet)<img class="cachet" src="{{ $cachet }}">@endif
        @if ($signature)<img class="signature" src="{{ $signature }}">@endif
    </div>
    <div class="ligne-signature">{{ $nom }}&nbsp;</div>
</div>
