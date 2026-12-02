<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Override;
use Statamic\Facades\Permission;
use Statamic\Facades\Utility;
use Statamic\Fieldtypes\Bard;
use Statamic\Fieldtypes\Markdown;
use Statamic\Fieldtypes\Text;
use Statamic\Fieldtypes\Textarea;
use Statamic\Statamic;
use Vitamin2\Juicebox\Features\AiContent\Agents\ContentAgent;
use Vitamin2\Juicebox\Features\AiContent\Http\Controllers\ToneController;
use Vitamin2\Juicebox\FeatureServiceProvider;

class ServiceProvider extends FeatureServiceProvider
{
    #[Override]
    public function register(): void
    {
        parent::register();

        $this->registerApiKeyCheck();
    }

    #[Override]
    protected function bootFeature(): void
    {
        if (! config('juicebox.ai_content.enabled')) {
            return;
        }

        $this->bootFieldSettings();
        $this->bootPermissions();
        $this->bootUtility();
        $this->bootScriptData();
    }

    #[Override]
    protected function options(): array
    {
        if (! config('juicebox.ai_content.enabled')) {
            return [];
        }

        return [
            'statamic.vite' => ['input' => 'resources/js/cp.ts', 'publicDirectory' => 'resources', 'buildDirectory' => 'dist'],
        ];
    }

    /**
     * The feature switches itself off while the provider has no API key. config/ai.php is merged by the
     * provider of laravel/ai, which may register after this one, so the check waits until every provider
     * has registered. The booting callbacks run before options(), the routes and bootFeature() read the switch.
     */
    private function registerApiKeyCheck(): void
    {
        $this->app->booting(function (): void {
            if (! ContentAgent::isConfigured()) {
                config(['juicebox.ai_content.enabled' => false]);
            }
        });
    }

    private function bootFieldSettings(): void
    {
        $fields = [
            'ai_content' => [
                'type' => 'section',
                'display' => 'AI Content',
            ],
            'ai_enabled' => [
                'type' => 'toggle',
                'display' => 'Generate with AI',
                'instructions' => 'Adds an action that generates the content of this field.',
            ],
            'ai_instructions' => [
                'type' => 'textarea',
                'display' => 'Instructions',
                'instructions' => 'What the AI writes for this field, for example the length and the tone. Optional.',
                'if' => ['ai_enabled' => true],
            ],
            'ai_context' => [
                'type' => 'button_group',
                'display' => 'Context',
                'instructions' => 'What the AI reads to write the content.',
                'default' => 'entry',
                'options' => [
                    'entry' => 'Whole entry',
                    'fields' => 'Selected fields',
                    'asset' => 'Image of the asset',
                    'value' => 'Value of this field',
                ],
                'if' => ['ai_enabled' => true],
            ],
            'ai_context_fields' => [
                'type' => 'taggable',
                'display' => 'Fields',
                'instructions' => 'The handles of the fields the AI reads.',
                'if' => ['ai_enabled' => true, 'ai_context' => 'fields'],
            ],
        ];

        Text::appendConfigFields($fields);
        Textarea::appendConfigFields($fields);
        Bard::appendConfigFields($fields);
        Markdown::appendConfigFields($fields);
    }

    private function bootPermissions(): void
    {
        Permission::extend(function (): void {
            Permission::register('use ai content')->label('Use AI Content');
        });
    }

    /**
     * Statamic adds the permission `access ai_tone utility` for the utility, so roles decide who edits the tone.
     */
    private function bootUtility(): void
    {
        Utility::extend(function (): void {
            Utility::register('ai_tone')
                ->action([ToneController::class, 'edit'])
                ->title(__('AI Tone'))
                ->icon('ai-sparks')
                ->description(__('The tone of voice every AI generation of a site follows.'))
                ->routes(function (Router $router): void {
                    $router->post('/', [ToneController::class, 'update'])->name('update');
                });
        });
    }

    private function bootScriptData(): void
    {
        Statamic::provideToScript([
            'juiceboxAiContent' => fn (): array => [
                'allowed' => Gate::allows('use ai content'),
                'url' => cp_route('ai-content.generate'),
                'generation' => cp_route('ai-content.generation.show'),
            ],
        ]);
    }
}
