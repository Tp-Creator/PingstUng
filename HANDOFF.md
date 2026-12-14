# Överlämning till Claude Code: ansökningsportal för Pingst Ung Stockholm

Skapad 2026-10-21 efter planeringssamtal i Claude-chatten. Användaren heter Mr J (student, vana vid teknik men vill lära sig Claude Code professionellt). Han vill fortsätta diskutera och designa här, bygga vidare på befintlig sajt och kunna redigera resultatet i WordPress.

## 1. Mål
Ersätt dagens formulär-via-mejl med en inloggad portal där föreningar ansöker om bidrag, följer status, kompletterar och arkiverar. Del 1 är föreningarnas vy. Del 2 är styrelsens adminpanel och planeras när del 1 är godkänd (de delar databas och statuslogik).

## 2. Nuläge
- Sajt: https://www.pingstungsthlm.nu (WordPress, Divi 4, Forminator, one.com managed WordPress).
- Ingen databas för ansökningar. Startsida med styrelsen, fyra formulär och en riktlinjesida. Formulären mejlas.
- Hosting: SFTP finns, SSH finns inte på paketet. one.com tar dagliga backuper som sparas 14 dagar och kan inte sparas permanent utan uppgradering. Ingen staging hittades.
- Designen på pingstungsthlm.nu är utgångspunkten. Läs av färger, typsnitt och avstånd därifrån och bygg vidare, hitta inte på ny design.

### Vad sajten visar idag (hämtat 2026-10-21)
| Typ | Bidrag | Tak (startsidan) |
| --- | --- | --- |
| Läger | 50 % av kostnaden | 14 000 kr |
| Långsiktigt projekt | 75 % | 15 000 kr |
| Ledarutbildning | 75 % | 5 000 kr per termin |
| Utåtriktad satsning | 75 % | 7 500 kr |

Riktlinjerna (/riktlinjer/) säger delvis annat: utåtriktad max 10 000 kr, ledarutbildning 3 000 kr internt och 600 kr per person, tre lägerstorlekar (1 natt 3 000, 2 nätter 10 000, 3+ nätter 14 000). De nämner också Skolan, Pandemifonden och Utbildningsfonden som inte har formulär. Användaren har sagt att detta inte är viktigt nu. Starta med startsidans tak och gör procent och tak redigerbara.

Dagens formulär har: namn, mejl, telefon, församling, bankgiro/postgiro, beskrivning, kostnad, eventuellt annat bidrag, filuppladdning, intygsruta. Långsiktigt projekt har i praktiken två steg (beskrivning och kostnadsberäkning, bekräftelse, sedan redovisning och utbetalning). Generellt: bidragsberättigad församling har rapporterat sina barn- och ungdomsgrupper till Pingst ung Riks senast 31 december. Ansökningar tas upp löpande på styrelsemöten. Ofullständiga beviljade ansökningar avskrivs om de inte kompletteras senast nästa år.

## 3. Beslut

### Användare och roller
- Inloggning med mejladress och sexsiffrig engångskod (förslag: giltig 10 min, en användning, max 5 försök, sparas bara hashad). Samma svar oavsett om adressen finns.
- Ingen självregistrering. En förenings-admin eller styrelsen lägger till medlemmar.
- Ny förening: en sida med förfrågan (namn, mejl, telefon, församling) och information om vad som krävs, med länk till Pingst ung nationellt (länk ej bestämd). Mejl går till ansvarig i styrelsen och förfrågan syns i styrelsens panel. Styrelsen godkänner och lägger in föreningens första admin.
- Roller: Medlem, Förenings-admin (1–2 per förening, kan inte ta bort sista admin), Styrelse. I styrelsen finns några ansvariga som hanterar och får mejl, och alla i styrelsen kan granska alla ärenden och underlag (del 2 preciserar).
- Alla medlemmar ser hela föreningens ansökningar.

### Statusar
Skickad → Väntar på review (automatiskt) → Godkänd, Komplettering eller Avslag. Komplettering går tillbaka till Väntar på review när sökande kompletterat. Godkänd → Betald. Betald och Avslag kan arkiveras av sökande. Styrelsen kan ändra ett beslut i efterhand (sällan). Etiketten "Väntar på review" ska visas som ett ord (användarens önskan, "Väntarpåreview"), vilket han ännu inte bekräftat. Fråga innan du bestämmer.
Långsiktigt projekt använder samma statusar: Godkänd är bekräftat belopp, Komplettering används för redovisningen, sedan Betald.

