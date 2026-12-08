# Reporting Security Issues

Do not publish working exploits, credentials, or user data in a public issue. If private vulnerability reporting is available in the repository's Security tab, use it. Otherwise, ask the owner for a private contact channel, stating publicly only that you would like to report a vulnerability. These instructions do not imply that private reporting has already been enabled.

A private report should include the version/commit, minimal reproduction steps using test data, required permissions, potential impact, and the PHP, WordPress, and extension versions. Remove secrets and personal data from logs. Do not test other people's websites without their permission.

Version 12.1.1 includes fixes for validation, escaping, font handling, and rendering limits. It does not guarantee the absence of vulnerabilities. The public image endpoint can still be overloaded by sufficient traffic; session locking in 12.3.0 serializes each image cache key, but is not a global rate limit or WAF. Managed database topologies must satisfy docs/RENDER-CONCURRENCY.md. See `docs/SECURITY-PERFORMANCE-AUDIT.md`.

No SLA or support period for older versions has been declared. Before deploying, check the repository for current fixes and test in your own environment.

See [privacy boundaries](docs/wiki/Privacy-and-Local-Fonts.md). The static sensitive-API guardrail prevents accidental introduction of tracking/network primitives but is not a complete security proof. Keep WordPress, PHP, GD, FreeType, Imagick and the database patched; native-library vulnerabilities are outside this source-only audit. Public advisory searches for this exact repository/slug on 2026-09-28 found no clearly matching advisory; similarly named countdown plugins are different products. Search coverage is not exhaustive and absence of an advisory is not evidence of absence of vulnerabilities.

The maintainer-authorized public `ecd_action=frame` view uses bounded GD glyphs, one existing-namespace transient per timer and background mode, and session-owned generation locks. It accepts canonical existing IDs and GET/HEAD only, returns no private name/font path, and permits cross-origin framing only for this standalone timer view. Its nonce CSP also enforces `sandbox allow-scripts` at the server, even when an embedder omits the HTML sandbox attribute; editor status messages contain only a boolean and parents check the sending Window identity. Apply the same page-cache exclusions and infrastructure rate/capacity policy to frame requests as image requests. No global rate limit or SQLite-lock support is implied.

Frame raster cache entries have a hard 256 KiB ceiling and honor a smaller configured host limit. Busy/unavailable locks use a lightweight system-font canvas without GD glyph generation; this avoids an uncached expensive fallback path. Frames share the image endpoint’s infrastructure rate/capacity requirements.

Recurring and date-list Live text timers can renew using `HEAD` on the existing public static image URL. `X-Email-Countdown-Schedule` returns only public schedule metadata for the active timer. The request generates no image, ignores cookies, uses the existing no-store response and falls under the same infrastructure policy. Planned-send preview images use the ordinary cache and lock, with a separate bounded slot and a cheap retry response when generation is already busy.

For standalone frames, the client can append `ecd_rollover` with the previous deadline to avoid navigating in a loop if an intermediary serves a stale document. The plugin does not read the parameter at the server or include it in the transient identity. Reduced-motion mode retains the existing paused snapshot policy.

The shipping cutoff mode accepts a same-origin `HEAD` lookup on the existing static route. It returns only the current public dispatch-window state and cutoff or next boundary, generates no image, and permits no email GIF or external frame for this mode. It neither changes WooCommerce nor generates new storage on public requests.

The same-origin `email_countdown_timer_custom_preset` admin AJAX action accepts POST requests only, checks `manage_options` and a dedicated nonce before writes, and stores up to 30 named designs in a non-autoloaded site option. A preset contains only normalized appearance and label values, not timer names, schedules, links to coupons or media, or absolute font paths. Preset writes use a session-owned lock. Applying or removing a preset does not modify existing timers.
