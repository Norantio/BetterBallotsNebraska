#!/usr/bin/env python3
"""
Builds the Path B block kit: synced-pattern JSON files and page layouts in
WordPress block markup, for building the site with core blocks only (no plugin).

Edit the content in this file, then run:  python3 block-kit/src/build.py
Output goes to block-kit/patterns/ and block-kit/pages/.
"""
import html
import json
import os

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

# --------------------------------------------------------------------------
# Block markup helpers. These reproduce what the block editor itself saves,
# so pasted markup loads without "unexpected or invalid content" warnings.
# --------------------------------------------------------------------------


def _attrs(d):
    return " " + json.dumps(d, ensure_ascii=False, separators=(",", ":")) if d else ""


def esc(text):
    return html.escape(text, quote=False)


def p(inner, cls=None):
    a = {"className": cls} if cls else {}
    c = f' class="{cls}"' if cls else ""
    return f"<!-- wp:paragraph{_attrs(a)} -->\n<p{c}>{inner}</p>\n<!-- /wp:paragraph -->"


def h(inner, level=2, cls=None):
    a = {}
    if level != 2:
        a["level"] = level
    if cls:
        a["className"] = cls
    classes = "wp-block-heading" + (f" {cls}" if cls else "")
    return f'<!-- wp:heading{_attrs(a)} -->\n<h{level} class="{classes}">{inner}</h{level}>\n<!-- /wp:heading -->'


def ul(items, cls=None):
    a = {"className": cls} if cls else {}
    classes = "wp-block-list" + (f" {cls}" if cls else "")
    lis = "".join(f"<!-- wp:list-item -->\n<li>{i}</li>\n<!-- /wp:list-item -->" for i in items)
    return f'<!-- wp:list{_attrs(a)} -->\n<ul class="{classes}">{lis}</ul>\n<!-- /wp:list -->'


def group(children, cls=None, layout=None, name=None):
    a = {}
    if name:
        a["metadata"] = {"name": name}
    if cls:
        a["className"] = cls
    if layout:
        a["layout"] = layout
    classes = "wp-block-group" + (f" {cls}" if cls else "")
    inner = "\n\n".join(children)
    return f'<!-- wp:group{_attrs(a)} -->\n<div class="{classes}">{inner}</div>\n<!-- /wp:group -->'


def grid(children, cls, min_width="15rem", name=None):
    return group(children, cls=cls, layout={"type": "grid", "minimumColumnWidth": min_width}, name=name)


def button(text, href):
    return (
        "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n"
        f'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{href}">{esc(text)}</a></div>\n'
        "<!-- /wp:button --></div>\n<!-- /wp:buttons -->"
    )


def link(text, href):
    return f'<a href="{href}">{esc(text)}</a>'


def todo(text):
    """A visible placeholder to replace while building. Styled bright so it can't be missed."""
    return p("<strong>TO DO:</strong> " + esc(text), cls="bbn-todo")


def insert(pattern_title):
    return todo(f"Replace this paragraph with the synced pattern “{pattern_title}” (type / then its name).")


def doc(*blocks):
    return "\n\n".join(blocks) + "\n"


# --------------------------------------------------------------------------
# Content
# --------------------------------------------------------------------------

SOS = "https://sos.nebraska.gov/elections"
CALENDAR = SOS  # Replace with the link to the current cycle's official election calendar.

LINKS = {
    "voter_lookup": ("Check your registration and polling place", "https://www.votercheck.necvr.ne.gov/voterview", "Also shows your sample ballot and mail-ballot status."),
    "register_online": ("Register to vote online", "https://www.nebraska.gov/apps-sos-voter-registration/", "Needs a Nebraska driver’s license or state ID."),
    "register_paper": ("Paper registration form (PDF)", "https://sos.nebraska.gov/sites/sos.nebraska.gov/files/doc/elections/vr-fillable.pdf", "Print, sign and mail to your county election office."),
    "voter_id": ("Voter ID rules", "https://sos.nebraska.gov/voter-id", "Photo ID is required to vote in Nebraska."),
    "state_id": ("Get a free state ID for voting", "https://dmv.nebraska.gov/dl/state-identification-card", "Free from the Nebraska DMV when used for voting."),
    "early_voting": ("Vote early or by mail", "https://sos.nebraska.gov/elections/early-voting", "Any registered voter can vote early. No excuse needed."),
    "county_offices": ("Find your county election office", "https://sos.nebraska.gov/elections/election-officials-contact-information", ""),
    "rights_restored": ("Voting after a felony conviction", "https://sos.nebraska.gov/elections/felon-voting-rights", "Rights are restored once a sentence is complete."),
    "find_senator": ("Find your state senator", "https://nebraskalegislature.gov/senators/senator_find.php", "Look up your district and senator."),
}


