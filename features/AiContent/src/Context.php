<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

final readonly class Context
{
    /**
     * @param  array<mixed>  $values  The values of the form, by field handle.
     * @param  array<mixed>  $fields  The handles the editor selected, for the context `fields`.
     */
    public function __construct(
        private string $context,
        private string $handle,
        private array $values,
        private mixed $value,
        private array $fields,
    ) {}

    /**
     * The text the AI reads, one `handle: text` line per field.
     */
    public function text(): string
    {
        return match ($this->context) {
            'value' => $this->plain($this->value),
            'fields' => $this->lines(Arr::only($this->values, $this->fields)),
            'entry' => $this->lines(Arr::except($this->values, [$this->handle])),
            default => '',
        };
    }

    /**
     * @param  array<mixed>  $values
     */
    private function lines(array $values): string
    {
        return Collection::make($values)
            ->map(fn (mixed $value, int|string $handle): string => $this->line($handle, $value))
            ->filter()
            ->implode("\n");
    }

    private function line(int|string $handle, mixed $value): string
    {
        $text = $this->plain($value);

        return $text === '' ? '' : $handle.': '.$text;
    }

    /**
     * Text of a value: a string, or the strings inside a list or a map, in the order they appear. That covers a
     * Bard value and the sets of a replicator or grid. The keys that describe a node or a set instead of its
     * content (`type`, `id` and `attrs`) are left out.
     */
    private function plain(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }

        if (! is_array($value)) {
            return '';
        }

        return Collection::make($value)
            ->reject(fn (mixed $item, int|string $key): bool => in_array($key, ['type', 'id', 'attrs'], true))
            ->map(fn (mixed $item): string => $this->plain($item))
            ->filter()
            ->implode(' ');
    }
}
