<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme\Field;

use Hx\Plugin\System\HxTheme\Settings;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * One row of labels for every content language of the site.
 */
final class LabelsField extends FormField
{
    protected $type = 'Labels';

    protected function getInput()
    {
        $e      = static fn ($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
        $values = json_decode(json_encode($this->value ?: []), true) ?: [];
        $themes = array_keys(Settings::ICONS);
        $html   = '<div class="table-responsive"><table class="table"><thead><tr><th scope="col">' . $e(Text::_('JGRID_HEADING_LANGUAGE')) . '</th>';

        foreach ($themes as $theme) {
            $html .= '<th scope="col">' . $e(Text::_('PLG_SYSTEM_HXTHEME_THEME_' . $theme)) . '</th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach (LanguageHelper::getContentLanguages([0, 1], false) as $tag => $content) {
            // The word used when a box is left empty.
            $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $language->load('mod_hxtheme', JPATH_SITE) || $language->load('mod_hxtheme', JPATH_SITE . '/modules/mod_hxtheme');

            $html .= '<tr><th scope="row">' . $e($content->title)
                . (str_contains($content->title, $tag) ? '' : ' <span class="small text-muted">' . $e($tag) . '</span>') . '</th>';

            foreach ($themes as $theme) {
                $html .= '<td><input type="text" maxlength="60" size="8" class="form-control w-100" style="min-width:6rem" name="' . $e($this->name . '[' . $tag . '][' . $theme . ']') . '"'
                    . ' value="' . $e($values[$tag][$theme] ?? '') . '"'
                    . ' placeholder="' . $e($language->_('MOD_HXTHEME_LABEL_' . strtoupper($theme))) . '"'
                    . ' aria-label="' . $e($content->title . ', ' . Text::_('PLG_SYSTEM_HXTHEME_THEME_' . $theme)) . '"></td>';
            }

            $html .= '</tr>';
        }

        return $html . '</tbody></table></div>';
    }
}
