"""Write website/landing/webinar/landing.css into /webinar/ and /webinar/my/.

The CSS is inside the pages so that a phone on a slow connection can paint
straight away. Edit landing.css, run this, then copy the pages to the server.

  .venv/Scripts/python.exe website/tools/build_webinar.py
"""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1] / "landing" / "webinar"
css = (ROOT / "landing.css").read_text(encoding="utf-8")
css = re.sub(r"/\*.*?\*/", "", css, flags=re.S)
css = re.sub(r"\s*\n\s*", "", css).strip()
def squeeze(text):
    text = re.sub(r"/\*.*?\*/", "", text, flags=re.S)
    return re.sub(r"\s*\n\s*", "", text).strip()

# /webinar/ also gets mc.css (the masterclass page, 28 Dec 2026), with the website's lotus and
# gold-wave background from mc-bg.txt; /webinar/my/ keeps landing.css alone.
mc = squeeze((ROOT / "mc.css").read_text(encoding="utf-8")).replace("@@BG@@", (ROOT / "mc-bg.txt").read_text(encoding="utf-8").strip())
# /webinar/ is set in Outfit (owner, 29 Dec 2026): landing.css's own Playfair / Montserrat stacks are
# pointed at mc.css's --sans there, so no rule on that page falls back to the old faces.
web = re.sub(r'"(?:Playfair Display",PF,Georgia,serif|Montserrat",MF,sans-serif)', "var(--sans)", css)
web = re.sub(r'@font-face\{font-family:"(?:Playfair Display|PF)"[^}]*\}', "", web)
for page, sheet in (("index.html", web + mc), ("my/index.html", css)):
    f = ROOT / page
    html, n = re.subn(r'(<style id="css">).*?(</style>)', lambda m, s=sheet: m[1] + s + m[2], f.read_text(encoding="utf-8"), flags=re.S)
    assert n == 1, page
    f.write_text(html, encoding="utf-8", newline="\n")
    print(page, len(html))
