<?php

declare(strict_types=1);

/* For security */
ini_set('allow_url_fopen', '0');
define('BUILDER', true);

/* Debug Timer */
$RUNTIMER = microtime(true);

/*
 * Verzeichnis dieses Builders und, davon abgeleitet, das Projektverzeichnis.
 * Wird u. a. gebraucht, um ein falsch konfiguriertes Ausgabeziel zu
 * erkennen, das das Projekt selbst treffen wuerde (siehe Review-Befund 3).
 */
define('PAGEBUILDER_DIR', dirname(__DIR__));

require_once __DIR__ . '/Builder/FileHelper.php';

$coreRoot = CoreRoot();
$siteRoot = SiteRoot();
$siteDir  = SiteBuilderDir();

define('PAGEBUILDER_PROJECT_ROOT', $siteRoot);

/* Load Composer autoloader - this handles all our modern PHP 8 classes */
$autoload = realpath(PAGEBUILDER_DIR . '/vendor/autoload.php');
if ($autoload === false || !str_starts_with($autoload, rtrim($coreRoot, '/') . '/') || !is_readable($autoload)) {
    throw new RuntimeException();
}
require_once $autoload;

/* Load SiteConfig from root */
$siteConfigFile = $siteDir . '/SiteConfig.php';
$realSiteConfig = realpath($siteConfigFile);
if ($realSiteConfig === false || is_link($siteDir) || is_link($siteConfigFile)
    || !str_starts_with($realSiteConfig, rtrim($siteRoot, '/') . '/')
    || !is_readable($realSiteConfig) || !chdir($siteDir)) {
    throw new RuntimeException();
}
require_once $realSiteConfig;

// Legacy function includes for backward compatibility
require_once __DIR__ . '/Builder/Debug.php';
require_once __DIR__ . '/Parser/MarkdownParser.php';
require_once __DIR__ . '/Builder/Sitemap.php';
require_once __DIR__ . '/Builder/StaticSiteBuilder.php';
