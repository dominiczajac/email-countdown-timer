=== Tickloom Countdown Timers ===
Contributors: ddoomm
Tags: countdown timer, email countdown, countdown gif, woocommerce countdown, evergreen
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 12.15.0
License: GPL-3.0-only
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Make offer deadlines clear on your website and in email with self-hosted countdown GIFs, evergreen timers, and WooCommerce coupon expiry.

== Description ==

Give shoppers a clear reason to act, and manage the deadline in one place. Create a timer in WordPress, drop it into a page or email, and serve it from your own site. No external timer account, vendor branding, or subscription.

**Free now and always.** All timer modes, WooCommerce integration, and custom end images are included. No paid tier, no per-view fee. Capacity depends on your hosting.

**Turn deadlines into useful next steps**

* **Run repeat offers without rebuilding the timer.** Choose a fixed deadline, a recurring schedule, or a list of dates.
* **Keep checkout in sync with your offer.** Link a WooCommerce coupon to a fixed or planned-send deadline so checkout stops accepting it when the offer ends.
* **Set clearer shipping expectations.** Show today's order cutoff with business days, holidays, exceptions, and a closed message.
* **Keep the deadline visible in email.** Show a self-hosted GIF and a custom image after expiry. Set a fixed deadline or a duration from a planned send.
* **Give each website visitor a fresh window.** An evergreen timer starts on first display and keeps its deadline when storage is available.
* **Publish without custom code.** Start on the dashboard or in the tabbed editor. Reuse your own named designs with custom labels. Embed a block, shortcode, or iframe. Built-in label presets include English, Polish, German, Spanish and French.

Type labels in any language your font supports.

**Fast by design, on your own hosting**

Live timers use about 4 KiB of gzipped JS and CSS with no per-second requests. Images reserve space to limit layout shifts. Core Web Vitals depend on your setup.

**Privacy by design**

Self-hosted timers and fonts. No open tracking, visitor profiling, tracking cookies or developer telemetry.

**Make the rest of the offer match**

