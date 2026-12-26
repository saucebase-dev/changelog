<?php

namespace Modules\Changelog\Console;

use Illuminate\Console\Command;
use Modules\Changelog\Actions\ImportReleases;

class ImportReleasesCommand extends Command
{
    protected $signature = 'changelog:import';

    protected $description = 'Import new GitHub releases as changelog drafts';

    public function handle(ImportReleases $importReleases): int
    {
        ['imported' => $imported, 'failed' => $failed] = $importReleases->handle();

        $this->info("Imported {$imported} release(s) as drafts.");

        foreach ($failed as $repository) {
            $this->error("Could not read {$repository}. A private repository needs CHANGELOG_GITHUB_TOKEN.");
        }

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }
}
