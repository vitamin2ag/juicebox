# Juicebox
This is the core Statamic addon used by VITAMIN 2.

<img src="https://raw.githubusercontent.com/vitamin2ag/juicebox/main/assets/juicebox.webp" width="488" height="488" style="max-width: 100%;">

## How to Install

You can install this addon via Composer:

``` bash
composer require vitamin2/juicebox
```

Features live in `features/`, are registered by [`edalzell/laravel-features`](https://github.com/edalzell/laravel-features) and, for the Statamic side (tags, fieldtypes, fieldsets, blueprints, routes, update scripts and control panel assets), by [`edalzell/statamic-features`](https://github.com/edalzell/statamic-features). Both are installed with this addon. They are autoloaded by the `edalzell/laravel-features-plugin` Composer plugin. Composer asks whether to allow it on install; if it was declined, allow it and rebuild the autoloader:

``` bash
composer config allow-plugins.edalzell/laravel-features-plugin true
composer dump-autoload
```

## Features

- [AI Content](docs/features/ai-content.md): generates the content of text, textarea, Markdown and Bard fields with the Laravel AI SDK.
- [Dead Links](docs/features/dead-links.md): checks the links in the content every night and lists the broken ones in the control panel.
- [Email Encryption](docs/features/email-encryption.md): hides email addresses from spam bots with the `encrypt_email` modifier and a decryption script.
- [Redirects](docs/features/redirects.md): redirects requests that would otherwise return a 404 to a new URL.
- [Search & Replace](docs/features/search-replace.md): finds a term in the text of the content and replaces the selected matches through the scheduler.
- [Secure Headers](docs/features/secure-headers.md): sets security headers (HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) on every web response.
- [Schema.org (JSON-LD)](docs/features/schema-org.md): renders one Schema.org JSON-LD `@graph` per page with `{{ juicebox::schema }}`.
- [Shortlinks](docs/features/shortlinks.md): short links on `/s/{slug}` that redirect to a URL or an entry, with UTM parameters and a QR code.

## Development

``` bash
composer test            # full gate: analyse + lint:check + refactor:check + test:types + test:unit
composer test:unit       # pest (parallel)
composer test:types      # pest --type-coverage --min=100
composer test:coverage   # pest --coverage --min=100 (loads a coverage driver for the run)
composer test:mutate     # pest --mutate --min=100 (loads a coverage driver for the run)
composer test:browser    # builds the workbench, then the browser tests (needs npm ci and Playwright)
composer test:assets     # typecheck, oxlint and Prettier over the control panel sources (needs npm ci)
composer build           # builds the workbench
composer analyse         # phpstan
composer lint:check      # pint --test
composer refactor:check  # rector --dry-run
```

`lint` and `refactor` (without `:check`) apply fixes instead of just checking.

See [docs/adding-a-feature.md](docs/adding-a-feature.md) for how to add a feature.

### Workbench

A minimal Statamic 6 site (Orchestra Workbench) for trying the addon in a browser:

``` bash
composer serve   # builds the workbench and starts it on http://127.0.0.1:8000
```

The control panel is at `/cp`. A seeded super user is available for local use: `dev@vitamin2.digital` / `password` (`workbench/users/`).
