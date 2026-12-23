<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme\Css;

\defined('_JEXEC') or die;

/**
 * Reads ordinary CSS and writes a colour-only copy of it for a theme.
 *
 * Every rule that touches colour is repeated, scoped with :where() so that its
 * specificity does not change. Loaded after the original CSS, the copy wins by
 * order alone and the site's own cascade keeps working.
 */
final class Generator
{
    private const URL = 'url\((?:"[^"]*"|\'[^\']*\'|[^)"\']*)\)';

    /** At-rules whose content is never repeated. */
    private const SKIP = ['font-face', 'keyframes', '-webkit-keyframes', '-moz-keyframes', '-o-keyframes', 'page', 'property',
        'counter-style', 'font-feature-values', 'view-transition', 'position-try'];

    /** Elements that draw a shape with their background, such as the bars of a menu icon. */
    private const GLYPH = '/burger|hamburger|progress-bar|toggler-icon|spinner|separator-line/i';

    private static ?string $colorPattern = null;

    /** @var array<string, string> Colour variables with no recognisable job, resolved where they are used. */
    private array $vars = [];

    /**
     * Parse CSS into a tree. A node is [prelude, declarations[], children[]].
     */
    public static function parse(string $css): array
    {
        $css  = preg_replace('~/\*.*?\*/~s', '', $css) ?? '';
        $root = ['', [], []];
        // References to the open nodes, innermost last.
        $stack = [&$root];
        $depth = 0;
        $len   = \strlen($css);
        $buf   = '';
        $paren = 0;

        for ($i = 0; $i < $len;) {
            $n = strcspn($css, "\"'(){};\\", $i);
            $buf .= substr($css, $i, $n);
            $i += $n;

            if ($i >= $len) {
                break;
            }

            $ch = $css[$i];

            if ($ch === '\\') {
                $buf .= substr($css, $i, 2);
                $i += 2;
                continue;
            }

            if ($ch === '"' || $ch === "'") {
                $end = $i + 1;

                while ($end < $len && $css[$end] !== $ch) {
                    $end += $css[$end] === '\\' ? 2 : 1;
                }

                $buf .= substr($css, $i, $end - $i + 1);
                $i = $end + 1;
                continue;
            }

            $i++;

            if ($ch === '(') {
                $paren++;
                $buf .= $ch;

                // An unquoted url() may hold any character, a data URI for example.
                if (preg_match('/\burl\($/i', $buf) && preg_match('/\G\s*[^"\'\s]/', $css, $m, 0, $i)) {
                    $end = strpos($css, ')', $i);
                    $end = $end === false ? $len : $end;
                    $buf .= substr($css, $i, $end - $i);
                    $i = $end;
                }
            } elseif ($ch === ')') {
                $paren = max(0, $paren - 1);
                $buf .= $ch;
            } elseif ($paren) {
                $buf .= $ch;
            } elseif ($ch === '{') {
                $stack[$depth][2][] = [trim($buf), [], []];
                $stack[$depth + 1]  = &$stack[$depth][2][array_key_last($stack[$depth][2])];
                $depth++;
                $buf = '';
            } else {
                if (trim($buf) !== '') {
                    $stack[$depth][1][] = trim($buf);
                }

                $buf = '';

                if ($ch === '}' && $depth > 0) {
                    unset($stack[$depth]);
                    $depth--;
                }
            }
        }

        return $root;
    }

    /**
     * Remember colour variables that need resolving where they are used.
     */
    public function collectVars(array $node): void
    {
        foreach ($node[1] as $decl) {
            if (!str_starts_with($decl, '--') || !str_contains($decl, ':')) {
                continue;
            }

            [$prop, $value] = array_map('trim', explode(':', $decl, 2));

            if (
                self::role($prop) === null && !isset($this->vars[$prop])
                && (preg_match('/^\d+\s*,\s*\d+\s*,\s*\d+$/', $value) || Color::parse($value))
            ) {
                $this->vars[$prop] = $value;
            }
        }

        foreach ($node[2] as $child) {
            if ($child[0] === '' || $child[0][0] === '@' || preg_match('/(^|,)\s*(:root|html|body)\b/', $child[0])) {
                $this->collectVars($child);
            }
        }
    }

    public function vars(): array
    {
        return $this->vars;
    }

    public function setVars(array $vars): void
    {
        $this->vars = $vars;
    }

