# Changelog

## 12.16.0

- Add the local Tickloom Signups banner to the editor sidebar.

- New timers hide the WordPress shortcode or block and both text fields after the final deadline. Existing timers keep their previous behavior. Change this in After Countdown. Recurring and shipping timers retain their own schedules.
- Edit the prefix and suffix with WordPress visual and code editors, including local Media Library images. Display rules have their own tab with matching examples. The editor no longer shows a Show all sections button.
- Align the custom preset name and save button.

- Preview unsaved timer designs at mobile, tablet and desktop widths. The editor can show the website timer or the email image and lets you simulate less than one day remaining or an expired timer.

## 12.15.0

- Add formatted website copy before and after the shortcode and block timer. Each optional text field accepts up to 4,096 bytes and keeps basic formatting and links.
- Add page rules with one ID, same-site URL, path, or regex per line and priority for exclusions. Each list accepts up to 8,192 bytes, including up to eight 240-byte regexes with bounded work. Invalid rules are reported without saving changes.
- Let the timed sale countdown on an opted-in simple WooCommerce product hide its visible deadline while retaining it for assistive technology.

## 12.14.0

- Let the standard WooCommerce single product template and Product Price block display a countdown from the opted-in simple product’s native sale dates. Clear product HTML once after opting in and keep `/wp-json/tickloom-countdown-timers/v1/sale/` (or its `rest_route` equivalent) uncached. Open pages recheck within about a minute and hide at the last confirmed deadline.

## 12.13.0

- Add an optional data layer for website timer views, linked clicks, and live completion.

## 12.12.0

- Save the editor’s current appearance and four labels as a named preset without saving the timer.
- Apply saved presets in the editor and Quick Create, without copying campaign names, deadlines, coupons or media. Removing a preset leaves existing timers unchanged.

## 12.10.1

- Organize editor settings into tabs. Link companion banners to the native WordPress installer or the companion editor.

## 12.10.0

- Add calendar-day recurrence (1–365 days) and up to 32 calendar dates. The existing static image `HEAD` response carries public schedule metadata for rollover in Live text.
- Add evergreen website timers and shared planned-send email timers (1–43,200 minutes). Evergreen saves a deadline only in the current browser. Changing the duration starts a new countdown for visitors. Planned-send previews use the shared bounded image cache.
- Link a WooCommerce coupon expiry to a fixed or planned-send deadline. Saved fixed timers keep their existing IDs and output.

## 12.9.10

- Explain accepted HEX color formats in the editor and cover validation and shorthand persistence in real WordPress.
- Verify the physical position of right-aligned Gutenberg countdowns across Chromium versions.

## 12.9.9

- Place a color picker next to each HEX field. Accept three- or six-digit HEX colors with an optional leading hash.

## 12.9.8

- Remove the unused label row from raster and iframe countdowns with all four labels empty. Center the numbers in live blocks.

## 12.9.7

- Keep the accessible deadline inside the iframe viewport to prevent a scrollbar in compact embeds.

## 12.9.6

- Update promo bar digits with reduced motion, without visual transitions.

## 12.9.5

- Add a transparent timer frame for Tickloom Notification & Promo Bars, preserving the saved font and text colors.

## 12.9.4

- Shorten the WordPress admin menu labels to Tickloom timers and Timers.

## 12.9.3

- Remove playback buttons from live website blocks, embedded timers and editor previews.
- Show a current snapshot in live text and iframe views when reduced motion is enabled.

## 12.9.2 (review candidate)

- Sanitize or strictly validate timer, admin, and block editor request fields at their entry points.
- Generate `tickloom_timer` shortcodes and `tickloom-timers` admin links. Keep the old shortcode as a compatibility alias and redirect existing admin bookmarks.

## 12.9.1 (prior review candidate)

- Use Tickloom Countdown Timers and `tickloom-countdown-timers` for the updated directory submission.
- Preserve saved timers, embeds and access to custom fonts from earlier installations. Write new font access rules only to the Tickloom uploads directory.

## 12.9.0 (prior review candidate)

- Rename the display name, package directory and translation domain to ActNow – Countdown Timers. Continue using the persisted block name, saved timer settings and public URLs.
- Store new fonts and rules under the ActNow uploads directory. Read legacy fonts and restrict opt-in cleanup to each original ownership directory.

