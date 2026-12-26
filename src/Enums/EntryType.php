<?php

namespace Modules\Changelog\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum EntryType: string implements HasColor, HasLabel
{
    case New = 'new';
    case Improved = 'improved';
    case Fixed = 'fixed';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Improved => __('Improved'),
            self::Fixed => __('Fixed'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'primary',
            self::Improved => 'info',
            self::Fixed => 'gray',
        };
    }
}
