# Pingst Ung Stockholm – ansökningsportal

WordPress-plugin (`pus-portal/`) där föreningar loggar in med mejl och engångskod, ansöker om bidrag, följer status, kompletterar och arkiverar. Bakgrund och beslut finns i [`HANDOFF.md`](HANDOFF.md), arbetsregler i [`CLAUDE.md`](CLAUDE.md).

## Testa direkt i webbläsaren (ingen installation)

**[Öppna testsajten i WordPress Playground](https://playground.wordpress.net/?login=no&blueprint-url=https://raw.githubusercontent.com/Tp-Creator/PingstUng/main/playground/blueprint.json)**

Länken startar en helt ny WordPress i din webbläsare (tar 20–60 sekunder), installerar pluginet från `main` här på GitHub i testläge och fyller den med demodata. Du hamnar på inloggningen. Klicka på ett testkonto i den gula rutan och sedan *Logga in* (koden är redan ifylld).

| Testkonto | Roll | Bra för att testa |
| --- | --- | --- |
| Anna Andersson | Förenings-admin | Allt i portalen, även *Förening och medlemmar* |
| Bertil Berg | Medlem | Att vanliga medlemmar inte kan ändra föreningen |
| Sara Styrelse | Styrelsen | Byta status på ansökningar i wp-admin (*Ansökningsportal*) |

Inget sparas: stänger du fliken är allt borta, och nästa gång börjar du från början. Inga riktiga mejl skickas. Fungerar även på mobilen.

## Testa på din dator

**Alternativ A: Playground lokalt (snabbast när du ändrar kod).** Kräver [Node.js](https://nodejs.org) version 24 eller senare. Klona repot och kör i repots mapp:

```bash
npm start
```

Öppna sedan <http://127.0.0.1:9400/portal/logga-in/>. Sajten använder mappen `pus-portal/` direkt, så ändringar i koden syns när du laddar om sidan. Stoppa med Ctrl+C. Inställningarna finns i `playground/local.json`.

**Alternativ B: LocalWP (närmast live-sajten, med Divi och Forminator).**

1. Ladda ner `pus-portal.zip` (bifogad i chatten, eller zippa mappen `pus-portal/` från repot).
2. Öppna din LocalWP-sajt (helst kopian av pingstungsthlm.nu) → *WP Admin* → *Tillägg* → *Lägg till nytt* → *Ladda upp tillägg* → välj zip-filen → *Aktivera*.
3. Kontrollera att `wp-config.php` har `define( 'WP_ENVIRONMENT_TYPE', 'local' );` (LocalWP lägger in det för nya sajter). Då är portalen i **testläge**: koden visas direkt på inloggningssidan och testkonton går att använda. Det händer aldrig på live-sajten.
4. *Ansökningsportal* → *Inställningar* → **Skapa demodata** (finns bara i testläge). Eller skapa en egen förening under *Föreningar*.
5. Öppna `/portal/logga-in/` i ett privat fönster och logga in med ett testkonto.
6. Mejlen fångas i LocalWP under *Tools* → *Mailpit*. Testa på mobilen med *Live Link*.

## Vad som finns (version 0.2.0)

**Föreningarnas portal**

| Sida | Adress | Kortkod |
| --- | --- | --- |
| Logga in (mejl + sexsiffrig kod) | `/portal/logga-in/` | `[pus_login]` |
| Översikt (siffror, sök, filter: Kräver åtgärd, Hos styrelsen, Beslutade) | `/portal/` | `[pus_dashboard]` |
| Ny ansökan (välj typ → formulär → skicka) | `/portal/ny-ansokan/` | `[pus_new_application]` |
| Ansökan (förlopp, styrelsens meddelande, komplettering, historik, bilagor, arkivera) | `/portal/ansokan/?id=…` | `[pus_application]` |
| Arkiv | `/portal/arkiv/` | `[pus_archive]` |
| Min profil | `/portal/profil/` | `[pus_profile]` |
| Förening och medlemmar (bara admin) | `/portal/forening/` | `[pus_association]` |
| Ny förening (förfrågan, öppen sida) | `/portal/ny-forening/` | `[pus_join_request]` |

Sidorna skapas automatiskt när pluginet aktiveras. Kortkoden måste finnas kvar på sidan.

**Utseende.** Portalen har ett eget, rent gränssnitt: meny till vänster på datorn och flikrad längst ner på mobilen. Korallrosa används bara som accent (knappar, aktiv meny, Komplettering). Under *Ansökningsportal* → *Inställningar* → *Visning av portalens sidor* väljer du:
- **Egen layout (standard, rekommenderas):** portalen visas utan temats sidhuvud och sidfot, som en egen app. Text du skriver på sidorna i WordPress visas ovanför portalens innehåll.
- **Inuti temat (Divi):** portalen visas i temats sidmall, med Divis sidhuvud, sidfot och de moduler du lagt runt kortkoden.

**Minimal styrelsevy i wp-admin** (menyn *Ansökningsportal*), så att flödet går att testa innan del 2 byggs:
- Ansökningar: lista, filtrera på status, ändra status med meddelande (motivering vid Avslag, vad som saknas vid Komplettering), radera permanent (bara WordPress-administratörer).
- Föreningar: skapa förening med första admin, ändra namn och bankgiro, hantera medlemmar.
- Förfrågningar: förfrågningar från nya föreningar, knapp för att skapa föreningen.
- Ansökningstyper: namn, beskrivning, procent, tak, text efter taket (t.ex. "per termin"), kopplat Forminator-formulär.
- Inställningar: mejl till styrelsen, avsändare, kopia till förenings-admins, länk till Pingst ung nationellt, visning, demodata (bara i testläge).

**Säkerhet och data**
- Koder är giltiga i 10 minuter, kan användas en gång, max 5 försök, sparas bara hashade. Samma svar oavsett om adressen finns. Begränsning av antal koder per mejl och per IP.
- Bilagor sparas i `wp-content/pus-private/` (utanför uploads, med `.htaccess` som nekar åtkomst och slumpade filnamn) och laddas bara ner efter behörighetskontroll. Vill du ha mappen helt utanför webbroten: lägg `define( 'PUS_PRIVATE_DIR', '/sökväg/utanför/public_html/pus-private' );` i `wp-config.php`.
- Portalens sidor skickar no-cache-huvuden och sätter `DONOTCACHEPAGE`.
- Medlemmar ser aldrig wp-admin eller adminfältet.
- Roller: `Portal: medlem`, förenings-admin (flagga på medlemmen, 1–2 per förening, sista admin kan inte tas bort), `Portal: styrelse`.
- Testläge (koden på skärmen, testkonton, demodata) kräver `WP_ENVIRONMENT_TYPE` `local` eller `development` och är alltid avstängt på live-sajten.

## Ladda upp till one.com

Gör det först när allt fungerar lokalt, och ta en egen backup innan (se HANDOFF.md avsnitt 7).

1. På live-sajten: *Tillägg* → *Lägg till nytt* → *Ladda upp tillägg* → `pus-portal.zip` → *Aktivera*. (Alternativt: ladda upp mappen `pus-portal` till `wp-content/plugins/` med SFTP och aktivera.)
2. Installera ett SMTP-plugin (t.ex. WP Mail SMTP) och koppla det till one.coms mejlkonto, så att koder och notiser kommer fram. Ange samma avsändaradress under *Ansökningsportal* → *Inställningar*.
3. Fyll i mejl till styrelsen under *Inställningar*.
4. Kontrollera cachen: logga in i portalen i ett fönster och öppna `/portal/` utloggad i ett annat. Utloggad ska alltid skickas till inloggningen. Om inte: stäng av cache för `/portal/*` i one.coms Performance Cache.
5. Testa att `https://www.pingstungsthlm.nu/wp-content/pus-private/` ger "Forbidden".
6. Uppdatering senare: ladda upp den nya zip-filen på samma sätt (WordPress frågar om den ska ersätta den gamla). Data ligger kvar.

## Koppla ett Forminator-formulär till en ansökningstyp

Utan kopplat formulär används portalens standardformulär (namn, när, beskrivning, total kostnad, sökt belopp, annat bidrag, bilagor, intyg). Så kopplar du ett eget:

1. Bygg formuläret i Forminator. Förening, namn, mejl, telefon och bankgiro behövs inte, de skickas med automatiskt.
2. Notera formulärets ID och fält-ID:n (t.ex. `text-1` för namnet, `number-1` eller `currency-1` för sökt belopp).
3. *Ansökningsportal* → *Ansökningstyper* → välj typ → fyll i *Forminator-formulär (ID)*, *fält för ansökans namn* och *fält för sökt belopp* → *Uppdatera*.
4. Klart. Inskick från inloggade medlemmar blir ansökningar och användaren skickas till ansökans sida. Utloggade kan inte skicka formuläret. Uppladdade filer flyttas till den skyddade mappen och Forminators öppna kopia tas bort.

## Repo-struktur

```
pus-portal/                 Pluginet (det som laddas upp)
  pus-portal.php            Huvudfil
  includes/                 Logik: install, data, auth, portal, admin, forminator, mail, filer, statusar, typer
  includes/class-pus-demo.php   Demodata och testkonton (bara i testläge)
  templates/                HTML för portalens sidor (layout-app, layout-auth, partials/ …)
  assets/css/portal.css     Design
  assets/js/portal.js       Filter och sök, formulärkontroll, filuppladdning, bekräftelserutor
playground/blueprint.json   Testsajt i webbläsaren (installerar pluginet från GitHub)
playground/local.json       Lokal testsajt med npm start (använder mappen pus-portal/)
package.json                Kommandot npm start
CLAUDE.md, HANDOFF.md       Instruktioner och beslut
```

Skapa zip-filen: `cd` till repots rot och kör `zip -r pus-portal.zip pus-portal`.

## Öppna frågor (från HANDOFF.md)

1. Etiketten "Väntar på review": just nu med mellanslag. Ändras på ett ställe i `includes/class-pus-statuses.php`.
2. Slutgiltiga tak och procentsatser, och fonderna. Taken går redan att ändra under *Ansökningstyper*.
3. Hur ansökningsfrist och 31 december-regeln ska visas.
4. Ansvarig mottagare i styrelsen och avsändaradress.
5. Länk till Pingst ung nationellt (fält finns under *Inställningar*).
6. Del 2: styrelsens vy.

## Inte med (medvetet)

Utkast, ångra arkivering, filtrering i arkivet, kodbekräftelse vid bankgirobyte (varningsmejl finns), person i flera föreningar, automatisk bidragsberäkning, eget gränssnitt för typer i styrelsepanelen.