- Restrict the explicit Apache font-rule installer to this site’s persistent uploads font directory. Preserve existing rules, legacy font reads and the no-overwrite font copy workflow.
- Refuse font rule installation, migration writes and font cleanup when the configured uploads path resolves into plugin code.

## 12.8.0 (review candidate)

- Add active canvas previews to the saved editor and Gutenberg, independent of Imagick/GIF playback and without per-second PHP requests. Rasterize saved local fonts into bounded PNG glyphs; do not expose font files or paths. Preserve the original GIF renderer and email output.
- Add the public read-only `ecd_action=frame` view and sandboxed iframe HTML/copy action for external websites. Keep fixed canvas limits, no-store/CSP/referrer headers, exact ID/method validation, a static no-JS fallback, pause/resume, sleep/bfcache/expiry handling and explicit failure signals.
- Reuse one transient slot and session render lock per timer for raster caching; honor the existing entry budget and opt-in uninstall. No cookies, tracking, remote font service or new settings schema.
- Move Gutenberg refresh/pause actions into the sidebar, remove static-preview canvas text and the save-status badge, and group dashboard title/icon to keep native alignment.

## 12.7.0 (review candidate)

- Use required unique Timer names in current creation/editing forms and server-generated opaque internal IDs, hidden from ordinary management fields. Preserve existing IDs, image URLs and private metadata; validate submitted names against active and archived timers. Older integrations that omit the new metadata retain their compatibility path. Unnamed legacy records keep distinguishable ID-based display fallbacks. Unnamed or colliding legacy names require a unique name on the next save in the current editor.
- Initialize fresh forms from the supported browser time zone with WordPress site-zone fallback. Preserve saved/duplicated time zones and explicit overrides. Add a native dashboard clock icon and Countdown preset wording.
- Start the saved preview automatically with motion enabled, refreshing while visible after 58 seconds; retain static reduced-motion/no-JavaScript views. Remove the manual animation button. Copied email HTML contains only the image, without an appended Ends paragraph.
- Bundle original static Barlow Condensed Black (900) for Black Friday with its pinned hash and unchanged existing family OFL notice. Other presets retain their reviewed faces. Use Dni / Godzin / Minut / Sekund for explicitly applied Polish labels; do not rewrite existing labels.
- Disambiguate colliding legacy names in the administrator block picker, retaining immutable ID values and the ordinary editor privacy boundary. Resume the visible saved preview after browser back/forward-cache restoration.
- Keep Custom CSS, per-timer uninstall settings and forced Outlook playback outside the requested scope. No release, submission or deployment is implied.

## 12.6.1 (review candidate)

- Honor explicit WebP refusal and PNG/WebP quality preferences for static images, including HEAD responses. Keep PNG fallback when WebP is unavailable or not explicitly accepted; email and animated website output remain GIF.
- Bundle unmodified IBM Plex Mono, Barlow Condensed and Crimson Text alongside Lato, with pinned hashes and original OFL notices. Appearance presets explicitly apply an available included font; existing campaigns retain their saved choice until edited and saved. If a preset font is unavailable, the editor preserves the selected font; Quick Create retains its bitmap fallback.
- Keep the four-unit canvas width when Hide days removes the days below 24 hours. The remaining digits stay the same size in proportionally sized embeds, including newly generated GIFs and static fallbacks. Pixel limits still apply to the full reserved canvas. Recopy Email HTML originally generated below 24 hours to use the corrected width; previously downloaded images cannot be replaced.
- Bump image and asset versions for the corrected layout. This candidate is not a published release.

## 12.6.0 (review candidate)

