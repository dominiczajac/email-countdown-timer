# Optimization and caching

## Cloudflare

Scope a Cache Rule to the public timer hostname and query action. Replace `example.com` with that hostname.

```text
(http.host eq "example.com" and (any(http.request.uri.args["ecd_action"][*] eq "render") or any(http.request.uri.args["ecd_action"][*] eq "frame")))
```

Set cache eligibility to **Bypass cache** and place the exception after conflicting forced-cache rules. Preserve the `ecd` and `mode` query parameters and keep caching ordinary pages. Purge old timer responses, then verify the URL returns its image or frame, `no-store` and a dynamic or bypassed cache status. Check that the existing `HEAD` request preserves the schedule header for recurring Live text. Live Cloudflare settings are deployment-specific and are not covered by the local tests.

The canonical guide covers FlyingPress, WP Rocket and dynamic image cache exclusions.

See the [canonical guide](Optimization-Compatibility.md) for current instructions and limitations.
