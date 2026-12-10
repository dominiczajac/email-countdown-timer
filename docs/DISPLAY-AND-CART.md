# Website copy and targeting

- Add optional formatted copy before and after a saved timer in its WordPress shortcode and block. The layout centers each part vertically on desktop and stacks on narrow screens. Keep email images and external iframe URLs unchanged.
- Add optional page targeting to those website embeds. Paste one same-site URL, post ID, path or bounded path regex per line. Exclusions win. Existing timers and non-WordPress image clients keep their behavior.
- Let each WooCommerce simple product hide the default sale-deadline line without hiding its ticking timer.

This PR is independent of the review-prompt PR. Verify both render modes, real admin saves and the classic and block WooCommerce product layouts.

## Rule examples

Paste one entry per line in either field. An exclusion overrides an include and normally takes precedence over a selected display scope.

```text
https://shop.example.com/seasonal-offer/
/clearance
123
prefix /offers
regex ^/sale/[a-z-]+$
```

Full URLs are converted to paths on the current site. Queries and fragments are ignored, except for plain WordPress `?p=` and `?page_id=` permalinks. Regex rules are case-sensitive, use normalized decoded paths without trailing slashes, and support common grouping, alternatives, character classes and quantifiers. Each list accepts up to eight 240-byte regex patterns. The server bounds match work and does not execute PCRE directives or advanced constructs. An invalid rule blocks saving rather than changing the scope silently.

Exact and prefix exclusions also match case variants of the path. Email GIFs, external frames, and the block editor's timer-only preview remain independent. When you change copy or page rules, clear the cached WordPress pages that embed the timer. The WooCommerce sale-date line is configured on the product and is refreshed by the existing sale-state endpoint.
