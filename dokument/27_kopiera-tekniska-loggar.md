# Kopiera tekniska loggar

Administratörer kan öppna **System → Kopiera tekniska loggar**, granska texten
och välja **Kopiera all text**. Om webbläsaren nekar urklipp markeras texten
för manuell kopiering. Inga loggar skickas automatiskt till någon mottagare.

Sidan samlar en ögonblicksbild av `app.log`, `fel.log`, deras roterade
textarkiv (även gzip) och `aktiva-fel.json` från loggkatalogen. Andra loggar,
serverloggar, lagerhistorik och inventeringsarkiv ingår inte. Texten omfattar
bara vad den befintliga begränsade tekniska loggningen faktiskt fångat.

Endast admin kan öppna sidan. Den cachelagras inte av appens service worker;
servern skickar `no-store`. Läsning sker under det tekniska logglåset och följer
inte symboliska länkar. Saknade eller oläsbara filer, ogiltig text och för stora
samlingar ger fel i stället för en ofullständig kopia. Gränsen är 200 filer och
10 MB text; för större mängder behöver loggar hämtas direkt från servern.
Granska alltid innehållet innan det delas – äldre filer kan ha känsliga data.
