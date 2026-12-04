# Better Ballots Nebraska Site

A WordPress plugin that carries the overhaul of [betterballotsnebraska.org](https://betterballotsnebraska.org/): the look and feel, a factual Voter Guide, and one **Better Ballots** admin menu for managing initiatives, election dates, resources, voter links and sign-ups.

Everything lives in the plugin, so the site keeps working with whatever theme is active.

> **Can’t upload plugins?** The [`block-kit/`](block-kit/) folder has the same pages and look built from WordPress’s built-in blocks: synced patterns, page layouts, custom CSS and a step-by-step build guide.

## What it does

| Area | What you get |
| --- | --- |
| **Dashboard** | Counts, plus a *Content health* list: pages not reviewed recently, no upcoming election dates, dates without a source, bills to re-check, resources without dates, images without alt text, the leftover “Hello world!” post, and missing settings. |
| **Initiatives** | The reforms (open primaries, ranked choice voting, voting access) and wins now in law. Status, current bill and link, “learn more” page. |
| **Key Dates** | Registration deadlines, mail and early voting dates, election days. Each has a category, an election label and an official source link. Past dates drop off the site automatically. |
| **Resources** | Videos, podcasts, articles and research, with published and link-checked dates. Videos and audio can embed. |
| **Sign-ups** | A native “Join the Movement” form, stored in WordPress, with a list you can search, filter by status, bulk-update and export to CSV. Includes spam protection and WordPress privacy export/erase. |
| **Settings** | Organization info and social links; official Nebraska voter links; sign-up form text and fields; colors and heading font; cleanup switches. |
| **Pages** | Every page gets a *Last reviewed* date (with a “Mark reviewed today” button) and a search/social summary. |
| **Cleanup** | Turns off comments; hides share buttons, related posts and the WordPress.com footer credit; strips tracking parameters (`fbclid`, `utm_…`) from links; fixes “(no title)” link previews. |

## Shortcodes

Add these to any page with the **Shortcode** block. The full list is also under **Better Ballots → Help**.

| Shortcode | Shows |
| --- | --- |
| `[bbn_voter_links keys="voter_id,state_id"]` | Cards linking to official voter tools (`style="list"` for a plain list) |
| `[bbn_key_dates category="mail,early" limit="5"]` | Upcoming dates (`election="…"`, `show_past="1"`) |
| `[bbn_initiatives status="active"]` | Initiative cards (`active`, `won`, `watching`, `archived`) |
| `[bbn_resources type="video"]` | Resource cards |
| `[bbn_signup_form]` | The sign-up form (`heading="none"` hides its heading) |
| `[bbn_join_button text="Join the Movement"]` | Button to the Join page |
| `[bbn_contact]` | Contact email and social links |
| `[bbn_last_reviewed]` | The page’s last-reviewed date |

## Starter content

**Better Ballots → Dashboard → Add starter content** creates:

- Initiatives: Open primaries, Ranked choice voting, Voting access, and two now-law items (free state ID for voting, LB 514, 2023; rights restored after a sentence, LB 20, 2024).
- The four podcast and video resources from the old Research page.
- **Draft** pages: Voter Guide, with Register to Vote, Voter ID, Vote Early or by Mail, Election Day, Voting After a Felony Conviction and Key Dates under it, plus Join the Movement. The text is drawn from Nebraska Secretary of State material. Review each page, then publish it and click *Mark reviewed today*.

Key dates are not pre-filled. Add them from the Secretary of State’s official election calendar each cycle.

## Installing

> **WordPress.com note:** WordPress.com allows uploading custom plugins only on the **Business plan or higher**. On a lower plan, upgrade or move the site to a regular WordPress host first.

1. Download the latest `bbn-site.zip` from the repository’s **Releases** (or **Actions → latest run → Artifacts**).
2. In WordPress: **Plugins → Add New → Upload Plugin**, choose the zip, then **Activate**.
3. Open **Better Ballots → Settings** and fill in the contact email, social links and sign-up alert email.
4. Run **Add starter content**, review the draft pages, and publish them.
5. Add the new pages to the site menu (**Appearance → Menus** or the Site Editor).

Requires WordPress 6.3+ and PHP 7.4+.

## Data and privacy

- Sign-ups are stored in the `{prefix}bbn_signups` table. Re-submitting with the same email updates the record and never blanks earlier answers.
- Spam protection uses a hidden honeypot field, a minimum fill time and a per-IP hourly limit. It doesn’t use nonces, because those break on cached pages for logged-out visitors.
- Exported CSVs neutralize spreadsheet formulas in user-entered values.
- **Tools → Export/Erase Personal Data** covers sign-ups, and suggested wording is added to the privacy policy guide.
- Deleting the plugin **keeps** sign-ups and content. To remove everything on delete, add `define( 'BBN_DELETE_DATA', true );` to `wp-config.php` first.

## Development

```
bbn-site.php                 Plugin header and bootstrap
includes/
  class-bbn-settings.php     Options, defaults, sanitizing
  class-bbn-content-types.php Initiatives, Key Dates, Resources, page fields
  class-bbn-signups.php      Form, storage, admin list, CSV, privacy tools
  class-bbn-shortcodes.php   Front-end output
  class-bbn-frontend.php     Styles, cleanup, meta tags
  class-bbn-admin.php        Menu, dashboard, settings screens, help
  class-bbn-install.php      Activation, upgrades, starter content
assets/css/bbn.css           Front-end styles (CSS variables)
assets/css/admin.css         Admin styles
assets/js/admin.js           Admin helpers
uninstall.php                Opt-in data removal
```

Continuous integration lints every PHP file on PHP 7.4 and 8.3. Pushing a tag such as `v1.0.1` builds `bbn-site.zip` and attaches it to a GitHub release.

To make a release: bump `Version` in `bbn-site.php` and `BBN_VERSION`, add a line to `CHANGELOG.md`, then `git tag v1.0.1 && git push --tags`.

## License

GPL-2.0-or-later
