<?php

namespace Modules\Changelog\Actions;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Changelog\Models\Entry;
use Modules\Changelog\ReleaseNotes;
use Modules\Changelog\Settings\ChangelogSettings;

/**
 * Brings GitHub releases in as drafts. Never publishes, and never touches an entry
 * that is already here: the admin's edits win.
 */
class ImportReleases
{
    public function __construct(private readonly ChangelogSettings $settings) {}

    /**
     * @return array{imported: int, failed: list<string>} the repositories GitHub refused are in `failed`
     */
    public function handle(): array
    {
        $imported = 0;
        $failed = [];

        foreach ($this->settings->repositories as $repository) {
            try {
                $releases = $this->releases($repository);
            } catch (RequestException|ConnectionException $e) {
                report($e);
                $failed[] = $repository;

                continue;
            }

            foreach ($releases as $release) {
                if ($this->import($repository, $release)) {
                    $imported++;
                }
            }
        }

        return ['imported' => $imported, 'failed' => $failed];
    }

    /**
     * One release GitHub sent us. Nothing happens for a repository that is not in the settings.
     *
     * @param  array<string, mixed>  $release
     */
    public function one(string $repository, array $release): bool
    {
        foreach ($this->settings->repositories as $followed) {
            // GitHub's names ignore case.
            if (strcasecmp($followed, $repository) === 0) {
                return $this->import($followed, $release);
            }
        }

        return false;
    }

    /**
     * ponytail: the newest 30 only, so older history and anything past 30 releases between
     * two imports is missed; follow the pages if someone needs it.
     *
     * @return array<int, array<string, mixed>>
     */
    private function releases(string $repository): array
    {
        $token = config('changelog.github_token');

        return Http::baseUrl('https://api.github.com')
            ->acceptJson()
            ->timeout(10)
            ->when($token, fn ($request) => $request->withToken($token))
            ->throw()
            ->get("repos/{$repository}/releases", ['per_page' => 30])
            ->json();
    }

    /** @param  array<string, mixed>  $release */
    private function import(string $repository, array $release): bool
    {
        if ($release['draft'] || $release['prerelease']) {
            return false;
        }

        $notes = new ReleaseNotes($release['body'], $repository);
        $tag = $release['tag_name'];
        $named = filled($release['name']) && $release['name'] !== $tag;
        $onlyChange = $named ? null : $notes->onlyChange();

        $title = Str::limit($named ? $release['name'] : ($onlyChange ?? $tag), 250);

        return Entry::withTrashed()->firstOrCreate(['github_release_id' => $release['id']], [
            'title' => $title,
            // Not repeated when the title already says all of it.
            'content' => $title === $onlyChange ? null : $notes->html(),
            'type' => $notes->type(),
            // With several repositories a bare number says nothing about which product it is.
            'version' => count($this->settings->repositories) === 1 ? $tag : null,
            'published_at' => $release['published_at'],
            'repository' => $repository,
            'tag' => $tag,
        ])->wasRecentlyCreated;
    }
}
