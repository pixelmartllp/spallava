"""Builds website/pages/policy.html (page 171) as WordPress blocks.

Privacy notice written for India's Digital Personal Data Protection Act 2023
and the DPDP Rules 2025; the points rules and the not-therapy note are kept.
"""
import pathlib

OUT = pathlib.Path(__file__).resolve().parent.parent / 'pages' / 'policy.html'
blocks = []


def para(html, cls=None):
    if cls:
        blocks.append(f'<!-- wp:paragraph {{"className":"{cls}"}} -->\n<p class="{cls}">{html}</p>\n<!-- /wp:paragraph -->')
    else:
        blocks.append(f'<!-- wp:paragraph -->\n<p>{html}</p>\n<!-- /wp:paragraph -->')


def h2(text, anchor=None):
    if anchor:
        blocks.append(f'<!-- wp:heading {{"anchor":"{anchor}"}} -->\n<h2 class="wp-block-heading" id="{anchor}">{text}</h2>\n<!-- /wp:heading -->')
    else:
        blocks.append(f'<!-- wp:heading -->\n<h2 class="wp-block-heading">{text}</h2>\n<!-- /wp:heading -->')


def ul(items):
    inner = '<!-- /wp:list-item --><!-- wp:list-item -->\n'.join(f'<li>{i}</li>\n' for i in items)
    blocks.append('<!-- wp:list -->\n<ul class="wp-block-list"><!-- wp:list-item -->\n' + inner + '<!-- /wp:list-item --></ul>\n<!-- /wp:list -->')


para('Last updated: 30 December 2026 (notice version 2026-12-30b). This privacy notice explains, in plain language, what personal data shashipallava.com collects, why, how long we keep it, who helps us process it, and how you can use your rights under India&rsquo;s <strong>Digital Personal Data Protection Act, 2023</strong> and the <strong>DPDP Rules, 2025</strong>. The rules for points and the wallet are further below.', 'spm-lede')

h2('Who is responsible for your data')
para('<strong>Shashi Pallava</strong>, Life, Relationship &amp; Mindset Coach, Chandigarh, Punjab, India, decides why and how your data is used on this website - under the Act, the &ldquo;Data Fiduciary&rdquo;.')
para('<strong>Contact for anything about your data:</strong> Shashi Pallava - email <a href="mailto:shashipallava@gmail.com">shashipallava@gmail.com</a>, WhatsApp <a href="https://wa.me/919876732099">+91 98767 32099</a>, or the form at the end of this page.')