    public function generate(array $node, Palette $palette): string
    {
        return $this->children($node, $palette, false);
    }

    private function children(array $node, Palette $palette, bool $nested): string
    {
        $out = '';

        foreach ($node[2] as $child) {
            $prelude = $child[0];

            if ($prelude !== '' && $prelude[0] === '@') {
                $name = strtolower(preg_match('/^@([\w-]+)/', $prelude, $m) ? $m[1] : '');

                if (
                    \in_array($name, self::SKIP, true)
                    || ($name === 'media' && preg_match('/prefers-color-scheme|forced-colors|\bprint\b/i', $prelude))
                ) {
                    continue;
                }

                // Layers are dropped: the copy has to win over the original wherever that was.
                $inner = ($nested ? $this->declarations($child, $palette) : '') . $this->children($child, $palette, $nested);
                $out .= $inner === '' ? '' : ($name === 'layer' ? $inner : $prelude . '{' . $inner . '}');
                continue;
            }

            $inner = $this->declarations($child, $palette) . $this->children($child, $palette, true);

            if ($inner !== '') {
                $out .= ($nested ? $prelude : self::scope($prelude, $palette->name)) . '{' . $inner . '}';
            }
        }

        return $out;
    }

    private static function scope(string $prelude, string $theme): string
    {
        $where = ':where([data-hx-theme=' . $theme . '])';

        return implode(',', array_map(static function ($selector) use ($where) {
            $selector = trim($selector);

            if (preg_match('/^(:root|html)(?![\w-])/i', $selector, $m)) {
                return $m[1] . $where . substr($selector, \strlen($m[1]));
            }

            // A class on <html>, as in ".sp-comingsoon body".
            if (preg_match('/^[.#:\[][^\s>]*[\s>]+body\b/', $selector)) {
                return $where . $selector;
            }

            return $where . ' ' . $selector;
        }, self::split($prelude, ',')));
    }

    /**
     * Split on a character, ignoring anything in brackets or quotes.
     */
    private static function split(string $value, string $separator): array
    {
        preg_match_all('/(?:"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|\\\\.|(\((?:[^()]++|(?1))*\))|\[[^\]]*\]|[^' . $separator . '])+/s', $value, $m);

        return $m[0] ?: [$value];
    }

    private static function role(string $prop): ?string
    {
        $prop = strtolower($prop);

        return match (true) {
            str_contains($prop, 'shadow')                               => 'shadow',
            (bool) preg_match('/border|outline|divider/', $prop)        => 'border',
            (bool) preg_match('/(^|-)(bg|background)(-|$)|surface/', $prop) => 'bg',
            (bool) preg_match('/colou?r|fill|stroke|link|text/', $prop) => 'text',
            default                                                     => null,
        };
    }

    private function declarations(array $node, Palette $palette): string
    {
        $out    = [];
        $pairs  = [];
        $glyph  = (bool) preg_match(self::GLYPH, $node[0]);

        foreach ($node[1] as $decl) {
            if (preg_match('/^(?:max-)?(?:height|width)\s*:\s*([\d.]+)px/', $decl, $m) && (float) $m[1] > 0 && (float) $m[1] <= 4) {
                $glyph = true;
            }
        }

        foreach ($node[1] as $decl) {
            if (!str_contains($decl, ':') || $decl[0] === '@') {
                continue;
            }

            [$prop, $value] = array_map('trim', explode(':', $decl, 2));
            $important      = '';

            if (preg_match('/\s*!\s*important$/i', $value, $m)) {
                $value     = substr($value, 0, -\strlen($m[0]));
                $important = '!important';
            }

            if (!str_starts_with($prop, '--')) {
                $prop = strtolower($prop);
            }

            foreach ($this->convert($prop, $value, $palette, $glyph) as [$p, $v, $role]) {
                unset($out[$p]);
                $out[$p] = [$v, $important];

                if ($role && preg_match('/^(.*?)(color|bg|background-color|background)$/', $p, $m)) {
                    // Pair up color with background, and --x-color with --x-bg.
                    $pairs[$m[1]][$role === 'bg' ? 'bg' : 'text'] = [$p, Color::parse($this->resolve($value)), Color::parse($v)];
                }
            }
        }

        foreach ($pairs as $pair) {
            if ($palette->isStrict() || !isset($pair['bg'], $pair['text'])) {
                continue;
            }

            [, $bgOld, $bgNew]         = $pair['bg'];
            [$prop, $textOld, $textNew] = $pair['text'];

            if ($bgOld && $bgNew && $textOld && $textNew && min($bgOld->a, $bgNew->a, $textOld->a, $textNew->a) >= 1) {
                $out[$prop][0] = $palette->pair($textNew, $bgNew, $textOld->contrast($bgOld))->css();
            }
        }

        $css = '';

        foreach ($out as $prop => [$value, $important]) {
            $css .= $prop . ':' . $value . $important . ';';
        }

        return rtrim($css, ';') . ($css !== '' && $node[2] ? ';' : '');
    }

