# Ein Static-Site-Generator ohne Umweg

PageBuilder liest Markdown-Dateien aus `pages/`, setzt den gerenderten Inhalt in ein HTML-Template ein und schreibt fertige Seiten nach `html/` sowie eine aktuelle `sitemap.xml`. Für den gesamten Build genügt ein Aufruf auf der PHP-Kommandozeile; eine Datenbank, ein Node-Buildsystem oder ein JavaScript-Bundler wird nicht gebraucht. Im Betrieb reicht jeder statische Webserver mit URL-Umschreibung – für Apache 2.4 liegt eine passende `.htaccess` bei –, und lokal zeigt `php -S 127.0.0.1:8000 router.php` die gebaute Website sofort mit sauberen Adressen an.

Diese Website wird mit PageBuilder selbst erzeugt. Sie dient zugleich als Live-Demo und als technische Referenz für den aktuellen Codebestand.

## Was PageBuilder mitbringt

- **Überschaubarer PHP-Kern:** PHP `^8.4` mit `ext-mbstring` und `league/commonmark` `^2.10`, statisch geprüft mit PHPStan 2
- **Sauberes CommonMark:** Tabellen im fokussierbaren Scrollrahmen, Überschriften-Sprungmarken ohne JavaScript sowie automatische oder frei platzierte Inhaltsverzeichnisse
- **Responsive Abbildungen:** Eigene Blöcke `@bild` und `@trenner` erzeugen vollständige `<figure>`- und `srcset`-Auszeichnung aus zentral gepflegten Bildvarianten
- **Flexible Struktur:** Konfigurierbare Seitentitel, Menüreihenfolge, Beschriftungen und ausgeblendete Unterseiten – wahlweise für eine einzelne Site oder mehrere Websites über denselben Core (`--site`)
- **Token-basierte CSS-Themes:** Helles und dunkles Farbschema über `prefers-color-scheme`, lokale Schriften und reduzierte Bewegung ohne Client-Skripte
- **Stabile Änderungszeiten:** Unverändertes HTML behält beim Neubau seinen bisherigen Zeitstempel, sodass `<lastmod>` in der automatisch erzeugten `sitemap.xml` nur echte Seitenänderungen widerspiegelt

## Dokumentation

- [Funktionen und Grenzen](/funktionen) – vollständiger Überblick über Architektur, Sicherheitsprüfungen und bewusst ausgelassene Funktionen
- [Syntax](/syntax) – Markdown-Umfang, Überschriftenhierarchie, Tabellen, Abbildungen und Inhaltsverzeichnisse
- [Konfiguration](/konfiguration) – Einstellungen in `builder/SiteConfig.php`, Bildvarianten, Navigation und Themes
- [Installation](/installation) – Voraussetzungen, Build, lokale Vorschau mit `router.php`, Multi-Site-Betrieb und Webserver-Auslieferung

## Beispielseiten im Seitenfuß

[AGB](/agb) demonstriert eine aus dem Hauptmenü ausgeblendete Fußzeilenseite mit Platzhaltertext, und [Kontakt](/imprint) führt zu den GitHub Issues des Projekts. Eigene Websites ersetzen diese Seiten durch passende Angaben oder entfernen sie samt Verweis im Template.
