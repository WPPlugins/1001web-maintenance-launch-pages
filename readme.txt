=== 1001Web Maintenance & Launch Pages ===
Contributors: 1001webca
Tags: maintenance mode, coming soon, cache, updates, 503
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.9.186
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Maintenance and coming soon pages for safe updates: suspends cache plugins, checks the 503 visitors get, flags pages that broke.

== Description ==

1001Web Maintenance & Launch Pages shows a maintenance page or a coming soon page, and it is built for one moment: updating a live site. Switch it on before you update plugins, themes or WordPress, and off when you are done. Three things happen that a plain maintenance page does not do.

= 1. Page caching is suspended, then restored =

When maintenance is switched on, the plugin saves the settings it is about to change, then:

* switches off the page cache in the settings of WP Fastest Cache, LiteSpeed Cache, Hummingbird, Breeze and SiteGround Optimizer;
* removes the .htaccess blocks of WP Fastest Cache (page cache, browser cache and compression), WP Super Cache and W3 Total Cache, which let the server deliver cached pages before WordPress runs;
* empties the page caches of these plugins and of WP Rocket, WP-Optimize, Cache Enabler and Seraphinite Accelerator, the CSS/JS caches of WP Fastest Cache, LiteSpeed and Autoptimize, and the object cache;
* runs its Cache Guard, built into the plugin (no file is added to your site). On every public page while maintenance lasts, it defines DONOTCACHEPAGE and sends no-cache headers; at most once a minute, it also deletes the files in the cache folders it knows (pages, and the CSS/JS files of WP Fastest Cache and LiteSpeed) and asks a LiteSpeed server to purge its cache. WP Rocket is kept from writing new cache files. WordPress loads plugins in alphabetical order, so this plugin runs before the cache plugins it guards.

When maintenance is switched off, the caches are emptied again. Only the values the plugin switched off are put back, and only if they still hold the value it set: a setting you change in the meantime is kept. The .htaccess file is restored byte for byte if nobody else changed it; otherwise only the removed cache blocks are added back, at the top. The file handled is the one your web server reads for the site address, also when WordPress lives in its own folder.

These changes need direct file access: if WordPress writes files through FTP or SSH on your server, maintenance is not switched on and the plugin tells you why.

Varnish, Nginx and CDN caches such as Cloudflare are not changed. The check below shows whether one of them still serves the normal site.

= 2. The 503 is checked, not assumed =

Right after you switch maintenance on, your server requests the home page at its public address, without cookies, as an anonymous visitor would. It shows what came back: whether it is the maintenance page, the HTTP status, the Retry-After header, and whether caching is forbidden.

When your domain points to a proxy or a CDN, the request goes through it, so a CDN that still serves a cached copy is caught. Some hosts resolve their own domain internally and skip the CDN: the plugin cannot detect this, so if your site is behind a CDN, confirm once in a private window. A security challenge from a CDN or a firewall cannot be judged, and a WordPress error page is reported as a failure: in both cases the panel says so. The Diagnostic tab runs the same check on demand.

= 3. Key pages are compared before and after =

Just before maintenance starts, the plugin records the HTTP status and the size of up to six pages: the home page, the static front page, the posts page, the WooCommerce shop page, then the top-level items of the menu in your theme's main location (with a block theme, or without a menu, your top-level pages).

When maintenance ends, it requests them again and flags any page that now returns an error or lost more than half of its HTML. A page that does not answer within 5 seconds, and a page that could not be compared ("Not checked"), give a warning, never an "all fine" result. Slower answers are shown but not flagged. These requests follow up to two redirects and, like WordPress's own requests to itself, do not verify the TLS certificate (filter `https_local_ssl_verify`). If a page broke, one click puts the site back in maintenance while you fix it, and the comparison keeps the healthy record. The latest result stays visible in the General tab, under "Last update check", with a button to check again. Developers can change the list of pages with the `mgenius_healthcheck_urls` filter.

