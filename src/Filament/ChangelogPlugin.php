<?php

namespace Modules\Changelog\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Saucebase\Core\Filament\ModulePlugin;

class ChangelogPlugin implements Plugin
{
    use ModulePlugin;

    public function getId(): string
    {
        return 'changelog';
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
