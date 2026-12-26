<?php

use Illuminate\Support\Facades\Route;
use Modules\Changelog\Http\Controllers\ChangelogController;

Route::middleware('web')->group(function (): void {
    Route::get('/changelog', [ChangelogController::class, 'index'])->name('changelog.index');
    Route::get('/changelog/{slug}', [ChangelogController::class, 'show'])->name('changelog.show');
});
