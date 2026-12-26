<?php

namespace Modules\Changelog\Settings;

use Spatie\LaravelSettings\Settings;

class ChangelogSettings extends Settings
{
    /** @var list<string> The GitHub repositories whose releases are imported, as `owner/name`. */
    public array $repositories;

    public static function group(): string
    {
        return 'changelog';
    }
}
