=== Lynbro Cookie Consent ===
Contributors: lynbro
Tags: cookie consent, cookie banner, cookie notice, gdpr, consent mode
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.7.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free, multilingual cookie consent banner — GDPR/ePrivacy & Google Consent Mode v2 ready, equal Reject button, no pageview limits.

== Description ==

A free, multilingual and fully configurable cookie consent banner for WordPress.
It is GDPR/ePrivacy and Google Consent Mode v2 ready out of the box, with an
equally prominent "Reject all" button (in line with Datatilsynet / EDPB guidance)
and no pageview or domain limits. Everything runs locally — no account, no cloud,
no external requests on the front end.

This plugin helps you with cookie compliance but does not constitute legal advice.

Source code and issue tracker on GitHub:
https://github.com/andrey-tut/lynbro-cookie-consent

**Free features:**

* Accessible banner in the footer with equal Accept all / Reject all / Save
  preferences buttons (rejection-equality, no dark patterns).
* Granular consent categories: Necessary (always on), Preferences, Statistics,
  Marketing — with per-category toggles and descriptions.
* Script blocking before consent: mark scripts as
  `type="text/plain" data-lynbro-cc="statistics|marketing"` and they only run
  after the matching category is granted. Helper function included.
* Microsoft consent signals — free: UET Consent Mode and Microsoft Clarity
  consentv2 follow the visitor's choice (required by Microsoft in the EEA/UK/CH).
* Google Consent Mode v2 — free, basic or advanced: all signals default to "denied" before consent
  (ad_storage, analytics_storage, ad_user_data, ad_personalization,
  functionality_storage, personalization_storage, security_storage), updated
  after the visitor chooses.
* Geo-aware consent model: EU/EEA/UK/Switzerland → opt-in, US → opt-out (CCPA/CPRA), rest of
  world → notice. Region detected from CDN/edge headers (e.g. Cloudflare); safe
  opt-in fallback when unknown. No external geolocation API.
