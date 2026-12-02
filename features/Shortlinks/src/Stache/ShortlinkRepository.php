<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Stache;

use Illuminate\Support\Collection;
use Statamic\Data\DataCollection;
use Statamic\Query\ItemQueryBuilder;
use Vitamin2\Juicebox\Features\Shortlinks\Data\Shortlink;

class ShortlinkRepository
{
    public function __construct(private readonly ShortlinkStore $store) {}

    /**
     * @return Collection<int, Shortlink>
     */
    public function all(): Collection
    {
        return $this->store->getItemsFromFiles()->filter()->values();
    }

    public function find(string $slug): ?Shortlink
    {
        return $this->store->getItem($slug);
    }

    /**
     * The rows of the list, with the fields of a shortlink file, its slug and its id, read from one index instead of every shortlink.
     *
     * @return Collection<int, array<mixed>>
     */
    public function listing(): Collection
    {
        return $this->store->index(ShortlinkStore::LISTING_INDEX)->items()
            ->filter(fn (mixed $row): bool => is_array($row))
            ->map(fn (mixed $row): array => Collection::wrap($row)->all())
            ->values();
    }

    public function hasAny(): bool
    {
        return $this->store->index(ShortlinkStore::LISTING_INDEX)->items()->isNotEmpty();
    }

    /**
     * The rows of the list, narrowed to those whose slug, destination or description contain the search.
     */
    public function query(?string $search): ItemQueryBuilder
    {
        $query = new ItemQueryBuilder;
        $query->withItems(new DataCollection($this->listing()->all()));

        if ($search !== null) {
            $query->where(function (ItemQueryBuilder $nested) use ($search): void {
                $nested->where('slug', 'like', "%{$search}%");
                $nested->orWhere('destination', 'like', "%{$search}%");
                $nested->orWhere('description', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function save(Shortlink $shortlink): void
    {
        $this->store->save($shortlink);
    }

    public function delete(Shortlink $shortlink): void
    {
        $this->store->delete($shortlink);
    }
}
