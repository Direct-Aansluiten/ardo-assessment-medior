# Ardo-assessment: medior Laravel/Flutter-developer

Welkom! Deze repository is het startpunt voor het assessment. Het is een
fictieve, vereenvoudigde versie van de Ardo-app rond slimme apparaten en
energiedata, opgezet zoals onze echte codebases:

- `backend/`: een Laravel-API (Laravel 13, PHP 8.5, Postgres, Sanctum).
- `app/`: een Flutter-app (iOS, Android en web) die die API gebruikt.
- `docs/api.md`: de documentatie van de API. Lees die goed.

Alle namen, apparaten en meetwaarden zijn verzonnen.

## Vooraf, thuis

De opdrachten staan verderop in deze README, zodat je weet wat je te wachten
staat. Je maakt ze op de dag zelf, niet vooraf. Thuis hoef je alleen te zorgen
dat alles draait, zodat je op de dag meteen kunt beginnen:

1. Fork deze repository naar je eigen GitHub-account en clone je fork.
2. Volg de stappen onder [Opstarten](#opstarten) tot je kunt inloggen in de app.
3. Kijk gerust rond in de code: zo werken wij.
4. Neem je laptop mee, met alles draaiend en Docker al gestart.

Lukt de setup niet? Laat het ons vóór de dag weten, dan helpen we je.

## Opstarten

Je hebt alleen **Git** en **Docker** nodig (Docker Desktop, of Docker Engine
met Compose). Op Windows werk je in **WSL2**: clone de repo dan in je
WSL-home (bijvoorbeeld `~/code`), niet onder `/mnt/c`, anders is alles traag.

```bash
cd backend
cp .env.example .env
```

Installeer de PHP-packages met Composer in een container:

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/app" -w /app composer:2 install --ignore-platform-reqs
```

Start alles:

```bash
./vendor/bin/sail up -d
```

De eerste keer bouwt dit twee images (de Flutter-image haalt de hele Flutter
SDK op), dus reken op een kwartier of meer. Daarna start het in seconden. Bij
elke start worden de migraties en de demodata bijgewerkt; dat duurt na het
starten van de containers nog even. Volgen kan met `./vendor/bin/sail logs -f`.

Open daarna **http://localhost:8180** en log in met een van de demo-accounts.

Tip: maak een alias, dan wordt `./vendor/bin/sail` gewoon `sail`:

```bash
alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'
```

### Wat draait waar

| Wat | Adres |
| --- | --- |
| Flutter-app (web) | http://localhost:8180 |
| API | http://localhost:8100/api |
| Postgres (voor een databaseclient) | `localhost:54320`, database `laravel`, gebruiker `sail`, wachtwoord `password` |

Is een poort bij jou al bezet? Pas `APP_PORT`, `FLUTTER_PORT` of
`FORWARD_DB_PORT` aan in `backend/.env` en start opnieuw met
`./vendor/bin/sail up -d`.

### Demo-accounts

| E-mailadres | Wachtwoord | Apparaten |
| --- | --- | --- |
| `sanne@example.com` | `password` | Thuisbatterij, Laadpaal, Warmtepomp |
| `tom@example.com` | `password` | Thuisbatterij |

De demodata loopt altijd door tot het huidige uur, ook als je de containers
dagen later weer start.

## De app ontwikkelen

### In de container (standaard)

De `flutter`-container draait `flutter run -d web-server` op je eigen `app/`-map,
dus je wijzigingen staan meteen in de container. Om ze in de browser te zien:

```bash
docker attach ardo-assessment-flutter-1
```

Druk dan op `r` voor een hot reload: de open pagina werkt zich bij zonder
te verversen. `R` doet een hot restart, die de state van de app wist.
Loskoppelen zonder de container te stoppen doe je met `Ctrl-P` gevolgd door
`Ctrl-Q` (niet `Ctrl-C`, dat stopt `flutter run`).

Een nieuw package toegevoegd aan `pubspec.yaml`? Herstart de container:
`./vendor/bin/sail restart flutter`.

### Native (mag ook)

Heb je Flutter 3.44.6 lokaal, dan kun je de app ook zelf draaien. De
backend-containers moeten dan wel draaien.

```bash
cd app
flutter run -d chrome
```

Op de Android-emulator is je eigen machine `10.0.2.2` in plaats van
`localhost`:

```bash
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8100/api
```

## Tests en checks

Dezelfde checks draaien op elke pull request. Draai ze vóór je pusht.

Backend (vanuit `backend/`):

```bash
./vendor/bin/sail pint --test
```

```bash
./vendor/bin/sail php vendor/bin/phpstan analyse --memory-limit=1G
```

```bash
./vendor/bin/sail test
```

App (vanuit `app/`, met lokale Flutter):

```bash
dart format --set-exit-if-changed lib test && dart analyze --fatal-infos && flutter test
```

Zonder lokale Flutter kan het in de container:

```bash
docker exec -it ardo-assessment-flutter-1 sh -c "dart format --set-exit-if-changed lib test && dart analyze --fatal-infos && flutter test"
```

## Hoe de code in elkaar zit

Wij lezen code liever dan dat we uitleg schrijven, dus de voorbeelden in de
repo zijn leidend. In het kort:

**Flutter (`app/lib/`)**

- Mappen: `api/`, `models/`, `services/`, `screens/`, `widgets/`, `router/`,
  `utils/`, `theme/`.
- `ApiClient` (op het `http`-package) praat met de API en zet foutcodes om in
  een `ApiException`. Services krijgen de client via hun constructor, zoals
  `DeviceService(this._api)`.
- Modellen met een handgeschreven `fromJson`. State met `setState`, routing met
  `go_router`. Geen state-management-package en geen codegeneratie.
- Dartdoc op publieke methodes.
- Tests in `app/test/`: een servicetest met een nep-`http`-client en
  widgettests voor laden, fout en leeg van "Mijn apparaten".

**Laravel (`backend/`)**

- Routes onder `/api/v1` in `routes/api/`, één invokable controller per
  endpoint, validatie in een FormRequest, de logica in een Action onder
  `app/Actions/Api/`, en een Resource voor de vorm van de response.
- Toegang tot een apparaat via `DevicePolicy`; andermans apparaat is een 404.
- Pest-tests in `backend/tests/Feature/`, Pint voor de opmaak, Larastan voor
  statische analyse.

**Algemeen**

- Code, commits en API in het Engels; de app zelf is Nederlands.
- Commits volgens [Conventional Commits](https://www.conventionalcommits.org/),
  bijvoorbeeld `feat(app): show device details`.

## De dag zelf

Reken op ruim vier uur, met een pauze. Het verloop:

1. **Welkom.** We checken samen dat alles draait.
2. **[Opdracht 1](#opdracht-1-verbruik-per-uur)**, zelfstandig, 2 uur. We
   zijn in de buurt voor vragen.
3. **Pauze.** Wij lezen je code.
4. **Walkthrough.** Je laat zien wat je hebt gebouwd en waarom zo.
5. **[Opdracht 2](#opdracht-2-apparaat-hernoemen)**, samen, ongeveer 75
   minuten. Jij typt, een van ons pairt mee.
6. **Afsluiting.** Terugblik en ruimte voor jouw vragen.

Een paar spelregels:

- **Het hoeft niet af.** We kijken naar hoe je werkt en denkt, niet naar de
  finish.
- **Vragen mag altijd.** Is iets onduidelijk, vraag het of maak een keuze en
  zeg waarom.
- **AI-tools mogen**, bij beide opdrachten. Vermeld in je pull request waarvoor
  je ze hebt gebruikt. Je moet wel elke regel kunnen uitleggen.

## Opdracht 1: verbruik per uur

Je bouwt in de Flutter-app een detailscherm dat per apparaat het verbruik per
uur laat zien. Je hebt 2 uur; de stoptijd spreken we bij het begin af. Het
hoeft niet af: we kijken naar hoe je werkt, niet naar hoe ver je komt.

### Wat je bouwt

> Als gebruiker wil ik per apparaat zien hoeveel energie het per uur heeft
> verbruikt, zodat ik begrijp wanneer mijn apparaat het meest verbruikt.

- Tik je in **Mijn apparaten** op een apparaat, dan open je een detailscherm.
- Het detailscherm toont de naam en het type van het apparaat, het verbruik
  per uur voor één dag en het totaal van die dag.
- Je kunt naar de vorige en de volgende dag, maar niet verder dan vandaag.
- Laden, fouten en dagen zonder data handel je netjes af.
- Je schrijft een paar zinvolle tests.

Lijst, tabel of grafiek: dat kies je zelf. Gebruik **Mijn apparaten** als
voorbeeld voor de opzet van model, service, scherm en tests: `Device`,
`DeviceService`, `DevicesScreen` en hun tests in `app/test/`. Aansluiten op de
bestaande code vinden we belangrijker dan je eigen favoriete aanpak.

### De data

Het endpoint bestaat al:
`GET /api/v1/devices/{id}/readings?date=YYYY-MM-DD`. Lees de beschrijving in
[`docs/api.md`](docs/api.md) goed voordat je begint. Je hoeft de backend niet
aan te passen.

Er is geen endpoint dat één apparaat ophaalt. Naam en type staan in
`GET /api/v1/devices`, de lijst die **Mijn apparaten** al laadt.

Log in met `sanne@example.com`: dat account heeft drie apparaten (zie
[Demo-accounts](#demo-accounts)).

### Zelf over nadenken

Een paar situaties staan bewust niet uitgewerkt. Kom je ze tegen, maak dan een
keuze en vertel ons straks waarom.

- Hoe laat je een uur zien waarin het apparaat offline was?
- Wat toon je als dagtotaal als er uren ontbreken?
- Vandaag is nog niet voorbij. Hoe laat je dat zien?
- Wat ziet de gebruiker als het ophalen misgaat?

### Tijd over?

Kies zelf wat je leuk vindt:

- Wat gebeurt er op 25 oktober 2026, toen de klok een uur terugging? Er staat
  demodata voor die dag klaar. Om er snel te komen mag je de datum tijdelijk
  vastzetten.
- Maak een grafiek als je met een lijst bent begonnen, of andersom.
- Bedenk zelf één verbetering die je nuttig vindt. Een voorstel voor de API
  mag ook; zet het dan in je pull request.

### Aan het eind van de timebox

1. Commit je werk volgens Conventional Commits en push je branch naar je fork.
2. Open een pull request naar deze repository. Het PR-sjabloon vraagt kort:
   - welke keuzes en aannames je hebt gemaakt, en waarom;
   - wat nog niet af is en wat je als volgende zou doen;
   - waarvoor je AI hebt gebruikt.

De checks op je pull request draaien zodra wij ze hebben vrijgegeven. Lukt de
pull request niet op tijd? Geen probleem, dan kijken we samen op je laptop.

## Opdracht 2: apparaat hernoemen

Samen met ons bouw je een nieuwe feature, van endpoint in Laravel tot scherm
in de app: een apparaat een eigen naam geven. Jij typt, wij denken mee. We
hebben ongeveer 75 minuten en het hoeft niet af.

### De user story

> Als gebruiker wil ik mijn apparaat een eigen naam geven, zodat ik mijn
> apparaten makkelijk uit elkaar houd.

Acceptatiecriteria:

- Op het detailscherm kan ik de naam van een apparaat wijzigen.
- Een naam is verplicht en maximaal 40 tekens; spaties aan begin en eind
  tellen niet mee.
- Na opslaan zie ik de nieuwe naam op het detailscherm én in **Mijn
  apparaten**.
- Mislukt opslaan, dan zie ik waarom en blijft mijn invoer staan.

Er bestaat nog geen endpoint om een apparaat te wijzigen en nog geen scherm om
de naam te bewerken; je bouwt allebei. Je begint vanuit je detailscherm uit
opdracht 1. Is dat er nog niet, dan bespreken we waar je wel begint.

### Hoe we werken

- Jij typt en denkt hardop; wij zijn je pair. Waar je begint, backend of app,
  kies je zelf.
- Is iets in de story onduidelijk? Vraag het ons, net als bij een story in je
  eigen team.
- AI-tools mag je gebruiken. Laat ons zien hoe je de output controleert.
- Werk op een nieuwe branch in je fork en commit volgens Conventional Commits.
- Loop je vast, dan helpen we je verder. Ook dat hoort bij samenwerken.

## Problemen?

- **Poort bezet:** zie [Wat draait waar](#wat-draait-waar).
- **Inloggen lukt niet / geen apparaten:** kijk of het voorbereiden klaar is
  met `./vendor/bin/sail logs scheduler`.
- **Alles opnieuw, met een schone database:**
  `./vendor/bin/sail down -v` en daarna `./vendor/bin/sail up -d`.
- **De app ziet de API niet:** draaien de containers (`./vendor/bin/sail ps`)?
  Draai je de app native op een emulator, gebruik dan `10.0.2.2`.