def link_cards(keys, name=None):
    cards = []
    for k in keys:
        label, url, note = LINKS[k]
        kids = [h(link(label, url), 3, "bbn-card__title")]
        if note:
            kids.append(p(esc(note), "bbn-card__text"))
        cards.append(group(kids, cls="bbn-card bbn-card--link"))
    return grid(cards, "bbn-cards", name=name)


def guide_cards():
    """Cards that point to the site's own Voter Guide pages."""
    items = [
        ("Register to vote", "/voter-guide/register-to-vote/", "Check your registration or sign up."),
        ("Voter ID", "/voter-guide/voter-id/", "What to bring, and how to get a free ID."),
        ("Vote early or by mail", "/voter-guide/vote-early/", "No excuse needed. Deadlines inside."),
        ("Election Day", "/voter-guide/election-day/", "Find your polling place."),
        ("Key dates", "/voter-guide/key-dates/", "Deadlines for the next election."),
        ("Voting after a felony conviction", "/voter-guide/voting-rights-restored/", "When and how to vote again."),
    ]
    cards = [
        group([h(link(t, u), 3, "bbn-card__title"), p(esc(n), "bbn-card__text")], cls="bbn-card bbn-card--link")
        for t, u, n in items
    ]
    return grid(cards, "bbn-cards")


def date_item(month, day, title, when, note, source, cls=""):
    chip = group([p(month, "bbn-date__month"), p(day, "bbn-date__day")], cls="bbn-date__chip")
    body_kids = [p(esc(title), "bbn-date__title"), p(esc(when), "bbn-date__meta")]
    if note:
        body_kids.append(p(esc(note), "bbn-date__note"))
    body_kids.append(p(link("Official source", source), "bbn-date__source"))
    body = group(body_kids, cls="bbn-date__body")
    return group([chip, body], cls=("bbn-date " + cls).strip())


SOURCE_LINE = p(
    "<em>Source: " + link("Nebraska Secretary of State", SOS)
    + ". Rules can change; confirm with your county election office.</em>",
    "bbn-source",
)


def reviewed():
    return p("Last reviewed: [Month Day, Year] by [name]", "bbn-reviewed")


# --------------------------------------------------------------------------
# Synced patterns (import once under Patterns, then reuse everywhere)
# --------------------------------------------------------------------------