* Embed/iframe consent placeholders: YouTube, Vimeo, Google Maps, social embeds,
  reCAPTCHA and more are blocked until consent and replaced with a tidy,
  translatable placeholder with an "allow" button (and an optional "always allow
  this service" choice). Zero layout shift — placeholders reserve the iframe size.
* Automatic blocking of well-known trackers by a built-in catalog (Google
  Analytics/GA4, Google Tag Manager, Meta Pixel, Hotjar, Microsoft Clarity,
  LinkedIn, TikTok and more) in addition to manual script marking — whether the
  tag is enqueued by a plugin or pasted into the page by a theme, a header-code
  plugin or a page builder. Extendable via a filter. Tags hard-coded in a
  theme's header.php above `wp_head()` run before any plugin can act; move them
  into a header-code plugin and they are blocked too.
* Global Privacy Control (GPC): honors the browser opt-out signal and, in
  opt-out mode, automatically applies it with a visible confirmation (California
  CPRA 2026).
* CCPA / CPRA "Do Not Sell or Share My Personal Information" link in opt-out mode.
* Cache & performance friendly: the consent core is automatically excluded from
  delay/defer/minify/combine of WP Rocket, LiteSpeed, SiteGround Optimizer,
  Autoptimize and Cloudflare Rocket Loader, with zero layout shift (CLS).
* Full customization without code: light/dark/auto theme (follows the visitor's
  system), separate light and dark color sets, position (bottom bar, top bar,
  floating box with corner choice, center modal), live admin preview and a
  WCAG-AA contrast validator.
* Floating "Cookie settings" button (toggle, corner, label, icon) plus the
  shortcode `[lynbro_cookie_settings]` to re-open the banner at any time.
* Local consent log (proof of consent) stored in your own database — with the
  policy version, chosen categories, method, language and region, and an
  anonymised hash instead of a raw IP address. Includes an admin viewer and a
  full CSV export of the entire log.
* WP Consent API compatible: registers as the consent provider and notifies other
  plugins (functional / preferences / statistics / marketing).
* Settings import/export (JSON), per-page/post exclusions and policy versioning
  with automatic re-consent when the version changes. No "accept on scroll".
* Accessibility: visible focus, ARIA roles, focus trap in the modal, large touch
  targets, RTL ready, reduced-motion support.
* Private, cookieless statistics — stored only in your own database and fully
  aggregated (no IP address, no visitor identifier, no personal data). See how
  many visitors accept, reject or open preferences, the accept rate per period,
  the average time to decision and the browser-language / device / OS mix. On by
  default; can be turned off in one click.
* Optional benchmark sharing (off by default): when you opt in, the plugin sends
  only aggregated weekly numbers and your site domain to the Lynbro portal so you
  can see how your accept rate compares to the average. No visitor data is sent.
* Built-in feedback form: send ideas, requests or bug reports to the developers
  straight from the admin (only when you click Send).
* Language on demand: request a translation for a locale that isn't bundled; it
  is stored in your uploads folder (update-safe) and activated automatically.
* Lightweight vanilla JavaScript (no jQuery), no front-end external requests
  beyond an optional, non-blocking statistics beacon to your own site.
* Truly multilingual and cache-safe: the initial banner language follows a
  cache-safe cascade (current page language of Polylang/WPML/TranslatePress →
  site language → English). Optional browser auto-detection and an in-banner
  language switcher pick the best language entirely in the visitor's browser,
  so full-page caches are never affected.
* Edit banner texts per language in the admin (title, description, buttons,
  category names and descriptions), with the priority your override → bundled
  translation → default. You can even add your own locale and texts.
* Fully translatable. Ships with 35 bundled languages — including all 24
  official EU languages (Danish, German, French, Spanish, Italian, Dutch,
  Polish, Swedish, Greek and more) — plus any other locale on demand and via
  translate.wordpress.org.
* Developer-friendly: filters and a JS API
  (`window.LynbroCookieConsent.getConsent() / .openSettings() / .onChange()`).

Every feature listed here is included for free, with no pageview limits and
nothing locked behind a paywall.

== Installation ==

= Install =

From your dashboard (recommended):

1. Go to **Plugins → Add New** and search for "Lynbro Cookie Consent".
2. Click **Install Now**, then **Activate**.

Or upload it manually:

1. Download the .zip and go to **Plugins → Add New → Upload Plugin**, choose the
   file and click **Install Now**, then **Activate**. (Or extract the folder to
   `/wp-content/plugins/lynbro-cookie-consent` and activate it from the Plugins screen.)

= It works out of the box =

On activation the banner goes live immediately with safe, GDPR-ready defaults — an
equally prominent "Reject all", all non-essential cookies denied until consent, and
Google Consent Mode v2 set to "denied". You do not have to configure anything to be
compliant. Everything below is optional fine-tuning under **Settings → Cookie Consent**.

= Recommended first steps =

1. **Categories** — review the consent categories (Necessary, Preferences, Statistics,
   Marketing) and edit their names/descriptions if you like.
2. **Region mode** — choose how consent behaves by region (EU/EEA opt-in, US opt-out
   / CCPA, rest-of-world notice), or keep the safe opt-in default.
3. **Block your scripts** — for trackers added by hand, mark them as
   `<script type="text/plain" data-lynbro-cc="statistics">…</script>` (or `marketing`);
   well-known trackers (GA4, GTM, Meta Pixel, Hotjar, Clarity, …) are auto-blocked.
4. **Google Consent Mode v2** — if you use Google Analytics/Ads/Tag Manager, leave it
   enabled; signals default to "denied" and update to the visitor's choice automatically.
5. **Design** — pick a layout (bottom/top bar, floating box, center modal), colours and
   the floating "Cookie settings" button, with a live device-switchable preview.
6. **Languages** — 35 languages ship in the box; enable browser auto-detection and the
   in-banner switcher, or edit texts per language (you can add your own locale too).

= Verify =

Open your site in a private window — the banner should appear. Choose an option, then
re-open it via the floating button or the `[lynbro_cookie_settings]` shortcut to change
it. Proof-of-consent records and cookieless statistics appear under
**Settings → Cookie Consent → Consent Log / Statistics**.

== Frequently Asked Questions ==

= Is it really completely free? =
Yes. The plugin handles the complete compliance flow — banner, categories,
script blocking, Google Consent Mode v2, geo-aware modes, analytics, the consent
log and translations — with nothing locked behind a paywall and no pageview
limits. There is nothing to buy.

= Does it call any external service? =
By default the front end makes no third-party requests: the visitor's choice is
kept in a first-party cookie, and the optional statistics beacon goes only to
your own site (same domain). Three features can contact the Lynbro portal, and
all three are opt-in actions you control: benchmark sharing (off by default),
the feedback form (only when you click Send) and "request a language" (only when
you click Request). Each sends aggregated data only — never a visitor IP or any
personal data. See the "External services" section below for full details.

= How do I block my analytics/marketing scripts until consent? =
Output them as `<script type="text/plain" data-lynbro-cc="statistics">...</script>`
(or `marketing`). They are activated automatically once the visitor grants that
category. A helper function `lynbro_cookie_consent_blocked_script()` is provided.

= Does it support Google Consent Mode v2? =
Yes, for free, in both flavours. Signals default to "denied" before consent and
are updated to match the visitor's choice. Basic (the default): Google Analytics,
Tag Manager and Google Ads wait until the visitor consents. Advanced (Consent Mode
tab): Google tags load at once with every signal denied and send cookieless pings,
which Google uses for conversion modelling; no Google cookie is set before consent,
but the browser does contact Google.

= Does it send Microsoft's consent signals (UET, Clarity)? =
Yes. Microsoft Advertising (UET Consent Mode) starts with ad_storage denied, and
Microsoft Clarity receives its consentv2 signal; both follow the visitor's choice.
Microsoft requires these signals for visitors from the EEA, the UK and Switzerland.

= What about Matomo? =
Matomo is not held back. The plugin turns on Matomo's own consent setting
(requireCookieConsent): Matomo counts visits without cookies before consent and
only sets its cookies once the Statistics category is granted. A site that wants
Matomo blocked entirely can return false from the
`lynbro_cookie_consent_matomo_cookieless` filter.

= Is it an IAB TCF / Google-certified CMP? Can I run AdSense with it? =
No. It is not an IAB TCF CMP and not on Google's list of certified CMPs. Google
Analytics 4 and Google Ads work with it through Consent Mode. If your site shows
ads through Google AdSense, Ad Manager or AdMob to visitors in the EEA, the UK or
Switzerland, Google requires a certified CMP that uses the IAB TCF — use one of
those for that site.

= Will it block my payment or checkout? =
No. Payment and checkout providers (Stripe, PayPal, Klarna, QuickPay, MobilePay,
Vipps, Adyen, Braintree, Apple Pay, Google Pay) and anti-spam challenges such as
Cloudflare Turnstile are not in the blocking catalogs, so they work before consent.
WooCommerce order attribution reads the visitor's choice through the WP Consent API
when that plugin is installed.

= How does the banner choose its language? =
It uses a cache-safe cascade: the current page language (when Polylang, WPML or
TranslatePress is active), then your site language, then English. If you enable
"auto-detect visitor language", the banner additionally picks the best of your
offered languages from the visitor's browser — and that choice is made in the
browser, so it never breaks full-page caching. You can also enable an in-banner
language switcher. Texts can be overridden per language under Settings → Cookie
Consent → Languages, including adding your own locale.

= Does it block embedded videos and maps? =
Yes. With "Embed placeholders" enabled, iframes from YouTube, Vimeo, Google Maps,
social networks, reCAPTCHA and similar providers are blocked until the visitor
consents (or clicks "allow" on the placeholder) — in post content, in block-theme
templates and template parts (a map in the footer), in block and text widgets and
in Elementor widgets, including Theme Builder headers and footers. The detection
is local; no external request is made to identify or block an embed. An iframe
that a script creates later (for example a video player built by the YouTube
JavaScript API) is not covered yet.

= Does it honor Global Privacy Control (GPC)? =
Yes. In opt-out (US/CCPA) mode, visitors whose browser sends a GPC signal are
automatically opted out of non-essential cookies and shown a visible
confirmation, as required by California from 2026.

= Where is the consent log stored? =
In a dedicated table in your own WordPress database. No raw IP address is stored;
only a salted, anonymised hash is kept for de-duplication. You can view recent
records and export the complete log as CSV from Settings → Cookie Consent →
Consent Log.

= Is it compatible with caching plugins? =
Yes. Consent state lives client-side (first-party cookie + JS), so it is never
baked into cached HTML, and the consent core is automatically excluded from
delay/defer/minify/combine of WP Rocket, LiteSpeed, SiteGround Optimizer,
Autoptimize and Cloudflare Rocket Loader. In the automatic (geo) mode, a page made
for a visitor outside Europe (opt-out or notice) is marked as not cacheable for
page caches and CDNs, so a cached copy can never reach a European visitor; opt-in
pages stay cacheable. As a second safeguard the banner always uses opt-in for a
visitor whose time zone is in Europe.

= Visitors still see the old banner after I changed it. Why? =
A cache keeps an older copy of the page, and you do not notice it because WordPress
gives fresh pages to people who are signed in. When you save the settings, the plugin
clears the page cache of WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache,
WP Fastest Cache, WP-Optimize, Cache Enabler, Speed Optimizer (SiteGround), Breeze,
Hummingbird, Nginx Helper, Lynbro Cache and the Cloudflare plugin. If your hosting or
a CDN has a cache of its own, the settings screen checks your home page as a visitor
gets it and tells you when it is still the old one: clear that cache in the hosting
panel or the CDN.

= Does consent carry over between sites of a multisite network? =
Sites on their own domain or sub-domain each have their own choice. Sites in
sub-folders of one domain (example.com/news/) get their own consent cookie,
limited to their path, so a choice on one site is not taken as a choice on
another. To share one choice across a network run by one company, use the
`lynbro_cookie_consent_cookie_scope` filter.

= Can a pasted Google tag still contact Google before consent? =
A tag pasted into the page (gtag.js, GTM) is held back and does not run, but a
browser may fetch the file early while it reads the page. To avoid even that
request, add Google tags through Lynbro Tags or as a blocked script
(`type="text/plain" data-lynbro-cc="statistics"`).

== Screenshots ==

1. The consent banner with an equally prominent "Reject all" button — works out of the box with GDPR-ready defaults, no dark patterns.
2. Granular preferences: per-category toggles (Necessary, Preferences, Statistics, Marketing) with clear descriptions.
3. Truly multilingual — automatic browser-language detection and an optional in-banner language switcher, with 35 bundled languages.
4. Admin settings with a live, device-switchable preview (desktop / tablet / mobile) and a one-line WCAG-AA accessibility check.
5. Design tab: ready-made templates, layout (bottom bar, top, floating box, center modal), colours and the floating button — all without code.
6. Private, cookieless statistics in your own database: accept rate per period, devices, operating systems and browser languages — with no IP address and no personal data.

== External Services ==

By default this plugin runs locally, and it also stops WordPress itself from
loading emoji images from WordPress.org (s.w.org) on the front end (setting
"Emoji images from WordPress.org", on by default). The banner, script blocking, automatic
tracker detection, embed placeholders, Google Consent Mode v2 signalling,
geo-aware consent mode, Global Privacy Control handling, the local consent log
and the local statistics all work on your own server and in the visitor's
browser, with no account and no third-party API.

The local statistics use a small, non-blocking beacon that is sent **only to your
own WordPress site** (the same domain) to count aggregated events. It does not
contact any third party and stores no IP address or personal data.

Three optional features can contact the Lynbro portal at
https://plugins.lynbro.dk. None of them runs automatically without your action,
and none of them sends a visitor IP or any personal data:

1. Benchmark sharing (telemetry) — **off by default**. When you turn it on, a
   weekly background job sends aggregated counters for the last 7 days (banner
   shown / accept / reject / manage-open / language-switch totals, the average
   time-to-decision, and the browser-language / device / OS distributions) plus
   your site's domain to `https://plugins.lynbro.dk/v1/telemetry`. The portal
   returns an anonymous benchmark so you can compare your accept rate to the
   average. Sent only while the option is enabled.

2. Feedback — sent **only when you submit the feedback form** in the admin. It
   posts your message, the chosen category, the plugin version, your site domain
   and (optionally) the email you type, to `https://plugins.lynbro.dk/v1/feedback`.

3. Language on demand — sent **only when you click "Request this language"**. It
   posts the plugin slug, the plugin version and the requested locale code to
   `https://plugins.lynbro.dk/v1/i18n/translate`, and stores the returned
   translation file in your site's uploads folder. No visitor data is involved.

Your use of these optional portal features is governed by the Lynbro Privacy
Policy and Terms at https://plugins.lynbro.dk.

Note: any third-party scripts or embeds *you* add to your own site (for example
Google Analytics, Meta Pixel or a YouTube video) continue to contact their own
providers — but only after the visitor grants the matching consent category. This
plugin's role is to gate them, not to add them.

**WordPress.org plugin directory (the shared Lynbro "Our plugins" screen).**
Apart from the above, one request goes to WordPress.org, from every Lynbro plugin
alike: when an administrator who may install plugins opens Lynbro → Our plugins,
the screen asks the WordPress.org Plugin Directory API
(https://api.wordpress.org/plugins/info/1.2/) which Lynbro plugins are listed,
through WordPress core's own `plugins_api()` — the same call the Plugins → Add New
screen makes.

* **What is sent:** the query (plugins by the author "lynbro"), plus what WordPress
  core adds to every request to WordPress.org: your WordPress version, the admin
  language and, in the User-Agent, your site address. Nothing about your visitors,
  users or content.
* **When:** only on that screen, at most once a day (the answer is cached for a day;
  after a failed request, an hour). No other screen and no visitor request triggers it.
* Installing a suggested plugin uses WordPress core's own installer, which downloads
  the plugin from downloads.wordpress.org — only when you click "Install now".
* WordPress.org [Terms of Service](https://wordpress.org/about/terms-of-service/) ·
  [Privacy Policy](https://wordpress.org/about/privacy/)

== Changelog ==

= 0.7.9 =
* Fix: after you save the settings, visitors see the changed banner right away on sites with a page cache. Before, signed-out visitors kept getting the old position, colours and texts until the cached pages expired, while you saw the new ones. The plugin now clears WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache, WP-Optimize, Cache Enabler, Speed Optimizer (SiteGround), Breeze, Hummingbird, Nginx Helper, Lynbro Cache and the Cloudflare plugin when the banner changes, and once after this update.
* New: the settings screen checks the home page as a visitor gets it and tells you when a hosting cache or a CDN still shows the old banner.

= 0.7.8 =
* Fix: the consent log and the statistics no longer lose records on busy sites where many visitors share one address (an office, a mobile network, a proxy). The limit of 30 a minute was counted over a much longer time than a minute.

= 0.7.7 =
* Fix: the live preview in the settings shows the texts of the site's own language (from the Languages tab, or brought over from CookieYes or Complianz), as visitors see them. Before, it kept showing the default texts, so an import looked as if it had done nothing.
* Bringing the settings over now ends with a confirmation, and the categories are listed by name in your language.
* Fix: bringing the settings over from Complianz no longer copies an empty policy link ("#") when Complianz has no cookie policy page. The banner then showed a "Read more" link that led nowhere.
* Fix: on phones the "Bring over the texts" button wraps instead of sticking out of its box.
* Fix: no database error in the log when Complianz was activated a moment ago and has not created its tables yet.

= 0.7.6 =
* Fix: the policy link in the banner text stays readable on a dark banner. It uses the button colour, which can be too dark there; now it takes a lighter shade of the same colour when the contrast is below 4.5:1 (WCAG AA).
* Fix: a language added with "request this language" is saved also on servers where PHP runs as another user than the owner of the WordPress files. Before, the download was dropped and the language never appeared in the banner. Deleting the plugin removes these files there too.

= 0.7.5 =
* Fix: on phones the placeholder for a blocked video or map grows to fit its text. Before, it kept the video's shape, and the "Load content" button and the "Always allow" box could be cut off.
* Fix: with "only what the site uses", a tag entered in Lynbro Tags for the first time is found at once. Before, only later changes were noticed, so the new tag stayed silent and the banner did not mention it until the next scan.
* Fix: the placeholder for blocked videos and maps uses the banner's colours. Before, it was a light box with a green button on every site, and on a dark site its text could not be read.
* Fix: on phones a box in a corner keeps the same gap on both sides; before, it touched the edge of the screen on one side.
* Fix: themes that draw a focus ring around every focusable element no longer put a second line around the whole banner when it opens. The buttons keep their rings.

= 0.7.4 =
* Better Ukrainian and Russian translation: every string was checked a second time by a native-language review against the WordPress.org glossary for the language — Russian loan-words and literal phrasing replaced, plural forms checked, the same terms used throughout.
* On a phone, wide lists in the plugin screens show each row as a card with labels, so nothing hides past the edge of the screen.

= 0.7.3 =
* The "Cookie settings" button on the cookie declaration page keeps the theme's own button look. On a theme whose buttons have white text on a coloured background, the plugin's transparent background used to win and left white text on the page. The button's text is also held to 4.5:1 (WCAG AA) against what is behind it.

= 0.7.2 =
* One review request only: the plugin's own review notice is gone, so only the shared Lynbro prompt can ask, and a "don't show again" given to the old notice is kept.

= 0.7.1 =
* The cookie declaration link (banner "Read more", footer link, the page's SEO) points only at a published page. An attachment or a revision also reports the status "publish" (it inherits its parent's), so a declaration setting that held one sent visitors to an image page or quietly fell back to the policy address. Such a setting, a draft page or a deleted page now counts as unset: the site's published page with the declaration (the one at /cookies/ first) is used, and the policy address only when there is none. Saving the settings keeps only a page, and no longer clears the declaration page when the form does not carry it.

= 0.7.0 =
* Search title and meta description for the cookie declaration page, in the page's language. Before, every language copy was titled "Cookies", so they shared one title in search results, and none had a description. Now: "Cookie declaration – Site" in English ("Cookies – Site" in Danish, "Файли cookie – Site" in Ukrainian), and a description of what the page lists: only necessary cookies, or necessary cookies without consent and the rest only after it. Said through Lynbro SEO Schema (one title and one description tag); printed by the plugin itself only on a site with no SEO plugin; a title or description typed on the page in Lynbro SEO Schema wins. The page stays indexable and in the sitemap.

= 0.6.9 =
* While the banner waits for the visitor's answer, the page's html element carries the class `lynbro-cc-open`. Floating chat and contact buttons (Lynbro Contact Buttons & Chat 0.1.2) step aside until the answer is given instead of covering the banner and the page above it on a phone.

= 0.6.8 =
* When the banner takes its look from the page, the font choices "theme body font" and "theme heading font" mean the fonts the page really shows; the theme's font presets are only the fallback. A folio site's dark pages get their own display font in the banner title, with no per-site setting.

= 0.6.7 =
* "Site" look on a folio site of the Lynbro Direction theme (a person's own site whose pages each carry their own look, such as dark app pages next to light text pages): the banner takes its colours, fonts and button from each page, as on a theme without colour presets, instead of one set of theme presets for every page.

= 0.6.6 =
* One cookie page per site. When the site has a cookie declaration page, the banner's "Read more" opens it, in the visitor's language, the same page as the footer link. The "Policy address" setting is now the fallback for sites without one.
* `wp lynbro-cookie declaration-page --replaces=<page-id> [--dry-run]` retires an older cookie page. The page goes to draft and its address (e.g. /cookie-policy/) forwards with a 301 to the declaration. The forwarded addresses are kept in the site setting `declaration_aliases`.
* Network previews: `network unset` only removes a network override. Use `network reset` to make a site follow the network. Both now warn when a site's own value would win.

= 0.6.5 =
* Networks: `wp lynbro-cookie network status` has a new column "own". It lists the keys where a site's own saved value wins over the network default. This is usually a full settings array saved before the network had defaults.
* Every `network set|unset|reset` preview warns about those sites and gives the `network reset <key> --site=<ids>` command that makes them follow the network. Before, removing an override could silently bring back an old per-site value. Nothing changes in how settings combine.

= 0.6.4 =
* Automatic categories now also find tags that other plugins print: Site Kit by Google (Analytics, Tag Manager, AdSense, Ads, only when the module places its snippet), MonsterInsights, ExactMetrics, GA Google Analytics, GTM4WP, PixelYourSite, and tracker code pasted into WPCode / Insert Headers and Footers. The banner names them from the first page view.
* A tracker that the blocker meets for the first time while a page is built now updates the banner text on that same page. Before, the first visitor read "our statistics are cookie-free" while the statistics tag was waiting for consent.
* Service names without the catalog's bracketed detail: "Visitor statistics (Google Analytics)" instead of "(Google Analytics (GA4 / Universal))", and one name when two sources find the same service.
* No dns-prefetch or preconnect hint to the host of a tracker that waits for consent (Site Kit adds one for www.googletagmanager.com).

= 0.6.3 =
* Short texts that name only what the site uses are now the default. Sites that never chose a text set get them too; the general texts of earlier versions are still there as "General texts (earlier versions)".
* With statistics or ad tags on the site the banner no longer falls back to the general text (which talked about personalised content). It says which services set cookies after a yes, for example "Visitor statistics (Google Analytics) set cookies only if you allow them."
* Category names with service names, such as "Chat (Chatwoot)" or "Statistics (Google Analytics)", are translated, and the statistics category says what it does.
* The preview shows the same texts a real site would.
* New strings translated into all bundled languages.

= 0.6.2 =
* Shape from the theme: CSS custom properties for the dialog shadow, frame, edge line style and colour, title case, tracking and size, label font and case, text size and measure, button border and fill, and the gap to the screen edge. Each falls back to the current look, so nothing changes until a theme sets them. The list is in the plugin's developer notes.
* Box only on wide screens: setting "Box only from screen width". Narrower screens get the bottom bar.
* The banner no longer shows a focus ring on Decline when it opens: the dialog itself takes focus, and the rings appear when the visitor uses the keyboard.
* Larger type on wide screens: text 0.95rem with line height 1.5, title 1.2rem, category descriptions 0.85rem.
* With the choices open the buttons are Decline, Save and Allow; the Settings button steps aside.
* Wide bars keep the text at a readable width with a clear gap before the buttons. In the box, Decline and Allow share one row.
* Preview for test sites and administrators: add `?lynbro_cc_preview=chat` (or `statistics`, `media`, `ads`, comma-separated) to a page to see the banner even where none is needed. Nothing is saved, logged or counted.
* The stored plugin version follows updates.

= 0.6.1 =
* Look "As the site" now works with any theme. Themes with surface, contrast and accent colour presets (Lynbro themes) are read as before. On other themes (classic themes, Twenty Twenty-Five, most block themes) the banner takes the page's own background, text colour, fonts and primary button, again when the colour scheme changes, and keeps every pair at WCAG AA contrast.
* Cookie declaration: `wp lynbro-cookie declaration-page` publishes a page that was kept as a draft (and its language copies) instead of leaving it unpublished.
* The Lynbro Direction theme's footer cookie link goes to the site's own declaration once it is published (filter `lynbro_cookie_consent_theme_footer_link`).

= 0.6.0 =
* Multisite: network settings under Network Admin → Settings → Cookie Consent. Defaults for every site, values set for one site, and every change shown first as "before → after" per site, then applied. A site's own screen now stores only what differs from the network, so later network changes still reach it. The same from WP-CLI: `wp lynbro-cookie network status|get|set|unset|reset` with `--site` and `--dry-run`.
* Categories "Only what the site really uses": the banner offers only what the site loads — a chat in Lynbro Floating Buttons, embedded video and maps, tags in Lynbro Tags, and trackers the automatic blocker meets on a page. With nothing that needs consent there is no banner at all; trackers stay blocked, and the cookie link on the page leads to the cookie declaration. `wp lynbro-cookie detect`.
* Honest category names when the purpose is known: "Chat (Chatwoot)", "Content from others (video, maps)".
* Ready-made short texts (setting "Texts"): they name only what the site uses, in every bundled language. Your own title and description still win.
* Look: font (as the page, theme body or heading font, system), button corner radius, and a compact phone layout (on by default): about a fifth of the screen, Decline and Allow side by side and the same size. On wider screens Decline and Allow get the same width too.
* Cookie declaration: shortcode `[lynbro_cookie_declaration]` (what is stored and why, in the page language, with a settings button when there is something to choose) and `wp lynbro-cookie declaration-page` to create the page, one per language with Lynbro Translate.

= 0.5.0 =
* Important — geo mode behind a page cache: the consent model is chosen from the visitor's country, and a cached page made for a visitor from the US (opt-out: trackers run until they object) could be served to visitors in Europe. Such pages are now marked as not cacheable for WP Rocket, LiteSpeed, W3TC, WP Super Cache, nginx fastcgi_cache, Cloudflare and Lynbro Cache, and the banner always uses opt-in for a visitor whose time zone is in Europe. Opt-in pages stay cacheable.
* New: Microsoft consent signals — UET Consent Mode (ad_storage, default denied) and Microsoft Clarity consentv2, following the Marketing and Statistics categories. Microsoft requires them for the EEA, the UK and Switzerland. Setting on the Consent Mode tab, on by default.
* New: Google Consent Mode "advanced" option — Google tags load with every signal denied and send cookieless pings (with ads_data_redaction). "Basic" stays the default.
* Matomo is no longer held back: Matomo's own consent setting lets it count visits without cookies before consent and set its cookies only after Statistics is granted. Filter `lynbro_cookie_consent_matomo_cookieless`.
* Embeds outside post content are blocked too: block-theme templates and template parts, block widgets and Elementor widgets (Theme Builder headers and footers). Before, a map in the footer loaded before consent.
* Multisite with sites in sub-folders: each site has its own consent cookie at its own path; a choice on one site no longer counts on the others. Sites on their own (sub)domain keep their cookie. Filter `lynbro_cookie_consent_cookie_scope`.
* Fix: Lynbro Tags printed a second Google Consent Mode default since 0.4.19, because it could not see this plugin's default.
* Geo mode: visitors from Switzerland get opt-in like the EU/EEA and the UK (Google and Microsoft require consent signals there). Before, they got the notice-only banner, where trackers run straight away.
* Equal Reject button by default: the factory Reject colour is now the Accept colour, also in the design presets. A site that still has the old factory grey gets the Accept colour once on update; a colour you chose is kept.
* Readme: FAQ on TCF / AdSense (a certified CMP is needed for Google ads in the EEA), payment providers, Matomo, Microsoft signals and pasted Google tags.

= 0.4.28 =
* Fix: on sites that merge stylesheets (Autoptimize, WP Rocket, LiteSpeed Cache and similar) the banner showed without its styles since 0.4.27. The stylesheet is now a normal one at the end of the page: it still does not hold up the first paint, and merged files work again.

= 0.4.27 =
* Nothing of the banner holds up the page any more: banner.js loads deferred (the gatekeeper and the Consent Mode defaults that block tags stay inline and synchronous at the top of <head>), and banner.css is fetched without blocking and switched on just before the banner shows. Pages with a blocked-embed placeholder get the stylesheet at once.

= 0.4.26 =
* Faster pages: the banner stylesheet is printed at the end of the page instead of in <head>, so it no longer holds up the first paint. The banner stays hidden until its styles have loaded (at most 2.5 seconds), so it never flashes unstyled; consent and script blocking work exactly as before.

= 0.4.25 =
* "Like the site" is also chosen automatically on a Lynbro theme when the Reject button was given the Accept colour (the usual rejection-equality setting); before, that one change kept the banner in the generic green.

= 0.4.24 =
* The floating cookie-settings icon is not shown when the page already links to the settings itself (an element with data-lynbro-cc-open, such as the footer link Lynbro themes print), so it no longer covers content in the corner on phones.

= 0.4.23 =
* New colour scheme "Like the site": the banner takes the theme's colours (surface, text, accent, border), body and heading fonts and button corners from its design tokens, light and dark as the theme switches them, with the saved colours as fallback. Reject and Accept are the same button in the same colour. On a Lynbro theme it is used automatically while the colours are still the factory ones.
* The in-banner language dropdown is not shown on a site that switches languages itself (Lynbro Translate): the banner already follows the page language.

= 0.4.22 =
* Multisite: a site created after the plugin was network-activated got no consent-log and statistics tables until someone opened its admin, so every statistics write on it failed. Network activation now sets up every site, a new site is set up when it is created, and a site missing its tables creates them on its first request.

= 0.4.21 =
* Improvement: on phones (480 px and narrower) the banner is compact — the text is shortened to two lines with a "Show more" toggle, "Reject all" and "Accept all" sit side by side with the same size and style, and "Manage preferences" is a quieter text button below. On a 375 px screen the banner now takes well under a third of the height instead of almost half. Desktop is unchanged.
* Fix: the banner follows the language of the page (`<html lang>`), not the visitor's browser: an English browser on a Danish page now sees the Danish banner. The browser language is only used when the page language is not one of the offered languages. A language picked in the switcher is remembered for pages in the same language.

= 0.4.20 =
* Fix: importing a settings file always failed with "Please upload a .json settings file" — WordPress does not list .json as an upload type, so every exported file was refused. The file is now checked by its .json name and its content, as before.
* Fix: on the Languages tab, the "Read more" link and the "Always on" badge could not be translated — the text was dropped on save in every language, so the banner kept the English words.
* New: "Remember the choice for (days)" on the Consent Mode tab — how long accepting or rejecting is remembered before the banner asks again (1 to 365 days, 365 by default).

= 0.4.19 =
* The Google Consent Mode defaults really are the first thing in <head> now. 0.4.18 moved them up, but they still came out after tags another plugin or a header snippet prints early, so Google tags could start before the "denied" defaults were set.

= 0.4.18 =
* Important: pasted tracking snippets now wait for consent. Automatic blocking only caught scripts a plugin added with wp_enqueue_script(); the usual Google Analytics (gtag) and Meta Pixel snippets — pasted in the theme, a header/footer code plugin or a page builder — ran before the visitor chose, sent a page view and set the _ga cookie. A small script at the very top of <head> now holds every tag from the tracker catalog (including those a snippet injects, like the Pixel loader and GTM) until its category is granted, and the banner starts them after "Accept". Rejecting keeps them out. The browser may still fetch the gtag file, but it does not run.
* The Google Consent Mode defaults are printed at the very top of <head>, before tags other plugins print early.

= 0.4.17 =
* No emoji images from WordPress.org: WordPress swaps emoji for images from s.w.org in browsers without an emoji font, sending the visitor's IP address to WordPress.org before any consent. A new setting (Blocking tab, on by default) leaves emoji to the visitor's own font and drops any s.w.org resource hint. Admin, editor, feeds and e-mails are untouched. Filter `lynbro_cookie_consent_local_emoji`.

= 0.4.16 =
* Never two banners: when Complianz, CookieYes, Cookiebot or Borlabs Cookie is active, this plugin stays silent on the front end — no banner, no script blocking, no Consent Mode defaults, no consent records, not registered with WP Consent API. Its settings screen names the active plugin and offers to bring over its banner texts (every language CookieYes has), categories and policy link; the dashboard and Plugins screen point there. Deactivate the other plugin and our banner takes over.
* The banner announces its height through the Lynbro bottom-inset contract (rank 30), so the floating chat button and other bottom bars sit above it instead of on top of it — on show, when the preferences open, on resize, and 0 once it is closed.

= 0.4.15 =
* On a multilingual site (Polylang, WPML, TranslatePress, Lynbro Translate) the banner now speaks the page's language. Before, an English browser or an earlier choice in the banner's language menu won, so a Ukrainian page could show an English banner. Single-language sites keep the old order: remembered choice, then the browser, then the site language.
* WPML: the banner used the site's default language instead of the current page's.
* Preferences view at tablet width: with long button labels (Ukrainian, German) the last button ran off the screen; the buttons now wrap.
* Settings screen: the device switch above the live preview is reachable by screen readers again (only the preview itself is hidden from them), and the grey language codes meet WCAG AA contrast.

= 0.4.14 =
* Readme: External Services now names the one WordPress.org request the shared "Our plugins" screen makes — what is sent, when, and the WordPress.org terms and privacy policy.
* The plugin names and descriptions on "Our plugins" and in the suggestions are translatable.
* Links on Lynbro screens use the darker brand green, which meets WCAG AA contrast on the admin background.

= 0.4.13 =
* Shared Lynbro admin 1.1.0: after two weeks of use and a first success (for example settings saved), this plugin's own screen asks once, politely and without stars, whether it is doing its job. Answers are per user: "Maybe later" or "Don't ask again", and only one Lynbro plugin asks in any 30 days.
* A small "Suggested for this site" block under the plugin's main screen lists Lynbro plugins that fit what the site already uses (WooCommerce, forms, a Danish setup …), with the reason. It can be hidden; nothing installs on its own, and the block makes no request of its own.
* Tab labels on Lynbro screens meet WCAG AA contrast.
* Lynbro admin screens now read the plugin's bundled translations (languages/) when WordPress has no language pack for it, so a Danish admin sees Danish instead of English.

= 0.4.12 =
* Fix: every consent record was counted twice against the per-visitor limit (WordPress asks the permission check again while building the Allow header), so after 15 decisions a minute from one address – an office, a school, a mobile network – further records were refused instead of after 30.

= 0.4.11 =
* Blocked embeds without width/height attributes (e.g. the Elementor Google Maps widget) get a 300px placeholder instead of a 16:9 box that pushed the page content far below the fold.
* Placeholder text no longer overlaps when a page builder sets line-height 0 on the embed wrapper.
* Width/height inside an embed's URL are no longer mistaken for its size.

= 0.4.10 =
* Banner statistics over the per-visitor limit are dropped quietly (204) instead of a 429 that showed as a console error.

= 0.4.9 =
* Fix: in the box layout the banner had an empty gap above the buttons on wide screens.
* The keyboard focus ring follows the banner colours instead of a fixed blue.
* Fix: the "Always on" badge now switches language with the rest of the banner.

= 0.4.8 =
* Fix: the banner could switch to English on a non-English site when the
  translations came from WordPress.org language packs instead of files inside
  the plugin folder. Language packs and downloaded translations are now used
  for the banner text too.

= 0.4.7 =
* Fix: on sites with a page cache, consent records and banner statistics from
  visitors could be silently rejected once the cached page was older than a day
  (the security token embedded in the page had expired). Anonymous visitors no
  longer need that token; the endpoints stay rate-limited and validate every
  field. Logged-in users are checked as before.
* Fix: pages already cached with an expired token record consent again right
  after the update, without waiting for the cache to clear.

= 0.4.6 =
* Translations: refreshed and quality-reviewed all 35 bundled languages for more
  natural, glossary-consistent wording.
* Fix: on mobile, the Statistics and Consent Log tables in the admin could push
  the page wider than the screen; each table now scrolls horizontally on its own.

= 0.4.5 =
* Fix: on mobile, opening "Manage preferences" could make the dialog overflow
  horizontally (the categories view wrapped into a second column, forcing
  sideways scrolling to reach the buttons). The dialog now stays a single column
  and scrolls vertically instead.

= 0.4.4 =
* Fix: on mobile the bar layout could stretch to most of the screen height with a
  large empty gap between the text and the buttons. The banner body now sizes to
  its content, the content packs to the top, and the bar never exceeds 85% of the
  viewport. Added slightly smaller mobile font sizes for the title and text.

= 0.4.3 =
* Compliance: tracker-blocking no longer emits literal script tags from PHP — the
  enqueued-script filter now modifies the existing tag in place, and the manual
  helper builds the inert placeholder without a literal script tag.

= 0.4.2 =
* Admin: hide the Save button on tabs without editable settings.

= 0.4.1 =
* Compliance: the consent-log CSV export now exports the complete log (the
  previous row limit was removed); large logs are streamed in batches.
* Compliance: removed the "Additional CSS" field — use the WordPress Customizer's
  built-in Additional CSS instead.
* Compliance: refactored script handling — the Google Consent Mode v2 default
  stub is now enqueued via wp_add_inline_script, and the optional full-page
  output-buffer scan was removed (enqueued-tracker blocking is unchanged).
* Hardening: the consent-gated script helper now guards inline bodies against a
  </script> breakout.

= 0.4.0 =
* New: private, cookieless, aggregated statistics stored in your own database —
  accept/reject/manage-open counts, accept rate per period (today, yesterday, 7,
  30 and 365 days), average time-to-decision and browser-language / device / OS
  distributions. No IP address and no personal data. Recorded via a non-blocking
  same-site beacon. On by default; one click to disable.
* New: optional benchmark sharing (off by default) — opt in to send aggregated
  weekly numbers and your site domain to the Lynbro portal and see how your
  accept rate compares to the average.
* New: in-admin feedback form to send ideas, requests and bug reports (opt-in).
* New: "request a language" — fetch a translation for a non-bundled locale; it is
  stored in your uploads folder (update-safe) and activated automatically.
* New: a "Settings" link in the plugins list, a one-time redirect to the settings
  after activation, and a single, gentle, dismiss-forever review reminder after a
  week (no nags, no pressure).
* Improved: Danish (da_DK) translation updated to cover all new strings.

= 0.3.0 =
* New: cache-safe browser language auto-detection — the banner can show in the
  visitor's browser language (chosen client-side, so caching is unaffected).
* New: optional in-banner language switcher with a remembered choice.
* New: per-language text editor in the admin (title, description, buttons,
  category names/descriptions), with priority override → translation → default,
  plus the ability to add your own locale.
* New: "About" tab with author info, useful links and a version/updates note.
* New: quick-start status block confirming the banner is live with the key
  toggles at a glance.
* Improved: removed the explicit textdomain loader; bundled translations now
  load just-in-time (cleaner Plugin Check, no behaviour change).
* Improved: Danish (da_DK) translation updated to cover all new strings.

= 0.2.0 =
* New: embed/iframe consent placeholders (YouTube, Vimeo, Google Maps, social
  embeds, reCAPTCHA and more) with "allow" and "always allow this service".
* New: Global Privacy Control (GPC) support with a visible opt-out confirmation.
* New: explicit cache compatibility (auto-exclusion from WP Rocket, LiteSpeed,
  SiteGround Optimizer, Autoptimize, Cloudflare) and zero layout shift.
* New: light/dark/auto theme with separate dark color set and custom CSS.
* New: floating "Cookie settings" re-open button (toggle, corner, label, icon).
* New: WP Consent API compatibility (registers as the consent provider).
* New: live admin preview with a WCAG-AA contrast validator.
* New: center-modal layout with a focus trap, and a box-corner choice.
* New: local consent log (proof of consent) with admin viewer and CSV export.
* New: automatic blocking of well-known trackers by a built-in catalog.
* New: settings import/export (JSON), per-page/post exclusions, policy versioning
  with automatic re-consent.
* New: CCPA/CPRA "Do Not Sell or Share" link in opt-out mode.

= 0.1.0 =
* Initial release: banner, granular categories, script blocking, Google Consent
  Mode v2, geo-aware consent modes, shortcode, accessibility, English + Danish.

== Upgrade Notice ==

= 0.7.9 =
Visitors see a changed banner right away on sites with a page cache. The page cache is cleared once after this update.

= 0.6.3 =
Short texts that name only what the site uses become the default and also cover sites with statistics or ad tags.

= 0.6.2 =
Shape properties for themes, a box on wide screens only, no focus ring at load, larger type and a banner preview for test sites.

= 0.6.1 =
The "As the site" look follows any theme, and the declaration command publishes a draft declaration.

= 0.6.0 =
Network settings for multisite, a banner only where something needs consent, short texts, and a compact phone layout.

= 0.4.28 =
Fixes an unstyled banner on sites that merge CSS files (Autoptimize, WP Rocket, LiteSpeed Cache).

= 0.4.21 =
Compact banner on phones and the banner now follows the page language instead of the browser language.

= 0.4.19 =
Google Consent Mode defaults now come before every other tag in <head>.

= 0.4.18 =
Google Analytics and Meta Pixel snippets pasted into the page no longer run before consent. Update now.

= 0.4.12 =
Consent records from visitors who share one address (offices, mobile networks) are no longer refused at half the limit.

= 0.4.7 =
Consent records were lost on cached pages older than a day. Update to keep the
consent log complete.

= 0.4.3 =
Compliance update for the WordPress.org review: tracker blocking no longer emits
literal script tags from PHP. No change to behaviour.

= 0.4.2 =
Minor admin polish: the Save button no longer appears on tabs that have no
editable settings.

= 0.4.1 =
Compliance and hardening update: full consent-log CSV export, the Additional CSS
field was removed (use the Customizer), and script handling was refactored.

= 0.4.0 =
Adds private cookieless statistics, optional benchmark sharing, an in-admin
feedback form and language-on-demand. All portal features are opt-in.

= 0.3.0 =
Adds cache-safe browser language auto-detection, an in-banner language switcher,
a per-language text editor and an About panel.

= 0.2.0 =
Adds embed placeholders, Global Privacy Control, light/dark/auto theme, WP Consent
API support, a local consent log, automatic tracker blocking and import/export.

= 0.1.0 =
Initial release.

== Privacy ==

The plugin stores data only in your WordPress database (your settings and, if
enabled, the local consent log and the local aggregated statistics) and in
first-party cookies on the visitor's browser (their consent choice and, if used,
the chosen banner language). The consent log never stores a raw IP address — only
a salted, anonymised hash for de-duplication. The statistics are fully aggregated
and contain no IP address or visitor identifier; they are recorded via a
non-blocking beacon to your own site only.

The optional portal features — benchmark sharing (telemetry), the feedback form
and language-on-demand — are opt-in and described in the "External services"
section above. They send aggregated data and your site domain only, never a
visitor IP or personal data, to https://plugins.lynbro.dk. See our Privacy Policy
and Terms there. GDPR/DK compliant.
