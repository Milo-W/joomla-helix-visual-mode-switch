<?php

/**
 * @package    Visual mode switch for Helix Ultimate
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var \Joomla\CMS\Application\SiteApplication $app
 * @var array  $themes    Label and icon of every theme.
 * @var string $display   icon_label, icon or label.
 * @var string $cssClass  Extra class from the plugin options.
 */

$wa = $app->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('mod_hxtheme', 'mod_hxtheme/switch.css')
    ->registerAndUseScript('mod_hxtheme', 'mod_hxtheme/switch.js', [], ['defer' => true]);

// Helix Ultimate normally loads Joomla's Font Awesome already.
$loaded = str_contains(implode(' ', array_keys($app->getDocument()->getHeadData()['styleSheets'])), 'fontawesome');

if (!$loaded && $display !== 'label' && array_filter($themes, static fn ($theme) => $theme['image'] === '')) {
    $wa->useStyle('fontawesome');
}

$class = trim('hx-switch hx-switch--' . str_replace('_', '-', $display) . ' ' . $cssClass);
?>
<div class="<?php echo htmlspecialchars($class, ENT_QUOTES, 'UTF-8'); ?>" role="group" aria-label="<?php echo htmlspecialchars(Text::_('MOD_HXTHEME_GROUP'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php foreach ($themes as $name => $theme) : ?>
        <?php $label = htmlspecialchars($theme['label'], ENT_QUOTES, 'UTF-8'); ?>
        <button type="button" class="hx-switch__button hx-switch__button--<?php echo $name; ?>" data-hx-set="<?php echo $name; ?>" aria-pressed="false"<?php echo $display === 'icon' ? ' title="' . $label . '"' : ''; ?>>
            <?php if ($display !== 'label') : ?>
                <?php if ($theme['image'] === '') : ?>
                    <span class="hx-switch__icon fa-solid <?php echo $theme['icon']; ?>" aria-hidden="true"></span>
                <?php elseif ($theme['tint']) : ?>
                    <span class="hx-switch__icon hx-switch__icon--mask" style="--hx-icon:url('<?php echo $theme['image']; ?>')" aria-hidden="true"></span>
                <?php else : ?>
                    <img class="hx-switch__icon" src="<?php echo $theme['image']; ?>" width="16" height="16" alt="">
                <?php endif; ?>
            <?php endif; ?>
            <span class="hx-switch__label"><?php echo $label; ?></span>
        </button>
    <?php endforeach; ?>
</div>
