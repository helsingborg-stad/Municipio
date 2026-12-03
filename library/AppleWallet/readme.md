# Apple Wallet

Builds signed Apple Wallet passes (`.pkpass`) from a pass template and a set of placeholder values, and hands out short-lived, single-use links to them.

## Classes

- `ApplePassGenerator` – entry point. Fills the template, packages it and returns the signed `.pkpass` bytes.
- `ApplePassTemplateLoader` – reads `pass.json` and the PNG images from a template directory.
- `ApplePassDataFactory` – replaces placeholders in every string value of `pass.json`. Keys are left untouched.
- `ApplePassArchiveBuilder` – writes `manifest.json` (SHA-1 of every file), signs it, and zips `pass.json`, the images, `manifest.json` and the signature into a `.pkpass`. Only the manifest is written to disk, because the signer reads it from a file.
- `ApplePassSigner` – signs `manifest.json` with the card's `.p12` certificate and the WWDR certificate as a detached PKCS#7 signature.
- `ApplePassDataStore` – stores pass data as a transient behind a one-time token and consumes it atomically.
- `AppleWalletConfig` – settings shared by all pass cards of a site.
- `ApplePassCardConfig` – settings of one pass card. A card is configured when it is enabled and all of its files and the shared settings are available.

## Configuration

Shared settings are constants in `wp-config.php`:

```php
define('MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY', '/absolute/path/outside/web/root');
define('MUNICIPIO_WALLET_APPLE_WWDR_CERTIFICATE', 'apple/AppleWWDRCAG4.pem');
```

Each card takes these values from its options page:

- enabled flag
- template directory, relative to `MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY`
- `.p12` signing certificate, relative to `MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY`
- certificate password (may be empty)

Paths are resolved through symbolic links. A path that leads outside the certificate directory, or to a file that does not exist, counts as missing.

The Kulturkortet feature describes the full setup in [its readme](../Kulturkortet/readme.md#wallets).

### Requirements

- PHP `zip` extension (`ZipArchive`)
- OpenSSL functions `openssl_pkcs12_read` and `openssl_pkcs7_sign`

## Pass template

The template directory contains:

- `pass.json` – the pass definition. The Pass Type ID and Team ID are part of this file.
- at least one `.png` image, for example `icon.png`, `icon@2x.png` and `logo.png`.

Image file names must start with a letter and contain only letters, digits, `.`, `_`, `@` and `-`. Subdirectories are not supported.

Any string value in `pass.json` may contain placeholders such as `{{kortnummer}}`. The generator replaces them with the values passed in. Placeholders that are not passed are left as they are, so every placeholder used in the template must be provided.

## Usage

```php
use Municipio\AppleWallet\ApplePassCardConfig;
use Municipio\AppleWallet\ApplePassGenerator;
use Municipio\AppleWallet\ApplePassTemplateLoader;

$generator = new ApplePassGenerator(
    $cardConfig,
    new ApplePassTemplateLoader($cardConfig->getTemplateDirectory()),
);

$pkpass = $generator->generate([
    '{{kortnummer}}' => '123456',
    '{{fornamn}}' => 'Ada',
]);
```

`generate()` throws a `RuntimeException` when the card is not configured or the pass cannot be built. The manifest and the archive are written to a private temporary directory under `sys_get_temp_dir()`, which is removed afterwards, even when the build fails.

## Single-use pass links

`ApplePassDataStore::store()` keeps pass data for a given number of seconds and returns a 64-character hex token. `consume()` returns the data once and then returns `null`, so a link can only be used once. While a token is being consumed, a claim option prevents a concurrent request from consuming it too. The claim is released once the attempt finishes.

Stored data should contain only what the pass needs.
