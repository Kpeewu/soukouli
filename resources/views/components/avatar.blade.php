@props(['name' => '', 'src' => null, 'size' => 36, 'thumb' => false])
@php
    $palette = ['var(--couleur-principale, #5179d6)', '#3c9d6e', '#e07a3f', '#9b59b6', '#d9534f', '#16a2b8', '#c0912f', '#6c757d', '#e83e8c', '#2f6f9f'];
    $words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    $color = $palette[crc32(mb_strtolower(trim((string) $name))) % count($palette)];
    $px = (int) $size;
    $thumbStyle = $thumb ? 'box-shadow: 0 0 0 4px rgba(255,255,255,.3);' : '';
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}"
        {{ $attributes->merge(['class' => 'rounded-circle flex-shrink-0']) }}
        style="width: {{ $px }}px; height: {{ $px }}px; object-fit: cover; {{ $thumbStyle }}" />
@else
    <span {{ $attributes->merge(['class' => 'avatar-initials']) }} title="{{ $name }}"
        style="width: {{ $px }}px; height: {{ $px }}px; font-size: {{ max(9, round($px * 0.4)) }}px; background-color: {{ $color }}; {{ $thumbStyle }}">{{ $initials ?: '?' }}</span>
@endif
