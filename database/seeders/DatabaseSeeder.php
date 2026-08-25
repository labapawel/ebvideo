<?php

namespace Database\Seeders;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Models\Category;
use App\Models\Comment;
use App\Models\IpWhitelist;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoVote;
use App\Models\WatchHistory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // 1. Użytkownicy
        $admin = User::firstOrCreate(
            ['email' => 'admin@ebtech.pl'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('Haslo123!'),
                'email_verified_at' => now(),
            ]
        );

        $creator = User::firstOrCreate(
            ['email' => 'creator@mytube.local'],
            [
                'name' => 'Jan Twórca',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $viewer = User::firstOrCreate(
            ['email' => 'viewer@mytube.local'],
            [
                'name' => 'Anna Widz',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 2. IP Whitelist
        IpWhitelist::firstOrCreate(['ip_or_cidr' => '127.0.0.1'], ['label' => 'Localhost IPv4']);
        IpWhitelist::firstOrCreate(['ip_or_cidr' => '::1'], ['label' => 'Localhost IPv6']);
        IpWhitelist::firstOrCreate(['ip_or_cidr' => '192.168.1.0/24'], ['label' => 'Sieć lokalna biura']);
        IpWhitelist::firstOrCreate(['ip_or_cidr' => '10.0.0.0/8'], ['label' => 'VPN firmowy']);

        // 3. Kategorie
        $categoriesData = [
            ['name' => 'Technologia & IT', 'slug' => 'technologia-it', 'description' => 'Nowości, programowanie, sprzęt', 'order' => 1],
            ['name' => 'Gry & Gaming', 'slug' => 'gry-gaming', 'description' => 'Gameplaye, recenzje, e-sport', 'order' => 2],
            ['name' => 'Edukacja & Nauka', 'slug' => 'edukacja-nauka', 'description' => 'Tutoriale, wykłady, ciekawostki', 'order' => 3],
            ['name' => 'Muzyka', 'slug' => 'muzyka', 'description' => 'Koncerty, teledyski, sety DJ-skie', 'order' => 4],
            ['name' => 'Vlogi & Rozrywka', 'slug' => 'vlogi-rozrywka', 'description' => 'Codzienne życie i rozrywka', 'order' => 5],
        ];

        $categories = [];
        foreach ($categoriesData as $data) {
            $categories[$data['slug']] = Category::firstOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }

        // 4. Filmy
        $videosData = [
            [
                'title' => 'Wprowadzenie do HLS i FFmpeg w aplikacjach Laravel',
                'description' => 'Kompleksowy poradnik jak strumieniować wideo z użyciem adaptacyjnego bitrate.',
                'category_id' => $categories['technologia-it']->id,
                'user_id' => $creator->id,
                'visibility' => VideoVisibility::PUBLIC,
                'duration_seconds' => 754,
                'views_count' => 1420,
            ],
            [
                'title' => 'Architektura wewnętrzna i bezpieczeństwo API',
                'description' => 'Materiał szkoleniowy dostępny wyłącznie wewnątrz sieci firmowej.',
                'category_id' => $categories['technologia-it']->id,
                'user_id' => $admin->id,
                'visibility' => VideoVisibility::INTERNAL,
                'duration_seconds' => 1240,
                'views_count' => 85,
            ],
            [
                'title' => 'Prywatny materiał roboczy - montaż v2',
                'description' => 'Film dostępny tylko dla autora lub zalogowanych użytkowników z uprawnieniami.',
                'category_id' => $categories['vlogi-rozrywka']->id,
                'user_id' => $creator->id,
                'visibility' => VideoVisibility::PRIVATE,
                'duration_seconds' => 320,
                'views_count' => 12,
            ],
            [
                'title' => 'Mistrzostwa w Counter-Strike 2 - Finał',
                'description' => 'Najciekawsze momenty i akcje z wielkiego finału turnieju.',
                'category_id' => $categories['gry-gaming']->id,
                'user_id' => $viewer->id,
                'visibility' => VideoVisibility::PUBLIC,
                'duration_seconds' => 1845,
                'views_count' => 9840,
            ],
            [
                'title' => 'Jak działa kwantowy komputer? Przystępne wyjaśnienie',
                'description' => 'Kubity, splatanie i superpozycja wytłumaczone krok po kroku.',
                'category_id' => $categories['edukacja-nauka']->id,
                'user_id' => $admin->id,
                'visibility' => VideoVisibility::PUBLIC,
                'duration_seconds' => 912,
                'views_count' => 3450,
            ],
        ];

        foreach ($videosData as $data) {
            $uuid = (string) Str::uuid();
            $video = Video::firstOrCreate(
                ['title' => $data['title']],
                array_merge($data, [
                    'uuid' => $uuid,
                    'source_path' => "videos/{$uuid}/source.mp4",
                    'hls_path' => "videos/{$uuid}/master.m3u8",
                    'thumbnail_path' => null,
                    'processing_status' => VideoProcessingStatus::COMPLETED,
                ])
            );

            Comment::firstOrCreate([
                'video_id' => $video->id,
                'user_id' => $viewer->id,
                'body' => 'Świetny materiał! Bardzo przydatna wiedza.',
            ]);

            VideoVote::firstOrCreate([
                'video_id' => $video->id,
                'user_id' => $viewer->id,
                'type' => 'like',
            ]);

            WatchHistory::firstOrCreate([
                'video_id' => $video->id,
                'user_id' => $viewer->id,
            ], [
                'progress_seconds' => (int) ($video->duration_seconds * 0.45),
                'completed' => false,
                'last_watched_at' => now()->subHours(2),
            ]);
        }
    }
}
