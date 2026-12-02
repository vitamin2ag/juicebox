<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

/**
 * The tone of voice every generation of a site follows, kept in one YAML file with a key per site handle.
 */
final class Tone
{
    public function get(string $site): string
    {
        return $this->all()[$site] ?? '';
    }

    public function put(string $site, string $tone): void
    {
        $tones = Collection::make($this->all())
            ->put($site, trim($tone))
            ->filter()
            ->sortKeys();

        File::ensureDirectoryExists(dirname($this->path()));
        File::put($this->path(), Yaml::dump($tones->all(), flags: Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK));
    }

    /**
     * @return array<array-key, string>
     */
    private function all(): array
    {
        if (! File::exists($this->path())) {
            return [];
        }

        return Collection::wrap(Yaml::parse(File::get($this->path())))
            ->map(fn (mixed $tone): string => is_string($tone) ? $tone : '')
            ->all();
    }

    private function path(): string
    {
        return base_path(config()->string('juicebox.ai_content.tone_store'));
    }
}
