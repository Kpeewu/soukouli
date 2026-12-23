@props(['school', 'logo' => null, 'ministere' => true])
{{-- En-tete commun des documents : logo, etablissement, colonne de droite libre (slot "droite") --}}
<table class="doc-entete">
    <tr>
        <td class="logo">
            @if ($logo)<img src="{{ $logo }}">@endif
        </td>
        <td class="ecole">
            @if ($ministere)
                <div class="doc-ministere">Ministère des Enseignements Primaire et Secondaire,<br>Technique et de l'Artisanat</div>
            @endif
            <div class="doc-nom-ecole">{{ $school['type'] }} {{ $school['name'] }}</div>
            <div><em>{{ $school['motto'] }}</em></div>
            <div class="muted">
                {{ $school['bp'] }} {{ $school['city'] }} - {{ $school['country'] }}
                @if (!empty($school['phone'])) · Tél : {{ $school['phone'] }}@endif
                @if (!empty($school['email'])) · {{ $school['email'] }}@endif
            </div>
        </td>
        <td class="droite">{{ $droite ?? '' }}</td>
    </tr>
</table>
<div class="doc-bande"></div>
<div class="doc-bande-fine"></div>