Like the visitor check, these requests go to the public address of your site: when it points to a CDN or a proxy, they go through it, so a page still cached by the CDN can hide a page that broke, or show an old error.

Cache handling and the page comparison also run when a schedule starts or ends maintenance, and when a countdown ends it. After such an automatic end, the comparison runs in the background through WP-Cron. If WP-Cron has not run it 5 minutes after it was due (for example with DISABLE_WP_CRON and no server cron job), it runs on the next visit of an administrator to the dashboard.

= The maintenance page =

Visitors see a maintenance page (HTTP 503 with Retry-After) or a coming-soon page (HTTP 200 with noindex), with:

* design presets, colours, bundled fonts, background image or video, Lottie animations;
* a countdown, which can end maintenance automatically, and scheduled maintenance;
* a "Notify me" form that emails subscribers when the site is back online. The list holds up to 500 addresses. An address leaves the list when its email is queued; an address whose email could not be sent is put back in the list, the sending stops if maintenance is switched on again in the meantime (the state is checked before each email), and the administrator sees how many emails were sent and how many failed. At most 50 emails are sent per request, the rest in the next minutes through WP-Cron or the next visit of an administrator;
* access for chosen people: administrators (unless their IP address or user agent is on the blacklist), plus roles, IP addresses, URLs, a visitor password and time-limited access links;
* a blacklist of IP addresses and user agents, with an optional log of blocked attempts (one entry per address and reason every 10 minutes). It also applies when maintenance is off, to pages generated by WordPress; outside maintenance, a page served directly by a page cache does not reach it;
* while maintenance is on, the core REST API content routes (/wp-json/wp/v2/) answer 503, with the Retry-After delay set for the maintenance page, to visitors who cannot see the site either; editors, administrators and the people you let in keep access, and a setting in the Advanced tab turns this off;
* while maintenance is on, comments and trackbacks are refused, and the XML-RPC pingback methods are removed, for visitors who cannot see the site; the other XML-RPC methods are left as they are;
* while maintenance is on, if another plugin causes a fatal error, visitors who cannot see the site get a 503 (with the Retry-After delay set for the maintenance page) and a short "temporarily unavailable" message instead of the WordPress error page. Administrators keep the WordPress error page; so does anyone with a login cookie when the error happens while plugins are loading, because WordPress cannot check that cookie yet. This plugin loads early, but not before must-use plugins or plugins whose folder name sorts before it: an error in one of them still shows the WordPress error page. A php-error.php drop-in, if your site has one, keeps its own page;
* a setup wizard that can write the title and message for you (in a professional, friendly or humorous tone, with when you will be back and how to reach you), a Diagnostic tab with 8 checks, a searchable knowledge base, a help button on the settings screen and settings export and import.

Every feature of this plugin is free: no licence key, no locked feature and no time limit.

= Optional paid add-on: Maintenance GENIUS PRO =

This plugin is complete on its own and stays free. For agencies and busy sites, a separate paid add-on, Maintenance GENIUS PRO, installs alongside it without changing it. It adds:

* an update safety net during plugin, theme and WordPress updates;
* remote control of maintenance;
* built-in uptime monitoring by Uptime GENIUS, shown in a PRO tab.

PRO is an annual subscription, with no lifetime licence: Solo covers up to 5 sites, Agency covers the sites you register on request. A first purchase is refundable within 30 days. Details and prices: https://maintenancegenius.ca/en/home/

= Privacy =

GDPR mode is on by default: the maintenance page loads no animation hosted on another website. All fonts are bundled with the plugin, so nothing is ever loaded from Google Fonts. The checks described above only request your own site, unless one of its pages redirects elsewhere. Optional services you enable yourself, and content hosted on another website, are listed under External Services and detailed in the FAQ.

== Installation ==

