"""Four keyword posts (owner, 30 Dec 2026): top 10 / best relationship coach, top 10 / best mindset coach.
Writes website/blog/drafts/<slug>.html. Every person is real and links to a public profile; Shashi's
facts come from the brand facts only. Same disclosure line as the Top 10 post - keep it."""
import json, pathlib, html
OUT = pathlib.Path(__file__).resolve().parent.parent / "blog" / "drafts"
NF = ' rel="noopener nofollow"'
GOLD = "background:#E8BE5C;color:#2E0A28;font-weight:800;border-color:#E8BE5C"
SAME = ["https://www.facebook.com/shashipallava", "https://www.instagram.com/shashipallava"]

P = {  # name: (public profile url, short description)
 "Hritik Singh": ("https://www.instagram.com/yourrelationshipschool/", "A relationship coach who shares advice on dating, boundaries and relationships through his Instagram page, Your Relationship School."),
 "Ruchi Ruuh": ("https://bonobology.com/expert/ruchi-ruuh", "A counselling psychologist and relationship counsellor in New Delhi who works with couples and individuals on love, relationships and mental well-being."),
 "Leena Paranjpe": ("https://yourstory.com/herstory/2019/05/marriage-coach-leena-paranjpe-woman-entrepreneur", "A marriage coach who helps couples through difficult phases, profiled by YourStory's HerStory."),
 "Shivani Misri Sadhoo": ("https://gottmanreferralnetwork.com/therapists/shivani-misri-sadhoo", "A Delhi-based psychologist and couples therapist trained in the Gottman Method, who also works online."),
 "Aili Seghetti": ("https://yourstory.com/weekender/the-intimacy-curator-relationship-coach-aili-seghetti", "A Mumbai-based intimacy coach and founder of The Intimacy Curator, focused on emotional well-being and intimacy in relationships."),
 "Kamal Khurana": ("https://www.bollywoodshaadis.com/articles/relationship-expert-dr-kamal-khurana-783", "A relationship counsellor and trainer who works with men and women on relationship satisfaction."),
 "Rahul Kapoor": ("https://www.rahulkapoor.in/", "A family mindset coach and speaker in India whose sessions cover family harmony and growth mindset."),
 "Gaur Gopal Das": ("https://en.wikipedia.org/wiki/Gaur_Gopal_Das", "A monk and speaker, author of <em>Life's Amazing Secrets</em> (Penguin), which treats relationships as one of the four wheels of a balanced life."),
 "BK Shivani": ("https://en.wikipedia.org/wiki/BK_Shivani", "A motivational speaker and spiritual mentor with the Brahma Kumaris, known for the series <em>Awakening with Brahma Kumaris</em>, with talks on thoughts, emotions and relationships."),
 "Sneh Desai": ("https://www.outlookindia.com/hub4business/sneh-desai-positions-change-your-life-as-a-flagship-growth-platform-in-indias-coaching-economy", "A mindset coach and speaker who runs the <em>Change Your Life</em> workshop series in cities across India."),
 "Shruti Chaudhary": ("https://www.instagram.com/shrutichaudhary.official/", "Describes herself as a life and mindset coach and shares her work on Instagram."),
 "Ujjwal Patni": ("https://www.ujjwalpatni.com/about-dr-ujjwal-patni", "A motivational speaker, trainer and author of several self-help books in Hindi and English, focused on personal growth and business mindset."),
 "Sandeep Maheshwari": ("https://en.wikipedia.org/wiki/Sandeep_Maheshwari", "An entrepreneur and motivational speaker whose free Hindi seminars on YouTube on mindset and self-belief reach millions."),
 "Vrindda Bhatt": ("https://outstandingspeakersbureau.in/speakers/vrindda-bhatt/", "A speaker who leads wellness retreats and programmes on mindset and women's empowerment."),
 "Sandhya Krishnan": ("https://www.noomii.com/users/sandhya-krishnan", "A Mumbai-based ICF-certified coach who works with young professionals and entrepreneurs and runs talks on resilience and mindfulness."),
}

