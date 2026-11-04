# laravel-api-foundation: Coding Guidelines

Open-Source-Paket (MIT, github.com/staegi) für JSON-APIs in Laravel: Problem
Details nach RFC 9457, Paginierung, Accept-Language und geschützte API-Doku. Es
läuft in ganz unterschiedlichen Projekten: deshalb nichts Projektspezifisches
im Code, sondern alles über die Konfiguration oder eigene `ProblemType`-Enums
der Anwendung.

## Paketregeln

- Unterstützt PHP ab 8.3 und die Laravel-Versionen mit Sicherheitsupdates, derzeit
  12 und 13 (Composer sperrt 10 und 11 wegen offener Lücken). Endet die
  Unterstützung einer Version, fliegt sie mit einer neuen Hauptversion raus.
  Kein Sprachmittel und keine Laravel-API, die eine dieser Versionen nicht
  kennt. Die Pipeline prüft jede.
- So wenige Abhängigkeiten wie möglich: nur Laravel-Bordmittel.
- Klassen lesen keine Config selbst; der `ApiFoundationServiceProvider` liest sie
  einmal, prüft sie und reicht Werte per Konstruktor herein.
- Öffentliche API (Klassen, Config-Schlüssel) folgt Semantic Versioning: Bruch
  nur mit neuer Hauptversion und Eintrag im README.
- README und Code auf Englisch; das README ist die Doku für Fremde.

## Prüfen

```sh
vendor/bin/pint --test
vendor/bin/phpstan analyse
composer audit
vendor/bin/pest --coverage --min=80
```

Tests: `tests/TestCase.php` registriert `ProblemRenderers` wie eine Anwendung in
`bootstrap/app.php`; jede Fehlerart läuft gegen eine Test-Route. Symfonys
Test-Request schickt ohne Angabe `Accept-Language: en-us`, deshalb setzen die
Sprach-Tests den Header immer selbst.
