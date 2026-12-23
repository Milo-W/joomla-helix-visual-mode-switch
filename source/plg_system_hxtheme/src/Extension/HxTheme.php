<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

namespace Hx\Plugin\System\HxTheme\Extension;

use Hx\Plugin\System\HxTheme\Css\Color;
use Hx\Plugin\System\HxTheme\Css\Generator;
use Hx\Plugin\System\HxTheme\Css\Palette;
use Hx\Plugin\System\HxTheme\IconUpload;
use Hx\Plugin\System\HxTheme\Settings;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Adds colour themes to sites built with Helix Ultimate.
 *
 * The finished page is read, a colour-only copy of its CSS is made for every
 * theme, and a small script in the head applies the visitor's choice before
 * anything is drawn. The page is the same for everyone, so it can be cached.
 */
final class HxTheme extends CMSPlugin implements SubscriberInterface
{
    /** Part of the cache key. Change it when the generated CSS changes. */
    private const VERSION = '1.0.2';

    private const CACHE = 'cache/plg_system_hxtheme';

    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterRender' => 'addThemes',
            'onAjaxHxtheme' => 'uploadIcon',
        ];
    }

    public function addThemes(): void
    {
        $app = $this->getApplication();

        if (!$app instanceof SiteApplication || !$app->getDocument() instanceof HtmlDocument) {
            return;
        }

        // Themes are an extra. If anything goes wrong, the visitor gets the page as it was.
        try {
            $this->addThemesTo($app);
        } catch (\Throwable $error) {
            Log::add('Theme switch: ' . $error->getMessage(), Log::ERROR, 'plg_system_hxtheme');
        }
    }

    private function addThemesTo(SiteApplication $app): void
    {
        $html = (string) $app->getBody();
        $head = stripos($html, '</head>');

        // Only pages drawn by a Helix Ultimate template.
        if ($head === false || !preg_match('/<body[^>]*\bhelix-ultimate\b/i', $html)) {
            return;
        }

        $settings = new Settings($this->params);
        $palettes = $settings->palettes($this->brandColor($app));

        if (!$palettes) {
            return;
        }

        $nonce = $app->get('csp_nonce');
        $nonce = $nonce ? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' : '';

        [$files, $inline] = $this->stylesOf($html);

        $add = $this->stylesheet($files, $inline, $palettes, $nonce)
            . '<script' . $nonce . '>' . $this->bootScript($settings, $palettes) . '</script>';

        $app->setBody(substr($html, 0, $head) . $add . "\n" . substr($html, $head));
    }

    /**
     * Local stylesheets and style blocks of the page, in the order they appear.
     *
     * @return array{0: array<string, string>, 1: string} File paths with their media, and inline CSS.
     */
    private function stylesOf(string $html): array
    {
        $files   = [];
        $inline  = '';
        $exclude = array_filter(array_map('trim', explode("\n", (string) $this->params->get('exclude_css', ''))));

        // Scripts, comments and noscript are matched first so that tags inside them are ignored.
        preg_match_all(
            '~<!--.*?-->|<script\b.*?</script>|<noscript\b.*?</noscript>|<link\b[^>]*>|<style\b([^>]*)>(.*?)</style>~is',
            $html,
            $matches,
            PREG_SET_ORDER
        );

        foreach ($matches as $match) {
            $tag = $match[0];

            if (stripos($tag, '<style') === 0) {
                if (!preg_match('/\bmedia\s*=\s*["\']?\s*print/i', $match[1])) {
                    $inline .= $match[2] . "\n";
                }

                continue;
            }

            if (
                stripos($tag, '<link') !== 0 || !preg_match('/\brel\s*=\s*["\']?stylesheet/i', $tag)
                || !preg_match('/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag, $m)
            ) {
                continue;
            }

            $href = html_entity_decode($m[1] !== '' ? $m[1] : $m[2], ENT_QUOTES, 'UTF-8');

            foreach ($exclude as $part) {
                if (str_contains($href, $part)) {
                    continue 2;
                }
            }

            $file  = $this->localFile($href);
            $media = preg_match('/\bmedia\s*=\s*["\']([^"\']*)/i', $tag, $m) ? strtolower(trim($m[1])) : '';

            // media="print" with an onload handler is a common way to load CSS late.
            if ($media === 'print') {
                if (stripos($tag, 'onload') === false) {
                    continue;
                }

                $media = '';
            }

            if ($file) {
                $files[$file] = \in_array($media, ['', 'all', 'screen'], true) ? '' : $media;
            }
        }

        return [$files, $inline];
    }

    private function localFile(string $href): ?string
    {
        $root = Uri::root();
        $path = preg_replace('/[?#].*$/', '', $href);

        if (str_starts_with($path, '//')) {
            $path = Uri::getInstance()->getScheme() . ':' . $path;
        }

        if (preg_match('~^https?://~i', $path)) {
            if (!str_starts_with($path, $root)) {
                return null;
            }

            $path = substr($path, \strlen($root));
        } else {
            $base = Uri::root(true) . '/';
            $path = str_starts_with($path, $base) ? substr($path, \strlen($base)) : ltrim($path, '/');
        }

        $file = realpath(JPATH_ROOT . '/' . rawurldecode($path));

        return $file && str_ends_with($file, '.css') && str_starts_with($file, realpath(JPATH_ROOT) . DIRECTORY_SEPARATOR)
            ? $file
            : null;
    }

    /**
     * @param   array<string, string>  $files
     * @param   Palette[]              $palettes
     */
    private function stylesheet(array $files, string $inline, array $palettes, string $nonce): string
    {
        $key = self::VERSION . serialize($palettes) . $this->logoCss($palettes);

        foreach ($files as $file => $media) {
            // Contents, not dates: Helix may write the same CSS again on every request.
            $key .= '|' . $file . ':' . $media . ':' . hash_file('xxh128', $file);
        }

        $name = hash('xxh128', $key);
        $path = JPATH_ROOT . '/' . self::CACHE . '/' . $name;

        $generator = new Generator();

        if (is_file($path . '.css') && is_file($path . '.json')) {
            $generator->setVars((array) json_decode((string) file_get_contents($path . '.json'), true));
            $link = true;

            // The date shows when a file was last needed.
            if (filemtime($path . '.css') < time() - 86400) {
                @touch($path . '.css');
                @touch($path . '.json');
            }
        } else {
            $css = $this->generate($generator, $files, $palettes);

            try {
                if (!is_dir(\dirname($path))) {
                    Folder::create(\dirname($path));
                }

                $this->removeOld(\dirname($path));

                // Written under another name first, so a second visitor never gets half a file.
                $temp = $path . '.' . bin2hex(random_bytes(4));
                File::write($temp, $css);
                $link = rename($temp, $path . '.css') && File::write($path . '.json', json_encode($generator->vars()));
            } catch (\Throwable) {
                $link = false;
            }
        }

        $out = $link
            ? '<link href="' . Uri::root(true) . '/' . self::CACHE . '/' . $name . '.css" rel="stylesheet" media="screen">'
            : '<style media="screen"' . $nonce . '>' . $css . '</style>';

        // Style blocks differ from page to page (row colours, custom CSS), so they are converted in place.
        if ($inline !== '' && \strlen($inline) < 300000) {
            $tree = Generator::parse($inline);
            $generator->collectVars($tree);
            $css = '';

            foreach ($palettes as $palette) {
                $css .= $generator->generate($tree, $palette);
            }

            if ($css !== '') {
                $out .= '<style media="screen"' . $nonce . '>' . str_ireplace('</style', '', $css) . '</style>';
            }
        }

        return $out;
    }

    /**
     * Delete generated files that no page has used for a month.
     */
    private function removeOld(string $folder): void
    {
        foreach (glob($folder . '/*.{css,json}', GLOB_BRACE) ?: [] as $file) {
            if (filemtime($file) < time() - 30 * 86400) {
                @unlink($file);
            }
        }
    }

    private function generate(Generator $generator, array $files, array $palettes): string
    {
        $trees = [];

        foreach ($files as $file => $media) {
            $tree = Generator::parse((string) file_get_contents($file));
            $generator->collectVars($tree);
            $trees[] = [$tree, $media];
        }

        $css = '';

        foreach ($palettes as $palette) {
            foreach ($trees as [$tree, $media]) {
                $part = $generator->generate($tree, $palette);
                $css .= $media === '' || $part === '' ? $part : '@media ' . $media . '{' . $part . '}';
            }

            $css .= $this->extraCss($palette);
        }

        return $css . $this->logoCss($palettes);
    }

    /**
     * What cannot be worked out from the site's own CSS.
     */
    private function extraCss(Palette $palette): string
    {
        $theme = '[data-hx-theme=' . $palette->name . ']';
        $css   = ':root' . $theme . '{color-scheme:' . ($palette->isDark() ? 'dark' : 'light') . '}'
            // Browsers make marked text black on their own.
            . ':where(' . $theme . ') mark{color:' . $palette->foreground()->css() . '}';

        if (!$palette->isStrict()) {
            return $css;
        }

        $fg = $palette->foreground()->css();
        $bg = $palette->background()->css();

        return $css
            . $theme . ' body a:not(.btn){text-decoration:underline}'
            . $theme . ' body :is(.btn,button,input,select,textarea){border-color:' . $fg . '}'
            . $theme . ' body .btn{border-width:2px;border-style:solid}'
            . $theme . ' body :is(.btn,button):is(:hover,:active,.active,[aria-pressed=true]){color:' . $bg . ';background-color:' . $fg . '}'
            . $theme . ' body :is(.list-group-item.active,.page-item.active .page-link){color:' . $bg . ';background-color:' . $fg . '}'
            . $theme . ' body .badge{outline:1px solid ' . $fg . '}'
            . $theme . ' body ::placeholder{color:' . $fg . ';opacity:1}'
            . $theme . ' body :focus-visible{outline:3px solid ' . $fg . '!important;outline-offset:2px;box-shadow:none!important}';
    }

    /**
     * @param   Palette[]  $palettes
     */
    private function logoCss(array $palettes): string
    {
        $mode = (string) $this->params->get('logo_mode', 'keep');
        $css  = '';
        $logo = '';

        if ($mode === 'own') {
            $image = HTMLHelper::_('cleanImageURL', (string) $this->params->get('logo_image', ''));
            $parts = array_map('rawurlencode', explode('/', rawurldecode(ltrim($image->url, '/'))));
            $logo  = $image->url === '' ? '' : Uri::root(true) . '/' . implode('/', $parts);
        }

        foreach ($palettes as $palette) {
            if (!$palette->isDark()) {
                continue;
            }

            $theme = '[data-hx-theme=' . $palette->name . ']';

            if ($mode === 'white') {
                $css .= $theme . ' .logo img{filter:brightness(0) invert(1)}';
            } elseif ($logo !== '') {
                // The original image keeps its space, so the header does not move.
                $css .= $theme . ' .logo a{display:inline-block;background:url("' . $logo . '") left center/contain no-repeat}'
                    . $theme . ' .logo img{visibility:hidden}';
            }
        }

        return $css;
    }

    /**
     * Runs in the head, before the page is drawn.
     *
     * @param   Palette[]  $palettes
     */
    private function bootScript(Settings $settings, array $palettes): string
    {
        $dark = [];

        foreach ($palettes as $palette) {
            $dark[$palette->name] = $palette->isDark() ? 1 : 0;
        }

        $config = json_encode(['themes' => $dark, 'default' => $settings->defaultTheme()], JSON_HEX_TAG | JSON_HEX_AMP);

        return <<<JS
            (function(w,c){var r=document.documentElement,k="hx-theme",o=r.getAttribute("data-bs-theme"),
            q=w.matchMedia("(prefers-color-scheme: dark)");
            function ok(t){return t==="light"||c.themes.hasOwnProperty(t)}
            function saved(){try{var t=w.localStorage.getItem(k);return ok(t)?t:null}catch(e){return null}}
            function pick(){var t=saved()||c.default;return t==="auto"?(q.matches&&ok("dark")?"dark":"light"):t}
            function apply(){var t=pick(),b=c.themes[t]?"dark":o;r.setAttribute("data-hx-theme",t);
            b?r.setAttribute("data-bs-theme",b):r.removeAttribute("data-bs-theme");
            document.dispatchEvent(new CustomEvent("hxtheme:change",{detail:{theme:t}}))}
            w.HxTheme={get:function(){return r.getAttribute("data-hx-theme")},
            set:function(t){if(!ok(t))return;try{w.localStorage.setItem(k,t)}catch(e){c.default=t}apply()}};
            q.addEventListener&&q.addEventListener("change",apply);
            w.addEventListener("storage",function(e){e.key===k&&apply()});apply()})(window,{$config});
            JS;
    }

    /**
     * The link colour of the active Helix preset or custom style.
     */
    private function brandColor(SiteApplication $app): ?Color
    {
        $params = $app->getTemplate(true)->params;

        if (!$params instanceof Registry) {
            return null;
        }

        $preset = json_decode((string) $params->get('preset', ''), true) ?: [];
        $color  = $params->get('custom_style') ? $params->get('link_color') : ($preset['link_color'] ?? '');

        return Color::parse((string) $color);
    }

    /**
     * Receives an icon from the plugin options.
     */
    public function uploadIcon(AjaxEvent $event): void
    {
        $app = $this->getApplication();
        $this->loadLanguage();

        if (
            !$app->isClient('administrator') || !Session::checkToken()
            || !$app->getIdentity()->authorise('core.edit', 'com_plugins')
        ) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $theme = $app->getInput()->getCmd('theme');

        if (!isset(Settings::ICONS[$theme])) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_HXTHEME_ERROR_UPLOAD'), 400);
        }

        $event->addResult(IconUpload::store((array) $app->getInput()->files->get('icon', [], 'raw'), $theme));
    }
}
