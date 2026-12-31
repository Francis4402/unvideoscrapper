<?php

namespace Tests\Feature;

use App\Models\ScrapedVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScraperResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_scraped_videos_have_valid_player_attributes(): void
    {
        $v1 = ScrapedVideo::create([
            'source_url' => 'https://www.hentaicity.com/videos/123/test-video',
            'source_domain' => 'www.hentaicity.com',
            'title' => 'Test Video 1',
            'video_url' => 'https://www.hentaicity.com/flv/0807/38331/mobile.mp4',
            'video_type' => 'direct',
        ]);

        $v2 = ScrapedVideo::create([
            'source_url' => 'https://rule34video.com/video/12345/',
            'source_domain' => 'rule34video.com',
            'title' => 'Test Video 2',
            'embed_url' => 'https://rule34video.com/embed/12345',
            'video_type' => 'embed',
        ]);

        $videos = [$v1, $v2];

        foreach ($videos as $video) {
            $this->assertNotEmpty($video->title);
            $this->assertNotEmpty($video->slug);

            // Test watch route
            $response = $this->get('/watch/' . $video->slug);
            $response->assertStatus(200);

            // Test embed route
            $embedResponse = $this->get('/embed/' . $video->slug);
            $embedResponse->assertStatus(200);
        }
    }
}