- Add English, Polish, German, Spanish and French label presets independent of the administrator locale. Quick Create supports explicit language selection without JavaScript; the full editor applies labels only on request and saves explicitly. Preserve custom/empty saved labels and existing bitmap/font validation.
- Add duplicate-to-new-draft, archive and restore actions. Copies preserve the source schedule/style with a new immutable ID; archiving hides administration shortcuts while keeping public images, URLs and Gutenberg selections working. Old edit forms retain archive metadata, and deletion still requires its separate confirmation.
- Add a native IANA time-zone selector to the editor, Quick Create and dashboard. Keep saved aliases and fixed offsets selected, use the site zone only for new campaigns, and confirm saved deadlines with their numeric offset and UTC equivalent. No deadline or renderer interpretation is migrated.
- Add optional private campaign names and opaque suggested IDs for new timers. Search administration by name or ID, preserve old forms and immutable saved IDs, and keep names out of public rendering, email HTML and the editor catalog.
- Add a native dynamic Gutenberg block for existing timers, with a static preview, manual refresh and alignment controls. Reuse the existing shortcode renderer and permission-checked campaign references.
- Integrate main's local Lato font and original OFL notices with the block distribution. Preserve existing campaign fonts, URLs, shortcode behavior and renderer defaults.
- Record the upstream PHP #23991 JIT diagnosis and keep the required native acceptance matrix intact. This candidate is not a published release.
- Use included Lato Regular for new campaigns only when FreeType can render it; preserve saved campaigns and renderer defaults.
- Offer four high-contrast color presets in the timer editor, applied only when explicitly chosen and never auto-saved.
- Add Quick Create with an ID, deadline, time zone and preset, using the existing protected save flow without JavaScript. Failed submissions retain their values in the full editor.
- Add an Easy Countdown dashboard widget for users with `manage_options`, sharing Quick Create and linking to existing campaigns. Use native dashboard styles without image generation or new assets.
- Add a Gutenberg first-campaign empty state and explicit shared campaign-list refresh. Recheck the concrete post/site-editor capability and a context-bound nonce; return at most 250 IDs through authenticated admin AJAX only.
- Separate Website (block/shortcode) and Email (HTML/image URL) embedding, with independent copy actions and visible manual-copy fields.

## 12.5.3

- Include one unmodified, locally available Lato Regular font under SIL OFL 1.1, with its original license and pinned source/hash notice. Bitmap and existing campaign choices are preserved.
- Package only the explicitly allowlisted font; reject a modified font/license and keep arbitrary user fonts out of distribution. No runtime font download or discovery.
- Keep unchanged bundled fonts out of user-font migration; custom font storage remains persistent.

## 12.5.2

- Honor attachment and parent-post password restrictions when selecting or resolving a public end image, including existing image-cache entries. Restricted media use the existing zero-countdown fallback regardless of viewer login or password cookies. This does not revoke copies already downloaded by clients or proxies.

- Integrate the presentation and delivery improvements from the 12.5.1 review candidate with the password-publication fix; previous test ZIPs are superseded.
- Finalize the WordPress.org readme with confirmed contributor ddoomm, screenshot captions, requirements and qualified troubleshooting. No new runtime dependencies or telemetry.

## 12.5.1 (review candidate; superseded by 12.5.2)

- Reserve shortcode layout using renderer-derived dimensions, explicit CSS aspect ratio and proportional containment; add asynchronous decode without new frontend assets or background requests.
- Size newly copied Email HTML proportionally (maximum default width 600 px), retaining escaped alt, visible absolute deadline and conservative inline image styles.
- Use WordPress's public HTML Tag Processor and request-local bounded geometry memoization. Renderer pixels, frame timing, public URLs, stored settings and uninstall behavior are unchanged.
- Document Cloudflare query-specific cache bypass, tested configurations with qualifications, email-client limits and dependency/update boundaries.
- Add native geometry, delayed-image CLS positive-control and isolated email rendering verification. Verification outcomes are recorded against the exact tested head; planned tests are not certified client coverage.


## 12.5.0

- Align the display name, text domain and package directory with the existing Easy Countdown / easy-countdown submission; preserve repository URLs, internal/storage identifiers and public timer interfaces.
- Add an optional local Media Library end image, including exact deadline/cache boundaries and transitions within 60-second GIFs. Re-encode bounded raster input without source metadata; never delete user media.
- Load the native media picker only on the editor, with attachment-ID entry available without JavaScript. Preserve old forms and unconfigured timers.
- Refuse duplicate initialization alongside the known active legacy package and document the explicit deactivation/install transition.

## 12.4.3

