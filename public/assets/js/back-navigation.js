(function () {
    'use strict';

    var STORAGE_KEY = 'nav-stack';
    var MAX_ENTRIES = 20;
    var POP_FLAG = 'nav-skip-pop';

    function readStack() {
        try {
            var raw = sessionStorage.getItem(STORAGE_KEY);
            if (!raw) return [];
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function writeStack(stack) {
        try {
            if (stack.length > MAX_ENTRIES) {
                stack = stack.slice(stack.length - MAX_ENTRIES);
            }
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(stack));
        } catch (e) {
            // sessionStorage plein ou indisponible : on ignore silencieusement
        }
    }

    function currentUrl() {
        return window.location.pathname + window.location.search;
    }

    function sameOrigin(url) {
        try {
            if (!url) return false;
            if (url.charAt(0) === '/') return true;
            var parsed = new URL(url, window.location.href);
            return parsed.origin === window.location.origin;
        } catch (e) {
            return false;
        }
    }

    function recordVisit() {
        var stack = readStack();
        var url = currentUrl();
        var last = stack.length > 0 ? stack[stack.length - 1] : null;
        var prev = stack.length > 1 ? stack[stack.length - 2] : null;

        if (last === url) {
            // reload ou re-render de la meme page : rien a faire
            return;
        }

        if (prev === url) {
            // cycle A -> B -> A : on retire B au lieu d'empiler A
            stack.pop();
            writeStack(stack);
            return;
        }

        stack.push(url);
        writeStack(stack);
    }

    function goBack(fallback) {
        var stack = readStack();
        if (stack.length >= 2) {
            // retirer l'entree courante pour que la page precedente s'y empile correctement
            stack.pop();
            writeStack(stack);
            // marquer qu'on a declenche nous-memes le popstate pour eviter double saut
            try { sessionStorage.setItem(POP_FLAG, '1'); } catch (e) {}
            window.history.back();
            return;
        }
        if (fallback) {
            window.location.href = fallback;
        }
    }

    function handleClick(evt) {
        var target = evt.target.closest ? evt.target.closest('.js-back-button') : null;
        if (!target) return;
        evt.preventDefault();
        var fallback = target.getAttribute('data-back-fallback') || target.getAttribute('href');
        goBack(fallback);
    }

    function handlePopState() {
        // Si on a declenche goBack nous-memes, on ne touche pas a la pile
        var skip = false;
        try {
            skip = sessionStorage.getItem(POP_FLAG) === '1';
            if (skip) sessionStorage.removeItem(POP_FLAG);
        } catch (e) {}
        if (skip) return;

        // Retour natif du navigateur : verifier si on arrive sur une URL deja presente
        // dans la pile plus en amont (= cycle). Si oui, sauter cette entree.
        var stack = readStack();
        var url = currentUrl();
        var lastIndex = -1;
        for (var i = stack.length - 2; i >= 0; i--) {
            if (stack[i] === url) {
                lastIndex = i;
                break;
            }
        }
        if (lastIndex >= 0 && lastIndex < stack.length - 2) {
            // L'URL existe plus tot dans la pile : on est en train de reculer dans un cycle.
            // On tronque la pile a cette position et on laisse la nav naturelle continuer.
            stack = stack.slice(0, lastIndex + 1);
            writeStack(stack);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', recordVisit);
    } else {
        recordVisit();
    }

    document.addEventListener('click', handleClick);
    window.addEventListener('popstate', handlePopState);
})();
