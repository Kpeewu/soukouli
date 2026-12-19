@props(['variant' => 'success', 'icon' => 'fa-pencil-alt', 'title' => 'Modifier'])
<a {{ $attributes->merge(['class' => "btn btn-sm btn-outline-$variant", 'title' => $title]) }}>
    <i class="fa {{ $icon }}" aria-hidden="true"></i>
</a>
