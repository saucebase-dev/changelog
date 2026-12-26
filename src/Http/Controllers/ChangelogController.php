<?php

namespace Modules\Changelog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Changelog\Data\EntryData;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Models\Entry;

class ChangelogController
{
    public function index(Request $request): Response
    {
        $type = is_string($request->query('type')) ? EntryType::tryFrom($request->query('type')) : null;
        $used = Entry::published()->distinct()->pluck('type');

        $entries = Entry::published()
            ->with('media')
            ->when($type, fn ($query) => $query->where('type', $type))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Changelog::Index', [
            'entries' => $entries->through(fn (Entry $entry) => EntryData::fromEntry($entry)),
            'types' => collect(EntryType::cases())
                ->filter(fn (EntryType $case) => $used->contains($case))
                ->map(fn (EntryType $case) => ['value' => $case->value, 'label' => $case->getLabel()])
                ->values(),
            'activeType' => $type,
        ])->withSSR();
    }

    public function show(string $slug): Response
    {
        $entry = Entry::published()->where('slug', $slug)->firstOrFail();
        $data = EntryData::fromEntry($entry);

        return Inertia::render('Changelog::Show', [
            'entry' => $data,
            'json_ld' => $this->jsonLd($entry, $data),
        ])->withSSR();
    }

    /**
     * The Article and BreadcrumbList blocks, ready to print, as the blog builds them.
     * JSON_HEX_TAG escapes `<` and `>`, so a title holding `</script>` cannot end the
     * script tag the page prints them in.
     *
     * @return list<string>
     */
    private function jsonLd(Entry $entry, EntryData $data): array
    {
        $article = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $data->title,
            'description' => $data->excerpt,
            'image' => $data->cover_url,
            'datePublished' => $data->published_at,
            'dateModified' => $entry->updated_at?->toIso8601String(),
            'url' => $data->url,
        ], fn ($value) => $value !== null);

        $breadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => __('Changelog'), 'item' => route('changelog.index')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $data->title, 'item' => $data->url],
            ],
        ];

        $flags = JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

        return [json_encode($article, $flags), json_encode($breadcrumbs, $flags)];
    }
}
