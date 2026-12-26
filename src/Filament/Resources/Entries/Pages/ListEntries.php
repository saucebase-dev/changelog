<?php

namespace Modules\Changelog\Filament\Resources\Entries\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Changelog\Actions\ImportReleases;
use Modules\Changelog\Filament\Pages\ChangelogSettings as SettingsPage;
use Modules\Changelog\Filament\Resources\Entries\EntryResource;
use Modules\Changelog\Settings\ChangelogSettings;

class ListEntries extends ListRecords
{
    protected static string $resource = EntryResource::class;

    protected function getHeaderActions(): array
    {
        $connected = app(ChangelogSettings::class)->repositories !== [];

        return [
            Action::make('connect')
                ->label(__('Connect GitHub'))
                ->icon(Heroicon::OutlinedCodeBracket)
                ->color('gray')
                ->hidden($connected)
                ->url(SettingsPage::getUrl()),
            Action::make('import')
                ->label(__('Import releases'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible($connected)
                ->action(function (ImportReleases $importReleases): void {
                    ['imported' => $imported, 'failed' => $failed] = $importReleases->handle();

                    Notification::make()
                        ->title($imported === 0
                            ? __('No new releases')
                            : __(':count new drafts', ['count' => $imported]))
                        ->body($failed === [] ? null : __('Could not read :repositories. Check the name, and the token if it is private.', ['repositories' => implode(', ', $failed)]))
                        ->status($failed === [] ? 'success' : 'warning')
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