### Sidor (del 1)
0. Gemensamt sidhuvud: profil uppe till höger och föreningens namn.
1. Inloggning.
2. Startsida inloggad: aktiva ansökningar med namn, typ, status, ansökt belopp, datum, sökande och senast uppdaterad. Komplettering markeras och visas överst.
3. Ny ansökan: välj typ, ett Forminator-formulär per typ. Förening och sökande fylls i automatiskt.
4. Ansökningsdetalj: det som skickades in (skrivskyddat), status med förklaring (motivering vid Avslag, vad som saknas vid Komplettering), kompletteringsformulär, enkel historik och knapp Arkivera vid Betald och Avslag.
5. Arkiv: arkiverade ansökningar, skrivskyddat.
6. Min profil: namn, mejl, telefon, roll (fri text).
7. Föreningsinställningar (bara admin): föreningens namn, bankgiro/postgiro, medlemsöversikt med uppgifter, lägg till och ta bort medlemmar.

### Mejl
Mejl vid inskick och statusändring till sökande (och förenings-admins via inställning). Ämne och text neutrala, bara att något hänt och en länk till portalen (till exempel "godkänd", "behöver kompletteras"), inga detaljer. Mejl vid ny förening-förfrågan till ansvarig i styrelsen, vid ny medlem, och varningsmejl vid ändrat bankgiro. Avsändaradress ej bestämd. Använd SMTP, och kontrollera one.coms gränser för utgående mejl.

### Data
Underlag sparas tillsvidare. Bygg en manuell raderingsfunktion för administratör.

## 4. Föreslagen arkitektur
- Eget plugin `pus-portal`. Sidor som vanliga WordPress-sidor med shortcodes eller Divi-moduler. Sidhuvud via Divi Theme Builder.
- Ansökningstyper som egen post type eller tabell med namn, beskrivning, procent, tak och koppling till Forminator-formulär, redigerbar i WordPress adminvy.
- Egna tabeller (preliminärt): föreningar, användare (eller WP-användare med roller), ansökningstyper, ansökningar (status, arkiverad, belopp i hela kronor, formulärsvar som JSON), historik, bilagor, inloggningskoder.
- Forminator-formulär per typ. Pluginet tar emot inskick (hook), kopplar till förening och användare och sparar.
- one.coms cache måste uteslutas för portalens sidor. Testa det.
- Kod i git. LocalWP för utveckling, därefter test, därefter manuell uppladdning via SFTP (användaren gör det).

## 5. Inte med i första versionen (medvetet bortskalat)
Utkast, fin tidslinje (räcker med enkel lista), notisinställningar per admin, ångra arkivering, filtrering på arkiv, kodbekräftelse vid byte av bankgiro (räcker med varningsmejl), person i flera föreningar, automatisk bidragsberäkning, eget gränssnitt för typer i styrelsepanelen.

## 6. Öppna frågor till användaren
1. Etikett för Väntar på review: ett sammanskrivet ord, eller något kortare?
2. Vilka tak och procentsatser gäller slutgiltigt, och ska fonderna vara kvar? (Inte brådskande.)
3. Hur ska ansökningsfrist och regeln om redovisning före 31 december visas? (Osäker.)
4. Vem i styrelsen är ansvarig mottagare av mejl, och vilken avsändaradress ska användas?
5. Länk till Pingst ung nationellt för vad som krävs för att bilda en förening.
6. Del 2: styrelsens vy, rättigheter för ansvariga mot övriga styrelsen, hur utbetalning hanteras och vad som ska exporteras.

## 7. Förberedelser innan bygget (användarens uppgifter)
1. Egen backup: ladda ner hela webbplatsmappen med SFTP och exportera databasen i phpMyAdmin (SQL). Spara på två ställen.
2. Installera LocalWP och importera backupen.
3. Begär SFTP-lösenord via Send-knappen i one.coms kontrollpanel (mejl går till kontomejlen, kontrollera adressen).
4. Kontrollera Divi-version (Divi 4 uppgavs) och PHP-version.

## 8. Förslag på första sessionen
1. Plan-läge. Läs projektmappen och beskriv hur sajten är uppbyggd (tema, plugin, Divi, Forminator, PHP-version).
2. Ställ frågorna i avsnitt 6, en grupp i taget.
3. Föreslå mappstruktur för `pus-portal` och ett första litet steg att bygga och testa: plugin-skelett, tabeller och inloggning med kod.
4. Därefter kopiera designen från live-sajten till pluginets CSS med skärmdumpsjämförelse i Browser-panelen.
