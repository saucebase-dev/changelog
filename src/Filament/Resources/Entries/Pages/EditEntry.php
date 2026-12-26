<?php

namespace Modules\Changelog\Filament\Resources\Entries\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Changelog\Filament\Resources\Entries\EntryResource;

class EditEntry extends EditRecord
{
    protected static string $resource = EntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EntryResource::viewEntryAction(),
            DeleteAction::make(),
        ];
    }
}
