# Pingst Ung Stockholm – ansökningsportal

WordPress-plugin (`pus-portal/`) där föreningar loggar in med mejl och engångskod, ansöker om bidrag, följer status, kompletterar och arkiverar. Bakgrund och beslut finns i [`HANDOFF.md`](HANDOFF.md), arbetsregler i [`CLAUDE.md`](CLAUDE.md).

## Vad som finns i MVP:n (version 0.1.0)

**Föreningarnas vy (del 1)**

| Sida | Adress | Kortkod |
| --- | --- | --- |
| Logga in (mejl + sexsiffrig kod) | `/portal/logga-in/` | `[pus_login]` |
| Ansökningar (aktiva, Komplettering överst) | `/portal/` | `[pus_dashboard]` |
| Ny ansökan (välj typ → formulär) | `/portal/ny-ansokan/` | `[pus_new_application]` |
| Ansökan (detalj, status, komplettering, historik, arkivera) | `/portal/ansokan/?id=…` | `[pus_application]` |
| Arkiv | `/portal/arkiv/` | `[pus_archive]` |
| Min profil | `/portal/profil/` | `[pus_profile]` |
| Föreningsinställningar (bara admin) | `/portal/forening/` | `[pus_association]` |
| Ny förening (förfrågan, öppen sida) | `/portal/ny-forening/` | `[pus_join_request]` |

Sidorna skapas automatiskt när pluginet aktiveras. De är vanliga WordPress-sidor: du kan redigera dem i Divi och lägga till text, bilder och moduler runt kortkoden. Kortkoden måste finnas kvar.

**Minimal styrelsevy i wp-admin** (menyn *Ansökningsportal*), så att flödet går att testa innan del 2 byggs:
- Ansökningar: lista, filtrera på status, ändra status med meddelande (motivering vid Avslag, vad som saknas vid Komplettering), radera permanent (bara WordPress-administratörer).
- Föreningar: skapa förening med första admin, ändra namn och bankgiro, hantera medlemmar.
- Förfrågningar: förfrågningar från nya föreningar, knapp för att skapa föreningen.
- Ansökningstyper: namn, beskrivning, procent, tak, text efter taket (t.ex. "per termin"), kopplat Forminator-formulär.
- Inställningar: mejl till styrelsen, avsändare, kopia till förenings-admins, länk till Pingst ung nationellt.

**Säkerhet och data**
- Koder är giltiga i 10 minuter, kan användas en gång, max 5 försök, sparas bara hashade. Samma svar oavsett om adressen finns. Begränsning av antal koder per mejl och per IP.
- Bilagor sparas i `wp-content/pus-private/` (utanför uploads, med `.htaccess` som nekar åtkomst och slumpade filnamn) och laddas bara ner efter behörighetskontroll. Vill du ha mappen helt utanför webbroten: lägg `define( 'PUS_PRIVATE_DIR', '/sökväg/utanför/public_html/pus-private' );` i `wp-config.php`.
- Portalens sidor skickar no-cache-huvuden och sätter `DONOTCACHEPAGE`.
- Medlemmar ser aldrig wp-admin eller adminfältet.
- Roller: `Portal: medlem`, förenings-admin (flagga på medlemmen, 1–2 per förening, sista admin kan inte tas bort), `Portal: styrelse`.

## Testa på din dator (LocalWP)

1. Ladda ner `pus-portal.zip` (bifogad i chatten, eller zippa mappen `pus-portal/` från repot).
2. Öppna din LocalWP-sajt (helst kopian av pingstungsthlm.nu) → *WP Admin* → *Tillägg* → *Lägg till nytt* → *Ladda upp tillägg* → välj zip-filen → *Aktivera*.
3. Gå till *Ansökningsportal* → *Föreningar* och skapa en testförening med dig själv som admin (valfri mejladress).
4. Öppna `/portal/logga-in/` i ett privat fönster och logga in med den mejladressen.
   - **Testläge:** när `WP_ENVIRONMENT_TYPE` är `local` (LocalWP sätter det i `wp-config.php` för nya sajter) visas koden direkt på sidan i en gul ruta. Det händer aldrig på live-sajten. Saknas raden kan du lägga till `define( 'WP_ENVIRONMENT_TYPE', 'local' );` i den lokala `wp-config.php`.
   - Mejlen fångas också i LocalWP under *Tools* → *Mailpit* (äldre versioner: *Mailhog*).
5. Skapa en ansökan, byt status i wp-admin och se hur den ändras i portalen.
6. Testa på mobilen: slå på *Live Link* i LocalWP och öppna länken i telefonen.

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
  templates/                HTML för portalens sidor
  assets/css/portal.css     Design (färger och typsnitt från pingstungsthlm.nu)
  assets/js/portal.js       Bekräftelserutor m.m.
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
