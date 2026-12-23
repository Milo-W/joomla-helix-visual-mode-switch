# Visual mode switch for Helix Ultimate

A Joomla package that adds a **light / dark / high contrast** switch to sites built on the Helix Ultimate template framework. Visitors change the colours of the page on the spot, without a reload, and their choice is remembered.

Open source, licensed under the [GNU GPL v2 or later](LICENSE).

> [!IMPORTANT]
> **This is an independent community contribution, and it was vibe coded (written with AI).**
> It is not in any way connected with, endorsed by or supported by **JoomShaper** or the main **Helix Ultimate** project. Please don't ask them for help with it; use the [issues](../../issues) here instead.

![The same page in light, dark and high contrast](screenshots/real-joomla-6.png)

## Features

- **Dark version** calculated from the site's own colours, with text contrast corrected towards WCAG 4.5:1
- **High contrast**: yellow on black, black on yellow or white on black
- **Custom palette**: choose the background, text and accent, and the other shades are calculated
- Show the switch as icon and label, icon only or label only
- Separate labels for each content language of the site
- Sun, moon and contrast icons included, or upload your own (SVG, PNG, JPG, GIF, WebP)
- White or separate logo for the dark themes
- Your own CSS class on the switch, next to the default `.hx-switch`
- Admin in English and Polish

![The switch options in the plugin](screenshots/switch-options.png)

## Requirements

- Joomla 5 or 6
- PHP 8.1 or newer
- Helix Ultimate 2.2.x

Tested with Joomla 5.4.12 and 6.2.2, Helix Ultimate 2.2.11 and PHP 8.3.

## Installation

1. Download `pkg_hxtheme_x.y.z.zip` from the [latest release](../../releases/latest).
2. In the Joomla administrator go to **System → Install → Extensions** and upload the zip. The plugin is enabled for you.
3. Go to **Content → Site Modules**, create a **Visual mode switch for Helix Ultimate** module and give it a position, for example `menu`.
4. Set the themes, labels and icons in **System → Plugins → Visual mode switch plugin for Helix Ultimate**.

To update, install the newer zip over the old one. Your settings are kept.

## How it works

The plugin reads the stylesheets of the finished page and writes a colour-only copy for the themes to Joomla's cache folder. The copy is made again only when the site's CSS or the plugin options change. The switch sets one attribute on the page, and the browser applies the matching colours.

- **No core changes:** no Joomla or Helix Ultimate file is edited or overridden.
- **Page cache works:** every visitor gets the same HTML, and the choice is stored in their browser.
- **Errors:** if anything goes wrong in the plugin, the page is served normally, just without the themes.

## Limits

- Made for plain Helix Ultimate. SP Page Builder is not supported.
- Images, embedded content and colours typed directly into articles don't change.
- Stylesheets loaded from other domains are not converted.
- A dark logo can disappear on a dark background. Use the logo option to turn it white or choose another image.

## Styling the switch

```css
.hx-switch {}          /* the whole switch */
.hx-switch__button {}  /* one choice */
.hx-switch__icon {}
.hx-switch__label {}
```

Helix Ultimate places modules in the same position one under another. To put the switch in one row with another module, make the column flexible, for example for the position `top3`:

```css
#sp-top3 .sp-column {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
}
```

## Building the zip

```powershell
./source/build.ps1
```

On Linux or macOS run `bash source/build.sh`. Both create the package in `releases`, with forward-slash paths so it installs on Linux servers too.

For a new version, change the version number in the three XML manifests and in the `VERSION` constant in [`HxTheme.php`](source/plg_system_hxtheme/src/Extension/HxTheme.php).

## Disclaimer

This software is provided **"as is", without warranty of any kind**, express or implied, including but not limited to the warranties of merchantability, fitness for a particular purpose and non-infringement. **You use it entirely at your own risk.** The author is not liable for any damage, data loss or other consequences of using it. The code was written with AI, so test it on a staging site and back up your site before installing it on production.

This is an independent community project. It is not affiliated with or endorsed by JoomShaper, the Helix Ultimate project, Open Source Matters or the Joomla! Project. The names JoomShaper and Helix Ultimate belong to their owners and are used here only to say what this package works with.

## License

[GNU General Public License v2.0 or later](LICENSE).
