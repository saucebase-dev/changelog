<?php

namespace Modules\Changelog\Tests\Feature;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Models\Entry;
use Tests\TestCase;

class ChangelogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_lists_published_entries_newest_first(): void
    {
        $older = Entry::factory()->published()->create(['published_at' => now()->subWeek()]);
        $newer = Entry::factory()->published()->create(['published_at' => now()->subDay()]);
        Entry::factory()->create();
        Entry::factory()->published()->create(['published_at' => now()->addDay()]);
        Entry::factory()->published()->create()->delete();

        // `false`: module pages live outside the paths Inertia checks for page files.
        $this->get('/changelog')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Changelog::Index', false)
            ->has('entries.data', 2)
            ->where('entries.data.0.id', $newer->id)
            ->where('entries.data.1.id', $older->id));
    }

    public function test_the_page_shows_one_type_of_change(): void
    {
        $fix = Entry::factory()->published()->create(['type' => EntryType::Fixed]);
        Entry::factory()->published()->create(['type' => EntryType::New]);

        $this->get('/changelog?type=fixed')->assertOk()->assertInertia(fn ($page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.id', $fix->id)
            ->where('activeType', 'fixed'));
    }

    public function test_an_unknown_type_shows_everything(): void
    {
        Entry::factory()->published()->create();

        foreach (['?type=nope', '?type[]=fixed'] as $query) {
            $this->get("/changelog{$query}")->assertOk()->assertInertia(fn ($page) => $page
                ->has('entries.data', 1)
                ->where('activeType', null));
        }
    }

    /** A filter that leads to an empty page helps nobody. */
    public function test_only_types_with_public_entries_are_offered(): void
    {
        Entry::factory()->published()->create(['type' => EntryType::Fixed]);
        Entry::factory()->published()->create(['type' => EntryType::New]);
        Entry::factory()->create(['type' => EntryType::Improved]);

        $this->get('/changelog?type=fixed')->assertInertia(fn ($page) => $page->where('types', [
            ['value' => 'new', 'label' => 'New'],
            ['value' => 'fixed', 'label' => 'Fixed'],
        ]));
    }

    public function test_older_pages_keep_the_type(): void
    {
        Entry::factory()->published()->count(21)->create(['type' => EntryType::Fixed]);

        $this->get('/changelog?type=fixed')->assertInertia(fn ($page) => $page
            ->where('entries.next_page_url', fn (string $url) => str_contains($url, 'type=fixed') && str_contains($url, 'page=2')));
    }

    public function test_an_entry_has_its_own_page(): void
    {
        $entry = Entry::factory()->published()->create(['title' => 'Dark mode']);

        $this->assertSame('dark-mode', $entry->slug);
        $this->get('/changelog/dark-mode')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Changelog::Show', false)
            ->where('entry.id', $entry->id));
    }

    public function test_an_entry_describes_itself_to_search_engines(): void
    {
        $entry = Entry::factory()->published()->create([
            'title' => 'Faster </script> search',
            'content' => '<p>One <strong>bold</strong>, word.</p><p>Two.</p>',
            'published_at' => '2026-12-01 10:00:00',
        ]);

        $this->get($entry->url())->assertInertia(function ($page) use ($entry): void {
            [$article, $breadcrumbs] = $page->toArray()['props']['json_ld'];
            $this->assertStringNotContainsString('</script>', $article.$breadcrumbs);

            $article = json_decode($article, true);
            $this->assertSame('Article', $article['@type']);
            $this->assertSame($entry->title, $article['headline']);
            $this->assertSame('One bold, word. Two.', $article['description']);
            $this->assertSame('2026-12-01', $article['datePublished']);
            $this->assertSame($entry->url(), $article['url']);
            $this->assertArrayNotHasKey('image', $article);

            $breadcrumbs = json_decode($breadcrumbs, true);
            $this->assertSame([route('changelog.index'), $entry->url()], array_column($breadcrumbs['itemListElement'], 'item'));
        });
    }

    /** The whole text of every entry, for a list of addresses, is memory for nothing. */
    public function test_the_sitemap_does_not_load_the_texts(): void
    {
        Entry::factory()->published()->create();

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $this->get('/sitemap.xml')->assertOk();

        $entries = array_filter($queries, fn (string $sql) => str_contains($sql, 'changelog_entries'));
        $this->assertNotEmpty($entries);
        $this->assertEmpty(array_filter($entries, fn (string $sql) => str_contains($sql, 'select *')));
    }

    public function test_an_entry_shows_its_cover(): void
    {
        Storage::fake('public');
        $entry = Entry::factory()->published()->create();

        $this->get($entry->url())->assertInertia(fn ($page) => $page
            ->where('entry.cover_url', null)
            ->where('entry.card_url', null));

        $entry->addMedia(UploadedFile::fake()->image('cover.jpg', 1920, 1080))->toMediaCollection('cover', 'public');
        $cover = $entry->refresh()->getFirstMedia('cover');

        $this->get($entry->url())->assertInertia(fn ($page) => $page
            ->where('entry.cover_url', $cover->getUrl())
            ->where('entry.card_url', $cover->getUrl('card')));
        $this->assertCount(1, $entry->toSitemapTag()->images);
    }

    public function test_the_covers_load_in_one_query(): void
    {
        Entry::factory()->published()->count(3)->create();

        $mediaQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$mediaQueries): void {
            $mediaQueries += (int) preg_match('/from .media./', $query->sql);
        });

        $this->get('/changelog')->assertOk();
        $this->assertSame(1, $mediaQueries);

        $mediaQueries = 0;
        $this->get('/sitemap.xml')->assertOk();
        $this->assertLessThanOrEqual(2, $mediaQueries);
    }

    public function test_an_entry_that_is_not_public_is_not_found(): void
    {
        $draft = Entry::factory()->create(['slug' => 'secret-draft']);
        $scheduled = Entry::factory()->published()->create(['published_at' => now()->addDay()]);

        $this->get("/changelog/{$draft->slug}")->assertNotFound();
        $this->get("/changelog/{$scheduled->slug}")->assertNotFound();
    }

    /** The repository may be private: its name is for the admin only. */
    public function test_the_pages_never_send_the_repository(): void
    {
        $entry = Entry::factory()->published()->create(['repository' => 'acme/secret', 'tag' => 'v9.9.9', 'version' => null]);

        foreach (['/changelog', "/changelog/{$entry->slug}"] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertStringNotContainsString('secret', $response->getContent());
            $this->assertStringNotContainsString('v9.9.9', $response->getContent());
        }
    }

    public function test_scripts_in_an_entry_never_reach_the_page(): void
    {
        $entry = Entry::factory()->published()->create(['content' => '<p>Hi</p><script>alert(1)</script>']);

        $this->get($entry->url())->assertInertia(fn ($page) => $page->where('entry.content', '<p>Hi</p>'));
    }

    /** An imported draft is often titled after its version; the address must come from the edited title. */
    public function test_the_address_is_made_when_the_entry_is_published(): void
    {
        $entry = Entry::factory()->create(['title' => 'v1.0.0']);
        $this->assertNull($entry->slug);

        $entry->update(['title' => 'Faster search', 'status' => EntryStatus::Published]);
        $this->assertSame('faster-search', $entry->slug);

        $entry->update(['title' => 'Much faster search']);
        $this->assertSame('faster-search', $entry->slug);
    }

    /** One without an address would break the list and the sitemap for all of them. */
    public function test_a_title_without_letters_still_gets_an_address(): void
    {
        $entries = Entry::factory()->published()->count(2)->create(['title' => '🎉!']);

        $this->assertCount(2, $entries->pluck('slug')->filter()->unique());
        $this->get('/changelog')->assertOk();
        $this->get($entries[0]->url())->assertOk();
    }

    public function test_the_longest_titles_get_addresses_that_fit_the_column(): void
    {
        $entries = Entry::factory()->published()->count(2)->create(['title' => str_repeat('a', 255)]);

        $slugs = $entries->pluck('slug')->unique();
        $this->assertCount(2, $slugs);
        $this->assertLessThanOrEqual(255, $slugs->max(fn (string $slug): int => strlen($slug)));
    }

    public function test_publishing_without_a_date_uses_now(): void
    {
        $this->freezeSecond();

        $entry = Entry::factory()->create(['published_at' => null]);
        $entry->update(['status' => EntryStatus::Published]);

        $this->assertTrue($entry->published_at->equalTo(now()));
    }

    public function test_the_sitemap_lists_only_published_entries(): void
    {
        $entry = Entry::factory()->published()->create();
        Entry::factory()->create(['slug' => 'secret-draft']);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString(route('changelog.index'), $sitemap);
        $this->assertStringContainsString($entry->url(), $sitemap);
        $this->assertStringNotContainsString('secret-draft', $sitemap);
    }
}