1. Install and activate the plugin from the Plugins screen.
2. Open **1001Web Maintenance** in the admin menu: the setup wizard helps you write the title and message, choose a style and set visitor access. Its last step lets you launch maintenance or save without activating.
3. Before an update, switch maintenance on from the plugin page and read the "What visitors receive" panel. The admin bar switch works too and shows a short result.
4. Run your updates.
5. Switch maintenance off, and read the comparison of your key pages.

== Frequently Asked Questions ==

= What is the difference between Maintenance and Coming Soon? =

Maintenance returns HTTP 503 with a Retry-After header and noindex: search engines treat it as a temporary outage. Coming Soon returns HTTP 200 with a noindex meta tag: use it for a site that is not launched yet.

= Will my search rankings be affected? =

A 503 with Retry-After tells search engines that the outage is temporary, which is the recommended way to take a site offline briefly. Keep maintenance short: a 503 that lasts for days can affect indexing.

= Which cache plugins are handled? =

The Description lists what is changed for each of them. Other cache plugins only receive the DONOTCACHEPAGE constant and the no-cache headers of the Cache Guard; whether they follow them depends on each plugin. Varnish, Nginx and CDN caches are not changed; the visitor check shows whether one of them still serves the normal site.

= Is it compatible with Cloudflare? =

Yes. The maintenance page is sent with headers that forbid caching. If you use a "Cache Everything" rule, purge the Cloudflare cache after switching maintenance on, and check the "What visitors receive" panel.

= Can people still reach the site during maintenance? =

Administrators can, unless their IP address or user agent is on the blacklist (the dashboard always stays reachable). You can also allow roles, IP addresses (exact, with a wildcard such as 192.168.*, or a range such as 203.0.113.0/24 or 2001:db8::/32) and URLs, share a visitor password, or create time-limited access links. Wrong visitor passwords are limited to 5 per IP address and to 50 for all addresses together, per 15 minutes; after that, the password form is locked for 15 minutes (access links, allowed IP addresses and logged-in users still work).

= What happens when I deactivate or delete the plugin? =

Deactivating it switches maintenance off for good and restores your cache plugins and the .htaccess file. Subscribers still waiting for their "now online" email at that moment are not emailed: they go back into the list. Deleting it always removes its scheduled task and its temporary files. Its options, short-lived transients and uploaded animations are kept by default, so a reinstall finds them again; to erase them too, enable "Delete all my settings if I uninstall the plugin" in the Advanced tab (click Expert to show it) before deleting.

= Why won't maintenance mode switch on? =

The plugin needs WordPress to write files directly: it suspends cache plugins through their settings and your .htaccess file. If WordPress uses FTP or SSH on your server, ask your host to run PHP as the owner of your WordPress files, or define FS_METHOD as 'direct' in wp-config.php if PHP may write to them.

= How do I get out of maintenance mode if something goes wrong? =

Log in at /wp-admin: administrators always get through, and the switch on the plugin page or in the admin bar turns maintenance off. If you cannot reach wp-admin at all, use FTP or your host's file manager to rename the folder wp-content/plugins/1001web-maintenance-launch-pages: the plugin is then deactivated and visitors see your site again at once. The cache settings and .htaccess cache rules it suspended stay off until you activate it again, so pages are not cached in the meantime. When you can log in again, open the Plugins screen once so WordPress records that the plugin is gone, then rename the folder back and activate the plugin: maintenance stays off, and your cache plugins and the .htaccess file get their settings back.

= Is there a paid version? =

This plugin has no paid version and no locked feature. A separate add-on, Maintenance GENIUS PRO, is sold on maintenancegenius.ca for those who want an update safety net, remote control and built-in uptime monitoring. It is installed and activated on its own, with its own licence key; this plugin never asks for one.

= Does the plugin install other plugins or change things I did not ask for? =

It never installs, downloads or updates other plugins, and it has no licence key or locked feature. While maintenance is on it changes only what the Description lists (cache plugin settings, cache rules in .htaccess, cache files), and it puts them back when maintenance ends.

