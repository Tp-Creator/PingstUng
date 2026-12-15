# Pingst Ung Stockholm – ansökningsportal

Projekt: en inloggad portal där pingstföreningar ansöker om bidrag hos Pingst Ung Stockholm. Byggs som ett eget WordPress-plugin på pingstungsthlm.nu (one.com, Divi 4, Forminator).
Fullständig bakgrund och alla beslut: se `HANDOFF.md`. Läs den först i varje ny session.

## Arbetssätt
- Svara på svenska. Kod, filnamn och kommentarer på engelska.
- Börja varje större uppgift i Plan-läge. Ställ frågor när något är oklart i stället för att gissa.
- Bygg och testa alltid lokalt (LocalWP). Rör aldrig live-sajten. Ingen SSH finns, bara SFTP.
- Portalen driftsätts med GitHub Actions (SFTP) till portalens subdomän när `main` ändras. Huvudsajten pingstungsthlm.nu skrivs aldrig till.
- All egen kod ligger i pluginet `pus-portal`, aldrig i Divi eller temat.
- Minimal viable product först. Säg till om något verkar för invecklat.
- Ge ett sätt att verifiera varje ändring (skärmdump i Browser-panelen eller test).

## Fasta beslut (ändra inte utan att fråga)
- Inloggning med mejl och engångskod, ingen registrering och inga lösenord.
- Statusar: Skickad, Väntar på review, Komplettering, Godkänd, Betald, Avslag. Arkiverad är en flagga, inte en status.
- Alla medlemmar i en förening ser hela föreningens ansökningar.
- Roller: medlem, förenings-admin (1–2 per förening), styrelse.
- Ansökningstyper är data (egen meny i WordPress), inte hårdkodade.
- Sidor och formulär ska gå att redigera i WordPress (Divi och Forminator). Användaren bygger Forminator-formulären själv med hjälp.

## Kodregler
- Prefix `pus_` för funktioner, tabeller och options. Följ WordPress coding standards.
- Rensa all indata, escapa all utdata, använd nonces och kontrollera behörighet på serversidan för varje sida och filnedladdning.
- Bilagor sparas i skyddad mapp utanför öppna uploads och serveras via behörighetskontroll.
- Inga hemligheter i repot.
