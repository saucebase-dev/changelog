<?php

namespace Modules\Changelog\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Filament\Resources\Entries\Pages\ListEntries;
use Modules\Changelog\Models\Entry;
use Modules\Changelog\Settings\ChangelogSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** GitHub's time is UTC. The entry keeps that moment, whatever the app's timezone. */
class ImportedReleaseTimeTest extends TestCase
{
    use RefreshDatabase;

    private const string SECRET = 'clock';

    private const string PUBLISHED_AT = '2026-01-15T23:55:00Z';

    private string $timezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = date_default_timezone_get();
        Http::preventStrayRequests();
        config(['changelog.github_webhook_secret' => self::SECRET]);

        $settings = app(ChangelogSettings::class);
        $settings->repositories = ['acme/app'];
        $settings->save();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);

        parent::tearDown();
    }

    /** @return iterable<string, array{string, string}> */
    public static function timezonesAndSources(): iterable
    {
        foreach (['UTC', 'America/Los_Angeles', 'Asia/Tokyo'] as $timezone) {
            foreach (['command', 'button', 'webhook'] as $source) {
                yield "{$timezone} {$source}" => [$timezone, $source];
            }
        }
    }

    #[DataProvider('timezonesAndSources')]
    public function test_a_release_keeps_its_moment_and_is_public_once_published(string $timezone, string $source): void
    {
        // What `app.timezone` does when the app starts.
        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);
        $this->travelTo(Carbon::parse(self::PUBLISHED_AT)->addMinutes(2));

        $this->{$source}([
            'id' => 100,
            'name' => 'Passkeys',
            'tag_name' => 'v1.2.0',
            'body' => 'Notes',
            'draft' => false,
            'prerelease' => false,
            'published_at' => self::PUBLISHED_AT,
        ]);

        $entry = Entry::sole();
        // All the admin's Publish button does.
        $entry->update(['status' => EntryStatus::Published]);
        $entry = $entry->fresh();

        $this->assertSame(
            Carbon::parse(self::PUBLISHED_AT)->setTimezone($timezone)->toIso8601String(),
            $entry->published_at->toIso8601String(),
        );
        $this->assertTrue($entry->isPublic());
        $this->assertSame(1, Entry::published()->count());
    }

    /** @param  array<string, mixed>  $release */
    private function command(array $release): void
    {
        Http::fake(['api.github.com/repos/acme/app/releases*' => Http::response([$release])]);

        $this->artisan('changelog:import')->assertSuccessful();
    }

    /** @param  array<string, mixed>  $release */
    private function button(array $release): void
    {
        Http::fake(['api.github.com/repos/acme/app/releases*' => Http::response([$release])]);
        $this->actingAs(User::factory()->create(['email_verified_at' => now()])->assignRole('admin'));

        Livewire::test(ListEntries::class)->callAction('import')->assertNotified();
    }

    /** @param  array<string, mixed>  $release */
    private function webhook(array $release): void
    {
        $body = json_encode(['action' => 'released', 'release' => $release, 'repository' => ['full_name' => 'acme/app']]);

        $this->call('POST', '/changelog/webhooks/github', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_GITHUB_EVENT' => 'release',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, self::SECRET),
        ], content: $body)->assertOk();
    }
}
