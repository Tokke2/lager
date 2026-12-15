const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/assets/kopiera-logg.js', 'utf8');

async function prova(clipboard, expected, selected) {
    let click, markerad = false, fokuserad = false, copied;
    const knapp = { addEventListener: (typ, fn) => { assert.equal(typ, 'click'); click = fn; } };
    const text = { value: 'en\ntvå', focus: () => { fokuserad = true; }, select: () => { markerad = true; } };
    const status = { textContent: '' };
    const document = { querySelector: (s) => ({ '[data-kopiera-logg]': knapp, '[data-loggtext]': text, '[data-kopiera-status]': status }[s]) };
    const navigator = clipboard === 'ok' ? { clipboard: { writeText: (t) => { copied = t; return Promise.resolve(); } } }
        : clipboard === 'nej' ? { clipboard: { writeText: () => Promise.reject(new Error('nekat')) } } : {};
    vm.runInNewContext(source, { document, navigator, Promise });
    click(); await new Promise((resolve) => setImmediate(resolve));
    assert.match(status.textContent, expected);
    assert.equal(markerad, selected); assert.equal(fokuserad, selected);
    if (clipboard === 'ok') assert.equal(copied, text.value);
}
(async () => {
    await prova('ok', /kopierad/, false);
    await prova('nej', /markerad/, true);
    await prova('saknas', /markerad/, true);
    console.log('OK: kopiera all loggtext och manuell reservväg');
})().catch((e) => { console.error(e); process.exitCode = 1; });
