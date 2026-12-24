/**
 * Tutoriel interactif générique et animé.
 *
 * Aucune visite n'est écrite page par page : à l'ouverture d'une page, le moteur analyse ce qui est
 * réellement affiché (le serveur ne rend que les boutons et menus autorisés pour le rôle) et construit
 * une visite guidée : projecteur animé, curseur, bulle explicative, consignes adaptées au rôle.
 *
 * Configuration injectée par resources/views/components/tutoriel.blade.php (window.SoukouliTutoriel).
 */
(function () {
    'use strict';

    var C = window.SoukouliTutoriel;
    if (!C || !C.urls) {
        return;
    }

    var REDUIT = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var MAX_ETAPES_PAGE = 12;
    var MAX_SECTIONS_MENU = 8;

    /* ------------------------------------------------------------------ */
    /* Outils                                                              */
    /* ------------------------------------------------------------------ */

    function $$(selecteur, racine) {
        return Array.prototype.slice.call((racine || document).querySelectorAll(selecteur));
    }

    function normaliser(texte) {
        return (texte || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function propre(texte, max) {
        var t = (texte || '').replace(/\s+/g, ' ').trim();
        max = max || 60;
        return t.length > max ? t.slice(0, max - 1).trim() + '…' : t;
    }

    function libelle(el) {
        if (!el) {
            return '';
        }
        var t = el.innerText || el.value || '';
        if (!propre(t)) {
            t = el.getAttribute('title') || el.getAttribute('aria-label') || el.getAttribute('data-original-title') || el.getAttribute('placeholder') || '';
        }
        return propre(t);
    }

    function icones(el) {
        return $$('i, svg, span[class*="fa-"], span[class*="si-"]', el).map(function (i) {
            return (i.getAttribute('class') || '');
        }).join(' ');
    }

    /** Visible à l'écran : affiché, non masqué, de taille non nulle et horizontalement dans la fenêtre. */
    function visible(el) {
        if (!el || !el.getClientRects || !el.getClientRects().length) {
            return false;
        }
        if (el.closest('#tuto-racine')) {
            return false;
        }
        var r = el.getBoundingClientRect();
        if (r.width < 4 || r.height < 4) {
            return false;
        }
        if (r.right <= 0 || r.left >= window.innerWidth) {
            return false;
        }
        var s = window.getComputedStyle(el);
        if (s.visibility === 'hidden' || parseFloat(s.opacity) === 0) {
            return false;
        }
        // Contenu d'une modale fermée ou d'un menu déroulant fermé
        var modale = el.closest('.modal');
        if (modale && !modale.classList.contains('show')) {
            return false;
        }
        var menu = el.closest('.dropdown-menu');
        if (menu && !menu.classList.contains('show')) {
            return false;
        }
        return true;
    }

    function actif(el) {
        return visible(el) && !el.disabled && !el.classList.contains('disabled');
    }

    function principal() {
        return document.getElementById('main-container') || document.body;
    }

    function titrePage() {
        if (C.page === 'dashboard') {
            return 'Tableau de bord';
        }
        if (C.page === 'espace-eleve.index') {
            return 'Mon espace';
        }
        if (C.page === 'espace-parent.index') {
            return 'Mes enfants';
        }
        var h1 = document.querySelector('#main-container .bg-body-light h1, #main-container h1, #main-container .h3');
        return h1 ? propre(h1.innerText, 80) : propre(document.title, 80);
    }

    function liste(elements, max) {
        max = max || 5;
        var noms = elements.slice(0, max).map(function (n) { return '« ' + n + ' »'; });
        var reste = elements.length - max;
        return noms.join(', ') + (reste > 0 ? ' et ' + reste + ' autre' + (reste > 1 ? 's' : '') : '');
    }

    function rectUnion(elements) {
        var r = null;
        elements.forEach(function (el) {
            var b = el.getBoundingClientRect();
            if (b.width === 0 && b.height === 0) {
                return;
            }
            if (!r) {
                r = { left: b.left, top: b.top, right: b.right, bottom: b.bottom };
            } else {
                r.left = Math.min(r.left, b.left);
                r.top = Math.min(r.top, b.top);
                r.right = Math.max(r.right, b.right);
                r.bottom = Math.max(r.bottom, b.bottom);
            }
        });
        if (!r) {
            return null;
        }
        r.width = r.right - r.left;
        r.height = r.bottom - r.top;
        return r;
    }

    function poster(url, donnees) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': C.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(donnees || {})
        }).catch(function () { /* silencieux : le tutoriel n'est jamais bloquant */ });
    }

    /* ------------------------------------------------------------------ */
    /* Rôle : formulations adaptées                                        */
    /* ------------------------------------------------------------------ */

    var role = C.role || {};

    var ICONES_ROLE = {
        admin: 'fa-user-shield',
        directeur: 'fa-user-tie',
        comptable: 'fa-calculator',
        secretaire: 'fa-folder-open',
        surveillant: 'fa-user-clock',
        professeur: 'fa-chalkboard-teacher',
        eleve: 'fa-user-graduate',
        parent: 'fa-users'
    };

    function noteRole() {
        var cycle = role.cycle ? 'au cycle ' + role.cycle : null;
        switch (role.famille) {
            case 'admin':
                return 'Vous avez accès à l\'ensemble des réglages de l\'application.';
            case 'directeur':
                return cycle && !role.general
                    ? 'Les données affichées sont limitées ' + cycle + '.'
                    : 'Vous supervisez l\'ensemble des cycles de l\'établissement.';
            case 'secretaire':
                return (cycle && !role.general ? 'Les listes affichées sont limitées ' + cycle + '. ' : '')
                    + 'Vous pouvez inscrire les élèves et encaisser les paiements ; l\'annulation d\'un reçu reste réservée à la comptabilité.';
            case 'comptable':
                return (cycle && !role.general ? 'Les données affichées sont limitées ' + cycle + '. ' : '')
                    + 'Vous suivez les paiements, les reçus, l\'échéancier et les salaires.';
            case 'surveillant':
                return 'Vous gérez l\'assiduité des élèves : absences et retards.';
            case 'professeur':
                return 'Vous ne voyez que vos propres classes et vos cours.'
                    + (role.vacataire ? ' En tant que vacataire, pensez à saisir le pointage de vos heures.' : '');
            case 'eleve':
                return 'Cet espace est en consultation : vous y retrouvez vos notes, vos devoirs et votre emploi du temps.';
            case 'parent':
                return 'Cet espace est en consultation : vous y suivez les notes, les devoirs, l\'emploi du temps, les frais et les bulletins de vos enfants.';
            default:
                return '';
        }
    }

    /* ------------------------------------------------------------------ */
    /* Intentions des boutons                                              */
    /* ------------------------------------------------------------------ */

    var INTENTIONS = [
        ['supprimer', /supprim|effacer|retirer|fa-trash|si-trash|\/delete|destroy/],
        ['annuler', /annul|fa-ban|fa-undo/],
        ['imprimer', /imprim|pdf|telecharg|export|excel|bulletin|attestation|fa-print|fa-download|fa-file-pdf|fa-file-excel|si-printer|carte/],
        ['importer', /import|fa-upload|fa-file-import|si-cloud-upload/],
        ['payer', /paiement|payer|encaiss|regler|versement|fa-money|fa-cash|fa-coins|fa-wallet/],
        ['modifier', /modifi|editer|\bedit|fa-pen|fa-pencil|fa-edit|si-pencil|\/edit/],
        ['creer', /ajout|nouve|creer|inscri|fa-plus|si-plus|\/create/],
        ['generer', /gener|calcul|lancer|fa-cogs|fa-magic|fa-sync/],
        ['enregistrer', /enregistr|valider|sauvegard|confirmer|soumettre|appliquer|fa-save|fa-check/],
        ['filtrer', /filtr|recherch|fa-search|fa-filter/],
        ['voir', /voir|detail|consulter|afficher|ouvrir|fiche|liste|fa-eye|si-eye|\/show/]
    ];

    function intention(el) {
        var cle = normaliser([
            libelle(el), el.getAttribute('title') || '', el.getAttribute('data-original-title') || '',
            icones(el), el.getAttribute('href') || '', el.getAttribute('formaction') || ''
        ].join(' '));
        for (var i = 0; i < INTENTIONS.length; i++) {
            if (INTENTIONS[i][1].test(cle)) {
                return INTENTIONS[i][0];
            }
        }
        return 'action';
    }

    function consigne(el) {
        var nom = libelle(el) || 'ce bouton';
        var intent = intention(el);
        var t;
        switch (intent) {
            case 'creer':
                t = 'ajouter un nouvel élément : un formulaire s\'ouvre, remplissez-le puis enregistrez.';
                break;
            case 'modifier':
                t = 'corriger ou compléter des informations déjà enregistrées.';
                break;
            case 'supprimer':
                t = 'supprimer. Attention : l\'action est définitive, une confirmation vous sera demandée.';
                break;
            case 'annuler':
                t = role.famille === 'secretaire'
                    ? 'annuler. Si l\'action concerne un reçu, elle peut être réservée à la comptabilité.'
                    : 'annuler. L\'opération est conservée dans l\'historique et ne peut pas être défaite.';
                break;
            case 'imprimer':
                t = 'obtenir un document (PDF ou Excel) à imprimer ou à enregistrer sur votre ordinateur.';
                break;
            case 'importer':
                t = 'charger un fichier (Excel ou CSV) et créer plusieurs éléments en une seule fois.';
                break;
            case 'payer':
                t = (role.famille === 'comptable' || role.famille === 'secretaire' || role.famille === 'directeur')
                    ? 'enregistrer un paiement : un reçu numéroté est émis automatiquement.'
                    : 'consulter les paiements.';
                break;
            case 'generer':
                t = 'lancer le traitement automatique (génération ou calcul).';
                break;
            case 'enregistrer':
                t = 'valider vos saisies. Vérifiez les informations avant de cliquer.';
                break;
            case 'filtrer':
                t = 'rechercher ou filtrer les informations affichées.';
                break;
            case 'voir':
                t = 'afficher le détail.';
                break;
            default:
                t = 'effectuer cette action.';
        }
        var phrase = 'Cliquez sur « ' + nom + ' » pour ' + t;
        if (el.getAttribute('data-toggle') === 'modal') {
            phrase += ' Une fenêtre s\'ouvre par-dessus la page.';
        } else if (el.getAttribute('target') === '_blank') {
            phrase += ' Le document s\'ouvre dans un nouvel onglet.';
        }
        return { texte: phrase, intention: intent };
    }

    /* ------------------------------------------------------------------ */
    /* Analyse de la page                                                  */
    /* ------------------------------------------------------------------ */

    function construireEtapes(options) {
        var etapes = [];
        var utilises = [];

        function dejaUtilise(el) {
            return utilises.some(function (u) { return u === el || u.contains(el); });
        }

        function marquer(els) {
            (Array.isArray(els) ? els : [els]).forEach(function (e) { utilises.push(e); });
        }

        function ajouter(etape) {
            etapes.push(etape);
        }

        /* --- 2. Tour d'accueil : menu latéral et barre du haut --- */
        if (options.accueil) {
            var sidebar = document.getElementById('sidebar');
            var titres = $$('#sidebar .nav-main-heading').filter(visible);

            if (sidebar && visible(sidebar.querySelector('.content-side') || sidebar)) {
                var nomsSections = titres.map(function (h) { return propre(h.innerText, 40); });
                ajouter({
                    cibles: [sidebar.querySelector('.content-side') || sidebar],
                    titre: 'Le menu principal',
                    texte: 'Ce menu regroupe toutes les pages auxquelles votre rôle de ' + (role.libelle || 'utilisateur').toLowerCase()
                        + ' vous donne accès' + (nomsSections.length ? ', classées en sections : ' + liste(nomsSections, 8) + '.' : '.')
                        + '\nCliquez sur un lien pour ouvrir la page correspondante ; « Tableau de bord » vous ramène à l\'accueil.',
                    geste: 'montrer',
                    menu: true
                });

                titres.slice(0, MAX_SECTIONS_MENU).forEach(function (h) {
                    var groupe = [h];
                    var noms = [];
                    var li = h.nextElementSibling;
                    while (li && !li.classList.contains('nav-main-heading')) {
                        if (visible(li)) {
                            groupe.push(li);
                            var lien = li.querySelector(':scope > a .nav-main-link-name') || li.querySelector(':scope > a');
                            if (lien) {
                                noms.push(propre(lien.innerText, 40));
                            }
                        }
                        li = li.nextElementSibling;
                    }
                    if (groupe.length < 2) {
                        return;
                    }
                    var nomSection = propre(h.innerText, 40);
                    ajouter({
                        cibles: groupe,
                        titre: 'Section « ' + nomSection + ' »',
                        texte: 'Cette section contient : ' + liste(noms, 6) + '.\n'
                            + (noms.length > 1 ? 'Cliquez sur l\'un de ces liens pour y accéder.' : 'Cliquez sur ce lien pour y accéder.')
                            + (groupe.some(function (g) { return g.querySelector('.nav-main-submenu'); })
                                ? ' Les flèches déplient des sous-menus (par cycle, niveau ou classe).' : ''),
                        geste: 'montrer',
                        menu: true
                    });
                });
            }

            var annee = document.getElementById('change-year');
            if (actif(annee)) {
                var badge = annee.parentElement.querySelector('.badge-warning');
                ajouter({
                    cibles: badge && visible(badge) ? [annee, badge] : [annee],
                    titre: 'L\'année scolaire',
                    texte: 'Choisissez ici l\'année scolaire à consulter. Toute l\'application affiche alors les données de cette année.'
                        + (badge && visible(badge) ? '\nLe badge orange indique que vous consultez une année archivée : revenez à l\'année en cours pour travailler normalement.' : ''),
                    geste: 'cliquer'
                });
            }

            var cloche = document.getElementById('page-header-notifications-dropdown');
            if (actif(cloche)) {
                ajouter({
                    cibles: [cloche],
                    titre: 'Vos notifications',
                    texte: 'La cloche vous prévient des événements qui vous concernent. Le chiffre rouge indique le nombre de notifications non lues.\nCliquez dessus pour les lire ou pour toutes les marquer comme lues.',
                    geste: 'cliquer'
                });
            }

            var compte = document.getElementById('page-header-user-dropdown');
            if (actif(compte)) {
                ajouter({
                    cibles: [compte],
                    titre: 'Votre compte',
                    texte: 'Ce menu donne accès à votre profil (informations personnelles, mot de passe), à l\'option « Tutoriel » pour activer ou désactiver ce guide, et à la déconnexion.',
                    geste: 'cliquer'
                });
            }

            var aide = document.getElementById('tutoriel-aide');
            if (actif(aide)) {
                ajouter({
                    cibles: [aide],
                    titre: 'Besoin d\'aide ?',
                    texte: 'Sur n\'importe quelle page, cliquez sur ce point d\'interrogation pour revoir son guide pas à pas.',
                    geste: 'cliquer'
                });
            }
        }

        var debutPage = etapes.length;
        var main = principal();

        /* --- 3. Retour et fil d'Ariane --- */
        var retour = $$('.js-back-button', main).filter(actif)[0];
        var ariane = $$('.breadcrumb', main).filter(visible)[0];
        if (retour) {
            marquer(retour);
            ajouter({
                cibles: [retour],
                titre: 'Revenir en arrière',
                texte: 'Le bouton « ' + (libelle(retour) || 'Retour') + ' » vous ramène à la page précédente, en conservant vos filtres et votre position dans la liste.'
                    + (ariane ? '\nLe chemin affiché en haut à droite rappelle où vous vous trouvez dans l\'application.' : ''),
                geste: 'cliquer'
            });
        }

        /* --- 4. Alertes affichées --- */
        var alerte = $$('.alert', main).filter(function (a) {
            return visible(a) && !a.closest('form') && propre(a.innerText).length > 3;
        })[0];
        if (alerte) {
            marquer(alerte);
            var type = alerte.classList.contains('alert-danger') ? 'Erreur'
                : alerte.classList.contains('alert-warning') ? 'Avertissement'
                    : alerte.classList.contains('alert-success') ? 'Confirmation' : 'Information';
            ajouter({
                cibles: [alerte],
                titre: 'Message : ' + type.toLowerCase(),
                texte: 'Lisez ce message, il concerne directement votre travail sur cette page :\n« ' + propre(alerte.innerText, 160) + ' »'
                    + (alerte.querySelector('.close') ? '\nVous pouvez le fermer avec la croix.' : ''),
                geste: 'montrer'
            });
        }

        /* --- 5. Indicateurs et graphiques --- */
        var tuiles = $$('.block', main).filter(function (b) {
            return visible(b) && !b.querySelector('table, form, canvas, .block')
                && b.querySelector('.font-size-h1, .font-size-h2, .font-size-h3, .display-4');
        });
        if (tuiles.length >= 2) {
            var rangee = tuiles[0].closest('.row') || tuiles[0].parentElement;
            var groupeTuiles = tuiles.filter(function (t) { return rangee.contains(t); });
            if (groupeTuiles.length < 2) {
                groupeTuiles = tuiles.slice(0, 4);
            }
            var nomsTuiles = groupeTuiles.map(function (t) {
                var l = t.querySelector('.text-muted, .text-uppercase, .font-size-sm, .font-w600');
                return l ? propre(l.innerText, 40) : '';
            }).filter(Boolean);
            marquer(groupeTuiles);
            ajouter({
                cibles: groupeTuiles,
                titre: 'Les chiffres clés',
                texte: 'Ces indicateurs résument la situation en un coup d\'œil'
                    + (nomsTuiles.length ? ' : ' + liste(nomsTuiles, 6) : '') + '.'
                    + '\nIls se mettent à jour automatiquement à chaque visite, selon l\'année scolaire sélectionnée.'
                    + (groupeTuiles.some(function (t) { return t.tagName === 'A' || t.querySelector('a'); }) ? ' Cliquez sur un indicateur pour voir le détail.' : ''),
                geste: 'montrer'
            });
        }

        var graphique = $$('canvas', main).filter(visible)[0];
        if (graphique) {
            var blocGraph = graphique.closest('.block') || graphique;
            var titreGraph = blocGraph.querySelector('.block-title');
            marquer(blocGraph);
            ajouter({
                cibles: [blocGraph],
                titre: titreGraph ? propre(titreGraph.innerText, 50) : 'Graphique',
                texte: 'Ce graphique montre l\'évolution des données. Survolez une barre ou un point pour afficher la valeur exacte.',
                geste: 'montrer'
            });
        }

        /* --- 6. Boutons d'action (en-tête de page et en-têtes de blocs) --- */
        var conteneurs = $$('.bg-body-light, .block-header, .block-options', main).filter(visible);
        var groupesActions = [];
        conteneurs.forEach(function (cont) {
            if (groupesActions.some(function (g) { return g.conteneur.contains(cont); })) {
                return;
            }
            var boutons = $$('a.btn, button.btn, a.dropdown-toggle', cont).filter(function (b) {
                return actif(b) && !dejaUtilise(b) && !b.closest('table') && !b.closest('.dropdown-menu')
                    && !b.closest('.nav-tabs, .nav-pills');
            });
            if (boutons.length) {
                groupesActions.push({ conteneur: cont, boutons: boutons });
            }
        });

        groupesActions.slice(0, 4).forEach(function (g) {
            marquer(g.boutons);
            var bloc = g.conteneur.closest('.block');
            var titreBloc = bloc ? bloc.querySelector('.block-title') : null;
            if (g.boutons.length === 1) {
                var c = consigne(g.boutons[0]);
                ajouter({
                    cibles: g.boutons,
                    titre: titreBloc ? 'Action : ' + propre(titreBloc.innerText, 40) : 'Action disponible',
                    texte: c.texte,
                    geste: 'cliquer',
                    danger: c.intention === 'supprimer'
                });
            } else {
                ajouter({
                    cibles: g.boutons,
                    titre: titreBloc ? 'Actions : ' + propre(titreBloc.innerText, 40) : 'Actions disponibles',
                    texte: 'Voici ce que vous pouvez faire ici :\n' + g.boutons.slice(0, 6).map(function (b) {
                        return '• ' + consigne(b).texte;
                    }).join('\n'),
                    geste: 'cliquer'
                });
            }
        });

        /* --- 7. Onglets --- */
        $$('.nav-tabs, .nav-pills', main).filter(visible).slice(0, 2).forEach(function (nav) {
            var onglets = $$('.nav-link', nav).filter(visible);
            if (onglets.length < 2) {
                return;
            }
            marquer(nav);
            var actifOnglet = onglets.filter(function (o) { return o.classList.contains('active'); })[0];
            ajouter({
                cibles: [nav],
                titre: 'Les onglets',
                texte: 'Le contenu de la page est réparti en ' + onglets.length + ' onglets : '
                    + liste(onglets.map(function (o) { return libelle(o); }), 8) + '.'
                    + (actifOnglet ? '\nVous êtes sur « ' + libelle(actifOnglet) + ' ».' : '')
                    + ' Cliquez sur un onglet pour afficher sa partie.',
                geste: 'cliquer'
            });
        });

        /* --- 8. Filtres --- */
        $$('form', main).filter(function (f) {
            return (f.getAttribute('method') || 'get').toLowerCase() === 'get' && visible(f) && !dejaUtilise(f)
                && !f.closest('.dataTables_wrapper');
        }).slice(0, 1).forEach(function (f) {
            var champs = $$('select, input:not([type=hidden]):not([type=submit])', f).filter(function (c) {
                return visible(c) || (c.tagName === 'SELECT' && c.nextElementSibling && visible(c.nextElementSibling));
            });
            if (!champs.length) {
                return;
            }
            marquer(f);
            var nomsChamps = champs.map(nomChamp).filter(Boolean);
            ajouter({
                cibles: [f],
                titre: 'Filtrer l\'affichage',
                texte: 'Utilisez ces filtres' + (nomsChamps.length ? ' (' + liste(nomsChamps, 5) + ')' : '')
                    + ' pour n\'afficher que ce qui vous intéresse.'
                    + ($$('button, input[type=submit]', f).some(actif) ? ' Validez ensuite avec le bouton du filtre.' : ' L\'affichage se met à jour dès que vous changez une valeur.'),
                geste: 'cliquer'
            });
        });

        var rechercheNav = $$('.js-cycle-classe-search', main).filter(actif)[0];
        if (rechercheNav && !dejaUtilise(rechercheNav)) {
            marquer(rechercheNav);
            ajouter({
                cibles: [rechercheNav],
                titre: 'Trouver une classe',
                texte: 'Tapez le nom d\'une classe ou d\'un niveau pour filtrer la liste ci-dessous, puis cliquez sur la classe voulue.',
                geste: 'saisir'
            });
        }

        /* --- 9. Tableaux --- */
        $$('table', main).filter(function (t) {
            return visible(t) && !dejaUtilise(t) && !t.closest('.modal') && t.querySelector('tbody tr');
        }).slice(0, 2).forEach(function (table) {
            var enveloppe = table.closest('.dataTables_wrapper');
            var colonnes = $$('thead th', table).map(function (th) { return propre(th.innerText, 30); })
                .filter(function (n) { return n && !/^actions?$/i.test(n); });
            var lignes = $$('tbody tr', table).filter(function (tr) { return !tr.querySelector('.dataTables_empty'); });
            marquer(table);

            var cibleTableau = table.querySelector('thead') || table;
            ajouter({
                cibles: [cibleTableau],
                titre: 'Le tableau',
                texte: (lignes.length ? 'Ce tableau affiche ' + lignes.length + ' ligne' + (lignes.length > 1 ? 's' : '') + (enveloppe ? ' sur cette page' : '') + '.' : 'Ce tableau est vide pour le moment.')
                    + (colonnes.length ? '\nColonnes : ' + liste(colonnes, 7) + '.' : '')
                    + (enveloppe ? '\nCliquez sur le titre d\'une colonne pour trier (un second clic inverse l\'ordre).' : ''),
                geste: 'montrer'
            });

            if (enveloppe) {
                var recherche = enveloppe.querySelector('.dataTables_filter input');
                var outilsDt = [recherche, enveloppe.querySelector('.dataTables_length'), enveloppe.querySelector('.dt-buttons')].filter(visible);
                if (outilsDt.length) {
                    marquer(outilsDt);
                    var exporte = enveloppe.querySelector('.dt-buttons');
                    ajouter({
                        cibles: outilsDt,
                        titre: 'Rechercher dans la liste',
                        texte: (recherche && visible(recherche) ? 'Tapez un nom, un matricule ou n\'importe quel mot dans « Rechercher » : la liste se filtre instantanément. ' : '')
                            + (enveloppe.querySelector('.dataTables_length') ? 'Choisissez combien de lignes afficher par page. ' : '')
                            + (exporte && visible(exporte) ? '\nLes boutons d\'export permettent de copier, imprimer ou télécharger la liste.' : ''),
                        geste: recherche && visible(recherche) ? 'saisir' : 'cliquer'
                    });
                }
                var pagination = enveloppe.querySelector('.dataTables_paginate');
                if (visible(pagination) && $$('.paginate_button', pagination).filter(visible).length > 3) {
                    marquer(pagination);
                    ajouter({
                        cibles: [pagination],
                        titre: 'Changer de page',
                        texte: 'La liste est répartie sur plusieurs pages : utilisez ces boutons pour passer à la page suivante ou précédente.',
                        geste: 'cliquer'
                    });
                }
            }

            var cases = $$('tbody input[type=checkbox]', table).filter(visible);
            if (cases.length) {
                var caseTout = table.querySelector('thead input[type=checkbox]');
                ajouter({
                    cibles: [caseTout && visible(caseTout) ? caseTout : cases[0]],
                    titre: 'Sélection multiple',
                    texte: 'Cochez une ou plusieurs lignes pour appliquer une action à toutes en même temps.'
                        + (caseTout && visible(caseTout) ? ' La case de l\'en-tête coche ou décoche toute la liste.' : '')
                        + '\nLes boutons d\'action groupée se débloquent dès qu\'une ligne est cochée.',
                    geste: 'cliquer'
                });
            }

            var premiere = lignes[0];
            if (premiere) {
                var actionsLigne = $$('a.btn, button.btn, a[title], button[title], a[data-toggle], .dropdown-toggle', premiere).filter(actif);
                // Dédoublonnage (un lien qui contient un bouton)
                actionsLigne = actionsLigne.filter(function (a, i) {
                    return !actionsLigne.some(function (b, j) { return j !== i && b.contains(a) && b !== a; });
                });
                if (actionsLigne.length) {
                    marquer(actionsLigne);
                    var vus = {};
                    var consignes = [];
                    actionsLigne.forEach(function (b) {
                        var cs = consigne(b);
                        if (!vus[cs.texte]) {
                            vus[cs.texte] = true;
                            consignes.push('• ' + cs.texte);
                        }
                    });
                    ajouter({
                        cibles: actionsLigne,
                        titre: 'Actions sur chaque ligne',
                        texte: 'Chaque ligne du tableau propose ses propres boutons. Par exemple ici :\n' + consignes.slice(0, 6).join('\n'),
                        geste: 'cliquer'
                    });
                } else {
                    var lienLigne = premiere.querySelector('a[href]');
                    if (actif(lienLigne)) {
                        ajouter({
                            cibles: [lienLigne],
                            titre: 'Ouvrir une ligne',
                            texte: 'Cliquez sur « ' + libelle(lienLigne) + ' » (ou sur l\'élément équivalent de chaque ligne) pour ouvrir sa fiche détaillée.',
                            geste: 'cliquer'
                        });
                    }
                }
            }
        });

        /* --- 10. Formulaires de saisie --- */
        $$('form', main).filter(function (f) {
            return (f.getAttribute('method') || '').toLowerCase() === 'post' && visible(f) && !dejaUtilise(f)
                && !f.closest('.modal') && f.id !== 'logout-form';
        }).map(function (f) {
            return { form: f, champs: champsSaisie(f) };
        }).filter(function (o) {
            return o.champs.length >= 2;
        }).slice(0, 2).forEach(function (o) {
            var f = o.form;
            var obligatoires = o.champs.filter(estObligatoire);
            var dates = o.champs.filter(function (c) { return c.type === 'date' || c.classList.contains('js-flatpickr') || c.classList.contains('flatpickr-input') || c.classList.contains('js-datepicker'); });
            var fichiers = o.champs.filter(function (c) { return c.type === 'file'; });
            var listes = o.champs.filter(function (c) { return c.tagName === 'SELECT'; });
            marquer(f);

            var details = [];
            if (obligatoires.length) {
                details.push('• ' + obligatoires.length + ' champ' + (obligatoires.length > 1 ? 's sont obligatoires' : ' est obligatoire') + ' (marqué' + (obligatoires.length > 1 ? 's' : '') + ' d\'un astérisque *).');
            }
            if (listes.length) {
                details.push('• Les listes déroulantes se choisissent d\'un clic ; certaines permettent de taper pour rechercher.');
            }
            if (dates.length) {
                details.push('• Les dates se choisissent dans le calendrier qui s\'ouvre au clic.');
            }
            if (fichiers.length) {
                details.push('• ' + (fichiers.length > 1 ? 'Des champs fichier permettent' : 'Un champ fichier permet') + ' de joindre un document ou une photo depuis votre ordinateur ou votre téléphone.');
            }
            var premiersChamps = o.champs.slice(0, 1).map(cibleChamp);
            ajouter({
                cibles: premiersChamps.length ? premiersChamps : [f],
                titre: 'Remplir le formulaire',
                texte: 'Ce formulaire comporte ' + o.champs.length + ' champs. Remplissez-les de haut en bas, en commençant par « ' + (nomChamp(o.champs[0]) || 'le premier champ') + ' ».'
                    + (details.length ? '\n' + details.join('\n') : ''),
                geste: 'saisir'
            });

            var envoi = $$('button[type=submit], input[type=submit], button:not([type])', f).filter(actif).pop();
            if (!envoi && f.id) {
                envoi = $$('[form="' + f.id + '"]').filter(actif)[0];
            }
            if (envoi && !dejaUtilise(envoi)) {
                marquer(envoi);
                ajouter({
                    cibles: [envoi],
                    titre: 'Valider',
                    texte: 'Une fois tous les champs remplis, vérifiez vos informations puis cliquez sur « ' + (libelle(envoi) || 'Enregistrer') + ' ».'
                        + '\nSi un champ est mal rempli, il s\'affiche en rouge avec une explication : corrigez-le et validez à nouveau.',
                    geste: 'cliquer'
                });
            }
        });

        /* --- 11. Autres boutons ouvrant une fenêtre --- */
        var modales = $$('[data-toggle="modal"]', main).filter(function (b) {
            return actif(b) && !dejaUtilise(b) && !b.closest('table');
        });
        if (modales.length) {
            marquer(modales);
            ajouter({
                cibles: modales.slice(0, 4),
                titre: 'Fenêtres de saisie',
                texte: modales.slice(0, 4).map(function (b) { return '• ' + consigne(b).texte; }).join('\n'),
                geste: 'cliquer'
            });
        }

        /* Plafond : on garde les premières étapes de la page */
        var page = etapes.slice(debutPage, debutPage + MAX_ETAPES_PAGE);
        etapes = etapes.slice(0, debutPage).concat(page);

        /* --- 1. Introduction --- */
        var titre = titrePage();
        var nbPage = page.length;
        etapes.unshift({
            cibles: [],
            centre: true,
            intro: true,
            titre: (options.accueil && C.premiereVisite ? 'Bienvenue, ' : 'Bonjour, ') + (C.prenom || '') + ' !',
            texte: 'En tant que ' + (role.libelle || 'utilisateur').toLowerCase() + (role.cycle && !role.general ? ' (cycle ' + role.cycle + ')' : '')
                + ', voici ce que vous pouvez faire sur la page « ' + titre + ' ».'
                + (noteRole() ? '\n' + noteRole() : '')
                + '\n' + (options.accueil ? 'Nous allons d\'abord faire le tour du menu et de la barre du haut, puis de la page. ' : '')
                + 'Laissez-vous guider : ' + (etapes.length + 2) + ' étapes, avec « Suivant » ou les flèches du clavier.'
        });

        /* --- 12. Conclusion --- */
        etapes.push({
            cibles: [],
            centre: true,
            fin: true,
            titre: nbPage ? 'Vous êtes prêt·e !' : 'C\'est tout pour cette page',
            texte: (nbPage ? 'Vous connaissez maintenant les actions possibles sur cette page.' : 'Cette page ne propose pas d\'action particulière : elle sert à consulter les informations.')
                + '\nÀ chaque nouvelle page ouverte, un guide comme celui-ci vous présentera ses fonctionnalités tant que le tutoriel est activé.'
                + '\nVous pouvez revoir ce guide à tout moment avec le bouton « ? » en haut de l\'écran.'
        });

        return etapes;
    }

    function champsSaisie(form) {
        return $$('input, select, textarea', form).filter(function (c) {
            var type = (c.getAttribute('type') || '').toLowerCase();
            if (['hidden', 'submit', 'button', 'reset'].indexOf(type) !== -1 || c.name === '_token' || c.name === '_method') {
                return false;
            }
            return visible(cibleChamp(c)) && !c.disabled && !c.readOnly;
        });
    }

    /** Élément à montrer pour un champ (Select2 et flatpickr masquent le champ d'origine). */
    function cibleChamp(c) {
        var suivant = c.nextElementSibling;
        if (suivant && (suivant.classList.contains('select2') || suivant.classList.contains('select2-container'))) {
            return suivant;
        }
        if (c.classList.contains('flatpickr-input') && c.type === 'hidden' && suivant) {
            return suivant;
        }
        return c;
    }

    function nomChamp(c) {
        var label = null;
        if (c.id) {
            label = document.querySelector('label[for="' + c.id + '"]');
        }
        if (!label) {
            var groupe = c.closest('.form-group, .col, [class*="col-"]');
            label = groupe ? groupe.querySelector('label') : null;
        }
        var t = label ? label.innerText : (c.getAttribute('placeholder') || c.getAttribute('aria-label') || '');
        return propre(t.replace(/\*/g, ''), 40);
    }

    function estObligatoire(c) {
        if (c.required) {
            return true;
        }
        var label = c.id ? document.querySelector('label[for="' + c.id + '"]') : null;
        if (!label) {
            var groupe = c.closest('.form-group');
            label = groupe ? groupe.querySelector('label') : null;
        }
        return !!(label && /\*/.test(label.innerText));
    }

    /* ------------------------------------------------------------------ */
    /* Rendu animé                                                         */
    /* ------------------------------------------------------------------ */

    var NS = 'http://www.w3.org/2000/svg';
    var ui = null;
    var etat = null;

    function creerUI() {
        var racine = document.createElement('div');
        racine.id = 'tuto-racine';
        racine.setAttribute('role', 'dialog');
        racine.setAttribute('aria-modal', 'true');
        racine.setAttribute('aria-label', 'Guide de la page');

        var svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('class', 'tuto-voile');
        svg.setAttribute('width', '100%');
        svg.setAttribute('height', '100%');
        var defs = document.createElementNS(NS, 'defs');
        var masque = document.createElementNS(NS, 'mask');
        masque.setAttribute('id', 'tuto-masque');
        var plein = document.createElementNS(NS, 'rect');
        plein.setAttribute('x', '0');
        plein.setAttribute('y', '0');
        plein.setAttribute('width', '100%');
        plein.setAttribute('height', '100%');
        plein.setAttribute('fill', 'white');
        var trou = document.createElementNS(NS, 'rect');
        trou.setAttribute('rx', '10');
        trou.setAttribute('ry', '10');
        trou.setAttribute('fill', 'black');
        masque.appendChild(plein);
        masque.appendChild(trou);
        defs.appendChild(masque);
        svg.appendChild(defs);
        var voile = document.createElementNS(NS, 'rect');
        voile.setAttribute('x', '0');
        voile.setAttribute('y', '0');
        voile.setAttribute('width', '100%');
        voile.setAttribute('height', '100%');
        voile.setAttribute('mask', 'url(#tuto-masque)');
        voile.setAttribute('class', 'tuto-voile-fond');
        svg.appendChild(voile);
        racine.appendChild(svg);

        var halo = document.createElement('div');
        halo.className = 'tuto-halo';
        racine.appendChild(halo);

        var curseur = document.createElement('div');
        curseur.className = 'tuto-curseur';
        curseur.innerHTML = '<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true">'
            + '<path d="M5 2.5l14 9.2-6.3 1.2 3.7 7.1-2.8 1.5-3.7-7.2L5 18.6z" fill="#fff" stroke="#1f2937" stroke-width="1.4" stroke-linejoin="round"/></svg>'
            + '<span class="tuto-onde"></span>';
        racine.appendChild(curseur);

        var bulle = document.createElement('div');
        bulle.className = 'tuto-bulle';
        bulle.innerHTML = ''
            + '<div class="tuto-fleche"></div>'
            + '<div class="tuto-entete">'
            + '  <span class="tuto-compteur"></span>'
            + '  <button type="button" class="tuto-fermer" aria-label="Fermer le guide">&times;</button>'
            + '</div>'
            + '<div class="tuto-icone"></div>'
            + '<h4 class="tuto-titre"></h4>'
            + '<div class="tuto-texte" aria-live="polite"></div>'
            + '<div class="tuto-progression"><span></span></div>'
            + '<div class="tuto-pastilles"></div>'
            + '<div class="tuto-pied">'
            + '  <button type="button" class="btn btn-sm btn-alt-secondary tuto-passer">Passer</button>'
            + '  <div class="tuto-nav">'
            + '    <button type="button" class="btn btn-sm btn-alt-secondary tuto-prec"><i class="fa fa-arrow-left mr-1"></i>Précédent</button>'
            + '    <button type="button" class="btn btn-sm btn-primary tuto-suiv">Suivant<i class="fa fa-arrow-right ml-1"></i></button>'
            + '  </div>'
            + '</div>'
            + '<div class="tuto-pied-fin">'
            + '  <button type="button" class="btn btn-sm btn-link text-muted tuto-desactiver">Désactiver le tutoriel</button>'
            + '</div>';
        racine.appendChild(bulle);

        document.body.appendChild(racine);

        var refs = {
            racine: racine, svg: svg, trou: trou, halo: halo, curseur: curseur, bulle: bulle,
            fleche: bulle.querySelector('.tuto-fleche'),
            compteur: bulle.querySelector('.tuto-compteur'),
            icone: bulle.querySelector('.tuto-icone'),
            titre: bulle.querySelector('.tuto-titre'),
            texte: bulle.querySelector('.tuto-texte'),
            barre: bulle.querySelector('.tuto-progression span'),
            pastilles: bulle.querySelector('.tuto-pastilles'),
            prec: bulle.querySelector('.tuto-prec'),
            suiv: bulle.querySelector('.tuto-suiv'),
            passer: bulle.querySelector('.tuto-passer'),
            fermer: bulle.querySelector('.tuto-fermer'),
            desactiver: bulle.querySelector('.tuto-desactiver')
        };

        refs.prec.addEventListener('click', function () { aller(-1); });
        refs.suiv.addEventListener('click', function () { aller(1); });
        refs.passer.addEventListener('click', function () { terminer(); });
        refs.fermer.addEventListener('click', function () { terminer(); });
        refs.desactiver.addEventListener('click', function () {
            poster(C.urls.desactiver);
            C.actif = false;
            majBascule();
            terminer();
        });
        refs.svg.addEventListener('click', function () { aller(1); });
        refs.texte.addEventListener('click', function () { finirFrappe(); });

        return refs;
    }

    /* --- Projecteur : interpolation fluide du trou et du halo --- */

    var trouActuel = null;
    var animTrou = null;

    function poserTrou(r) {
        ui.trou.setAttribute('x', r.x);
        ui.trou.setAttribute('y', r.y);
        ui.trou.setAttribute('width', Math.max(0, r.w));
        ui.trou.setAttribute('height', Math.max(0, r.h));
        ui.halo.style.transform = 'translate(' + r.x + 'px,' + r.y + 'px)';
        ui.halo.style.width = Math.max(0, r.w) + 'px';
        ui.halo.style.height = Math.max(0, r.h) + 'px';
        trouActuel = r;
    }

    function animerTrou(cible, duree, fin) {
        if (animTrou) {
            cancelAnimationFrame(animTrou);
        }
        var depart = trouActuel || {
            x: cible.x + cible.w / 2, y: cible.y + cible.h / 2, w: 0, h: 0
        };
        if (REDUIT || duree === 0) {
            poserTrou(cible);
            if (fin) { fin(); }
            return;
        }
        var t0 = null;
        function pas(t) {
            if (!t0) { t0 = t; }
            var p = Math.min(1, (t - t0) / duree);
            var e = 1 - Math.pow(1 - p, 3);
            poserTrou({
                x: depart.x + (cible.x - depart.x) * e,
                y: depart.y + (cible.y - depart.y) * e,
                w: depart.w + (cible.w - depart.w) * e,
                h: depart.h + (cible.h - depart.h) * e
            });
            if (p < 1) {
                animTrou = requestAnimationFrame(pas);
            } else {
                animTrou = null;
                if (fin) { fin(); }
            }
        }
        animTrou = requestAnimationFrame(pas);
    }

    function rectEtape(etape) {
        if (etape.centre) {
            return { x: window.innerWidth / 2, y: window.innerHeight / 2, w: 0, h: 0 };
        }
        var r = rectUnion(etape.cibles);
        if (!r) {
            return null;
        }
        var marge = 8;
        var haut = hauteurEntete();
        var x = Math.max(4, r.left - marge);
        var y = Math.max(etape.menu || estFixe(etape.cibles[0]) ? 4 : haut + 4, r.top - marge);
        var droite = Math.min(window.innerWidth - 4, r.right + marge);
        var bas = Math.min(window.innerHeight - 4, r.bottom + marge);
        if (etape.menu) {
            // Ne pas déborder sur le pied « version » ni sur l'en-tête du menu
            var conteneur = conteneurMenu(etape.cibles[0]);
            if (conteneur) {
                var zone = zoneMenu(conteneur);
                y = Math.max(y, zone.haut);
                bas = Math.min(bas, zone.bas);
            }
        }
        return { x: x, y: y, w: Math.max(0, droite - x), h: Math.max(0, bas - y) };
    }

    function hauteurEntete() {
        var h = document.getElementById('page-header');
        return h ? h.getBoundingClientRect().bottom : 0;
    }

    function estFixe(el) {
        return !!(el && el.closest && el.closest('#sidebar, #page-header'));
    }

    /* --- Défilement jusqu'à la cible --- */

    function amenerEnVue(etape, fin) {
        if (etape.centre || !etape.cibles.length) {
            fin();
            return;
        }
        var premier = etape.cibles[0];
        if (estFixe(premier)) {
            // Menu latéral : défile son propre conteneur (SimpleBar) pour montrer toute la section
            if (premier.closest('#sidebar')) {
                defilerMenu(etape.cibles);
            }
        } else {
            var r = rectUnion(etape.cibles);
            if (r) {
                var haut = hauteurEntete();
                var dispo = window.innerHeight - haut;
                var place = window.innerWidth < 576 ? dispo * 0.45 : dispo;
                var hors = r.top < haut + 10 || r.bottom > window.innerHeight - (window.innerWidth < 576 ? window.innerHeight * 0.45 : 10);
                if (hors) {
                    var cibleY = r.height < place - 60
                        ? window.pageYOffset + r.top - haut - (place - r.height) / 2
                        : window.pageYOffset + r.top - haut - 20;
                    window.scrollTo({ top: Math.max(0, cibleY), behavior: REDUIT ? 'auto' : 'smooth' });
                }
            }
        }
        attendreStabilite(premier, fin);
    }

    /** Conteneur qui fait défiler le menu latéral (SimpleBar ou élément natif). */
    function conteneurMenu(el) {
        var n = el.parentElement;
        while (n && n.id !== 'sidebar') {
            var oy = window.getComputedStyle(n).overflowY;
            if ((oy === 'auto' || oy === 'scroll') && n.scrollHeight > n.clientHeight + 1) {
                return n;
            }
            n = n.parentElement;
        }
        return document.querySelector('#sidebar .simplebar-content-wrapper');
    }

    /** Zone du menu réellement visible : sous l'en-tête du menu et au-dessus du pied « version ». */
    function zoneMenu(conteneur) {
        var r = conteneur.getBoundingClientRect();
        var haut = Math.max(r.top, 0);
        var bas = Math.min(r.bottom, window.innerHeight);
        var pied = document.getElementById('sidebar-version-footer');
        if (pied && visible(pied)) {
            bas = Math.min(bas, pied.getBoundingClientRect().top);
        }
        return { haut: haut, bas: bas };
    }

    function defilerMenu(cibles) {
        var conteneur = conteneurMenu(cibles[0]);
        var r = rectUnion(cibles);
        if (!conteneur || !r) {
            return;
        }
        var zone = zoneMenu(conteneur);
        var hauteurZone = zone.bas - zone.haut;
        var marge = 12;
        if (r.top >= zone.haut + marge && r.bottom <= zone.bas - marge) {
            return; // déjà entièrement visible
        }
        var decalage = r.height < hauteurZone - 2 * marge
            ? (r.top - zone.haut) - (hauteurZone - r.height) / 2   // centrer la section
            : (r.top - zone.haut) - marge;                          // section trop haute : aligner le titre en haut
        var max = conteneur.scrollHeight - conteneur.clientHeight;
        var cible = Math.min(Math.max(0, conteneur.scrollTop + decalage), max);
        if (REDUIT || typeof conteneur.scrollTo !== 'function') {
            conteneur.scrollTop = cible;
        } else {
            conteneur.scrollTo({ top: cible, behavior: 'smooth' });
        }
    }

    function attendreStabilite(el, fin) {
        var dernier = null;
        var stables = 0;
        var debut = performance.now();
        function verifier() {
            var r = el.getBoundingClientRect();
            if (dernier && Math.abs(r.top - dernier.top) < 0.5 && Math.abs(r.left - dernier.left) < 0.5) {
                stables++;
            } else {
                stables = 0;
            }
            dernier = r;
            if (stables >= 3 || performance.now() - debut > 900) {
                fin();
            } else {
                requestAnimationFrame(verifier);
            }
        }
        requestAnimationFrame(verifier);
    }

    /* --- Bulle : placement automatique --- */

    function placerBulle(etape, trouR) {
        var b = ui.bulle;
        var mobile = window.innerWidth < 576;
        b.classList.toggle('tuto-centre', !!etape.centre);
        b.classList.toggle('tuto-mobile', mobile && !etape.centre);
        ui.fleche.style.display = 'none';
        b.style.left = '';
        b.style.top = '';

        if (etape.centre || mobile) {
            return;
        }

        var bw = b.offsetWidth;
        var bh = b.offsetHeight;
        var vw = window.innerWidth;
        var vh = window.innerHeight;
        var ecart = 16;
        var places = {
            bas: vh - (trouR.y + trouR.h) - ecart,
            haut: trouR.y - ecart - hauteurEntete(),
            droite: vw - (trouR.x + trouR.w) - ecart,
            gauche: trouR.x - ecart
        };
        var choix = null;
        if (places.droite >= bw && (etape.menu || places.bas < bh)) {
            choix = 'droite';
        } else if (places.bas >= bh) {
            choix = 'bas';
        } else if (places.haut >= bh) {
            choix = 'haut';
        } else if (places.droite >= bw) {
            choix = 'droite';
        } else if (places.gauche >= bw) {
            choix = 'gauche';
        }

        var x;
        var y;
        var cx = trouR.x + trouR.w / 2;
        var cy = trouR.y + trouR.h / 2;
        if (choix === 'bas' || choix === 'haut') {
            x = Math.min(Math.max(12, cx - bw / 2), vw - bw - 12);
            y = choix === 'bas' ? trouR.y + trouR.h + ecart : trouR.y - bh - ecart;
        } else if (choix === 'droite' || choix === 'gauche') {
            x = choix === 'droite' ? trouR.x + trouR.w + ecart : trouR.x - bw - ecart;
            y = Math.min(Math.max(hauteurEntete() + 8, cy - bh / 2), vh - bh - 12);
        } else {
            // Cible trop grande : bulle dans le coin inférieur droit, au-dessus du projecteur
            x = vw - bw - 16;
            y = vh - bh - 16;
        }
        b.style.left = Math.round(x) + 'px';
        b.style.top = Math.round(y) + 'px';

        if (choix) {
            var f = ui.fleche;
            f.style.display = 'block';
            f.className = 'tuto-fleche tuto-fleche-' + choix;
            if (choix === 'bas' || choix === 'haut') {
                f.style.left = Math.min(Math.max(18, cx - x), bw - 18) + 'px';
                f.style.top = '';
            } else {
                f.style.top = Math.min(Math.max(18, cy - y), bh - 18) + 'px';
                f.style.left = '';
            }
        }
    }

    /* --- Curseur animé --- */

    function animerCurseur(etape, trouR) {
        var c = ui.curseur;
        c.classList.remove('tuto-clic', 'tuto-saisie');
        if (REDUIT || etape.centre || !etape.geste || !trouR) {
            c.classList.remove('tuto-visible');
            return;
        }
        var premier = etape.cibles[0];
        var r = premier.getBoundingClientRect();
        var px = Math.min(Math.max(8, r.left + Math.min(r.width * 0.5, 60)), window.innerWidth - 30);
        var py = Math.min(Math.max(8, r.top + Math.min(r.height * 0.55, 40)), window.innerHeight - 30);
        if (!c.classList.contains('tuto-visible')) {
            // Entrée depuis le bas de l'écran
            c.style.transition = 'none';
            c.style.transform = 'translate(' + (window.innerWidth * 0.6) + 'px,' + (window.innerHeight + 40) + 'px)';
            void c.offsetWidth;
            c.style.transition = '';
            c.classList.add('tuto-visible');
        }
        c.style.transform = 'translate(' + px + 'px,' + py + 'px)';
        clearTimeout(etat.minuteurGeste);
        etat.minuteurGeste = setTimeout(function () {
            if (etape.geste === 'cliquer') {
                c.classList.add('tuto-clic');
            } else if (etape.geste === 'saisir') {
                c.classList.add('tuto-saisie');
            }
        }, 650);
    }

    /* --- Texte : effet machine à écrire --- */

    function taper(texte) {
        clearInterval(etat.minuteurFrappe);
        etat.texteComplet = texte;
        if (REDUIT) {
            ui.texte.textContent = texte;
            return;
        }
        ui.texte.textContent = '';
        var i = 0;
        var parTour = Math.max(1, Math.ceil(texte.length / 70)); // ~1 s au maximum
        etat.minuteurFrappe = setInterval(function () {
            i += parTour;
            ui.texte.textContent = texte.slice(0, i);
            if (i >= texte.length) {
                clearInterval(etat.minuteurFrappe);
            }
        }, 14);
    }

    function finirFrappe() {
        if (etat && etat.texteComplet) {
            clearInterval(etat.minuteurFrappe);
            ui.texte.textContent = etat.texteComplet;
        }
    }

    /* --- Confettis (toute première visite) --- */

    function confettis() {
        if (REDUIT) {
            return;
        }
        var couleurs = ['#0665d0', '#82b54b', '#ffb119', '#e04f1a', '#a48ad4', '#14adc4'];
        var boite = document.createElement('div');
        boite.className = 'tuto-confettis';
        for (var i = 0; i < 70; i++) {
            var p = document.createElement('i');
            p.style.left = (Math.random() * 100) + 'vw';
            p.style.background = couleurs[i % couleurs.length];
            p.style.animationDelay = (Math.random() * 0.6) + 's';
            p.style.animationDuration = (1.8 + Math.random() * 1.4) + 's';
            p.style.setProperty('--tuto-derive', ((Math.random() - 0.5) * 160) + 'px');
            p.style.setProperty('--tuto-rotation', (Math.random() * 720) + 'deg');
            boite.appendChild(p);
        }
        ui.racine.appendChild(boite);
        setTimeout(function () { boite.remove(); }, 3600);
    }

    /* ------------------------------------------------------------------ */
    /* Déroulement                                                         */
    /* ------------------------------------------------------------------ */

    function etapeValide(etape) {
        return etape.centre || (etape.cibles.length && etape.cibles.some(visible));
    }

    function afficher(index, sens) {
        var etapes = etat.etapes;
        while (index >= 0 && index < etapes.length && !etapeValide(etapes[index])) {
            index += sens || 1;
        }
        if (index < 0) {
            index = 0;
        }
        if (index >= etapes.length) {
            terminer();
            return;
        }
        etat.index = index;
        var etape = etapes[index];
        etape.cibles = etape.cibles.filter(visible);
        var jeton = ++etat.jeton;

        var b = ui.bulle;
        b.classList.remove('tuto-entree');
        b.classList.add('tuto-sortie');
        ui.halo.classList.remove('tuto-pulse');

        amenerEnVue(etape, function () {
            if (jeton !== etat.jeton) {
                return;
            }
            var r = rectEtape(etape) || { x: window.innerWidth / 2, y: window.innerHeight / 2, w: 0, h: 0 };
            ui.racine.classList.toggle('tuto-mode-centre', !!etape.centre);
            animerTrou(r, trouActuel ? 450 : 350, function () {
                if (jeton !== etat.jeton) {
                    return;
                }
                if (!etape.centre) {
                    ui.halo.classList.add('tuto-pulse');
                }
            });
            animerCurseur(etape, etape.centre ? null : r);
            remplirBulle(etape, index);
            placerBulle(etape, r);
            void b.offsetWidth;
            b.classList.remove('tuto-sortie');
            b.classList.add('tuto-entree');
            if (etape.intro && etat.confettis) {
                etat.confettis = false;
                confettis();
            }
        });
    }

    function remplirBulle(etape, index) {
        var total = etat.etapes.length;
        ui.compteur.textContent = 'Étape ' + (index + 1) + ' sur ' + total;
        ui.titre.textContent = etape.titre;
        ui.bulle.classList.toggle('tuto-danger', !!etape.danger);
        ui.bulle.classList.toggle('tuto-est-fin', !!etape.fin);

        if (etape.intro) {
            ui.icone.innerHTML = '<i class="fa ' + (ICONES_ROLE[role.famille] || 'fa-compass') + '"></i>';
            ui.icone.style.display = '';
        } else if (etape.fin) {
            ui.icone.innerHTML = '<i class="fa fa-flag-checkered"></i>';
            ui.icone.style.display = '';
        } else {
            ui.icone.innerHTML = '';
            ui.icone.style.display = 'none';
        }

        // Hauteur figée sur le texte complet pour éviter que la bulle ne saute pendant la frappe
        ui.texte.style.minHeight = '';
        ui.texte.textContent = etape.texte;
        ui.texte.style.minHeight = ui.texte.offsetHeight + 'px';
        taper(etape.texte);

        ui.barre.style.width = Math.round(((index + 1) / total) * 100) + '%';
        if (total <= 24) {
            ui.pastilles.innerHTML = '';
            for (var i = 0; i < total; i++) {
                var p = document.createElement('span');
                if (i === index) { p.className = 'actif'; } else if (i < index) { p.className = 'fait'; }
                ui.pastilles.appendChild(p);
            }
            ui.pastilles.style.display = '';
        } else {
            ui.pastilles.style.display = 'none';
        }

        ui.prec.style.visibility = index === 0 ? 'hidden' : '';
        ui.passer.style.visibility = etape.fin ? 'hidden' : '';
        ui.suiv.innerHTML = etape.fin
            ? 'Terminer<i class="fa fa-check ml-1"></i>'
            : (etape.intro ? 'C\'est parti<i class="fa fa-arrow-right ml-1"></i>' : 'Suivant<i class="fa fa-arrow-right ml-1"></i>');
        setTimeout(function () {
            if (ui && document.activeElement !== ui.suiv) {
                ui.suiv.focus({ preventScroll: true });
            }
        }, 30);
    }

    function aller(sens) {
        if (!etat) {
            return;
        }
        // Premier clic pendant la frappe : afficher tout le texte
        if (sens > 0 && ui.texte.textContent !== etat.texteComplet) {
            finirFrappe();
            return;
        }
        afficher(etat.index + sens, sens);
    }

    function recalculer() {
        if (!etat || !ui) {
            return;
        }
        var etape = etat.etapes[etat.index];
        var r = rectEtape(etape);
        if (!r) {
            return;
        }
        if (animTrou) {
            cancelAnimationFrame(animTrou);
            animTrou = null;
        }
        poserTrou(r);
        placerBulle(etape, r);
        if (!etape.centre && ui.curseur.classList.contains('tuto-visible')) {
            var premier = etape.cibles[0];
            if (premier) {
                var pr = premier.getBoundingClientRect();
                ui.curseur.style.transition = 'none';
                ui.curseur.style.transform = 'translate(' + Math.min(Math.max(8, pr.left + Math.min(pr.width * 0.5, 60)), window.innerWidth - 30) + 'px,'
                    + Math.min(Math.max(8, pr.top + Math.min(pr.height * 0.55, 40)), window.innerHeight - 30) + 'px)';
                void ui.curseur.offsetWidth;
                ui.curseur.style.transition = '';
            }
        }
    }

    var cadreRecalcul = null;
    function planifierRecalcul() {
        if (cadreRecalcul) {
            return;
        }
        cadreRecalcul = requestAnimationFrame(function () {
            cadreRecalcul = null;
            recalculer();
        });
    }

    function clavier(e) {
        if (!etat) {
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            terminer();
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            aller(1);
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            aller(-1);
        }
    }

    function lancer(options) {
        options = options || {};
        if (etat) {
            terminer(true);
        }
        // Ferme un éventuel menu déroulant ouvert
        $$('.dropdown-menu.show').forEach(function (m) {
            m.classList.remove('show');
            if (m.parentElement) { m.parentElement.classList.remove('show'); }
        });

        var accueil = options.accueil !== undefined ? options.accueil
            : (C.premiereVisite || C.page === 'dashboard' || C.page === 'espace-eleve.index' || C.page === 'espace-parent.index');

        ui = creerUI();
        trouActuel = null;
        etat = {
            etapes: construireEtapes({ accueil: accueil }),
            index: 0,
            jeton: 0,
            confettis: !!options.confettis
        };
        document.documentElement.classList.add('tuto-en-cours');
        window.addEventListener('resize', planifierRecalcul);
        window.addEventListener('scroll', planifierRecalcul, true);
        document.addEventListener('keydown', clavier, true);

        requestAnimationFrame(function () {
            ui.racine.classList.add('tuto-ouvert');
            afficher(0, 1);
        });
    }

    function terminer(silencieux) {
        if (!etat) {
            return;
        }
        clearInterval(etat.minuteurFrappe);
        clearTimeout(etat.minuteurGeste);
        if (animTrou) {
            cancelAnimationFrame(animTrou);
            animTrou = null;
        }
        window.removeEventListener('resize', planifierRecalcul);
        window.removeEventListener('scroll', planifierRecalcul, true);
        document.removeEventListener('keydown', clavier, true);
        document.documentElement.classList.remove('tuto-en-cours');

        if (!silencieux) {
            C.pageVue = true;
            C.premiereVisite = false;
            poster(C.urls.vu, { page: C.page });
        }

        var racine = ui.racine;
        racine.classList.remove('tuto-ouvert');
        racine.classList.add('tuto-ferme');
        setTimeout(function () { racine.remove(); }, REDUIT ? 0 : 320);
        ui = null;
        etat = null;
        trouActuel = null;
    }

    /* ------------------------------------------------------------------ */
    /* Navbar : bouton « ? » et option Tutoriel                            */
    /* ------------------------------------------------------------------ */

    function majBascule() {
        var lien = document.getElementById('tutoriel-bascule');
        var badge = document.getElementById('tutoriel-bascule-etat');
        if (!lien || !badge) {
            return;
        }
        lien.setAttribute('data-actif', C.actif ? '1' : '0');
        badge.textContent = C.actif ? 'Activé' : 'Désactivé';
        badge.className = 'badge ' + (C.actif ? 'badge-success' : 'badge-secondary');
    }

    function brancherNavbar() {
        var aide = document.getElementById('tutoriel-aide');
        if (aide) {
            aide.addEventListener('click', function (e) {
                e.preventDefault();
                lancer({ accueil: C.page === 'dashboard' || C.page === 'espace-eleve.index' || C.page === 'espace-parent.index' });
            });
        }

        var bascule = document.getElementById('tutoriel-bascule');
        if (bascule) {
            bascule.addEventListener('click', function (e) {
                e.preventDefault();
                if (C.actif) {
                    C.actif = false;
                    majBascule();
                    poster(C.urls.desactiver);
                    if (window.One && One.helpers) {
                        One.helpers('notify', { type: 'info', icon: 'fa fa-info-circle mr-1', message: 'Tutoriel désactivé. Réactivez-le à tout moment depuis votre menu.' });
                    }
                } else {
                    C.actif = true;
                    C.pageVue = false;
                    C.premiereVisite = true;
                    majBascule();
                    poster(C.urls.activer);
                    setTimeout(function () { lancer({ accueil: true }); }, 150);
                }
            });
        }
    }

    /* ------------------------------------------------------------------ */
    /* Démarrage                                                           */
    /* ------------------------------------------------------------------ */

    C.lancer = lancer;
    C.terminer = terminer;

    function demarrer() {
        brancherNavbar();
        if (C.actif && !C.pageVue && document.getElementById('page-container')) {
            // Laisse le temps aux DataTables, Select2 et graphiques de s'initialiser
            setTimeout(function () {
                lancer({ confettis: C.premiereVisite });
            }, 500);
        }
    }

    if (document.readyState === 'complete') {
        demarrer();
    } else {
        window.addEventListener('load', demarrer);
    }
})();
