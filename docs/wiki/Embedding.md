# Embedding on Websites and in Email

## WordPress

In **Embed Codes > Website**, choose the native Easy Countdown block in Gutenberg or copy **Website Shortcode** for other editors. Create campaigns with Quick Create in the plugin panel or the Easy Countdown dashboard widget; the widget also links to existing timers and is limited to users who already have `manage_options`. If you create a campaign in another tab while using Gutenberg, select **Refresh campaigns** to update the list without reloading your post.

```text
[tickloom_timer id="promotion"]
```

Published `[ecd_timer]` shortcodes keep working as a compatibility alias.

The shortcode creates a responsive `img` element and loads one shared script. When document visibility changes to `visible`, the images are fetched again with the `_t` parameter. There is no continuous server polling or new request for each frame.

For a continuously updating website block, select **Website display > Live text**
in its sidebar. This explicit choice uses theme typography with the saved colors,
labels and deadline. It shows a snapshot for reduced motion,
and makes no repeated image requests. Without JavaScript it shows a labeled
snapshot and the exact deadline. Image mode and the shortcode keep GIF behavior.
Clear page caches after campaign changes; browser clock accuracy matters.

Use **Website text and rules** in the timer editor to add optional formatted text before and after a timer. It sits beside the timer on wide screens and above or below it on mobile. To show or hide the embed on specific pages, enter one same-site URL, post or page ID, exact path, prefix path, or rule such as `regex ^/offers/[a-z-]+$` per line. Exclusions win. These settings apply to the WordPress shortcode and block. They do not change the GIF output, external iframe, or timer-only preview inside the block editor.

## Email HTML

In **Embed Codes > Email**, copy **Email HTML** into your mailing platform's HTML editor, or use **Image URL** as the image's `src`. Each field has its own copy button with selected-text fallback. The code fields are always available for manual copying without JavaScript. Example using a placeholder domain:

```html
<p>The promotion ends on December 31, 2027, at 23:59:59 in the Europe/Warsaw time zone.</p>
<img src="https://example.com/?ecd_action=render&amp;ecd=promotion&amp;mode=email"
     alt="Countdown to the end of the promotion"
     style="display:block;max-width:100%;height:auto;border:0;">
```

Your email editor must preserve the external URL. Importing the image into the editor's media library, attaching a file, or embedding it as an attachment may replace dynamic fetching with a previously generated copy. Do not paste a shortcode or JavaScript into an email.

## Image URL contract

| Parameter | Behavior |
|---|---|
| `ecd_action=render` | Activates the image endpoint |
| `ecd=ID` | Selects an existing configuration |
| `mode=email` or `mode=anim` | GIF: 60 frames with Imagick, a static GIF without Imagick |
| `mode=end` | Static configured end image only, including before the deadline; missing/private media returns 404. Separate cache slots; used by live website blocks |
| Any other or missing `mode` | PNG; WebP when GD supports it and the `Accept` header contains `image/webp` |
| `_t` | Browser refresh parameter; it does not create a separate plugin-side cache entry |

GET and HEAD are supported. HEAD does not generate an image and does not fully test codec functionality. The ID and configuration are not secrets: the endpoint is intended for public embedding. Do not put email addresses or recipient tokens in the URL.

A GIF is a finite 60-second sequence. Replaying it in an application does not automatically fetch a new value from the server. The shared cache uses 15-second buckets, so the first frame may come from an earlier request in the same bucket.

### Check a timer before sending through Sendy

Open **Embed Codes → Email → Check email timer before sending**. Run the anonymous image check and review its cache headers. Copy the Sendy HTML with a linked image and visible deadline into a test campaign. Send to a list you control and check Gmail, Outlook and Apple Mail.

When wp-admin and the public Site Address use different origins, the image host must allow the editor origin through CORS. Expose `Age`, `CF-Cache-Status` or `X-Cache`, and `X-Email-Countdown-Mode` if you want the probe to show those headers. Use the final HTTPS URL because the email probe rejects redirects.

<a id="ograniczenia-klientow-pocztowych"></a>
<a id="email-client-limitations"></a>
## Email client limitations

Identical behavior across all clients or a fresh countdown on every opening cannot be guaranteed. Apple describes Mail Privacy Protection fetching remote content automatically in the background, regardless of recipient engagement. Google documents serving Gmail images through a secure proxy. Image blocking, prefetching, and animation handling remain outside the plugin's control.

Do not treat the timer as evidence of when a message was opened or as a mechanism for enforcing the offer deadline. Include a text deadline, make the first frame readable, and test the applications used by your recipients.

Sources: [Apple — Mail Privacy Protection](https://www.apple.com/legal/privacy/data/en/mail-privacy-protection/), [Google — image URL proxy](https://knowledge.workspace.google.com/admin/gmail/advanced/set-up-an-image-url-proxy-allowlist).
