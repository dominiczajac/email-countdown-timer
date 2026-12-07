=== Tickloom Countdown Timers ===
Contributors: ddoomm
Tags: countdown, email, timer, gif, countdown timer
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 12.11.2
License: GPL-3.0-only
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Self-host animated email countdown GIFs and expiry images in WordPress, with live timers for websites.

== Description ==

Host animated email countdown GIFs and expiry images on your WordPress site, or use a live block or iframe on the web. No external account needed.

**Features**

* Block editor previews and external website iframes.
* Named timers and time zones.
* Recurring deadlines, deadline lists, website evergreen and planned email send times.
* Optional WooCommerce coupon expiry for fixed and planned-send timers.
* 60 one-second GIF frames when animation requirements are met.
* Custom colors, labels, sizes, five local font faces and local TTF/OTF files.
* Optional, proportionally fitted image after expiry.
* Alt text and reserved image space.
* Occasion presets and dashboard Quick Create.
* English, Polish, German, Spanish and French label presets.
* Optional uninstall cleanup.

**Requirements and limitations**

Requires WordPress 6.4+, PHP 8.1+ and GD. FreeType enables fonts and Imagick animates GIFs. Iframes tick without Imagick and use system fonts when raster locks are unavailable. Email GIFs retain a static fallback.

Use a public HTTPS image URL. Email clients may block, prefetch, cache or pause images. GIFs cannot refresh themselves. Keep a visible deadline and test your campaign.

**Privacy**

Tickloom adds no visitor analytics, individual open counters, tracking cookies, fingerprinting or developer telemetry. Settings, media IDs, uninstall preference, font-copy ownership and temporary image/glyph caches stay local. It does not send email or contact Google Fonts.

Evergreen saves its deadline in the visitor’s browser without sending it to the server.

Hosting and email providers keep their own logs. Keep personal data out of public URLs and check the Privacy Policy Guide.

