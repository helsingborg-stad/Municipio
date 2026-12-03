# Google Wallet

Creates signed "Save to Google Wallet" links for generic objects of a Google Wallet class. The link carries a JWT signed with the service account's private key, and Google reads the object from it.

## Classes

- `GoogleWalletLinkFactory` – entry point. Builds the JWT and returns the save URL, or `null` when the card is not configured.
- `GoogleWalletObjectFactory` – loads `generic-object.json` from the card's template directory and replaces placeholders in every string value. Keys are left untouched.
- `GoogleWalletCardConfig` – settings of one card: enabled flag, template directory and class suffix. A card is configured when it is enabled, the shared settings are complete, the template directory exists and the class suffix is valid.
- `GoogleWalletConfig` – settings shared by all cards of a site: certificate directory, issuer ID and service account key file.

## Configuration

The certificate directory is a constant in `wp-config.php`:

```php
define('MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY', '/absolute/path/outside/web/root');
```

The rest is entered on the options page:

- issuer ID – digits only, from the Google Pay & Wallet console
- service account key file – the JSON key file, relative to `MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY`. The service account email (`client_email`) and private key (`private_key`) are read from this file. Nothing else is needed from it. The file must be a service account key (`"type": "service_account"`), and its private key must be a PEM key that OpenSSL can load.
- enabled flag
- template directory – contains `generic-object.json`, relative to `MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY`
- class suffix – the card's existing class is `<issuer ID>.<class suffix>`

The class must already exist in the Google Wallet console, and the service account must have access to it.

The Kulturkortet feature describes the full setup in [its readme](../Kulturkortet/readme.md#wallets).

## Object template

`generic-object.json` holds the generic object fields, such as `header`, `barcode` and `textModulesData`. Any string value may contain placeholders such as `{{kortnummer}}`. The factory replaces them with the values passed in. Placeholders that are not passed are left as they are, so every placeholder used in the template must be provided.

The object's `id` is `<issuer ID>.<object suffix>`, and its `classId` is `<issuer ID>.<class suffix>`. The object suffix is supplied by the caller and must be unique per object.

## Usage

```php
use Municipio\GoogleWallet\GoogleWalletCardConfig;
use Municipio\GoogleWallet\GoogleWalletLinkFactory;
use Municipio\GoogleWallet\GoogleWalletObjectFactory;

$factory = new GoogleWalletLinkFactory(
    $cardConfig,
    new GoogleWalletObjectFactory($cardConfig->getTemplateDirectory()),
);

$url = $factory->createLink('object-suffix', [
    '{{kortnummer}}' => '123456',
    '{{namn}}' => 'Ada Lovelace',
]);
```

The URL has the form `https://pay.google.com/gp/v/save/<jwt>`. The JWT is signed with RS256 and contains the claims `iss` (service account email), `aud` (`google`), `typ` (`savetowallet`), `iat` and `payload.genericObjects`.

`createLink()` throws a `RuntimeException` when the template is missing or not valid JSON.

## Notes

- The shared settings are read from the key file on each use, so replacing the key file takes effect without a restart.
- Keep the key file outside the public web root and readable only by the web server user (for example `chmod 600`).
- Paths are resolved through symbolic links. A path that leads outside the certificate directory, or to a file that does not exist, counts as missing.
- The JWT has no `exp` claim. The Google Wallet JWT documentation does not mention `exp`, so none is set. Check the current Google documentation before adding one.
- The JWT is signed, not encrypted. Its payload, such as the name and the barcode, can be read by anyone who has the save link.
