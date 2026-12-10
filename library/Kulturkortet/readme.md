# Kulturkortet

Kulturkortet contains two block-based features:

- `kulturkortet/qr-code-viewer` – shows the logged-in user's ticket QR code.
- `kulturkortet/profile-editor` – lets the logged-in user update profile data.

Both features use MunicipioAuth (Visma + secure cookie/JWT flow) and Vitec.

## Required configuration

### Authentication
[MunicipioAuth](./MunicipioAuth/readme.md)

### Vitec

Configure Vitec with either constants or the Vitec options page.

#### Option A: constants (recommended for production)

```php
define('VITEC_API_BASEURL', 'https://...');
define('VITEC_API_KEY', '...');
```

#### Option B: wp-admin options page

- Go to `Settings → Vitec`.
- Fill in:
	- `API URL`
	- `API Key`

### Wallets

The QR Code Viewer can show Apple Wallet and Google Wallet buttons. A button is only shown when its integration is enabled on the options page and all of its settings are available. Otherwise the button is hidden.

Settings shared by the site's wallet accounts are defined as constants in `wp-config.php`:

```php
define('MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY', '/absolute/path/outside/web/root');
define('MUNICIPIO_WALLET_APPLE_WWDR_CERTIFICATE', 'AppleWWDRCAG4.pem');
define('MUNICIPIO_WALLET_APPLE_CERTIFICATE_PASSWORD', '');
```

`MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY` is the parent directory for every path entered for Apple Wallet and Google Wallet, so all paths are relative to it: `MUNICIPIO_WALLET_APPLE_WWDR_CERTIFICATE`, the Google service account key file, the template folders and the card certificates set on the options page. `MUNICIPIO_WALLET_APPLE_CERTIFICATE_PASSWORD` is the password of the Apple signing certificate. It is kept in `wp-config.php` and not in the database, so it is not shown on the options page.

The Apple Pass Type ID and Team ID are fixed in the pass template, since they are part of the pass itself. The Google Wallet card layout is fixed in a generic object template. Both templates are not part of the source code. Each is a folder, and its path is set on the options page, relative to `MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY`. The Apple folder holds `pass.json` and the images. The Google folder holds `generic-object.json`. Set the Team ID in the Apple `pass.json` before using Apple Wallet.

Settings specific to a card are entered on `Settings → Kulturkortet Wallet`:

- Apple Wallet: enable flag, the folder containing the pass templates, and the path of the card's `.p12` signing certificate (relative to `MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY`). The certificate password is set in `MUNICIPIO_WALLET_APPLE_CERTIFICATE_PASSWORD`, and it is empty when the `.p12` file has no password.
- Google Wallet: enable flag, the issuer ID, the path of the service account JSON key file (relative to `MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY`), the folder containing the object templates, and the class suffix. The service account email and private key are read from the key file. The Google Wallet class must already exist and be accessible to the service account.
- Keep `MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY` and the files and folders inside it outside the public web root. The private key file should be readable only by the web server user (for example `chmod 600`). Apple pass links are single-use and expire after five minutes.
- The Apple Wallet button points back to the ticket page and asks for the pass when clicked. The page view stores no pass data. The click creates a single-use link for the logged-in user's active ticket, valid for five minutes, and sends the browser on to the download. Expired or used links return to the ticket page with a notice in the site's language, translated with `__()`, even if the user needs to sign in again. If no pass can be created, for example because the login cookie has expired, the browser returns to the ticket page with a separate notice that the card could not be created. The notice clears on reload or when retrying, and is not carried through sign-out or sign-in.
- The integrations cannot produce real passes or links until valid Apple/Google credentials and a Google Wallet class are supplied.

---

## Visma configuration

Visma auth is configured via constants (see MunicipioAuth readme):

```php
define('VISMA_AUTH_CUSTOMERKEY', '...');
define('VISMA_AUTH_SERVICEKEY', '...');
define('VISMA_AUTH_BASEURL', 'https://...');
```

There is also a `Settings → Visma` options page registered, but constants are the canonical setup in this module.

---

## Secure auth configuration (required)

```php
define('SECURE_MUNICIPIO_AUTH_COOKIE_NAME', 'secure_municipio_auth');
define('SECURE_MUNICIPIO_AUTH_JWT_KEY', 'a-string-secret-at-least-256-bits-long');
define('SECURE_MUNICIPIO_AUTH_EXPIRES_SECONDS_OPT', 60 * 60 * 24);
```

---

## Block usage

### QR Code Viewer

Block name: `kulturkortet/qr-code-viewer`

Attributes:

- `profileLink` (string): optional URL to profile editor page.

### Profile Editor

Block name: `kulturkortet/profile-editor`

Attributes:

- `ticketLink` (string): optional URL back to the ticket/QR page.

---

## Runtime behavior

- Query vars used in auth flow: `ts_session_id`, `action`.
- Page cache: the login link points to the page itself with `?action=login`, and the Visma session is created only when someone clicks it. The view for a visitor who is not logged in is therefore the same for everyone and may be cached. Views for a logged-in visitor, a returning login (`ts_session_id`) and the `action` links are not cached (`litespeed_control_set_nocache`). Logged-in visitors get their own LiteSpeed Cache group through the `litespeed_vary` filter (`kulturkortet`), so they never get the cached view for visitors who are not logged in. The blocks and the page cache share one `CookieStrategy`, so a login or logout in the same request sets the right group. The login and logout links have `rel="nofollow"`.
- Profile editor sends no-cache headers in render callback.

---

## Debugging

Optional debug toggle:

```php
define('KULTURKORTET_DEBUG', true);
```

When enabled, related views may expose raw upstream payloads intended for debugging.

---

## Testing

Run Kulturkortet-focused tests from theme root:

```bash
./vendor/bin/phpunit library/Kulturkortet
```

Notes:

- Some JWT tests are dependency-aware and may be skipped if `firebase/php-jwt` is not available in the environment.
- PHPUnit coverage warning is expected unless Xdebug coverage mode is enabled.