[Source code and documentation](https://github.com/dominiczajac/email-countdown-timer)

== Installation ==

1. Upload and activate the Tickloom ZIP under Plugins > Add New.
2. Use Quick Create in Tickloom or the dashboard for the name, deadline, time zone, preset and labels. Create Timer opens all settings.
3. Adjust the appearance and alternative text. Optionally select a local image in After Countdown.
4. Embed Codes provides the WordPress block/shortcode, external website iframe and Email HTML/Image URL.
5. Check the public image while logged out and send a test using your actual mailing platform.

Upgrading? Back up data and fonts. Keep the old copy deactivated until fonts are copied under Data Settings. Both share data. Do not uninstall with cleanup enabled.

== Frequently Asked Questions ==

= How do I use the block editor? =
Select a saved timer in the block. The default is Image. Live text ticks locally and shows a snapshot with reduced motion or no JavaScript. Clear page caches after campaign changes.

= Does the timer start separately for each recipient? =
Evergreen uses browser storage in blocks and shortcodes. If storage is blocked, the timer cannot start. For email, set the planned send time and a duration shared by all recipients. The GIF cannot read actual delivery times.

= How does the image after expiry work? =
Use a local JPEG, PNG, GIF or WebP up to 4 MiB, 4 million pixels and 4096px per side. SVG, remote, symlink and private media are rejected. Missing images show zeros. End-image URLs are public before expiry. Downloaded images do not refresh.

= Why is the GIF not animated? =
Animation needs Imagick, an unexpired timer and an available lock. Requests wait up to one second; a slow render can return a current static frame without replacing the animation cache. Check Data Settings > Rendering Diagnostics and host capacity. Client playback rules apply.

= What should I enter in Alternative Text? =
Describe countdown and expiry: alt stays fixed during GIF playback. Use empty alt only with equivalent nearby text. Recopy Email HTML and purge website HTML caches after edits; changing image bytes cannot rewrite sent HTML.

= Will the timer move my page layout? =
Shortcodes reserve measured, proportional image space; themes can override it. After font/geometry changes, purge page HTML and recopy manual/email embeds. This does not guarantee whole-page Core Web Vitals.

= Where do I install fonts? =
Lato, IBM Plex Mono, Barlow Condensed (Regular/Black) and Crimson Text are local OFL 1.1 fonts with original notices in fonts/. Appearance presets apply colors/font explicitly; labels and deadlines stay yours. Without FreeType, bitmap is used. Keep custom TTF/OTF under tickloom-countdown-timers/fonts/ in WordPress uploads. Tickloom still reads older local fonts.

Font files may be publicly downloadable. Data Settings > Font File Access can add Apache deny rules without overwriting files; nginx needs host rules. Verify blocked font GET/HEAD requests and working timers. [Access rules and limits](https://github.com/dominiczajac/email-countdown-timer/blob/main/docs/FONT-HTTP-ACCESS.md).

= Troubleshooting: which optimization assets should I exclude? =
When necessary, exclude tickloom-countdown-timers/assets/countdown.js from delayed JavaScript and email-countdown-timer-image from lazy loading. Bypass page/edge caching and image conversion for ecd_action=render. Keep ordinary page optimization enabled. [Optimizer guidance](https://github.com/dominiczajac/email-countdown-timer/blob/main/docs/OPTIMIZATION-COMPATIBILITY.md).

= Troubleshooting: the image is missing or stale behind Cloudflare =
Bypass cache and image conversion only for your hostname and requests with `ecd_action=render` or `ecd_action=frame`. Keep the timer parameters and the rest of the site cached. Purge old timer responses and confirm new requests return the expected image and `no-store`.

= Which other plugins and email applications were tested? =
See [compatibility reports](https://github.com/dominiczajac/email-countdown-timer/issues/20), including failures and local Thunderbird playback, blocking and expiry checks. Paid optimizers, Cloudflare and real mailing platforms still need site-specific tests.

= What happens when I deactivate or uninstall? =
Deactivation retains data. Opt-in, per-site uninstall cleanup removes owned options/cache and unchanged files created by the font-copy tool. Font copies owned by a still-installed previous version are kept. Media, manual/replaced fonts and font-access rules are kept. No cron is scheduled.

= Can I show a shipping cutoff? =

Choose Shipping cutoff (website). Default: 14:00 Monday–Friday in the timer’s time zone. Set holidays, special hours and a closed message. Use a block or shortcode, not email or an external iframe. WooCommerce and delivery dates are unchanged. If the timing check is blocked, the timer shows neutral text.

== Screenshots ==

1. Use Quick Create on the WordPress dashboard.
2. Set the deadline, time zone, font and appearance.
3. Copy Website or Email embeds.
4. Select a timer in the block and opt into live text.
5. Run local diagnostics and copy a redacted report.
6. Read suggested wording in the WordPress Privacy Policy Guide.

== Changelog ==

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

= 12.9.10 =
* Clarify the accepted HEX color formats.

= 12.9.9 =
* Pair color pickers with editable HEX values.

= 12.9.8 =
* Vertically center timers with empty labels.

= 12.9.7 =
* Fix overflow in compact iframe embeds.

= 12.9.6 =
* Keep promo bar digits updating with reduced motion.

= 12.9.5 =
* Support transparent timer embeds in Tickloom Notification & Promo Bars.

= 12.9.4 =
* Shorten the WordPress admin menu labels to Tickloom timers and Timers.

= 12.9.3 =
* Remove playback buttons from live blocks, embedded timers and editor previews.

= 12.9.2 =
* Validate HTTP request fields at entry and use Tickloom-prefixed names for new shortcodes and timer administration links.
* Keep the legacy shortcode and existing timer, image, and block references compatible.

= 12.8.0 =
* Add locally ticking raster previews and a sandboxed external website iframe.
* Preserve saved fonts without font downloads or per-second server requests.
* Keep editor controls in the sidebar; align the dashboard title and remove the save badge.

= 12.7.0 =
* Simplify creation with required unique timer names and internal IDs.
* Initialize new time zones locally; animate saved previews automatically.
* Add Barlow Condensed Black for Black Friday; simplify email HTML.
* Use Polish labels Dni, Godzin, Minut, Sekund.

= 12.6.1 =

* Respect static PNG/WebP preferences and WebP refusal; retain animated GIF.
* Bundle three more local fonts; appearance presets apply colors and typography.
* Keep canvas width when days hide below 24h, preventing enlarged email digits.

= 12.6.0 =
* Add campaign management, local diagnostics, language presets and website live text.

= 12.5.3 =
* Bundle Lato Regular under SIL OFL 1.1 with verified font/license notices.

= 12.5.2 =
* Integrate reserved dimensions and the end-image password fix; preserve existing URLs and campaigns.
* Update contributor, screenshots and Cloudflare guidance.

== Upgrade Notice ==

= 12.9.2 =
Back up data and fonts, then deactivate the old plugin without uninstalling it. Existing timers, embeds and blocks carry over. Update optimization exclusions for the new slug and clear affected caches.
