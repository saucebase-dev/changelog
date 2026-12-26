<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('changelog.repositories')) {
            $this->migrator->add('changelog.repositories', []);
        }
    }
};
