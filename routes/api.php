<?php

use Illuminate\Support\Facades\Route;
use Modules\Changelog\Http\Controllers\GitHubWebhookController;

Route::middleware('api')->group(function (): void {
    Route::post('/changelog/webhooks/github', GitHubWebhookController::class)->name('changelog.webhooks.github');
});
