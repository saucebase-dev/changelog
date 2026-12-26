<?php

namespace Modules\Changelog\Filament\Resources\Entries;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Changelog\Filament\Resources\Entries\Pages\CreateEntry;
use Modules\Changelog\Filament\Resources\Entries\Pages\EditEntry;
use Modules\Changelog\Filament\Resources\Entries\Pages\ListEntries;
use Modules\Changelog\Filament\Resources\Entries\Schemas\EntryForm;
use Modules\Changelog\Filament\Resources\Entries\Tables\EntriesTable;
use Modules\Changelog\Models\Entry;

class EntryResource extends Resource
{
    protected static ?string $model = Entry::class;

    protected static ?string $slug = 'changelog';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage changelog') ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('Changelog');
    }

    public static function getModelLabel(): string
    {
        return __('changelog entry');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Changelog');
    }

    public static function form(Schema $schema): Schema
    {
        return EntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EntriesTable::configure($table);
    }

    public static function viewEntryAction(): Action
    {
        return Action::make('view_entry')
            ->label(__('View entry'))
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->visible(fn (Entry $record): bool => $record->isPublic() && ! $record->trashed())
            ->url(fn (Entry $record): string => $record->url())
            ->openUrlInNewTab();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEntries::route('/'),
            'create' => CreateEntry::route('/create'),
            'edit' => EditEntry::route('/{record}/edit'),
        ];
    }
}
