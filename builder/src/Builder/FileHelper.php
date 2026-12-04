<?php

declare(strict_types=1);

/**
 * Liefert das kanonische Wurzelverzeichnis der aktuell gebauten Website.
 */
function SiteRoot(): string {
	if (!\defined('PAGEBUILDER_SITE_ROOT')) {
		throw new RuntimeException();
	}
	$root = \constant('PAGEBUILDER_SITE_ROOT');
	if (!\is_string($root) || $root === '') {
		throw new RuntimeException();
	}
	return $root === '/' ? '/' : rtrim($root, '/');
}

/**
 * Liefert das kanonische Wurzelverzeichnis des PageBuilder-Cores.
 */
function CoreRoot(): string {
	if (!\defined('PAGEBUILDER_CORE_ROOT')) {
		throw new RuntimeException();
	}
	$root = \constant('PAGEBUILDER_CORE_ROOT');
	if (!\is_string($root) || $root === '') {
		throw new RuntimeException();
	}
	return $root === '/' ? '/' : rtrim($root, '/');
}

/**
 * Liefert das kanonische builder/-Verzeichnis der aktuell gebauten Website.
 */
function SiteBuilderDir(): string {
	if (!\defined('PAGEBUILDER_SITE_DIR')) {
		throw new RuntimeException();
	}
	/** @var mixed $dir */
	$dir = \constant('PAGEBUILDER_SITE_DIR');
	if (!\is_string($dir) || $dir === '') {
		throw new RuntimeException();
	}
	$trimmed = rtrim($dir, '/');
	if ($trimmed === '') {
		throw new RuntimeException();
	}
	return $trimmed;
}

/**
 * Liefert das kanonische Projektverzeichnis.
 */
function ProjectRoot(): string {
	if (\defined('PAGEBUILDER_PROJECT_ROOT')) {
		$root = \constant('PAGEBUILDER_PROJECT_ROOT');
		if (!\is_string($root) || $root === '') {
			throw new RuntimeException();
		}
		return $root === '/' ? '/' : rtrim($root, '/');
	}
	return SiteRoot();
}

/**
 * Liest den Verzeichnisinhalt einer Quellseite ein.
 *
 * Es zaehlt ausschliesslich, was tatsaechlich als Seite gebaut werden kann:
 * lesbare Dateien mit der Endung ".markdown". Unterverzeichnisse, versteckte
 * Dateien (fuehrender Punkt) und alle anderen Dateitypen werden ignoriert,
 * damit weder Namenskuerzung noch Zufallsfunde eine falsche/leere Seite
 * erzeugen (siehe Review-Befund 11).
 *
 * @return list<string> Basisnamen ohne Endung, alphabetisch sortiert
 */
function GetpathEntry(string $path): array {
	if (trim($path) === '') {
		return [];
	}
	$canonical = CanonicalPath($path);
	if ($canonical === '' || !IsPathWithin($canonical, SiteRoot())) {
		throw new RuntimeException();
	}
	if (!is_dir($canonical)) {
		return [];
	}
	$entryList = [];
	$handle    = opendir($canonical);
	if ($handle !== false) {
		while (false !== ($pathEntry = readdir($handle))) {
			$entryList = ToPathList($entryList, $canonical, $pathEntry);
		}
		closedir($handle);
	}
	sort($entryList, SORT_STRING);
	return $entryList;
}

/**
 * @param list<string> $entryList
 * @return list<string>
 */
function ToPathList(array $entryList, string $path, string $pathEntry): array {
	if (IsDirSpecials($pathEntry)) {
		return $entryList;
	}
	if (!IsMarkdownSource($path, $pathEntry)) {
		return $entryList;
	}
	$entryList[] = substr($pathEntry, 0, -\strlen(MarkdownExtension()));
	return $entryList;
}

function MarkdownExtension(): string {
	return '.markdown';
}

/**
 * Zaehlt eine Verzeichnisdatei als Markdown-Quelle, wenn sie sichtbar ist,
 * exakt auf ".markdown" endet und eine lesbare regulaere Datei innerhalb
 * der Website-Sandbox ist.
 */
function IsMarkdownSource(string $path, string $pathEntry): bool {
	if (\strncmp($pathEntry, '.', 1) === 0) {
		return false;
	}
	$suffix = MarkdownExtension();
	if (\strlen($pathEntry) <= \strlen($suffix) || !\str_ends_with($pathEntry, $suffix)) {
		return false;
	}
	$full      = rtrim($path, '/') . '/' . $pathEntry;
	$canonical = CanonicalPath($full);
	if ($canonical === '' || !IsPathWithin($canonical, SiteRoot())) {
		throw new RuntimeException();
	}
	return is_file($canonical) && is_readable($canonical);
}

