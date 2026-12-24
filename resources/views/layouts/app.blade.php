<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name') }}</title>

    <link rel="icon" href="{{ $schoolSettings['school_logo_url'] ?? asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ $schoolSettings['school_logo_url'] ?? asset('assets/media/favicons/apple-touch-icon-180x180.png') }}">

    <!-- PWA -->
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $schoolSettings['school_name'] ?? config('app.name') }}">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>

    {{-- @vite(['resources/css/app.css', 'resources/js/app.js']) --}}

    <!-- Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">

    <link rel="stylesheet" href="{{ asset('assets/js/plugins/datatables/dataTables.bootstrap4.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/datatables/buttons-bs4/buttons.bootstrap4.min.css') }}">

    <link rel="stylesheet" href="{{ asset('assets/js/plugins/toastr/toastr.min.css') }}">
    <x-theme.head fichier="oneui.css" />
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}?v={{ filemtime(public_path('assets/css/custom.css')) }}">
    @auth
        <link rel="stylesheet" href="{{ asset('assets/css/tutoriel.css') }}?v={{ filemtime(public_path('assets/css/tutoriel.css')) }}">
    @endauth
    <link rel="stylesheet"
        href="{{ asset('assets/js/plugins/bootstrap-datepicker/css/bootstrap-datepicker3.min.css') }}">
    <link rel="stylesheet"
        href="{{ asset('assets/js/plugins/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/ion-rangeslider/css/ion.rangeSlider.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/dropzone/dist/min/dropzone.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/flatpickr/flatpickr.min.css') }}">

    <!-- Scripts -->

</head>

<body>
    @yield('content')
    <script src="{{ asset('assets/js/plugins/toastr/toastr.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/js.cookie.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/jquery-sparkline/jquery.sparkline.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/chart.js/Chart.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/oneui.core.min.js') }}"></script>
    <script src="{{ asset('assets/js/oneui.app.min.js') }}"></script>
    <script src="{{ asset('assets/js/pages/be_pages_dashboard.min.js') }}"></script>
    {{-- jQuery 3.5.1 et Bootstrap sont déjà inclus dans oneui.core.min.js : ne pas recharger
         core/jquery.min.js ici, cela remplacerait l'instance et effacerait les plugins Bootstrap
         ($.fn.tab, $.fn.modal, $.fn.dropdown...). --}}
    <script src="{{ asset('assets/js/core/jquery-scrollLock.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/jquery.appear.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/datatables/buttons/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/datatables/buttons/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/datatables/buttons/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/datatables/buttons/buttons.flash.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/datatables/buttons/buttons.colVis.min.js') }}"></script>
    <script src="{{ asset('assets/js/pages/be_tables_datatables.min.js') }}"></script>

    <script src="{{ asset('assets/js/plugins/bootstrap-datepicker/js/bootstrap-datepicker.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap-maxlength/bootstrap-maxlength.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/jquery.maskedinput/jquery.maskedinput.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/ion-rangeslider/js/ion.rangeSlider.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/dropzone/dropzone.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/flatpickr/flatpickr.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/flatpickr/l10n/fr.js') }}"></script>
    <script src="{{ asset('assets/js/date-picker.js') }}?v={{ filemtime(public_path('assets/js/date-picker.js')) }}"></script>
    <script src="{{ asset('assets/js/image-compress.js') }}?v={{ filemtime(public_path('assets/js/image-compress.js')) }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap-notify/bootstrap-notify.min.js') }}"></script>

    <script src="{{ asset('assets/js/back-navigation.js') }}"></script>
    @auth
        <script src="{{ asset('assets/js/notifications.js') }}?v={{ filemtime(public_path('assets/js/notifications.js')) }}"></script>
        <script src="{{ asset('assets/js/tutoriel.js') }}?v={{ filemtime(public_path('assets/js/tutoriel.js')) }}"></script>
    @endauth

    <script>
        jQuery(function() {
            One.helpers('notify');
        });
    </script>
    <!-- Page JS Helpers (Flatpickr + BS Datepicker + BS Colorpicker + BS Maxlength + Select2 + Masked Inputs + Ion Range Slider plugins) -->
    <script>
        jQuery(function() {
            One.helpers(['flatpickr', 'datepicker', 'colorpicker', 'maxlength', 'select2', 'masked-inputs',
                'rangeslider'
            ]);
        });
    </script>

    <script>
        // changement de l'année dans l'application
        $("#change-year").on("change", function(e) {
            let anneeHashid = e.target.value
            $.ajax({
                type: 'GET',
                url: `/changeYear/${anneeHashid}`,
                success: function(response) {
                    // Vérifiez si la requête a réussi du côté serveur
                    if (response.success) {
                        alert(response.message);
                        window.location.href = response.url;
                    } else {

                    }
                },
                error: function(xhr, status, error) {
                    // Gérer les erreurs de requête Ajax
                }
            })
        })


        // Sélection d'élèves dans la liste d'une classe (passage, changement de classe / de série).
        // Les ids sont conservés dans un Set pour survivre à la pagination DataTables.
        const elevesSelectionnes = new Set()

        function majSelectionEleves() {
            const valeur = Array.from(elevesSelectionnes).join(',')
            document.querySelectorAll('.eleves-selection').forEach(input => input.value = valeur)
            document.querySelectorAll('.nb-eleves-selection').forEach(el => el.textContent = elevesSelectionnes.size)
            document.querySelectorAll('.selection-requise').forEach(btn => btn.disabled = elevesSelectionnes.size === 0)
        }

        $('#classe-list').on('change', '.eleve-select', function() {
            if (this.checked) {
                elevesSelectionnes.add(this.value)
            } else {
                elevesSelectionnes.delete(this.value)
            }
            majSelectionEleves()
        })

        $('#classe-list').on('change', '#eleve-select-all', function() {
            const coche = this.checked
            const table = $.fn.dataTable && $.fn.dataTable.isDataTable('#classe-list') ? $('#classe-list').DataTable() : null
            const cases = table ? table.$('.eleve-select') : $('#classe-list .eleve-select')
            cases.each(function() {
                this.checked = coche
                if (coche) {
                    elevesSelectionnes.add(this.value)
                } else {
                    elevesSelectionnes.delete(this.value)
                }
            })
            majSelectionEleves()
        })

        // Changement de série : avertissement si les notes sont abandonnées
        $('#changerSerieForm input[name="notes"]').on('change', function() {
            $('#alerteAbandonNotes').toggleClass('d-none', this.value !== 'abandonner')
        })

        $('#changerSerieForm').on('submit', function(e) {
            if ($(this).find('input[name="notes"]:checked').val() === 'abandonner'
                && !confirm("Les élèves sélectionnés n'auront aucune note dans les trimestres déjà effectués dans leur nouvelle série. Confirmer le changement de série sans migrer les notes ?")) {
                e.preventDefault()
            }
        })
    </script>



</body>

</html>