= Which PHP and WordPress versions does it support? =

PHP 7.4 or later and WordPress 6.4 or later. The tests run on PHP 8.4 with a recent WordPress. If something fails on an older PHP version, please report it in the support forum with your PHP and WordPress versions.

= Why does the switch say another operation is in progress? =

Only one switch-on or switch-off runs at a time. If one was interrupted (the server stopped the request, for example), its lock is released after 5 minutes: wait a few minutes, then try again.

= Does it support multisite? =

Multisite networks are not supported: the .htaccess file and the cache plugins are shared by every site of a network. Activation is refused with an explanation, on the network and on a single site of the network. A copy already active on a site of a network before version 2.9.183 is not deactivated by the update.

= Where is the data stored? =

In the WordPress options table, in options prefixed with mgenius_, and in short-lived transients prefixed with mgenius_ (rate limits and login lockouts, keyed by a hash of the visitor's IP address). Uploaded animations are stored in wp-content/uploads/1001web-maintenance-launch-pages/lottie/. Subscriber email addresses, with their signup date and a hash of their IP address, are stored in a non-autoloaded option (mgenius_notification_emails), and, while the "now online" emails are being sent, in a second one (mgenius_notify_queue) that is deleted when sending ends (two more options, mgenius_notify_progress and mgenius_notify_result, hold positions and counts only). Visit statistics, off by default, store hashed IP addresses only. The optional log of blocked attempts, off by default, stores the IP address, user agent, requested address and reason of blocked requests, at most one entry per address and reason every 10 minutes.

= Which external services does the plugin use? =

The plugin connects to the following services only in the situations described. The visitor check and the page comparison only request your own site (they follow up to two redirects, so a page that redirects to another website is requested there too).

**1. Cloudflare Turnstile** (optional, bot protection, off by default)
- URL: https://challenges.cloudflare.com/turnstile/v0/api.js and https://challenges.cloudflare.com/turnstile/v0/siteverify
- When: only when the administrator enables Turnstile. While it is enabled and a site key is set, the visitor's browser loads the Cloudflare script on every view of the maintenance or coming-soon page, even when no protected form is shown. The server contacts Cloudflare when a visitor submits a protected form (email signup or visitor access), and for the Turnstile check of the Diagnostic, which runs when the administrator clicks "Run analysis" or opens the "Request assistance" form.
- Data sent: when the script loads, the visitor's IP address and browser information reach Cloudflare. For form verification, the server sends the visitor's Turnstile token, your Turnstile secret key and the visitor's IP address. The Diagnostic check sends only your secret key and a test value.
- Privacy policy: https://www.cloudflare.com/privacypolicy/
- Terms of use: https://www.cloudflare.com/website-terms/

**2. YouTube** (optional, video background)
- URL: https://www.youtube.com/embed/
- When: only when a YouTube address is entered in the video background settings, typed by the administrator or brought by an imported settings or design file. The maintenance page loads the video only while the video background is on; the settings screen shows a preview of the video as long as the address is saved, even with the video background off.
- Data sent: the visitor's (or administrator's) IP address and browser information reach YouTube when the embedded player loads.
- Privacy policy: https://policies.google.com/privacy
- Terms of use: https://www.youtube.com/t/terms

**3. Vimeo** (optional, video background)
- URL: https://player.vimeo.com/video/
- When: only when a Vimeo address is entered in the video background settings, typed by the administrator or brought by an imported settings or design file. The maintenance page loads the video only while the video background is on; the settings screen shows a preview of the video as long as the address is saved, even with the video background off.
- Data sent: the visitor's (or administrator's) IP address and browser information reach Vimeo when the embedded player loads.
- Privacy policy: https://vimeo.com/privacy
- Terms of use: https://vimeo.com/terms

