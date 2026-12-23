@props(['label', 'valeur', 'detail' => null])
<div class="doc-cartouche">
    <div class="label">{{ $label }}</div>
    <div class="valeur">{{ $valeur }}</div>
    @if ($detail)<div class="muted">{{ $detail }}</div>@endif
</div>