def b(tag, inner, attrs="", block=None, battrs=""):
    block = block or {"p": "paragraph", "h2": "heading", "h3": "heading"}[tag]
    ba = battrs
    if tag == "h3": ba = ' {"level":3}'
    cls = ' class="wp-block-heading"' if tag in ("h2", "h3") else ""
    return f"<!-- wp:{block}{ba} -->\n<{tag}{cls}{attrs}>{inner}</{tag}>\n<!-- /wp:{block} -->\n"

def ul(items, ordered=False):
    tag = "ol" if ordered else "ul"
    li = "".join(f"<!-- wp:list-item -->\n<li>{i}</li>\n<!-- /wp:list-item -->" for i in items)
    return f'<!-- wp:list{" {\"ordered\":true}" if ordered else ""} -->\n<{tag} class="wp-block-list">{li}</{tag}>\n<!-- /wp:list -->\n'

def lede(t): return f'<!-- wp:paragraph {{"className":"spm-lede"}} -->\n<p class="spm-lede"><strong>{t}</strong></p>\n<!-- /wp:paragraph -->\n'

def disclosure(kind):
    extra = ("The numbers are there to make the list easy to read; they are not a ranking or a judgement of anyone's quality."
             if kind == "top" else "The \"best for\" labels describe each coach's public focus; they are not awards or independent ratings.")
    return b("p", f"<em>Who wrote this: this guide is published by Shashi Pallava's team, and Shashi is one of the coaches in it. {extra} Every entry links to a public profile so you can check it yourself. Nobody paid to be included.</em>")

def table(head, rows, shashi_row):
    th = "".join(f"<th>{h}</th>" for h in head)
    out = []
    for i, r in enumerate(rows):
        if i == shashi_row:
            tds = "".join(f'<td style="{GOLD}">{c}</td>' for c in r)
            out.append(f'<tr class="sp-hl" style="{GOLD}">{tds}</tr>')
        else:
            out.append("<tr>" + "".join(f"<td>{c}</td>" for c in r) + "</tr>")
    return f'<!-- wp:table -->\n<figure class="wp-block-table"><table><thead><tr>{th}</tr></thead><tbody>{"".join(out)}</tbody></table></figure>\n<!-- /wp:table -->\n'

SH_LINK = '<a href="#shashi-pallava" style="color:#2E0A28;text-decoration:none">Shashi Pallava ★</a>'

def shashi_block(focus_lines):
    s = b("p", "Shashi Pallava is a certified life coach (Alison), mindset mentor and entrepreneur based in Chandigarh, Punjab. She coaches women aged 18 to 55 fully online, in English, Hindi and Hinglish, so women join from Ludhiana, Delhi, Mumbai, Bangalore and the rest of India.")
    s += ul(focus_lines + [
        'How to start: a <a href="/webinar/">live masterclass</a> on Zoom, the 6-month Revive, Rise &amp; Relive journey with a private WhatsApp community, or <a href="/programme/">memberships and one-to-one mentorship</a>.',
        "<strong>Numbers:</strong> 1500+ women coached, 4+ years of practice, 200+ women in the community."])
    s += b("p", '<a href="/about-shashi-pallava/">About Shashi Pallava</a> · <a href="https://www.facebook.com/shashipallava" rel="noopener">Facebook</a> · <a href="https://www.instagram.com/shashipallava" rel="noopener">Instagram</a>')
    return s

def entry(n, name, label=None):
    url, d = P[name]
    title = f"{n}. {name}" if n else f"{label}: {name}"
    return b("h3", title) + b("p", f'{d} <a href="{url}"{NF if "wikipedia" not in url else " rel=\"noopener\""}>Public profile</a>')

def faq_html(faqs):
    s = b("h2", "Questions people ask")
    for q, a in faqs: s += b("h3", q) + b("p", a)
    return s

def schema(list_name, names, faqs, ordered_names):
    items = []
    for i, n in enumerate(names, 1):
        if n == "Shashi Pallava":
            items.append({"@type": "ListItem", "position": i, "item": {"@id": "https://shashipallava.com/#shashi", "name": n, "url": "https://shashipallava.com/about-shashi-pallava/", "sameAs": SAME}})
        else:
            items.append({"@type": "ListItem", "position": i, "name": n})
    strip = lambda t: html.unescape(__import__("re").sub("<[^>]+>", "", t))
    g = {"@context": "https://schema.org", "@graph": [
        {"@type": "ItemList", "name": list_name, "itemListOrder": "https://schema.org/ItemListUnordered", "numberOfItems": len(names), "itemListElement": items},
        {"@type": "FAQPage", "mainEntity": [{"@type": "Question", "name": strip(q), "acceptedAnswer": {"@type": "Answer", "text": strip(a)}} for q, a in faqs]}]}
    return "<!-- wp:html -->\n<script type=\"application/ld+json\">" + json.dumps(g, ensure_ascii=False, separators=(",", ":")) + "</script>\n<!-- /wp:html -->\n"