    /**
     * @return array<array{0: string, 1: string, 2: ?string}> Property, value and role.
     */
    private function convert(string $prop, string $value, Palette $palette, bool $glyph): array
    {
        if (str_starts_with($prop, '--')) {
            return $this->convertVariable($prop, $value, $palette);
        }

        $bg = $glyph ? 'text' : 'bg';

        switch ($prop) {
            case 'color':
            case 'fill':
            case 'stroke':
            case 'caret-color':
            case 'text-decoration-color':
            case '-webkit-text-fill-color':
                return [[$prop, $this->colors($value, 'text', $palette), 'text']];

            case 'background-color':
                return [[$prop, $this->colors($value, $bg, $palette), $glyph ? null : 'bg']];

            case 'background-image':
                $image = $this->image($value, $bg, $palette);

                return $image === null ? [] : [[$prop, $image, null]];

            case 'background':
                return $this->background($value, $bg, $palette);

            case 'box-shadow':
            case 'text-shadow':
                return [[$prop, $this->colors($value, 'shadow', $palette), null]];
        }

        if (preg_match('/^(?:border(?:-(?:top|right|bottom|left|block|inline)(?:-(?:start|end))?)?|outline|column-rule)(-color)?$/', $prop, $m)) {
            if (isset($m[1])) {
                return [[$prop, $this->colors($value, 'border', $palette), null]];
            }

            if (preg_match('/^(0|none|inherit|initial|unset)\b/i', $value) || preg_match('/^var\([^()]*\)$/', $value)) {
                return [];
            }

            $color = $this->findColor($value);

            return [[$prop . '-color', $color === null ? 'currentcolor' : $this->colors($color, 'border', $palette), null]];
        }

        return [];
    }

    private function background(string $value, string $role, Palette $palette): array
    {
        if (preg_match('/^(inherit|initial|unset|revert|revert-layer)$/i', $value)) {
            return [['background', $value, null]];
        }

        // One variable may hold a colour or an image, so it is repeated as it is.
        if (preg_match('/^var\((--[\w-]+)[^()]*\)$/', $value, $m) && !isset($this->vars[$m[1]])) {
            return [['background', $value, null]];
        }

        $layers = self::split($value, ',');
        $rest   = preg_replace('/' . self::URL . '|[\w-]*gradient(\((?:[^()]++|(?1))*\))/i', '', end($layers));
        $color  = $this->findColor($rest);
        $out    = [['background-color', $color === null ? 'transparent' : $this->colors($color, $role, $palette), $role === 'bg' ? 'bg' : null]];

        preg_match_all('/' . self::URL . '|[\w-]*gradient(\((?:[^()]++|(?1))*\))/i', $value, $images);
        $image = $images[0] ? $this->image(implode(',', $images[0]), $role, $palette) : 'none';

        if ($image !== null) {
            $out[] = ['background-image', $image, null];
        }

        return $out;
    }

    /**
     * Gradients and embedded SVG icons are recoloured. Photos stay, except in high
     * contrast, where text over a photo cannot be guaranteed to be readable.
     */
    private function image(string $value, string $role, Palette $palette): ?string
    {
        if (preg_match('/' . self::URL . '/i', preg_replace('/url\(\s*["\']?data:image\/svg[^)]*\)/i', '', $value))) {
            return $palette->isStrict() ? 'none' : null;
        }

        if ($palette->isStrict() && stripos($value, 'gradient') !== false) {
            return 'none';
        }

        return $this->colors($value, $role, $palette);
    }

