# Skanner, loggar, uppdateringskontroll och kolumner

- **Inventering:** Kameraknappen har nu videoyta, QR-avläsare och status. Vid
  läsning skickas samma CSRF-skyddade POST-formulär som vid manuell inmatning.
  Kameran begärs först efter knapptryck. Prova även med en riktig kamera och QR.
- **Tekniska loggar:** Se `21_varumarke-uppdatering-loggar.md` för avgränsning,
  UTC-arkivering, schemaläggning och fellista. Loggningen fångar inte alla
  fel och ersätter inte serverns övervakning eller Lager-historiken.
- **UPD:** Filkontrollen listar nu även extra lokala filer och länkar i
  programkatalogerna utan att ta bort dem. Filrättigheter och extra filer i
  rotkatalogen omfattas inte. Kontrollen är inte en signaturverifiering och
  installerar inte uppdateringar. Signerade paket, uppdateringsbackup och
  avbrottssäker installation/återställning återstår. Ordinarie backuper rörs
  aldrig av kontrollen.
- **Kolumner:** Artikellistan har sortering och flytt av mellankolumner via
  knappar och val som fungerar med tangentbord. Artikel och åtgärder ligger
  kvar ytterst för att mobilkort och knappar ska fungera. Vissa kolumner döljs
  fortfarande på mobil och ordning/sortering återställs vid sidladdning. Övriga
  tabeller har ännu inte fått denna funktion.
