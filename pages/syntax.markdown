# Syntax

Jede Inhaltsseite liegt als Datei mit der Endung `.markdown` direkt im Quellverzeichnis `SourcePath`. PageBuilder übersetzt sie mit `league/commonmark` (`^2.10`) in HTML und ergänzt den CommonMark-Standard um Tabellen, Sprungmarken an Überschriften, Inhaltsverzeichnisse sowie eine eigene, schlanke Blocksyntax für responsive Abbildungen.

[TOC]

## Überschriften, Tabellen und CommonMark

Im Fließtext stehen die gewohnten CommonMark-Elemente bereit: Überschriften mit `#`, Absätze, Aufzählungen und nummerierte Listen, Links, Hervorhebungen, Zitate mit `>` sowie eingezäunte Codeblöcke mit dreifachen Backticks oder Tilden. Hinzu kommen Tabellen nach GitHub-Flavored-Markdown-Schreibweise; weitergehende Erweiterungen wie Aufgabenlisten oder Fußnoten sind nicht aktiviert. Zum Schutz vor extrem verschachtelten Eingaben begrenzt die Parser-Konfiguration die Verschachtelungstiefe auf `32` Ebenen und die Begrenzungszeichen pro Zeile auf `1000`.

Da das HTML-Template den Seitentitel bereits als `<h1>` ausgibt, sollte jede Seite genau eine Hauptüberschrift besitzen. Ist in `PageTitles` kein abweichender Titel hinterlegt, übernimmt `PageTitle()` die erste nichtleere Zeile der Datei als Seitentitel, sofern sie eine gültige ATX-Überschrift (`#` bis `######`) ist, und entfernt diese Zeile aus dem Fließtext. In der Praxis beginnt jede Markdown-Datei klar mit `# Seitentitel` in Zeile 1, während alle Hauptabschnitte darunter mit `##` und Unterpunkte mit `###` oder `####` gegliedert werden – so schließt im fertigen HTML `<h2>` sauber und ohne Ebenensprung an `<h1>` an.

Überschriften von `##` bis `####` erhalten automatisch unsichtbare Sprungmarken (`aria-hidden="true"`, `tabindex="-1"`), über die sich Abschnitte direkt verlinken lassen, ohne den Tastaturfokus beim Tabben aufzuhalten. Tabellen umschließt der Renderer mit `<div class="tabelle" tabindex="0">`, damit überbreite Tabellen auf schmalen Bildschirmen im eigenen Rahmen horizontal scrollen können.

## Abbildungen: `@bild`

Eine Abbildung mit Bildunterschrift steht als eigener Absatz ohne Einrückung. Nach `@bild` folgen – getrennt durch je einen senkrechten Strich – der Dateigrundname ohne Auflösungszusatz und ohne Endung, der Alternativtext sowie die Bildunterschrift:

```text
@bild wege | Karte mit mehreren Wegen | Wege durch Themen und Gedanken
```

Der Renderer erzeugt daraus ein `<figure>`-Element mit eingebettetem `<img>` (samt `src`, `srcset` über alle konfigurierten Auflösungen, `sizes`, `loading`, `width` und `height`) sowie einer `<figcaption>`. Der Alternativtext wandert unverändert in das `alt`-Attribut; bei inhaltstragenden Bildern sollte er die Bildaussage knapp wiedergeben, statt bloß die Bildunterschrift zu doppeln. Fehlt das zweite Feld oder bleibt es leer, entsteht `alt=""` – sinnvoll für rein schmückende Grafiken, aber kein automatischer Ersatz für redaktionelle Prüfung.

Die Bildunterschrift im dritten Feld wird HTML-maskiert als reiner Text ausgegeben, nicht erneut als Markdown geparst. Sie erscheint nur, wenn das Feld Text enthält und die jeweilige Blockart in der Konfiguration Bildunterschriften vorsieht. Weitere senkrechte Striche innerhalb des dritten Felds bleiben als Teil der Bildunterschrift erhalten.

## Trennbilder: `@trenner`

