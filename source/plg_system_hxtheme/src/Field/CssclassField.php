<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme\Field;

use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Text box with a line above it that names the class the switch always has.
 */
final class CssclassField extends TextField
{
    protected $type = 'Cssclass';

    protected function getInput()
    {
        return '<p class="mb-2">' . htmlspecialchars(Text::_('PLG_SYSTEM_HXTHEME_CLASS_NOTE'), ENT_QUOTES, 'UTF-8') . '</p>'
            . parent::getInput();
    }
}
