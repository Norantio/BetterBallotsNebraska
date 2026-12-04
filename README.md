# Better Ballots Nebraska Site

The WordPress plugin behind [betterballotsnebraska.org](https://betterballotsnebraska.org/). It holds the whole website's design, the homepage, the voter guide, current initiatives, news, election dates and sign-ups. Everything is edited from one **Better Ballots** menu in wp-admin, written for editors with no WordPress experience.

## For editors: where things live

| To change… | Go to |
| --- | --- |
| Any words, buttons or the order of homepage sections | **Better Ballots → Homepage** |
| Bill, petition and local-effort cards (with progress dots) | **Better Ballots → Current Initiatives** |
| The “What we stand for” list and “Now law” stamps | **Better Ballots → Reforms** |
| News (shows in “Stay informed”) | **Posts → Add New**, pick a topic under Categories |
| Election deadlines | **Better Ballots → Key Dates** |
| Who signed up (and CSV export) | **Better Ballots → Sign-ups** |
| Top and footer menus | **Appearance → Menus** (“Better Ballots: top menu” / “footer menu”) |
| Contact email, social links, colors, footer note | **Better Ballots → Settings** |
| Step-by-step answers | **Better Ballots → Help** |

The **Dashboard** has one-click buttons for the common jobs and a “Content health” list of anything that needs attention, such as pages not reviewed recently, missing election dates or images without alt text.

## What the plugin does

- **Design:** its own header, menu, footer and templates for the homepage, pages, posts, news listings, search and “page not found”, so the site looks the same whatever theme is active. **Settings → Look & layout** can limit it to the homepage or turn it off.
- **Homepage sections:** top of the page (logo plus three ballot-style lines), current initiatives, stay informed, three voter-step panels, what we stand for, and join the movement. Sections with no content hide themselves.
- **Display modes:** Light, Dark and High contrast, switched from the footer and remembered for each visitor.
- **Brand:** navy #002a86, red #e41c38 and sky #04abec, all editable. Fonts (Archivo, Public Sans, Martian Mono) are bundled, so no requests go to Google.
- **Accessibility:** keyboard-friendly menu, visible focus, labels on every control, color never used alone to carry meaning, and motion turned off for visitors who prefer reduced motion.
- **Voter information:** official Nebraska voter links, key dates (past dates hide themselves), a last-reviewed date on every page, and draft voter-guide pages written from Secretary of State material.
- **Sign-ups:** a native form with spam protection, a searchable list, statuses, CSV export, and WordPress’s privacy export and erase tools.
- **Cleanup:** comments off, template leftovers hidden, tracking parameters stripped from links, and proper titles for search results and link previews.

## Installing or updating

1. Download `bbn-site.zip` from this repository’s **Releases** (or **Actions → latest run → Artifacts**).
2. In WordPress: **Plugins → Add New → Upload Plugin**, choose the zip, then **Activate** (or **Replace current with uploaded** when updating).
3. First time only: **Better Ballots → Dashboard → Add starter content**, review the draft pages and publish them. Then work through the Dashboard’s content-health list.
4. Optional: set up **Appearance → Menus** so the menus match the site’s pages.

Requires WordPress 6.3 or newer and PHP 7.4 or newer. On WordPress.com, uploading a custom plugin needs a plan that allows it.

> If the **block-kit** CSS (Path B) was ever pasted into Additional CSS, remove it once this plugin is active, because it overrides the plugin’s styles.

## Shortcodes

For pages built in the editor. The full list is also under **Better Ballots → Help**.

| Shortcode | Shows |
| --- | --- |
| `[bbn_voter_links keys="voter_id,state_id"]` | Cards linking to official voter tools (`style="list"` for a plain list) |
| `[bbn_key_dates category="mail,early" limit="5"]` | Upcoming dates (`election="…"`, `show_past="1"`) |
| `[bbn_initiatives status="active"]` | Reform cards |
| `[bbn_resources type="video"]` | Resource cards |
| `[bbn_signup_form]` | The sign-up form (`heading="none"` hides its heading) |
| `[bbn_join_button text="Join the Movement"]` | Button to the Join page |
| `[bbn_contact]` | Contact email and social links |
| `[bbn_last_reviewed]` | The page’s last-reviewed date |

## Data and privacy

- Sign-ups are stored in the `{prefix}bbn_signups` table. A repeat sign-up with the same email updates the record and never blanks earlier answers.
- Spam protection uses a honeypot, a minimum fill time and an hourly per-IP limit. It doesn’t use nonces, because those break on cached pages.
- Exported CSVs neutralize spreadsheet formulas.
- Homepage wording is stored in the `bbn_home` option, and settings in `bbn_settings`.
- Deleting the plugin **keeps** all content and sign-ups. To remove everything on delete, add `define( 'BBN_DELETE_DATA', true );` to `wp-config.php` first.

## Development

```
bbn-site.php                    Plugin header and bootstrap
includes/
  class-bbn-settings.php        Options, defaults, sanitizing
  class-bbn-home.php            Homepage content and its editing screen
  class-bbn-layout.php          Templates, header/menu/footer, homepage sections
  class-bbn-content-types.php   Current Initiatives, Reforms, Key Dates, Resources, page fields
  class-bbn-signups.php         Form, storage, admin list, CSV, privacy tools
  class-bbn-shortcodes.php      Shortcodes
  class-bbn-frontend.php        Assets, cleanup, meta tags
  class-bbn-admin.php           Menu, dashboard, settings, help
  class-bbn-install.php         Activation, upgrades, starter content
templates/                      front, page, single, archive, 404
assets/css/bbn.css              Front-end design (tokens, modes, sections, shortcodes)
assets/css/fonts.css            Bundled font faces
assets/js/bbn.js                Display switch and phone menu
assets/js/admin-home.js         Homepage editor (reorder, logo picker)
assets/fonts/                   Archivo, Public Sans, Martian Mono (SIL OFL)
assets/img/bbn-logo.png         Default logo
block-kit/                      Path B: the earlier no-plugin version (not shipped in the zip)
```

CI lints every PHP file on PHP 7.4 and 8.3. Pushing a tag such as `v2.0.1` builds `bbn-site.zip` and attaches it to a GitHub release. To release, bump `Version` in `bbn-site.php` and `BBN_VERSION`, add a changelog entry, then run `git tag v2.0.1 && git push --tags`.

## License

GPL-2.0-or-later. Bundled fonts: SIL Open Font License 1.1 (see `assets/fonts/LICENSE-fonts.txt`).
