# q2a-edge-cache

Lets Cloudflare (or another CDN) cache Question2Answer pages for logged-out visitors, which are
otherwise all fetched from the origin (`cf-cache-status: DYNAMIC`).

* A logged-out **GET** request that carries none of Q2A's cookies (`PHPSESSID`, `qa_session`,
  `qa_key`) is served without starting a PHP session or setting the `qa_key` form cookie, so
  the response sets no cookies.
* Form security codes on such pages are made without a key, and are accepted from a visitor who
  still has no key cookie (e.g. logging in from a cached page). Anyone with a key cookie, a
  session or a login, and every POST response, works exactly as before.
* Pages that look the same to every logged-out visitor (templates `home`, `qa`, `questions`,
  `question`, `unanswered`, `tags`, `tag`, `categories`, `category`, `blog`) get
  `Cache-Control: public, max-age=0, s-maxage=600`; everything else gets
  `Cache-Control: private, no-store`.

Cached pages do not increase question view counts (Q2A counts views while rendering).

## Switching on and off

* Active only when the file `ENABLED` exists in this folder (not in git): `touch ENABLED`.
* For testing on the live server without affecting visitors: send the secret from the file
  `TEST_TOKEN` (not in git) as the request header `X-Edge-Cache-Test`.
* Kill switch without touching files: set the Q2A option `q2a_edge_cache_off` to `1`.

In `.htaccess`:

* `mod_expires` is turned off for `index.php` so it does not append `max-age`/`Expires` to these
  headers.
* Cloudflare fills its cache with requests that have no `Accept-Encoding`, so `mod_deflate` sent
  those pages uncompressed (~5x the bytes). For GET requests with a `CF-Ray` header and no
  `Accept-Encoding`, the header is set to `gzip`; Cloudflare decompresses for visitors that need it.
  (`CF-Connecting-IP` cannot be used: `mod_remoteip` removes it.)

  ```
  <IfModule mod_headers.c>
  <If "-n req('CF-Ray') && -z req('Accept-Encoding') && %{REQUEST_METHOD} == 'GET'">
  RequestHeader set Accept-Encoding "gzip"
  </If>
  </IfModule>
  ```

Requests made with the test token also get an `X-Edge-Cache-Template` header showing the template
and why a page was or was not marked shareable.

## Cloudflare Cache Rule

Rules > Cache Rules > create rule:

* **When** (custom filter expression):
  `(http.host eq "gateoverflow.in" and http.request.method eq "GET" and not http.cookie contains "qa_session" and not http.cookie contains "PHPSESSID" and not http.cookie contains "qa_key")`
* **Then**: Eligible for cache; Edge TTL: *Use cache-control header if present, bypass cache if not*;
  Browser TTL: *Respect origin*.

Responses marked `private, no-store` (or without the header) are not cached.
