"""Patch the four live block templates in place: new light palette, button
gradient variable, and the current assistant. Everything else in them - the
navigation someone edited on the live site - is left exactly as it is."""
import sys, json, base64, re, urllib.request, pathlib
sys.path.insert(0, r'd:\tpm\shi web\website\tools')
from push import SITE, UA, credentials

W = pathlib.Path(r'd:\tpm\shi web\website')
u, a = credentials()
AUTH = 'Basic ' + base64.b64encode(f'{u}:{a}'.encode()).decode()
CONFIRM = '--confirm' in sys.argv

head = (W / 'templates/head.html').read_text(encoding='utf-8')
new_spl = re.search(r':root\.spl\{.*?\}\n:root\.spl body\{.*?\}', head, re.S).group(0)
new_assist = '\n'.join(l for l in (W / 'assistant/assistant.html').read_text(encoding='utf-8').splitlines() if l.strip())
first = new_assist.splitlines()[0]
last = new_assist.splitlines()[-1]


def get(name):
    req = urllib.request.Request(f'{SITE}/wp-json/wp/v2/templates/twentytwentyfive//{name}?context=edit',
                                 headers={'Authorization': AUTH, 'User-Agent': UA})
    return json.loads(urllib.request.urlopen(req).read())['content']['raw']


for name in ['home', 'single', 'archive', 'page']:
    s = get(name)
    orig = s
    # 1. the dark root gets --grad, buttons use it
    a1 = '--gold-line:rgba(251,189,35,.35);--bar-bg:rgba(10,10,11,.88)}'
    assert s.count(a1) == 1, (name, 'root')
    s = s.replace(a1, '--gold-line:rgba(251,189,35,.35);--bar-bg:rgba(10,10,11,.88);--grad:linear-gradient(135deg,var(--gold-hi),var(--gold))}')
    s = s.replace('linear-gradient(135deg,var(--gold-hi),var(--gold))!important', 'var(--grad)!important')
    s = s.replace('background:linear-gradient(135deg,var(--gold-hi),var(--gold));color:var(--on-gold)!important', 'background:var(--grad);color:var(--on-gold)!important')
    s = s.replace('.spb-bar nav a.acct:hover{background:var(--gold);color:#0A0A0B}', '.spb-bar nav a.acct:hover{background:var(--grad);color:var(--on-gold);border-color:transparent}')
    # 2. the light palette
    old_spl = re.search(r':root\.spl\{.*?\}', s, re.S).group(0)
    s = s.replace(old_spl, new_spl, 1)
    # 3. the assistant: from its first line to its last
    k = s.index("Shashi's Assistant - a floating helper")
    i = s.rindex('<style>', 0, k)
    j = s.index('<!-- /wp:html -->', k)
    s = s[:i] + new_assist + chr(10) + s[j:]
    assert s.count("Shashi's Assistant - a floating helper") == 1
    print(name, 'changed', len(orig), '->', len(s), '| consent in assistant:', 'okBox' in s, '| nav kept:', 'Member Area</a>' in s)
    if CONFIRM:
        req = urllib.request.Request(f'{SITE}/wp-json/wp/v2/templates/twentytwentyfive//{name}', data=json.dumps({'content': s}).encode(),
                                     headers={'Authorization': AUTH, 'User-Agent': UA, 'Content-Type': 'application/json'}, method='POST')
        r = json.loads(urllib.request.urlopen(req).read())
        print('   published', r.get('id'))
    if name == 'page':
        pass
