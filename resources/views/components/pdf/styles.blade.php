@php use App\Support\PdfTheme as T; @endphp
<style>
    body { font-family: 'DejaVu Sans', sans-serif; color: {{ T::TEXTE }}; }
    table { border-collapse: collapse; }
    .right { text-align: right; }
    .center { text-align: center; }
    .muted { color: {{ T::TEXTE_DISCRET }}; }
    .primaire { color: {{ T::primaire() }}; }

    /* En-tete commun */
    table.doc-entete { width: 100%; }
    table.doc-entete td { vertical-align: middle; }
    table.doc-entete td.logo { width: 2.4cm; }
    table.doc-entete td.logo img { max-height: 2cm; max-width: 2.3cm; }
    table.doc-entete td.ecole { text-align: center; line-height: 1.35; }
    table.doc-entete td.droite { width: 3.8cm; text-align: right; }
    .doc-ministere { font-size: 0.75em; text-transform: uppercase; color: {{ T::TEXTE_DISCRET }}; }
    .doc-nom-ecole { font-size: 1.25em; font-weight: bold; color: {{ T::primaire() }}; margin: 2px 0; text-transform: uppercase; }
    .doc-republique { text-align: right; font-size: 0.85em; line-height: 1.4; }
    .doc-republique .pays { font-weight: bold; text-transform: uppercase; color: {{ T::secondaire() }}; }
    .doc-republique .devise { font-size: 0.85em; text-transform: uppercase; color: {{ T::TEXTE_DISCRET }}; }
    .doc-cartouche { border: 1.5px solid {{ T::primaire() }}; border-radius: 4px; text-align: center; padding: 4px; }
    .doc-cartouche .label { font-size: 0.8em; color: {{ T::primaire() }}; text-transform: uppercase; }
    .doc-cartouche .valeur { font-size: 1.05em; font-weight: bold; margin: 1px 0; color: {{ T::secondaireFonce() }}; }
    .doc-bande { height: 3px; background: {{ T::primaire() }}; margin: 6px 0 2px; }
    .doc-bande-fine { height: 1px; background: {{ T::tertiaire() }}; margin-bottom: 8px; }

    /* Titres et blocs */
    .doc-titre { text-align: center; font-size: 1.4em; font-weight: bold; letter-spacing: 2px; color: {{ T::primaire() }}; margin: 4px 0 2px; text-transform: uppercase; }
    .doc-sous-titre { text-align: center; color: {{ T::secondaire() }}; font-weight: bold; margin-bottom: 8px; }
    table.doc-infos { width: 100%; background: {{ T::fond() }}; border: 1px solid {{ T::tertiaire() }}; }
    table.doc-infos td { padding: 4px 6px; }
    table.doc-infos td.label { color: {{ T::TEXTE_DISCRET }}; }
    .doc-section { background: {{ T::primaire() }}; color: #fff; font-weight: bold; text-transform: uppercase; padding: 4px 8px; }

    /* Tableaux */
    table.doc-table { width: 100%; }
    table.doc-table th { background: {{ T::primaire() }}; color: #fff; padding: 5px 6px; text-align: left; border: 1px solid {{ T::primaire() }}; }
    table.doc-table td { border-bottom: 1px solid {{ T::bordureTableau() }}; padding: 5px 6px; }
    table.doc-table.grille td { border: 1px solid {{ T::bordureTableau() }}; }
    table.doc-table tr.alt td { background: {{ \App\Support\Couleur::eclaircir(T::primaire(), 0.95) }}; }
    table.doc-table tr.total td { background: {{ T::fond() }}; font-weight: bold; border-bottom: 2px solid {{ T::primaire() }}; }

    /* Signature */
    .doc-signature { text-align: center; }
    .zone-signature { position: relative; height: 2.4cm; margin: 2px 0; }
    .zone-signature img.cachet { position: absolute; left: 0.5cm; top: 0; height: 2.3cm; opacity: 0.85; }
    .zone-signature img.signature { position: absolute; left: 1.4cm; top: 0.25cm; height: 1.8cm; max-width: 4.5cm; }
    .ligne-signature { border-top: 1px solid {{ T::tertiaire() }}; margin: 0 0.6cm; padding-top: 2px; font-weight: bold; color: {{ T::secondaireFonce() }}; }

    /* Verification, pied, annulation */
    .doc-verif { font-size: 0.75em; color: {{ T::TEXTE_DISCRET }}; line-height: 1.4; }
    .doc-verif td { vertical-align: top; }
    .doc-verif img { width: 2.2cm; height: 2.2cm; margin-right: 6px; }
    .doc-verif .url { font-size: 0.9em; color: {{ T::secondaire() }}; }
    .doc-footer { text-align: center; font-size: 0.75em; color: {{ T::TEXTE_DISCRET }}; margin-top: 8px; border-top: 1px solid {{ T::BORDURE }}; padding-top: 4px; }
    .doc-annule { border: 2px solid #c00; color: #c00; text-align: center; padding: 5px; margin-top: 8px; }
</style>
