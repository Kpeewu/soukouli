{{--
    Tranches de paiement d'une configuration de frais (creation et modification).
    Parametres :
      - $tranches : liste de tranches [id?, nom, montant, date_limite (Y-m-d)]
      - $titre    : titre de la section
--}}
<h5>{{ $titre }}</h5>
<p class="text-muted">Definissez les echeances de paiement si vous souhaitez diviser ce frais en plusieurs tranches.</p>

<div id="tranches-container"></div>

<button type="button" class="btn btn-outline-primary mb-3" id="add-tranche">
    <i class="fa fa-plus mr-2"></i>Ajouter une tranche
</button>

<div id="tranches-feedback" class="alert d-none mb-3" role="alert"></div>

<script>
    (function() {
        const TRANCHES_INITIALES = @json(array_values($tranches));

        // Locale francaise du calendrier (flatpickr est charge en fin de page).
        const FLATPICKR_FR = {
            firstDayOfWeek: 1,
            weekdays: {
                shorthand: ['dim', 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam'],
                longhand: ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'],
            },
            months: {
                shorthand: ['janv', 'févr', 'mars', 'avr', 'mai', 'juin', 'juil', 'août', 'sept', 'oct', 'nov', 'déc'],
                longhand: ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre',
                    'octobre', 'novembre', 'décembre'],
            },
            ordinal: (n) => (n > 1 ? '' : 'er'),
            rangeSeparator: ' au ',
            weekAbbreviation: 'Sem',
            scrollTitle: 'Défiler pour augmenter la valeur',
            toggleTitle: 'Cliquer pour basculer',
            time_24hr: true,
        };

        const container = document.getElementById('tranches-container');
        let trancheIndex = 0;

        function escapeHtml(valeur) {
            const div = document.createElement('div');
            div.textContent = valeur ?? '';
            return div.innerHTML;
        }

        // Champ visible du calendrier (flatpickr masque le champ d'origine).
        function champDateVisible(input) {
            return input._flatpickr ? input._flatpickr.altInput : input;
        }

        function initCalendrier(input) {
            flatpickr(input, {
                locale: FLATPICKR_FR,
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                disableMobile: true,
                onReady: (dates, str, instance) => instance.calendarContainer.classList.add('fp-soukouli'),
                onChange: (dates, str, instance) => {
                    champDateVisible(instance.input).classList.remove('is-invalid');
                    updateTranchesFeedback();
                },
            });
        }

        function renumeroter() {
            container.querySelectorAll('.tranche-row').forEach((row, i) => {
                row.querySelector('.tranche-number').textContent = `Tranche ${i + 1}`;
            });
        }

        function ajouterTranche(tranche = {}) {
            const i = trancheIndex++;
            const row = document.createElement('div');
            row.className = 'tranche-card tranche-row';
            row.innerHTML = `
                ${tranche.id ? `<input type="hidden" name="tranches[${i}][id]" value="${escapeHtml(tranche.id)}">` : ''}
                <div class="tranche-card-header">
                    <span class="tranche-number"></span>
                    <button type="button" class="btn btn-link remove-tranche" title="Supprimer cette tranche">
                        <i class="fa fa-trash-alt mr-1"></i>Supprimer
                    </button>
                </div>
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label for="tranche-${i}-nom">Nom de la tranche</label>
                        <input type="text" class="form-control" id="tranche-${i}-nom" name="tranches[${i}][nom]"
                            value="${escapeHtml(tranche.nom)}" placeholder="Ex : 1ère tranche" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="tranche-${i}-montant">Montant (FCFA)</label>
                        <input type="number" class="form-control" id="tranche-${i}-montant" name="tranches[${i}][montant]"
                            value="${escapeHtml(tranche.montant)}" placeholder="Ex : 50000" min="0" required>
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="tranche-${i}-date">Date limite</label>
                        <div class="input-date-wrapper">
                            <input type="text" class="form-control" id="tranche-${i}-date" name="tranches[${i}][date_limite]"
                                value="${escapeHtml(tranche.date_limite)}" placeholder="jj/mm/aaaa">
                            <i class="fa fa-calendar-alt input-date-icon" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            `;
            container.appendChild(row);
            initCalendrier(row.querySelector('input[name*="[date_limite]"]'));
            renumeroter();
        }

        // Verification en direct: somme des tranches = montant total, dates dans l'ordre chronologique
        function updateTranchesFeedback() {
            const rows = Array.from(container.querySelectorAll('.tranche-row'));
            const feedback = document.getElementById('tranches-feedback');

            rows.forEach(row => {
                const dateInput = row.querySelector('input[name*="[date_limite]"]');
                if (dateInput.value) {
                    champDateVisible(dateInput).classList.remove('is-invalid');
                }
            });

            if (rows.length === 0) {
                feedback.classList.add('d-none');
                return true;
            }

            let somme = 0;
            let datePrecedente = null;
            let ordreValide = true;

            rows.forEach(row => {
                const montant = parseFloat(row.querySelector('input[name*="[montant]"]').value) || 0;
                const dateInput = row.querySelector('input[name*="[date_limite]"]');
                somme += montant;

                if (dateInput.value) {
                    if (datePrecedente && dateInput.value < datePrecedente) {
                        ordreValide = false;
                        champDateVisible(dateInput).classList.add('is-invalid');
                    }
                    datePrecedente = dateInput.value;
                }
            });

            const montantTotal = parseFloat(document.getElementById('montant').value) || 0;
            const sommeOk = Math.abs(somme - montantTotal) < 0.01;

            if (sommeOk && ordreValide) {
                feedback.className = 'alert alert-success mb-3';
                feedback.textContent = `Somme des tranches: ${somme.toLocaleString('fr-FR')} FCFA — OK`;
            } else {
                feedback.className = 'alert alert-danger mb-3';
                const messages = [];
                if (!sommeOk) {
                    messages.push(`la somme des tranches (${somme.toLocaleString('fr-FR')} FCFA) doit etre egale au montant total (${montantTotal.toLocaleString('fr-FR')} FCFA)`);
                }
                if (!ordreValide) {
                    messages.push('les tranches doivent se suivre dans un ordre chronologique');
                }
                feedback.textContent = 'Attention : ' + messages.join(' et ');
            }
            feedback.classList.remove('d-none');

            return sommeOk && ordreValide;
        }

        // Le champ date visible est en lecture seule : "required" n'y est pas
        // verifie par le navigateur, on controle donc les dates a l'envoi.
        function datesRenseignees() {
            let ok = true;
            container.querySelectorAll('input[name*="[date_limite]"]').forEach(input => {
                if (!input.value) {
                    ok = false;
                    champDateVisible(input).classList.add('is-invalid');
                }
            });
            return ok;
        }

        document.getElementById('add-tranche').addEventListener('click', () => {
            ajouterTranche();
            updateTranchesFeedback();
        });

        container.addEventListener('click', (e) => {
            const bouton = e.target.closest('.remove-tranche');
            if (!bouton) {
                return;
            }
            const row = bouton.closest('.tranche-row');
            const dateInput = row.querySelector('input[name*="[date_limite]"]');
            if (dateInput._flatpickr) {
                dateInput._flatpickr.destroy();
            }
            row.remove();
            renumeroter();
            updateTranchesFeedback();
        });

        document.getElementById('montant').addEventListener('input', updateTranchesFeedback);
        container.addEventListener('input', updateTranchesFeedback);

        document.getElementById('add-tranche').closest('form').addEventListener('submit', (e) => {
            const datesOk = datesRenseignees();
            if (!updateTranchesFeedback() || !datesOk) {
                e.preventDefault();
                if (!datesOk) {
                    const feedback = document.getElementById('tranches-feedback');
                    feedback.className = 'alert alert-danger mb-3';
                    feedback.textContent = 'Attention : chaque tranche doit avoir une date limite.';
                }
                document.getElementById('tranches-feedback').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            TRANCHES_INITIALES.forEach(tranche => ajouterTranche(tranche));
            if (TRANCHES_INITIALES.length) {
                updateTranchesFeedback();
            }
        });
    })();
</script>