h2('What we collect, why, and how long we keep it')
ul([
    '<strong>The webinar invite form</strong> (the window that opens on the site): your name, city, WhatsApp number and email, the page you were reading and the site that sent you. <em>Why:</em> to send you the invite and contact you about that webinar; and, only if you tick the second box, to send you news about Shashi&rsquo;s programs and offers. <em>Kept:</em> up to 2 years after our last contact, or until you withdraw consent.',
    '<strong>Your account</strong> (Member Portal, Play &amp; Grow): your first and last name, email and mobile (WhatsApp) number with its country code, and - only if you choose to give them - your occupation and a few words about what you are going through. You sign in with a one-time code sent to your WhatsApp number or your email (or a password, stored only in scrambled, hashed form that nobody can read). <em>Why:</em> to run your account; the optional answers help Shashi understand you. <em>Kept:</em> while your account is open; deleted when you ask.',
    '<strong>Webinar registration</strong> (shashipallava.com/webinar): your first and last name, mobile number and email; in your profile, your age group, gender, marital status, city and occupation and, only if you choose to answer, whether you have children, what you would like to work on and what you write about yourself; the avatar you choose or, only if you add one, your photo (seen only by you and Shashi&rsquo;s team in the admin area); where you came from (for example a Facebook or Instagram ad); and, for a paid webinar, the UPI transaction ID you send us. <em>Why:</em> to register you, confirm your payment if there is one, send you your personal joining link and the reminders, and, with your profile, so that Shashi understands who she is speaking to and can prepare the session. Those answers are never published or sold, and never shared except the basic details described under &ldquo;Meta (Facebook and Instagram)&rdquo; below. You are registered even if you leave your profile empty. You can log in at shashipallava.com/webinar/my with a code sent to your WhatsApp or email, to see your joining link and to read or change your answers; that device stays logged in for 30 days or until you log out. <em>Kept:</em> 1 year.',
    '<strong>Joining as a member:</strong> we first verify your WhatsApp number with a one-time code, then you give your details and choose a program or membership. Shashi checks your payment and confirms each new account herself, using the details you gave. If she declines, you are told by email and can ask us to delete the account.',
    '<strong>Paying for a program or membership</strong> (Member Portal): the membership you chose, its price, and the UPI transaction ID or bank transfer reference you send us. <em>Why:</em> to confirm your payment and switch your membership on. <em>Kept:</em> while you are a member, and afterwards as long as tax and accounting law requires.',
    '<strong>What you tell us about your emotional difficulties</strong> is optional and confidential: only Shashi reads it, it is never shared or used for marketing, and you can ask us to delete it at any time.',
    '<strong>What you do in the games and missions:</strong> points, answers, level progress, missions completed, the reflections you write, and redeem requests. <em>Why:</em> to keep your progress and wallet; Shashi may read mission reflections to understand how members are doing. <em>Kept:</em> with your account.',
    '<strong>A call back or 1:1 booking request</strong> (in the assistant): your name, number, optional email, preferred date and time, and your message. <em>Why:</em> so Shashi can reach you about that request. <em>Kept:</em> 1 year.',
    '<strong>A data request</strong> (the form below): what you ask for and the details you give. <em>Why:</em> to answer it and to show we did. <em>Kept:</em> 1 year after it is closed.',
    '<strong>Records of your consent:</strong> what you agreed to, when, and under which version of this notice. <em>Why:</em> the Act requires us to be able to show your consent. <em>Kept:</em> as long as the data it covers, and at least 1 year after.',
    '<strong>Webinar registration, programs, membership enquiries and payments</strong> sent through WhatsApp go to Shashi on WhatsApp, not into the website. Payment is by UPI / QR in your own banking app; we do not receive your card or bank details.',
    '<strong>When you visit:</strong> standard visit statistics through Google Analytics and Google Search Console (pages viewed, device type, approximate location), and small files (cookies and local storage) that keep you signed in, remember your light or dark theme, your language, and whether you have already seen or answered the invite form. If you choose Hindi, the page text is sent to Google Translate.',
])
para('We collect only what each form shows you. We do not sell your data or use it to make automated decisions about you. The only company we share it with for advertising is Meta, as described under &ldquo;Who helps us process your data&rdquo; below.')

h2('Your consent')
ul([
    'Every form that collects personal data asks for a <strong>clear tick that is never pre-ticked</strong>, and says what it is for. News about programs and offers has its <strong>own optional tick</strong> - you can say yes to the invite and no to the news.',
    'You can <strong>withdraw consent at any time</strong>, as easily as you gave it: use the form below, reply to any of our emails, or message Shashi on WhatsApp. We then stop using your data for that purpose and delete it unless the law requires us to keep it. Withdrawing does not affect what was done before.',
    'If you withdraw consent for your account, we will have to close the account, because it cannot run without your details.',
])

h2('This website is for adults')
para('Our services are for people aged <strong>18 and over</strong>, and every form asks you to confirm that. We do not knowingly collect data from anyone under 18. If you believe a child has given us their details, tell us and we will delete them.')

