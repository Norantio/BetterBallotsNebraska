# Block kit (Path B: no plugin)

Everything needed to rebuild betterballotsnebraska.org with WordPress’s built-in blocks, for when uploading the plugin isn’t possible. Every pattern and page in this folder has been checked in the block editor and loads with no “invalid content” warnings.

| Folder or file | What it is |
| --- | --- |
| `patterns/` | 5 **synced patterns** as JSON. Import once; edit one, and every page using it updates. |
| `pages/` | 12 page layouts in block markup, to paste into each page. `pages/INDEX.md` lists titles and addresses. |
| `custom.css` | The look: cards, date list, badges, buttons, and hiding of comment and share leftovers. |
| `src/build.py` | Generates the patterns and pages. Edit content here and re-run `python3 block-kit/src/build.py` if you prefer working from code. |

## Prep you can do now (no site access needed)

- [ ] **Contact details:** a public email, social links, and the names and roles for the About page.
- [ ] **Dates:** the next election’s deadlines from the Secretary of State’s official election calendar (registration, mail-ballot request, early voting start, Election Day), with the calendar link.
- [ ] **Open Primaries page:** the model you support (for example top-two), plus a sourced figure for the share of unaffiliated voters. Confirm which parties let unaffiliated voters into their primaries.
- [ ] **Year of the rename** from Rank the Vote Nebraska, for the About page.
- [ ] **Read every page in `pages/`** and mark changes. Each starts from Secretary of State information, but a person should confirm it.
- [ ] **Logo files** (SVG or large PNG), and alt text for each image.
- [ ] **Decide who checks the site each election cycle** (see *Keeping it current*).

## Build steps (about half a day once you have access)

1. **Back up.** Export the current site in **Tools → Export**, and download any images you want to keep.
2. **Add the CSS.** Open **Appearance → Editor → Styles → ⋮ → Additional CSS** and paste in all of `custom.css`. To change colors later, edit the five `--bbn-` lines at the top.
3. **Set site styles.** In **Styles**, pick a serif heading font (Georgia or similar) and set heading color to navy `#1d3557`, so the page titles match.
4. **Import the patterns.** Open **Appearance → Editor → Patterns** (or `/wp-admin/edit.php?post_type=wp_block`), then **Add New → Import from JSON**, and import each file in `patterns/`. Keep them **synced**.
   - BBN – Key dates
   - BBN – Official voter links
   - BBN – Our reforms
   - BBN – Join call to action
   - BBN – Source line
5. **Fill in the Key dates pattern** with real dates. Change each `MON` / `DD` chip and the `[Weekday, Month Day, Year]` text, and point each *Official source* link at the calendar.
6. **Create the pages** in the order of `pages/INDEX.md`. For each one:
   1. Add a new page with the title shown, and set its parent if listed (Page → Parent).
   2. Open **⋮ → Code editor**, paste the file’s contents, then **Exit code editor**.
   3. Replace each yellow **TO DO** box. For the “Replace with synced pattern” boxes, click the box, type `/` and the pattern name, then delete the box.
   4. Update the *Last reviewed* line at the bottom, then publish.
7. **Build the sign-up form** on *Join the Movement* (see below).
8. **Update existing pages.** On **Voting Rights** and the RCV pages, fix the items flagged in the site review: voter ID, LB 125, the “currently in the legislature” wording, and the typos. Add a *Last reviewed* line and alt text.
9. **Set the homepage.** In **Settings → Reading**, choose *Home* as the static homepage.
10. **Rebuild the menu:** Voter Guide (with its six pages under it) · Our Reforms (Open Primaries, Ranked Choice Voting, Voting Rights) · Join the Movement · About.
11. **Clean up.**
    - Trash the “Hello world!” post.
    - Turn off comments in **Settings → Discussion**.
    - Fix the Privacy Policy’s old name, domain and email.
    - Set **Settings → General → Tagline**.
    - Give every image alt text.
12. **Check on a phone**, then share a link with one other person to proofread.

## Sign-up form

On *Join the Movement*, replace the TO DO box with a **Form** block (the Jetpack form built into WordPress.com). Choose a blank form and add these fields in order:

| Field | Type | Required |
| --- | --- | --- |
| First name | Name | Yes |
| Last name | Name | No |
| Email | Email | Yes |
| ZIP code | Text | No |
| County | Dropdown (Nebraska’s 93 counties, or leave as text) | No |
| I’m interested in | Checkbox group: Volunteer · Contact my state senator · Host or attend an event · Election reminders · Donate | No |
| Consent | Consent: “I agree to receive emails from Better Ballots Nebraska. I can unsubscribe at any time.” | Yes |

- **Button text:** Sign me up.
- **Form settings:** send notifications to the group’s email, and set the confirmation message to “Thanks for signing up! We’ll be in touch.”
- **Where entries go:** responses appear under **Feedback → Form Responses** and can be exported to CSV from there.

Once the new form works, retire the old Google Form link everywhere.

## Keeping it current

Without the plugin there are no automatic reminders, so put these on a calendar.

**Each election cycle** (about two months before the first deadline):
- Update the **BBN – Key dates** pattern from the official calendar and delete past dates.
- Click every link in **BBN – Official voter links** to confirm it still works.
- Re-read the Voter Guide pages and update their *Last reviewed* lines.

**After each legislative session:**
- Update **BBN – Our reforms**: change badges between “Working on it” and “Now law”, and add or remove bill numbers.

**Twice a year:**
- Check that every page’s *Last reviewed* date is less than six months old.

## Switching to the plugin later

If you later get plugin uploads (Business plan or another host), most of this carries over:

- Page text stays as it is.
- Replace the three synced patterns with shortcodes: Key dates → `[bbn_key_dates]`, Official voter links → `[bbn_voter_links]`, Our reforms → `[bbn_initiatives]`.
- Replace the Form block with `[bbn_signup_form]`.
- Move the dates and reforms into the plugin’s menu.
- Remove `custom.css` once the plugin’s styling is on.
