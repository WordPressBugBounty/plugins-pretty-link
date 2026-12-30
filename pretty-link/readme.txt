=== Pretty Links – URL Shortener, Branded Links, Link Tracking, Affiliate Links & AI Link Management ===
Contributors: supercleanse, cartpauj
Donate link: https://prettylinks.com
Tags: url shortener, link tracking, affiliate links, link management, ai
Requires at least: 6.5
Requires PHP: 8.1
Tested up to: 7.1
Stable tag: 4.0.21
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

🌠 Branded, trackable short links on your own domain, for everything you share. Now with AI that manages them for you. 🤖

== Description ==

Pretty Links turns long, messy URLs into short links on your own domain. Your newsletter link becomes `yoursite.com/spring`. Your podcast episode becomes `yoursite.com/ep42`. That product you keep recommending becomes `yoursite.com/recommends/widget`.

Short, easy to remember, and clearly yours. And you're not renting them from bit.ly or anyone else.

## Own your links, your clicks, and your data 🔑

Everything lives on your site, not someone else's.

* **Your domain.** People see your name on every link, which they trust a lot more than a random short URL. It also helps with ad blockers, privacy browsers and spam filters, which often block shared shorteners like bit.ly but usually leave links on your own site alone.
* **Your clicks.** Clicks get counted on your own server when someone follows the link. There's no tracking script for an ad blocker to stop, so your numbers aren't missing people.
* **Your data.** Your links and click history are stored in your own WordPress database, and you can export them to CSV whenever you like. If a shortener raises its prices or shuts down, you don't care.
* **Links that keep working.** If a destination changes, update it once and every link you've already shared still works.

## Who uses Pretty Links 🙌