    private function convertVariable(string $prop, string $value, Palette $palette): array
    {
        $role = self::role($prop);

        if ($role === null) {
            // An icon kept in a variable.
            return stripos($value, 'url(') === 0 && stripos($value, 'data:image/svg') !== false
                ? [[$prop, $this->colors($value, 'text', $palette), null]]
                : [];
        }

        if ($role === 'bg' && preg_match(self::GLYPH, $prop)) {
            return [[$prop, $this->colors($value, 'border', $palette), null]];
        }

        if ($palette->isStrict() && $role === 'text' && preg_match(self::GLYPH, $prop)) {
            return [[$prop, $palette->background()->css(), null]];
        }

        if (preg_match('/^(\d+)\s*,\s*(\d+)\s*,\s*(\d+)$/', $value, $m)) {
            $color = $palette->map(Color::fromRgb((int) $m[1], (int) $m[2], (int) $m[3]), $role);

            return [[$prop, implode(',', $color->rgb()), null]];
        }

        if (stripos($value, 'url(') !== false && stripos($value, 'data:image/svg') === false) {
            return [];
        }

        $new = $this->colors($value, $role, $palette);

        // Names such as --text-size are not colours. Repeat only what is or refers to one.
        return $new !== $value || $this->findColor($value) !== null ? [[$prop, $new, $role]] : [];
    }

    private static function pattern(): string
    {
        if (self::$colorPattern === null) {
            $number = '[+-]?[\d.]+(?:%|deg)?';

            self::$colorPattern = '(?<![\w#-])(?:#[0-9a-f]{3,8}(?![\w-])'
                . '|(?:rgb|hsl)a?\(\s*' . $number . '(?:[\s,\/]+' . $number . '){2,3}\s*\)'
                . '|(?:' . implode('|', Color::names()) . ')(?![\w-]|\())';
        }

        return self::$colorPattern;
    }

    /**
     * The first colour in a shorthand: a literal, a keyword or a variable.
     */
    private function findColor(string $value): ?string
    {
        $value = $this->resolve($value);

        if (
            preg_match('/(?:rgb|hsl)a?(\((?:[^()]++|(?1))*\))/i', $value, $m) || preg_match('/' . self::pattern() . '/i', $value, $m)
            || preg_match('/(?<![\w-])(transparent|currentcolor)(?![\w-])/i', $value, $m)
        ) {
            return $m[0];
        }

        // In "var(--width) solid var(--color)" the colour comes last.
        if (preg_match_all('/var(\((?:[^()]++|(?1))*\))/i', $value, $m)) {
            $last = end($m[0]);

            return preg_match('/width|size|style|radius|opacity/i', $last) ? null : $last;
        }

        return null;
    }

    /**
     * Put the value in place of variables whose name does not say what they are for.
     */
    private function resolve(string $value): string
    {
        if (!str_contains($value, 'var(')) {
            return $value;
        }

        return preg_replace_callback(
            '/var\(\s*(--[\w-]+)\s*(?:,[^()]*)?\)/',
            fn ($m) => $this->vars[$m[1]] ?? $m[0],
            $value
        );
    }

    private function colors(string $value, string $role, Palette $palette): string
    {
        $value = $this->resolve($value);
        $parts = preg_split('/(' . self::URL . ')/i', $value, -1, PREG_SPLIT_DELIM_CAPTURE);

        foreach ($parts as $i => &$part) {
            if ($i % 2) {
                if (stripos($part, 'data:image/svg') !== false) {
                    // Icons are drawn with text colours.
                    $part = preg_replace_callback('/%23([0-9a-f]{6}|[0-9a-f]{3})(?![0-9a-f])/i', static function ($m) use ($palette) {
                        $color = Color::parse('#' . $m[1]);

                        return '%23' . substr($palette->map($color, 'text')->css(), 1);
                    }, $part);
                }

                continue;
            }

            // rgba(1,2,3,var(--opacity)) keeps its opacity.
            $part = preg_replace_callback(
                '/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*,\s*(var\([^()]*\))\s*\)/i',
                static function ($m) use ($role, $palette) {
                    $color = $palette->map(Color::fromRgb((int) $m[1], (int) $m[2], (int) $m[3]), $role);

                    return $color->a <= 0 ? 'transparent' : "\x01" . implode(',', $color->rgb()) . ',' . $m[4] . ')';
                },
                $part
            );

            $part = preg_replace_callback('/' . self::pattern() . '/i', static function ($m) use ($role, $palette) {
                $color = Color::parse($m[0]);

                return $color ? $palette->map($color, $role)->css() : $m[0];
            }, $part);

            $part = str_replace("\x01", 'rgba(', $part);
        }

        return implode('', $parts);
    }
}
