# App mode and LiteSpeed Cache

App mode depends on the `municipio_app` cookie, the `app` query argument, and the configured WebView user-agent token. LiteSpeed Cache must make the right decision before serving a cached response; WordPress filters cannot change a cache hit.

The theme registers `municipio_app` using `litespeed_vary_cookies`. Regenerate the LiteSpeed Cache rewrite rules after enabling app mode, and confirm the generated `Cache-Vary` rule contains `municipio_app`. Purge existing cached pages after changing these rules or app-mode settings.

Configure the web server to bypass its cache for mode-changing URLs and for requests carrying the app's user-agent token. For the default token, these rules can be placed in the site's LiteSpeed rewrite configuration, before rules that terminate rewriting:

```apache
RewriteCond %{QUERY_STRING} (^|&)app=(0|1)(&|$) [NC,OR]
RewriteCond %{HTTP_USER_AGENT} MunicipioApp [NC]
RewriteRule .* - [E=Cache-Control:no-cache]
```

Replace `MunicipioApp` with a safely escaped expression matching the configured token, and update the rule if the token changes. This conservative rule bypasses caching for all requests carrying that token; cookie-based app requests without it can still be cached. Ensure LiteSpeed Guest Mode and any upstream cache do not serve a default cached page before these rules apply, and ensure the `app` query argument is not ignored by the cache.

After deployment, check cache hits and HTML for normal and app-cookie requests, first-time WebView requests, `?app=1`, and `?app=0`, in both visit orders. Until those checks pass, the theme retains its standard `Vary: Cookie, User-Agent` header for HTTP caches. That header does not replace the LiteSpeed lookup rules.
