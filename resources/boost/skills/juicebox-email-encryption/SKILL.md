---
name: juicebox-email-encryption
description: Hide email addresses from spam bots in a Statamic site with the encrypt_email modifier and the juicebox::email_encryption script tag of the vitamin2/juicebox addon.
---

# Juicebox Email Encryption

## When to use this skill

Use this skill when a project that uses `vitamin2/juicebox` outputs an email address in a template, or when someone is about to write a `mailto:` link, an `obfuscate_email` call or their own decryption script by hand.

## How it works

- The `encrypt_email` modifier renders `<a href="#" data-mailto-token="…" data-mailto-vector="…">`. The address is not in the markup; it is a character shift by a random vector.
- `{{ juicebox::email_encryption }}` renders the script that sets the `href` of every such link in the browser.

## Use

```antlers
{{ email | encrypt_email }}
{{ email | encrypt_email('Write us') }}

{{ juicebox::email_encryption }}
{{ juicebox::email_encryption nonce="{ csp_nonce }" }}
```

- The first modifier parameter is the link text. Without it the text is the address with `(at)` for `@`.
- Put the tag in the layout once, before `</body>`; without it the links stay `#`.
- Do not print the address anywhere else in the template, or the encryption is pointless.

## Configure

Publish the config, then edit `config/juicebox/email_encryption.php`:

```bash
php artisan vendor:publish --tag=juicebox-email-encryption-config
```

| Key | Accepted values |
| --- | --- |
| `enabled` | `true`, `false`. Master switch, also set by the `JUICEBOX_EMAIL_ENCRYPTION_ENABLED` env variable. |

- When disabled, the modifier returns the address unchanged and the tag renders nothing.
- Read the config as `config('juicebox.email_encryption.enabled')`. Only touch `env()` inside the published config file.

## Rules

- Use `encrypt_email` for every email address in a template, not `obfuscate_email`.
- Render the script tag once per page.
- Call `env()` only inside the published config file.
