<?php

namespace Modules\Changelog\Filament\Resources\Entries\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Changelog\Filament\Resources\Entries\EntryResource;

class CreateEntry extends CreateRecord
{
    protected static string $resource = EntryResource::class;
}
