<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Actions;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Support\Collection;
use Override;
use Statamic\Actions\Action;
use Vitamin2\Juicebox\Features\Shortlinks\Data\Shortlink;
use Vitamin2\Juicebox\Features\Shortlinks\Stache\ShortlinkRepository;

/**
 * Statamic offers every registered action on every item, so each one limits itself to shortlinks.
 */
abstract class ShortlinkAction extends Action
{
    #[Override]
    public function visibleTo(mixed $item): bool
    {
        return $item instanceof Shortlink;
    }

    #[Override]
    public function authorize(mixed $user, mixed $item): bool
    {
        return $user instanceof Authorizable && $user->can($this->permission());
    }

    /**
     * The permission a user needs to run the action on a shortlink.
     */
    protected function permission(): string
    {
        return 'edit shortlinks';
    }

    /**
     * @return Collection<int, Shortlink>
     */
    protected function shortlinksOf(mixed $items): Collection
    {
        return Collection::wrap($items)->whereInstanceOf(Shortlink::class);
    }

    protected function shortlinks(): ShortlinkRepository
    {
        return resolve(ShortlinkRepository::class);
    }

    /**
     * Saves every shortlink of the selection with the status and tells how many it changed, by the choice
     * of the singular and plural message.
     */
    protected function switchTo(mixed $items, bool $enabled, string $message): string
    {
        $shortlinks = $this->shortlinksOf($items);

        $shortlinks->each(
            fn (Shortlink $shortlink) => $this->shortlinks()->save($shortlink->withEnabled($enabled)),
        );

        return trans_choice($message, $shortlinks->count());
    }
}
