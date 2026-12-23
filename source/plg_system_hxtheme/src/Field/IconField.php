<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme\Field;

use Hx\Plugin\System\HxTheme\Settings;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * Upload field for one switch icon, with a preview.
 */
final class IconField extends FormField
{
    protected $type = 'Icon';

    protected function getInput()
    {
        $theme = (string) $this->element['theme'];
        $value = Settings::isIconPath((string) $this->value) ? (string) $this->value : '';
        $e     = static fn ($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
        $url   = 'index.php?option=com_ajax&group=system&plugin=hxtheme&format=json&theme=' . $theme;

        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->useStyle('fontawesome')
            ->registerAndUseScript('plg_system_hxtheme.admin', 'plg_system_hxtheme/admin.js', [], ['defer' => true], ['core']);

        return '<div class="hx-icon-field d-flex align-items-center gap-3 flex-wrap" data-url="' . $e($url) . '" data-token="' . $e(Session::getFormToken()) . '" data-root="' . $e(Uri::root()) . '"'
            . ' data-error="' . $e(Text::_('PLG_SYSTEM_HXTHEME_ERROR_UPLOAD')) . '">'
            . '<span class="border rounded d-inline-flex align-items-center justify-content-center bg-white text-dark" style="width:3rem;height:3rem">'
            . '<img alt="" style="max-width:1.75rem;max-height:1.75rem"' . ($value ? ' src="' . $e(Uri::root() . $value) . '"' : ' hidden') . '>'
            . '<span class="fa-solid ' . Settings::ICONS[$theme] . ' fs-4" aria-hidden="true"' . ($value ? ' hidden' : '') . '></span></span>'
            . '<input type="hidden" name="' . $e($this->name) . '" value="' . $e($value) . '">'
            . '<input type="file" class="form-control w-auto" id="' . $e($this->id) . '" accept=".svg,.png,.jpg,.jpeg,.gif,.webp">'
            . '<button type="button" class="btn btn-secondary"' . ($value ? '' : ' hidden') . '>'
            . $e(Text::_('PLG_SYSTEM_HXTHEME_ICON_RESET')) . '</button>'
            . '<span role="status" class="w-100 small"></span></div>';
    }

    public function filter($value, $group = null, ?\Joomla\Registry\Registry $input = null)
    {
        return Settings::isIconPath((string) $value) ? (string) $value : '';
    }
}
