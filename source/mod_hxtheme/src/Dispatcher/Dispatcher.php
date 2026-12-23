<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Module\HxTheme\Site\Dispatcher;

use Hx\Plugin\System\HxTheme\Settings;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Shows the switch. Everything it needs comes from the plugin options.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData(): array|false
    {
        $data   = parent::getLayoutData();
        $plugin = PluginHelper::getPlugin('system', 'hxtheme');

        // Without the plugin the buttons would do nothing.
        if (!$data || !$plugin || !class_exists(Settings::class)) {
            return false;
        }

        $settings = new Settings(new Registry($plugin->params));
        $language = $this->getApplication()->getLanguage()->getTag();
        $themes   = [];

        foreach ($settings->themes() as $theme) {
            $icon = $settings->icon($theme);

            $themes[$theme] = [
                'label' => $settings->label($theme, $language) ?: Text::_('MOD_HXTHEME_LABEL_' . strtoupper($theme)),
                'image' => $icon === '' ? '' : Uri::root(true) . '/' . $icon,
                'tint'  => str_ends_with($icon, '.svg') && $settings->tintIcons(),
                'icon'  => Settings::ICONS[$theme],
            ];
        }

        if (\count($themes) < 2) {
            return false;
        }

        $data['themes']   = $themes;
        $data['display']  = $settings->display();
        $data['cssClass'] = $settings->cssClass();

        return $data;
    }
}
