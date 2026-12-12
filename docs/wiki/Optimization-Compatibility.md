# FlyingPress, WP Rocket and other optimizers

Applies to Easy Countdown 12.6.1; legacy asset-path alternatives are noted below. Vendor guidance was checked against official documentation on 2026-09-28. This is an interoperability design and troubleshooting guide, **not a claim that every current release/configuration of either commercial plugin was integration-tested**. Our CI does not install their proprietary binaries. Named free-plugin tests and their settings are recorded in [isolated cache profiles](../ISOLATED-CACHE-PROFILES.md) and [WP Super Cache multisite](../MULTISITE-SUPER-CACHE.md).

## Static previews and animated output

Email and default website image output remain GIF, independent of Accept preferences. Static previews use PNG unless WebP is explicitly accepted, available on the server and at least as preferred as PNG. Specific media ranges override wildcard weights; `image/webp;q=0` refuses WebP, and a stronger PNG preference selects PNG. Invalid or contradictory duplicate WebP weights conservatively refuse or lower that preference. Wildcard-only requests retain PNG. GET and HEAD select the same MIME; responses retain `Vary: Accept`, per-format cache slots and `no-store, no-transform`. AVIF and automatic image conversion are not enabled. Website live text remains an optional alternative.

## Exclude narrowly, only where needed

| Symptom / setting | Exact asset or identifying keyword | Action |
|---|---|---|
| A website timer does not refresh when returning to its tab | `easy-countdown/assets/countdown.js` | Exclude this file from Delay JavaScript / load-after-interaction. If the issue is caused by minification or combination, exclude it there separately. Ordinary `defer` is supported. The WordPress handle is `ecd-refresh`; the usual script element ID is `ecd-refresh-js`. |
| An opt-in live-text website block does not start until interaction | `easy-countdown/assets/live-countdown.js` | Exclude this file from Delay JavaScript if that feature prevents startup. Keep the script enabled for live blocks and verify ticking after purging optimized assets. Image-only embeds do not use it. |
| Image is blank or replaced by a lazy-load placeholder | `email-countdown-timer-image` | Add this keyword to the image lazy-load exclusion field (without a leading dot). It is a class on the `img` itself. For custom, manually written markup, add the class or match `ecd_action=render` in the image URL. |
| A timer GIF becomes static or shows an old countdown | Requests with query parameter `ecd_action=render` | Bypass HTML/page/edge caching and image conversion/proxy/CDN transformation for this dynamic image request. Do not add these parameters to a 'cache query strings' allowlist or an 'ignored parameters' list. |
| A nonstandard optimizer modifies authenticated wp-admin | `easy-countdown/assets/admin.css`, `easy-countdown/assets/admin.js` and `easy-countdown/assets/end-image.js` | Exclude only those admin assets from the offending feature. In ordinary operation these assets are not loaded on the front end and need no public-page CSS exclusion. |

Use the actual asset URL when WordPress content directories are customized. Do not exclude all of `/wp-content/`, all JavaScript, all images, or the entire website merely for this plugin. Keep CSS/JS minification enabled unless testing identifies a specific breakage. Image-only output adds no front-end stylesheet; opt-in live text conditionally loads `easy-countdown/assets/live-countdown.css` and its live script.

## WP Rocket

Under File Optimization, add `easy-countdown/assets/countdown.js` to Delay JavaScript execution's **Excluded JavaScript Files** only if necessary. A minification/defer exclusion is a separate setting. The image exists in server-rendered HTML and does not need JavaScript to appear or play its initial GIF; this script refreshes it only on tab visibility changes.

Under Media, use `email-countdown-timer-image` in **Excluded images or iframes** when diagnosing lazy-load problems. Generated markup includes `loading="eager"` and `data-no-lazy="1"` as interoperability hints. Other optimizers or themes may still rewrite that markup.

WP Rocket normally bypasses pages with query strings unless configured otherwise. Leave `ecd_action`, `ecd`, and `mode` out of query-string caching and cache-ignore rules. The render request must not resolve to cached homepage HTML. Never exclude just `/` as a workaround: that would unnecessarily disable homepage caching.

## FlyingPress

Use the same unique script keyword in **Delay All JavaScript** exclusions if load-after-interaction disrupts tab refresh. The vendor supports partial, case-insensitive matching and does not support wildcard expressions in that field.

Use `email-countdown-timer-image` in media lazy-load exclusions. FlyingPress checks attributes on the complete media tag. Its documented default bypasses unknown query parameters; do not override this for `ecd_action=render` through Separate Cache for Query Parameters or Ignored Query Parameters.

For confirmed minifier breakage only, the documented `flying_press_exclude_from_minify:js` filter can append our precise path to the existing exclusions; preserve other exclusions rather than replace the entire array:

```php
add_filter( 'flying_press_exclude_from_minify:js', static function ( $keywords ) {
    $keywords[] = 'easy-countdown/assets/countdown.js';
    return $keywords;
} );
```

