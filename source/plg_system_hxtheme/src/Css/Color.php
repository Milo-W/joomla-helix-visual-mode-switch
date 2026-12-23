<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme\Css;

\defined('_JEXEC') or die;

/**
 * An immutable colour held as OKLCH (perceptual lightness, chroma, hue) plus alpha.
 */
final class Color
{
    private const NAMED = [
        'aliceblue' => 0xf0f8ff, 'antiquewhite' => 0xfaebd7, 'aqua' => 0x00ffff, 'aquamarine' => 0x7fffd4,
        'azure' => 0xf0ffff, 'beige' => 0xf5f5dc, 'bisque' => 0xffe4c4, 'black' => 0x000000, 'blanchedalmond'
        => 0xffebcd, 'blue' => 0x0000ff, 'blueviolet' => 0x8a2be2, 'brown' => 0xa52a2a, 'burlywood' =>
        0xdeb887, 'cadetblue' => 0x5f9ea0, 'chartreuse' => 0x7fff00, 'chocolate' => 0xd2691e, 'coral' =>
        0xff7f50, 'cornflowerblue' => 0x6495ed, 'cornsilk' => 0xfff8dc, 'crimson' => 0xdc143c, 'cyan' =>
        0x00ffff, 'darkblue' => 0x00008b, 'darkcyan' => 0x008b8b, 'darkgoldenrod' => 0xb8860b, 'darkgray' =>
        0xa9a9a9, 'darkgreen' => 0x006400, 'darkgrey' => 0xa9a9a9, 'darkkhaki' => 0xbdb76b, 'darkmagenta' =>
        0x8b008b, 'darkolivegreen' => 0x556b2f, 'darkorange' => 0xff8c00, 'darkorchid' => 0x9932cc, 'darkred'
        => 0x8b0000, 'darksalmon' => 0xe9967a, 'darkseagreen' => 0x8fbc8f, 'darkslateblue' => 0x483d8b,
        'darkslategray' => 0x2f4f4f, 'darkslategrey' => 0x2f4f4f, 'darkturquoise' => 0x00ced1, 'darkviolet' =>
        0x9400d3, 'deeppink' => 0xff1493, 'deepskyblue' => 0x00bfff, 'dimgray' => 0x696969, 'dimgrey' =>
        0x696969, 'dodgerblue' => 0x1e90ff, 'firebrick' => 0xb22222, 'floralwhite' => 0xfffaf0, 'forestgreen'
        => 0x228b22, 'fuchsia' => 0xff00ff, 'gainsboro' => 0xdcdcdc, 'ghostwhite' => 0xf8f8ff, 'gold' =>
        0xffd700, 'goldenrod' => 0xdaa520, 'gray' => 0x808080, 'green' => 0x008000, 'greenyellow' => 0xadff2f,
        'grey' => 0x808080, 'honeydew' => 0xf0fff0, 'hotpink' => 0xff69b4, 'indianred' => 0xcd5c5c, 'indigo'
        => 0x4b0082, 'ivory' => 0xfffff0, 'khaki' => 0xf0e68c, 'lavender' => 0xe6e6fa, 'lavenderblush' =>
        0xfff0f5, 'lawngreen' => 0x7cfc00, 'lemonchiffon' => 0xfffacd, 'lightblue' => 0xadd8e6, 'lightcoral'
        => 0xf08080, 'lightcyan' => 0xe0ffff, 'lightgoldenrodyellow' => 0xfafad2, 'lightgray' => 0xd3d3d3,
        'lightgreen' => 0x90ee90, 'lightgrey' => 0xd3d3d3, 'lightpink' => 0xffb6c1, 'lightsalmon' => 0xffa07a,
        'lightseagreen' => 0x20b2aa, 'lightskyblue' => 0x87cefa, 'lightslategray' => 0x778899,
        'lightslategrey' => 0x778899, 'lightsteelblue' => 0xb0c4de, 'lightyellow' => 0xffffe0, 'lime' =>
        0x00ff00, 'limegreen' => 0x32cd32, 'linen' => 0xfaf0e6, 'magenta' => 0xff00ff, 'maroon' => 0x800000,
        'mediumaquamarine' => 0x66cdaa, 'mediumblue' => 0x0000cd, 'mediumorchid' => 0xba55d3, 'mediumpurple'
        => 0x9370db, 'mediumseagreen' => 0x3cb371, 'mediumslateblue' => 0x7b68ee, 'mediumspringgreen' =>
        0x00fa9a, 'mediumturquoise' => 0x48d1cc, 'mediumvioletred' => 0xc71585, 'midnightblue' => 0x191970,
        'mintcream' => 0xf5fffa, 'mistyrose' => 0xffe4e1, 'moccasin' => 0xffe4b5, 'navajowhite' => 0xffdead,
        'navy' => 0x000080, 'oldlace' => 0xfdf5e6, 'olive' => 0x808000, 'olivedrab' => 0x6b8e23, 'orange' =>
        0xffa500, 'orangered' => 0xff4500, 'orchid' => 0xda70d6, 'palegoldenrod' => 0xeee8aa, 'palegreen' =>
        0x98fb98, 'paleturquoise' => 0xafeeee, 'palevioletred' => 0xdb7093, 'papayawhip' => 0xffefd5,
        'peachpuff' => 0xffdab9, 'peru' => 0xcd853f, 'pink' => 0xffc0cb, 'plum' => 0xdda0dd, 'powderblue' =>
        0xb0e0e6, 'purple' => 0x800080, 'rebeccapurple' => 0x663399, 'red' => 0xff0000, 'rosybrown' =>
        0xbc8f8f, 'royalblue' => 0x4169e1, 'saddlebrown' => 0x8b4513, 'salmon' => 0xfa8072, 'sandybrown' =>
        0xf4a460, 'seagreen' => 0x2e8b57, 'seashell' => 0xfff5ee, 'sienna' => 0xa0522d, 'silver' => 0xc0c0c0,
        'skyblue' => 0x87ceeb, 'slateblue' => 0x6a5acd, 'slategray' => 0x708090, 'slategrey' => 0x708090,
        'snow' => 0xfffafa, 'springgreen' => 0x00ff7f, 'steelblue' => 0x4682b4, 'tan' => 0xd2b48c, 'teal' =>
        0x008080, 'thistle' => 0xd8bfd8, 'tomato' => 0xff6347, 'turquoise' => 0x40e0d0, 'violet' => 0xee82ee,
        'wheat' => 0xf5deb3, 'white' => 0xffffff, 'whitesmoke' => 0xf5f5f5, 'yellow' => 0xffff00,
        'yellowgreen' => 0x9acd32,
    ];