* **Creators.** A short link for every video, post and episode, plus stats on what your audience actually clicks. Got brand deals? Give each sponsor their own link and show them exactly how many people clicked, which makes the next deal an easier sell. Pro adds [Link in Bio](https://prettylinks.com/add-ons/?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=who) pages and QR codes.
* **Newsletter writers and marketers.** See exactly what readers click, by date and by link. Pro adds UTM tags, split tests, and breakdowns by country and device.
* **People selling their own stuff.** Turn any link into a Stripe checkout with PrettyPay™ and get paid directly.
* **Affiliate publishers.** Swap ugly affiliate URLs for clean links you can update in one place. Pro adds cloaking, keyword auto-linking, geo targeting, and alerts when a link breaks.
* **Small teams and agencies.** Keep hundreds of links organized in one place, and let an AI assistant handle the busywork.

Every click is logged with the referrer, browser, OS and host, and the plugin keeps getting better: a fast new admin, better bot filtering, privacy controls, free CSV import, and now AI.

## New: manage your links with AI 🤖

You can now ask an AI assistant to handle your links for you. Pretty Links works with **Claude**, **OpenAI Codex**, **Grok Build**, **VS Code** and other apps that support MCP (the Model Context Protocol). Connect it once, then just ask:

* *"Make a link called /spring-sale that goes to my new landing page."*
* *"Which 10 links got the most clicks last month?"*
* *"Point /deal at the new offer, and make it nofollow and sponsored."*
* *"Copy /spring-sale as /summer-sale."*
* *"How's /newsletter doing this week compared to last week?"*
* *"Find where I've mentioned Lumen camera bags and link them to /lumen. Show me first."*
* *"The Lumen deal ended. Swap /lumen for /northwind everywhere I've used it."*
* *"Set up Pretty Links for my podcast: new links should be 301, nofollow and sponsored."*
* *"Why aren't my clicks showing dates and referrers?"*

It all happens on your own WordPress site, using your own account's permissions.

**Already connected Claude or another assistant to your WordPress site?** Then you're done. Pretty Links shows up there on its own.

**It's free, and you stay in charge:**

* **Read-only to start.** Out of the box it can look things up and run reports, but it can't change anything until you let it.
* **You decide what's allowed.** Switch whole areas on or off, like "Create & edit links" or "Trash & restore links", and turn read-only back on any time.
* **It asks before it edits your content.** When adding, removing or swapping links in your posts and pages, it shows you each spot first, only edits plain text, and saves a revision you can roll back.
* **Settings stay locked until you unlock them.** It can look up your settings to answer questions, but changing them has its own switch, which starts off. Even then it has to warn you and get a yes before any change that could break links or delete click history, and it never touches passwords, keys or who has access.
* **You can see what it did.** An activity log shows every action it took on your links over the last 90 days.
* **No extra accounts or fees from us.** It runs on the free official WordPress MCP Adapter plugin, and Pretty Links can install that for you in one click.

To set it up, go to **Pretty Links → Options → AI (MCP)**, install the MCP Adapter plugin, click **Create password & fill it in**, and paste the result into your assistant. It takes a couple of minutes. [Setup guide](https://prettylinks.com/docs/connect-ai-assistants/?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=ai).

**Pretty Links Pro** lets your assistant do a lot more, like *"Send Canadian visitors on /deal to the .ca store"* or *"Add a button for /deal to my Instagram bio page."* It can set up geo, device and time targeting, split tests, expiring links and conversion reports, break clicks down by country, device and browser, sort links into categories, and check for broken links. The Pro add-ons work with it too, so it can build Link in Bio pages, create product displays, set up splash pages, add UTM tags and manage webhooks.

## PrettyPay™ Links 💵

Want to sell something? PrettyPay™ turns a link into a Stripe checkout you can share anywhere, for e-books, courses, downloads or subscriptions. It runs on your own domain, and you don't need a store.

## Features ✔️

**[🤖 Manage Links with AI (MCP)](https://prettylinks.com/docs/connect-ai-assistants/?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=ai)**
Ask Claude, Codex, Grok Build or another MCP-compatible assistant to create links, edit them and pull click reports. Read-only mode, on/off switches and an activity log keep you in control.

**[🔗 Branded Short Links on Your Own Domain](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
Turn any long URL into a clean, branded short link in seconds.

**[💰 PrettyPay™ Stripe Checkout Links](https://prettylinks.com/docs/prettypay-links/?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**\*
Create one-click payment links with Stripe. Share anywhere and start selling instantly.

**[🔃 301 and 302 Redirects](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
Choose between Permanent (301) and Temporary (302) redirects per link.

**[⚙️ Custom or Auto-Generated Slugs](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
Pick your own slug or let Pretty Links generate one. Reserved Slug Patterns protect critical WordPress paths from accidental collisions.

**[🔎 Click & Unique-Click Tracking](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
Every click logged with referrer, IP, browser, OS, and host data.

**[🛡️ Modern Bot Filtering](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
Keeps AI crawlers and other bots out of your stats out of the box. Supports Cloudflare's bot headers and your own user-agent rules.

**[🔐 Built-In Privacy Controls](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
IP anonymization and a configurable click-retention window help you stay GDPR-friendly.

**[📊 Customizable Click Reports](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
Filter charts by date range, link, and unique vs. total clicks.

**[⬆️⬇️ CSV Import & Export](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
Import links in bulk from a spreadsheet, and export your click history to CSV any time. Importing is free.

**[🖱️ One-Click Sharing & Copy](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
Copy any link to the clipboard from the links list, the editor, or a Gutenberg block.

**[💡 Modern Admin Experience](https://prettylinks.com/about?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=features)**
A fast, clean React-based admin UI with bulk actions, one-click duplicate, and auto-saving options.

... and much more. [Visit our site](https://prettylinks.com?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=home) to see everything Pretty Links can do.

\* Pro users pay no added processing fees. Free users have a small 3% per-transaction fee added on PrettyPay™ links.

## Pretty Links Pro 💪

When you're ready for more, *Pretty Links Pro* adds the automation, advanced redirects, and deeper reporting that power users tend to grow into:

* [**AI Tools for Every Pro Feature**](https://prettylinks.com/docs/connect-ai-assistants/?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=ai)
Ask your AI assistant to set up targeting, split tests, expiring links and conversion reports, break down your clicks, sort categories and check for broken links.

* [**Geographic, Device & Time Targeting**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Send visitors to different destinations based on country, device, browser, OS, day, or hour.

* [**Link Rotation & A/B Split Testing**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Distribute traffic across multiple destinations by weight or round-robin, and split-test which one converts.

* [**Advanced Reports & Conversions**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Rich click-history breakdowns, KPI cards, charts, and a conversion-tracking pixel for your thank-you pages.

* [**QR Codes**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Auto-generate a downloadable QR code for every link, with an optional inner logo.

* [**Expiring Links**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Set an expiry date or click limit and choose where expired traffic goes.

* [**Link Health Monitoring**](https://prettylinks.com/blog/repair-broken-links?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Scheduled scans flag broken destinations, with email digests so you can fix them fast.

* [**Auto-Create Links for Posts & Pages**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
A pretty link is created automatically every time you publish.

* [**Categories**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Organize and filter a large link library by category.

* [**Keyword & URL Replacements**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Map keywords to links and Pretty Links automatically turns them into your branded links across your site's content.

* [**Advanced Redirect Types**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Cloaked, JavaScript, Meta-Refresh, and Tracking Pixel redirects on top of the standard 301/302, plus branded Splash Page redirects with the Splash Pages add-on.

* [**Pretty Bar Branding**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Frame third-party destinations in a branded top, bottom, or floating bar with your CTA.

* [**Redirect Turbo Mode**](https://prettylinks.com/features?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro_features)
Handles link clicks before the rest of WordPress loads, for busy, high-traffic sites.

## Pro Add-ons 🧩

Pro plans come with a handful of optional add-ons. Install the ones you need, skip the ones you don't. All of them except User Links plug into the AI tools too:

* **Link in Bio** — Build customizable "link in bio" landing pages for Instagram, TikTok, and other social profiles, hosted on your own domain.
* **UTMs** — Build and append Google Analytics UTM parameters from a dedicated tab on the link editor.
* **Product Displays** — Drop styled, responsive product cards into any post or page to showcase products you sell or recommend.
* **Splash Pages** — Show a branded interstitial (with optional CTAs) before forwarding visitors, with a per-link Splash Report.
* **User Links** — A front-end dashboard letting logged-in visitors create and manage their own pretty links.
* **Developer Tools** — API tokens and webhooks for integrating Pretty Links with external systems.

[See Why Upgrade](https://prettylinks.com/why-upgrade?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro "Why Upgrade") | [Pricing](https://prettylinks.com/pricing/plans?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=pro "Pricing")

## Integrations ⚡

* [MonsterInsights](https://prettylinks.com/docs/integrating-pretty-links-with-monsterinsights?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=kb) — Surface Pretty Links click data inside the MonsterInsights dashboard.
* [CookieYes](https://prettylinks.com/docs?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=kb) — Automatic cookie consent compliance for click tracking.
* [Easy Affiliate](https://easyaffiliate.com/) — Use Pretty Links as the affiliate link layer in your Easy Affiliate program.
* Gutenberg & Classic Editor — Native block + toolbar buttons for inserting links inline.

## What's Next 🤩

Enjoying Pretty Links? Check out our other plugins:

* [MemberPress](https://memberpress.com/) — Full-featured membership and course platform for WordPress with Stripe, PayPal, and Authorize.net support.
* [Easy Affiliate](https://easyaffiliate.com/) — Run your own self-hosted affiliate program and grow your traffic with referral marketing.
* [Members](https://members-plugin.com/) — Roles and capabilities management plugin for fine-grained access control.

== Installation ==

1. Upload `pretty-link.zip` to `/wp-content/plugins/` (or install via Plugins → Add New).
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Make sure your permalink settings (Settings → Permalinks) are set to anything other than "Plain". Custom permalinks like `/%year%/%month%/%postname%/` work great.
4. Open **Pretty Links** in the admin menu and follow the onboarding wizard to create your first link.

== Frequently Asked Questions ==

= Who will find Pretty Links useful? =
Creators, newsletter writers, podcasters, marketers, small businesses, agencies, people selling their own products, and affiliate publishers. Basically anyone who shares links and wants them on their own domain, with real click stats.

= Can I use Pretty Links for brand deals, Link in Bio, my newsletter, or selling products? =
Yes. For **brand deals**, give each sponsor their own branded link and share the click numbers with them. **Link in Bio** pages (Pro add-on) give your social profiles one branded home for all your links. For newsletters, short branded links plus **UTM tags** (Pro add-on) and click stats show exactly what readers click. To sell, **PrettyPay™** turns a link into a Stripe checkout, free in Pretty Links.

= Can I use Pretty Links with any WordPress theme? =
Yes. Pretty Links operates primarily in the WordPress admin and the front-end pieces are theme-agnostic.

= How do I get started? =
The in-plugin onboarding wizard walks you through the basics. For deeper docs, see our [Getting Started page](https://prettylinks.com/doc-categories/getting-started/).

= What add-ons are available for Pretty Links Pro? =
Pro includes six add-ons: **Link in Bio**, **Developer Tools**, **Product Displays**, **Splash Pages**, **UTMs**, and **User Links**. Link in Bio and Developer Tools are available on Marketer and above; the rest are on Executive. See the [add-ons page](https://prettylinks.com/add-ons/?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=faq) for details.

= Can I manage Pretty Links with AI? =
Yes. Pretty Links works with AI assistants that support the Model Context Protocol (MCP), such as Claude Desktop, Claude Code, OpenAI Codex, Grok Build and VS Code. It uses the free official WordPress MCP Adapter plugin, which you can install from **Pretty Links → Options → AI (MCP)**. It needs WordPress 6.9 or newer. [See the setup guide](https://prettylinks.com/docs/connect-ai-assistants/?utm_source=wordpress.org&utm_medium=lite_plugin_listing&utm_content=ai).

= Is it safe to let an AI assistant manage my links? =
Yes, you stay in charge. It starts in read-only mode, so it can look things up and run reports but can't change anything until you turn that off. You can switch whole areas on or off (like "Create & edit links"), it can never do more than the WordPress user it signs in as, and an activity log shows everything it did over the last 90 days.

= Does the AI feature cost extra? =
No. The AI tools are free in Pretty Links, and Pro adds more. You'll need your own AI app (like Claude, Codex or Grok Build), which may have its own pricing.

= Does it work with ChatGPT or Claude in the browser? =
Not yet. The web versions of ChatGPT and Claude need a kind of sign-in that WordPress doesn't offer on its own. Desktop and developer apps like Claude Desktop, Claude Code, OpenAI Codex, Grok Build and VS Code work today.

= Is Pretty Links translatable? =
Yes. Pretty Links is ready to translate. See our [translation guide](https://prettylinks.com/docs/translating-pretty-link-pro/) for instructions.

= Is upgrading from 3.x to 4.0 safe? =
Yes. Your existing links, clicks and settings all keep working, with nothing to migrate. As with any big update, back up your site first.

= What's the difference between 301 and 302 redirects? =
**301 (Permanent)** tells search engines the link has moved for good, so its SEO value passes to the destination. **302 (Temporary)** signals a temporary redirect, so search engines keep indexing the original URL. Pro adds Cloaked, JavaScript, Meta-Refresh, and Tracking Pixel redirect types on top of these, and the Splash Pages add-on adds branded Splash Page redirects.

= Are there any fees for using PrettyPay™? =
Stripe's standard processing fees always apply. Pretty Links adds no extra fee for Pro users. Free users have a small 3% per-transaction Pretty Links fee added on top of Stripe's fees.

== Screenshots ==

1. Your dashboard: clicks, visitors and your top links at a glance.
2. All your links in one place, including brand deals and affiliate links, with click counts for each.
3. Create a short, branded link in seconds.
4. Control click tracking, privacy and bot filtering, so your stats stay honest and your visitors' data stays protected.
5. Ask Claude for your top links or a new brand-deal link, and it's done right on your site.
6. Already connected? You're set. It's read-only until you say otherwise, and the activity log shows everything your assistant did.
7. Every click, with where it came from.
8. Import links from a spreadsheet and export everything to CSV. Your data is never locked in.

== Changelog ==

= 4.0.21 =
* Fixed PHP 8.5 warnings when importing and exporting CSV files.

= 4.0.20 =
* Fixed a crash on sites running a PHP version older than 8.1. Admins now see a notice instead.
* Fixed Amazon links showing a blank page with Pretty Bar or Cloak; they now always redirect.
* Fixed the Pretty Bar Share button so it shares your pretty link and clicks are tracked.
* Fixed some post types missing from the Replacements and Auto-Create options.

= 4.0.19 =
* Security: fixed a CSRF issue on the Links page. Thanks to Santh for responsibly disclosing via Patchstack.
* New: AI (MCP) abilities let AI assistants manage your links, with a new AI (MCP) options tab.
* Pretty Links now requires PHP 8.1 or newer.
* Fixed clicks not being recorded when the referrer, user agent or URL was very long.
* Fixed the license revoked notice staying after the license was active again.
* Fixed license activation for sites moved from v3 or using a www domain.
* The "View details" link now shows the WordPress.org plugin listing.
* Removed "Lite" branding from the free version and made the locked menu labels translatable.

= 4.0.18 =
* The Broken links view now always shows while Link Health is on, with a count of broken links.
* Link Health columns are now included in the CSV export.

= 4.0.17 =
* Fixed a crash on activation caused by an error in the automatic update system.
* Link Health now flags links whose domain no longer exists.
* Fixed table creation failing on sites with an invalid database collation setting, and install errors now show the actual database error.
* License and add-on error messages now display cleanly instead of showing raw HTML.
* Fixed the admin menu losing its position when the page height changes.
* Updated bundled libraries.

= 4.0.16 =
* Licensing, plugin updates, and add-on installs now run through our new licensing service. Your existing license key keeps working — no action needed.
* Country lookups for clicks now only happen in Extended tracking mode. Normal mode no longer sends visitor IP addresses to a geolocation service.
* Faster redirects: reverse DNS lookups for Extended tracking now run in the background instead of during the click.
* Fixed links whose target points back to their own pretty URL redirecting forever. The link editor now warns you, and the link stops redirecting instead of looping.
* Fixed 301 and 307 redirects being sent as 302s when Turbo Mode is on, and Turbo Mode now picks up fixes automatically after updates.
* Fixed query parameters with special characters (like `%20`) being changed on their way to the target URL.
* Fixed links with non-Latin slugs (for example Cyrillic or Chinese) not resolving.
* Fixed language-prefixed links (for example `/nl/go/example` with WPML) all going to the same target.
* Fixed saving a link with a slug that's already in use. It's now rejected instead of creating a duplicate.
* Fixed duplicated links missing some of the original link's settings.
* Fixed click-based link expiration never triggering in Simple tracking mode.
* Fixed admin screens not loading correctly when the WordPress admin is in a language other than English.
* Fixed downloading QR codes on some sites.
* Fixed the onboarding wizard creating duplicate links, and add-ons picked during onboarding not installing or activating. The Finish step now lists the add-ons that were installed.
* Fixed a Lite install with a Pro license losing the option to install Pro a day after activating the key.
* Improved the Links list: columns size to their content, long notes no longer break the layout, and the list switches to cards on small screens.
* The link editor now has a Save button in the header and more room for the Target URL.
* Charts now label month and year periods correctly, and Click History filters by link and sorts by country.
* Extended tracking now filters out browsers it can't identify as bots, like 3.x did.
* Confirmation pop-ups now use the plugin's own dialogs instead of the browser's.
* Requires WordPress 6.5 or newer.
* Pro: Custom Reports stay visible in Simple tracking mode, with a note explaining they need Normal or Extended tracking.
* Pro: Fixed keyword and URL replacement corrupting `&amp;` in post content or linking text inside HTML attributes.
* Pro: Fixed the broken-links digest email linking to the wrong edit page.

= 4.0.15 =
* Added an option to record clicks immediately rather than after the page finishes loading. Turn this on if your click counts are stuck at zero — some security and optimization plugins end PHP early and the click was silently discarded. Off by default, because the standard method keeps redirects faster.
* Fixed the Pretty Links menu appearing for users who can't actually open it. Editors and other roles without permission saw a menu with an empty flyout that led to the pricing page; it's now hidden from them entirely.
* Fixed click times and report date ranges being worked out in UTC instead of your site's timezone (Settings &rarr; General &rarr; Timezone). The Clicks list, CSV exports, report totals, and chart days now agree with each other and with your own calendar day.
* Fixed the slug box being left blank when you create a Pretty Link from the post editor. It now suggests one automatically, the same as Add New does, and honors your configured prefix.
* Fixed redirects being held up on links that use country targeting — the country is no longer looked up twice for the same click, and a lookup that fails or times out no longer delays the visitor.
* Pro: Fixed a link's categories and tags showing as empty in the link editor, and being wiped when you saved the link.
* Pro: Fixed keyword replacement never linking a keyword on posts that were already published. The record of which keywords appear in which post could fall permanently out of date, and re-saving each post was the only way to recover.
* Pro: Fixed keywords not linking when the word only appears once the page is built — text coming from a shortcode, a block, or a page builder. Re-saving didn't help in that case, because the word isn't in the saved post content.
* Pro: Fixed your disclosure text showing up in post excerpts and archive listings, where the keyword link itself is stripped out anyway.

= 4.0.14 =
* Fixed the redesigned admin interface still displaying in English even when a translation was installed — translations created with Loco Translate (or provided by WordPress.org) now load correctly on the new React-based screens, not just the classic menus.

= 4.0.12 =
* Fixed translations not applying to the redesigned admin interface — the new screens now display in your site's language whenever a translation is available (for example one created with Loco Translate or a WordPress.org language pack), matching what already worked for the older menus.
* Fixed add-on notices that kept showing after the problem they warned about had already been resolved.
* Pro: Fixed automatic link creation firing for your Alternate Domain — auto-created links now correctly skip the alternate shortlink domain.
* Pro: Fixed Link Health reporting working links as broken. Destinations that block automated checks (returning 403, 405, 429, and similar) are no longer flagged — only genuine "not found" responses (404 and 410) count as broken, and a link must fail two checks in a row before it's reported. Added a per-link "Exclude from link health checks" option for affiliate or cloaked links whose destinations block bots.
* Pro: Fixed link categories and tags still appearing blank after upgrading from 3.x on some sites. The upgrade now detects a failed migration and retries it instead of silently giving up, re-runs once to heal affected sites, and — if it still can't finish — shows the exact error, with a Retry button, in the admin and under Tools &rarr; Site Health.

= 4.0.11 =
* Added an "Export CSV" button to the Links list that downloads the links you are currently viewing — any search, category, tag, or status filters (including Broken links) carry over to the export. Large lists download in the background so the page stays responsive.
* The edit button on the Links list is now a real link, so you can Ctrl/Cmd-click or middle-click it to open a link's edit screen in a new browser tab.
* Fixed the Cancel button shown during a CSV export so it now actually stops an in-progress export instead of letting it run to completion.
* Fixed the "Manage License" link on the WordPress Plugins page so it takes you to the Pretty Links license screen.
* Fixed a load-order issue that could cause errors on some sites by running the database upgrade slightly later in WordPress's startup, after theme and pluggable functions are available.
* Pro: Restored time-of-day support for date-range redirect rules — "between" date targeting rules again keep their start and end times, evaluated in your site's timezone.
* Pro: Added a new `prli_targeting_countries` filter for developers, bringing back the ability to add custom aggregate regions (for example an "EU" option) to the geo-targeting country picker, matching 3.x's `plp_search_countries_list`.

= 4.0.10 =
* Fixed a fatal error ("Class Pretty Links\Bootstrap not found") when WordPress is loaded outside the site root — for example MemberPress protected downloads (`lock.php`) or membership PayPal IPN callbacks — by anchoring the plugin entry-file includes to the plugin directory again, matching 3.x.
* Fixed pretty links whose slug contains a space returning a 404 after upgrading from 3.x — those links resolve again. New slugs still convert spaces to dashes; sites that already used spaces get an option under Pretty Links → Options → Links to keep them.
* Pro: Fixed link categories, tags, and groups still showing blank after upgrading from 3.x on sites whose database used a different text collation — a collation mismatch was silently stopping the 4.0.9 repair from writing the assignments. The repair is now collation-safe and re-runs automatically on the next load, restoring categories, tags, and groups (and their link counts) with no manual re-tagging.
* Pro: Fixed pretty links returning a 404 when your Alternate Domain includes a path (for example `https://example.com/klik/`) — links served under that path now resolve again, matching 3.x. Nothing stored is changed.

= 4.0.9 =
* Pro: Fixed link categories and tags appearing blank in the admin after upgrading from 3.x, even though the assignments still existed — an automatic one-time repair restores them (and their link counts) on the next admin load, with no manual re-tagging needed.
* Pro: New — you can now export Custom Reports and Split Test results to CSV.
* Pro: Fixed cloaked links falling back to a visible redirect for destinations that actually allow framing, so more links stay cloaked. The framing check is now also cached per destination (24 hours by default), so repeat cloak and Pretty Bar visits skip the extra lookup and load faster.
* Pro: Link Health — "Force check now" now re-checks every link, and checks fall back to a GET request when a destination rejects the lighter HEAD request, reducing false "broken link" results.
* Pro: Link Health — fixed a scheduled recheck occasionally overwriting a more recent "Force check now" result.

= 4.0.8 =
* Pro: Fixed licensed Pro installs being silently replaced by the free build during an update when the license couldn't be verified at that moment (a brief connection hiccup, or right after a major update) — which locked every Pro feature even though the license still showed Active. Updates now stay on your licensed Pro build, and the free build can no longer overwrite it; a wrong-edition install still shows the reinstall prompt on the Plugins screen.

= 4.0.7 =
* Fixed every Pretty Link returning a 404 on WordPress installs located in a subdirectory (for example, a site at example.com/blog) — the redirect engine now correctly accounts for the site's base path.
* Fixed Pretty Links whose slug contains characters such as ".", "=", "~" or "+" returning a 404 — the full range of slug characters supported in 3.x works again, and those characters are no longer stripped when you save a link.
* New: added a per-link "Reset clicks" action to the Links list, available in every tracking mode.
* Pro: you can now paste a whole list of countries into a geo targeting rule (comma-, space-, or bracket-separated country codes or names) instead of adding them one at a time.
* Pro: expiring links can now be set to move to the Trash on their first expired visit, in addition to the existing "redirect to another URL" option.
* Pro: clarified the compound targeting rule label to "All conditions match (AND)" so it's clear every condition must be met.

= 4.0.6 =
* Pro: Fixed geo targeting never matching on hosts without CDN country headers — country resolution now falls back to IP geolocation like v3, so country rules work everywhere.
* Pro: When the visitor's country can't be determined, country rules no longer match and the link's normal target URL is used.
* Geo lookups are now cached per network block (up to a month when the geolocation database confirms the whole block shares one country), greatly reducing lookup calls on busy links.
* The IP anonymization setting is now honored by all geolocation caching; nothing derived from the full IP is stored when it's enabled.
* Fixed IPv4-mapped IPv6 addresses (dual-stack servers) being anonymized down to an unusable value in click records.
* Cloudflare's "XX" unknown-country pseudo-code is no longer treated as a real country by geo rules.

= 4.0.5 =
* Pro: Restored QR code downloads (PNG and SVG) from the Links list and link editor, added logo support to SVG QR codes, and improved scannability for codes that include a logo.
* Pro: The per-link QR code preview now encodes the link's own pretty URL.

= 4.0.4 =
* Fixed a fatal error (TypeError) in the admin footer text when another plugin or host sets it to a non-string value.

= 4.0.3 =
* Fixed a fatal error on hosts that run OPcache with doc-comments disabled (opcache.save_comments=0), such as Kinsta.

= 4.0.2 =
* Refreshed the "What's New in 4.0" page copy.

= 4.0.1 =
* Maintenance: distribution packaging cleanup; no functional changes.

= 4.0.0 =
* Complete rewrite — brand-new React-based admin UI, REST-first API, and custom-table data model
* PHP 7.4+ required; full PHP 8.x compatibility
* Drop-in upgrade — no migration required, all 3.x data continues to work
* Performance: faster click tracking, lighter admin pages, and leaner database queries
* New: IP-anonymization toggle that truncates IPv4 / IPv6 addresses before they're stored
* New: configurable click-retention window — 30 days up to 2 years (was hardcoded to 90 days, on/off only)
* New: automatic safety wipe of click counters when switching between Simple and Normal/Extended tracking modes
* New: modern bot detection — catches AI crawlers (GPTBot, ClaudeBot, PerplexityBot…), honors Cloudflare Bot Management headers, and adds behavioral signals, plus your own custom user-agent patterns
* New: PrettyPay™ master on/off toggle (no longer always-on once Stripe is connected)
* New: Reserved Slug Patterns moved from Pro into Lite, with a new admin-bypass toggle and distinct slug prefixes for admin-, user-, and frontend-created links
* New: CSV link import is now free (was Pro-only in v3), with a downloadable starter template
* New: chunked CSV export that handles large link libraries without timing out
* New: click-history CSV export across all links, with date-range and link-ID filters
* New: one-click "Duplicate" on any link
* New: bulk "turn nofollow on/off" and "turn sponsored on/off" actions across selected links
* New: one-click slug regenerate button on the Add/Edit Link form
* New: per-user "items per page" picker and column show/hide on the Links list, saved to your account
* New: Options page auto-saves — change any field and it saves on its own
* New: Connect-Stripe step inside the setup wizard
* New: CookieYes integration — auto-tags pretty-link redirects so they're consent-gated by your cookie banner
* PRO: Redirect Turbo Mode — opt-in must-use plugin that answers pretty-link requests before the rest of WordPress loads
* PRO: no_enforce_url_scheme option — disable the automatic http:// prepend so you can target custom protocols (app://, tel:, etc.)
* PRO: Link Health — choose how often destinations are checked and how often you get the broken-link digest, separately, plus a multi-status filter on the Links list
* PRO: Keyword & URL Replacements — case-sensitive matching toggle, a new per-post total-links cap (defaults to unlimited), and distinct nofollow / sponsored / open-in-new-window and custom-CSS settings for URL-replaced anchors
* PRO: Rotations — pick Weighted Random or Sequential round-robin (v3 was random-only with weights ignored)
* PRO: Smart targeting — new operators: exclude-country, hour-of-day range, day-of-week, plus compound AND-rules
* PRO: Pretty Bar — multiple branded templates instead of one global look, plus a Media-library logo picker
* PRO: Custom Reports — new [pretty_link_pixel] shortcode and Gutenberg block to drop a tracked-conversion pixel onto any thank-you page
* PRO: Link list filter segments — "Expired" and "Split tests" segments, and the search box now matches category and tag names
* PRO: Click History extras — KPI cards, an over-time line chart, a top-links list, and breakdown tabs by country / referrer / device / browser, each with a donut chart
* PRO: Dashboard extras — KPI tiles become clickable, drilling into Click History pre-filtered to the matching date range and link
* PRO: Splash Pages add-on (new) — branded "splash" interstitial redirect type with up to two CTAs and a per-link conversion funnel report
* PRO: UTMs add-on (new) — dedicated UTM tab on the link editor for all six Google Analytics UTM parameters, no URL hand-editing
* PRO: User Links add-on (new) — front-end self-service dashboard for logged-in visitors to create and manage their own pretty links
* PRO: Link in Bio add-on — rebuilt on the v4 foundation with three frontend templates; existing v3 pages migrate automatically
* PRO: Product Displays add-on — rebuilt on the v4 foundation with a shortcode and server-rendered Gutenberg block
* PRO: Developer Tools add-on — rebuilt on the v4 foundation with API keys, HMAC-signed webhooks, an event registry, and a v3-compatibility REST layer

== Upgrade Notice ==

= 4.0.0 =
Major release. Complete rewrite with a new React admin UI and modular add-on architecture. Drop-in upgrade — back up your site before updating.
