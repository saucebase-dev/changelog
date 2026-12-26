<?php

namespace Modules\Changelog\Filament\Resources\Entries\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Models\Entry;

class EntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    TextInput::make('title')
                        ->hiddenLabel()
                        ->placeholder(__('What changed for your users?'))
                        ->required()
                        ->maxLength(255)
                        ->extraInputAttributes(['class' => 'text-2xl font-semibold']),

                    TextInput::make('slug')
                        ->label(__('Slug'))
                        ->placeholder(__('Made from the title when you publish'))
                        ->alphaDash()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),

                    RichEditor::make('content')
                        ->hiddenLabel()
                        // What is stored, not the sanitised read, which would be written back.
                        ->formatStateUsing(fn (?Entry $record, mixed $state): mixed => $record?->getRawOriginal('content') ?? $state),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make(__('Publish'))
                        ->schema([
                            Select::make('status')
                                ->options(EntryStatus::class)
                                ->default(EntryStatus::Draft)
                                ->required()
                                ->selectablePlaceholder(false)
                                ->native(false),

                            DateTimePicker::make('published_at')
                                ->label(__('Publish date'))
                                ->helperText(__('Leave empty to use the moment you publish. A future date schedules the entry.')),

                            Select::make('type')
                                ->options(EntryType::class)
                                ->default(EntryType::New)
                                ->required()
                                ->selectablePlaceholder(false)
                                ->native(false),

                            TextInput::make('version')
                                ->helperText(__('Shown beside the date. Leave empty to hide it.'))
                                ->maxLength(50),
                        ]),

                    Section::make(__('Cover image'))
                        ->description(__('Optional. The list shows it at 16:9.'))
                        ->schema([
                            SpatieMediaLibraryFileUpload::make('cover')
                                ->hiddenLabel()
                                ->collection('cover')
                                ->disk('public')
                                ->visibility('public')
                                ->image()
                                // Not SVG, which `image()` allows: it can hold scripts.
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                ->maxSize(5120)
                                ->imageEditor(),
                        ]),

                    Section::make(__('Source'))
                        ->description(__('Only admins see this.'))
                        ->visible(fn (?Entry $record): bool => $record?->repository !== null)
                        ->schema([
                            TextEntry::make('repository')
                                ->hiddenLabel()
                                ->state(fn (Entry $record): string => "{$record->repository} {$record->tag}")
                                ->url(fn (Entry $record): string => "https://github.com/{$record->repository}/releases/tag/".rawurlencode((string) $record->tag), shouldOpenInNewTab: true),
                        ]),
                ])->columnSpan(['lg' => 1]),
            ]);
    }
}
