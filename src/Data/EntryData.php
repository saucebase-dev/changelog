<?php

namespace Modules\Changelog\Data;

use Illuminate\Support\Str;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Models\Entry;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** An entry as visitors see it. Never add the repository or tag: they may be private. */
#[TypeScript]
final class EntryData extends Data
{
    public function __construct(
        public int $id,
        public string $title,
        public string $url,
        /** Sanitized HTML. */
        public ?string $content,
        public ?string $excerpt,
        /** The original upload, for link previews. */
        public ?string $cover_url,
        /** Resized, for the pages. */
        public ?string $card_url,
        public EntryType $type,
        public string $type_label,
        public ?string $version,
        public string $published_at,
    ) {}

    public static function fromEntry(Entry $entry): self
    {
        $content = $entry->content;
        $cover = $entry->getFirstMedia('cover');
        // A space per block, so the last word of one paragraph doesn't join the next.
        $text = html_entity_decode(strip_tags((string) preg_replace('~<(?=/?(?:p|li|h[1-6]|br|div|blockquote|t[dh])\b)~i', ' <', (string) $content)), ENT_QUOTES);

        return new self(
            id: $entry->id,
            title: $entry->title,
            url: $entry->url(),
            content: $content,
            excerpt: Str::limit(Str::squish($text), 160) ?: null,
            cover_url: $cover?->getUrl(),
            card_url: $cover?->getUrl($cover->hasGeneratedConversion('card') ? 'card' : ''),
            type: $entry->type,
            type_label: $entry->type->getLabel(),
            version: $entry->version,
            published_at: $entry->published_at->toDateString(),
        );
    }
}
