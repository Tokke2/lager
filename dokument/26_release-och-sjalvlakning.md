# Release och försiktig självläkning

## Release

Releasearbetsflödet paketerar den tillåtna grenens exakta commit med
`git archive`. Det verifierar att varje ZIP-fil finns i commiten och har
samma Git-blobinnehåll, och att inga filer saknas eller tillkommer. Det
avvisar symboliska länkar och versionshanterade filer under `storage/`.
Releasen innehåller `lager.zip`, `lager.zip.sha256` och
`lager-filer.sha256` (SHA-256 per fil). Kontrollvärdena är inte kryptografiska
signaturer och skyddar inte mot en angripare som kan ändra själva releasen.
Lokala data, installerade beroenden och hemligheter ingår inte. Ta en vanlig
backup före installation. Detta är inte en automatisk uppdateringsinstallerare.

## Självläkning

När webben hittar en öppen journal tar den skrivlåset och kontrollerar om en
enda journal redan är helt genomförd: alla datafiler måste exakt motsvara
journalen, alla dess historikposter måste finnas och historikens hashkedja
måste vara intakt. Först då kan den kvarglömda journalen tas bort. Appen
skriver inte om data eller historik under denna kontroll.

Vid ofullständiga, förändrade, skadade eller flera journaler görs ingen
automatisk återställning: journalerna bevaras och appen förblir i 503-läge.
En administratör behöver undersöka fallet och använda återhämtningsverktyget
först efter att säkerhetskopia och journaler granskats. Det manuella verktyget
spelar fram journalens data och kan skriva över senare ändringar; använd det
inte utan att kontrollera förhållandena. Funktionen reparerar inte alla typer
av fel, saknade filer, hårdvaruproblem eller skadad historik.

Nya journalförda skrivningar avvisas under skrivlåset om en annan journal
redan ligger kvar. Detta minskar risken att en begäran som passerat webbens
journalgranskning innan ett fel inträffade skapar en ny transaktion efter felet.
Det garanterar inte låsta läsningar eller skydd för alla separata skrivvägar.
