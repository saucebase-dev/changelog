<?php

namespace Modules\Changelog\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\TagsInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Modules\Changelog\Settings\ChangelogSettings as Settings;
use Saucebase\Core\Filament\Pages\SettingsPage;

class ChangelogSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 5;

    protected static string $settings = Settings::class;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage changelog') ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('Changelog');
    }

    public function getTitle(): string
    {
        return __('Changelog Settings');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('GitHub releases'))
                ->description(__('New releases arrive as drafts, once a day. Nothing is public until you publish it.'))
                ->icon(Heroicon::OutlinedCodeBracket)
                ->schema([
                    TagsInput::make('repositories')
                        ->label(__('Repositories'))
                        ->placeholder('owner/repository')
                        ->helperText(__('For private repositories, set CHANGELOG_GITHUB_TOKEN in .env to a GitHub token that can read them. The public page never says which repository an entry came from.'))
                        ->nestedRecursiveRules(['regex:~^[\w-]+/[\w.-]+$~'])
                        ->validationMessages(['*.regex' => __('Write each repository as owner/repository.')]),
                ]),

            Section::make(__('Instant drafts'))
                ->description(__('With a GitHub webhook, a release becomes a draft within seconds. The daily import stays on as a backup.'))
                ->icon(Heroicon::OutlinedBolt)
                ->schema([
                    TextEntry::make('webhook_status')
                        ->label(__('Status'))
                        ->badge()
                        ->state(filled(config('changelog.github_webhook_secret')) ? __('Ready') : __('Not set up'))
                        ->color(filled(config('changelog.github_webhook_secret')) ? 'success' : 'gray'),
                    TextEntry::make('webhook_url')
                        ->label(__('Payload URL'))
                        ->state(route('changelog.webhooks.github'))
                        ->copyable()
                        ->fontFamily(FontFamily::Mono),
                    TextEntry::make('webhook_steps')
                        ->label(__('Set it up'))
                        ->state([
                            __('Set CHANGELOG_GITHUB_WEBHOOK_SECRET in .env to a long random text.'),
                            __('On GitHub, open the settings of your repository or organization, then Webhooks, then Add webhook.'),
                            __('Paste the payload URL, choose application/json, and enter the same secret.'),
                            __('Choose "Let me select individual events", tick Releases and untick Pushes.'),
                        ])
                        ->listWithLineBreaks()
                        ->bulleted(),
                ]),
        ]);
    }
}