/**
 * Laedt eine Template- oder Inhaltsdatei.
 *
 * @param string $buildSrcPath Verzeichnispfad (mit oder ohne abschließendem /)
 * @param string $filename     Dateiname ohne Erweiterung
 * @param string $type         'html' | 'markdown' (explizit statt Heuristik)
 *
 * @return string|false Inhalt, oder false wenn die Datei nicht lesbar ist
 */
function LoadTplFile(string $buildSrcPath, string $filename, string $type = 'html'): string|false {
	$ext      = ($type === 'markdown') ? MarkdownExtension() : '.html';
	$filename = FileWithExt($filename, $ext);
	$srcHtml  = FileRead($buildSrcPath, $filename);
	if ($srcHtml === false) {
		return false;
	}
	return trim($srcHtml);
}

function FileWithExt(string $filename, string $ext): string {
	if (substr_count($filename, $ext) === 0) {
		$filename .= $ext;
	}
	return $filename;
}

/**
 * @return string|false Dateiinhalt, oder false bei Lese-/Zugriffsfehler.
 *                       Ein Fehler wird nicht in einen leeren String
 *                       verwandelt (siehe Review-Befund 12).
 */
function FileRead(string $path, string $filename): string|false {
	$target    = $path . $filename;
	$canonical = CanonicalPath($target);
	if ($canonical === '' || !IsPathWithin($canonical, SiteRoot())) {
		throw new RuntimeException();
	}
	return file_get_contents($canonical);
}

/**
 * @return int|false Anzahl geschriebener Bytes, oder false bei Fehler.
 *                    Der Aufrufer muss den Rueckgabewert pruefen.
 */
function FileWrite(string $path, string $filename, string $fileContent, bool $add = false): int|false {
	$target    = $path . $filename;
	$siteRoot  = SiteRoot();
	$canonical = CanonicalPath($target);
	if ($canonical === '' || $canonical === $siteRoot || !IsPathWithin($canonical, $siteRoot) || is_link($target)) {
		throw new RuntimeException();
	}
	$flags  = LOCK_EX;
	$flags |= $add ? FILE_APPEND : 0;
	return file_put_contents($canonical, $fileContent, $flags);
}

/**
 * Merkt sich Inhalt und Zeitstempel der bereits gebauten Seiten, bevor das
 * Ausgabeverzeichnis neu angelegt wird. Damit laesst sich nach dem Bau
 * erkennen, welche Seite sich tatsaechlich geaendert hat.
 *
 * Ein Fehler ist hier nicht fatal: Ohne Vorwissen bekommt jede Seite einen
 * frischen Zeitstempel, was hoechstens zu genau, nie zu alt ist.
 *
 * @return array<string, array{hash: string, time: int}> je Dateiname
 */
function CollectPageTimestamps(string $buildPagePath): array {
	$known   = [];
	$trimmed = rtrim($buildPagePath, '/');
	if ($trimmed === '' || is_link($trimmed)) {
		return $known;
	}
	$siteRoot  = SiteRoot();
	$directory = CanonicalPath($trimmed);
	if ($directory === '' || $directory === $siteRoot || !IsPathWithin($directory, $siteRoot) || !is_dir($directory)) {
		return $known;
	}
	$entries = @scandir($directory);
	if ($entries === false) {
		return $known;
	}
	foreach ($entries as $entry) {
		if (!str_ends_with($entry, '.html')) {
			continue;
		}
		$full = $directory . '/' . $entry;
		if (is_link($full)) {
			continue;
		}
		$canonical = CanonicalPath($full);
		if ($canonical === '' || !IsPathWithin($canonical, $directory) || !is_file($canonical)) {
			continue;
		}
		$content = @file_get_contents($canonical);
		$time    = @filemtime($canonical);
		if ($content === false || $time === false) {
			continue;
		}
		$known[$entry] = ['hash' => hash('sha256', $content), 'time' => $time];
	}
	return $known;
}

/**
 * Setzt den Zeitstempel einer Seite zurueck, deren Inhalt gegenueber dem
 * letzten Bau unveraendert ist. Der Builder schreibt bei jedem Lauf jede
 * Seite neu; ohne diese Korrektur wuerde die Sitemap fuer die ganze Website
 * eine Aenderung melden, sobald irgendeine Seite gebaut wird. Nur eine
 * inhaltliche Aenderung darf den Zeitstempel bewegen.
 *
 * @param array<string, array{hash: string, time: int}> $knownPages
 */