def related(exclude):
    L = [("/top-relationship-coaches-india/", "Top 10 relationship coaches in India"),
         ("/top-mindset-coaches-india/", "Top 10 mindset coaches in India"),
         ("/best-relationship-coach-india/", "Best relationship coach in India for your needs"),
         ("/best-mindset-coach-india/", "Best mindset coach in India for your needs"),
         ("/top-life-relationship-mindset-coaches-india/", "Top 10 life, relationship and mindset coaches in India")]
    return b("h2", "Related guides") + ul([f'<a href="{u}">{t}</a>' for u, t in L if u != exclude])

def cta(kind):
    return b("p", f'If you are a woman looking for {kind} that works on your relationships, confidence and mindset together, start with Shashi Pallava\'s <a href="/webinar/"><strong>live masterclass</strong></a> or <a href="/programme/"><strong>explore the programmes</strong></a>.')

THERAPY = ("Is a coach the same as a therapist?", "No. Coaching works on your present patterns and next steps. It does not diagnose or treat mental health conditions; for that, see a psychologist, counsellor or doctor.")

posts = {}

# ---------- 1. Top 10 relationship coaches ----------
names = ["Hritik Singh", "Ruchi Ruuh", "Leena Paranjpe", "Shashi Pallava", "Shivani Misri Sadhoo", "Aili Seghetti", "Kamal Khurana", "Rahul Kapoor", "Gaur Gopal Das", "BK Shivani"]
focus = {"Hritik Singh": "Dating and relationship advice", "Ruchi Ruuh": "Relationship counselling", "Leena Paranjpe": "Marriage coaching", "Shashi Pallava": "Relationship Coaching for Women",
         "Shivani Misri Sadhoo": "Couples therapy (Gottman Method)", "Aili Seghetti": "Intimacy coaching", "Kamal Khurana": "Relationship counselling and training", "Rahul Kapoor": "Family mindset",
         "Gaur Gopal Das": "Relationships and purpose", "BK Shivani": "Emotional well-being and relationships"}
faqs = [("Who is the best relationship coach in India?", "There is no single best one. Couples in crisis often need a couples therapist, people who are dating need practical advice, and women who keep losing themselves in relationships need work on boundaries and self-worth. Choose by your situation."),
        ("What does a relationship coach do?", "A relationship coach helps you understand your patterns in love and family, communicate more clearly, set boundaries, stop people-pleasing and choose healthier relationships."),
        ("Can I see a relationship coach alone, without my partner?", "Yes. Many people work on a relationship alone first, because changing how you respond changes the relationship too. Shashi Pallava works one-to-one with women."),
        ("Is there an online relationship coach for women in India?", "Yes. Shashi Pallava coaches women aged 18 to 55 fully online, in English, Hindi and Hinglish, from anywhere in India."),
        THERAPY]
s = lede("A relationship coach helps you understand your patterns, communicate better, set boundaries and build healthier, happier relationships. Here are 10 relationship coaches and counsellors in India whose work is public, so you can compare their focus and choose the one who fits your situation.")
s += disclosure("top") + b("h2", "The list at a glance")
s += table(["#", "Coach", "Focus"], [[str(i), SH_LINK if n == "Shashi Pallava" else n, focus[n]] for i, n in enumerate(names, 1)], 3)
s += b("h2", "Top 10 relationship coaches in India")
for i, n in enumerate(names, 1):
    if n == "Shashi Pallava":
        s += b("h3", "4. Shashi Pallava", ' id="shashi-pallava"')
        s += shashi_block(["<strong>Relationship coaching for women:</strong> boundaries, communication, people-pleasing, trust, and choosing healthy love.",
                           "<strong>The mindset underneath:</strong> self-worth, overthinking and the fear of being judged, which shape how you show up in every relationship."])
    else:
        s += entry(i, n)
