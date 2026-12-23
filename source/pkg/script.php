<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;

class Pkg_HxthemeInstallerScript extends InstallerScript
{
    protected $minimumJoomla = '5.0';

    protected $minimumPhp = '8.1';

    public function postflight(string $type, InstallerAdapter $adapter): void
    {
        if ($type === 'uninstall') {
            if (is_dir(JPATH_ROOT . '/cache/plg_system_hxtheme')) {
                Folder::delete(JPATH_ROOT . '/cache/plg_system_hxtheme');
            }

            return;
        }

        // Turn the plugin on the first time only, so an update keeps the site owner's choice.
        if ($type !== 'install') {
            return;
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where([
                $db->quoteName('type') . ' = ' . $db->quote('plugin'),
                $db->quoteName('folder') . ' = ' . $db->quote('system'),
                $db->quoteName('element') . ' = ' . $db->quote('hxtheme'),
            ]);
        $db->setQuery($query)->execute();
    }
}