**4. WhatsApp** (optional, contact panel)
- URL: https://wa.me/
- When: only when the administrator adds a WhatsApp number to the contact panel, and only if a visitor clicks the link.
- Data sent: nothing is sent by the plugin; the link opens WhatsApp in the visitor's browser or app.
- Privacy policy: https://www.whatsapp.com/legal/privacy-policy

**5. Animations hosted on another website** (optional, off while GDPR mode is on)
- When: on the maintenance page, only if the administrator turns GDPR mode off and enters an animation URL hosted on another website (for example on LottieFiles). The preview on the settings screen loads such an animation whatever the GDPR mode. The settings screen also links to lottiefiles.com to find animations; that is a plain link.
- Data sent: the browser downloads the animation file directly from that website, which receives the visitor's (or administrator's) IP address. Nothing is sent by the plugin itself.
- LottieFiles terms: https://lottiefiles.com/page/terms-and-conditions
- LottieFiles privacy policy: https://lottiefiles.com/page/privacy-policy

**6. Images hosted on another website** (logo or background image)
- When: only if the image address points to another website, for example when your Media Library is served from a CDN or a cloud storage service, or when an imported settings file contains such an address.
- Data sent: the visitor's browser downloads the image from that website, which receives the visitor's IP address. Nothing is sent by the plugin itself.

**7. 1001Web support** (optional, only when you send a support request)
- How: an email is sent to the 1001Web support team with your own site's mail configuration. No HTTP request is made to a 1001Web server. The screen also links to client.1001web.ca, our support desk; that is a plain link.
- When: only when you fill in the Request assistance form, confirm your consent and click send.
- Data sent: your message, the email address you enter, and a technical report (site address, WordPress, PHP and MySQL versions, server software and limits, language and time zone, theme, active and must-use plugins, detected cache plugins, plugin settings state, diagnostic results). The report can be read in full before sending.
- Privacy policy: https://maintenancegenius.ca/en/privacy-policy/

= Which third-party code, fonts and photos are bundled? =

The plugin bundles the following code, fonts and photos. Code and fonts are unmodified; the photos are only resized and converted to WebP.

