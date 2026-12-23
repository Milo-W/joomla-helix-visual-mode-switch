<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme;

use Hx\Plugin\System\HxTheme\Css\Color;
use Hx\Plugin\System\HxTheme\Css\Palette;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Reads the plugin options. Shared by the plugin and the switch module.
 */
final class Settings
{
    public const ICON_FOLDER = 'images/hxtheme';

    /** Themes in the order the switch shows them, with the Font Awesome icon that Joomla ships. */
    public const ICONS = [
        'light'    => 'fa-sun',
        'dark'     => 'fa-moon',
        'contrast' => 'fa-circle-half-stroke',
        'custom'   => 'fa-palette',
    ];

    private const SCHEMES = [
        'yellow-black' => ['#ffff00', '#000000'],
        'black-yellow' => ['#000000', '#ffff00'],
        'white-black'  => ['#ffffff', '#000000'],
    ];

    public function __construct(private readonly Registry $params)
    {
    }

    /** @return string[] Themes a visitor can choose, starting with light. */
    public function themes(): array
    {
        $themes = ['light'];

        foreach (['dark' => 1, 'contrast' => 1, 'custom' => 0] as $theme => $default) {
            if ($this->params->get('enable_' . $theme, $default)) {
                $themes[] = $theme;
            }
        }

        return $themes;
    }

    public function defaultTheme(): string
    {
        $default = (string) $this->params->get('default_theme', 'light');

        return $default === 'auto' || \in_array($default, $this->themes(), true) ? $default : 'light';
    }

    /** @return Palette[] */
    public function palettes(?Color $brand): array
    {
        $palettes = [];

        foreach ($this->themes() as $theme) {
            if ($theme === 'dark') {
                $palettes[] = new Palette('dark', Color::parse('#181818'), Color::parse('#e9eaec'), null, $brand);
            } elseif ($theme === 'contrast') {
                [$text, $bg] = self::SCHEMES[$this->params->get('contrast_scheme')] ?? self::SCHEMES['yellow-black'];
                $palettes[]  = new Palette('contrast', Color::parse($bg), Color::parse($text), strict: true);
            } elseif ($theme === 'custom') {
                $bg         = $this->color('custom_bg', '#1b2430');
                $text       = $this->color('custom_text', '#f2f4f7')->ensure($bg, 4.5);
                $palettes[] = new Palette('custom', $bg, $text, $this->color('custom_accent', '#ffb454'), $brand);
            }
        }

        return $palettes;
    }

    private function color(string $name, string $default): Color
    {
        return Color::parse((string) $this->params->get($name, $default)) ?? Color::parse($default);
    }

    public function display(): string
    {
        $display = (string) $this->params->get('display', 'icon_label');

        return \in_array($display, ['icon_label', 'icon', 'label'], true) ? $display : 'icon_label';
    }

    /**
     * The label typed for a language, or an empty string.
     */
    public function label(string $theme, string $language): string
    {
        $labels = (array) $this->params->get('labels', []);
        $row    = (array) ($labels[$language] ?? []);

        return trim((string) ($row[$theme] ?? ''));
    }

    /**
     * Site-relative path of an uploaded icon, or an empty string.
     */
    public function icon(string $theme): string
    {
        $path = (string) $this->params->get('icon_' . $theme, '');

        return self::isIconPath($path) && is_file(JPATH_ROOT . '/' . $path) ? $path : '';
    }

    public static function isIconPath(string $path): bool
    {
        return (bool) preg_match('~^' . self::ICON_FOLDER . '/[a-z0-9-]+\.(svg|png)$~', $path);
    }

    /** Whether uploaded SVG icons take the text colour. */
    public function tintIcons(): bool
    {
        return (bool) $this->params->get('icon_tint', 1);
    }

    public function cssClass(): string
    {
        return trim(preg_replace('/[^\w\s-]/', '', (string) $this->params->get('css_class', '')));
    }
}