function KeepUnchangedPageTime(array $knownPages, string $path, string $filename, string $content): void {
	$known = $knownPages[$filename] ?? null;
	if ($known === null || hash('sha256', $content) !== $known['hash']) {
		return;
	}
	$full = $path . $filename;
	if (is_link($full)) {
		return;
	}
	$canonical = CanonicalPath($full);
	if ($canonical === '' || !IsPathWithin($canonical, SiteRoot()) || !is_file($canonical)) {
		return;
	}
	@touch($canonical, $known['time']);
}

/**
 * Legt das Ausgabeverzeichnis der Website an sicherem, geprueftem Ort neu an.
 *
 * $buildPagePath ist der aus der Konfiguration stammende, ggf. relative
 * Pfad; er wird gegen Quell-, Projekt- und Wurzelverzeichnis geprueft, bevor
 * ueberhaupt geloescht wird (siehe Review-Befund 3). Ein ungueltiges Ziel
 * bricht den Build mit einer Ausnahme ab, statt irgendetwas zu loeschen.
 *
 * @throws RuntimeException wenn das Ziel nicht sicher ist
 */
function BuildPageDir(string $buildPagePath, string $sourcePath): bool {
	$target = ResolveBuildTarget($buildPagePath, $sourcePath);
	return DirMake($target);
}

/**
 * Kanonisiert das Ausgabeziel und weist unsichere Konfigurationen zurueck:
 * leere Angabe, Wurzelverzeichnis, das Quellverzeichnis selbst sowie jede
 * Ueberschneidung mit dem Projektverzeichnis (Ziel ist das Projekt oder ein
 * Vorfahre davon - dann wuerde das Loeschen das ganze Projekt treffen).
 *
 * @throws RuntimeException
 */
function ResolveBuildTarget(string $buildPagePath, string $sourcePath): string {
	if (trim($buildPagePath) === '') {
		throw new RuntimeException('BuildPagePath ist leer.');
	}

	$target = CanonicalPath($buildPagePath);
	if ($target === '' || $target === '/') {
		throw new RuntimeException('BuildPagePath zeigt auf das Wurzelverzeichnis.');
	}

	$site = SiteRoot();
	if (!IsPathWithin($target, $site) || $target === $site || is_link(rtrim($buildPagePath, '/'))) {
		throw new RuntimeException();
	}
	$relative = substr($target, strlen($site) + 1);
	foreach (explode('/', $relative) as $segment) {
		if (str_starts_with($segment, '.')) {
			throw new RuntimeException();
		}
	}
	$protected = [$sourcePath, SiteBuilderDir(), $site . '/static', $site . '/pages', $site . '/sitemap.xml'];
	$coreRoot  = CoreRoot();
	if ($coreRoot !== $site) {
		$protected[] = $coreRoot;
	}
	foreach ($protected as $path) {
		$path = CanonicalPath($path);
		if ($path !== '' && (IsPathWithin($target, $path) || IsPathWithin($path, $target))) {
			throw new RuntimeException();
		}
	}

	$source = trim($sourcePath) === '' ? '' : CanonicalPath($sourcePath);
	if ($source !== '' && $target === $source) {
		throw new RuntimeException('BuildPagePath entspricht dem Quellverzeichnis.');
	}

	$projectRoot = CanonicalPath(ProjectRoot());
	if ($projectRoot !== '' && IsPathWithin($projectRoot, $target)) {
		throw new RuntimeException('BuildPagePath ueberschneidet sich mit dem Projektverzeichnis.');
	}

	return $target;
}

/**
 * Loest . und .. lexikalisch auf, ohne dass der Pfad existieren muss, und
 * macht ihn absolut (relativ zum aktuellen Arbeitsverzeichnis). Existiert
 * der Pfad bereits, wird zusaetzlich realpath() angewendet: Das loest auch
 * Symlinks vollstaendig zu ihrem tatsaechlichen Ziel auf, unabhaengig von
 * einem abschliessenden Schraegstrich.
 */
function CanonicalPath(string $path): string {
	if ($path === '') {
		return '';
	}
	$cwd = getcwd();
	if ($cwd === false) {
		throw new RuntimeException();
	}
	$absolute = \strncmp($path, '/', 1) === 0 ? $path : $cwd . '/' . $path;
	$real     = realpath($absolute);
	if ($real !== false) {
		return $real === '/' ? '/' : rtrim($real, '/');
	}
	// Resolve existing ancestors too: realpath fails for a new output below
	// a symlink, but that must not allow writes outside the selected site.
	$tail     = [];
	$ancestor = $absolute;
	while (!file_exists($ancestor) && !is_link($ancestor)) {
		$parent = dirname($ancestor);
		if ($parent === $ancestor) {
			throw new RuntimeException();
		}
		array_unshift($tail, basename($ancestor));
		$ancestor = $parent;
	}
	$resolved = realpath($ancestor);
	if ($resolved === false) {
		throw new RuntimeException();
	}
	$normalized = NormalizePath($resolved . '/' . implode('/', $tail));
	return $normalized === '/' ? '/' : rtrim($normalized, '/');
}

