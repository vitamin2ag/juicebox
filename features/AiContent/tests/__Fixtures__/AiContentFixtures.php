<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent\Tests\__Fixtures__;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as Items;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Statamic\Assets\Asset;
use Statamic\Auth\File\User;
use Statamic\Entries\Collection;
use Statamic\Entries\Entry;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Blueprint;
use Statamic\Facades\User as Users;
use Statamic\Testing\Concerns\FakesRoles;

class AiContentFixtures
{
    public static function generateUrl(): string
    {
        return route('statamic.cp.ai-content.generate');
    }

    /**
     * Points the tone store at a file of its own, so that tests that run in parallel keep their tones apart.
     */
    public static function toneStore(): void
    {
        config(['juicebox.ai_content.tone_store' => 'storage/framework/testing/ai-tone-'.Str::uuid().'/tone.yaml']);
    }

    public static function toneFile(): string
    {
        return base_path(config()->string('juicebox.ai_content.tone_store'));
    }

    public static function removeToneStore(): void
    {
        File::deleteDirectory(dirname(self::toneFile()));
    }

    public static function toneUrl(): string
    {
        return route('statamic.cp.utilities.ai-tone.update');
    }

    /**
     * A script for the page that keeps the request that generates, a POST of `fetch`, waiting until `window.releaseAi()` runs, so a test can
     * look at the page while the AI is still generating.
     */
    public static function holdRequests(): string
    {
        return '(() => { const send = window.fetch; window.fetch = (...args) => args[1]?.method === "POST" ? new Promise((resolve) => { window.releaseAi = () => resolve(send(...args)); }) : send(...args); return true; })()';
    }

    /**
     * A script for the page that counts the promises that fail without anyone handling them.
     */
    public static function trackRejections(): string
    {
        return '(() => { window.rejections = 0; window.addEventListener("unhandledrejection", () => { window.rejections += 1; }); return true; })()';
    }

    public static function editUrl(Entry $entry): string
    {
        return route('statamic.cp.collections.entries.edit', ['collection' => 'pages', 'entry' => $entry->id()]);
    }

    public static function superUser(): User
    {
        $user = Items::wrap(Users::make())->whereInstanceOf(User::class)->firstOrFail();
        $user->email('super@example.com');
        $user->makeSuper();
        $user->save();

        return $user;
    }

    /**
     * Saves a control panel user whose only role has these permissions. The role is faked,
     * so no roles file is written.
     */
    public static function userWith(string ...$permissions): User
    {
        new class
        {
            use FakesRoles {
                setTestRoles as public;
            }
        }->setTestRoles(['ai-content' => ['access cp', ...$permissions]]);

        $user = Items::wrap(Users::make())->whereInstanceOf(User::class)->firstOrFail();
        $user->email('editor@example.com');
        $user->assignRole('ai-content');
        $user->save();

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(string $fieldtype = 'text', string $context = 'entry'): array
    {
        return [
            'fieldtype' => $fieldtype,
            'handle' => 'meta_description',
            'path' => 'meta_description',
            'instructions' => 'Write a meta description.',
            'context' => $context,
            'values' => ['title' => 'Our team', 'meta_description' => 'Old'],
        ];
    }

    /**
     * Puts a file on the fake disk of a container and returns its asset.
     */
    public static function asset(UploadedFile $file): Asset
    {
        Storage::fake('ai-content')->putFileAs('', $file, $file->getClientOriginalName());

        $container = AssetContainer::make('ai-content')->disk('ai-content');
        $container->save();

        $asset = $container->makeAsset($file->getClientOriginalName());
        $asset->save();

        return $asset;
    }

    /**
     * Saves an entry of a pages collection whose blueprint has a field `description` that generates content with AI.
     * The blueprint lives in a temporary directory, so no file is written into the project.
     */
    public static function page(string $fieldtype = 'text'): Entry
    {
        $directory = sys_get_temp_dir().'/juicebox-blueprints-'.getmypid();

        Blueprint::setDirectory($directory);
        Blueprint::make('page')->setNamespace('collections.pages')->setContents([
            'tabs' => ['main' => ['sections' => [['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'description', 'field' => ['type' => $fieldtype, 'ai_enabled' => true, 'ai_instructions' => 'Write a meta description.']],
            ]]]]],
        ])->save();

        $pages = new Collection;
        $pages->handle('pages');
        $pages->routes('/{slug}');
        $pages->save();

        $entry = new Entry;
        $entry->id('team');
        $entry->collection($pages);
        $entry->slug('team');
        $entry->set('title', 'Our team');
        $entry->blueprint('page');
        $entry->save();

        return $entry;
    }
}
