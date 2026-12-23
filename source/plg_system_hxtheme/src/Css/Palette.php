<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme\Css;

\defined('_JEXEC') or die;

/**
 * Decides what one colour becomes in a theme, based on the job it does.
 *
 * Roles: bg (surfaces), text (text and thin glyphs drawn with a background), border, shadow.
 */
final class Palette
{
    private readonly Color $ref;

    private readonly bool $isDark;

    /**
     * @param   string  $name    Theme name used in the data-hx-theme attribute.
     * @param   Color   $bg      Page background.
     * @param   Color   $text    Page text.
     * @param   ?Color  $accent  Replacement for the site's brand colour. Null keeps the brand hue.
     * @param   ?Color  $brand   The site's own brand (link) colour.
     * @param   bool    $strict  Two colours only, for high contrast.
     */
    public function __construct(
        public readonly string $name,
        private readonly Color $bg,
        private readonly Color $text,
        private readonly ?Color $accent = null,
        private readonly ?Color $brand = null,
        private readonly bool $strict = false
    ) {
        $this->isDark = $bg->luminance() < $text->luminance();
        // Text must stay readable on raised surfaces too, not only on the page background.
        $this->ref = $bg->mix($text, 0.12);
    }

    public function isDark(): bool
    {
        return $this->isDark;
    }

    public function isStrict(): bool
    {
        return $this->strict;
    }

    public function background(): Color
    {
        return $this->bg;
    }

    public function foreground(): Color
    {
        return $this->text;
    }

    public function map(Color $c, string $role): Color
    {
        if ($c->a <= 0) {
            return $c;
        }

        if ($this->strict) {
            return match ($role) {
                'bg'     => $c->a < 0.3 ? $this->bg->with(a: 0.0) : $this->bg->with(a: $c->a),
                'shadow' => $c->with(a: 0.0),
                default  => $this->text,
            };
        }

        return match ($role) {
            'bg'     => $this->surface($c),
            'text'   => $this->ink($c),
            'border' => $this->line($c),
            default  => $c,
        };
    }

    /**
     * Restore the contrast a text and background pair had before, up to the WCAG AA level.
     */
    public function pair(Color $text, Color $bg, float $before): Color
    {
        return $text->ensure($bg, min(4.5, $before));
    }

    private function isBrand(Color $c): bool
    {
        return $this->accent && $this->brand && $c->c > 0.07 && $this->brand->c > 0.04 && $c->hueDistance($this->brand) < 0.12;
    }

    private function surface(Color $c): Color
    {
        $pale = $c->l > 0.6 && $c->c < 0.12;

        if ($c->a < 1 && !$pale) {
            // A faint dark tint (striped rows, hover) becomes a faint light one. Overlays stay.
            return $this->isDark && $c->a <= 0.15 && $c->c < 0.05 ? $this->text->with(a: $c->a) : $c;
        }

        if ($c->a < 0.15) {
            return $c;
        }

        if ($pale) {
            $base = $this->bg->mix($this->text, (1 - $c->l) * 0.65);

            // Keep the tint of coloured surfaces such as message boxes.
            return $c->c > 0.012
                ? new Color($base->l + ($this->isDark ? 0.05 : -0.02), min($c->c, 0.06), $c->h, $c->a)
                : $base->with(a: $c->a);
        }

        if ($c->c < 0.05 && $this->isDark && $this->accent) {
            // Dark bars and footers follow the chosen background instead of staying grey.
            return $c->l < 0.4 ? $this->bg->with($this->bg->l * 0.8, a: $c->a) : $this->bg->mix($this->text, 0.2);
        }

        if ($c->c < 0.05) {
            return $this->isDark ? $c->with(min($c->l, 0.45)) : $c;
        }

        $out     = $this->isBrand($c) ? $this->accent : $c;
        $against = $this->isDark ? $this->text : new Color(1, 0, 0);

        return $out->contrast($against) < 4.5 ? $this->darken($out, $against) : $out;
    }

    private function darken(Color $c, Color $against): Color
    {
        while ($c->l > 0.15 && $c->contrast($against) < 4.5) {
            $c = $c->with($c->l - 0.01);
        }

        return $c;
    }

    private function ink(Color $c): Color
    {
        if ($c->a < 1) {
            return $c->l < 0.6 ? $this->text->with(a: max($c->a, 0.7)) : $c;
        }

        if ($c->c < 0.05) {
            return $c->l >= 0.75
                ? $c
                : $this->text->mix($this->bg, max(0, $c->l - 0.3) * 0.6)->ensure($this->ref, 4.5);
        }

        if ($this->isBrand($c)) {
            return $this->accent->ensure($this->ref, 4.5);
        }

        return $this->isDark || $c->l < 0.75 ? $c->ensure($this->ref, 4.5) : $c;
    }

    private function line(Color $c): Color
    {
        if ($c->a < 1) {
            return $c->l < 0.6 ? $this->text->with(a: max($c->a, 0.15)) : $c;
        }

        if ($c->c < 0.05) {
            if ($c->l > 0.6) {
                return $this->bg->mix($this->text, 0.16 + (1 - $c->l) * 0.5);
            }

            return $this->isDark ? $this->bg->mix($this->text, 0.45) : $c;
        }

        if ($c->l > 0.6 && $c->c < 0.12) {
            return new Color($this->isDark ? $this->bg->l + 0.22 : $c->l, $c->c, $c->h);
        }

        return $this->isBrand($c) ? $this->accent : $c;
    }
}
