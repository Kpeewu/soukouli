/**
 * Cloche des notifications in-app (barre de navigation).
 * Interroge le serveur toutes les 60 s, met à jour le badge et la liste,
 * et affiche un toast quand de nouvelles notifications arrivent.
 */
(function ($) {
    const $cloche = $('#cloche-notifications');
    if (!$cloche.length) {
        return;
    }

    const INTERVALLE = 60000;
    const urlRecentes = $cloche.data('url-recentes');
    const urlToutLire = $cloche.data('url-tout-lire');
    const $badge = $('#cloche-notifications-badge');
    const $liste = $('#cloche-notifications-liste');
    let dernierCompte = null;

    function echapper(texte) {
        return $('<div>').text(texte || '').html();
    }

    function majBadge(compte) {
        if (compte > 0) {
            $badge.text(compte > 99 ? '99+' : compte).show();
        } else {
            $badge.hide();
        }
    }

    function rendreListe(notifications) {
        if (!notifications.length) {
            $liste.html('<li class="text-center text-muted py-3">Aucune notification</li>');
            return;
        }

        $liste.html(notifications.map(function (n) {
            return '<li class="' + (n.lue ? '' : 'bg-body-light') + '">' +
                '<a class="text-dark media py-2" href="' + echapper(n.url) + '">' +
                '<div class="mr-2 ml-3"><i class="fa fa-fw ' + echapper(n.icone) + ' text-' + echapper(n.couleur) + '"></i></div>' +
                '<div class="media-body pr-2">' +
                '<div class="' + (n.lue ? 'font-w500' : 'font-w700') + '">' + echapper(n.titre) + '</div>' +
                '<div class="text-muted font-size-sm">' + echapper(n.message) + '</div>' +
                '<span class="font-w500 text-muted font-size-sm">' + echapper(n.date) + '</span>' +
                '</div></a></li>';
        }).join(''));
    }

    function charger() {
        $.getJSON(urlRecentes).done(function (reponse) {
            const compte = reponse.count_non_lues;
            majBadge(compte);
            rendreListe(reponse.notifications);

            if (dernierCompte !== null && compte > dernierCompte && window.toastr) {
                const nouvelles = compte - dernierCompte;
                const premiere = reponse.notifications.find(function (n) { return !n.lue; });
                toastr.info(
                    premiere ? premiere.message : '',
                    nouvelles > 1 ? nouvelles + ' nouvelles notifications' : (premiere ? premiere.titre : 'Nouvelle notification')
                );
            }
            dernierCompte = compte;
        });
    }

    $('#cloche-notifications-tout-lire').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $.ajax({
            type: 'POST',
            url: urlToutLire,
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' }
        }).done(charger);
    });

    // Rafraîchit la liste à l'ouverture du menu
    $cloche.on('show.bs.dropdown', charger);

    charger();
    setInterval(function () {
        if (!document.hidden) {
            charger();
        }
    }, INTERVALLE);
})(jQuery);
