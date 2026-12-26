<?php

namespace Modules\Changelog\Models;

use Carbon\Carbon;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Enums\EntryType;
use Saucebase\Core\Casts\SanitizedHtml;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

/**
 * Something that shipped. Soft-deleted, so the import knows a release the admin
 * threw away and does not bring it back.
 *
 * @property int $id
 * @property string $title
 * @property string|null $slug
 * @property string|null $content
 * @property EntryType $type
 * @property EntryStatus $status
 * @property string|null $version
 * @property Carbon|null $published_at
 * @property string|null $repository
 * @property string|null $tag
 * @property int|null $github_release_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Entry extends Model implements HasMedia, Sitemapable
{
    use HasFactory, InteractsWithMedia, Sluggable, SoftDeletes;

    protected $table = 'changelog_entries';

    /** @var array<string, mixed> */
    protected $attributes = [
        'type' => EntryType::New->value,
        'status' => EntryStatus::Draft->value,
    ];

    protected $fillable = [
        'title',
        'slug',
        'content',
        'type',
        'status',
        'version',
        'published_at',
        'repository',
        'tag',
        'github_release_id',
    ];

    protected static function booted(): void
    {
        static::saving(function (Entry $entry): void {
            if ($entry->status === EntryStatus::Published && $entry->published_at === null) {
                $entry->published_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => EntryType::class,
            'status' => EntryStatus::class,
            'published_at' => 'datetime',
            // Rendered as markup on the public pages; sanitised on every read.
            'content' => SanitizedHtml::class,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    /** `card` is the cover as the pages show it, sharp on high-density screens. */
    public function registerMediaConversions(?Media $media = null): void
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            Log::warning('Changelog: skipping the cover image conversion because neither the GD nor the Imagick PHP extension is installed. The list will use the full cover image.');

            return;
        }

        $this->addMediaConversion('card')
            ->performOnCollections('cover')
            ->nonQueued()
            ->width(1600)
            ->format('webp');
    }

    /**
     * None for a draft: an imported one is often titled after its version, so the address
     * is made from the title it is published with.
     *
     * @return array<string, array{source: string, includeTrashed: bool, maxLength: int, method: \Closure}>
     */
    public function sluggable(): array
    {
        return $this->status === EntryStatus::Published
            ? ['slug' => [
                'source' => 'title',
                'includeTrashed' => true,
                // Leaves room in the column for the number that tells two alike apart.
                'maxLength' => 240,
                // A title of only emoji leaves nothing to make an address from.
                'method' => fn (string $title, string $separator): string => Str::slug($title, $separator) ?: 'entry',
            ]]
            : [];
    }

    public function isPublic(): bool
    {
        return $this->status === EntryStatus::Published && $this->published_at?->isFuture() === false;
    }

    public function url(): string
    {
        return route('changelog.show', $this->slug);
    }

    public function toSitemapTag(): Url
    {
        $url = Url::create($this->url())->setLastModificationDate($this->updated_at);
        $cover = $this->getFirstMediaUrl('cover');

        return $cover === '' ? $url : $url->addImage($cover, $this->title);
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', EntryStatus::Published)->where('published_at', '<=', now());
    }
}
