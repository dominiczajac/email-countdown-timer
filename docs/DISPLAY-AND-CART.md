# Website copy and targeting

- Add optional formatted copy before and after a saved timer in its WordPress shortcode and block. The layout centers each part vertically on desktop and stacks on narrow screens. Keep email images and external iframe URLs unchanged.
- Add optional page targeting to those website embeds. Paste one same-site URL, post ID, path or bounded path regex per line. Exclusions win. Existing timers and non-WordPress image clients keep their behavior.
- Let each WooCommerce simple product hide the default sale-deadline line without hiding its ticking timer.

This PR is independent of the review-prompt PR. Verify both render modes, real admin saves and the classic and block WooCommerce product layouts.
