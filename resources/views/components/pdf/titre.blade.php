@props(['sousTitre' => null])
<div class="doc-titre">{{ $slot }}</div>
@if ($sousTitre)<div class="doc-sous-titre">{{ $sousTitre }}</div>@endif
