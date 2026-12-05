# Funktionen und Grenzen

PageBuilder ist ein dateibasierter Static-Site-Generator in PHP für überschaubare Websites mit selbst gepflegten Inhalten. Diese Seite beschreibt ausschließlich Fähigkeiten, Prüfungen und Grenzen, die im aktuellen Quellcode tatsächlich vorhanden sind. Die benötigten Befehle stehen unter [Installation](/installation), alle Einstellungsoptionen unter [Konfiguration](/konfiguration).

[TOC]

## Seiten aus Markdown bauen

Der Builder verarbeitet sichtbare Dateien mit der Endung `.markdown`, die direkt in `SourcePath` liegen, und schreibt zu jeder Quelle eine gleichnamige `.html`-Datei nach `BuildPagePath`. Unterverzeichnisse, versteckte Dateien mit führendem Punkt und andere Dateitypen werden ignoriert; einen verschachtelten Seitenbaum legt der Generator bewusst nicht an. Für die Umsetzung von Markdown in HTML kommt `league/commonmark` (`^2.10`) mit den CommonMark-Grundelementen sowie Erweiterungen für Tabellen, Überschriften-Sprungmarken, Inhaltsverzeichnisse und Abbildungen zum Einsatz. Gegen tief verschachtelte oder ungewöhnlich aufgebaute Eingaben begrenzt die Parser-Umgebung die Verschachtelungstiefe (`max_nesting_level = 32`) und die Anzahl der Begrenzungszeichen pro Zeile (`max_delimiters_per_line = 1000`).

Das äußere HTML-Gerüst lädt PageBuilder aus `StaticPath/html/index.html`. Vor jedem Build merkt sich der Generator die SHA-256-Prüfsummen und Änderungszeitpunkte bereits vorhandener `.html`-Dateien in `BuildPagePath`, leert das Ausgabeverzeichnis anschließend und legt es frisch an. Dadurch verschwinden verwaiste HTML-Dateien gelöschter Quellseiten zuverlässig. Sobald eine Seite neu gerendert und geschrieben ist, vergleicht der Builder ihren Inhalt mit dem gemerkten Stand: Hat sich das fertige HTML gegenüber dem letzten Lauf nicht verändert, erhält die Datei ihren bisherigen Änderungszeitstempel zurück. Weil `BuildPagePath` bei jedem Durchlauf neu aufgebaut wird, gehören eigene Dateien, Quellen oder manuelle Nachbearbeitungen niemals nach `html/`.

Alle Verzeichnisse – `--site`, `SourcePath`, `StaticPath`, `ThemePath`, `BuildPagePath` sowie der Zielpfad für `sitemap.xml` – werden vor dem ersten Schreibzugriff kanonisch aufgelöst und gegen Symlinks sowie Ausbrüche aus der Website-Wurzel geprüft. `BuildPagePath` darf weder versteckte Pfadsegmente enthalten noch sich mit `static/`, `pages/`, `SourcePath`, `builder/`, `sitemap.xml` oder dem Core-Verzeichnis überschneiden. Schlägt eine Prüfung oder ein Schreibschritt fehl, bricht der Lauf mit einem Exitcode ungleich null und einer allgemein gehaltenen Fehlermeldung ohne interne Dateisystempfade oder Stacktraces auf `STDERR` ab.

## Titel und Navigation

Den Seitentitel bestimmt PageBuilder in drei Stufen:

1. Ein ausdrücklicher Eintrag für den Seiten-Slug in `PageTitles`.
2. Eine gültige CommonMark-ATX-Überschrift (`#` bis `######`) in der ersten nichtleeren Zeile der Markdown-Datei.
3. Der aufbereitete Dateiname, bei dem Bindestriche und Unterstriche zu Leerzeichen werden und der erste Buchstabe großgeschrieben wird.

Stammt der Titel aus der ersten Überschrift der Datei, entfernt der Builder diese Zeile aus dem Markdown-Text, damit unter dem `<h1>` des Templates keine doppelte Hauptüberschrift steht. Bei einem Eintrag in `PageTitles` bleibt der Quelltext dagegen vollständig erhalten. Da das mitgelieferte Template <code>{<span>SITETITLE</span>}</code> im Dokumenttitel und als `<h1>` ausgibt, beginnen die Hauptabschnitte im Markdown-Text durchgängig mit `##`.

