<?php

namespace Modules\Changelog\Tests\Feature;

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Filament\Pages\ChangelogSettings as SettingsPage;
use Modules\Changelog\Filament\Resources\Entries\Pages\CreateEntry;
use Modules\Changelog\Filament\Resources\Entries\Pages\EditEntry;
use Modules\Changelog\Filament\Resources\Entries\Pages\ListEntries;
use Modules\Changelog\Models\Entry;
use Modules\Changelog\Settings\ChangelogSettings;
use Tests\TestCase;

class EntryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create(['email_verified_at' => now()])->assignRole('admin'));
    }

    public function test_an_entry_is_written_by_hand(): void
    {
        Livewire::test(CreateEntry::class)
            ->fillForm(['title' => 'Dark mode', 'content' => '<p>It is here.</p>', 'type' => EntryType::New, 'status' => EntryStatus::Published])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('dark-mode', Entry::published()->sole()->slug);
    }

    public function test_an_entry_takes_a_cover_image(): void
    {
        Storage::fake('public');
        $entry = Entry::factory()->create();

        Livewire::test(EditEntry::class, ['record' => $entry->id])
            ->fillForm(['cover' => UploadedFile::fake()->image('cover.jpg', 1920, 1080)])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotNull($entry->refresh()->getFirstMedia('cover'));
    }

    /** An SVG can hold scripts, and covers are served from the app's own address. */
    public function test_a_cover_is_a_photo_format_of_a_sane_size(): void
    {
        Storage::fake('public');
        $entry = Entry::factory()->create();
        $svg = UploadedFile::fake()->createWithContent('cover.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        foreach ([$svg, UploadedFile::fake()->image('cover.jpg')->size(6000)] as $file) {
            Livewire::test(EditEntry::class, ['record' => $entry->id])
                ->fillForm(['cover' => $file])
                ->call('save')
                ->assertHasFormErrors(['cover']);
        }

        $this->assertNull($entry->refresh()->getFirstMedia('cover'));
    }

    public function test_an_entry_needs_a_title(): void
    {
        Livewire::test(CreateEntry::class)
            ->fillForm(['title' => null])
            ->call('create')
            ->assertHasFormErrors(['title' => 'required']);
    }

    public function test_a_published_entry_goes_back_to_draft(): void
    {
        $entry = Entry::factory()->published()->create();

        Livewire::test(EditEntry::class, ['record' => $entry->id])
            ->fillForm(['status' => EntryStatus::Draft])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0, Entry::published()->count());
    }

    public function test_a_draft_is_published_from_the_list(): void
    {
        $draft = Entry::factory()->create();
        $published = Entry::factory()->published()->create();

        Livewire::test(ListEntries::class)
            ->assertCanSeeTableRecords([$draft, $published])
            ->assertActionHidden(TestAction::make('publish')->table($published))
            ->callAction(TestAction::make('publish')->table($draft));

        $this->assertSame(EntryStatus::Published, $draft->refresh()->status);
    }

    public function test_only_a_public_entry_links_to_its_page(): void
    {
        $public = Entry::factory()->published()->create();
        $draft = Entry::factory()->create();
        $scheduled = Entry::factory()->published()->create(['published_at' => now()->addDay()]);

        Livewire::test(ListEntries::class)
            ->assertActionHasUrl(TestAction::make('view_entry')->table($public), $public->url())
            ->assertActionHidden(TestAction::make('view_entry')->table($draft))
            ->assertActionHidden(TestAction::make('view_entry')->table($scheduled));

        Livewire::test(EditEntry::class, ['record' => $public->id])->assertActionVisible('view_entry');
        Livewire::test(EditEntry::class, ['record' => $draft->id])->assertActionHidden('view_entry');
    }

    /** Its edit page is a 404 until it is restored. */
    public function test_a_deleted_entry_is_restored_before_it_is_edited(): void
    {
        $entry = Entry::factory()->create();
        $entry->delete();

        $list = Livewire::test(ListEntries::class)
            ->filterTable('trashed', true)
            ->assertCanSeeTableRecords([$entry])
            ->assertActionHidden(TestAction::make('edit')->table($entry));
        $this->assertNull($list->instance()->getTable()->getRecordUrl($entry));

        $list->callAction(TestAction::make('restore')->table($entry))
            ->filterTable('trashed', null)
            ->assertActionVisible(TestAction::make('edit')->table($entry));
    }

    public function test_deleted_entries_can_be_filtered_by_their_repository(): void
    {
        Entry::factory()->create(['repository' => 'acme/app'])->delete();

        $filter = Livewire::test(ListEntries::class)->instance()->getTable()->getFilter('repository');

        $this->assertSame(['acme/app' => 'acme/app'], $filter->getOptions());
    }

    public function test_the_import_button_brings_in_the_releases(): void
    {
        $this->follow('acme/app');
        Http::fake(['api.github.com/*' => Http::response([[
            'id' => 1, 'name' => 'One', 'tag_name' => 'v1', 'body' => '', 'draft' => false, 'prerelease' => false, 'published_at' => '2026-12-01T10:00:00Z',
        ]])]);

        Livewire::test(ListEntries::class)->callAction('import')->assertNotified();

        $this->assertSame(1, Entry::count());
    }

    public function test_the_import_button_waits_for_a_repository(): void
    {
        Livewire::test(ListEntries::class)->assertActionHidden('import');
    }

    public function test_the_settings_accept_only_repository_names(): void
    {
        Livewire::test(SettingsPage::class)
            ->fillForm(['repositories' => ['https://github.com/acme/app']])
            ->call('save')
            ->assertHasFormErrors();

        Livewire::test(SettingsPage::class)
            ->fillForm(['repositories' => ['acme/app', 'acme/my.repo_2']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['acme/app', 'acme/my.repo_2'], app(ChangelogSettings::class)->refresh()->repositories);
    }

    private function follow(string ...$repositories): void
    {
        $settings = app(ChangelogSettings::class);
        $settings->repositories = $repositories;
        $settings->save();
    }
}