A host/CDN rule should match the parsed query parameter `ecd_action` with value `render`, independently of parameter order. Do not blindly paste that condition into a product's path-only field. Consult that layer's query-matching syntax. Exclude the same dynamic request from image conversion/copying: an optimization that preserves only the first GIF frame destroys the countdown.

## What the plugin does, and cannot do

Image responses use an image MIME type, `nosniff`, `Cache-Control: no-cache, no-store, must-revalidate, no-transform` and a best-effort `DONOTCACHEPAGE` flag for the render request. This does not disable caching of ordinary pages containing a shortcode. A plugin cannot retroactively override an `advanced-cache.php` drop-in, web server or CDN that has already served a cached response before normal plugins execute.

The refresh script works when deferred/loaded after DOM readiness, tolerates malformed individual image URLs, and registers only one listener even if an optimizer executes it twice. No background polling or persistent browser storage is used. These behaviors have dedicated simulations; they are not substitutes for testing a particular optimizer version.

The plugin's own short-lived image transient is different from page caching: it is shared among requests for the same timer/format within a 15-second bucket. Do not globally disable WordPress transients or flush Redis to fix a markup problem.

## Verify on staging

Purge affected page/optimized-asset/CDN caches after changing settings. Test logged out, on both mobile and desktop, with each relevant optimizer feature enabled individually. In browser Network, the image must return 200 and `image/gif` for `mode=email`/`mode=anim`, not `text/html`. Inspect animation, not just MIME. After a later time bucket, request the same timer again; it must not receive an indefinitely stale CDN copy. Return to a hidden tab and verify one refresh, not duplicate requests. Test with JavaScript disabled: the initial image should still load.

After changing a timer's alt, purge the **HTML page** cache of pages containing its shortcode, since alt belongs to HTML, not image pixels. Previously copied email HTML must be copied again; an already-sent email's alt cannot be changed by updating its image URL. No page-cache or browser setting can force all email proxies to refetch immediately.

## After changing a website timer

Save the campaign, purge the HTML cache of the pages that embed it, and reload
those pages while logged out. Apply the purge to any additional hosting/CDN HTML
cache as well. A page-cache exclusion for dynamic images does not refresh an
already cached page containing them.

The two website modes need different checks:

- **Image:** a fresh image request uses the saved campaign, while cached page
  HTML can retain the old alt text and reserved width/aspect ratio. Verify both
  the displayed image and its surrounding layout after a schedule/style edit.
- **Live text:** deadline, colors and labels are part of the page HTML. The
  browser ticks locally from that deadline; it does not poll WordPress for saved
  changes. A timer can keep ticking correctly toward an old deadline until the
  page is purged and reloaded. Compare the visible deadline with the editor.

Keep the existing public timer URL; adding arbitrary cache-busting parameters
or flushing all WordPress transients is not needed to update saved settings.
Clearing a server cache does not update an already open tab or replace a GIF
that an email client has already downloaded. Automatic page-cache invalidation
depends on the cache integration and must be tested for the exact configuration.

## Vendor references

- Cloudflare cache rule settings: https://developers.cloudflare.com/cache/how-to/cache-rules/settings/
- Cloudflare cache response codes: https://developers.cloudflare.com/cache/concepts/cache-responses/

- WP Rocket lazy-load exclusions: https://docs.wp-rocket.me/article/15-disabling-lazy-load-on-specific-images
- WP Rocket JavaScript delay: https://docs.wp-rocket.me/article/1349-delay-javascript-execution
- WP Rocket default cache bypass: https://docs.wp-rocket.me/article/99-pages-not-cached-or-optimizations-not-working
- FlyingPress JavaScript delay: https://docs.flyingpress.com/en/articles/11406701-delay-all-javascript
- FlyingPress media exclusions: https://docs.flyingpress.com/en/articles/11406804-lazy-load-images-videos-and-iframes
- FlyingPress query caching: https://docs.flyingpress.com/en/articles/11406502-separate-cache-for-query-parameters
- FlyingPress ignored parameters: https://docs.flyingpress.com/en/articles/11406543-ignored-query-parameters
- FlyingPress minifier exclusions: https://docs.flyingpress.com/en/articles/11405981-exclude-files-from-javascript-minification

## FlyingPress without a CDN

Since 12.3.1, the plugin sets the `flying_press_is_cacheable` filter to false only for `ecd_action=render`; the early `DONOTCACHEPAGE` flag and `no-store, no-transform` response remain. Pages containing the shortcode remain cacheable. Without a CDN there are no CDN settings to change, but a hosting/page-cache layer can still run before this plugin. Clear the affected page HTML cache after changing alt text. Apply the narrow script or LazyLoad exclusions above only if an actual display/refresh issue occurs.

No commercial FlyingPress binary or production site configuration was tested by this reconciliation; this is not a compatibility certificate for an unspecified vendor version.

After the 12.5.0 directory alignment, use `easy-countdown/assets/countdown.js` for newly installed packages. Older GitHub copies can still use `email-countdown-timer/assets/countdown.js`. The `email-countdown-timer-image` HTML class and render query parameters intentionally remain unchanged. The native media selector and `assets/end-image.js` are admin-editor-only, not public page assets.