- Add an explicit, nonce/capability-protected local font access-rule installer. Do not overwrite existing files or symlinks; shared legacy rules on multisite require network-administrator permission. Apache must honor its rules; nginx requires host configuration. New required CI checks test both server types and ignored-rule negative cases.
- Deliver an already completed, still-fresh image after lock ownership loss without publishing it to shared cache. Clock rollback, a changed freshness interval or a crossed deadline selects a current static fallback instead.
- New timers inherit the WordPress site timezone, including offsets. Existing saved/legacy zones retain their interpretation. Obsolete form saves/deletes now return 409 with no data mutation; reload old editor tabs.
- Explain animation prerequisites, slow-render static responses, font HTTP protection and licensing, and shorten user-facing migration instructions. No Google Fonts importer, telemetry or alternative options-based lock is added.
- Keep the frozen renderer oracle and canonical ZIP build. Validate font-rule request routing/status values.

## 12.4.2

- One explicit, verified installation ZIP is now used by packaging, Plugin Check and real WordPress lifecycle/browser/HTTP tests. Negative build tests reject unsafe paths, source symlinks, missing or unlisted runtime files and inconsistent metadata.
- Suggested, translatable privacy wording is registered on admin_init for the WordPress Privacy Policy Guide. Published policies are never edited automatically; no tracking or remote service is added.
- Refresh user-facing readme and canonical instructions for persistent fonts, current static fallback, FlyingPress and safe upgrades. WordPress.org contributor identity remains to be confirmed.
- Renderer, saved campaign data, public URLs and generation locking are unchanged.


## 12.4.1

- Distinguish acquired, busy, unsupported and failed advisory-lock attempts. Preserve real ownership checks.
- Use a current single-frame image after a one-second busy/unavailable lock wait; never reuse stale animated output or populate the animation cache with fallback frames.
- Add administrator-only lock diagnostics and real HTTP tests for error, busy and expired-deadline fallback paths.

## 12.4.0

- Add persistent per-site local font lookup, explicit non-destructive copying and hash-scoped uninstall cleanup. Manual/replaced files remain. Legacy name precedence preserves existing rendering.
- Reuse the exact layout calculation for save-time geometry validation without allocating/encoding an image; reject unsupported bitmap labels only on save. Existing public image interpretation is retained.
- Surface unavailable GD and bitmap fallback in the admin panel; centralize versioned asset metadata.
- The first upgrade cannot rescue old plugin-local fonts already removed by WordPress. Copy/backup before replacement. No Google Fonts import.


## 12.3.1 — 2026-09-28

- Reconcile overlapping PRs #5 and #6 without removing session-owned render locks or HTTP tests.
- Keep PR #5's absent-versus-explicit-empty alternative text behavior and 1000-byte limit; do not duplicate fields or migrate saved data.
- Add the image-only FlyingPress cache filter, stricter source validation in the tab refresher, and independent binary validation of HTML-only alternative text.
- Retain both branches' non-conflicting tests; update duplicate alt assertions to the documented PR #5 semantics.
- Consolidate English optimizer/privacy/font instructions through stable documentation links. Google Fonts automatic import is deferred, not implemented.

## 12.3.0 — 2026-09-28

Added per-timer alternative text with safe HTML escaping, explicit empty values, legacy fallbacks and editor/email/shortcode coverage. Alt never changes rendered pixels. Added narrow lazy-load interoperability markers, no-referrer hints, an idempotent tab refresher, no-transform image headers and best-effort dynamic-route page-cache bypass.

Serialized cold image generation using a bounded MySQL/MariaDB session lock, followed by a shared-cache recheck and ownership verification. Contention/lock-service failure returns 503 with Retry-After rather than unbounded duplicate work. No persistent lock options or cron were added. Renderer geometry and 60-frame timing remain unchanged.

Added full HTTP concurrency tests, privacy-sensitive API guardrails and English optimizer/privacy/manual-font guidance. Commercial optimizer combinations, all hosting topologies and GDPR/security certification are not claimed. Automatic Google Fonts importing is not implemented.

## 12.2.0 — 2026-09-28

Implemented the approved lightweight admin design: a searchable list with 25 timers per page, a separate Create/Edit screen, native local-font controls, responsive sections and scoped CSS/JavaScript. Rendering code and public data contracts are unchanged; changing the version invalidates older image-cache signatures once.