PATTERNS = {
    "bbn-key-dates": (
        "BBN – Key dates",
        doc(
            group(
                [
                    date_item("MON", "DD", "Last day to register by mail or online", "[Weekday, Month Day, Year] · Registration", "", CALENDAR),
                    date_item("MON", "DD", "Last day to request a mail ballot", "[Weekday, Month Day, Year], close of business · Vote by mail", "Your county election office must receive the request by this date.", CALENDAR),
                    date_item("MON", "DD", "Early voting begins at county election offices", "[Weekday, Month Day, Year] · Early voting", "", CALENDAR),
                    date_item("MON", "DD", "Election Day", "[Weekday, Month Day, Year] · Election Day", "Mail ballots must arrive by 8 p.m.", CALENDAR, "bbn-date--election"),
                ],
                cls="bbn-dates",
                name="Key dates",
            )
        ),
    ),
    "bbn-official-voter-links": (
        "BBN – Official voter links",
        doc(link_cards(["voter_lookup", "register_online", "voter_id", "state_id", "early_voting", "county_offices"], name="Official voter links")),
    ),
    "bbn-our-reforms": (
        "BBN – Our reforms",
        doc(
            grid(
                [
                    group([p("Working on it", "bbn-badge"), h(link("Open primaries", "/our-reforms/open-primaries/"), 3, "bbn-card__title"), p("Let every voter help choose the candidates on the general-election ballot, whether or not they belong to a party.", "bbn-card__text")], cls="bbn-card bbn-card--initiative"),
                    group([p("Working on it", "bbn-badge"), h(link("Ranked choice voting", "/ranked-choice-voting/"), 3, "bbn-card__title"), p("Rank candidates in order. If your first choice can’t win, your vote counts for your next choice.", "bbn-card__text")], cls="bbn-card bbn-card--initiative"),
                    group([p("Working on it", "bbn-badge"), h(link("Voting access", "/voting-rights/"), 3, "bbn-card__title"), p("Keep early and mail voting strong, especially for rural voters far from polling places.", "bbn-card__text")], cls="bbn-card bbn-card--initiative"),
                    group([p("Now law", "bbn-badge"), h("Free state ID for voting", 3, "bbn-card__title"), p("Nebraska issues a state ID free of charge when it’s used for voting.", "bbn-card__text"), p("Part of LB 514, signed June 1, 2023.", "bbn-card__note")], cls="bbn-card bbn-card--initiative bbn-status--won"),
                    group([p("Now law", "bbn-badge"), h("Voting rights restored after a sentence", 3, "bbn-card__title"), p("People with a felony conviction can vote again as soon as their sentence is complete, with no two-year wait.", "bbn-card__text"), p("LB 20 took effect July 18, 2024.", "bbn-card__note")], cls="bbn-card bbn-card--initiative bbn-status--won"),
                ],
                "bbn-cards",
                name="Our reforms",
            )
        ),
    ),
    "bbn-join-cta": (
        "BBN – Join call to action",
        doc(
            group(
                [
                    h("Join the movement", 2, "bbn-cta__heading"),
                    p("Better Ballots Nebraska is run by volunteers. Sign up to hear about our work and ways to help.", "bbn-cta__text"),
                    button("Sign me up", "/join/"),
                ],
                cls="bbn-cta",
                layout={"type": "constrained"},
                name="Join call to action",
            )
        ),
    ),
    "bbn-source-line": (
        "BBN – Source line",
        doc(SOURCE_LINE),
    ),
}

# --------------------------------------------------------------------------
# Pages (paste into each page with the Code editor)
# --------------------------------------------------------------------------