**dotLottie Player web component** (LottieFiles), version 2.7.12, MIT License
- Bundled at: assets/js/vendor/dotlottie/
- Purpose: plays Lottie and .lottie animations on the maintenance page
- Distributed as the official pre-built ES module files of the npm package
- Package: https://www.npmjs.com/package/@dotlottie/player-component/v/2.7.12
- Source code: https://github.com/dotlottie/player-component
- License text: assets/js/vendor/dotlottie/LICENSE
- The build includes: @dotlottie/common 0.7.11 and @dotlottie/dotlottie-js 0.7 (LottieFiles, MIT); lottie-web 5.12.2 (Airbnb, MIT, https://github.com/airbnb/lottie-web), with Transformation Matrix 2.0 (Epistemex, MIT); Lit 2 (Google LLC, BSD-3-Clause, https://github.com/lit/lit); howler.js 2.2.3 (James Simpson and GoldFire Studios, MIT); XState 4 (David Khourshid, MIT); @preact/signals-core 1 (Preact Team, MIT); fflate 0.8 (Arjun Barrett, MIT); Valibot 0.13 (Fabian Hiller, MIT); tslib helpers (Microsoft, 0BSD)
- License texts of the included code: assets/js/vendor/dotlottie/LICENSE-lottie-web and assets/js/vendor/dotlottie/THIRD-PARTY-LICENSES.txt

**Fonts**: Poppins, Open Sans, Roboto, Lato, Montserrat, Playfair Display, Raleway, Inter, Nunito and Merriweather, SIL Open Font License 1.1
- Bundled at: assets/fonts/ (latin and latin-ext, weights 400 and 700, WOFF2)
- Purpose: the fonts offered for the maintenance page, served from your own site
- Distributed as the Fontsource packages, version 5.3.0: https://fontsource.org
- License texts: assets/fonts/*-OFL.txt

**Preset background photos** (assets/images/presets/), from StockSnap.io, all under the CC0 1.0 public domain dedication (https://creativecommons.org/publicdomain/zero/1.0/). Resized to 1920 px and converted to WebP.
- genius.webp: "Futuristic Circuits" by Altered Reality, https://stocksnap.io/photo/futuristic-circuits-OZPRB0FQZK
- dark.webp: "Futuristic Technology" by Build Tier List, https://stocksnap.io/photo/futuristic-technology-YWJQBD3VIX
- light.webp: "Cables Wires" by Michal Jarmoluk, https://stocksnap.io/photo/cables-wires-NTBTAJYIOK
- corporate.webp: "Wireframe Sketch" by FOCA Stock, https://stocksnap.io/photo/wireframe-sketch-2QBWAOT5KL
- zen.webp: "Desert Landscape" by Jonatan Pie, https://stocksnap.io/photo/desert-landscape-48PEFQTUQV
- nature.webp: "Green Trees" by Dimitri Tyan, https://stocksnap.io/photo/green-trees-HAOETHJSSF
- tech.webp: "Technology Network" by HD Wallpapers, https://stocksnap.io/photo/technology-network-PN7RVGLUUD
- christmas.webp: "Christmas Xmas" by Element5 Digital, https://stocksnap.io/photo/christmas-xmas-EI32JIXJ7Q

== Screenshots ==

1. The "What visitors receive" panel, shown right after maintenance is switched on.
2. The before-and-after comparison, shown after maintenance is switched off.
3. The Diagnostic tab.
4. The General tab, with the maintenance switch, the page mode and the last update check.
5. A maintenance page.

== External Services ==

Nothing is sent outside your site unless you turn on one of these optional services or point a setting to another website: Cloudflare Turnstile (bot protection, off by default), YouTube and Vimeo (video background), WhatsApp (a link in the contact panel), animations and images hosted on another website, and the 1001Web support form (an email, only when you send it). What each one receives, when, and the link to its terms and privacy policy are in the FAQ: "Which external services does the plugin use?".

== Third Party Libraries ==

The plugin bundles the dotLottie Player (MIT License), ten fonts from Fontsource (SIL Open Font License 1.1) and eight preset background photos from StockSnap.io (CC0 1.0). Versions, sources, authors and license files are in the FAQ: "Which third-party code, fonts and photos are bundled?".

== Changelog ==

= 2.9.186 =
* Tested with WordPress 7.2.
* Settings screen: no longer uses jQuery functions deprecated in WordPress 7.2 (jQuery Migrate 3.6) and removed in jQuery 4, so the browser console stays free of warnings.
* Plugin page on WordPress.org: the details of external services and bundled libraries moved to the FAQ, so the screenshots appear higher on the page. Nothing was removed.
* For developers: the "mgenius_admin_tabs" filter lets an add-on add its own tabs to the settings screen, so that all its settings sit on the same screen. Nothing changes when no add-on uses it.
* Settings screen: a link can open a given tab with ?mgenius_tab= (kept when the #tab= part of the address is lost, for example after logging in).

= 2.9.185 =
* Settings screen: hovering a tab (or pressing the down arrow on it) lists its sections; choosing one opens the tab and scrolls to the section. In Simple mode, Expert settings are not listed.
* Settings screen: the tabs stay at the top of the screen while scrolling (computer screens).
* Admin bar: the plugin's own logo, in its colour, replaces the wrench icon. In the admin menu, the logo turns white when its item is open or hovered, like the other icons.
* Sites updated from a version older than 2.9.162: three unused licence options left by those versions are now removed.

= 2.9.184 =
* Maintenance: the 503 answers of the maintenance page, the REST API and the comment form now carry an "X-MG-Maintenance: 1" header, so a monitoring service can tell a planned maintenance from an outage. It is never sent with a PHP fatal error, nor in Coming Soon mode (HTTP 200).
* For developers: switch_maintenance() accepts "no_capture" with "keep_baseline": when no usable reference exists, none is recorded instead of measuring a site that may be broken. The result tells which reference is used ("baseline").

= 2.9.183 =
Version 2.9.182 was not released: its changes are part of this version.

* Maintenance: comments and trackbacks are now refused, and the XML-RPC pingback methods removed, for visitors who cannot see the site. Before, they bypassed the maintenance page.
* Maintenance: a fatal error in another plugin now shows visitors a 503 with Retry-After and a neutral message instead of the WordPress error page (HTTP 500). Administrators still see the WordPress error page. The limits are described in the Description.
* "Notify me": addresses whose email could not be sent are put back in the list and the administrator sees how many emails were sent and failed. The sending stops if maintenance is switched on again before the end, and "Clear list" also removes the addresses waiting to be written to. An interrupted sending resumes where it stopped instead of losing the rest. The list holds up to 500 addresses, and at most 50 emails are sent per request.
* The REST API 503 now carries a Retry-After header.
* After an automatic end of maintenance, the before/after comparison now runs on the next administrator visit if WP-Cron has not run it within 5 minutes.
* Visitor password: a limit for all addresses together (50 wrong passwords per 15 minutes) was added to the limit per IP address. While it applies, the form is locked for every visitor and the settings screen says so.
* Blacklist log: at most one entry per address and reason every 10 minutes, instead of rewriting the log on every blocked request.
* Multisite: activation on a single site of a network is now refused too.
* Readme: what happens to the caches when the plugin folder is renamed during maintenance, the CDN and the page comparison, and the 5-minute wait after an interrupted switch.
* Knowledge base and Diagnostic: the texts about subscriber emails and about the comparison without WP-Cron now match this behaviour.
* The switch (settings screen and admin bar) now goes through one function, which reads the state back from the database before answering.
* Blocked-attempts log: the Refresh button now reloads the log (it did nothing).
* Countdown with automatic end: the page no longer schedules a redirect every second, and a visitor whose clock runs ahead is redirected 3 times at most.
* Visitor password in preview: the redirect now goes to the site address, also when WordPress is installed in a subfolder.
* Parallax: the background image now moves with the pointer, as intended.
* Diagnostic: the WP-Cron check no longer reports late tasks when no task is scheduled.
* Subscriber emails all sent: the result is shown as information, not as a warning.
* Hardening: translated labels and field values inserted into the admin screens are escaped; a background image address containing a quote no longer breaks the background.

= 2.9.181 =
* Support tab, Useful Links: a new button opens the setup wizard again. Nothing changes until its last step, and "Skip wizard" changes nothing.
* Diagnostic and "Last update check": a result saved in another language is now flagged, with a prompt to run the check again, instead of being shown as is.
* Visitor page: a title or message still equal to an English default (never edited) now shows the default text in the site language.
* Diagnostic: with WP-Cron disabled, the check now looks at the task queue. If no task is more than 30 minutes late, it confirms that a server cron job runs them, instead of always warning.
* Visitor statistics: the numbers no longer overlap their labels, and the "Since" date follows the site date format.
* Readme: the support request section no longer shows an internal email address.

= 2.9.180 =
* In Coming Soon mode (and in maintenance without the 503 option), robots.txt now returns a plain "Disallow: /" file and XML sitemaps return 404, instead of the HTML page with a 200 that crawlers read as an invalid file. The 503 maintenance page is unchanged.
* On a multisite network, network activation is now refused with an explanation (multisite was already documented as not supported).
* The Retry-After setting is now capped at 168 hours (7 days) on the server too, not only in the form.
* The critical diagnostic banner uses the same warning icon as the rest of the plugin.
* Turning maintenance mode on now asks for confirmation (settings switch, floating button, admin bar and admin menu), so a stray click can no longer take the site offline. Turning it off stays immediate.

= 2.9.179 =
* Initial release on WordPress.org.