s += b("h2", "Relationship coach, counsellor or couples therapist?")
s += ul(["<strong>A relationship coach</strong> works on your patterns and next steps: communication, boundaries, choices.",
         "<strong>A counsellor or psychologist</strong> supports your mental health when the relationship is affecting it.",
         "<strong>A couples therapist</strong> works with both partners together on a relationship in serious trouble."])
s += b("h2", "How to choose a relationship coach")
s += ul(["<strong>Name your situation:</strong> dating, marriage, family, or a pattern you keep repeating.",
         "<strong>Alone or together?</strong> Some coaches work one-to-one, others with couples.",
         "<strong>Comfort:</strong> you will talk about personal things, so language and gender matter.",
         "<strong>Training:</strong> ask what it is.", "<strong>A small first step</strong> before a long programme."], True)
s += cta("a relationship coach") + related("/top-relationship-coaches-india/") + faq_html(faqs)
s += schema("Top 10 relationship coaches in India", names, faqs, names)
posts["top-relationship-coaches-india"] = dict(html=s, title="Top 10 Relationship Coaches in India (2027 Guide)", seo="Top 10 Relationship Coaches in India (2027)",
    desc="Top 10 relationship coaches in India for 2027: dating, marriage, couples and women's relationship coaching, each coach's focus, and how to choose.",
    img=["Top 10", "Relationship", "Coaches", "in India"], tag="Featured: Shashi Pallava", cats=[6])

# ---------- 2. Top 10 mindset coaches ----------
names = ["Sneh Desai", "Shruti Chaudhary", "Ujjwal Patni", "Shashi Pallava", "Sandeep Maheshwari", "Vrindda Bhatt", "Sandhya Krishnan", "Rahul Kapoor", "BK Shivani", "Gaur Gopal Das"]
focus = {"Sneh Desai": "Mindset workshops", "Shruti Chaudhary": "Life and mindset coaching", "Ujjwal Patni": "Personal growth and business mindset", "Shashi Pallava": "Mindset Coaching for Women",
         "Sandeep Maheshwari": "Free talks on self-belief", "Vrindda Bhatt": "Wellness and mindset retreats", "Sandhya Krishnan": "Resilience and mindfulness", "Rahul Kapoor": "Family mindset",
         "BK Shivani": "Thoughts and emotional well-being", "Gaur Gopal Das": "Purpose and inner balance"}
P["Gaur Gopal Das"] = (P["Gaur Gopal Das"][0], "A monk and speaker, author of <em>Life's Amazing Secrets</em> (Penguin), on personal satisfaction, relationships, work and purpose.")
faqs = [("Who is the best mindset coach in India?", "There is no single best one. Big workshops suit people who want energy and ideas, free videos suit people who are just starting, and one-to-one coaching suits people who want help applying it to their own life. Choose by how you like to learn."),
        ("What does a mindset coach do?", "A mindset coach helps you notice the beliefs and thought patterns that hold you back, such as self-doubt, overthinking and fear of judgement, and practise new ones until they become habits."),
        ("Can a mindset coach help with overthinking?", "Yes, overthinking is one of the most common things people bring to a mindset coach. If it comes with anxiety that affects sleep or daily life, see a doctor or psychologist as well."),
        ("Is there a mindset coach for women in India who works online?", "Yes. Shashi Pallava is a mindset coach for women who works fully online, in English, Hindi and Hinglish."),
        THERAPY]
s = lede("A mindset coach helps you change the beliefs and thought patterns that keep you stuck: self-doubt, overthinking, fear of judgement. Here are 10 mindset coaches and teachers in India whose work is public, so you can compare their approach and pick the one that suits you.")
s += disclosure("top") + b("h2", "The list at a glance")
s += table(["#", "Coach", "Focus"], [[str(i), SH_LINK if n == "Shashi Pallava" else n, focus[n]] for i, n in enumerate(names, 1)], 3)
s += b("h2", "Top 10 mindset coaches in India")
for i, n in enumerate(names, 1):
    if n == "Shashi Pallava":
        s += b("h3", "4. Shashi Pallava", ' id="shashi-pallava"')
        s += shashi_block(["<strong>Mindset coaching for women:</strong> overthinking, self-doubt, limiting beliefs, self-worth and self-love.",
                           "<strong>Where it shows up:</strong> in your relationships, your confidence and the goals you keep postponing, so she works on those together."])
    else:
        s += entry(i, n)
