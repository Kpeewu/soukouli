@props([
    'action' => null,
    'method' => 'delete',
    'variant' => 'danger',
    'icon' => 'fa-trash-alt',
    'title' => 'Supprimer',
    'confirm' => 'Voulez-vous vraiment supprimer cet élément ?',
    'type' => 'button',
])
@if ($action)
    <form action="{{ $action }}" method="POST" class="d-inline-block" @if ($confirm) onsubmit="return confirm(@js($confirm))" @endif>
        @csrf
        @if (strtolower($method) !== 'post')
            @method($method)
        @endif
        <button type="submit" {{ $attributes->merge(['class' => "btn btn-sm btn-outline-$variant"]) }} title="{{ $title }}">
            <i class="fa {{ $icon }}" aria-hidden="true"></i>
        </button>
    </form>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "btn btn-sm btn-outline-$variant"]) }} title="{{ $title }}">
        <i class="fa {{ $icon }}" aria-hidden="true"></i>
    </button>
@endif