Added explicit labels, field errors and error-summary focus; invalid values and intentionally empty labels survive validation. Duplicate IDs cannot overwrite a timer through the new creation form, and edited IDs are checked server-side. Saving and deletion retain capability, POST and nonce checks. Deletion has a distinct confirmation form, with an optional native dialog and Cancel-first focus.

The editor shows the saved static image, with animation only on demand. Copy tools supply image URLs, unchanged shortcodes and email HTML including an absolute deadline. Clipboard failure has a manual-selection fallback. Without JavaScript, field sections and manual formats remain expanded; saving still uses native server forms. No remote font downloader, background polling or automatic animated table previews were added.

Added real WordPress/Chromium browser checks, no-JS saves, constrained-width checks and a synthetic renderer/cache benchmark. These supplement, rather than replace, the existing PHP, image, uninstall, MySQL/Redis and Plugin Check gates. See the 12.2.0 verification record for measured results and limits; no full WCAG/WPCS certification or production-throughput claim is made.

## 12.1.3 — 2026-09-28

Added explicit, default-off data removal during WordPress uninstall. Saving the policy or deactivation never removes timers. Cleanup is ownership-scoped, handles legacy/orphaned database cache and per-site multisite consent, and preserves unrelated options, cron and caches. No cron hooks are created.

Added real WordPress 6.4/current-stable lifecycle tests with MySQL and Redis, single-site/multisite coverage and anonymous HTTP rendering checks. Plugin Check 2.1.0 with runtime checks is now part of the fail-closed `required-checks` gate. Its report is parsed because exit zero alone can conceal findings. Verification evidence and narrow code-local static-analysis annotations are documented.

Prepared English interface and validation strings for WordPress translation, escaped numeric output attributes and replaced short internal class/constant prefixes with `Email_Countdown_Timer_` / `EMAIL_COUNTDOWN_TIMER_`. Saved labels, option names, shortcode, URL parameters, timezone, geometry and GIF timing are unchanged. Old internal aliases exist only in the CLI test harness. Custom code calling undocumented internal classes needs review.

Updated numeric stable-tag metadata and `Tested up to: 7.1`, based on actual WordPress 7.1.2 runs. No GitHub Release, tag or WordPress.org submission is implied by this source version. UI redesign and a full WPCS/load-testing pass remain separate work.

## 12.1.2 — 2026-09-28

Translated the admin interface, buttons, help text, and validation messages into English. New timers and missing label values default to `Days`, `Hours`, `Minutes`, and `Seconds`. Existing saved labels, including custom or empty values, are not translated or migrated automatically.

The renderer, time-zone default, option name, shortcode, image URLs, safety limits, and 60-frame timing are unchanged. Added regression tests for English UI text, validation errors, new-timer creation, saved-label preservation, and English GIF frames; the frozen legacy renderer and historical image fixtures remain intact. Updated the current documentation without rewriting the historical 12.1.1 audit.

## 12.1.1 — 2026-09-28

The first structured repository version based on the supplied Easy Countdown v12.1 code.

### Security

Fixed the unescaped edit heading. Added validation of input types, dates, time zones, colors, and ranges; `wp_unslash()` before saving; safe URLs and redirects; font-path restrictions; and a pixel budget. Existing capability and nonce checks are preserved. The public endpoint rejects unknown IDs and invalid configurations, accepts only GET/HEAD, and does not raise PHP's execution time limit.

### Performance and reliability

Stable cache slots replace separate keys for each time bucket. The signature now includes the label color. Added font-metrics memoization, reused the already-rendered first frame, and replaced multiple listeners with one script. Without Imagick, the plugin returns a static GIF instead of an empty response. Resource cleanup and buffer handling have been improved.

### Compatibility and documentation

Preserved the Polish admin panel, data, shortcode, URLs, 60-frame sequence, and renderer geometry. New safe ranges and the rejection of invalid data are documented in the Wiki. Added regression tests, PHP 8.1–8.5 CI, a README, Wiki documentation, and an audit report. The package declares a minimum PHP version of 8.1 and WordPress 6.4 in its header. No automatic updater or confirmation of WordPress.org publication has been added.

The repository's existing GNU GPL v3 license file is preserved; the code declares `GPL-3.0-only`.
