<?php

namespace Modules\Changelog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Changelog\Actions\ImportReleases;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Models\Entry;
use Modules\Changelog\Settings\ChangelogSettings;
use Tests\TestCase;

class ImportReleasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->follow('acme/app');
    }

    public function test_a_release_arrives_as_a_draft_nobody_can_see(): void
    {
        $this->fakeReleases([$this->release(['name' => 'Passkeys', 'body' => '* feat: sign in with a passkey by @octocat in https://github.com/acme/app/pull/7'])]);

        $this->assertSame(1, $this->import()['imported']);

        $entry = Entry::sole();
        $this->assertSame(EntryStatus::Draft, $entry->status);
        $this->assertSame(EntryType::New, $entry->type);
        $this->assertSame('Passkeys', $entry->title);
        $this->assertSame('acme/app', $entry->repository);
        $this->assertSame('v1.2.0', $entry->tag);
        $this->assertSame('2026-12-01', $entry->published_at->toDateString());
        $this->assertNull($entry->slug);
        $this->assertSame(0, Entry::published()->count());
    }

    /** Most generated releases are named after their tag and hold one pull request. */
    public function test_a_release_named_after_its_tag_takes_its_only_change_as_the_title(): void
    {
        $this->fakeReleases([$this->release(['name' => 'v1.2.0', 'body' => "## What's Changed\n* fix: the menu closes on Escape by @octocat in https://github.com/acme/app/pull/7"])]);

        $this->import();

        $this->assertSame('The menu closes on Escape', Entry::sole()->title);
        $this->assertNull(Entry::sole()->content);
    }

    public function test_an_only_change_too_long_for_a_title_is_kept_whole_in_the_text(): void
    {
        $change = str_repeat('long ', 60).'ending';
        $this->fakeReleases([$this->release(['name' => 'v1.2.0', 'body' => "* {$change}"])]);

        $this->import();

        $this->assertStringContainsString($change, Entry::sole()->content);
    }

    /** Publishing one unedited must not show the repository's name, which may be private. */
    public function test_a_release_named_after_its_tag_with_several_changes_keeps_the_tag_as_its_title(): void
    {
        $this->fakeReleases([$this->release(['name' => null, 'body' => "* one\n* two"])]);

        $this->import();

        $this->assertSame('v1.2.0', Entry::sole()->title);
    }

    public function test_importing_again_keeps_edits_and_adds_nothing(): void
    {
        $this->fakeReleases([$this->release()]);
        $this->import();
        Entry::sole()->update(['title' => 'Edited']);

        $this->assertSame(0, $this->import()['imported']);
        $this->assertSame('Edited', Entry::sole()->title);
    }

    public function test_a_deleted_release_does_not_come_back(): void
    {
        $this->fakeReleases([$this->release()]);
        $this->import();
        Entry::sole()->delete();

        $this->assertSame(0, $this->import()['imported']);
        $this->assertSame(0, Entry::count());
    }

    public function test_drafts_and_prereleases_on_github_are_skipped(): void
    {
        $this->fakeReleases([$this->release(['id' => 1, 'draft' => true]), $this->release(['id' => 2, 'prerelease' => true])]);

        $this->assertSame(0, $this->import()['imported']);
    }

    public function test_the_version_is_filled_only_while_one_repository_is_followed(): void
    {
        $this->fakeReleases([$this->release()]);
        $this->import();
        $this->assertSame('v1.2.0', Entry::sole()->version);

        Entry::sole()->forceDelete();
        $this->follow('acme/app', 'acme/empty');
        $this->import();
        $this->assertNull(Entry::sole()->version);
    }

    public function test_a_repository_that_fails_is_reported_and_the_rest_are_imported(): void
    {
        $this->follow('acme/gone', 'acme/app');
        $this->fakeReleases([$this->release()]);

        $this->assertSame(['imported' => 1, 'failed' => ['acme/gone']], $this->import());

        $this->artisan('changelog:import')->assertFailed();
    }

    /** Not a GitHub error, but nothing the import can use either. */
    public function test_an_answer_that_makes_no_sense_does_not_stop_the_other_repositories(): void
    {
        $this->follow('acme/odd', 'acme/app');
        Http::fake(['api.github.com/repos/acme/odd/releases*' => Http::response('[{"id": 5}]')]);
        $this->fakeReleases([$this->release()]);

        $this->assertSame(['imported' => 1, 'failed' => ['acme/odd']], $this->import());
    }

    public function test_the_token_is_sent_only_when_there_is_one(): void
    {
        $this->fakeReleases([]);

        config(['changelog.github_token' => null]);
        $this->import();
        Http::assertSent(fn (Request $request) => ! $request->hasHeader('Authorization'));

        config(['changelog.github_token' => 'test-token']);
        $this->import();
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_with_no_repositories_nothing_is_requested(): void
    {
        $this->follow();
        Http::fake();

        $this->artisan('changelog:import')->assertSuccessful();

        Http::assertNothingSent();
    }

    private function follow(string ...$repositories): void
    {
        $settings = app(ChangelogSettings::class);
        $settings->repositories = $repositories;
        $settings->save();
    }

    /** @return array{imported: int, failed: list<string>} */
    private function import(): array
    {
        return app(ImportReleases::class)->handle();
    }

    /** @param  list<array<string, mixed>>  $releases */
    private function fakeReleases(array $releases): void
    {
        Http::fake([
            'api.github.com/repos/acme/app/releases*' => Http::response($releases),
            'api.github.com/repos/acme/empty/releases*' => Http::response([]),
            'api.github.com/repos/acme/gone/releases*' => Http::response(['message' => 'Not Found'], 404),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function release(array $attributes = []): array
    {
        return [
            'id' => 100,
            'name' => 'A release',
            'tag_name' => 'v1.2.0',
            'body' => 'Notes',
            'draft' => false,
            'prerelease' => false,
            'published_at' => '2026-12-01T10:00:00Z',
            ...$attributes,
        ];
    }
}
