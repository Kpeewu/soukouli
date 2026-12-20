/**
 * Réduit une photo dans le navigateur avant l'envoi du formulaire.
 *
 * Les photos de téléphone pèsent souvent 5 à 30 Mo et dépassent la limite d'envoi
 * du serveur (PostTooLargeException). Le serveur les redimensionne de toute façon :
 * on les ramène ici à une taille raisonnable (JPEG, 1000 px max) avant l'envoi.
 *
 * Usage : window.compresserPhoto(input).then(function (file) { ... });
 * Le fichier de l'input est remplacé par la version réduite quand le navigateur le permet.
 */
(function () {
    'use strict';

    function chargerImage(file) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
            img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Image illisible')); };
            img.src = url;
        });
    }

    window.compresserPhoto = function (input, options) {
        options = options || {};
        var maxLargeur = options.maxWidth || 1000;
        var maxHauteur = options.maxHeight || 1000;
        var qualite = options.quality || 0.85;
        var file = input.files && input.files[0];

        if (!file || !/^image\//.test(file.type) || typeof DataTransfer === 'undefined') {
            return Promise.resolve(file || null);
        }

        return chargerImage(file).then(function (img) {
            var ratio = Math.min(1, maxLargeur / img.naturalWidth, maxHauteur / img.naturalHeight);
            // Déjà petite et légère : on garde l'original
            if (ratio === 1 && file.size <= 1024 * 1024) {
                return file;
            }

            var canvas = document.createElement('canvas');
            canvas.width = Math.round(img.naturalWidth * ratio);
            canvas.height = Math.round(img.naturalHeight * ratio);
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff'; // fond blanc pour les PNG transparents
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

            return new Promise(function (resolve) {
                canvas.toBlob(function (blob) {
                    if (!blob) { resolve(file); return; }
                    var nom = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                    var reduit = new File([blob], nom, { type: 'image/jpeg', lastModified: Date.now() });
                    var dt = new DataTransfer();
                    dt.items.add(reduit);
                    input.files = dt.files;
                    resolve(reduit);
                }, 'image/jpeg', qualite);
            });
        }).catch(function () {
            return file; // format non lisible par le navigateur (ex. HEIC) : le serveur tranchera
        });
    };
})();
