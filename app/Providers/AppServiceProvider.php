<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Playlist;
use App\Models\User;
use App\Models\Video;
use App\Policies\CategoryPolicy;
use App\Policies\CommentPolicy;
use App\Policies\PlaylistPolicy;
use App\Policies\VideoPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Video::class, VideoPolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Playlist::class, PlaylistPolicy::class);

        // Jedno źródło prawdy o dostępie do panelu administratora: używane
        // przez middleware tras /admin/* oraz przez komponenty Livewire.
        Gate::define('access-admin', fn (?User $user) => $user !== null
            && ! $user->is_blocked
            && (bool) $user->is_admin);

        // Kategorie w sidebarze – jedno zapytanie na request, nie w widoku.
        // Wyświetlamy tylko kategorie, które zawierają widoczne dla danego użytkownika filmy.
        View::composer('layouts.partials.sidebar', function ($view) {
            $user = auth()->user();
            $view->with(
                'sidebarCategories',
                Category::query()
                    ->whereHas('videos', function ($query) use ($user) {
                        $query->visibleTo($user);
                    })
                    ->orderBy('order')
                    ->orderBy('name')
                    ->get()
            );
        });

        // Za reverse proxy linki muszą trzymać schemat z APP_URL (HLS i embed łamią się na mieszanym http/https).
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
