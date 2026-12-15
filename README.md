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

## Testa på din dator (med databas)

**Rekommenderat: LocalWP.** Gratis program som kör WordPress med riktig MySQL-databas på din dator, ungefär som one.com.

1. Installera [LocalWP](https://localwp.com) och skapa en ny sajt, t.ex. "portal" (*Preferred*-inställningarna räcker). Använd en **ny, tom sajt**: portalen ska ligga som en egen WordPress på subdomänen, inte inuti huvudsajten.
2. *WP Admin* → *Tillägg* → *Lägg till nytt* → *Ladda upp tillägg* → välj `pus-portal.zip` → *Aktivera*.
3. Kontrollera att sajtens `wp-config.php` har `define( 'WP_ENVIRONMENT_TYPE', 'local' );` (LocalWP lägger in det för nya sajter; filen öppnar du via *Go to site folder* → `app/public`). Då är portalen i **testläge**: koden visas på inloggningssidan och testkonton går att använda.
4. *Ansökningsportal* → *Inställningar* → **Skapa demodata**.
5. *Inställningar* → *Läsning* → *Din startsida visar*: **En statisk sida** → Startsida: **Portal**. Nu går sajtens startsida direkt till portalen, precis som på subdomänen.
6. Öppna sajten i ett privat fönster och logga in med ett testkonto. Mejlen fångas under *Tools* → *Mailpit*. Testa på mobilen med *Live Link*.

**Alternativ: Playground lokalt (snabbast när du ändrar kod).** Kräver [Node.js](https://nodejs.org) 24 eller senare. Kör `npm start` i repots mapp och öppna <http://127.0.0.1:9400/>. Sajten använder mappen `pus-portal/` direkt, så ändringar syns när du laddar om. Inget sparas när du stoppar den (Ctrl+C).

## Vad som finns (version 0.4.0)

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

**Utseende.** Portalen har ett eget, rent gränssnitt med huvudsajtens sidhuvud överst, portalmeny till vänster på datorn och flikrad längst ner på mobilen. Korallrosa används bara som accent (knappar, aktiv meny, Komplettering). Under *Ansökningsportal* → *Inställningar* → *Visning av portalens sidor* väljer du:
- **Egen layout (standard, rekommenderas):** portalen visas utan temats sidhuvud och sidfot, som en egen app. Text du skriver på sidorna i WordPress visas ovanför portalens innehåll.
- **Inuti temat (Divi):** portalen visas i temats sidmall, med Divis sidhuvud, sidfot och de moduler du lagt runt kortkoden.

**Styrelsens vy** på `/portal/styrelsen/` (kortkod `[pus_board]`), i samma gränssnitt som föreningarna men med styrelsens meny. Styrelsen hamnar här direkt efter inloggning. Testa som *Sara Styrelse* i testläget.
- **Översikt:** nyckeltal (att granska, väntar på komplettering, att betala ut, utbetalt i år), listorna *Att granska* och *Att betala ut* med äldst först och hur länge de har väntat, senaste händelser, och en ruta när nya föreningar har hört av sig.
- **Ansökningar:** flikar per status (Att granska, Komplettering, Att betala ut, Betalda, Avslag, Alla), sök, filter på förening och typ, export till Excel (CSV).
- **Ansökan:** beslutspanel med tydliga val (Godkänn, Begär komplettering, Avslå, Markera som betald, Ändra beslut). Meddelande krävs vid komplettering och avslag, och föreningen får mejl om du inte bockar ur. Interna anteckningar som bara styrelsen ser. Bankgiro för utbetalning, med varning om det har ändrats sedan ansökan skickades. Radera (bara WordPress-administratörer).
- **Föreningar:** lista med admin, aktiva ansökningar och utbetalt i år. Skapa förening med första admin. Per förening: uppgifter, medlemmar (lägg till, gör till admin, ta bort) och alla ansökningar.
- **Förfrågningar:** nya föreningar som vill börja. *Skapa förening* fyller i formuläret från förfrågan och markerar den som hanterad.

I wp-admin (menyn *Ansökningsportal*) finns kvar: *Inställningar* (mejl till styrelsen, avsändare, kopia till förenings-admins, länk till Pingst ung nationellt, visning, demodata i testläge) och *Ansökningstyper* (namn, beskrivning, procent, tak, text efter taket, kopplat Forminator-formulär). Menyvalet *Styrelsens vy* leder till portalen. Båda länkas från styrelsens meny.

**Säkerhet och data**
- Koder är giltiga i 10 minuter, kan användas en gång, max 5 försök, sparas bara hashade. Samma svar oavsett om adressen finns. Begränsning av antal koder per mejl och per IP.
- Bilagor sparas i `wp-content/pus-private/` (utanför uploads, med `.htaccess` som nekar åtkomst och slumpade filnamn) och laddas bara ner efter behörighetskontroll. Vill du ha mappen helt utanför webbroten: lägg `define( 'PUS_PRIVATE_DIR', '/sökväg/utanför/public_html/pus-private' );` i `wp-config.php`.
- Portalens sidor skickar no-cache-huvuden och sätter `DONOTCACHEPAGE`.
- Medlemmar ser aldrig wp-admin eller adminfältet.
- Roller: `Portal: medlem`, förenings-admin (flagga på medlemmen, 1–2 per förening, sista admin kan inte tas bort), `Portal: styrelse`.
- Testläge (koden på skärmen, testkonton, demodata) kräver `WP_ENVIRONMENT_TYPE` `local` eller `development` och är alltid avstängt på live-sajten.

## Ladda upp till one.com (testsajt på subdomän)

Portalen läggs som en egen WordPress på en subdomän, t.ex. `portal.pingstungsthlm.nu`. Huvudsajten rörs inte, förutom att du lägger till en knapp dit.

**1. Skapa subdomänen och installera WordPress**
1. I one.coms kontrollpanel: skapa subdomänen `portal` (menyn *Subdomains*; på äldre konton skapar du i stället en mapp med subdomänens namn i *File Manager*). Se one.coms guide [How to create a subdomain](https://help.one.com/hc/en-us/articles/115005595645).
2. Installera WordPress på subdomänen med one.coms WordPress-installation (1-klick) eller [manuellt](https://help.one.com/hc/en-us/articles/360000314205). Den får en egen databas.
3. Öppna `https://portal.pingstungsthlm.nu` och kontrollera att hänglåset (https) syns. Annars: aktivera SSL för subdomänen i kontrollpanelen.

**2. Ställ in den nya WordPress-sajten**
1. *Inställningar* → *Läsning*: kryssa i **Be sökmotorer att inte indexera** (det är en testsajt) och välj startsida enligt nästa steg när pluginet är aktiverat.
2. *Tillägg* → *Ladda upp tillägg* → `pus-portal.zip` → *Aktivera*. Sedan *Inställningar* → *Läsning* → statisk startsida **Portal**.
3. *Inställningar* → *Allmänt* → *Webbplatsikon*: ladda upp samma logga som på huvudsajten (`PU-sthlm-favicon.png`). Den visas i portalens sidhuvud.
4. Installera **WP Mail SMTP** och koppla till ett mejlkonto hos one.com, annars kommer inga inloggningskoder fram. Skicka ett testmejl från pluginet.
5. *Ansökningsportal* → *Inställningar*: mejl till styrelsen, avsändaradress (samma som i SMTP-pluginet) och huvudsajtens adress.
6. *Ansökningsportal* → *Föreningar*: skapa en förening med dig själv som admin och logga in med din riktiga mejl.
7. Kontrollera: utloggad ska `https://portal.pingstungsthlm.nu/` alltid skicka dig till inloggningen. Om inte: stäng av one.coms Performance Cache för subdomänen. Och `https://portal.pingstungsthlm.nu/wp-content/pus-private/` ska ge "Forbidden".

**Viktigt:** sätt aldrig `WP_ENVIRONMENT_TYPE` till `local` eller `development` på one.com. Då visas inloggningskoden på skärmen och vem som helst kan logga in.

**3. Knapp från huvudsajten**
På pingstungsthlm.nu: *Utseende* → *Menyer* → *Anpassade länkar*: URL `https://portal.pingstungsthlm.nu/`, text *Logga in*. Lägg till i huvudmenyn och spara. Vill du att den ser ut som en knapp: öppna *Skärmalternativ* uppe till höger, kryssa i *CSS-klasser*, ge menyposten klassen `pus-login-button` och lägg in CSS:en nedan under *Divi* → *Temaalternativ* → *Anpassad CSS*:

```css
#top-menu li.pus-login-button a {
	padding: 8px 18px !important;
	border-radius: 999px;
	background: #fff;
	color: #cc3b36 !important;
}
#top-menu li.pus-login-button a:hover { opacity: 0.9; }
```

**Uppdatera senare:** automatiskt med GitHub Actions (nästa avsnitt), eller ladda upp en ny zip på samma sätt. Data ligger kvar.

## Automatisk uppladdning med GitHub Actions

När något hamnar på `main` testar GitHub pluginet, laddar upp det till portalens subdomän på one.com, kontrollerar att sajten svarar och **backar automatiskt** till förra versionen om något gått fel. Huvudsajten rörs aldrig: skriptet vägrar skriva till `pingstungsthlm.nu`-mappen och skriver bara i `wp-content/plugins/pus-portal`.

**Engångsinställning (ca 15 minuter)**

1. **one.com:** skapa subdomänen och installera WordPress där (se avsnittet ovan). Aktivera **SSH & SFTP** i kontrollpanelen och notera *värd*, *användarnamn* och *lösenord* ([one.coms guide](https://help.one.com/hc/en-us/articles/115005585689)).
2. **Hitta plugin-mappen:** öppna *File Manager* i kontrollpanelen och leta upp subdomänens `wp-content/plugins`. Sökvägen från översta nivån, t.ex. `portal.pingstungsthlm.nu/wp-content/plugins`, behöver du i nästa steg.
3. **GitHub:** repot → *Settings* → *Environments* → *New environment* → namnge den `portal`. Lägg till:
   - *Environment secrets:* `SFTP_HOST`, `SFTP_USER`, `SFTP_PASSWORD` (från steg 1).
   - *Environment variables:* `PORTAL_PLUGINS_DIR` (från steg 2) och `PORTAL_URL` (t.ex. `https://portal.pingstungsthlm.nu`). `SFTP_PORT` bara om porten inte är 22.
   - Valfritt: *Required reviewers* med dig själv, så väntar varje uppladdning på ditt godkännande.
4. **Serverns nyckel:** *Actions* → *Deploy* → *Run workflow*. Första gången stoppar den med "SFTP_KNOWN_HOSTS is not set" och skriver ut serverns nyckelrader i loggen. Kopiera raderna till en ny secret `SFTP_KNOWN_HOSTS`. Då vägrar uppladdningen senare om någon utger sig för att vara servern.
5. Kör *Deploy* igen. När den är grön: logga in i subdomänens WordPress → *Tillägg* → aktivera **Pingst Ung Stockholm – ansökningsportal** (bara första gången).

**Sedan:** gör ändringar på en gren och slå ihop med `main` (eller be Claude göra det). Uppladdningen sker automatiskt. Under *Actions* ser du varje körning; en röd markering betyder att sajten ligger kvar på förra versionen. Zip-filen för manuell installation finns under varje körning → *Artifacts*.

Bra att veta: höj versionsnumret i `pus-portal/pus-portal.php` (både `Version:` och `PUS_VERSION`) vid varje ändring, så kontrollerar testet att just den versionen är ute.

## Sidhuvudet (samma meny som huvudsajten)

I egen layout visas ett sidhuvud i huvudsajtens stil: korallrosa list, loggan (länkar till huvudsajten), menyn och ett kontomeny-val med namn, profil och Logga ut. På mobilen samlas allt under en menyknapp.

- **Menyn:** *Utseende* → *Menyer* → skapa en meny med samma poster som på pingstungsthlm.nu (anpassade länkar, med undermeny om du vill) → kryssa i platsen **Portalens sidhuvud** → *Spara*. Utan egen meny visas *Sök bidrag* (portalens Ny ansökan) och *Riktlinjer*.
- **Loggan:** sajtens ikon (*Inställningar* → *Allmänt*). Utan ikon visas ett "PU"-märke.
- **Loggans länk:** *Ansökningsportal* → *Inställningar* → *Huvudsajtens adress*.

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
  assets/fonts/             Poppins (som huvudsajten), med licens
playground/blueprint.json   Testsajt i webbläsaren (installerar pluginet från GitHub)
playground/local.json       Lokal testsajt med npm start (använder mappen pus-portal/)
.github/workflows/          Test (varje push) och Deploy (main → one.com)
.github/scripts/            SFTP-uppladdning med kontroll och återställning, röktest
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
6. Styrelsens vy (MVP finns): ska beviljat belopp kunna skilja sig från sökt belopp? Vem i styrelsen ska få mejl om vad?

## Inte med (medvetet)

Utkast, ångra arkivering, filtrering i arkivet, kodbekräftelse vid bankgirobyte (varningsmejl finns), person i flera föreningar, automatisk bidragsberäkning, eget gränssnitt för typer i styrelsepanelen.
