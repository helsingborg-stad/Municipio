# App mode and LiteSpeed Cache

App mode is selected by the `app=1` query parameter. Configure the PWA manifest and native WebView to open an app URL containing this parameter. An app URL also works in a regular browser.

LiteSpeed and any upstream cache must include the `app` query parameter in the cache key and must not drop or ignore it. No app-specific cookie, user-agent vary, or rewrite bypass rule is required for URL-based selection. Remove any such rules previously added for app mode and purge cached pages after deployment. Verify both visit orders and cache hits for the same URL with and without `app=1`.