PAGES = {
    "01-home": (
        "Home",
        "/",
        doc(
            group(
                [
                    h("Better choices, better candidates, better ideas", 1, "bbn-hero__title"),
                    p("Better Ballots Nebraska is a nonpartisan, volunteer-run group of Nebraska voters working for election reform. We also help every Nebraskan vote with confidence.", "bbn-hero__text"),
                    button("Get ready to vote", "/voter-guide/"),
                ],
                cls="bbn-hero",
                layout={"type": "constrained"},
            ),
            h("Ready to vote?"),
            p("Everything you need for the next election, with information from the Nebraska Secretary of State."),
            guide_cards(),
            h("What we stand for"),
            p("Government should work for the people it serves. We support changes that give voters more real choices and hold leaders accountable."),
            insert("BBN – Our reforms"),
            insert("BBN – Join call to action"),
        ),
    ),
    "02-voter-guide": (
        "Voter Guide",
        "/voter-guide/",
        doc(
            p("Everything you need to vote in Nebraska, in one place. All information comes from the Nebraska Secretary of State."),
            guide_cards(),
            h("Official tools"),
            insert("BBN – Official voter links"),
            h("Coming up"),
            insert("BBN – Key dates"),
            SOURCE_LINE,
            reviewed(),
        ),
    ),
    "03-register-to-vote": (
        "Register to Vote",
        "/voter-guide/register-to-vote/ (parent: Voter Guide)",
        doc(
            p("Check whether you’re already registered, and find your polling place, with the state’s voter lookup."),
            link_cards(["voter_lookup", "register_online", "register_paper", "county_offices"]),
            h("Good to know"),
            ul([
                "You can register online if you have a Nebraska driver’s license or state ID. Otherwise, use the paper form.",
                "If you move to a different Nebraska county, you need to register again in your new county.",
                "If you register by mail for the first time in Nebraska, include a copy of a photo ID or a document showing your name and address.",
            ]),
            h("Registration deadlines"),
            p("See " + link("Key dates", "/voter-guide/key-dates/") + " for the next election’s deadlines."),
            SOURCE_LINE,
            reviewed(),
        ),
    ),
    "04-voter-id": (
        "Voter ID",
        "/voter-guide/voter-id/ (parent: Voter Guide)",
        doc(
            p("Nebraska requires a photo ID to vote. This started with the May 14, 2024 primary and applies to every election since."),
            h("Accepted IDs"),
            p("Your ID must show your name and photo. <strong>It can be expired.</strong>"),
            ul([
                "Nebraska driver’s license or state ID",
                "U.S. passport",
                "Military ID",
                "Tribal ID",
                "Nebraska college or university ID",
                "ID from a Nebraska city, county, school or other political subdivision",
                "Hospital, assisted-living or nursing home record with your name and photo",
            ]),
            h("No ID? Get one free"),
            p("The Nebraska DMV issues a state ID free of charge when you need it for voting."),
            link_cards(["state_id", "voter_id"]),
            h("Voting by mail"),
            p("On your early-voting application, write your Nebraska driver’s license or state ID number, or include a photocopy of an accepted ID."),
            h("If you can’t show ID"),
            p("At the polls you can vote a provisional ballot. If you have a reasonable impediment to getting a photo ID, you can fill out a reasonable impediment certification."),
            SOURCE_LINE,
            reviewed(),
        ),
    ),
    "05-vote-early": (
        "Vote Early or by Mail",
        "/voter-guide/vote-early/ (parent: Voter Guide)",
        doc(
            p("Any registered Nebraska voter can vote early. You don’t need a reason."),
            h("By mail"),
            ul([
                "Request a ballot with the early-voting application. It must be physically signed. You can mail it, fax it, or email a photo or scan to your county election office.",
                "Requests are accepted starting 120 days before an election.",
                "The deadline to request a mailed ballot is close of business on the second Friday before the election.",
                "Return your ballot by mail, at your county election office, or in an official drop box. It must arrive by 8 p.m. on Election Day.",
            ]),
            h("In person"),
            p("Early voting in person happens at your county election office, starting about 30 days before the election."),
            link_cards(["early_voting", "county_offices"]),
            p("See " + link("Key dates", "/voter-guide/key-dates/") + " for the next election’s deadlines."),
            SOURCE_LINE,
            reviewed(),
        ),
    ),
    "06-election-day": (
        "Election Day",
        "/voter-guide/election-day/ (parent: Voter Guide)",
        doc(
            ul([
                "Find your polling place and sample ballot with the state’s voter lookup.",
                "Bring an accepted photo ID. Without one, you can vote a provisional ballot.",
                "If you have an early ballot you haven’t mailed, drop it off at your county election office or an official drop box by 8 p.m.",
            ]),
            link_cards(["voter_lookup", "voter_id", "county_offices"]),
            SOURCE_LINE,
            reviewed(),
        ),
    ),
    "07-voting-rights-restored": (
        "Voting After a Felony Conviction",
        "/voter-guide/voting-rights-restored/ (parent: Voter Guide)",
        doc(
            p("If you were convicted of a felony in Nebraska or anywhere else, your right to vote comes back as soon as you finish your sentence, including any probation or parole. There is no longer a two-year wait (LB 20, in effect since July 18, 2024)."),
            ul([
                "You need to submit a new voter registration application.",
                "A treason conviction is the exception: you must apply to have your civil rights restored first.",
                "Being charged with a felony, without a conviction, does not affect your right to vote.",
            ]),
            link_cards(["rights_restored", "register_online", "county_offices"]),
            SOURCE_LINE,
            reviewed(),
        ),
    ),
    "08-key-dates": (
        "Key Dates",
        "/voter-guide/key-dates/ (parent: Voter Guide)",
        doc(
            p("Upcoming deadlines and election dates for Nebraska voters."),
            insert("BBN – Key dates"),
            SOURCE_LINE,
            reviewed(),
        ),
    ),
    "09-our-reforms": (
        "Our Reforms",
        "/our-reforms/",
        doc(
            p("Nebraska’s voting methods limit voters’ choices and weaken accountability. We support three reforms, and we track the ones that have already become law."),
            insert("BBN – Our reforms"),
            insert("BBN – Join call to action"),
        ),
    ),
    "10-open-primaries": (
        "Open Primaries",
        "/our-reforms/open-primaries/ (parent: Our Reforms)",
        doc(
            p("More than a third of Nebraska voters are not registered with a political party. Open primaries would let every voter help choose the candidates who make it to the general-election ballot."),
            todo("Confirm and source the share of unaffiliated voters with current Secretary of State registration statistics, and add the link."),
            h("How primaries work now"),
            p("Party primaries are run for each party’s registered members. Voters who aren’t registered with a party get a ballot with only the nonpartisan races, unless a party lets them request its ballot."),
            todo("Confirm which parties currently allow unaffiliated voters in their primaries, and cite the source."),
            h("What would change"),
            p("[Describe the open-primary model you support, for example a top-two or top-four primary, and why.]"),
            h("Take action"),
            p("Tell your state senator you support open primaries. Senators on the Government, Military and Veterans Affairs Committee handle election bills."),
            link_cards(["find_senator"]),
            insert("BBN – Join call to action"),
            reviewed(),
        ),
    ),
    "11-join": (
        "Join the Movement",
        "/join/",
        doc(
            p("Better Ballots Nebraska is run by volunteers. Sign up to hear about our work and ways to help."),
            todo("Add a Form block here. See block-kit/README.md → Sign-up form for the exact fields."),
            h("Contact your state senator"),
            p("Senators on the Government, Military and Veterans Affairs Committee handle election bills, but any senator can hear from you. A short, personal message works best: say who you are, where you live, and why the issue matters to you."),
            link_cards(["find_senator"]),
            p("How we use your information: " + link("Privacy Policy", "/privacy-policy/")),
        ),
    ),
    "12-about": (
        "About Better Ballots Nebraska",
        "/about/",
        doc(
            p("Better Ballots Nebraska is a nonpartisan, volunteer-run group of Nebraska voters working to bring open primaries, ranked choice voting and stronger voting access to our state. We started as Rank the Vote Nebraska and changed our name in [year] as our work grew beyond ranked choice voting."),
            h("Our mission"),
            p("To give every Nebraska voter an equal voice in every election."),
            h("Who we are"),
            todo("List board members or volunteer leads by name and role, with a photo if you have one."),
            h("Contact us"),
            ul([
                "Email: [contact@betterballotsnebraska.org]",
                "Facebook: [link]",
                "Instagram: [link]",
            ]),
            insert("BBN – Join call to action"),
        ),
    ),
}


