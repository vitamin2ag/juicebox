# Email Encryption

`Vitamin2\Juicebox\Features\EmailEncryption\Modifiers\EncryptEmail`

Hides email addresses from spam bots. The `encrypt_email` modifier turns an address into a link without the address in the markup, and `{{ juicebox::email_encryption }}` renders the script that restores it in the browser.

## Usage

Encrypt an address in a template:

``` antlers
{{ email | encrypt_email }}
{{ email | encrypt_email('Write us') }}
```

The first parameter is the link text. Without it, the link text is the address with `(at)` for `@`, so the address stays out of the markup.

``` html
<a href="#" data-mailto-token="jxfiql7mcxbcbopXmpvzefxqofb:pd+ze" data-mailto-vector="-3">Write us</a>
```

Render the decryption script once per page, before `</body>`:

``` antlers
{{ juicebox::email_encryption }}
{{ juicebox::email_encryption nonce="{ csp_nonce }" }}
```

The script sets the `href` of every `a[data-mailto-token]` to the decrypted `mailto:` address on `DOMContentLoaded`. Without JavaScript, the link stays `#`.

## How it works

The token is `mailto:<address>` with every character of `+` to `:`, `@` to `Z` and `a` to `z` shifted by the vector (a random number from -10 to -1, new for every call) and wrapped around inside its range; all other characters stay. The script shifts it back by the negated vector.

## Configuration

Publish the config file:

``` bash
php artisan vendor:publish --tag=juicebox-email-encryption-config
```

| Key | Default | Accepted values |
|---|---|---|
| `enabled` | `true` | `true`, `false` |

When disabled, the modifier returns the value unchanged and the tag renders nothing.

## Environment variables

| Variable | Default | Description |
|---|---|---|
| `JUICEBOX_EMAIL_ENCRYPTION_ENABLED` | `true` | Master toggle for the modifier and the tag. |
