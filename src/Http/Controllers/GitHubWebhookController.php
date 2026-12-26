<?php

namespace Modules\Changelog\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Changelog\Actions\ImportReleases;

/**
 * GitHub's `release` event: the release becomes a draft right away. The daily import
 * catches whatever a webhook misses. GitHub keeps each answer in its delivery log, so
 * the answers say what happened.
 */
class GitHubWebhookController
{
    public function __invoke(Request $request, ImportReleases $importReleases): Response
    {
        $secret = (string) config('changelog.github_webhook_secret');
        $signature = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        abort_unless($secret !== '' && hash_equals($signature, (string) $request->header('X-Hub-Signature-256')), 403);

        $payload = json_decode($request->isJson() ? $request->getContent() : (string) $request->input('payload'), true);

        // `released`, not `published`: it also covers a pre-release that became a release.
        if ($request->header('X-GitHub-Event') !== 'release' || ($payload['action'] ?? null) !== 'released') {
            return response('Ignored: only new releases are imported.');
        }

        return response($importReleases->one($payload['repository']['full_name'], $payload['release'])
            ? 'Imported as a draft.'
            : 'Ignored: already imported, not a full release, or not a repository in the changelog settings.');
    }
}
