# Konfiguration

Jede Website besitzt genau eine Konfigurationsdatei unter `builder/SiteConfig.php`. Sie definiert die Klasse `SiteConfig`, deren statische Methode `load()` das Einstellungsarray zurückgibt; außerdem bleiben die Methoden `loadPlugins()` und `getPluginSettings()` Teil der Klasse. Ein nacktes `return [...]` ohne Klassendefinition reicht daher nicht aus. Weder `builder/` noch `builder/SiteConfig.php` dürfen als Symlink angelegt sein.

[TOC]

## Grundeinstellungen

Der folgende Ausschnitt zeigt die Grundschlüssel innerhalb von `SiteConfig::load()`:

```php
return [
    'SiteName'       => 'Meine Site',
    'SiteUrl'        => 'example.org',
    'StaticPath'     => '../static/',
    'BuildPagePath'  => '../html/',
    'SourcePath'     => '../pages/',
    'MarkdownParser' => 'CommonMark',
    'VendorLib'      => 'vendor',
    'Theme'          => 'default',
    'ThemePath'      => '../static/themes/',
    'Lang'           => 'de',
];
```

- `SiteName` setzt den Anzeigenamen der Website für `<title>`, Kopfbereich und Fußzeile (`{SITENAME}`).
- `SiteUrl` nennt den Hostnamen ohne Schema und ohne abschließenden Schrägstrich, etwa `example.org`. Navigation, Template (`{SITEURL}`) und `sitemap.xml` ergänzen daraus automatisch eine `https://`-Basisadresse; gewöhnliche Links im Markdown-Text bleiben unverändert.
- `StaticPath`, `BuildPagePath` und `SourcePath` werden immer relativ zum Ordner `builder/` der aktuell gebauten Website aufgelöst – auch dann, wenn der Aufruf über `--site` aus einem gemeinsamen Core erfolgt. Alle Verzeichnisse müssen nach kanonischer Pfad- und Symlink-Auflösung innerhalb der Website-Wurzel liegen. `BuildPagePath` darf keine versteckten Segmente mit führendem Punkt enthalten und sich weder mit der Website-Wurzel noch mit `SourcePath`, `static/`, `builder/`, `pages/`, `sitemap.xml` oder dem Core-Verzeichnis überschneiden. Da `BuildPagePath` bei jedem Lauf geleert und neu aufgebaut wird (wobei unverändertes HTML seinen bisherigen Zeitstempel behält), gehören eigene Dateien niemals dorthin.
- `Theme` wählt den Theme-Ordner aus, der `tokens.css` und `theme.css` bereitstellt; zulässig sind ASCII-Buchstaben, Ziffern, Bindestrich und Unterstrich.
- `ThemePath` gibt den Dateisystempfad zu den Themes an (Standard `../static/themes/`). Das Demo-Template referenziert Theme-Dateien im Browser über `{SITEURL}themes/{THEME_NAME}/`; wer `ThemePath` verlegt, muss gegebenenfalls auch Template und Webserver-Routing anpassen.
- `MarkdownParser` akzeptiert derzeit ausschließlich `'CommonMark'`.
- `VendorLib` benennt das Composer-Verzeichnis im Core-`builder/` (Standard `'vendor'`).
- `Lang` befüllt das `lang`-Attribut des `<html>`-Elements und sollte zur tatsächlichen Sprache der Texte passen.

## Abbildungen (`Figure`)

Auflösungsstufen, Dateiformat und Blockarten für `@bild` und `@trenner` werden einmal zentral in `Figure` hinterlegt, statt jede Markdown-Datei mit Bildpfaden und Pixelmaßen zu belasten:

```php
'Figure' => [
    'basePath'      => '/img/',
    'extension'     => 'webp',
    'variants'      => ['sml' => 600, 'mid' => 900, 'lrg' => 1200, 'xl' => 1536],
    'default'       => 'lrg',
    'sizes'         => '(max-width: 767px) 100vw, 68ch',
    'kinds'         => [
        'bild'    => ['class' => 'illustration', 'width' => 1200, 'height' => 800, 'caption' => true],
        'trenner' => ['class' => 'illustration illustration--trenner', 'width' => 1200, 'height' => 400, 'caption' => false],
    ],
    'captionSuffix' => '',
    'loading'       => 'lazy',
],
```

`variants` ordnet jedem Namenszusatz seine Breite in Pixeln zu und bestimmt in genau dieser Reihenfolge das erzeugte `srcset`; das Array darf nicht leer sein, und die Kürzel dürfen aus ASCII-Buchstaben, Ziffern, Bindestrich und Unterstrich bestehen. `default` legt fest, welche Variante im einfachen `src`-Attribut landet.

Unter `kinds` wird für jedes Schlüsselwort (Kleinbuchstabe am Anfang, danach Kleinbuchstaben, Ziffern, Bindestrich oder Unterstrich) hinterlegt, welche CSS-Klasse das `<figure>`-Element trägt, welche festen `width`- und `height`-Attribute gegen Layoutsprünge gesetzt werden und ob eine `<figcaption>` erlaubt ist. Alle Breiten- und Höhenangaben müssen Ganzzahlen zwischen `1` und `65535` Pixeln sein. Wer eine weitere Darstellungsform benötigt, ergänzt dort einfach einen neuen Schlüssel und nutzt ihn im Text sofort als `@schluesselwort …`.

