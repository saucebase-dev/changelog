<?php

namespace Modules\Changelog\Tests\Feature;

use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Changelog\Actions\ImportReleases;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Filament\Pages\ChangelogSettings as SettingsPage;
use Modules\Changelog\Models\Entry;
use Modules\Changelog\Settings\ChangelogSettings;
use Tests\TestCase;

class GitHubWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const string SECRET = "It's a Secret to Everybody";

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['changelog.github_webhook_secret' => self::SECRET]);
        $this->follow('acme/app');
    }

    public function test_a_published_release_becomes_a_draft(): void
    {
        $this->deliver($this->payload(['name' => 'v1.2.0', 'body' => '* fix: the menu closes on Escape by @octocat in https://github.com/acme/app/pull/7']))->assertOk();

        $entry = Entry::sole();
        $this->assertSame(EntryStatus::Draft, $entry->status);
        $this->assertSame('The menu closes on Escape', $entry->title);
        $this->assertSame('acme/app', $entry->repository);
        $this->assertSame(0, Entry::published()->count());
    }

    /** The secret, payload and signature GitHub documents for checking an implementation. */
    public function test_it_accepts_the_signature_github_documents(): void
    {
        $this->send('Hello, World!', 'sha256=757107ea0eb2509fc211221cce984b8a37570b6d7586c22c46f4379c8b043e17', 'ping')->assertOk();
    }

    public function test_a_delivery_github_did_not_sign_is_refused(): void
    {
        $body = json_encode($this->payload());

        $this->send($body, null)->assertForbidden();
        $this->send($body, 'sha256='.hash_hmac('sha256', $body, 'another secret'))->assertForbidden();
        $this->send($body.' ', $this->sign($body))->assertForbidden();
        $this->assertSame(0, Entry::count());
    }

    /** Anyone can sign with an empty secret. */
    public function test_without_a_secret_every_delivery_is_refused(): void
    {
        $body = json_encode($this->payload());

        foreach ([null, ''] as $secret) {
            config(['changelog.github_webhook_secret' => $secret]);
            $this->send($body, 'sha256='.hash_hmac('sha256', $body, ''))->assertForbidden();
        }

        $this->assertSame(0, Entry::count());
    }

    /** One webhook can cover an organization, private repositories included. */
    public function test_a_repository_that_is_not_in_the_settings_is_ignored(): void
    {
        $this->deliver($this->payload(repository: 'acme/secret'))->assertOk();

        $this->assertSame(0, Entry::count());
    }

    public function test_a_repository_matches_whatever_its_capitals(): void
    {
        $this->deliver($this->payload(repository: 'Acme/App'))->assertOk();

        $this->assertSame('acme/app', Entry::sole()->repository);
    }

    public function test_other_events_are_ignored(): void
    {
        $this->deliver($this->payload(), 'push')->assertOk();
        $this->deliver(['action' => 'edited'] + $this->payload())->assertOk();
        $this->deliver(['action' => 'published'] + $this->payload(['prerelease' => true]))->assertOk();
        $this->deliver($this->payload(['draft' => true]))->assertOk();

        $this->assertSame(0, Entry::count());
    }

    public function test_a_release_arrives_once_however_often_it_is_sent(): void
    {
        $this->deliver($this->payload())->assertOk();
        Entry::sole()->update(['title' => 'Edited']);
        $this->deliver($this->payload())->assertOk();

        Http::fake(['api.github.com/*' => Http::response([$this->payload()['release']])]);
        $this->assertSame(0, app(ImportReleases::class)->handle()['imported']);
        $this->assertSame('Edited', Entry::sole()->title);

        Entry::sole()->delete();
        $this->deliver($this->payload())->assertOk();
        $this->assertSame(0, Entry::count());
    }

    /** GitHub's form offers this content type too. */
    public function test_a_form_encoded_delivery_works(): void
    {
        $body = http_build_query(['payload' => json_encode($this->payload())]);

        $this->send($body, $this->sign($body), type: 'application/x-www-form-urlencoded')->assertOk();

        $this->assertSame(1, Entry::count());
    }

    public function test_the_settings_show_the_address_and_whether_the_secret_is_set(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()])->assignRole('admin'));

        $ready = fn (bool $ready) => fn (TextEntry $entry): bool => ($entry->getColor($entry->getState()) === 'success') === $ready;

        Livewire::test(SettingsPage::class)
            ->assertSee(route('changelog.webhooks.github'))
            ->assertDontSee(self::SECRET)
            ->assertSchemaComponentExists('webhook_status', checkComponentUsing: $ready(true));

        config(['changelog.github_webhook_secret' => null]);
        Livewire::test(SettingsPage::class)
            ->assertSchemaComponentExists('webhook_status', checkComponentUsing: $ready(false));
    }

    private function follow(string ...$repositories): void
    {
        $settings = app(ChangelogSettings::class);
        $settings->repositories = $repositories;
        $settings->save();
    }

    /**
     * @param  array<string, mixed>  $release
     * @return array<string, mixed>
     */
    private function payload(array $release = [], string $repository = 'acme/app'): array
    {
        return [
            'action' => 'released',
            'release' => [
                'id' => 100,
                'name' => 'A release',
                'tag_name' => 'v1.2.0',
                'body' => 'Notes',
                'draft' => false,
                'prerelease' => false,
                'published_at' => '2026-12-01T10:00:00Z',
                ...$release,
            ],
            'repository' => ['full_name' => $repository],
        ];
    }

    /** @param  array<string, mixed>  $payload */
    private function deliver(array $payload, string $event = 'release'): TestResponse
    {
        $body = json_encode($payload);

        return $this->send($body, $this->sign($body), $event);
    }

    private function sign(string $body): string
    {
        return 'sha256='.hash_hmac('sha256', $body, self::SECRET);
    }

    private function send(string $body, ?string $signature, string $event = 'release', string $type = 'application/json'): TestResponse
    {
        $parameters = $type === 'application/json' ? [] : (function () use ($body): array {
            parse_str($body, $fields);

            return $fields;
        })();

        return $this->call('POST', '/changelog/webhooks/github', $parameters, server: array_filter([
            'CONTENT_TYPE' => $type,
            'HTTP_X_GITHUB_EVENT' => $event,
            'HTTP_X_HUB_SIGNATURE_256' => $signature,
        ]), content: $body);
    }
}