Aus den gefundenen Quelldateien baut der Generator außerdem die Hauptnavigation auf. `NavOrder` gibt die gewünschte Reihenfolge vor; alle dort nicht aufgeführten Seiten schließen sich natürlich-alphabetisch an. `NavLabels` überschreibt die automatisch aus dem Dateinamen abgeleitete Beschriftung, und der Menüpunkt der jeweils geöffneten Seite trägt `aria-current="page"`.

Über `NavHidden` lassen sich einzelne Slugs oder Muster mit `*` aus dem Hauptmenü ausblenden, sofern dieselbe Seite nicht zugleich ausdrücklich in `NavOrder` steht. Die Slugs `agb`, `impressum` und `imprint` lässt die Hauptnavigation generell aus; im Demo-Template sind AGB und Kontakt stattdessen im Seitenfuß verlinkt. Das Ausblenden steuert lediglich das Menü: Verborgene Seiten werden regulär als HTML gebaut und in `sitemap.xml` eingetragen.

Die Startseiten-Slugs `index`, `home` und `startseite` verweisen in Menü und Sitemap auf `/`; pro Website sollte nur eine dieser Varianten genutzt werden. Alle übrigen Seiten erhalten saubere Pfade ohne `.html`. Auf einem öffentlichen Webserver übernimmt dessen Routing die Zuordnung – für Apache 2.4 liegt eine passende `.htaccess` bei, während lokal `php -S 127.0.0.1:8000 router.php` dieselben Adressen ohne eigenen Webserver bedient.

## Tabellen und Sprungmarken

Markdown-Tabellen bettet der Renderer in einen mit der Tastatur erreichbaren Scrollrahmen (`<div class="tabelle" tabindex="0">`) ein, verzichtet dabei aber bewusst auf `role="region"`, damit Datentabellen keine überflüssigen Dokument-Landmarken erzeugen. Breite Tabellen lassen sich so auf schmalen Bildschirmen horizontal verschieben, ohne das Seitenlayout aufzudrücken.

Überschriften der Ebenen `H2` bis `H4` erhalten über die CommonMark-Permalink-Erweiterung automatisch Sprungziele vor dem Überschriftentext. Der Builder versieht diese unsichtbaren Anker mit `aria-hidden="true"` und `tabindex="-1"`, damit sie beim Durchtabben mit der Tastatur keinen leeren Fokusstopp auslösen, als Ziel für Abschnittslinks und Inhaltsverzeichnisse aber ohne JavaScript funktionieren.

## Inhaltsverzeichnisse

Steht `[TOC]` als eigener Absatz im Quelltext, setzt PageBuilder an genau dieser Stelle ein Inhaltsverzeichnis ein – unabhängig davon, wie lang der Text ist. Erfasst werden alle `H2`- und `H3`-Überschriften als geordnete Liste innerhalb eines `<nav class="toc-box">`-Elements, dessen sichtbare Überschrift und `aria-label` aus `TocLabel` stammen.

Fehlt ein ausdrücklicher Platzhalter, fügt der Renderer bei längeren, gegliederten Artikeln selbst ein Verzeichnis ein, sobald nach einer eventuellen Titelentnahme sowohl `TocMinLength` (Mindestlänge in UTF-8-Bytes; in der Demo `4500`, als Renderer-Standard `6000`, zulässig `0` bis `10000000`) als auch `TocMinSections` (Mindestzahl an `H2`- und `H3`-Überschriften; Standard `4`, zulässig `1` bis `1000`) erreicht sind. Das automatische Verzeichnis landet hinter dem ersten normalen Textabsatz – folgt unmittelbar darauf ein `@`-Abbildungsblock, rückt es hinter das Einstiegsbild. Weil die Vorprüfung vorab im Rohtext nach der Zeichenkette `[TOC]` sucht, unterdrückt schon deren Vorkommen in Inline-Code oder einem Codebeispiel die Automatik; auf solchen Seiten lässt sich `[TOC]` bei Bedarf gezielt als eigener Absatz setzen. Beispiele zeigt die Seite [Syntax](/syntax).

