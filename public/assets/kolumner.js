/* Artikellistans kolumner: endast presentationsordning, aldrig lagersaldo. */
'use strict';
(function () {
    function initiera() {
        var tabell = document.querySelector('[data-artikelkolumner]');
        var behallare = document.getElementById('artikelkolumner');
        if (!tabell || !behallare || !tabell.tHead || !tabell.tBodies.length) return;
        var rubrikrad = tabell.tHead.rows[0], tbody = tabell.tBodies[0];
        var rader = Array.from(tbody.rows);
        var rubriker = Array.from(rubrikrad.cells);
        // Aggregat, tomma meddelanderader och celler som spänner över kolumner
        // kan inte flyttas säkert; lämna originalvyn intakt.
        if (!rader.length || rader.some(function (r) { return r.cells.length !== rubriker.length || Array.from(r.cells).some(function (c) { return c.colSpan !== 1 || c.rowSpan !== 1; }); })) return;
        var namn = {};
        rubriker.forEach(function (th) { namn[th.dataset.kolumn] = th.textContent.trim(); });
        if (rubriker.length !== 9 || !namn.artikel || !namn.totalt) return;
        var flyttbara = ['nummer', 'plats', 'kategori', 'sparning', 'totalt', 'arbetsstalle', 'bilder'];
        var sorterbara = ['artikel', 'nummer', 'plats', 'kategori', 'sparning', 'totalt'];
        var kollator = new Intl.Collator('sv', { numeric: true, sensitivity: 'base' });

        var details = document.createElement('details');
        var summary = document.createElement('summary'); summary.textContent = 'Sortera och flytta kolumner'; details.appendChild(summary);
        var panel = document.createElement('div'); panel.className = 'kolumnverktyg';
        var sortLabel = document.createElement('label'); sortLabel.textContent = 'Sortera efter ';
        var sort = document.createElement('select'); sort.setAttribute('aria-label', 'Sortera efter');
        sorterbara.forEach(function (nyckel) { var o = document.createElement('option'); o.value = nyckel; o.textContent = namn[nyckel]; sort.appendChild(o); });
        sortLabel.appendChild(sort); panel.appendChild(sortLabel);
        var riktning = document.createElement('button'); riktning.type = 'button'; riktning.textContent = 'Sortera stigande'; panel.appendChild(riktning);
        var flyttLabel = document.createElement('label'); flyttLabel.textContent = 'Flytta kolumn ';
        var flytt = document.createElement('select'); flytt.setAttribute('aria-label', 'Välj kolumn att flytta');
        flyttbara.forEach(function (nyckel) { var o = document.createElement('option'); o.value = nyckel; o.textContent = namn[nyckel]; flytt.appendChild(o); });
        flyttLabel.appendChild(flytt); panel.appendChild(flyttLabel);
        var vanster = document.createElement('button'); vanster.type = 'button'; vanster.textContent = 'Flytta vänster'; panel.appendChild(vanster);
        var hoger = document.createElement('button'); hoger.type = 'button'; hoger.textContent = 'Flytta höger'; panel.appendChild(hoger);
        var status = document.createElement('p'); status.className = 'falt-hjalp'; status.setAttribute('aria-live', 'polite');
        status.textContent = 'Artikel och åtgärder är låsta ytterst. Vissa kolumner döljs på små skärmar. Ändringarna gäller bara denna sidvisning.';
        panel.appendChild(status); details.appendChild(panel); behallare.appendChild(details); behallare.hidden = false;

        var stigande = true;
        function index(nyckel) { return Array.from(rubrikrad.cells).findIndex(function (th) { return th.dataset.kolumn === nyckel; }); }
        riktning.addEventListener('click', function () {
            var kolumn = index(sort.value); if (kolumn < 0) return;
            var rikt = stigande ? 1 : -1;
            var list = Array.from(tbody.rows).map(function (rad, nr) { return { rad: rad, nr: nr }; });
            list.sort(function (a, b) {
                var x = a.rad.cells[kolumn].textContent.trim(), y = b.rad.cells[kolumn].textContent.trim();
                var cmp = sort.value === 'totalt' ? (parseInt(x, 10) || 0) - (parseInt(y, 10) || 0) : kollator.compare(x, y);
                return cmp * rikt || a.nr - b.nr;
            });
            list.forEach(function (x) { tbody.appendChild(x.rad); });
            status.textContent = 'Sorterat efter ' + namn[sort.value] + (stigande ? ', stigande.' : ', fallande.');
            stigande = !stigande; riktning.textContent = stigande ? 'Sortera stigande' : 'Sortera fallande';
        });
        sort.addEventListener('change', function () { stigande = true; riktning.textContent = 'Sortera stigande'; });
        function flytta(steg) {
            var i = index(flytt.value), j = i + steg;
            if (i < 1 || j < 1 || j >= rubrikrad.cells.length - 1) { status.textContent = 'Kolumnen kan inte flyttas längre åt det hållet.'; return; }
            [rubrikrad].concat(Array.from(tbody.rows)).forEach(function (rad) {
                var a = rad.cells[Math.min(i, j)], b = rad.cells[Math.max(i, j)];
                rad.insertBefore(b, a);
            });
            status.textContent = namn[flytt.value] + ' flyttades ' + (steg < 0 ? 'åt vänster.' : 'åt höger.');
        }
        vanster.addEventListener('click', function () { flytta(-1); });
        hoger.addEventListener('click', function () { flytta(1); });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initiera);
    else initiera();
})();
