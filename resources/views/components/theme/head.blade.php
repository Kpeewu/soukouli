@props(['fichier' => 'oneui.css'])
@php($theme = app(\App\Services\ThemeService::class))
<link rel="stylesheet" @if ($fichier === 'oneui.css') id="css-main" @endif href="{{ $theme->urlFeuille($fichier) }}">
<style>{!! $theme->variablesCss() !!}</style>