## Abbildungen und responsive Bildreferenzen

Mit `@bild` und `@trenner` bringt PageBuilder eine eigene Blocksyntax für Abbildungen mit. Aus Schlüsselwort, Grundname, Alternativtext und optionaler Bildunterschrift entsteht ein `<figure>`-Element mit `<img>` samt `src`, `srcset`, `sizes`, `loading`, `width`, `height` und `alt`; eine `<figcaption>` wird nur ausgegeben, wenn die gewählte Blockart Bildunterschriften vorsieht und ein Text angegeben ist.

Bildpfad, Dateiendung, Auflösungsstufen, Standardvariante, Layoutmaße und CSS-Klassen stehen zentral im Konfigurationsfeld `Figure`, statt in jeder Markdown-Datei wiederholt zu werden. Die Demo definiert die Stufen `sml` (600 px), `mid` (900 px), `lrg` (1200 px, Standard für `src`) und `xl` (1536 px) im Format WebP mit `loading="lazy"`. Beim Start prüft `FigureSettings` alle Variantenkürzel, Schlüsselwörter sowie Bildmaße (1 bis 65535 Pixel). Über `Figure.kinds` lassen sich eigene Blockarten ergänzen; `captionSuffix` hängt bei Bedarf einen festen HTML-Zusatz – etwa einen Lizenzhinweis – an vorhandene Bildunterschriften an und darf daher nur aus vertrauenswürdiger Konfiguration stammen.

Bilddateien skaliert oder konvertiert PageBuilder nicht selbst, und er prüft beim Bauen auch nicht, ob jede referenzierte Auflösungsstufe auf der Platte liegt. Bleibt das Alternativtext-Feld leer, schreibt der Renderer `alt=""`, was für rein dekorative Grafiken passt, bei inhaltstragenden Bildern aber redaktionelle Sorgfalt verlangt.

## Templates und Themes

Im HTML-Template löst der Builder genau acht Platzhalter auf:

| Platzhalter | Inhalt |
|---|---|
| <code>{<span>NAV</span>}</code> | Generierte `<li>`-Einträge der Hauptnavigation |
| <code>{<span>SITETITLE</span>}</code> | Ermittelter Seitentitel (für `<title>` und `<h1>`, HTML-maskiert) |
| <code>{<span>TEXT</span>}</code> | Gerenderter Seiteninhalt aus Markdown |
| <code>{<span>SITENAME</span>}</code> | Anzeigename der Website aus `SiteConfig` |
| <code>{<span>SITEURL</span>}</code> | Absolute HTTPS-Basisadresse mit abschließendem Schrägstrich |
| <code>{<span>LANG</span>}</code> | Sprachkennzeichnung für das `lang`-Attribut |
| <code>{<span>SKIPLINK</span>}</code> | Sprunglink `<a href="#main-content" class="skip-link">` |
| <code>{<span>THEME_NAME</span>}</code> | Name des aktiven Themes |

Die Theme-Schnittstelle trägt die Version `1.0`. Weicht die in `tokens.css` deklarierte Hauptversion (`theme-api`) davon ab, gibt der Builder eine Warnung auf `STDERR` aus, ohne den Lauf abzubrechen. Das Referenz-Template bindet der Reihe nach `normalize.css`, `base.css` sowie `tokens.css` und `theme.css` des gewählten Themes ein. `base.css` arbeitet mit CSS Custom Properties und bringt Fallback-Werte mit, ersetzt jedoch keine fehlenden Stylesheet- oder Schriftdateien.

Das mitgelieferte Theme `default` kombiniert ein mehrspaltiges Grid-Layout mit lokal eingebundenen Webfonts (`Inter` und `Dynalight`), abgestimmten hellen und dunklen Farbpaletten über `prefers-color-scheme`, deutlichen `:focus-visible`-Ringen und gedämpfter Bewegung bei `prefers-reduced-motion: reduce`. Einen JavaScript-Umschalter für das Farbschema enthält es bewusst nicht.

## Barrierefreiheit und Vertrauensgrenze