    public function __construct(
        public readonly float $l,
        public readonly float $c,
        public readonly float $h,
        public readonly float $a = 1.0
    ) {
    }

    /** @return string[] */
    public static function names(): array
    {
        return array_keys(self::NAMED);
    }

    /**
     * Parse hex, rgb(), hsl() and named colours. Returns null for anything else.
     */
    public static function parse(string $value): ?self
    {
        $value = strtolower(trim($value));

        if (isset(self::NAMED[$value])) {
            $n = self::NAMED[$value];

            return self::fromRgb($n >> 16 & 255, $n >> 8 & 255, $n & 255);
        }

        if (preg_match('/^#([0-9a-f]{3,8})$/', $value, $m)) {
            $hex = $m[1];

            if (\strlen($hex) === 3 || \strlen($hex) === 4) {
                $hex = implode('', array_map(static fn ($x) => $x . $x, str_split($hex)));
            }

            if (\strlen($hex) !== 6 && \strlen($hex) !== 8) {
                return null;
            }

            $p = array_map('hexdec', str_split($hex, 2));

            return self::fromRgb($p[0], $p[1], $p[2], isset($p[3]) ? $p[3] / 255 : 1.0);
        }

        if (!preg_match('/^(rgb|hsl)a?\(([^()]+)\)$/', $value, $m)) {
            return null;
        }

        $p = preg_split('/[\s,\/]+/', trim($m[2]));

        if (\count($p) < 3 || \count($p) > 4) {
            return null;
        }

        foreach ($p as $part) {
            if (!preg_match('/^[+-]?(\d+\.?\d*|\.\d+)(%|deg)?$/', $part)) {
                return null;
            }
        }

        $alpha = 1.0;

        if (isset($p[3])) {
            $alpha = str_ends_with($p[3], '%') ? (float) $p[3] / 100 : (float) $p[3];
        }

        if ($m[1] === 'rgb') {
            $rgb = array_map(static fn ($x) => str_ends_with($x, '%') ? (float) $x * 2.55 : (float) $x, \array_slice($p, 0, 3));

            return self::fromRgb($rgb[0], $rgb[1], $rgb[2], $alpha);
        }

        $h = fmod(fmod((float) $p[0], 360) + 360, 360);
        $s = (float) $p[1] / 100;
        $l = (float) $p[2] / 100;
        $f = static function (int $n) use ($h, $s, $l): float {
            $k = fmod($n + $h / 30, 12);

            return 255 * ($l - $s * min($l, 1 - $l) * max(-1, min($k - 3, 9 - $k, 1)));
        };

        return self::fromRgb($f(0), $f(8), $f(4), $alpha);
    }

