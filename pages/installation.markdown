# Installation

PageBuilder läuft als reines Kommandozeilenprogramm in PHP und erzeugt aus Markdown-Quellen fertige HTML-Dateien samt `sitemap.xml`. Auf dem Zielsystem genügt anschließend ein statischer Webserver ohne PHP-Laufzeit; für Tests auf dem eigenen Rechner bringt das Projekt einen passenden Entwicklungs-Router mit.

## Voraussetzungen

- PHP `8.4` bis kleiner `9.0` gemäß Composer-Anforderung `^8.4`
- PHP-Erweiterung `mbstring` (`ext-mbstring`)
- Composer zur Installation der in `builder/composer.lock` festgelegten Pakete (`league/commonmark` `^2.10`, für die Entwicklung zusätzlich `phpstan/phpstan` `^2.1`)

Der Generator nimmt Anfragen nur auf der PHP-Kommandozeile (`cli`) entgegen; ein Aufruf über eine Webserver-SAPI bricht sofort mit Status `404` ab.

## Abhängigkeiten installieren und prüfen

Alle Befehle werden aus dem Wurzelverzeichnis des Projekts ausgeführt. Für den reinen Seitenbau reicht die Produktionsinstallation ohne Entwicklungswerkzeuge:

```sh
composer install --working-dir=builder --no-dev --optimize-autoloader
```

Wer am PHP-Code arbeitet oder Änderungen vorab statisch prüfen möchte, installiert die Entwicklungsabhängigkeiten mit und startet PHPStan 2 (Level 5):

```sh
composer --working-dir=builder install
builder/vendor/bin/phpstan analyse -c builder/phpstan.neon.dist
```

## Site bauen

```sh
php builder/index.php
```

Der Aufruf liest alle sichtbaren `.markdown`-Dateien direkt aus `SourcePath`, setzt den gerenderten Inhalt in `static/html/index.html` ein und schreibt die fertigen Seiten nach `BuildPagePath` (in der Demo `html/`). Unterverzeichnisse werden nicht rekursiv durchlaufen. Bei Konfigurations-, Pfad- oder Schreibfehlern beendet sich das Programm mit einem Exitcode ungleich null und einer pfadbereinigten Fehlermeldung auf `STDERR`.

Vor dem Schreiben sichert der Builder die Prüfsummen und Änderungszeiten bereits vorhandener `.html`-Dateien in `BuildPagePath`, leert das Ausgabeverzeichnis danach vollständig und legt es neu an. Seiten, deren erzeugtes HTML sich gegenüber dem vorherigen Lauf nicht verändert hat, erhalten anschließend ihren alten Zeitstempel zurück; gelöschte Quellseiten hinterlassen keine verwaisten `.html`-Reste. **Eigene Dateien oder manuelle Änderungen gehören trotzdem niemals nach `html/`**, weil das Verzeichnis bei jedem Lauf abgeräumt wird. Inhalte werden in `pages/` gepflegt, Layout und Gestaltung in `static/`.

## Lokale Vorschau mit `router.php`

Um saubere Seitenadressen ohne `.html` und die öffentlichen Asset-Pfade lokal ohne Apache zu testen, startet man im Projektverzeichnis den eingebauten PHP-Entwicklungsserver mit dem mitgelieferten Router:

```sh
php -S 127.0.0.1:8000 router.php
```

`router.php` bildet die Weiterleitungen der `.htaccess` lokal nach: `/` liefert `html/index.html`, ein Aufruf wie `/funktionen` liest `html/funktionen.html`, und Anfragen unter `/css/`, `/img/`, `/fonts/` sowie `/themes/` werden aus `static/` beantwortet. Navigation und Stylesheet-Verweise im gebauten HTML zeigen allerdings auf die in `SiteUrl` eingetragene Adresse, weil PageBuilder daraus absolute `https://`-Adressen erzeugt. Die lokale Vorschau eignet sich daher vor allem zur Kontrolle von Inhalt und Seitenaufbau. Der eingebaute PHP-Server ist ausschließlich für diese lokale Kontrolle auf `127.0.0.1` gedacht, nicht für den öffentlichen Betrieb im Netz.