Ein Trennbild lockert längere Artikel optisch auf, ohne eine eigene Bildunterschrift mitzubringen. Deshalb beschränkt sich die Zeile auf Grundname und Alternativtext:

```text
@trenner abschnittsende | Ornamentales Trennmotiv in Grüntönen
```

## Dateinamen und Auflösungen

Beide Blockarten verweisen im Quelltext ausschließlich auf den **Grundnamen** eines Bildes. Auf dem Dateisystem liegen dazu im konfigurierten Bildordner (in der Demo `/img/`, also `static/img/`) die vorbereiteten Auflösungsstufen nach dem Schema `<grundname>-<variante>.<endung>`:

```text
wege-sml.webp
wege-mid.webp
wege-lrg.webp
wege-xl.webp
```

Welche Kürzel und Pixelbreiten existieren, welche Endung genutzt wird und welche Stufe als Rückfallwert im `src`-Attribut steht, regelt allein `Figure` unter [Konfiguration](/konfiguration). Im Artikel selbst steht immer nur `@bild wege | …` – kommt später eine weitere Auflösungsstufe hinzu, bleiben sämtliche Markdown-Dateien unverändert.

## Zulässige Namen

Der Grundname muss mit einem ASCII-Buchstaben oder einer Ziffer beginnen; dahinter sind ASCII-Buchstaben, Ziffern, Punkt, Bindestrich und Unterstrich erlaubt (`[A-Za-z0-9][A-Za-z0-9._-]*`). Schrägstriche oder Pfadwechsel nach oben sind damit ausgeschlossen, sodass aus dem Namen kein Ausbruch aus dem Bildverzeichnis entstehen kann.

Enthält eine Zeile ein unbekanntes Schlüsselwort nach dem `@` oder einen unzulässigen Dateinamen, bricht der Build nicht ab: Der Parser behandelt die Zeile dann als gewöhnlichen Absatz, sodass der Tippfehler bei der Sichtkontrolle der gebauten Seite sofort ins Auge fällt.

## Inhaltsverzeichnisse

Ein automatisches Inhaltsverzeichnis erscheint nur auf Seiten, die nach Abzug einer als Seitentitel übernommenen ersten Überschrift zugleich lang genug (`TocMinLength` in Bytes) und ausreichend gegliedert (`TocMinSections` an `##`- und `###`-Überschriften) sind. In der Demo liegen diese Schwellen bei `4500` Bytes und vier Abschnitten; kurze Übersichtsseiten bleiben dadurch frei von unnötigen Sprunglisten.

Greift die Automatik, setzt PageBuilder das Verzeichnis hinter den ersten normalen Textabsatz – folgt unmittelbar darauf ein `@bild`- oder `@trenner`-Block, wandert es hinter diese Einstiegsabbildung. Wer die Position unabhängig von Textlänge und Abschnittszahl selbst festlegen möchte, notiert `[TOC]` als eigenen Absatz an der gewünschten Stelle.

Aufgenommen werden `##` und `###`, nicht `####`. Da die Vorprüfung vorab im gesamten Rohtext nach der Zeichenkette `[TOC]` sucht, verhindert bereits ein `[TOC]` in Inline-Code oder in einem eingezäunten Codeblock die automatische Einfügung; soll eine solche Seite dennoch ein Inhaltsverzeichnis erhalten, setzt man `[TOC]` ausdrücklich als eigenen Absatz unter die Einleitung – genau wie auf dieser Seite.

## Bilddateien und Roh-HTML

PageBuilder schreibt ausschließlich das HTML für `<figure>` und `<img>`; die Bildvarianten selbst müssen vorab in den passenden Größen erzeugt und unter `static/` bereitgestellt werden.

Roh-HTML innerhalb von Markdown-Dateien lässt die Standardkonfiguration von `league/commonmark` durch. Da der Generator keinen nachgelagerten HTML-Sanitizer ausführt, sollten ausschließlich eigene, vertrauenswürdige Markdown-Quellen verarbeitet werden.