def main():
    pat_dir = os.path.join(ROOT, "patterns")
    page_dir = os.path.join(ROOT, "pages")
    os.makedirs(pat_dir, exist_ok=True)
    os.makedirs(page_dir, exist_ok=True)

    for slug, (title, content) in PATTERNS.items():
        data = {"__file": "wp_block", "title": title, "content": content, "syncStatus": "fully"}
        with open(os.path.join(pat_dir, slug + ".json"), "w", encoding="utf-8") as f:
            json.dump(data, f, ensure_ascii=False, indent=2)
            f.write("\n")

    for slug, (title, url, content) in PAGES.items():
        with open(os.path.join(page_dir, slug + ".html"), "w", encoding="utf-8") as f:
            f.write(content)
    with open(os.path.join(page_dir, "INDEX.md"), "w", encoding="utf-8") as f:
        f.write("# Pages\n\nPaste each file into its page's Code editor (⋮ menu → Code editor).\n\n| File | Page title | Address |\n| --- | --- | --- |\n")
        for slug, (title, url, _) in PAGES.items():
            f.write(f"| `{slug}.html` | {title} | `{url}` |\n")

    print(f"Wrote {len(PATTERNS)} patterns and {len(PAGES)} pages to {ROOT}")


if __name__ == "__main__":
    main()