    public static function fromRgb(float $r, float $g, float $b, float $alpha = 1.0): self
    {
        [$r, $g, $b] = array_map(static function ($v) {
            $v = max(0, min(255, $v)) / 255;

            return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, [$r, $g, $b]);

        $l = (0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b) ** (1 / 3);
        $m = (0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b) ** (1 / 3);
        $s = (0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b) ** (1 / 3);

        $A = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
        $B = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;

        return new self(
            0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
            sqrt($A * $A + $B * $B),
            atan2($B, $A),
            max(0.0, min(1.0, $alpha))
        );
    }

    public function with(?float $l = null, ?float $c = null, ?float $a = null): self
    {
        return new self($l ?? $this->l, $c ?? $this->c, $this->h, $a ?? $this->a);
    }

    /**
     * Mix towards another colour. 0 gives this colour, 1 gives the other one.
     */
    public function mix(self $to, float $t): self
    {
        $t  = max(0.0, min(1.0, $t));
        $a1 = $this->c * cos($this->h);
        $b1 = $this->c * sin($this->h);
        $A  = $a1 + ($to->c * cos($to->h) - $a1) * $t;
        $B  = $b1 + ($to->c * sin($to->h) - $b1) * $t;

        return new self($this->l + ($to->l - $this->l) * $t, sqrt($A * $A + $B * $B), atan2($B, $A), $this->a);
    }

    /** @return float[] Linear light RGB, possibly outside 0..1. */
    private function linear(float $c): array
    {
        $A = $c * cos($this->h);
        $B = $c * sin($this->h);
        $l = ($this->l + 0.3963377774 * $A + 0.2158037573 * $B) ** 3;
        $m = ($this->l - 0.1055613458 * $A - 0.0638541728 * $B) ** 3;
        $s = ($this->l - 0.0894841775 * $A - 1.2914855480 * $B) ** 3;

        return [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];
    }

    /** @return int[] sRGB 0..255, with chroma reduced until the colour fits. */
    public function rgb(): array
    {
        $c   = $this->c;
        $rgb = $this->linear($c);

        for ($i = 0; $i < 24 && (min($rgb) < -0.0005 || max($rgb) > 1.0005); $i++) {
            $c *= 0.9;
            $rgb = $this->linear($c);
        }

        return array_map(static function ($v) {
            $v = max(0, min(1, $v));

            return (int) round(255 * ($v <= 0.0031308 ? $v * 12.92 : 1.055 * $v ** (1 / 2.4) - 0.055));
        }, $rgb);
    }

    public function css(): string
    {
        $rgb = $this->rgb();

        if ($this->a >= 1) {
            return \sprintf('#%02x%02x%02x', ...$rgb);
        }

        return 'rgba(' . implode(',', $rgb) . ',' . round($this->a, 3) . ')';
    }

    public function luminance(): float
    {
        $f = array_map(static function ($v) {
            $v /= 255;

            return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, $this->rgb());

        return 0.2126 * $f[0] + 0.7152 * $f[1] + 0.0722 * $f[2];
    }

    /**
     * WCAG contrast ratio, ignoring alpha.
     */
    public function contrast(self $other): float
    {
        $a = $this->luminance();
        $b = $other->luminance();

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /**
     * Move lightness away from the given colour until the contrast ratio is reached.
     */
    public function ensure(self $against, float $ratio): self
    {
        $white = new self(1, 0, 0);
        $black = new self(0, 0, 0);
        $step  = $against->contrast($white) >= $against->contrast($black) ? 0.01 : -0.01;
        $color = $this;

        while ($color->contrast($against) < $ratio && $color->l + $step >= 0 && $color->l + $step <= 1) {
            $color = $color->with($color->l + $step);
        }

        return $color;
    }

    public function hueDistance(self $other): float
    {
        $d = abs($this->h - $other->h);

        return min($d, 2 * M_PI - $d);
    }
}
