<?php
// Bildet die .htaccess-Regeln für den eingebauten PHP-Server nach.
$pfad = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$wurzel = __DIR__;
foreach (['css', 'img', 'fonts', 'themes'] as $ordner) {
    if (str_starts_with($pfad, "/$ordner/")) {
        $datei = $wurzel . '/static' . $pfad;
        if (is_file($datei) && !str_contains($pfad, '..')) {
            $typen = ['css' => 'text/css', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'woff2' => 'font/woff2', 'woff' => 'font/woff'];
            $endung = strtolower(pathinfo($datei, PATHINFO_EXTENSION));
            header('Content-Type: ' . ($typen[$endung] ?? 'application/octet-stream'));
            readfile($datei);
            return true;
        }
    }
}
if ($pfad === '/' ) { $pfad = '/index'; }
$html = $wurzel . '/html' . $pfad . '.html';
if (is_file($html)) { readfile($html); return true; }
return false;