Keep offers visible with [Tickloom Notification & Promo Bars](https://wordpress.org/plugins/tickloom-notification-promo-bars/). Show timely details with [Tickloom Popups](https://wordpress.org/plugins/tickloom-popups/). Both are optional.

[Source code and documentation](https://github.com/dominiczajac/email-countdown-timer)

== Installation ==

1. Install and activate Tickloom Countdown Timers from **Plugins > Add New**.
2. Open **Tickloom timers > Timers**. Use **Quick Create** for a fixed deadline or **Create Timer** for advanced schedules.
3. Save and open **Embed Codes** for website and email options.
4. Test before launch.

== Frequently Asked Questions ==

= Can I show when a WooCommerce sale ends? =

On a simple product, set the sale price and schedule in Product data → General, then select **Show Tickloom sale countdown**. The timer appears near the price while the scheduled sale is active. It reads WooCommerce’s dates and does not change prices or create a separate schedule. The automatic placement is for single product pages that use the standard WooCommerce template or Product Price block. It does not appear on product archives or for variations.

If you enable the setting for the first time, clear that product page’s HTML cache so visitors get the timer markup. Changes to the native sale dates are read from the live `/wp-json/tickloom-countdown-timers/v1/sale/` endpoint (including its equivalent `rest_route` URL) when the page loads and within about a minute while the countdown is visible. Exclude that endpoint from caching. The timer hides at the current known end without waiting for the cache to expire.

= How do I send timer events to GA4? =
Open **Data Settings**, enable the optional data layer, and clear affected page caches. The website pushes `tickloom_timer_view`, `tickloom_timer_click` (when a timer is linked) and `tickloom_timer_complete` (for live website timers) with `tickloom_plugin` and `tickloom_id`. In Google Tag Manager, create Custom Event triggers with these exact names, add Data Layer Variables for those two fields, then map them to GA4 event parameters. Configure analytics consent in GTM before firing GA4. Tickloom does not load Google Analytics or send events to Google itself. Email GIFs cannot run JavaScript, so they cannot push data layer events.

= How do I add a timer in Gutenberg, Elementor or another builder? =
Select a saved timer in the Tickloom block, or paste the shortcode into a builder widget that processes shortcodes. Use the generated iframe for other sites. Evergreen and shipping cutoff work only on the source WordPress site.

= How do I add the timer to Mailchimp, Klaviyo or another email platform? =
Paste Email HTML into an HTML block or add the public HTTPS Image URL. Shortcodes and iframes do not work in email. Test if your platform rewrites images.

= How do I check an email timer before sending through Sendy? =
Open **Embed Codes → Email → Check email timer before sending**. Run the anonymous image check, review the cache headers, then copy the linked Sendy HTML with a visible deadline. Send it to your own test list to check Gmail, Outlook and Apple Mail.

= Why is the GIF still, missing, or showing an older time in an inbox? =
Animation needs Imagick, an active deadline and an available render lock. A GIF contains up to 60 one-second frames. Clients may show a still frame, block, prefetch, cache, or pause images. GIFs cannot force an inbox to reload. Keep a visible deadline, test your email, and check **Data Settings > Rendering Diagnostics** if the image fails.

= Can each visitor or email recipient get their own deadline? =
Evergreen starts on first display in a website block or shortcode. Reloading keeps its deadline when storage is available. Clearing site data or changing browsers can restart it. Planned send time gives email one deadline for the whole campaign. It cannot detect delivery or opens.

= Can timers restart automatically? =
Use recurrence for repeating deadlines, or a date list for a specific sequence. Set the campaign time zone. Gmail or other clients may keep a previously loaded GIF rather than fetch the next one.

= What can shoppers see when a timer expires? =
For a supported image timer, pick a local JPEG, PNG, GIF or WebP (up to 4 MiB, 4 megapixels, 4096 px per side). Fresh requests can show it instead of the timer. Previously cached copies cannot change.

= Can the timer expire a WooCommerce coupon? =
In the timer editor's WooCommerce tab, enter an existing coupon's ID and choose a fixed or planned-send deadline. WooCommerce rejects the linked coupon after that deadline. Other coupon rules still apply.

= Can I show an order cutoff that accounts for weekends or holidays? =
Choose **Shipping cutoff (website)**. Default is 14:00 Monday–Friday in the timer's time zone. Set days, holidays, exceptions and closed text. Use a block or shortcode, not email or an iframe. It does not change checkout or calculate delivery dates. A blocked timing check shows neutral text.

= What if a cache, CDN or optimizer makes the timer stale? =
After edits, clear the affected HTML cache. If needed, bypass caching and image conversion only for `ecd_action=render` or `ecd_action=frame` on your host, preserving the query string. Exclude only affected assets from lazy loading or script delays. [Optimizer guidance](https://github.com/dominiczajac/email-countdown-timer/blob/main/docs/OPTIMIZATION-COMPATIBILITY.md)

= Can I style timers to fit my site and keep them accessible? =
Pick a preset or change fonts, colors, size and labels. Test the space your theme reserves on mobile. Describe the timer's purpose in alt text and show the actual deadline nearby. Alt text cannot change with each GIF frame.

= Can I use my own font? =
Add a licensed static TTF/OTF under `tickloom-countdown-timers/fonts/` in WordPress uploads. FreeType is required. Font files may be public on your host. See **Data Settings > Font File Access** for access rules.

= What are the hosting requirements? =
Use WordPress 6.4+, PHP 8.1+ and GD. FreeType enables fonts and Imagick enables GIF animation. Live website text works without Imagick. Test before large sends.

= Will I lose my timers if I deactivate or upgrade? =
Deactivation preserves data. When upgrading, back up data and fonts and follow **Data Settings**. Uninstall cleanup is opt-in. Media and manually added or replaced fonts are retained.

= Does Tickloom Countdown Timers support GDPR and ePrivacy compliance? =

Only website evergreen timers save a deadline in localStorage. They do not send it to the server. Mail proxies can fetch email GIFs for readers. The optional data layer can feed GA4 only through your tag manager; configure analytics consent there. Site owners must assess storage consent and explain relevant host, CDN and mail-proxy logs. No plugin alone ensures compliance.

== Screenshots ==

1. Create a countdown quickly from the WordPress dashboard.
2. Configure the timer in a tabbed editor.
3. Copy the website or email embed.
4. Select a saved timer in the block editor.
5. Set business days and exceptions for a shipping cutoff.
6. See a live countdown on a WordPress page.

== Changelog ==

= 12.15.0 =
* Add optional formatted text before and after the website countdown in the shortcode and block.
* Show or hide website embeds using one same-site URL, post or page ID, path or regular expression per line.
* Let simple WooCommerce products hide the visible sale-end date above the countdown.

= 12.14.0 =
* Put coupon expiry settings in a dedicated WooCommerce tab in the timer editor.
* Show an automatic countdown beside the price during scheduled WooCommerce sales for opted-in simple products.
* Check the email image and cache headers before sending, with copyable Sendy test HTML.
* Create paused companion drafts that share one fixed Countdown deadline.

= 12.13.0 =
* Add an optional website data layer for timer views, linked clicks and live completion. Document GTM and GA4 setup.
* Keep shipping cutoff visible through its deadline and avoid late completion events after hidden tabs resume.

= 12.12.1 =
* Clarify the dashboard description.

= 12.12.0 =
* Save and reuse named appearance and label presets in the editor and Quick Create.

= 12.11.2 =
* Show one dismissible review prompt across the WordPress admin.

= 12.11.1 =
* Show companion status and add a review reminder.

= 12.11.0 =
* Add a website-only shipping cutoff with weekdays, holidays, special hours and a configurable closed message.

= 12.10.1 =
* Add editor tabs and official companion installs from sidebar banners.

= 12.10.0 =
* Add evergreen, recurring, date-list and planned-send timers, plus WooCommerce coupon expiry.

[Earlier changes on GitHub](https://github.com/dominiczajac/email-countdown-timer/blob/main/CHANGELOG.md)

== Upgrade Notice ==

= 12.9.2 =
Back up data and fonts, then deactivate the old plugin without uninstalling it. Existing timers, embeds and blocks carry over. Update optimization exclusions for the new slug and clear affected caches.
