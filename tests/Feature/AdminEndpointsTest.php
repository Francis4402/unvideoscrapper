<?php

namespace Tests\Feature;

use App\Models\ScrapedVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function makeVideo(): ScrapedVideo
    {
        return ScrapedVideo::create([
            'title' => 'Protected Test Video',
            'source_url' => 'https://example.com/source/1',
            'video_url' => 'https://example.com/video.mp4',
        ]);
    }

    public function test_destructive_endpoints_are_disabled_when_no_token_is_configured(): void
    {
        config(['admin.token' => '']);
        $this->makeVideo();

        $this->post('/clear-all')->assertNotFound();

        $this->assertDatabaseCount('scraped_videos', 1);
    }

    public function test_clear_all_rejects_a_missing_or_wrong_token(): void
    {
        config(['admin.token' => 'super-secret']);
        $this->makeVideo();

        $this->post('/clear-all')->assertForbidden();
        $this->post('/clear-all', [], ['X-Admin-Token' => 'wrong'])->assertForbidden();
        $this->delete('/video/anything', [], ['X-Admin-Token' => 'wrong'])->assertForbidden();

        $this->assertDatabaseCount('scraped_videos', 1);
    }

    public function test_clear_all_works_with_the_admin_token(): void
    {
        config(['admin.token' => 'super-secret']);
        $this->makeVideo();

        $this->post('/clear-all', [], ['X-Admin-Token' => 'super-secret'])
            ->assertRedirect(route('home'));

        $this->assertDatabaseCount('scraped_videos', 0);
    }

    public function test_scrape_route_is_wired_and_imports_a_direct_video(): void
    {
        config(['admin.token' => 'super-secret']);

        $this->post('/scrape', ['url' => 'https://example.com/clip.mp4'], ['X-Admin-Token' => 'super-secret'])
            ->assertRedirect();

        $this->assertDatabaseHas('scraped_videos', [
            'video_url' => 'https://example.com/clip.mp4',
        ]);
    }

    public function test_canonical_and_legacy_sitemap_urls_both_respond(): void
    {
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/sitmap.xml')->assertOk();
    }

    public function test_image_proxy_refuses_internal_addresses(): void
    {
        foreach (['http://127.0.0.1/secret.png', 'http://localhost/x.png', 'http://169.254.169.254/latest/meta-data'] as $url) {
            $response = $this->get('/image-proxy?url=' . urlencode($url));

            $this->assertStringStartsWith('https://placehold.co/', $response->headers->get('Location') ?? '');
        }
    }
}
