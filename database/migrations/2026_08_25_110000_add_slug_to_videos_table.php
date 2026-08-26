<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('title');
        });

        // Backfill: istniejące filmy dostają slug z tytułu, z zachowaniem unikalności.
        $used = [];

        DB::table('videos')->orderBy('id')->select('id', 'title', 'uuid')->chunkById(200, function ($videos) use (&$used) {
            foreach ($videos as $video) {
                $base = Str::slug((string) $video->title);

                if ($base === '') {
                    $base = 'film-'.substr((string) $video->uuid, 0, 8);
                }

                $slug = $base;
                $suffix = 2;

                while (isset($used[$slug])) {
                    $slug = $base.'-'.$suffix++;
                }

                $used[$slug] = true;

                DB::table('videos')->where('id', $video->id)->update(['slug' => $slug]);
            }
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
