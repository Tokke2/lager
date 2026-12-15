<?php /** @var string $loggtext */ ?>
<h1>Kopiera tekniska loggar</h1>
<div class="kort">
    <p>Innehåller appens och felloggarnas aktuella och arkiverade text samt listan över aktiva fel. Lagerhistorik, inventeringar och serverns övriga loggar ingår inte.</p>
    <p class="falt-hjalp">Kontrollera innehållet innan du delar det. Äldre loggfiler kan innehålla känsliga uppgifter. Loggarna skickas inte automatiskt någonstans.</p>
    <div class="actions"><button type="button" class="primar" data-kopiera-logg>Kopiera all text</button></div>
    <p class="falt-hjalp" role="status" aria-live="polite" data-kopiera-status></p>
    <label for="loggtext">Loggtext – kan även markeras och kopieras manuellt</label>
    <textarea id="loggtext" data-loggtext rows="18" readonly spellcheck="false" style="width:100%;font-family:monospace;max-width:100%" ><?= e($loggtext) ?></textarea>
    <p><a href="<?= e(u('/admin/system')) ?>">Tillbaka till systemstatus</a></p>
</div>
<script src="<?= e(tdl_tillgang('assets/kopiera-logg.js')) ?>" defer></script>
