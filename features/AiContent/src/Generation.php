<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * What a user is generating, kept in the cache so that a field is still locked after the page reloads, and gets the
 * content that finished in the meantime.
 */
final class Generation
{
    /**
     * Claims the field and tells whether it was free: it is not while it generates, but a result nobody picked up is
     * replaced. A generation may run for three minutes before the lock of its field is let go.
     */
    public function start(string $reference, string $path): bool
    {
        // Adding is atomic, so of two requests at once only one claims a free field.
        $claim = fn (): bool => Cache::add($this->key($reference, $path), ['status' => 'generating'], 180);

        if ($claim()) {
            return true;
        }

        if ($this->get($reference, $path)['status'] === 'generating') {
            return false;
        }

        $this->clear($reference, $path);

        return $claim();
    }

    public function finish(string $reference, string $path, mixed $content): void
    {
        $this->keep($reference, $path, ['status' => 'done', 'content' => $content]);
    }

    public function fail(string $reference, string $path, string $message): void
    {
        $this->keep($reference, $path, ['status' => 'failed', 'message' => $message]);
    }

    /**
     * @return array<mixed>
     */
    public function get(string $reference, string $path): array
    {
        $state = Cache::get($this->key($reference, $path));

        if (! is_array($state) || ! is_string($state['status'] ?? null)) {
            return ['status' => 'idle'];
        }

        return $state;
    }

    public function clear(string $reference, string $path): void
    {
        Cache::forget($this->key($reference, $path));
    }

    /**
     * A result waits fifteen minutes for the page to pick it up.
     *
     * @param  array<string, mixed>  $state
     */
    private function keep(string $reference, string $path, array $state): void
    {
        Cache::put($this->key($reference, $path), $state, 900);
    }

    private function key(string $reference, string $path): string
    {
        return 'juicebox.ai_content.'.Auth::id().'.'.hash('sha256', $reference.'|'.$path);
    }
}
