# Koppling till NGO|PRO – förstudie

Status: undersökt december 2026, inget byggt. Källor längst ner.

## Vad NGO|PRO är
- Webbaserat CRM för ideella organisationer, utvecklat av Bonigi AB (Jönköping). Kundtjänst: kundtjanst@bonigi.se, 036-333 60 33.
- Varje kund har en egen instans (t.ex. `neuro.ngopro.com`).
- Stöder organisationer med riks-, distrikts- och lokalnivå. Systemadministratören styr "vilka behörigheter era lokaladministratörer har på olika nivåer".
- Kunder som nämns: Neuroförbundet, War Child, Missing People, Svenska Afghanistankommittén, Ge Effektivt. Pingst/Pingst ung står inte med bland kunderna (sidan anger 6 kunder bland samfund/församlingar utan namn).

## Det vi inte hittar offentligt
- Inget öppet API, ingen API-dokumentation, inga webhooks.
- Ingen inloggning för andra system (SSO, OAuth/OpenID, SAML).
- Inget pris (bara "boka demo").

## Vad det betyder för önskemålet
Önskemålet är att varje församling loggar in i portalen med NGO|PRO och där ser och redigerar sina medlemmar.
Det kräver två saker som inte finns offentligt i dag:
1. **Inloggning/verifiering via NGO|PRO** (SSO), avgränsad till församlingens egen nivå.
2. **API med läs- och skrivrätt** till medlemmar, avgränsat per lokalförening.

Finns det hos Bonigi (som kundanpassning) går det att bygga. Annars är realistiska steg:
- **Steg 1 (kan byggas nu):** styrelsen importerar en Excel/CSV-export från NGO|PRO till portalen (föreningar och kontaktpersoner), eller jämför listor. Ingen inloggning mot NGO|PRO.
- **Steg 2:** om Bonigi har ett API: portalen hämtar föreningens uppgifter automatiskt (bara läsning).
- **Steg 3:** redigering av medlemmar från portalen, om API:t tillåter skrivning och Pingst ung godkänner det.

GDPR: portalen blir personuppgiftsbiträde för medlemsdata. Det kräver ett personuppgiftsbiträdesavtal med den som är personuppgiftsansvarig (troligen Pingst ung nationellt eller respektive församling).

## Frågor till Bonigi
1. Finns ett API (REST eller liknande)? Dokumentation, testmiljö?
2. Kan åtkomst avgränsas per lokalförening/församling?
3. Läsning och skrivning av medlemmar via API?
4. Kan andra system logga in användare via NGO|PRO (SSO, OpenID Connect)?
5. Webhooks vid ändringar?
6. Kostnad för API/integration?

## Frågor till Pingst ung nationellt
1. Använder ni NGO|PRO för medlemsregistret, och har församlingarna egna lokaladmins där?
2. Får Pingst Ung Stockholm koppla en portal mot registret? Vem är personuppgiftsansvarig?
3. Hur verifieras församlingar och deras kontaktpersoner i dag?
4. Räcker en export (Excel/CSV) som första steg?

## Källor
- https://ngopro.com/ (Bonigi AB)
- https://ngopro.com/crm-medlemskap/ (organisationsnivåer, behörigheter för lokaladministratörer, SIE-export, Power BI)
- https://ngopro.com/vara-kunder/ (kunder)
- https://neuro.se/media/11448/ngo-pro-manual-ver-2-20200109.pdf (manual hos en kund)
