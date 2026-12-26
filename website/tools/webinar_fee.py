#!/usr/bin/env python
"""Turn the live webinar free for now, or back to its fee, on every page that names it.

    python website/tools/webinar_fee.py free            # dry run: counts only
    python website/tools/webinar_fee.py free --confirm
    python website/tools/webinar_fee.py 499 --confirm   # back to the fee

What people actually pay comes from one line on the page "webinar-details"
(id 76): "Fee: 499", or "Fee: Free for a limited time (usually ₹499)". The
webinar page, the registration and the SEO facts follow that line by
themselves. This script changes the line and the sentences that are typed into
the other pages, live and in this repo. Purge LiteSpeed afterwards.
"""
import pathlib
import sys

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
from push_game import WP  # noqa: E402

WEB = pathlib.Path(__file__).resolve().parent.parent
# (with the fee, while it is free)
DETAILS = [("<p>Fee: 499</p>", "<p>Fee: Free for a limited time (usually ₹499)</p>")]
ASSISTANT = [
    ("**1. Live Webinar - ₹499.**", "**1. Live Webinar - free for a limited time (usually ₹499).**"),
    ("The live webinar is **₹499**.", "The live webinar is **free for a limited time** (usually ₹499)."),
    ("**Live webinar (₹499)**", "**Live webinar (free for a limited time)**"),
]
HOME = [
    ("Live Webinar · ₹499</p>", "Live Webinar · Free for a limited time</p>"),
    ("Fill this in, then pay ₹499 by UPI on the next screen to confirm your seat. Your personal joining link comes by email before we start.",
     "Fill this in, and your personal Zoom link comes on WhatsApp and by email."),
]
# /programme/ has had no webinar card since 18 Dec 2026, so it is no longer changed here
PROGRAMME = [("₹499 <small>· live session</small>", "<s>₹499</s> Free <small>· for a limited time</small>")]
ABOUT = [("<strong>Live Webinar - ₹499.</strong>", "<strong>Live Webinar - free for a limited time (usually ₹499).</strong>")]
LANDING = [('data-fee>₹499</span>', 'data-fee><s>₹499</s> Free</span>')]

LIVE = [("pages/76", DETAILS), ("pages/4", HOME + ASSISTANT), ("pages/363", ABOUT)] + [
    (f"templates/twentytwentyfive//{n}", ASSISTANT) for n in ("home", "single", "archive", "page")]
FILES = [("assistant/assistant.html", ASSISTANT), ("pages/about.html", ABOUT), ("landing/webinar/index.html", LANDING)]


def main() -> int:
    if len(sys.argv) < 2 or sys.argv[1] not in ("free", "499"):
        print(__doc__)
        return 1
    free, confirm, bad = sys.argv[1] == "free", "--confirm" in sys.argv, 0
    wp, todo = WP(), []

    def turn(name, text, pairs):
        nonlocal bad
        for fee, gratis in pairs:
            old, new = (fee, gratis) if free else (gratis, fee)
            n = text.count(old)
            if n == 0 and new in text:
                print("  already:", name, "-", new[:50])
            elif n == 0:
                print("  MISSING:", name, "-", old[:60])
                bad += 1
            text = text.replace(old, new)
        return text

    for path, pairs in LIVE:
        raw = wp.call(f"/wp-json/wp/v2/{path}?context=edit")["content"]["raw"]
        new = turn(path, raw, pairs)
        if new != raw:
            todo.append((path, new))
    for f, pairs in FILES:
        p = WEB / f
        raw = p.read_bytes().decode("utf-8")
        new = turn(f, raw, pairs)
        if new != raw and confirm and not bad:
            p.write_bytes(new.encode("utf-8"))
            print("  file", f)
    if bad:
        print("  nothing saved: the text above is not where it was")
        return 1
    for path, new in todo:
        if not confirm:
            print("  would change", path)
            continue
        got = wp.call(f"/wp-json/wp/v2/{path}", {"content": new})["content"]["raw"]
        print("  saved", path, got == new)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
