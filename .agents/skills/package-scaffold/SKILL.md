---
name: package-scaffold
description: "Use this skill when adding a new feature to the Juicebox addon (a features/<Name> module with its own service provider, config, middleware, etc.) or changing how features are wired, configured, or published."
---

# Package Scaffold

Read `docs/adding-a-feature.md` first: it is the single source for the checklist, conventions and a worked example. Use `features/SecureHeaders/` as the reference feature; the generic folder conventions are in `vendor/edalzell/laravel-features/resources/boost/skills/laravel-features/SKILL.md`.

## Rules

- Name the feature folder in StudlyCase. The provider is `features/<Name>/src/ServiceProvider.php` in the namespace `Vitamin2\Juicebox\Features\<Name>`.
- Config file and key use the snake_case folder name (`secure_headers`); publish tag, view namespace and Boost skill use the kebab-case one (`secure-headers`).
- Run `composer dump-autoload` after creating the folder. `composer.json` needs no entry for the feature or its provider.
- Put Statamic pieces where `statamic-features` looks and they register themselves: `src/{Actions,Dictionaries,Fieldtypes,Modifiers,Scopes,Tags,Widgets,Subscribers,UpdateScripts}`, `src/Query/Scopes`, `src/Query/Scopes/Filters`, `resources/{fieldsets,blueprints}` (namespace `<slug>::`), `routes/{web,cp,actions}.php`, `resources/cp/{js,css}`. Do not call `Fieldset::addNamespace`, `Blueprint::addNamespace`, `Tag::register()` or `Statamic::script()` yourself. Add middleware from `options()` with `statamic.middleware_groups` (append) or `statamic.prepend_middleware_groups` (prepend) instead of calling `pushMiddlewareToGroup`; `options()` is read in `boot()`, after the feature's config is merged, so it may depend on it. Anything else goes in the provider's `bootFeature()`.
- Build control panel pages as the build section of `docs/adding-a-feature.md` describes (TypeScript and Vue at `resources/js/cp.ts`, one build in the package root, rebuilt `resources/dist` committed); do not add a `package.json` to a feature.
- Keep stubs in `features/<Name>/resources/`, and fixtures in `features/<Name>/tests/__Fixtures__/`.
- Name artisan commands `statamic:juicebox:<slug>:<action>` and add `Statamic\Console\RunsInPlease`, so they run as `php please juicebox:<slug>:<action>` too; `composer test` enforces the trait.
- Translate every user-facing string (`__()`, `trans_choice()`, `->translate()` on a rule's `$fail`) and ship `features/<Name>/lang/{de,de_CH,fr}.json`, keyed by the English string, with only the keys Statamic does not already ship in `vendor/statamic/cms/lang`; step 6 of `docs/adding-a-feature.md` has the details.
- Choose between an update script and `Statamic::afterInstalled()` as `docs/adding-a-feature.md` describes: work needed after every install and update, the first one included, is an `afterInstalled` callback; `src/UpdateScripts` is only for a one-time change when upgrading from an older version.
- Put a feature's own boot code in `bootFeature()`, which runs after the conventions have booted; do not override `boot()`. Once it registers more than one thing, make it a list of `$this->bootX()` calls, one private method per thing with its facade call and callback inside; container bindings go in `register()` as `$this->registerX()` calls (`features/Redirects/src/ServiceProvider.php` is the example). Call the parent first when overriding `register()`.
- Run `composer test` before reporting done; it enforces the provider location, the Boost skill, the feature doc `docs/features/<slug>.md` (publish command and config keys) and its link in the README, and the `de`, `de_CH` and `fr` files of a feature with a `lang` folder (every key, less those Statamic ships for that locale).
- Add only the code the behaviour needs.
