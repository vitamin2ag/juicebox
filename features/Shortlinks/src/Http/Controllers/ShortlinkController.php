<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Http\Controllers;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Statamic\CP\PublishForm;
use Statamic\Facades\Blueprint as Blueprints;
use Statamic\Fields\Blueprint;
use Statamic\Http\Controllers\CP\CpController;
use Statamic\Http\Requests\FilteredRequest;
use Statamic\Statamic;
use Symfony\Component\HttpFoundation\HeaderUtils;
use UnexpectedValueException;
use Vitamin2\Juicebox\Features\Shortlinks\Data\Shortlink;
use Vitamin2\Juicebox\Features\Shortlinks\Http\EntryForm;
use Vitamin2\Juicebox\Features\Shortlinks\Http\Resources\ShortlinkResource;
use Vitamin2\Juicebox\Features\Shortlinks\Qr\QrCode;
use Vitamin2\Juicebox\Features\Shortlinks\Rules\UniqueSlug;
use Vitamin2\Juicebox\Features\Shortlinks\Rules\ValidDestination;
use Vitamin2\Juicebox\Features\Shortlinks\Stache\ShortlinkRepository;

class ShortlinkController extends CpController
{
    public function __construct(
        Request $request,
        private readonly ShortlinkRepository $shortlinks,
        private readonly QrCode $qrCode,
    ) {
        parent::__construct($request);
    }

    /**
     * The listing asks for its rows as JSON.
     */
    public function index(FilteredRequest $request): Response|AnonymousResourceCollection
    {
        $this->authorize('view shortlinks');

        if ($request->wantsJson()) {
            return $this->listing($request);
        }

        return Inertia::render('shortlinks::Index', [
            'hasShortlinks' => $this->shortlinks->hasAny(),
            'listingUrl' => cp_route('shortlinks.index'),
            'createUrl' => cp_route('shortlinks.create'),
            'actionUrl' => cp_route('shortlinks.actions.run'),
            'entryForm' => new EntryForm()->toArray(),
        ]);
    }

    public function create(): PublishForm
    {
        $this->authorize('create shortlinks');

        return $this->form($this->blueprint(), __('Create Shortlink'), route('statamic.cp.shortlinks.store'), 'POST');
    }

    /**
     * @return array<string, mixed>
     */
    public function store(): array
    {
        $this->authorize('create shortlinks');

        $values = $this->values($this->blueprint(), ['slug' => [new UniqueSlug($this->shortlinks)]]);
        $shortlink = $this->save(Arr::string($values, 'slug'), $values);

        return ['redirect' => cp_route('shortlinks.edit', $shortlink->slug())];
    }

    public function edit(string $slug): PublishForm
    {
        $this->authorize('edit shortlinks');

        $shortlink = $this->find($slug);

        return $this->form($this->editBlueprint($shortlink), __('Edit Shortlink'), route('statamic.cp.shortlinks.update', $slug), 'PATCH')
            ->values(['slug' => $shortlink->slug(), ...$shortlink->fileData()]);
    }

    /**
     * The slug names the file, so an update leaves it out.
     */
    public function update(string $slug): HttpResponse
    {
        $this->authorize('edit shortlinks');

        $this->find($slug);

        $this->save($slug, $this->values($this->updateBlueprint()));

        return response()->noContent();
    }

    public function destroy(string $slug): HttpResponse
    {
        $this->authorize('delete shortlinks');

        $this->shortlinks->delete($this->find($slug));

        return response()->noContent();
    }

    /**
     * The route allows only `svg` and `png` as the format.
     */
    public function qr(string $slug, string $format): HttpResponse
    {
        $this->authorize('view shortlinks');

        $url = $this->find($slug)->url();

        [$image, $type] = match ($format) {
            'png' => [$this->qrCode->png($url), 'image/png'],
            default => [$this->qrCode->svg($url), 'image/svg+xml'],
        };

        return response()->make($image, headers: [
            'Content-Type' => $type,
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, "qr-{$slug}.{$format}"),
        ]);
    }

    /**
     * Statamic's publish form saves through the submit URL and opens the URL in the
     * `redirect` key of the response, which store() returns.
     */
    private function form(Blueprint $blueprint, string $title, string $submitUrl, string $method): PublishForm
    {
        return PublishForm::make($blueprint)
            ->icon('link')
            ->title($title)
            ->submittingTo($submitUrl, $method);
    }

    /**
     * @param  array<string, array<int, ValidationRule>>  $rules
     * @return array<mixed>
     */
    private function values(Blueprint $blueprint, array $rules = []): array
    {
        $fields = $blueprint->fields()->addValues($this->request->all());
        $fields->validate(['destination' => [new ValidDestination], ...$rules]);

        return $fields->process()->values()->all();
    }

    /**
     * @param  array<mixed>  $values
     */
    private function save(string $slug, array $values): Shortlink
    {
        $shortlink = Shortlink::fromArray($slug, $values);

        $this->shortlinks->save($shortlink);

        return $shortlink;
    }

    private function listing(FilteredRequest $request): AnonymousResourceCollection
    {
        $search = $request->query('search');
        $sort = $request->query('sort');

        $query = $this->shortlinks->query(is_string($search) ? $search : null);
        $query->orderBy(is_string($sort) ? $sort : 'slug', $request->query('order') === 'desc' ? 'desc' : 'asc');

        $shortlinks = $query->paginate(Statamic::cpPerPage($request->query('perPage')));

        return ShortlinkResource::collection($shortlinks)
            ->additional(['meta' => ['columns' => $this->columns()]]);
    }

    /**
     * @return Collection<int, array{field: string, label: string, visible: bool, sortable: bool}>
     */
    private function columns(): Collection
    {
        return collect(['slug' => __('Slug'), 'destination' => __('Destination'), 'description' => __('Description')])
            ->map(fn (string $label, string $field): array => [
                'field' => $field,
                'label' => $label,
                'visible' => true,
                'sortable' => true,
            ])
            ->values();
    }

    private function find(string $slug): Shortlink
    {
        return $this->shortlinks->find($slug) ?? abort(404);
    }

    /**
     * The sidebar shows the QR code of a saved shortlink, and a note until the first save.
     */
    private function editBlueprint(Shortlink $shortlink): Blueprint
    {
        $blueprint = $this->blueprint();
        $blueprint->ensureFieldHasConfig('slug', ['visibility' => 'read_only']);
        $blueprint->ensureFieldHasConfig('qr_code', [
            'qr_url' => route('statamic.cp.shortlinks.qr', ['slug' => $shortlink->slug(), 'format' => 'svg']),
            'qr_png_url' => route('statamic.cp.shortlinks.qr', ['slug' => $shortlink->slug(), 'format' => 'png']),
            'url' => $shortlink->url(),
        ]);

        return $blueprint;
    }

    /**
     * The slug names the file, so the update does not take it.
     */
    private function updateBlueprint(): Blueprint
    {
        $blueprint = $this->blueprint();
        $blueprint->removeField('slug');

        return $blueprint;
    }

    private function blueprint(): Blueprint
    {
        return Blueprints::find('shortlinks::shortlink') ?? throw new UnexpectedValueException('The shortlink blueprint is missing.');
    }
}
