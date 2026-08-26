<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Backfill slugów uruchamia się na produkcyjnej bazie z istniejącymi filmami –
 * ten test odtwarza dokładnie ten scenariusz: kolumna jest dokładana do tabeli,
 * w której już są wiersze (w tym o powtarzających się tytułach).
 */
class VideoSlugBackfillTest extends TestCase
{
    use RefreshDatabase;

    private string $migration = __DIR__.'/../../database/migrations/2026_08_25_110000_add_slug_to_videos_table.php';

    public function test_backfill_assigns_unique_slugs_to_existing_rows(): void
    {
        $migration = require $this->migration;

        // Cofamy się do stanu sprzed wprowadzenia slugów.
        $migration->down();

        $this->assertFalse(Schema::hasColumn('videos', 'slug'));

        $userId = DB::table('users')->insertGetId([
            'name' => 'Autor',
            'email' => 'autor@example.test',
            'password' => bcrypt('secret'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $titles = ['Wakacje w Grecji', 'Wakacje w Grecji', 'Wakacje w Grecji', 'Zażółć gęślą jaźń', '???'];

        foreach ($titles as $i => $title) {
            DB::table('videos')->insert([
                'uuid' => "0000000{$i}-aaaa-bbbb-cccc-00000000000{$i}",
                'user_id' => $userId,
                'title' => $title,
                'visibility' => 'public',
                'processing_status' => 'completed',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Uruchamiamy migrację ponownie – tym razem na zapełnionej tabeli.
        $migration->up();

        $slugs = DB::table('videos')->orderBy('id')->pluck('slug')->all();

        $this->assertCount(5, $slugs);
        $this->assertNotContains(null, $slugs, 'Każdy istniejący film musi dostać slug.');
        $this->assertSame($slugs, array_unique($slugs), 'Slugi muszą być unikalne.');

        $this->assertSame('wakacje-w-grecji', $slugs[0]);
        $this->assertSame('wakacje-w-grecji-2', $slugs[1]);
        $this->assertSame('wakacje-w-grecji-3', $slugs[2]);
        $this->assertSame('zazolc-gesla-jazn', $slugs[3]);
        $this->assertStringStartsWith('film-', $slugs[4]);
    }
}
