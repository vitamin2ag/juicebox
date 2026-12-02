# Juicebox

This repository is the core Statamic addon used by VITAMIN 2 (a Laravel package). It is built from self-contained feature folders under `features/`, discovered by [`edalzell/laravel-features`](https://github.com/edalzell/laravel-features). Keep it focused, idiomatic, and easy to install, test, and maintain.

## Package Conventions

- Use Laravel- and Statamic-native APIs and the existing service provider shape before adding abstractions.
- Prefer early returns to `else` branches. A `continue`, `break` or `return` inside a `foreach` is a smell, though: the loop is a search or a filter, so use a collection with `filter()`, `first()`, `contains()` or `lazy()`. So is a `foreach` that builds an array (`$items[] = ...`, `$items[$key] = ...`), even when it keeps every item: it is a `map()`, `filter()`, `flatMap()` or `mapWithKeys()`. A loop that only acts on each item (saves, registers, adds it somewhere), or whose iterations depend on what the previous one changed, is fine.
- Put each call of a method chain on its own line once the statement is longer than 100 characters. Pint indents a chain that is split but never splits one, so this is for you to do.
- Keep a feature provider's `bootFeature()` a short list of `$this->bootX()` calls, and `register()` one of `$this->registerX()` calls for container bindings. Each private method does what its name says, with the facade call and its callback inside (`Permission::extend(...)`, `Nav::extend(...)`, `app()->booted(...)`), not in `bootFeature()`; `features/Redirects/src/ServiceProvider.php` is the example.
- Run work a feature needs after every install and update, the first one included, from `Statamic::afterInstalled()` in `bootFeature()`; use `src/UpdateScripts` only for a one-time change when upgrading from an older version, since Statamic skips those on the first install. `docs/adding-a-feature.md` has the rules for an `afterInstalled` callback.
- Add only the files and dependencies needed for the behavior being implemented.
- Keep tests focused on observable behavior: response headers, merged config, publish tags, provider wiring.
- Translate every user-facing string and ship `de`, `de_CH` and `fr` in `features/<Name>/lang/`; add only keys Statamic does not already ship.

## Quality Bar

- PHPStan runs at `level: max` over `src`, `features` and `tests`. Fix the underlying type instead of using `@phpstan-ignore`, baselines, `assert()` or casts. A type Statamic leaves out (`mixed` from a facade, an untyped `handle()`) goes in the PHPStan stub `.phpstan/stubs/statamic.stub`; do not add a helper or a `Collection::wrap(...)->whereInstanceOf(...)` just to narrow it. Such a chain is fine when it does more than narrow, for example folding a single value, `null` and a query result into one list. A Stache store names its item class with `@extends BasicStore<Item>`, which the stub turns into the return type of `getItem()` and `getItemsFromFiles()`. Add a type to the stub only when the code uses the value, not to allow a style such as a fluent chain: a stub can drift from Statamic, so code that needs no stub is better. Values that are really unknown (request input, parsed YAML, config, validation values) are narrowed where they are used.
- Keep type coverage, code coverage and mutation score (`composer test:mutate`) at 100%.

## Git & Commits

- Commit only when explicitly instructed for that specific commit.
- Work on a branch and open a pull request for every change, new features included. `main` receives changes only through merged pull requests (direct pushes and force pushes are blocked).
- Open every pull request as a draft (`gh pr create --draft`). The maintainer reviews it and marks it ready; do not mark it ready or merge it yourself. Stack a pull request that builds on an unmerged one on its branch (`--base <branch>`), so the stack can be merged in order or one by one.
- Commit in logical units: one self-contained change per commit; split unrelated changes.
- Keep subjects short, imperative and precise (e.g. `Add master toggle for Secure Headers`); add a body only when the subject is not self-explanatory.
- Write commit messages without co-author trailers or AI attribution.
- Title a pull request with a short release-note line (e.g. `Refactor to laravel-features`) and give it one release label (`breaking`, `enhancement`, `bug`, `documentation`, `dependencies` or `maintenance`).
- Keep the description to one or two sentences on what changes and why. List breaking changes as short bullets under a `**Breaking:**` line. Add no AI attribution.

## Layout

- `features/<Name>/`: feature modules (`config/<snake_name>.php`, `src/ServiceProvider.php`, `resources/`, `tests/`, ...). Place files where laravel-features and [`edalzell/statamic-features`](https://github.com/edalzell/statamic-features) expect them (see the former's Boost skill in `vendor/edalzell/laravel-features/resources/boost/skills/` and the latter's README).
- `src/FeatureServiceProvider.php`: base for feature providers (extends laravel-features' `FeatureServiceProvider`; only sets the config file name and publish tag). `src/ServiceProvider.php` registers all features by discovery; `composer.json` lists only `Vitamin2\Juicebox\ServiceProvider`.
- `package.json`, `tsconfig.json`, `scripts/build-control-panel.ts`, `types/`: the one control panel build of every feature, explained in `docs/adding-a-feature.md`.
- `src/Tags/Juicebox.php`: the core `juicebox` proxy tag; it resolves `Features/<Name>/Tags/<Tag>` classes, so a feature needs no change to it.
- `resources/boost/skills/`: consumer-facing Boost skills (ships with the package; `.agents/` and `docs/` do not).
- `docs/features/<slug>.md`: user documentation of one feature, linked from the README's `Features` list.
- `.phpstan/stubs/statamic.stub`: the types PHPStan needs that Statamic and Laravel leave out.
- `features/<Name>/tests/` covers a feature; `tests/Feature/` holds the cross-cutting tests that boot the app (discovery, the base provider, Boost skills); the rest of `tests/` holds checks that need no app (conventions, architecture). Fixtures live in `__Fixtures__/` folders. `tests/Feature/Tags/` covers the core tag.
- `workbench/`: Statamic 6 site for manual checks (`composer serve`, then e.g. `curl -I http://127.0.0.1:8000`).

## Releases

- Name tags and GitHub releases `vX.Y.Z` (SemVer). Release notes come from PR labels (`.github/release.yml`); the release workflow writes `CHANGELOG.md`, so leave released sections as they are.
- Get explicit approval before you tag, push, publish a release or create labels; use the `package-release` skill.

## Quick Commands

- Full validation: `composer test` (analyse, lint:check, refactor:check, test:types, test:unit). Fix with `composer lint` / `composer refactor`.
- Dependency audit: `composer test:audit` (Composer, and npm through `audit-ci` with `audit-ci.jsonc`; not part of `composer test`, CI runs it). Allowlist an npm advisory there only when no patched release exists and it reaches us through build tools only; say why in a comment and remove it once patched.
- Control panel assets, after `composer install` and `nvm use`: `npm ci`, then `composer test:assets` (runs `npm run typecheck`, `lint` with oxlint and `format:check` with Prettier; fix formatting with `npm run format`) and `npm run build` (not part of `composer test`); commit the rebuilt `resources/dist` with its source.
- Quick check while working: `vendor/bin/pest --agent='<php>'` runs a snippet as a temporary test; the `package-testing` skill has the rules.
- Browser tests: `composer test:browser` (after `npm ci` and `npx playwright install chromium`; not part of `composer test`). The `package-testing` skill has the setup.
- Code coverage and mutation: `composer test:coverage` and `composer test:mutate` (not part of `composer test`; `scripts/with-php-test-coverage-driver.sh` loads Xdebug for the run). Before you call a change to `src` or `features` done, run `composer test:coverage` once and mutation only for the classes you changed (`composer test:mutate -- --class='<Namespace\Class>,...'`); the full mutation run belongs to CI (`.github/workflows/quality.yml`). If you cannot run them, say so and why. The `package-testing` skill has the details.

## Local Skills

- `package-scaffold`: use when adding a feature module or changing how features are wired, configured, or published (steps live in `docs/adding-a-feature.md`).
- `package-testing`: use when writing or changing tests, or running the quality gates.
- `package-release`: use when preparing a release, release notes, tags, or changing release workflows.
- `package-compatibility`: use when reviewing code, dependencies, or CI against the supported PHP and Statamic range.
