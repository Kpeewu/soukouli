/*
 * Calendrier unifie de l'application (Flatpickr + theme .fp-soukouli).
 *
 * - Tous les <input type="date"> et les champs .js-flatpickr (hors selecteurs
 *   d'heure seule) sont transformes automatiquement au chargement de la page.
 * - La date est affichee en jj/mm/aaaa ; la valeur envoyee au serveur garde le
 *   format du champ (data-date-format, sinon Y-m-d).
 * - window.initDatePicker(input, options) permet d'initialiser un champ ajoute
 *   dynamiquement.
 *
 * Ce script doit etre charge apres flatpickr et sa locale francaise, et avant
 * l'appel One.helpers('flatpickr') : les champs traites ici recoivent la classe
 * js-flatpickr-enabled pour que le helper OneUI les ignore.
 */
(function () {
    'use strict';

    if (typeof window.flatpickr === 'undefined') {
        return;
    }

    if (flatpickr.l10ns && flatpickr.l10ns.fr) {
        flatpickr.localize(flatpickr.l10ns.fr);
    }

    function estSelecteurHeure(input) {
        return input.dataset.noCalendar === 'true' || input.dataset.enableTime === 'true';
    }

    function initDatePicker(input, options) {
        if (!input || input._flatpickr) {
            return input ? input._flatpickr : null;
        }

        options = options || {};
        var onReady = options.onReady;

        if (input.type === 'date') {
            input.type = 'text';
        }
        input.classList.add('js-flatpickr-enabled');

        // Le champ visible reprend les classes du champ d'origine.
        var classes = input.className
            .split(/\s+/)
            .filter(function (c) { return c && c !== 'js-flatpickr' && c !== 'flatpickr-input'; })
            .join(' ');

        var config = {
            dateFormat: input.dataset.dateFormat || 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            altInputClass: classes + ' fp-alt-input',
            allowInput: true,
            disableMobile: true,
        };

        if (input.getAttribute('min')) {
            config.minDate = input.getAttribute('min');
        }
        if (input.getAttribute('max')) {
            config.maxDate = input.getAttribute('max');
        }
        if (!input.placeholder || /^y-m-d$/i.test(input.placeholder)) {
            input.placeholder = 'jj/mm/aaaa';
        }

        Object.keys(options).forEach(function (cle) {
            if (cle !== 'onReady') {
                config[cle] = options[cle];
            }
        });

        config.onReady = function (dates, str, instance) {
            instance.calendarContainer.classList.add('fp-soukouli');
            if (typeof onReady === 'function') {
                onReady(dates, str, instance);
            }
        };

        return flatpickr(input, config);
    }

    window.initDatePicker = initDatePicker;

    // Le script est charge en fin de <body> : le contenu de la page est deja la.
    document.querySelectorAll('input[type="date"], input.js-flatpickr:not(.js-flatpickr-enabled)')
        .forEach(function (input) {
            if (!estSelecteurHeure(input)) {
                initDatePicker(input);
            }
        });
})();