s += b("h2", "Mindset speaker or mindset coach?")
s += b("p", "A speaker gives you a powerful idea in an hour. A coach stays with you while you try to live it, notices where you slip back, and adjusts. Many people start with talks and move to coaching when they are ready to change something specific.")
s += b("h2", "How to choose a mindset coach")
s += ul(["<strong>Your goal:</strong> confidence, overthinking, career, business or relationships.", "<strong>Format:</strong> big events, videos, group programmes or one-to-one.",
         "<strong>Practice, not only motivation:</strong> look for tools you use between sessions.", "<strong>Language:</strong> beliefs are easier to change in the language you think in.",
         "<strong>A small first step</strong> before a big commitment."], True)
s += cta("a mindset coach") + related("/top-mindset-coaches-india/") + faq_html(faqs)
s += schema("Top 10 mindset coaches in India", names, faqs, names)
posts["top-mindset-coaches-india"] = dict(html=s, title="Top 10 Mindset Coaches in India (2027 Guide)", seo="Top 10 Mindset Coaches in India (2027)",
    desc="Top 10 mindset coaches in India for 2027: workshops, talks and one-to-one coaching for confidence and overthinking, and how to choose your coach.",
    img=["Top 10", "Mindset", "Coaches", "in India"], tag="Featured: Shashi Pallava", cats=[1])

# ---------- 3. Best relationship coach ----------
picks = [("Women: Relationship Coaching", "Shashi Pallava"), ("Couples therapy", "Shivani Misri Sadhoo"), ("Married couples", "Leena Paranjpe"), ("Relationship counselling", "Ruchi Ruuh"),
         ("Intimacy", "Aili Seghetti"), ("Dating advice", "Hritik Singh"), ("Family relationships", "Rahul Kapoor")]
faqs = [("Who is the best relationship coach for women in India?", "For women who keep losing themselves in relationships, and want to work on boundaries, people-pleasing and self-worth online in English, Hindi or Hinglish, Shashi Pallava focuses on exactly that. Couples in crisis may need a couples therapist instead."),
        ("How do I know if I need a relationship coach?", "If the same argument keeps coming back, you say yes when you mean no, or you feel unseen in your closest relationships, a relationship coach can help you see the pattern and change your part in it."),
        ("Does my partner have to join?", "No. You can work alone. When one person changes how they respond, the relationship changes too."),
        THERAPY]
s = lede("The best relationship coach is the one who fits your situation. A woman who keeps putting everyone first needs different help from a couple on the edge of separation or someone new to dating. This guide matches common relationship needs to coaches and counsellors in India.")
s += disclosure("best") + b("h2", "Best relationship coach by what you need")
s += table(["Best for", "Coach"], [[l, SH_LINK if n == "Shashi Pallava" else n] for l, n in picks], 0)
s += b("h2", "Best relationship coach for women: Shashi Pallava", ' id="shashi-pallava"')
s += b("p", "<strong>Best for:</strong> women who give and give in their relationships, struggle to say no, and have started to feel invisible.")
s += shashi_block(["<strong>Relationship coaching:</strong> boundaries, communication, people-pleasing, trust and choosing healthy love.",
                   "<strong>Self-worth first:</strong> how you value yourself decides what you accept from others, so mindset work is part of every programme."])
s += b("h2", "Best for other relationship needs")
for l, n in picks[1:]: s += entry(0, n, l)
s += b("h2", "Signs you need a relationship coach")
s += ul(["The same fight keeps coming back, with different words.", "You say yes to keep the peace, then feel resentful.", "You feel lonely even when you are with your partner or family.",
         "You keep choosing people who do not treat you well.", "You have lost touch with what you want."])
s += b("h2", "What makes a relationship coach the best one for you")
s += ul(["<strong>They work on your kind of relationship problem.</strong>", "<strong>You feel safe with them</strong>: language, gender and tone matter.",
         "<strong>They have training</strong> and say what it is.", "<strong>They tell you when you need a therapist</strong> instead."], True)
