# Changes – theme_hagroz

## 0.2.1 (2026-11-28)
- Outline primary buttons and links in the page header reach AA contrast.
- Accessibility (WCAG AA): links, secondary tabs and "Collapse all" use a shade of the brand colour that reaches 4.5:1; the page header gradient, help button and current course-index item start from that shade; primary buttons switch to navy text when white text would not read (e.g. light green brands).
- Banner: social icons moved to the top-right corner so they don't cover a logo on the left.
- Client layer: `client/banner.jpg` (and `banner-mobile.jpg`) is used as the banner when none is uploaded.
- Navbar: the user's first name next to the avatar is white.
- Navbar: Moodle 5.3 primary-menu pills (Home, Dashboard, My courses, Site admin) were grey on the dark header; now white, with the selected pill in the brand colour.
- Navbar: the language selector, the guest notice and dropdown items were dark text on the dark header. They now use white, and dropdown items keep the body colour.
- The "Edit mode" label in the header is white too.
- Phones: the guest notice no longer wraps over three lines in the header; only the "Log in" link is shown.

## 0.2.0 (2026-11-28) – beta, first public release
- Renamed to **Hagroz** (`theme_hagroz`) by Boson Tech S.A. All client-specific branding was removed.
- Neutral default palette; every colour is configurable.
- Social networks: Facebook, Instagram, YouTube, LinkedIn, X, TikTok, WhatsApp and website, all empty by default.
- Footer columns are empty by default. Copyright supports `{year}` and `{sitename}`.
- "MB2 compatibility" is **off** by default.
- `tools/migrate_mb2pages.php`: generic, with `--overrides` for site-specific HTML and `--imgbase` for previews. English output.
- `tools/fetch_plugins.php`: generic, with `--list`, `--only`, `--branches` and `--check`. Fixes zip root folders.
- Added `pix/screenshot.jpg`, `thirdpartylibs.xml` (Mulish font), `COPYING.txt`, and READMEs in English and Spanish.

## 0.1.x (2026-11-27/28) – internal
- First version, built to replace MB2 "New Learning" on a production Moodle 4.5 → 5.3 upgrade.
- Tested on Moodle 5.3.1+ (Build 20261124) with PHP 8.3.
