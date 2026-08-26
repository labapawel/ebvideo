<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Discord (jak i Safari oraz odtwarzacze mobilne) odtworzy materiał tylko
 * wtedy, gdy endpoint poprawnie odpowie na nagłówek Range.
 */
class VideoDirectStreamTest extends TestCase
{
    use RefreshDatabase;

    protected User $author;

    protected Category $category;

    protected string $body = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('media.disk', 'local'));

        $this->author = User::factory()->create();
        $this->category = Category::factory()->create(['slug' => 'filmy-testowe']);
    }

    private function makeVideoWithFile(array $attributes = []): Video
    {
        $video = Video::factory()->create(array_merge([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'mp4_path' => 'videos/sample/video.mp4',
        ], $attributes));

        Storage::disk(config('media.disk', 'local'))
            ->put('videos/sample/video.mp4', $this->body);

        return $video;
    }

    public function test_full_request_returns_whole_file(): void
    {
        $video = $this->makeVideoWithFile();

        $response = $this->get(route('videos.stream.direct', $video));

        $response->assertStatus(200);
        $response->assertHeader('Accept-Ranges', 'bytes');
        $this->assertSame($this->body, $response->streamedContent());
    }

    public function test_range_request_returns_partial_content(): void
    {
        $video = $this->makeVideoWithFile();

        $response = $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=0-3']);

        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 0-3/26');
        $this->assertSame('ABCD', $response->streamedContent());
    }

    public function test_open_ended_range_returns_rest_of_file(): void
    {
        $video = $this->makeVideoWithFile();

        $response = $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=20-']);

        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 20-25/26');
        $this->assertSame('UVWXYZ', $response->streamedContent());
    }

    public function test_unsatisfiable_range_returns_416(): void
    {
        $video = $this->makeVideoWithFile();

        $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=500-600'])
            ->assertStatus(416);
    }

    public function test_private_video_is_not_publicly_cacheable(): void
    {
        $video = $this->makeVideoWithFile(['visibility' => VideoVisibility::PRIVATE]);

        $response = $this->actingAs($this->author)
            ->get(route('videos.stream.direct', $video));

        $response->assertStatus(200);
        $this->assertStringNotContainsString('public', (string) $response->headers->get('Cache-Control'));
    }

    public function test_guest_cannot_stream_private_video(): void
    {
        $video = $this->makeVideoWithFile(['visibility' => VideoVisibility::PRIVATE]);

        $this->get(route('videos.stream.direct', $video))->assertStatus(403);
    }

    public function test_missing_mp4_returns_404(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'mp4_path' => null,
            'source_path' => 'videos/sample/source.mkv',
        ]);

        $this->get(route('videos.stream.direct', $video))->assertStatus(404);
    }

    public function test_mp4_source_is_served_when_transcode_not_ready(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'mp4_path' => null,
            'source_path' => 'videos/sample/source.mp4',
        ]);

        Storage::disk(config('media.disk', 'local'))
            ->put('videos/sample/source.mp4', $this->body);

        $this->get(route('videos.stream.direct', $video))->assertStatus(200);
    }

    public function test_non_public_video_does_not_advertise_player_meta(): void
    {
        $video = $this->makeVideoWithFile(['visibility' => VideoVisibility::PRIVATE]);

        $response = $this->actingAs($this->author)->get(route('videos.show', $video));

        $response->assertStatus(200);
        $response->assertDontSee('property="og:video"', false);
        $response->assertSee('name="twitter:card" content="summary_large_image"', false);
    }

    /**
     * Dyski zdalne (S3 itp.) nie maja lokalnej sciezki, wiec zakresy obsluguje
     * recznie rangedStream(). Podstawiamy adapter, ktorego path() zawodzi -
     * dzieki temu testy realnie wchodza w te galaz kodu.
     */
    private function forceRemoteDisk(): void
    {
        $diskName = config('media.disk', 'local');
        $real = Storage::disk($diskName);

        Storage::set($diskName, new class($real) extends FilesystemAdapter
        {
            public function __construct(private Filesystem $inner)
            {
                parent::__construct($inner->getDriver(), $inner->getAdapter(), $inner->getConfig());
            }

            public function path($path): string
            {
                throw new \RuntimeException('Dysk zdalny nie udostepnia sciezki lokalnej.');
            }
        });
    }

    public function test_remote_disk_full_request_returns_whole_file(): void
    {
        $video = $this->makeVideoWithFile();
        $this->forceRemoteDisk();

        $response = $this->get(route('videos.stream.direct', $video));

        $response->assertStatus(200);
        $response->assertHeader('Accept-Ranges', 'bytes');
        $this->assertSame($this->body, $response->streamedContent());
    }

    public function test_remote_disk_range_request_returns_partial_content(): void
    {
        $video = $this->makeVideoWithFile();
        $this->forceRemoteDisk();

        $response = $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=4-9']);

        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 4-9/26');
        $this->assertSame('EFGHIJ', $response->streamedContent());
    }

    public function test_remote_disk_suffix_range_returns_tail(): void
    {
        $video = $this->makeVideoWithFile();
        $this->forceRemoteDisk();

        $response = $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=-4']);

        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 22-25/26');
        $this->assertSame('WXYZ', $response->streamedContent());
    }

    public function test_remote_disk_open_ended_range(): void
    {
        $video = $this->makeVideoWithFile();
        $this->forceRemoteDisk();

        $response = $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=24-']);

        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 24-25/26');
        $this->assertSame('YZ', $response->streamedContent());
    }

    public function test_remote_disk_range_beyond_end_is_clamped(): void
    {
        $video = $this->makeVideoWithFile();
        $this->forceRemoteDisk();

        // Klient prosi o wiecej niz plik ma - oddajemy to, co istnieje.
        $response = $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=20-999']);

        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 20-25/26');
        $this->assertSame('UVWXYZ', $response->streamedContent());
    }

    public function test_remote_disk_unsatisfiable_range_returns_416(): void
    {
        $video = $this->makeVideoWithFile();
        $this->forceRemoteDisk();

        $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=500-600'])
            ->assertStatus(416);
    }

    public function test_remote_disk_malformed_range_falls_back_to_full_response(): void
    {
        $video = $this->makeVideoWithFile();
        $this->forceRemoteDisk();

        foreach (['bytes=abc-def', 'items=0-5', 'bytes=0-1,5-9', 'garbage'] as $header) {
            $response = $this->get(route('videos.stream.direct', $video), ['Range' => $header]);

            $response->assertStatus(200);
            $this->assertSame($this->body, $response->streamedContent(), "Naglowek: {$header}");
        }
    }

    public function test_remote_disk_guest_cannot_stream_private_video(): void
    {
        $video = $this->makeVideoWithFile(['visibility' => VideoVisibility::PRIVATE]);
        $this->forceRemoteDisk();

        $this->get(route('videos.stream.direct', $video), ['Range' => 'bytes=0-3'])
            ->assertStatus(403);
    }
}
