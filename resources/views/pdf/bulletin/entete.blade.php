{{-- En-tete commun des bulletins de notes (bulletin individuel et lot par classe) --}}
@php
    $indiceTrimestre = intval(substr($trimestre->intitule, 10, 1));
    $suffixe = $indiceTrimestre === 1 ? 'er' : 'ème';
    $timestamp = $eleve->date_naissance ? strtotime($eleve->date_naissance) : false;
    $dateNaissance = $timestamp ? date('d/m/Y', $timestamp) : '-';
    $feminin = strtoupper((string) $eleve->sexe) === 'F';
    $statut = $eleve->redoublant ? ($feminin ? 'Redoublante' : 'Redoublant') : ($feminin ? 'Nouvelle' : 'Nouveau');
@endphp

<x-pdf.entete :school="$school" :logo="$logo">
    <x-slot:droite>
        <x-pdf.republique :annee="$trimestre->promotion->anneeScolaire->annee ?? null" />
    </x-slot:droite>
</x-pdf.entete>

<div class="doc-titre" style="font-size:15px; margin:2px 0 6px;">
    Bulletin de notes du {{ $indiceTrimestre }}<sup>{{ $suffixe }}</sup> trimestre
</div>

<table class="doc-infos" style="font-size:11px; margin-bottom:6px;">
    <tr>
        <td class="label" style="width:10%;">Élève</td>
        <td style="width:40%;"><strong style="font-size:12.5px;">{{ mb_strtoupper($eleve->nom) }} {{ $eleve->prenom }}</strong></td>
        <td class="label" style="width:10%;">Classe</td>
        <td style="width:20%;"><strong>{{ $classe->nom }}</strong></td>
        <td class="label" style="width:9%;">Effectif</td>
        <td><strong>{{ count($classe->eleves) }}</strong></td>
    </tr>
    <tr>
        <td class="label">Né(e) le</td>
        <td>{{ $dateNaissance }} &nbsp; <span class="muted">Sexe :</span> {{ $eleve->sexe }}</td>
        <td class="label">Matricule</td>
        <td>{{ $eleve->matricule ?: '-' }}</td>
        <td class="label">Statut</td>
        <td>{{ $statut }}</td>
    </tr>
</table>