function ResolveSiteDirectory(string $path, bool $mustExist = true): string {
	$directory = CanonicalPath($path);
	if ($directory === '' || ($mustExist && !is_dir($directory)) || !IsPathWithin($directory, SiteRoot())) {
		throw new RuntimeException();
	}
	return $directory;
}

function NormalizePath(string $path): string {
	$path       = str_replace('\\', '/', $path);
	$isAbsolute = \strncmp($path, '/', 1) === 0;
	$segments   = explode('/', $path);
	$resolved   = [];
	foreach ($segments as $segment) {
		if ($segment === '' || $segment === '.') {
			continue;
		}
		if ($segment === '..') {
			if ($resolved !== [] && end($resolved) !== '..') {
				array_pop($resolved);
				continue;
			}
			if ($isAbsolute) {
				continue; // ueber die Wurzel hinaus geht nicht
			}
			$resolved[] = '..';
			continue;
		}
		$resolved[] = $segment;
	}
	$joined = implode('/', $resolved);
	if ($isAbsolute) {
		return '/' . $joined;
	}
	return $joined === '' ? '.' : $joined;
}

/**
 * true, wenn $path gleich $ancestor ist oder darunter liegt. Beide Pfade
 * muessen bereits kanonisiert (absolut, ohne abschliessenden Schraegstrich)
 * sein.
 */
function IsPathWithin(string $path, string $ancestor): bool {
	if ($path === $ancestor) {
		return true;
	}
	if ($ancestor === '/') {
		return true;
	}
	return \strncmp($path, $ancestor . '/', \strlen($ancestor) + 1) === 0;
}

/**
 * Loescht den angegebenen kanonischen Pfad rekursiv und legt ihn danach neu
 * an. Gibt false zurueck, sobald ein Schritt fehlschlaegt, statt den Fehler
 * zu verschlucken (siehe Review-Befund 12).
 */
function DirMake(string $path): bool {
	$trimmed  = rtrim($path, '/');
	$siteRoot = SiteRoot();
	if ($trimmed === '' || is_link($trimmed)) {
		throw new RuntimeException();
	}
	$canonical = CanonicalPath($trimmed);
	if ($canonical === '' || $canonical === $siteRoot || !IsPathWithin($canonical, $siteRoot)) {
		throw new RuntimeException();
	}
	if (!DeleteDir($canonical)) {
		return false;
	}
	if (is_dir($canonical)) {
		return true;
	}
	return mkdir($canonical, 0755, true);
}

/**
 * Loescht rekursiv innerhalb der Website-Sandbox. Die Symlink-Pruefung erfolgt
 * ausdruecklich vor jeder is_dir()-Pruefung und auf dem von einem
 * abschliessenden Schraegstrich befreiten Pfad: Mit Schraegstrich liefert
 * is_link() faelschlich false und is_dir() true, wodurch ein
 * Verzeichnis-Symlink faelschlich durchlaufen und sein Ziel geleert wuerde
 * (siehe Review-Befund 3).
 */
function DeleteDir(string $path): bool {
	$trimmed = rtrim($path, '/');
	if ($trimmed === '') {
		return false;
	}
	if (IsDirSpecials(basename($trimmed))) {
		throw new RuntimeException();
	}
	$siteRoot        = SiteRoot();
	$parentCanonical = CanonicalPath(dirname($trimmed));
	if ($parentCanonical === '' || !IsPathWithin($parentCanonical, $siteRoot)) {
		throw new RuntimeException();
	}
	$entryInParent = $parentCanonical . '/' . basename($trimmed);
	if ($entryInParent === $siteRoot || !IsPathWithin($entryInParent, $siteRoot)) {
		throw new RuntimeException();
	}
	if (is_link($trimmed) || is_file($trimmed)) {
		return unlink($trimmed);
	}
	if (!is_dir($trimmed)) {
		return true;
	}
	$dirCanonical = CanonicalPath($trimmed);
	if ($dirCanonical === '' || $dirCanonical === $siteRoot || !IsPathWithin($dirCanonical, $siteRoot)) {
		throw new RuntimeException();
	}
	$dirPath = $dirCanonical . '/';
	$items   = scandir($dirPath);
	if ($items === false) {
		return false;
	}
	foreach ($items as $item) {
		if (IsDirSpecials($item)) {
			continue;
		}
		if (!DeleteDir($dirPath . $item)) {
			return false;
		}
	}
	return rmdir($dirPath);
}

function IsDirSpecials(string $path): bool {
	return $path === '.' || $path === '..' || $path === '';
}
