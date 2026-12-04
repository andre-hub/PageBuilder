<?php

declare(strict_types=1);

/**
 * Baut die gesamte Website. Gibt true bei vollstaendigem Erfolg zurueck,
 * sonst false - ein fehlgeschlagener Build muss sich im Rueckgabewert (und
 * damit im Exitcode von index.php) niederschlagen, statt still als Erfolg
 * durchzulaufen (siehe Review-Befund 12).
 */
function BuilderMain(): bool {
	try {
		$pageTree = InitBuilder();
	} catch (\RuntimeException $exception) {
		fwrite(STDERR, "Fehler: Ungueltige Website-Konfiguration.\n");
		return false;
	}
	return BuildingFiles($pageTree) && BuildSitemap($pageTree);
}

/**
 * @return array<string, mixed>
 * @throws RuntimeException wenn Ausgabeziel, Quellverzeichnis oder Template
 *                          nicht sicher bzw. nicht lesbar sind
 */
function InitBuilder(): array {
	SetDebug();
	$pageTree = PageTree();
	// Muss vor BuildPageDir() geschehen: dort wird das Ausgabeverzeichnis
	// samt bisherigem Stand geloescht.
	$pageTree['KnownPages'] = CollectPageTimestamps((string) $pageTree['BuildPagePath']);
	if (!BuildPageDir((string) $pageTree['BuildPagePath'], (string) $pageTree['SourcePath'])) {
		throw new RuntimeException('Ausgabeverzeichnis konnte nicht neu angelegt werden.');
	}
	MarkdownParserLoad((string) ($pageTree['MarkdownParser'] ?? 'CommonMark'), (string) ($pageTree['VendorLib'] ?? 'vendor'));
	return $pageTree;
}

/**
 * @return array<string, mixed>
 */
function PageTree(): array {
	$pageTree = SiteConfig::load();
	// Config paths belong to the selected site, never to the caller or core.
	if (!chdir(SiteBuilderDir())) {
		throw new RuntimeException();
	}
	foreach (['SourcePath', 'StaticPath'] as $key) {
		if (!isset($pageTree[$key]) || !is_string($pageTree[$key])) {
			throw new RuntimeException();
		}
		$pageTree[$key] = ResolveSiteDirectory($pageTree[$key]) . '/';
	}
	if (!isset($pageTree['BuildPagePath']) || !is_string($pageTree['BuildPagePath'])) {
		throw new RuntimeException();
	}
	$pageTree['BuildPagePath'] = ResolveBuildTarget($pageTree['BuildPagePath'], $pageTree['SourcePath']) . '/';

	if (!is_dir($pageTree['SourcePath'])) {
		throw new RuntimeException('Quellverzeichnis existiert nicht.');
	}

	$theme     = $pageTree['Theme'] ?? 'default';
	$themePath = $pageTree['ThemePath'] ?? '../static/themes/';
	if (!is_string($themePath)) {
		throw new RuntimeException();
	}
	$themePath = ResolveSiteDirectory($themePath, false) . '/';
	if (!is_string($theme) || !preg_match('/\A[A-Za-z0-9_-]+\z/D', $theme)) {
		throw new RuntimeException();
	}
	$pageTree['Theme']     = $theme;
	$pageTree['ThemePath'] = $themePath;
	$pageTree['Lang']      = is_string($pageTree['Lang'] ?? null) ? $pageTree['Lang'] : 'de';
	AssertProtectedSitePaths($pageTree['BuildPagePath'], $pageTree['StaticPath'], $themePath);
	// Validate source links before replacing existing HTML.
	GetpathEntry($pageTree['SourcePath']);

	checkThemeApiVersion($theme, $themePath);

	$pageHtml = LoadTplFile(rtrim($pageTree['StaticPath'], '/') . '/html/', 'index', 'html');
	if ($pageHtml === false) {
		throw new RuntimeException('Seitentemplate ist nicht lesbar.');
	}
	$pageTree['PageHtml']        = $pageHtml;
	$pageTree['ParseTags']       = ['NAV', 'SITETITLE', 'TEXT', 'SITENAME', 'SITEURL', 'LANG', 'SKIPLINK', 'THEME_NAME'];
	$pageTree['ContentRenderer'] = \PageBuilder\Markdown\ContentRenderer::create($pageTree);
	return $pageTree;
}

function AssertProtectedSitePaths(string $buildPagePath, string $staticPath, string $themePath): void {
	$target = rtrim($buildPagePath, '/');
	foreach ([$staticPath, $themePath] as $protected) {
		$protected = rtrim($protected, '/');
		if (IsPathWithin($target, $protected) || IsPathWithin($protected, $target)) {
			throw new RuntimeException();
		}
	}
	$siteRoot = SiteRoot();
	$sitemap  = $siteRoot . '/sitemap.xml';
	if (is_link($sitemap) || !IsPathWithin(CanonicalPath($sitemap), $siteRoot)
		|| (file_exists($sitemap) && !is_file($sitemap))) {
		throw new RuntimeException();
	}
}

function checkThemeApiVersion(string $theme, string $themePath): void {
	$tokensFile = $themePath . $theme . '/tokens.css';
	if (is_link($tokensFile)) {
		throw new RuntimeException();
	}
	$canonical = CanonicalPath($tokensFile);
	if ($canonical === '' || !IsPathWithin($canonical, SiteRoot())) {
		throw new RuntimeException();
	}
	if (!is_file($canonical) || !is_readable($canonical)) {
		return;
	}
	$head = file_get_contents($canonical, false, null, 0, 200);
	if ($head === false) {
		return;
	}
	if (!preg_match('/theme-api:\s*(\d{1,4})\.\d{1,4}/', $head, $m)) {
		return;
	}
	$themeMajor = (int) $m[1];
	$coreMajor  = (int) explode('.', THEME_API_VERSION)[0];
	if ($themeMajor !== $coreMajor) {
		fwrite(STDERR, "Warnung: Theme-API ist nicht kompatibel. Layout kann abweichen.\n");
	}
}

function MarkdownParserLoad(string $markdownParser, string $vendorlib): void {
	if ($markdownParser !== 'CommonMark' || trim($vendorlib) === '') {
		throw new RuntimeException('Nicht unterstuetzter Markdown-Parser.');
	}
}

/**
 * Baut alle Seiten. Gibt true zurueck, wenn jede Seite erfolgreich
 * geschrieben wurde, sonst false (siehe Review-Befund 12) - der Build laeuft
 * dabei bewusst weiter, damit ein einzelner Fehler nicht alle anderen,
 * funktionierenden Seiten verhindert; der Gesamterfolg bleibt aber korrekt
 * im Rueckgabewert sichtbar.
 *
 * @param array<string, mixed> $pageTree
 */
function BuildingFiles(array $pageTree): bool {
	$pages   = GetpathEntry((string) $pageTree['SourcePath']);
	$success = true;
	while ($pages) {
		$pagePart = array_pop($pages);
		if (!ParseFiles($pageTree, $pagePart)) {
			$success = false;
		}
	}
	return $success;
}

function SetDebug(): void {
	ini_set('error_reporting', (string) E_ALL);
	if (DEBUG === true && extension_loaded('xdebug')) {
		ini_set('xdebug.collect_params', '4');
	}
}
