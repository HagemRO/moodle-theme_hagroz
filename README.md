# Hagroz – Moodle theme by Boson Tech S.A.

![Hagroz](pix/screenshot.jpg)

**Hagroz** is a clean, accessible theme for **Moodle 5.x**, built as a child of Boost by [Boson Tech S.A.](https://www.bosontechcr.com) (Costa Rica). It adds a branded banner, a gradient page header with the course image, a three-column footer, a help button and an accessibility widget, all configurable from the admin UI and without forking Boost's layouts.

It also ships optional tools and a compatibility layer for sites **migrating away from the MB2 "New Learning" theme**, which has no Moodle 5.x support.

*Leer en español: [README_es.md](README_es.md)*

| | |
|---|---|
| Component | `theme_hagroz` |
| Version | 0.2.0 (beta) |
| Moodle | 5.1, 5.2, 5.3 LTS (tested on 5.3.1+) |
| PHP | 8.3, 8.4 |
| License | GNU GPL v3 or later (`COPYING.txt`); Mulish font under SIL OFL 1.1 (`fonts/OFL-Mulish.txt`) |
| Maintainer | Boson Tech S.A., Costa Rica |

## Features

- **Brand colours** (brand, dark brand, headings, buttons, accent, footer) with live colour pickers.
- **Mulish** variable font bundled (no external requests), 15 px base size.
- **Banner** image above the page header, with a separate mobile image and social icons.
- **Page header** with a brand gradient and the course image faded behind it.
- **Footer** with three HTML columns, copyright with `{year}` / `{sitename}` placeholders, language menu and social icons.
- **Social links:** Facebook, Instagram, YouTube, LinkedIn, X, TikTok, WhatsApp and website.
- **Help button:** a floating "?" that links to any URL.
- **Accessibility widget:** bigger/smaller text, high contrast, dyslexia-friendly spacing, underlined links and grayscale. Preferences are kept in the user's browser only, so no personal data is stored.
- **MB2 compatibility (optional):** keeps content built with the MB2 page builder (`.mb2-pb-*`) readable, and styles pages converted with `tools/migrate_mb2pages.php`.
- **Raw SCSS** fields (initial and final) for site-specific tweaks.
- English and Spanish language packs.

### Design choices
- **Boost's layouts are reused, not copied.** `config.php` loads `$THEME->layouts` from Boost, so core improvements keep flowing in.
- The banner and page header come from `core_renderer::full_header()`.
- The footer overrides the `theme_boost/footer` partial: `output.hagroz_footer`, followed by an unchanged copy of Boost 5.3's footer.
- Privacy: `null_provider`.

## Installation

```bash
cd /path/to/moodle/public/theme
git clone https://github.com/HagemRO/moodle-theme_hagroz.git hagroz
sudo chown -R www-data:www-data hagroz
cd /path/to/moodle
sudo -u www-data php admin/cli/upgrade.php --non-interactive
sudo -u www-data php admin/cli/cfg.php --name=theme --set=hagroz
sudo -u www-data php admin/cli/purge_caches.php
```
You can also download the ZIP and install it from *Site administration → Plugins → Install plugins*.

> In Moodle 5.1+ the web root is `public/`, but the **CLI scripts stay in `admin/cli/`** at the code root.

Then configure it under *Site administration → Appearance → Themes → Hagroz*.

### Apache with Moodle 5.1+ (`/public` layout and router)
```apache
DocumentRoot /path/to/moodle/public
<Directory /path/to/moodle/public>
    Options -Indexes +FollowSymLinks
    AllowOverride None
    Require all granted
    DirectoryIndex index.php      # without it, "/" is sent to the router and returns 404
    FallbackResource /r.php
</Directory>
```

## Client customisation layer

To maintain a customised version for a specific organisation **without diverging from Hagroz**, fork this repository and add only a `client/` folder:

```
client/defaults.php   <?php return ['brandcolor' => '#00A8E1', 'helpurl' => '/mod/wiki/view.php?id=1', 'footertitle1' => 'Links', ...];
client/client.scss    extra SCSS appended after the theme styles
client/banner.jpg     default banner (also .png/.webp; optional banner-mobile.*), used when none is uploaded
```
`defaults.php` changes the **default values** of the settings: any setting name from `settings.php`, such as colours, `mb2compat`, `helpurl`, social keys, `footertitleN`, `footercontentN` and `copyright`. `client.scss` adds styles. Because no common file is touched, you can keep merging upstream releases (`git merge upstream/main`) without conflicts.

## Migrating from MB2 "New Learning"

The MB2 theme (`theme_mb2nl`) and its plugins (`local_mb2builder`, `local_mb2*`, `filter_mb2shortcodes`) do not support Moodle 5.x. Hagroz was first built to move a production site off MB2 (Moodle 4.5 → 5.3). The workflow:

1. **On the old 4.5 site, with MB2 still installed**, convert the builder pages to static HTML:
   ```bash
   sudo -u www-data php tools/migrate_mb2pages.php --moodle=/var/www/moodle                 # dry run
   sudo -u www-data php tools/migrate_mb2pages.php --moodle=/var/www/moodle --execute --backup=/var/backups/mb2_backup.json
   ```
   The tool reads the JSON layout of each `[mb2page pageid="N"]` and turns it into Bootstrap 5 HTML. It copies the images out of `local_mb2builder`, so they survive uninstalling MB2. It writes a backup **before** changing anything, runs in a single transaction and supports `--restore`. Pages that relied on MB2 JavaScript (for example login modals) can get site-specific HTML through `--overrides=file.php`. A `--preview` mode renders the HTML from a JSONL export, without Moodle.
2. **Prepare the 5.x code** and fetch compatible plugin releases:
   ```bash
   php tools/fetch_plugins.php --list=plugins.txt --check
   sudo php tools/fetch_plugins.php --list=plugins.txt --dest=/var/www/moodle-new/public
   ```
   The fetcher picks the newest release for 5.3 (falling back to 5.2, 5.1, 5.0), checks the MD5 and fixes zips whose root folder is not the plugin name (for example `moodle-block_xp-21.0/` → `xp/`).
3. Upgrade, set the theme to Hagroz, enable **MB2 compatibility** and uninstall the MB2 components one by one with `admin/cli/uninstall_plugins.php --plugins=...`. Never use `--purge-missing` before checking the list.

**Gotchas we hit in a real 4.5 → 5.3 upgrade**
- A `git clone` of Moodle 5.1+ has no `vendor/`. Run `composer install --no-dev --classmap-authoritative` in the code root, or the environment check fails ("Composer dependencies not found").
- Once Apache routes `/r.php` (test with `curl -sI https://site/course/<id>/manage` → `303`), add `$CFG->routerconfigured = true;` to `config.php` to clear "Router not configured".
- `mod_chat` and `mod_survey` left core in 5.0. Clone `moodlehq/moodle-mod_chat` and `moodlehq/moodle-mod_survey` **before** upgrading, or their tables are dropped.
- After uninstalling a plugin, also delete its folder. Otherwise Moodle keeps reporting a pending upgrade.
- `mod_hvp` → `mod_h5pactivity` (with `tool_migratehvp2h5p`) migrates content but **not grades**. Export the gradebook first.
- `qtype_aitext` 2.x needs `qbehaviour_deferred_for_aitext` and `qbehaviour_immediate_for_aitext`.
- Atto and its subplugins are gone in 5.0. Switch to TinyMCE and uninstall `atto_*` add-ons on 4.5.

## Development

```
classes/output/core_renderer.php   banner, page header, footer, widgets
templates/                         banner, footer, a11y + theme_boost/footer override
scss/pre.scss                      variables (before Boost)
scss/post.scss                     theme styles
scss/mb2compat.scss                optional MB2 compatibility
amd/src/a11y.js                    accessibility widget (amd/build is an unminified copy)
tools/                             migration helpers (not used at runtime)
```
- Run `grunt amd` inside a Moodle checkout after editing JS, or copy `amd/src/a11y.js` to `amd/build/a11y.min.js`.
- SCSS compiles with dart-sass and with Moodle 5.3's bundled scssphp. Before releasing, compile against Boost.
- When upgrading Moodle, diff `templates/theme_boost/footer.mustache` against the new Boost footer.
- Bump `$plugin->version` on every change.

## Known limitations (0.x)
- The banner and page header use the content width (1240 px max), not the full screen width.
- No "My courses" dropdown with a counter, and no quick-links drawer tab. Use Boost navigation and `custommenuitems`.
- Dyslexia mode adjusts spacing; it does not load the OpenDyslexic font.

## Contributing / support
Issues and pull requests are welcome. For commercial support, migrations from MB2 or custom versions of the theme, contact **Boson Tech S.A.** – <https://www.bosontechcr.com>.

## License
Copyright © 2026 Boson Tech S.A. Licensed under the GNU GPL v3 or later (see `COPYING.txt`), the same license as Moodle. The Mulish font is licensed under the SIL Open Font License 1.1.
