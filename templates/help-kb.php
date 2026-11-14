<?php
/**
 * Maintenance GENIUS — Base de connaissances de l'onglet Aide
 *
 * Articles rédigés à partir du comportement réel du plugin (vérifié dans le
 * code). Recherche instantanée dans la page, sans aucune requête externe.
 * Le texte de base est en anglais et entièrement traduisible.
 *
 * @package Maintenance_GENIUS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables locales du template, incluses depuis une méthode.
$mgenius_kb_allowed = array(
	'strong' => array(),
	'em'     => array(),
	'code'   => array(),
);

$mgenius_kb = array(
	array(
		'cat'      => __( 'Getting started', '1001web-maintenance-launch-pages' ),
		'articles' => array(
			array(
				'id'    => 'quick-start',
				'title' => __( 'Quick start: put the site in maintenance', '1001web-maintenance-launch-pages' ),
				'kw'    => 'start begin first setup wizard switch on off enable disable activate',
				'body'  => array(
					array( 'ol', array(
						__( 'Open <strong>1001Web Maintenance</strong> in the admin menu. On the first visit, the setup wizard guides you through the title, the design, visitor access and the optional credit.', '1001web-maintenance-launch-pages' ),
						__( 'On the last step, choose <strong>Launch maintenance!</strong> to switch it on now, or <strong>Save without activating</strong> to keep the site online.', '1001web-maintenance-launch-pages' ),
						__( 'Afterwards, switch maintenance on or off at any time with the switch at the top of the plugin page, or from <strong>Maintenance</strong> in the admin bar.', '1001web-maintenance-launch-pages' ),
						__( 'When you switch it on, the <strong>What visitors receive</strong> panel shows what an anonymous visitor really gets.', '1001web-maintenance-launch-pages' ),
					) ),
				),
			),
			array(
				'id'    => 'preview',
				'title' => __( 'See the page as your visitors do', '1001web-maintenance-launch-pages' ),
				'kw'    => 'preview view test check visitor logged in administrator private window incognito',
				'body'  => array(
					array( 'p', __( 'Logged-in administrators always see the normal site. To see the maintenance page, click <strong>Preview</strong>: it opens the page in a new tab, even while maintenance is off.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'To test as a real visitor, open the site in a private window of another browser, where you are not logged in. Private windows of the same browser share their cookies with each other.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'modes',
				'title' => __( 'Maintenance or Coming Soon?', '1001web-maintenance-launch-pages' ),
				'kw'    => 'mode coming soon launch new site page mode 503 200 seo',
				'body'  => array(
					array( 'ul', array(
						__( '<strong>Maintenance</strong>: for a short intervention on a live site. With the HTTP 503 option on, search engines are told the site is temporarily unavailable and come back later.', '1001web-maintenance-launch-pages' ),
						__( '<strong>Coming Soon</strong>: for a site that is not launched yet. The page is returned with HTTP 200.', '1001web-maintenance-launch-pages' ),
					) ),
					array( 'p', __( 'Choose the mode in <strong>General &gt; Page mode</strong>.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'simple-expert',
				'title' => __( 'Where are the Advanced settings?', '1001web-maintenance-launch-pages' ),
				'kw'    => 'simple expert mode tabs missing hidden access advanced settings',
				'body'  => array(
					array( 'p', __( '<strong>Simple</strong> mode shows the essentials: title and message, Admin Login button, schedule, countdown, design, visitor password and access links. Click <strong>Expert</strong> at the top right of the plugin page to show every setting: the <strong>Advanced</strong> tab, email notifications, whitelist, blacklist, Turnstile and statistics. A setting search also finds Expert settings in Simple mode, and Simple mode lists the Expert settings that are still active.', '1001web-maintenance-launch-pages' ) ),
				),
			),
		),
	),
	array(
		'cat'      => __( 'Safe updates', '1001web-maintenance-launch-pages' ),
		'articles' => array(
			array(
				'id'    => 'workflow',
				'title' => __( 'How the safe update window works', '1001web-maintenance-launch-pages' ),
				'kw'    => 'update workflow before after compare comparison snapshot broken pages key pages health',
				'body'  => array(
					array( 'ol', array(
						__( '<strong>Switching maintenance on</strong>: the supported cache plugins are suspended after their settings are saved, and a reference snapshot of up to 6 key pages is taken (home page, blog and shop pages, pages of the main menu).', '1001web-maintenance-launch-pages' ),
						__( '<strong>During maintenance</strong>: visitors receive the maintenance page while you update themes, plugins or WordPress.', '1001web-maintenance-launch-pages' ),
						__( '<strong>Switching maintenance off</strong>: the cache plugins get their exact settings back, the .htaccess file is restored byte for byte (if another plugin changed it in the meantime, only the removed cache rules are added back), and the same key pages are checked again.', '1001web-maintenance-launch-pages' ),
					) ),
					array( 'p', __( 'A page that now returns an error or no response, or that became much shorter than before, is reported right away. Click <strong>Put the site back in maintenance</strong> while you fix it, then switch maintenance off again for a new check.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'The latest result stays visible at the top of the General tab, under <strong>Last update check</strong>, with a <strong>Check again</strong> button. If your server cannot reach your own site (some local or firewalled setups), the plugin says so instead of guessing: check your pages in a private window.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'visitor-check',
				'title' => __( 'Understand the "What visitors receive" panel', '1001web-maintenance-launch-pages' ),
				'kw'    => 'visitor check panel 503 retry-after no-store cache green orange red warning fail',
				'body'  => array(
					array( 'p', __( 'Right after maintenance is switched on, your server requests the home page as an anonymous visitor and checks that:', '1001web-maintenance-launch-pages' ) ),
					array( 'ul', array(
						__( 'the maintenance page is served;', '1001web-maintenance-launch-pages' ),
						__( 'the status is HTTP 503, when the 503 option is on;', '1001web-maintenance-launch-pages' ),
						__( 'a Retry-After header is present, when its duration is above 0;', '1001web-maintenance-launch-pages' ),
						__( 'the page is marked as not cacheable.', '1001web-maintenance-launch-pages' ),
					) ),
					array( 'p', __( 'Green means all is right. Orange means a header is not as expected, or the check could not be completed from your server. Red means visitors still get the normal site: see the article about visitors who still see the site.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'The check runs from your own server. Some hosts route this request internally, so confirm once in a private window.', '1001web-maintenance-launch-pages' ) ),
				),
			),
		),
	),
	array(
		'cat'      => __( 'Cache and CDN', '1001web-maintenance-launch-pages' ),
		'articles' => array(
			array(
				'id'    => 'cache-plugins',
				'title' => __( 'What happens to my cache plugin?', '1001web-maintenance-launch-pages' ),
				'kw'    => 'cache plugin wp rocket w3 total cache litespeed super cache fastest cache enabler hummingbird breeze siteground seraphinite htaccess restore',
				'body'  => array(
					array( 'p', __( 'While maintenance is on, the plugin\'s Cache Guard marks every page as not cacheable and, at most once a minute, empties the cache folders of the cache plugins it knows. It is part of the plugin: no file is added to your site.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'In addition, the page cache is switched off in the settings of WP Fastest Cache, LiteSpeed Cache, Hummingbird, Breeze and SiteGround Optimizer, and the .htaccess rules that let the server deliver cached pages directly (WP Fastest Cache, WP Super Cache, W3 Total Cache) are removed.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'Their settings are saved first. When maintenance ends, only the value that was switched off is put back: a setting you change in the meantime is kept. Nothing is changed while maintenance is off.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'still-live',
				'title' => __( 'Visitors still see the normal site', '1001web-maintenance-launch-pages' ),
				'kw'    => 'not working still see site cache cdn cloudflare varnish purge whitelist private window problem',
				'body'  => array(
					array( 'ol', array(
						__( 'Test in a private window of a browser where you are not logged in. Administrators always see the normal site.', '1001web-maintenance-launch-pages' ),
						__( 'Check that your IP address or role is not in the whitelist (<strong>Access &gt; Whitelist</strong>).', '1001web-maintenance-launch-pages' ),
						__( 'Run the <strong>Diagnostic</strong>: the "Maintenance page delivery" check tells you what visitors receive.', '1001web-maintenance-launch-pages' ),
						__( 'Purge your CDN cache. With Cloudflare: <strong>Caching &gt; Configuration &gt; Purge Everything</strong>, especially if you use a "Cache Everything" rule.', '1001web-maintenance-launch-pages' ),
						__( 'If your host has its own page cache (Varnish, LiteSpeed server, host cache), purge it from your hosting panel.', '1001web-maintenance-launch-pages' ),
					) ),
					array( 'p', __( 'Still stuck? Use <strong>Request assistance</strong>: the technical report is attached automatically.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'cloudflare',
				'title' => __( 'Using Cloudflare or another CDN', '1001web-maintenance-launch-pages' ),
				'kw'    => 'cloudflare cdn proxy cache everything purge headers no-store',
				'body'  => array(
					array( 'p', __( 'The maintenance page is sent with headers that forbid caching (<code>Cache-Control: no-store</code> and <code>CDN-Cache-Control: no-store</code>), so CDNs do not keep a copy of it.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'A CDN may still hold a copy of the normal site made before maintenance started. Purge the CDN cache after switching maintenance on if visitors still see the site.', '1001web-maintenance-launch-pages' ) ),
				),
			),
		),
	),
	array(
		'cat'      => __( 'Access', '1001web-maintenance-launch-pages' ),
		'articles' => array(
			array(
				'id'    => 'visitor-password',
				'title' => __( 'Let a client in with a password', '1001web-maintenance-launch-pages' ),
				'kw'    => 'password visitor access client share preview duration revoke',
				'body'  => array(
					array( 'ol', array(
						__( 'Open <strong>Access &gt; Visitor Access by Password</strong>.', '1001web-maintenance-launch-pages' ),
						__( 'Enable visitor access, set a password, click <strong>Save password</strong> and choose how long access lasts after login (from 1 hour to 1 month, or a custom number of days).', '1001web-maintenance-launch-pages' ),
						__( 'Share the password. A <strong>Visitor Access</strong> button appears on the maintenance page.', '1001web-maintenance-launch-pages' ),
					) ),
					array( 'p', __( '<strong>Revoke all active visitor access</strong> disconnects everyone at once. Turning visitor access off also stops the password and every visitor already let in.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'tokens',
				'title' => __( 'Share a private access link (token)', '1001web-maintenance-launch-pages' ),
				'kw'    => 'token link url share tester client expire ip restrict unique',
				'body'  => array(
					array( 'p', __( 'In <strong>Access &gt; Custom Access Tokens</strong>, create a named link for a client or a tester. It can expire after 1 hour, 24 hours, 1 week or 30 days, or never (Unlimited).', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'Each opening of the link is counted. Delete the token to stop the link working immediately.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'whitelist',
				'title' => __( 'Always allow some people or pages (whitelist)', '1001web-maintenance-launch-pages' ),
				'kw'    => 'whitelist allow ip role url user agent bot wildcard cidr ipv6 range office',
				'body'  => array(
					array( 'p', __( 'In <strong>Access &gt; Whitelist</strong> (Expert mode), enable the custom whitelist, then add one entry per line:', '1001web-maintenance-launch-pages' ) ),
					array( 'ul', array(
						__( '<strong>Roles</strong> that can see the site. Administrators always have access, unless their IP address or user agent is on the blacklist.', '1001web-maintenance-launch-pages' ),
						__( '<strong>IP addresses</strong>: an exact address, a wildcard such as <code>192.168.*</code>, or a range such as <code>203.0.113.0/24</code> or <code>2001:db8::/32</code>.', '1001web-maintenance-launch-pages' ),
						__( '<strong>URLs</strong> that stay public, such as <code>/contact</code>. An entry opens that exact address; end it with <code>*</code> to also open everything below it: <code>/shop/*</code> opens <code>/shop/</code> and <code>/shop/cart/</code>, never <code>/shopping/</code>. <code>/</code> opens the home page only.', '1001web-maintenance-launch-pages' ),
						__( '<strong>User agents</strong>, for example a monitoring service.', '1001web-maintenance-launch-pages' ),
					) ),
				),
			),
			array(
				'id'    => 'blacklist',
				'title' => __( 'Block an IP address or a bot (blacklist)', '1001web-maintenance-launch-pages' ),
				'kw'    => 'blacklist block ban ip user agent bot spam denied',
				'body'  => array(
					array( 'p', __( 'In <strong>Access &gt; Blacklist</strong> (Expert mode), enable the blacklist, then list the IP addresses or user agents to block, one per line. They receive your "access denied" message.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'The blacklist applies <strong>even when maintenance is off</strong>. Tick <strong>Log blocked attempts</strong> to keep the date, IP address, user agent and reason of each blocked request in the Blacklist Logs.', '1001web-maintenance-launch-pages' ) ),
				),
			),
		),
	),
	array(
		'cat'      => __( 'Countdown and scheduling', '1001web-maintenance-launch-pages' ),
		'articles' => array(
			array(
				'id'    => 'countdown',
				'title' => __( 'Show a countdown', '1001web-maintenance-launch-pages' ),
				'kw'    => 'countdown timer date time launch end automatically disable redirect',
				'body'  => array(
					array( 'p', __( 'In <strong>General &gt; Countdown Timer</strong>, set the end date and time in your site\'s time zone, the title, the message shown at the end and the style.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'With <strong>Automatically disable maintenance when countdown ends</strong>, the site goes back online at that moment, cache plugins are restored, subscribers are emailed, visitors are sent to the live site and the key pages are compared in the background.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'When a schedule with an end is active, the countdown follows that end: change it in Scheduled Maintenance. The countdown runs only while maintenance is on. If maintenance is off, a message offers a button to switch it on. When you turn the countdown on with an empty or past date, it is set to one hour from now.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'schedule',
				'title' => __( 'Schedule maintenance for later', '1001web-maintenance-launch-pages' ),
				'kw'    => 'schedule scheduled automatic start end date time timezone later planned',
				'body'  => array(
					array( 'p', __( 'In <strong>General &gt; Scheduled Maintenance</strong>, enable automatic scheduling and set the start and end dates and times. Scheduling only turns on once both are set, the end after the start. The site\'s time zone is used unless you choose another one.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'At the start time, maintenance is switched on exactly as with the switch: cache plugins are suspended, the Cache Guard starts and the key pages are recorded. At the end time, cache plugins are restored, subscribers are emailed and the key pages are compared in the background.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'Switching maintenance on or off by hand always takes over: the schedule then leaves it as you set it. Changing the end time of a running window applies the new end, and unticking the schedule while it holds maintenance ends it. The schedule is checked on each visit to the site, so on a site with very few visits the switch happens at the next visit.', '1001web-maintenance-launch-pages' ) ),
				),
			),
		),
	),
	array(
		'cat'      => __( 'Emails', '1001web-maintenance-launch-pages' ),
		'articles' => array(
			array(
				'id'    => 'notify-me',
				'title' => __( 'Collect emails and notify visitors', '1001web-maintenance-launch-pages' ),
				'kw'    => 'notify me subscribers email list collect export csv back online',
				'body'  => array(
					array( 'p', __( 'In <strong>General &gt; Email Notifications</strong> (Expert mode), enable the "Notify me" form. Visitors leave their email address on the maintenance page.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'When maintenance ends, whether you switch it off or a countdown or schedule ends it, each subscriber is emailed (at most 50 per request, the rest in the next minutes). An address whose email could not be sent is put back in the list, and you see how many emails were sent and how many failed. If maintenance is switched on again before the end, the sending stops and the subscribers not written to yet go back into the list. The list holds up to 500 addresses. You can export it as CSV or clear it.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'emails-missing',
				'title' => __( 'Emails are not received', '1001web-maintenance-launch-pages' ),
				'kw'    => 'email not received spam smtp mail delivery test',
				'body'  => array(
					array( 'ol', array(
						__( 'In the <strong>Diagnostic</strong>, run the email test: it sends one message to the administrator address.', '1001web-maintenance-launch-pages' ),
						__( 'A successful test means your server accepted the message, not that it reached the inbox. Check the spam folder.', '1001web-maintenance-launch-pages' ),
						__( 'If nothing arrives, install an SMTP plugin or ask your host to configure email sending.', '1001web-maintenance-launch-pages' ),
					) ),
				),
			),
		),
	),
	array(
		'cat'      => __( 'Privacy and SEO', '1001web-maintenance-launch-pages' ),
		'articles' => array(
			array(
				'id'    => 'gdpr',
				'title' => __( 'GDPR mode', '1001web-maintenance-launch-pages' ),
				'kw'    => 'gdpr privacy rgpd fonts google external lottie ip address',
				'body'  => array(
					array( 'p', __( 'GDPR mode is on by default. It blocks animations hosted on other websites, so your visitors\' IP address is not sent to them. All fonts are included in the plugin, so nothing is ever loaded from Google Fonts.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'An animation hosted on another website is ignored in GDPR mode: upload it to your Media Library instead.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'Services you add yourself still load from their own servers: Cloudflare Turnstile, YouTube or Vimeo video backgrounds, and images hosted on another website.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'Turn it off in <strong>Advanced &gt; GDPR mode</strong> (Expert mode).', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'seo',
				'title' => __( 'Keep your search rankings during maintenance', '1001web-maintenance-launch-pages' ),
				'kw'    => 'seo google search engines ranking 503 retry-after noindex indexing',
				'body'  => array(
					array( 'p', __( 'In <strong>Advanced &gt; SEO &amp; Search Engines</strong>, keep <strong>HTTP 503</strong> on: search engines then treat the outage as temporary. <strong>Retry-After</strong> tells them when to come back (leave it empty to send no Retry-After).', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'Keep maintenance as short as possible: a 503 that lasts for days can affect indexing.', '1001web-maintenance-launch-pages' ) ),
				),
			),
		),
	),
	array(
		'cat'      => __( 'Troubleshooting', '1001web-maintenance-launch-pages' ),
		'articles' => array(
			array(
				'id'    => 'locked-out',
				'title' => __( 'I cannot get back into my site', '1001web-maintenance-launch-pages' ),
				'kw'    => 'locked out login cannot access admin wp-login dashboard lost hide login ftp deactivate',
				'body'  => array(
					array( 'p', __( 'Maintenance never blocks the login page or the dashboard. Go to <code>/wp-login.php</code> on your site, or to your custom login address if you use a plugin that hides it.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'Last resort, if you have server access: run <code>wp plugin deactivate 1001web-maintenance-launch-pages</code> with WP-CLI. Deactivation switches maintenance off and restores your cache plugins.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'If you can only use FTP, rename the <code>wp-content/plugins/1001web-maintenance-launch-pages</code> folder: the site is back online at once. Your cache plugins and .htaccess stay as maintenance left them until you rename the folder back and reactivate the plugin: reactivation restores them and keeps maintenance off.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'broken-after',
				'title' => __( 'A page broke after the update', '1001web-maintenance-launch-pages' ),
				'kw'    => 'broken error 500 404 page after update regression problem fix',
				'body'  => array(
					array( 'p', __( 'When you switch maintenance off, the pages that fail are listed with what changed. Click <strong>Put the site back in maintenance</strong>, fix the problem (for example by rolling back the last plugin updated), then switch maintenance off again to check once more.', '1001web-maintenance-launch-pages' ) ),
				),
			),
			array(
				'id'    => 'data',
				'title' => __( 'Deactivating, deleting and backups', '1001web-maintenance-launch-pages' ),
				'kw'    => 'deactivate uninstall delete remove data settings backup export import migrate',
				'body'  => array(
					array( 'ul', array(
						__( '<strong>Deactivating</strong> the plugin switches maintenance off and restores your cache plugins.', '1001web-maintenance-launch-pages' ),
						__( '<strong>Deleting</strong> it keeps your settings by default, so a reinstall picks them up again. To erase everything on deletion, enable it in <strong>Advanced &gt; Data &amp; Uninstall</strong>.', '1001web-maintenance-launch-pages' ),
						__( '<strong>Backup &amp; Migration</strong>, below, exports all settings to a file and imports them on another site. Passwords, secret keys and the whitelist are never imported, and an import never switches maintenance on or off.', '1001web-maintenance-launch-pages' ),
					) ),
				),
			),
			array(
				'id'    => 'support',
				'title' => __( 'Get help from our team', '1001web-maintenance-launch-pages' ),
				'kw'    => 'help support contact assistance ticket question report',
				'body'  => array(
					array( 'p', __( 'Run the <strong>Diagnostic</strong> first: most issues are identified there with the fix to apply.', '1001web-maintenance-launch-pages' ) ),
					array( 'p', __( 'Then use <strong>Request assistance</strong>. Only after you confirm, your message is sent with a technical report (versions, theme, active plugins, diagnostic results), which you can read in full before sending. We reply within 24 to 48 business hours, by email.', '1001web-maintenance-launch-pages' ) ),
				),
			),
		),
	),
);
?>
<div class="mg-kb" id="mg-kb">
	<div class="mg-kb-head">
		<h3 class="mg-kb-title"><?php esc_html_e( 'Knowledge base', '1001web-maintenance-launch-pages' ); ?></h3>
		<div class="mg-kb-search">
			<label for="mg-kb-search" class="screen-reader-text"><?php esc_html_e( 'Search the help', '1001web-maintenance-launch-pages' ); ?></label>
			<input type="search" id="mg-kb-search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search the help, e.g. cache, password, countdown…', '1001web-maintenance-launch-pages' ); ?>">
			<span class="mg-kb-count" id="mg-kb-count" aria-live="polite"></span>
		</div>
	</div>

	<?php foreach ( $mgenius_kb as $mgenius_kb_cat ) : ?>
	<div class="mg-kb-cat">
		<h4 class="mg-kb-cat-title"><?php echo esc_html( $mgenius_kb_cat['cat'] ); ?></h4>
		<?php foreach ( $mgenius_kb_cat['articles'] as $mgenius_kb_art ) : ?>
		<details class="mg-kb-item" id="mg-kb-<?php echo esc_attr( $mgenius_kb_art['id'] ); ?>" data-kb-keywords="<?php echo esc_attr( $mgenius_kb_art['kw'] ); ?>">
			<summary class="mg-kb-q"><?php echo esc_html( $mgenius_kb_art['title'] ); ?></summary>
			<div class="mg-kb-a">
				<?php foreach ( $mgenius_kb_art['body'] as $mgenius_kb_block ) : ?>
					<?php if ( 'p' === $mgenius_kb_block[0] ) : ?>
						<p><?php echo wp_kses( $mgenius_kb_block[1], $mgenius_kb_allowed ); ?></p>
					<?php else : ?>
						<<?php echo 'ol' === $mgenius_kb_block[0] ? 'ol' : 'ul'; ?>>
						<?php foreach ( $mgenius_kb_block[1] as $mgenius_kb_li ) : ?>
							<li><?php echo wp_kses( $mgenius_kb_li, $mgenius_kb_allowed ); ?></li>
						<?php endforeach; ?>
						</<?php echo 'ol' === $mgenius_kb_block[0] ? 'ol' : 'ul'; ?>>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</details>
		<?php endforeach; ?>
	</div>
	<?php endforeach; ?>

	<div class="mg-kb-empty" id="mg-kb-empty" hidden>
		<p><?php esc_html_e( 'No article matches your search.', '1001web-maintenance-launch-pages' ); ?></p>
		<button type="button" class="mg-btn mg-btn-primary mg-btn-sm" id="mg-kb-ask"><?php esc_html_e( 'Request assistance', '1001web-maintenance-launch-pages' ); ?></button>
	</div>
</div>
<?php
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
