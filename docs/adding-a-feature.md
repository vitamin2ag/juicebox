# Adding a feature

A feature is a self-contained folder `features/<Name>/` that [`edalzell/laravel-features`](https://github.com/edalzell/laravel-features) discovers and registers, with [`edalzell/statamic-features`](https://github.com/edalzell/statamic-features) adding the Statamic side: its own service provider, config, tests and (optionally) routes, views, translations, commands, listeners, policies and migrations. A Laravel Boost skill for consuming apps ships alongside. `features/SecureHeaders/` is the reference implementation. The generic conventions are in `vendor/edalzell/laravel-features/resources/boost/skills/laravel-features/SKILL.md`; read it when using anything beyond config and a provider.

## Layout

```
features/SecureHeaders/
├── config/secure_headers.php      # merged at juicebox.secure_headers
├── src/
│   ├── ServiceProvider.php        # Vitamin2\Juicebox\Features\SecureHeaders\ServiceProvider
│   └── Http/Middleware/SetSecureHeaders.php
└── tests/                         # Vitamin2\Juicebox\Features\SecureHeaders\Tests
```

laravel-features loads these folders when they exist: `routes/api.php`, `resources/views` (namespace `<slug>::`), `lang`, `database/{migrations,factories,seeders}`, `src/Console/Commands`, `src/Listeners`, `src/Livewire`, `src/Policies`.

statamic-features registers the Statamic folders, one level deep, as Statamic does for an addon:

| Folder | What happens |
|---|---|
| `src/{Actions,Dictionaries,Fieldtypes,Modifiers,Scopes,Tags,Widgets}`, `src/Query/Scopes`, `src/Query/Scopes/Filters` | every concrete class of that type is registered |
| `src/Subscribers` | every class is passed to `Event::subscribe()` |
| `src/UpdateScripts` | registered against `vitamin2/juicebox` |
| `resources/blueprints`, `resources/fieldsets` | namespace `<slug>::`, imported as `<slug>::<handle>` |
| `routes/web.php`, `routes/cp.php`, `routes/actions.php` | Statamic web, control panel and action routes (actions prefixed `/!/<slug>/`) |
| `resources/cp/{js,css}` | control panel scripts and stylesheets, published to `public/vendor/<slug>/` |
| `resources/js/cp.ts` | a built control panel page in TypeScript and Vue, published from `resources/dist` to `public/vendor/<slug>/dist`; register it with the provider option `statamic.vite` (see below) |

A feature with control panel pages puts them in `resources/js` with the entry `resources/js/cp.ts`, and returns `['statamic.vite' => ['input' => 'resources/js/cp.ts', 'publicDirectory' => 'resources', 'buildDirectory' => 'dist']]` from `options()`. There is one build for every feature, in the package root: `package.json`, `tsconfig.json`, `scripts/build-control-panel.ts` and `types/`. `npm run build` writes each feature's `resources/dist`, which is committed because the package is installed without Node; `npm run typecheck` checks the TypeScript and the Vue templates, `npm run lint` runs oxlint and `npm run format:check` Prettier over the scripts and Vue pages (`npm run format` fixes the formatting); the `assets` job of the CI rebuilds and fails when a committed `dist` differs. Run `composer install` before `npm ci`: `@statamic/cms` is not on npm, so `package.json` links it from `vendor/statamic/cms`. A feature with a built `resources/dist` needs nothing for the site's `.gitignore`: `src/Install/IgnorePublishedAssets.php` adds `/public/vendor/<slug>/` of every such feature after each `statamic:install`, so on the first install too, unless git already ignores that path. It runs in the local environment only, so a deployed checkout keeps its `.gitignore`. Plain scripts and stylesheets in `resources/cp` are not detected.

Statamic's stylesheet holds only the Tailwind classes Statamic uses itself, so a class a component needs on top of those (a height, say) has no effect. A feature that needs them adds `resources/css/cp.css` (`@import '@statamic/cms/tailwind.css';` and `@source '../js';`) and imports it from `cp.ts`; the build compiles it with `@tailwindcss/vite`. A Vue fieldtype is a component in `resources/js`, registered in `cp.ts` with `Statamic.$components.register('<handle>-fieldtype', Component)`, next to the PHP class in `src/Fieldtypes`. To see a feature's control panel build in the workbench (`composer serve`), list its slug under `workbench.assets` in `testbench.yaml`.

Work that has to happen after a Composer run has two homes, and they run at different times. `src/UpdateScripts` is for a one-time change when a site moves up from an older version of the package, such as a data or config migration. Statamic runs one only when the package is in both the old and the new `composer.lock`, so it is skipped on the first install and on a plain `composer install`, and `shouldUpdate($newVersion, $oldVersion)` can compare the versions. `Statamic::afterInstalled()`, registered in `bootFeature()`, is for work that has to be there after every install and update, the first one included: creating the Schema.org global and its blueprint tab, or ignoring published assets in the core provider. Composer runs `statamic:install` after every autoload dump, and the callback gets no version, so make it idempotent. Register it only in the local environment (`$this->app->isLocal()`) when it writes files the site tracks, because a deployed checkout gets those from git, and catch a failure and warn with `$command->warn()`, because an exception fails the whole Composer run.

Put each file where it is listed; other locations are not loaded. Command stubs go in `resources/stubs`. Two features cannot share a slug: the second throws.

## How wiring works

`Vitamin2\Juicebox\ServiceProvider` uses `HasFeatures` and calls `registerFeatures()` from `register()`. `registerFeatures()` scans `features/*`; every folder with a `src/ServiceProvider.php` is a feature. The Composer plugin generates the PSR-4 entries (`Vitamin2\Juicebox\Features\<Name>\` to `features/<Name>/src`, plus `\Tests\` and `\Database\...`) when the autoloader is dumped. Names derive from the folder name:

| Folder | Slug | Config file | Config key | Publish tag | Published to |
|---|---|---|---|---|---|
| `features/SecureHeaders` | `secure-headers` | `config/secure_headers.php` | `juicebox.secure_headers` | `juicebox-secure-headers-config` | `config/juicebox/secure_headers.php` |

The config file and key use the snake_case of the folder name (the base class sets `configFileName()`); the kebab-case slug is used for the publish tag, the view and lang namespaces and the Boost skill.

`Vitamin2\Juicebox\FeatureServiceProvider` is the base class. It extends laravel-features' `FeatureServiceProvider` and only sets the snake_case config file name and the publish tag prefix `juicebox-`; the config group `juicebox` is the Composer package name. It loads config, routes, views and translations; rely on it instead of calling `mergeConfigFrom`, `publishes`, `loadRoutesFrom` or `loadViewsFrom`. Config is merged in `register()` and offered for publishing in the console only.

Do not register fieldsets, blueprints, tags, fieldtypes and the like by hand; the folders above are enough. Add middleware from `options()`: `statamic.middleware_groups` appends to a group, `statamic.prepend_middleware_groups` prepends, in the order listed (`['web' => [SetSecureHeaders::class]]`). laravel-features reads `options()` in `boot()`, after the feature's config is merged, so an option may depend on it; the Redirects feature adds its middleware only while it is enabled. Only what has neither a folder nor an option goes in the provider's `bootFeature()`, which laravel-features runs once the folder conventions have booted.

Read stubs by path from the command that uses them, for example `dirname(__DIR__, 3).'/resources/stubs/<name>.stub'` from `src/Console/Commands`.

## Checklist

Steps marked **(enforced)** fail `composer test` when forgotten.

1. Create `features/<Name>/src/ServiceProvider.php` in the namespace `Vitamin2\Juicebox\Features\<Name>` extending `Vitamin2\Juicebox\FeatureServiceProvider` **(enforced)**. The folder name equals the namespace segment; name it `Ai`, not `AI` (the slug is its kebab-case). Put the feature's own boot code in `bootFeature()` rather than overriding `boot()`; when you override `register()`, call the parent first.
2. Run `composer dump-autoload` so the plugin picks up the new folder. Leave `extra.laravel.providers` with `Vitamin2\Juicebox\ServiceProvider` only **(enforced)**.
3. Put feature code in `features/<Name>/src/` (`Http/Middleware/`, `Concerns/`, ...) and fieldsets, blueprints and stubs in `features/<Name>/resources/`. A tag class in `Tags/<Name>.php` is available as `{{ juicebox::<name> }}` through the core `juicebox` tag; leave `src/Tags/Juicebox.php` unchanged. Keep everything inside `features/<Name>/`, except the Boost skill, the feature doc and the README entry below.
4. Put classes in the folders listed under Layout so they register themselves; add middleware through `options()` and register the rest in `bootFeature()` (for example a Stache store, typed with `@extends BasicStore<Item>` so its repository needs no `whereInstanceOf()`). Once it registers more than one thing, make `bootFeature()` a list of `$this->bootX()` calls (and `register()` one of `$this->registerX()` calls for container bindings), one private method per thing, each holding its own facade call and callback (`Permission::extend(...)`, `Nav::extend(...)`); `features/Redirects/src/ServiceProvider.php` shows it. Register through methods, not property lists such as `$middlewareGroups`: mutation testing does not cover property defaults.
5. If configurable, add `features/<Name>/config/<snake_name>.php`. Read env vars there only. Use `false` to switch a value off.
6. Translate everything a user reads: labels, titles, flash and validation messages, command output. Use `__()` in PHP and Vue, `$fail('...')->translate()` in validation rules, and `trans_choice()` with a `:count` placeholder instead of `Str::plural()`. Statamic translates blueprint labels, navigation items and permission labels itself, but passes a string such as `PublishForm::title()` through untouched. Ship `features/<Name>/lang/{de,de_CH,fr}.json`, keyed by the English string: each holds every key the feature translates, except those Statamic already ships for that locale in `vendor/statamic/cms/lang` **(enforced)**. Statamic ships different keys per locale and `de_CH` does not fall back to `de`, so the three files can differ. A feature without user-facing strings has no `lang` folder.

7. Write Pest tests in `features/<Name>/tests/` (see the `package-testing` skill): happy path, `false` path, invalid input. Declare every class a test file checks with `covers(<Class>::class, ...)`, or mark tests that check no class (translation files, say) `->coversNothing()` **(enforced)**; coverage and mutation count only the classes a test names. `tests/Pest.php` binds everything under `features/` automatically. Put fixtures in `features/<Name>/tests/__Fixtures__/` (namespace `Vitamin2\Juicebox\Features\<Name>\Tests\__Fixtures__`).
8. Add the Boost skill `resources/boost/skills/juicebox-<slug>/SKILL.md` **(enforced)**: front matter `name` equals the folder name, plus `description`; every config key appears in backticks **(enforced)**. Write it for apps that install the package, not for maintainers. This folder ships with the package; `.agents/` does not.
9. Document the feature in `docs/features/<slug>.md` and list it in the README `Features` section as `- [<Feature name>](docs/features/<slug>.md): <one-line summary>` **(enforced)**. For features with config the doc contains the publish command (`--tag=juicebox-<slug>-config`) and every config key in backticks **(enforced)**.
10. Run `composer test`, then `composer test:coverage` and `composer test:mutate -- --class='<the feature's namespace>'` (100% required each; both load a coverage driver for the run). CI runs the full mutation run, with a job of its own for the new feature's `src`.

## Conventions

- Read config with `config('juicebox.<snake_name>.<key>')`. Values are `mixed`; narrow them at the point of use (PHPStan runs at `max`; fix the type instead of using `@phpstan-ignore`, `assert()` or casts).
- Name artisan commands `statamic:juicebox:<slug>:<action>` and give them the `Statamic\Console\RunsInPlease` trait, so they also run as `php please juicebox:<slug>:<action>` **(enforced)**. Keep the trait's `statamic:` prefix in the signature, since please strips it.
- Translate every user-facing string and ship `de`, `de_CH` and `fr` for it; leave out what Statamic already ships (step 6).
- Add only the files the behaviour needs.

## Worked example: `RemovePoweredBy`

Strips the `X-Powered-By` response header. Config: a master `enabled` toggle.

`features/RemovePoweredBy/src/ServiceProvider.php`

```php
<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\RemovePoweredBy;

use Override;
use Vitamin2\Juicebox\FeatureServiceProvider;
use Vitamin2\Juicebox\Features\RemovePoweredBy\Http\Middleware\RemovePoweredHeader;

class ServiceProvider extends FeatureServiceProvider
{
    #[Override]
    protected function options(): array
    {
        return ['statamic.middleware_groups' => ['web' => [RemovePoweredHeader::class]]];
    }
}
```

`features/RemovePoweredBy/src/Http/Middleware/RemovePoweredHeader.php`

```php
<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\RemovePoweredBy\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RemovePoweredHeader
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (config('juicebox.remove_powered_by.enabled')) {
            $response->headers->remove('X-Powered-By');
        }

        return $response;
    }
}
```

`features/RemovePoweredBy/config/remove_powered_by.php`

```php
<?php

declare(strict_types=1);

return [

    /*
    |----------------------------------------------------------------------
    | Enable Remove Powered By
    |----------------------------------------------------------------------
    |
    | Accepted values: true, false
    |
    */

    'enabled' => env('JUICEBOX_REMOVE_POWERED_BY_ENABLED', true),

];
```

`features/RemovePoweredBy/tests/Http/Middleware/RemovePoweredHeaderTest.php`

```php
<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Vitamin2\Juicebox\Features\RemovePoweredBy\Http\Middleware\RemovePoweredHeader;

covers(RemovePoweredHeader::class);

function runRemovePoweredBy(): Response
{
    $response = new Response;
    $response->headers->set('X-Powered-By', 'PHP');

    $result = (new RemovePoweredHeader)->handle(Request::create('/'), fn (): Response => $response);

    return $result instanceof Response ? $result : $response;
}

it('removes X-Powered-By', function (): void {
    expect(runRemovePoweredBy()->headers->has('X-Powered-By'))->toBeFalse();
});

it('keeps X-Powered-By when disabled', function (): void {
    config(['juicebox.remove_powered_by.enabled' => false]);

    expect(runRemovePoweredBy()->headers->get('X-Powered-By'))->toBe('PHP');
});
```

`resources/boost/skills/juicebox-remove-powered-by/SKILL.md`

```markdown
---
name: juicebox-remove-powered-by
description: Disable or verify the removal of the X-Powered-By response header done by the vitamin2/juicebox addon.
---

# Juicebox Remove Powered By

## Configure

| Key | Accepted values |
| --- | --- |
| `enabled` | `true`, `false`. Also set by `JUICEBOX_REMOVE_POWERED_BY_ENABLED`. |
```

`docs/features/remove-powered-by.md`: the middleware class, a config table, and the publish command `php artisan vendor:publish --tag=juicebox-remove-powered-by-config`.

README `Features` entry: `- [Remove Powered By](docs/features/remove-powered-by.md): removes the X-Powered-By response header.`