h2('Who helps us process your data')
para('These companies process data for us, only to provide their service:')
ul([
    '<strong>Hostinger</strong> - website hosting, the database and our email.',
    '<strong>Google</strong> - visit statistics (Analytics, Search Console) and, if you choose Hindi, translation.',
    '<strong>Meta (WhatsApp)</strong> - when you message Shashi, when she messages you, and when you ask for a sign-in code on WhatsApp.',
    '<strong>piXelmart</strong> - our marketing and enquiry-management partner. When you register for a webinar, ask for the invite, or ask for a call back or a 1:1 session, your name, number, email, city and which form you used go to Shashi\'s enquiry list there, and it sends our WhatsApp messages. What you write about yourself is not sent.',
    '<strong>Zoom</strong> - when you join a live class or webinar, your name and email are visible to the host.',
    '<strong>Meta (Facebook and Instagram)</strong> - the pages of this website, including the webinar page, use the Meta Pixel, and our server also tells Meta about registrations, enquiries and payments, and later whether an enquiry was a good fit or did not go ahead. Neither is used inside the members\' area or when you are logged in. They tell Meta which page was opened, that a registration, an enquiry or a payment was made and its amount, together with your IP address, your browser type and Meta\'s own cookies. When you fill in a form, the pixel may also send Meta the basic details you typed - such as your name, email, phone number, city, gender or date of birth - only in hashed (scrambled) form, so that Meta can match them to a Facebook or Instagram account. <em>Why:</em> to see which of our ads work and show them to people likely to find them useful. What you write about yourself or your difficulties is not sent to Meta. You can limit this in your Facebook or Instagram settings (&ldquo;Your activity off Meta technologies&rdquo; and ad preferences), with your browser\'s tracking protection, or by asking us.',
])
para('Some of these companies store or process data outside India. We use only well-known providers with their own security safeguards, and we will not transfer data to any country the Government of India restricts.')

h2('How we protect it')
para('Data is stored on secured servers, sent only over encrypted connections (HTTPS), and can be opened only by Shashi&rsquo;s administrator account. Passwords are stored in hashed form. Backups are kept in a private area of the server. If a personal data breach happens, we will inform you and the Data Protection Board of India as the law requires, with what happened and what you can do.')

h2('Your rights', 'your-rights')
ul([
    '<strong>Access</strong> - a summary of the personal data we hold about you, what we do with it, and who we have shared it with.',
    '<strong>Correction and erasure</strong> - correct, complete or update your data, or have it deleted when it is no longer needed for the purpose you gave it for.',
    '<strong>Withdraw consent</strong> - at any time, as described above.',
    '<strong>Grievance redressal</strong> - complain to us about how your data was handled. We reply <strong>within 30 days</strong>.',
    '<strong>Nominate</strong> - name someone to exercise these rights for you if you die or become unable to.',
    '<strong>Complain to the Data Protection Board of India</strong> if you are not satisfied with our answer to a grievance.',
])
para('To use any of these rights, send the form below, write to <a href="mailto:shashipallava@gmail.com">shashipallava@gmail.com</a>, or message <a href="https://wa.me/919876732099">+91 98767 32099</a>. We may first confirm that the request really comes from you. In return, the Act asks you to give true information and not to file false or frivolous requests.')
blocks.append('<!-- wp:shortcode -->\n[sp_privacy_form]\n<!-- /wp:shortcode -->')

h2('Language and changes')
para('This notice is written in English. Use the &ldquo;&#2361;&#2367;&#2306;&rdquo; button at the top of the page for a Hindi version (machine translated); if you would like it in another language listed in the Eighth Schedule of the Constitution, ask us. When we change what we collect or why, we update this page, change the version above, and ask for fresh consent where the law requires.')

h2('Points and wallet')
ul([
    'Points are earned in the Brain Game, the Mindset Challenge and the monthly missions. Missions are open to paid members (Revive, Rise &amp; Relive or any membership). Each question pays only on your first attempt, and the games pay a limited number of points per day.',
    '<strong>1 point = &#8377;1</strong> towards a 1:1 session with Shashi or a membership. Points are not cash: they cannot be withdrawn, exchanged for money or transferred to someone else.',
    'You can redeem from 100 points. Redeemed points are held until Shashi confirms the request; if a request is declined, the points are returned to your wallet.',
    'One account per person. Points earned by misusing the website - multiple accounts, automated answers or any trick around the rules - may be removed.',
    'The points rules may change; any change will be shown on this page and will not take away points already in your wallet.',
])

h2('Coaching, not therapy')
para('The content, games and missions on this website are for personal growth and self-reflection. They are not a diagnosis, a psychological test or a replacement for professional medical or mental health care. If you are in crisis in India, call Tele-MANAS on 14416, or 112 in an emergency.')

OUT.write_text('\n'.join(blocks) + '\n', encoding='utf-8')
print('wrote', OUT, len(blocks), 'blocks')