## Automatische Sitemap

Derselbe Lauf von `php builder/index.php` schreibt neben den HTML-Dateien atomar die Datei `sitemap.xml` in die Wurzel der gebauten Website. Darin stehen auch Seiten, die über `NavHidden` aus der Hauptnavigation ausgeblendet sind. Für `<lastmod>` übernimmt PageBuilder den W3C-/ISO-8601-Zeitstempel mit Uhrzeit aus der jeweils gebauten `.html`-Datei, sodass unveränderte Seiten ihren bisherigen Änderungszeitpunkt über Folgeläufe hinweg behalten.

Vor der Veröffentlichung empfiehlt sich eine Kontrolle im Browser: interne und externe Verweise, bereitgestellte Bildvarianten, Tastaturfokus und Darstellung auf schmalen Viewports prüft der Generator nicht automatisch.

## Eigene Site einrichten

1. Die Einstellungsfelder in `SiteConfig::load()` innerhalb von `builder/SiteConfig.php` an das eigene Projekt anpassen und die Klasse samt Methoden beibehalten (siehe [Konfiguration](/konfiguration)).
2. Eigene Markdown-Seiten mit `# Seitentitel` in der ersten Zeile und `##`-Abschnitten darunter direkt in `pages/` anlegen (siehe [Syntax](/syntax)).
3. Das Seitengerüst in `static/html/index.html` sowie Farben, Schriften und Abstände im Theme unter `static/themes/<name>/` anpassen.
4. Benötigte Auflösungsstufen für `@bild`- und `@trenner`-Blöcke vorab als Bilddateien erzeugen und unter `static/img/` ablegen.
5. Mit `php builder/index.php` bauen und das Ergebnis lokal über `router.php` im Browser sowie per Tastatur prüfen.

## Einen Core für mehrere Websites verwenden

PageBuilder und sein `builder/vendor/`-Verzeichnis müssen lokal nur einmal im Core-Repository gepflegt werden. Weitere Websites führen lediglich ihre eigene `builder/SiteConfig.php` (als reguläre Datei, nicht als Symlink), ihre Markdown-Seiten unter `pages/` sowie ihre Templates und Assets unter `static/` – ohne eigene Kopie von `builder/src/`. Gebaut wird eine solche Website über `--site`:

```sh
php builder/index.php --site /pfad/zur/website
```

Relative Angaben hinter `--site` löst der Einstiegspunkt vom aktuellen Aufrufverzeichnis aus auf, bevor er in das `builder/`-Verzeichnis der Ziel-Website wechselt. `html/` und `sitemap.xml` entstehen ausschließlich in der gewählten Website; die Demo im Core-Repository bleibt unberührt.

## Statisch ausliefern

Im öffentlichen Webspace werden nur die gebauten Seiten aus `html/`, die referenzierten Dateien aus `static/css/`, `static/fonts/`, `static/themes/` und `static/img/` sowie `sitemap.xml`, `robots.txt` und die verwendeten Favicons benötigt.

Wird auf dem Zielsystem der zusammengeführte Projektbaum gebaut (`composer install --working-dir=builder --no-dev --optimize-autoloader` gefolgt von `php builder/index.php`), müssen `builder/`, `pages/`, `deploy/` und versteckte Dateien zwingend gegen HTTP-Zugriffe gesperrt bleiben. Notfallkorrekturen direkt auf einem Server sollten vor dem nächsten Deployment in das jeweilige Git-Repository übernommen werden, damit der nächste Lauf sie nicht überschreibt.

Die mitgelieferte `.htaccess` richtet das URL-Routing und die Verzeichnissperren für Apache 2.4 im Domain-Wurzelverzeichnis mit `html/index.html` als Startseite ein. Auf Nginx, anderen Webservern oder in Unterverzeichnissen müssen entsprechende Regeln in der jeweiligen Serverkonfiguration hinterlegt und vor dem Freischalten getestet werden.
