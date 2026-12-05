# PageBuilder

Schlanker Static-Site-Generator in PHP für Markdown-Seiten mit CSS-Themes, responsiven Bildreferenzen und automatischer Sitemap – ohne Datenbank und ohne JavaScript-Bundler.

## Bauen und lokal prüfen

Voraussetzungen: PHP 8.4+ (`^8.4`), `ext-mbstring` und Composer.

```sh
composer install --working-dir=builder --no-dev --optimize-autoloader
php builder/index.php
php -S 127.0.0.1:8000 router.php
```

`php builder/index.php` erzeugt `html/` und `sitemap.xml` aus den Markdown-Quellen in `pages/` und den Einstellungen in `builder/SiteConfig.php`. Der mitgelieferte `router.php` bildet die sauberen URLs und Asset-Pfade für die lokale Vorschau im eingebauten PHP-Entwicklungsserver nach. Navigation und Stylesheet-Verweise im gebauten HTML zeigen dabei auf die in `SiteUrl` eingetragene Adresse.

Eine separate Website baut derselbe Core über `php builder/index.php --site /pfad/zur/website`. Für die Entwicklung prüft PHPStan 2 den Code statisch:

```sh
composer --working-dir=builder install
builder/vendor/bin/phpstan analyse -c builder/phpstan.neon.dist
```

[Demo](https://pagebuilder.projekt-matrix.de/) · [Funktionen](https://pagebuilder.projekt-matrix.de/funktionen) · [GitHub Issues](https://github.com/andre-hub/PageBuilder/issues)

## Lizenz

Copyright (C) 2012–2026 André Grötschel. GNU GPL v3 oder später.  
Siehe <https://www.gnu.org/licenses/>.