Semantische Dokumentbereiche, das gesetzte `lang`-Attribut, der sichtbare Skip-Link bei Tastaturfokus, benannte Navigationsbereiche, `aria-current="page"`, aus der Tab-Reihenfolge genommene Überschriften-Permalinks, fokussierbare Tabellenrahmen und beschriftete Inhaltsverzeichnisse schaffen eine solide Ausgangsbasis für barrierearme Seiten. Ob eine konkrete Website die Kriterien von WCAG 2.2 AA erfüllt, hängt dennoch von ihren Texten, Alternativtexten, Kontrasten und eigenen Theme-Anpassungen ab und muss im Browser sowie mit Hilfstechniken gesondert geprüft werden.

Die erzeugten Seiten kommen vollständig ohne JavaScript aus. PageBuilder ist allerdings kein HTML-Sanitizer: Roh-HTML in Markdown-Dateien wird durchgereicht, und `SiteConfig.php` ist ausführbarer PHP-Code. Quellen, Templates und Konfiguration müssen daher aus eigener, vertrauenswürdiger Pflege stammen. Den PHP-Code selbst sichert im Entwicklungsbetrieb eine statische Analyse mit PHPStan 2 (`builder/phpstan.neon.dist`, Level 5) ab.

## HTML und Sitemap mit einem Aufruf

Ein Aufruf von `php builder/index.php` erzeugt im selben Durchgang alle HTML-Seiten und schreibt anschließend `sitemap.xml` über eine temporäre Datei atomar in das Wurzelverzeichnis der gebauten Website. Separate Skripte für die Sitemap sind nicht nötig.

Aufgenommen werden sämtliche Seiten aus `SourcePath` einschließlich solcher, die `NavHidden` im Menü verbirgt. Den Zeitstempel `<lastmod>` schreibt PageBuilder im vollständigen W3C-/ISO-8601-Format mit Uhrzeit und Zeitzone (`DATE_W3C`) und liest ihn aus der erzeugten `.html`-Datei statt aus der Markdown-Quelle. Weil unveränderte HTML-Dateien beim Neubau ihren bisherigen Zeitstempel behalten, ändert sich `<lastmod>` genau dann, wenn sich die ausgelieferte Seite tatsächlich verändert hat – auch nach Anpassungen an Template, Navigation oder Theme.

Inhalts-Hashes an CSS-Pfaden vergibt der Generator nicht, und er ersetzt auch keine abschließende Sicht- und Linkkontrolle vor der Veröffentlichung.

## Plugins: vorhandener Ansatz, aktuelle Einschränkung

In `SiteConfig` und im Parser sind mit `loadPlugins()`, `getPluginSettings()` und `builder/plugins/plugin_share.php` vorbereitete Hooks für Nachbearbeitungs-Plugins angelegt, die Dateien nach dem Muster `builder/plugins/plugin_<name>.php` erwarten.

Im derzeitigen Code greift die Plugin-Erkennung (`GetAllowPlugins()`) jedoch auf `GetpathEntry()` zurück, das Verzeichnisse strikt auf `.markdown`-Dateien filtert. Reguläre `.php`-Dateien im Ordner `builder/plugins/` werden dadurch nicht automatisch gefunden, und die Freigabeliste der Demo ist leer. Plugins sind im aktuellen Stand daher keine regulär nutzbare Erweiterungsschnittstelle.

## Bewusste Grenzen und Auslieferung

PageBuilder verzichtet auf Browser-Editor, Benutzerkonten, Datenbank, Volltextsuche, rekursive Verzeichnisbäume, Asset-Bundling und automatische Bildskalierung. Er erledigt genau den Schritt von gepflegten Markdown-Quellen zu statischem HTML und `sitemap.xml`.

Für den Betrieb auf einem Webserver werden neben `html/` auch die referenzierten Dateien aus `static/` (`css/`, `fonts/`, `themes/`, `img/`), `sitemap.xml`, `robots.txt` und die Favicons benötigt. Liegt auf dem Zielserver der gesamte Projektbaum, müssen `builder/`, `pages/`, `deploy/` sowie versteckte Dateien zuverlässig gegen HTTP-Zugriffe gesperrt sein – wie es die mitgelieferte `.htaccess` für Apache 2.4 vormacht.
