<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Tests;

use Edalzell\Features\ServiceProvider as FeaturesServiceProvider;
use Edalzell\StatamicFeatures\ServiceProvider as StatamicFeaturesServiceProvider;
use Laravel\Ai\AiServiceProvider;
use Override;
use ReflectionProperty;
use Statamic\Fields\Fieldtype;
use Statamic\Statamic;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;
use Vitamin2\Juicebox\ServiceProvider;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk {
        preventSavingStacheItemsToDisk as private preventSavingStacheItemsToSharedDisk;
    }

    #[Override]
    protected string $addonServiceProvider = ServiceProvider::class;

    #[Override]
    protected function setUp(): void
    {
        // The AI Content feature switches itself off without an API key; a test that needs none sets the variable
        // empty in beforeAll(). Fieldtypes and Statamic keep the settings, the script data and the builds that features add in
        // static properties, so each app starts without the ones of an earlier app in the same process.
        if (getenv('OPENAI_API_KEY') === false) {
            putenv('OPENAI_API_KEY=test-key');
        }

        new ReflectionProperty(Fieldtype::class, 'extraConfigFields')->setValue(null, []);
        new ReflectionProperty(Statamic::class, 'jsonVariables')->setValue(null, []);
        new ReflectionProperty(Statamic::class, 'vites')->setValue(null, []);

        parent::setUp();

        // The local search index defaults to a file inside the vendored
        // testbench skeleton, which parallel workers would write to at once.
        config(['statamic.search.drivers.local.path' => sys_get_temp_dir().'/juicebox-search-'.getmypid()]);
    }

    /**
     * Features are discovered by the addon provider, so new features need no test wiring.
     * Testbench skips package discovery, so the framework providers an application would
     * discover are listed here.
     */
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [AiServiceProvider::class, FeaturesServiceProvider::class, StatamicFeaturesServiceProvider::class, ...parent::getPackageProviders($app)];
    }

    /**
     * A Laravel 13 application restricts which classes the cache unserializes, but Testbench allows all of them;
     * restrict them here too, so the allow-list a feature adds shows up in the config. The array store keeps
     * objects as they are and never unserializes, so nothing fails here when a class is missing: the Redirects
     * ServiceProviderTest checks the list itself, and it fails if this line is removed or the provider does not add the class.
     */
    #[Override]
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('cache.serializable_classes', false);
    }

    /**
     * Statamic fakes the Stache into one fixed directory, which parallel
     * workers would wipe under each other; give every process its own.
     */
    protected function preventSavingStacheItemsToDisk(): void
    {
        $this->fakeStacheDirectory = sys_get_temp_dir().'/juicebox-stache-'.getmypid().'/dev-null';

        if (! is_dir($this->fakeStacheDirectory)) {
            mkdir($this->fakeStacheDirectory, recursive: true);
        }

        $this->preventSavingStacheItemsToSharedDisk();
    }
}