`captionSuffix` hängt bei nichtleerer Bildunterschrift einen festen HTML-Zusatz an – praktisch etwa für wiederkehrende Quellenangaben, aber ausschließlich für vertrauenswürdige eigene Konfiguration gedacht. Die referenzierten Bilddateien müssen bereits fertig skaliert vorliegen.

## Inhaltsverzeichnis (`TocMinLength`, `TocMinSections`, `TocLabel`)

```php
'TocMinLength'   => 4500,
'TocMinSections' => 4,
'TocLabel'       => 'Inhalt',
```

`TocMinLength` legt die Mindestlänge des nach einer eventuellen Titelübernahme verbleibenden Markdown-Quelltexts in **Bytes** fest (zulässig `0` bis `10000000`; fehlt die Angabe, nutzt der Renderer `6000`, bei `0` genügt allein die Abschnittsanzahl). `TocMinSections` bestimmt, wie viele Überschriften der Ebenen `##` und `###` mindestens vorhanden sein müssen (zulässig `1` bis `1000`, Standard `4`). Erst wenn beide Bedingungen erfüllt sind, rückt automatisch ein Inhaltsverzeichnis hinter die Einleitung.

`TocLabel` vergibt die sichtbare Überschrift sowie das `aria-label` des Navigationsbereichs. Ein als eigener Absatz geschriebenes `[TOC]` erzwingt das Verzeichnis unabhängig von beiden Schwellen an der gewählten Stelle (siehe [Syntax](/syntax)).

## Navigation und Seitentitel (`NavOrder`, `NavLabels`, `NavHidden`, `PageTitles`)

Ohne Zusatzangaben sortiert PageBuilder alle gefundenen Seiten natürlich-alphabetisch nach ihrem Dateinamen; Bindestriche und Unterstriche werden für die Beschriftung in Leerzeichen umgewandelt und der Anfangsbuchstabe großgeschrieben. Vier optionale Felder steuern Menü und Titel genauer:

- `NavOrder` – bevorzugte Reihenfolge der Seiten-Slugs im Hauptmenü; nicht aufgeführte Seiten folgen natürlich-alphabetisch dahinter.
- `NavLabels` – abweichende Menübeschriftung je Slug.
- `NavHidden` – einzelne Slugs oder Muster mit `*` (etwa `'entwurf-*'`), die gebaut werden, im Hauptmenü aber unsichtbar bleiben.
- `PageTitles` – fester Seitentitel je Slug, falls die Datei keine führende Überschrift trägt oder deren Wortlaut im Quelltext erhalten bleiben soll.

Steht ein Slug ausdrücklich in `NavOrder`, hat diese Angabe Vorrang vor `NavHidden`. Unabhängig davon werden `agb`, `impressum` und `imprint` nie in die Hauptnavigation aufgenommen. Über `NavHidden` ausgeblendete Seiten erscheinen weiterhin als HTML-Datei und in `sitemap.xml`; als Zugriffsschutz eignet sich die Einstellung nicht.

Bei den Seitentiteln gilt die Reihenfolge `PageTitles` vor einer führenden ATX-Überschrift (`#` bis `######` in der ersten nichtleeren Zeile) vor dem aufbereiteten Dateinamen. Nur eine als Titel herangezogene erste Überschrift wird aus dem Fließtext entfernt.

```php
'NavOrder'   => ['index', 'funktionen', 'syntax', 'konfiguration', 'installation'],
'NavLabels'  => ['index' => 'Start'],
'NavHidden'  => ['entwurf-*'],
'PageTitles' => ['index' => 'Meine Site'],
```

## Plugins: vorhandener Ansatz, aktuelle Einschränkung

`SiteConfig::loadPlugins()` dient als Freigabeliste für Nachbearbeitungs-Plugins unter `builder/plugins/plugin_<name>.php`, und `SiteConfig::getPluginSettings()` übergibt optionale Schlüssel-Wert-Paare an deren Einstiegsfunktion `Plugin<Name>($settings, $pageHtml)`.

Weil die Dateisuche in `GetAllowPlugins()` derzeit denselben `.markdown`-Filter wie das Seitenverzeichnis nutzt, werden `.php`-Dateien im Plugin-Ordner nicht automatisch erkannt; auch in der Demo ist die Liste leer. Allein das Eintragen eines Plugin-Namens aktiviert daher im aktuellen Code noch kein Plugin.

## Vertrauensgrenze und Fehlerausgabe

`SiteConfig.php` wird direkt von PHP ausgeführt, und auch HTML-Template sowie Markdown-Quellen werden ohne HTML-Sanitizer verarbeitet. Alle drei Ebenen gehören deshalb ausschließlich in vertrauenswürdige Hände. Ungültige Zahlenbereiche, falsche Typen oder unsichere Pfadangaben weist der Builder beim Start ab, gibt auf `STDERR` eine knappe Fehlermeldung ohne interne Hostpfade aus und beendet sich mit Exitcode `1`. Einen Gesamtüberblick über Architektur und Grenzen bietet die Seite [Funktionen](/funktionen).
