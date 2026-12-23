<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme;

use enshrined\svgSanitize\Sanitizer;
use Joomla\CMS\Image\Image;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

\defined('_JEXEC') or die;

/**
 * Stores an uploaded switch icon. SVG files are sanitised, other images are
 * redrawn as a small PNG, so nothing is saved exactly as it was sent.
 */
final class IconUpload
{
    private const MAX_BYTES = 1048576;

    private const SIZE = 128;

    /**
     * @param   array   $file   One entry from the request files.
     * @param   string  $theme  Theme the icon is for.
     *
     * @return  string  Site-relative path of the stored icon.
     *
     * @throws  \RuntimeException  With a translated message.
     */
    public static function store(array $file, string $theme): string
    {
        $source = (string) ($file['tmp_name'] ?? '');

        if ((int) ($file['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($source)) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_HXTHEME_ERROR_UPLOAD'));
        }

        if (filesize($source) > self::MAX_BYTES) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_HXTHEME_ERROR_SIZE'));
        }

        $isSvg = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) === 'svg';
        $data  = $isSvg ? self::svg($source) : self::raster($source);
        $path  = Settings::ICON_FOLDER . '/' . $theme . '-' . substr(hash('sha256', $data), 0, 10) . ($isSvg ? '.svg' : '.png');

        if (!is_dir(JPATH_ROOT . '/' . Settings::ICON_FOLDER)) {
            Folder::create(JPATH_ROOT . '/' . Settings::ICON_FOLDER);
        }

        File::write(JPATH_ROOT . '/' . $path, $data);

        return $path;
    }

    private static function svg(string $source): string
    {
        $sanitizer = new Sanitizer();
        $sanitizer->removeRemoteReferences(true);
        $clean = $sanitizer->sanitize((string) file_get_contents($source));

        if (!$clean || stripos($clean, '<svg') === false) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_HXTHEME_ERROR_TYPE'));
        }

        return $clean;
    }

    private static function raster(string $source): string
    {
        $info    = @getimagesize($source);
        $allowed = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

        if (!$info || !\in_array($info[2], $allowed, true) || $info[0] * $info[1] > 16000000) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_HXTHEME_ERROR_TYPE'));
        }

        try {
            $image = new Image($source);

            if (max($info[0], $info[1]) > self::SIZE) {
                $image = $image->resize(self::SIZE, self::SIZE, true, Image::SCALE_INSIDE);
            }

            $temp = tempnam(sys_get_temp_dir(), 'hx');
            $image->toFile($temp, IMAGETYPE_PNG);
            $data = (string) file_get_contents($temp);
            @unlink($temp);
        } catch (\Throwable) {
            $data = '';
        }

        if ($data === '') {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_HXTHEME_ERROR_TYPE'));
        }

        return $data;
    }
}
