<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VideoStreamController;
use App\Http\Controllers\WatchProgressController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Zmiana języka aplikacji (Wielojęzyczność)
|--------------------------------------------------------------------------
*/

Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

/*
|--------------------------------------------------------------------------
| Strona główna i kategorie (Faza 6)
|--------------------------------------------------------------------------
*/

Route::livewire('/', 'home.index')->name('home');
Route::livewire('/kategoria/{category:slug}', 'home.category')->name('categories.show');

/*
|--------------------------------------------------------------------------
| Playlisty
|--------------------------------------------------------------------------
*/

Route::livewire('/playlisty', 'playlist.index')->name('playlists.index');
Route::livewire('/playlista/{playlist}', 'playlist.show')->name('playlists.show');

/*
|--------------------------------------------------------------------------
| Filmy (Faza 5 i 7)
|--------------------------------------------------------------------------
*/

Route::livewire('/video/{video}', 'video.show')->name('videos.show');
Route::livewire('/embed/{video}', 'video.embed')
    ->name('videos.embed')
    ->withoutMiddleware([ValidateCsrfToken::class]);

/*
|--------------------------------------------------------------------------
| Strumieniowanie – każdy zasób przechodzi przez VideoPolicy (Faza 4)
|--------------------------------------------------------------------------
*/

Route::get('/stream/{video}/master.m3u8', [VideoStreamController::class, 'playlist'])
    ->name('videos.stream.playlist');
Route::get('/stream/{video}/video.mp4', [VideoStreamController::class, 'direct'])
    ->name('videos.stream.direct');
Route::get('/stream/{video}/{variant}/{file}', [VideoStreamController::class, 'streamFile'])
    ->name('videos.stream.file');
Route::get('/media/{video}/thumbnail', [VideoStreamController::class, 'thumbnail'])
    ->name('videos.stream.thumbnail');
Route::get('/media/{video}/napisy/{subtitle}', [VideoStreamController::class, 'subtitle'])
    ->name('videos.stream.subtitle');

/*
|--------------------------------------------------------------------------
| Postęp oglądania – lekki endpoint pingowany przez odtwarzacz (Faza 5)
|--------------------------------------------------------------------------
*/

Route::post('/video/{video}/postep', [WatchProgressController::class, 'store'])
    ->middleware('auth')
    ->name('videos.progress');

/*
|--------------------------------------------------------------------------
| Panel użytkownika
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::livewire('/dashboard', 'video.my-videos')->name('dashboard');
    Route::livewire('/wgraj', 'video.upload')->name('videos.upload');
    Route::livewire('/video/{video}/edytuj', 'video.edit')->name('videos.edit');
    Route::livewire('/video/{video}/rozdzialy', 'video.chapters')->name('videos.chapters');
    Route::livewire('/video/{video}/opisy', 'video.notes')->name('videos.notes');

    // Zarządzanie playlistami
    Route::livewire('/moje/playlisty', 'playlist.user-playlists')->name('playlists.user');
    Route::livewire('/playlisty/utworz', 'playlist.create')->name('playlists.create');
    Route::livewire('/playlista/{playlist}/edytuj', 'playlist.edit')->name('playlists.edit');

    Route::livewire('/moje/kategorie', 'home.category-preferences')->name('categories.preferences');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Panel administratora - odcinany na poziomie routingu (Gate access-admin)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'can:access-admin'])->group(function () {
    Route::livewire('/admin/filmy', 'admin.video-manager')->name('admin.videos');
    Route::livewire('/admin/uzytkownicy', 'admin.user-manager')->name('admin.users');
    Route::livewire('/admin/kategorie', 'admin.category-manager')->name('admin.categories');
});

require __DIR__.'/auth.php';
