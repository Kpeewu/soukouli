@props(['annee' => null])
<div class="doc-republique">
    <div class="pays">République Togolaise</div>
    <div class="devise">Travail - Liberté - Patrie</div>
    @if ($annee)<div style="margin-top: 4px;"><strong>Année scolaire</strong><br>{{ $annee }}</div>@endif
</div>
