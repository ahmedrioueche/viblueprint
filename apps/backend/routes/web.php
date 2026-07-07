<?php

use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\GitHubRepoAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::get('{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('oauth.redirect');
    Route::get('{provider}/callback', [SocialAuthController::class, 'callback'])->name('oauth.callback');
    Route::get('github/repos/redirect', [GitHubRepoAuthController::class, 'redirect'])->name('github.repos.redirect');
    Route::get('github/repos/callback', [GitHubRepoAuthController::class, 'callback'])->name('github.repos.callback');
});
