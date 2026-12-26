<?php

namespace Modules\Changelog\Filament\Resources\Entries\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Filament\Resources\Entries\EntryResource;
use Modules\Changelog\Models\Entry;

class EntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->recordUrl(fn (Entry $record): ?string => $record->trashed() ? null : EntryResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->limit(50)
                    ->description(fn (Entry $record): ?string => $record->repository ? "{$record->repository} {$record->tag}" : null),
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('published_at')
                    ->label(__('Publish date'))
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(EntryStatus::class),
                SelectFilter::make('type')
                    ->options(EntryType::class),
                SelectFilter::make('repository')
                    ->options(fn (): array => Entry::withTrashed()->whereNotNull('repository')->distinct()->orderBy('repository')->pluck('repository', 'repository')->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label(__('Publish'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Entry $record): string => __('":title" will be on the public changelog.', ['title' => $record->title]))
                    ->visible(fn (Entry $record): bool => $record->status === EntryStatus::Draft && ! $record->trashed())
                    ->action(fn (Entry $record) => $record->update(['status' => EntryStatus::Published])),
                EntryResource::viewEntryAction(),
                EditAction::make()
                    ->hidden(fn (Entry $record): bool => $record->trashed()),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
