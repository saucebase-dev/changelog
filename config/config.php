<?php

return [
    /*
     * Only for private repositories, or past GitHub's limit of 60 requests an hour:
     * a fine-grained token with read access to the repositories' contents.
     */
    'github_token' => env('CHANGELOG_GITHUB_TOKEN'),

    /*
     * The secret you give GitHub with the webhook, which turns a release into a draft
     * within seconds. Empty: every delivery is refused, and only the import below runs.
     */
    'github_webhook_secret' => env('CHANGELOG_GITHUB_WEBHOOK_SECRET'),

    /* When new releases are imported, as drafts. A cron expression in the app's timezone;
     * remove the entry to import only from the admin panel. */
    'schedule' => [
        'changelog:import' => '0 6 * * *', // daily at 06:00
    ],
];
