<?php

declare(strict_types=1);

namespace PageBuilder\Markdown\Figure;

/**
 * Einstellungen für Abbildungsblöcke.
 *
 * Die Werte beschreiben, wie aus einem kurzen Verweis im Text die vollständige
 * Auszeichnung einer Abbildung entsteht: Ablageort, verfügbare Auflösungen,
 * Layoutbreiten und ein möglicher Zusatz in der Bildunterschrift. Alles ist
 * bewusst konfigurierbar, damit die Erweiterung nicht an ein einzelnes
 * Projekt gebunden ist.
 */
final class FigureSettings
{
    private const MIN_DIMENSION = 1;
    private const MAX_DIMENSION = 65535;

    /**
     * @param string            $basePath      Pfadpräfix der Bilddateien, etwa "/img/"
     * @param string            $extension     Dateiendung ohne Punkt, etwa "webp"
     * @param array<string,int> $variants      Namenszusatz => Bildbreite in Pixeln
     * @param string            $default       Namenszusatz der Fassung für das src-Attribut
     * @param string            $sizes         Wert für das sizes-Attribut
     * @param array<string,array{class:string,width:int,height:int,caption:bool}> $kinds
     *        Schlüsselwort im Text => Auszeichnung und Maße der Abbildung
     * @param string            $captionSuffix HTML, das jeder Bildunterschrift angehängt wird
     * @param string            $loading       Wert für das loading-Attribut
     */
    public function __construct(
        public readonly string $basePath = '/img/',
        public readonly string $extension = 'webp',
        public readonly array $variants = ['sml' => 600, 'mid' => 900, 'lrg' => 1200, 'xl' => 1536],
        public readonly string $default = 'lrg',
        public readonly string $sizes = '100vw',
        public readonly array $kinds = [
            'bild' => ['class' => 'illustration', 'width' => 1200, 'height' => 800, 'caption' => true],
        ],
        public readonly string $captionSuffix = '',
        public readonly string $loading = 'lazy',
    ) {
        if ($this->variants === []) {
            throw new \RuntimeException();
        }
        foreach ($this->variants as $variant => $width) {
            if ($variant === '' || $width < self::MIN_DIMENSION || $width > self::MAX_DIMENSION) {
                throw new \RuntimeException();
            }
        }
        foreach ($this->kinds as $keyword => $kind) {
            if ($keyword === ''
                || $kind['width'] < self::MIN_DIMENSION || $kind['width'] > self::MAX_DIMENSION
                || $kind['height'] < self::MIN_DIMENSION || $kind['height'] > self::MAX_DIMENSION) {
                throw new \RuntimeException();
            }
        }
    }

    /**
     * Erzeugt die Einstellungen aus dem Konfigurationsfeld einer Website.
     *
     * @param array<mixed,mixed> $config
     */
    public static function fromArray(array $config): self
    {
        $standard = new self();
        $variants = self::parseVariants($config, $standard->variants);
        $kinds    = self::parseKinds($config, $standard->kinds);

        foreach (['basePath', 'extension', 'default', 'sizes', 'captionSuffix', 'loading'] as $stringKey) {
            if (\array_key_exists($stringKey, $config) && !\is_string($config[$stringKey])) {
                throw new \RuntimeException();
            }
        }

        return new self(
            basePath: (string) ($config['basePath'] ?? $standard->basePath),
            extension: (string) ($config['extension'] ?? $standard->extension),
            variants: $variants,
            default: (string) ($config['default'] ?? $standard->default),
            sizes: (string) ($config['sizes'] ?? $standard->sizes),
            kinds: $kinds,
            captionSuffix: (string) ($config['captionSuffix'] ?? $standard->captionSuffix),
            loading: (string) ($config['loading'] ?? $standard->loading),
        );
    }

    /**
     * @param array<mixed,mixed> $config
     * @param array<string,int>  $default
     * @return array<string,int>
     */
    private static function parseVariants(array $config, array $default): array
    {
        if (!\array_key_exists('variants', $config)) {
            return $default;
        }
        if (!\is_array($config['variants']) || $config['variants'] === []) {
            throw new \RuntimeException();
        }
        $variants = [];
        foreach ($config['variants'] as $variant => $width) {
            if (!\is_string($variant) || \preg_match('/\A[A-Za-z0-9_-]+\z/', $variant) !== 1) {
                throw new \RuntimeException();
            }
            $variants[$variant] = self::parseDimension($width);
        }

        return $variants;
    }

    /**
     * @param array<mixed,mixed> $config
     * @param array<string,array{class:string,width:int,height:int,caption:bool}> $default
     * @return array<string,array{class:string,width:int,height:int,caption:bool}>
     */
    private static function parseKinds(array $config, array $default): array
    {
        if (!\array_key_exists('kinds', $config)) {
            return $default;
        }
        if (!\is_array($config['kinds'])) {
            throw new \RuntimeException();
        }
        $kinds = [];
        foreach ($config['kinds'] as $keyword => $kind) {
            if (!\is_string($keyword) || \preg_match('/\A[a-z][a-z0-9_-]*\z/', $keyword) !== 1 || !\is_array($kind)) {
                throw new \RuntimeException();
            }
            $class   = $kind['class'] ?? null;
            $caption = $kind['caption'] ?? false;
            if (!\is_string($class) || !\is_bool($caption)) {
                throw new \RuntimeException();
            }
            $kinds[$keyword] = [
                'class'   => $class,
                'width'   => self::parseDimension($kind['width'] ?? null),
                'height'  => self::parseDimension($kind['height'] ?? null),
                'caption' => $caption,
            ];
        }

        return $kinds;
    }

    private static function parseDimension(mixed $value): int
    {
        if (\is_bool($value) || (!\is_int($value) && !\is_string($value))) {
            throw new \RuntimeException();
        }
        if (\is_string($value)) {
            $trimmed = \trim($value);
            if (\preg_match('/\A[1-9][0-9]{0,5}\z/', $trimmed) !== 1) {
                throw new \RuntimeException();
            }
            $parsed = \filter_var($trimmed, \FILTER_VALIDATE_INT);
            if ($parsed === false) {
                throw new \RuntimeException();
            }
            $value = $parsed;
        }
        if ($value < self::MIN_DIMENSION || $value > self::MAX_DIMENSION) {
            throw new \RuntimeException();
        }

        return $value;
    }

    /** Vollständiger Pfad einer Auflösungsfassung. */
    public function path(string $name, string $variant): string
    {
        return $this->basePath . $name . '-' . $variant . '.' . $this->extension;
    }

    /** Wert für das srcset-Attribut über alle konfigurierten Auflösungen. */
    public function srcset(string $name): string
    {
        $eintraege = [];
        foreach ($this->variants as $variant => $breite) {
            $eintraege[] = $this->path($name, $variant) . ' ' . $breite . 'w';
        }

        return implode(', ', $eintraege);
    }

    /**
     * Auszeichnung und Maße für ein Schlüsselwort.
     *
     * @return array{class:string,width:int,height:int,caption:bool}|null
     */
    public function kind(string $keyword): ?array
    {
        return $this->kinds[$keyword] ?? null;
    }
}
