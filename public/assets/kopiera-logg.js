(function () {
    'use strict';
    var knapp = document.querySelector('[data-kopiera-logg]');
    var text = document.querySelector('[data-loggtext]');
    var status = document.querySelector('[data-kopiera-status]');
    if (!knapp || !text || !status) return;
    knapp.addEventListener('click', function () {
        function manuell() {
            text.focus();
            text.select();
            status.textContent = 'Texten är markerad. Kopiera med Ctrl+C, Cmd+C eller mobilens kopieringsmeny.';
        }
        if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
            manuell();
            return;
        }
        try {
            Promise.resolve(navigator.clipboard.writeText(text.value)).then(function () {
                status.textContent = 'All loggtext är kopierad.';
            }, manuell);
        } catch (e) { manuell(); }
    });
}());