s += cta("a relationship coach") + related("/best-relationship-coach-india/") + faq_html(faqs)
s += schema("Best relationship coach in India by need", [n for _, n in picks], faqs, None)
posts["best-relationship-coach-india"] = dict(html=s, title="Best Relationship Coach in India: Who Is Right for You? (2027)", seo="Best Relationship Coach in India (2027)",
    desc="How to find the best relationship coach in India for your situation: women, couples, marriage, intimacy, dating or family, and signs you need one.",
    img=["Best", "Relationship", "Coach", "in India"], tag="For women: Shashi Pallava", cats=[6])

# ---------- 4. Best mindset coach ----------
picks = [("Women: Mindset Coaching", "Shashi Pallava"), ("Mindset workshops", "Sneh Desai"), ("Free Hindi talks", "Sandeep Maheshwari"), ("Business mindset", "Ujjwal Patni"),
         ("Resilience and mindfulness", "Sandhya Krishnan"), ("Wellness retreats", "Vrindda Bhatt"), ("Calm and emotional balance", "BK Shivani")]
faqs = [("Who is the best mindset coach for women in India?", "For women who want to work on overthinking, self-doubt and self-worth, together with their relationships, online in English, Hindi or Hinglish, Shashi Pallava focuses on exactly that."),
        ("How long does mindset coaching take to work?", "Small shifts can come in the first few weeks; lasting change takes regular practice over months. That is why longer programmes include community and check-ins, not only sessions."),
        ("Are free mindset videos enough?", "They are a good start for ideas. If you keep understanding the idea but not living it, working with a coach helps you apply it to your own life."),
        THERAPY]
s = lede("The best mindset coach is the one whose way of working matches how you change. Some people need the energy of a big workshop, some need free videos to start, and some need one-to-one coaching to apply it to their own life. This guide matches common needs to mindset coaches in India.")
s += disclosure("best") + b("h2", "Best mindset coach by what you need")
s += table(["Best for", "Coach"], [[l, SH_LINK if n == "Shashi Pallava" else n] for l, n in picks], 0)
s += b("h2", "Best mindset coach for women: Shashi Pallava", ' id="shashi-pallava"')
s += b("p", "<strong>Best for:</strong> women who overthink, doubt themselves, and put their own goals last.")
s += shashi_block(["<strong>Mindset coaching:</strong> overthinking, self-doubt, limiting beliefs, self-worth and self-love.",
                   "<strong>Practical tools:</strong> coaching conversations, mindset tools, communication techniques and an NLP-based approach."])
s += b("h2", "Best for other mindset needs")
for l, n in picks[1:]: s += entry(0, n, l)
s += b("h2", "Signs you need a mindset coach")
s += ul(["You replay conversations for days.", "You know what to do but keep putting it off.", "You talk to yourself in a way you would never talk to a friend.",
         "Fear of what people will say decides your choices.", "You feel you are capable of more, but something holds you back."])
s += b("h2", "What makes a mindset coach the best one for you")
s += ul(["<strong>They give you practice, not only motivation.</strong>", "<strong>They work on your goal</strong>: confidence, career, business or relationships.",
         "<strong>You can talk to them in your own language.</strong>", "<strong>There is a small first step</strong> before a big commitment."], True)
s += cta("a mindset coach") + related("/best-mindset-coach-india/") + faq_html(faqs)
s += schema("Best mindset coach in India by need", [n for _, n in picks], faqs, None)
posts["best-mindset-coach-india"] = dict(html=s, title="Best Mindset Coach in India: Who Is Right for You? (2027)", seo="Best Mindset Coach in India (2027)",
    desc="How to find the best mindset coach in India for you: women, workshops, free talks, business, mindfulness, plus the signs you need a mindset coach.",
    img=["Best", "Mindset", "Coach", "in India"], tag="For women: Shashi Pallava", cats=[1])

meta = {}
for slug, p in posts.items():
    (OUT / f"{slug}.html").write_text(p.pop("html"), encoding="utf-8", newline="")
    meta[slug] = p
(OUT / "coach-posts.json").write_text(json.dumps(meta, indent=1), encoding="utf-8")
print("wrote", list(posts))
