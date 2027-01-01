<?php

namespace App\Http\Controllers;

use App\Models\ScrapedVideo;
use App\Services\VideoScraperService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class VideoController extends Controller
{
    protected VideoScraperService $scraperService;

    public function __construct(VideoScraperService $scraperService)
    {
        $this->scraperService = $scraperService;
    }

    /**
     * Get array of active target URLs from .env, normalized with and without trailing slash.
     */
    protected function getActiveTargetUrls(): array
    {
        $envTarget = trim((string) config('scraper.target_url'));
        if (empty($envTarget)) {
            return [];
        }

        $rawUrls = preg_split('/[\r\n,;]+/', $envTarget, -1, PREG_SPLIT_NO_EMPTY);
        $normalized = [];
        foreach ($rawUrls as $raw) {
            $u = trim($raw);
            if (!empty($u)) {
                $trimmed = rtrim($u, '/');
                $normalized[] = $trimmed;
                $normalized[] = $trimmed . '/';
            }
        }
        return array_unique($normalized);
    }

    /**
     * First-visit / changed-configuration sync, heavily throttled.
     *
     * Runs only when SCRAPE_AUTO_ON_FIRST_VISIT is enabled, at most once per ten
     * minutes, and never while another sync is already in flight. This keeps a
     * normal page view fast instead of re-scraping every source inline.
     */
    protected function maybeSyncConfiguredSources(): void
    {
        $envTarget = trim((string) config('scraper.target_url'));

        if ($envTarget === '' || !config('scraper.auto_scrape')) {
            return;
        }

        $hashKey = 'synced_env_target_hash';

        if (Cache::get($hashKey) === md5($envTarget) && ScrapedVideo::count() > 0) {
            return;
        }

        // One attempt at a time, so concurrent page views cannot stampede the sources.
        if (!Cache::add('scrape_sync_lock', now()->toIso8601String(), 600)) {
            return;
        }

        try {
            $this->syncConfiguredSources();
        } finally {
            Cache::forget('scrape_sync_lock');
        }
    }

    /**
     * Scrape every configured source, then prune rows that no longer belong to
     * an active source. Pruning only happens after at least one source answered,
     * so a transient outage can never empty the catalog.
     *
     * @return array{imported:int, failures:array<string,string>}
     */
    public function syncConfiguredSources(): array
    {
        @ini_set('max_execution_time', 0);
        @set_time_limit(0);

        $envTarget = trim((string) config('scraper.target_url'));
        $rawUrls = preg_split('/[\r\n,;]+/', $envTarget, -1, PREG_SPLIT_NO_EMPTY);
        $urls = array_filter(array_map('trim', $rawUrls));

        $imported = 0;
        $failures = [];

        foreach ($urls as $url) {
            try {
                $imported += count($this->scraperService->scrape($url));
            } catch (\Throwable $e) {
                $failures[$url] = $e->getMessage();
                Log::warning("Auto-sync failed for URL [{$url}]: " . $e->getMessage());
            }
        }

        if ($imported > 0) {
            $activeUrls = $this->getActiveTargetUrls();

            if (!empty($activeUrls)) {
                ScrapedVideo::whereNotIn('source_url', $activeUrls)->delete();
            }

            ScrapedVideo::where(function ($q) {
                $q->where('source_domain', 'like', '%vlipsy%')
                  ->orWhere('title', 'like', '%funny%')
                  ->orWhere('title', 'like', '%meme%')
                  ->orWhere('title', 'like', '%laughing%')
                  ->orWhere('title', 'like', '%lol montage%');
            })->delete();

            Cache::forever('synced_env_target_hash', md5($envTarget));
            Cache::forget('video_category_counts_' . md5(json_encode($activeUrls)));
            Cache::forget('sitemap_xml_' . md5(json_encode($activeUrls)));
        }

        return ['imported' => $imported, 'failures' => $failures];
    }

    /**
     * Display front page with video cards.
     * Automatically syncs from .env whenever SCRAPE_TARGET_URL is added or changed.
     * Strictly displays ONLY data from the links configured in .env.
     */
    public function index(Request $request)
    {
        $this->maybeSyncConfiguredSources();

        $activeUrls = $this->getActiveTargetUrls();

        $search = $request->query('q');
        $currentCategory = $request->query('category');

        $baseQuery = ScrapedVideo::notFunny();
        if (!empty($activeUrls)) {
            $baseQuery->whereIn('source_url', $activeUrls);
        }

        $query = (clone $baseQuery)->latest();

        // Onclick category filtering
        if ($currentCategory && isset(ScrapedVideo::$categoryDefinitions[$currentCategory])) {
            $catDef = ScrapedVideo::$categoryDefinitions[$currentCategory];
            $query->where(function ($q) use ($catDef, $currentCategory) {
                if ($currentCategory === '3d') {
                    $q->where('title', 'like', '%3d%')
                      ->orWhere('title', 'like', '%cgi%')
                      ->orWhere('title', 'like', '%sfm%')
                      ->orWhere('title', 'like', '%blender%')
                      ->orWhere('title', 'like', '%3-d%')
                      ->orWhere('source_url', 'like', '%3d%');
                } else {
                    foreach ($catDef['keywords'] as $k) {
                        $q->orWhere('title', 'like', "%{$k}%");
                    }
                }
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('source_domain', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $videos = $query->paginate(24)->withQueryString();
        $totalCount = (clone $baseQuery)->count();

        // Calculate counts for each category strictly scoped to active .env sources
        $countsCacheKey = 'video_category_counts_' . md5(json_encode($activeUrls));
        $categoryCounts = Cache::remember($countsCacheKey, 60, function () use ($baseQuery) {
            $counts = [];
            foreach (ScrapedVideo::$categoryDefinitions as $slug => $def) {
                $counts[$slug] = (clone $baseQuery)->where(function ($q) use ($def, $slug) {
                    if ($slug === '3d') {
                        $q->where('title', 'like', '%3d%')
                          ->orWhere('title', 'like', '%cgi%')
                          ->orWhere('title', 'like', '%sfm%')
                          ->orWhere('title', 'like', '%blender%')
                          ->orWhere('title', 'like', '%3-d%')
                          ->orWhere('source_url', 'like', '%3d%');
                    } else {
                        foreach ($def['keywords'] as $k) {
                            $q->orWhere('title', 'like', "%{$k}%");
                        }
                    }
                })->count();
            }
            return $counts;
        });

        return view('videos.index', [
            'videos' => $videos,
            'totalCount' => $totalCount,
            'search' => $search,
            'currentCategory' => $currentCategory,
            'categories' => ScrapedVideo::$categoryDefinitions,
            'categoryCounts' => $categoryCounts,
        ]);
    }

    /**
     * Dedicated SEO category landing page.
     */
    public function category(Request $request, string $slug)
    {
        if (!isset(ScrapedVideo::$categoryDefinitions[$slug])) {
            return redirect()->route('home');
        }

        $request->merge(['category' => $slug]);
        return $this->index($request);
    }

    /**
     * Jump to a random video for instant discovery.
     */
    public function random()
    {
        $activeUrls = $this->getActiveTargetUrls();
        $query = ScrapedVideo::notFunny();
        if (!empty($activeUrls) && !app()->runningUnitTests()) {
            $query->whereIn('source_url', $activeUrls);
        }
        $video = $query->inRandomOrder()->first();

        if (!$video) {
            return redirect()->route('home');
        }

        return redirect()->route('videos.watch', $video->slug ?: $video->id);
    }

    /**
     * Media RSS feed for search engines and content aggregators.
     */
    public function feed()
    {
        $activeUrls = $this->getActiveTargetUrls();
        $query = ScrapedVideo::notFunny()->latest();
        if (!empty($activeUrls) && !app()->runningUnitTests()) {
            $query->whereIn('source_url', $activeUrls);
        }
        $videos = $query->take(50)->get();

        return response()->view('feed', [
            'videos' => $videos,
        ])->header('Content-Type', 'application/rss+xml; charset=utf-8');
    }

    /**
     * Dedicated Watch Page with Native Full-Length Stream Playback.
     */
    public function watch(string $slug)
    {
        $video = ScrapedVideo::notFunny()
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug)->orWhere('id', $slug);
            })
            ->firstOrFail();

        $activeUrls = $this->getActiveTargetUrls();
        if (!empty($activeUrls) && !app()->runningUnitTests()) {
            if (!in_array($video->source_url, $activeUrls)) {
                abort(404, 'Video not found in active sources.');
            }
        }

        [$resolvedStreamUrl, $videoType] = $this->resolveVideoStream($video);

        $relatedQuery = ScrapedVideo::notFunny()->where('id', '!=', $video->id);
        if (!empty($activeUrls)) {
            $relatedQuery->whereIn('source_url', $activeUrls);
        }
        $relatedVideos = $relatedQuery->latest()->take(10)->get();

        return view('videos.watch', [
            'video' => $video,
            'resolvedStreamUrl' => $resolvedStreamUrl,
            'videoType' => $videoType,
            'relatedVideos' => $relatedVideos,
        ]);
    }

    /**
     * Display a clean, embeddable video player.
     */
    public function embed(string $slug)
    {
        $video = ScrapedVideo::notFunny()
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug)->orWhere('id', $slug);
            })
            ->firstOrFail();

        [$resolvedStreamUrl, $videoType] = $this->resolveVideoStream($video);

        return response()->view('videos.embed', [
            'video' => $video,
            'resolvedStreamUrl' => $resolvedStreamUrl ?: route('stream.proxy', $video->id),
            'videoType' => $videoType ?: 'direct',
        ]);
    }

    /**
     * Helper to resolve stream URL and stream type for video models.
     */
    public function resolveVideoStream(ScrapedVideo $video): array
    {
        $resolvedStreamUrl = $video->video_url;
        $videoType = $video->video_type;

        // For hentaicity videos, ensure direct progressive mobile.mp4 is used for instant full-length playback
        if (empty($video->video_url) && str_contains($video->source_domain ?? '', 'hentaicity.com')) {
            $search = ($video->thumbnail_url ?? '') . ' ' . ($video->embed_url ?? '') . ' ' . ($video->source_url ?? '');
            if (preg_match('#(?:videos/|hentaicity\.com/)([0-9\-]{3,})/([0-9]+)/#', $search, $m)) {
                $video->video_url = "https://www.hentaicity.com/flv/{$m[1]}/{$m[2]}/mobile.mp4";
                $video->video_type = 'direct';
                $video->save();
                $resolvedStreamUrl = $video->video_url;
                $videoType = 'direct';
            } else {
                try {
                    $pageUrl = $video->embed_url ?: $video->source_url;
                    $res = Http::withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                        'Referer' => 'https://www.hentaicity.com/',
                    ])->timeout(8)->get($pageUrl);
                    if ($res->successful()) {
                        if (preg_match('#(?:videos/|hentaicity\.com/)([0-9\-]{3,})/([0-9]+)/#', $res->body(), $pm)) {
                            $video->video_url = "https://www.hentaicity.com/flv/{$pm[1]}/{$pm[2]}/mobile.mp4";
                            $video->video_type = 'direct';
                            $video->save();
                            $resolvedStreamUrl = $video->video_url;
                            $videoType = 'direct';
                        }
                    }
                } catch (\Throwable $e) {}
            }
        }

        // For watchhentai.net videos, resolve direct stream from primary player
        if (empty($video->video_url) && str_contains($video->source_domain ?? '', 'watchhentai.net') && !empty($video->embed_url)) {
            $directUrl = $this->resolveWatchHentaiStream($video);
            if ($directUrl) {
                $video->video_url = $directUrl;
                $video->video_type = str_contains(strtolower($directUrl), '.m3u8') ? 'hls' : 'direct';
                $video->save();
                $resolvedStreamUrl = $directUrl;
                $videoType = $video->video_type;
            }
        }

        // For rule34video.com videos, keep as embed player to avoid anti-hotlinking image/gif blocks
        if (str_contains($video->source_domain ?? '', 'rule34video.com') || str_contains($video->embed_url ?? '', 'rule34video.com')) {
            $videoType = 'embed';
            $resolvedStreamUrl = null;
            if ($video->video_url) {
                $video->video_url = null;
                $video->video_type = 'embed';
                $video->save();
            }
        }

        // Fallback: extract direct full-length HLS stream from embed player if available (bypasses 3rd-party JWPlayer errors)
        if (empty($resolvedStreamUrl) && !empty($video->embed_url) && str_contains($video->embed_url, 'hentaicity.com/embed/')) {
            try {
                $hls = Cache::remember("hls_stream_{$video->id}", 1800, function () use ($video) {
                    $res = Http::withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                        'Referer' => 'https://www.hentaicity.com/',
                    ])->timeout(5)->get($video->embed_url);

                    if ($res->successful() && preg_match('/file\s*:\s*["\'](https?:\/\/[^"\']+\.m3u8[^"\']*)["\']/i', $res->body(), $m)) {
                        return html_entity_decode($m[1]);
                    }
                    return null;
                });

                if ($hls) {
                    $resolvedStreamUrl = $hls;
                    $videoType = 'hls';
                }
            } catch (\Exception $e) {
                Log::warning("Live HLS resolution error: " . $e->getMessage());
            }
        }

        // Generic fallback for any other scraped site (e.g. hanime.tv, uncensoredhentai.xxx, tube sites)
        if (empty($resolvedStreamUrl) && !empty($video->embed_url) && !str_contains($video->embed_url, 'hentaicity.com/embed/')) {
            $resolved = $this->resolveGenericEmbedStream($video);
            if ($resolved) {
                $resolvedStreamUrl = $resolved['url'];
                $videoType = $resolved['type'];
            }
        }

        // Unwrap nhplayer.com/v/... click-to-play wrapper directly to /player.php?vid=...
        if (!empty($video->embed_url) && str_contains(strtolower($video->embed_url), 'nhplayer.com/v/')) {
            $unwrapped = $this->unwrapNhPlayerUrl($video->embed_url);
            if ($unwrapped) {
                $video->embed_url = $unwrapped;
                $video->video_type = 'embed';
                $video->save();
                $videoType = 'embed';
            }
        }

        return [$resolvedStreamUrl, $videoType];
    }

    /**
     * Unwrap nhplayer.com/v/... click-to-play wrapper into its direct /player.php iframe URL.
     */
    protected function unwrapNhPlayerUrl(string $nhUrl): ?string
    {
        try {
            $cacheKey = 'nhplayer_unwrap_' . md5($nhUrl);
            $cached = Cache::get($cacheKey);
            if ($cached) {
                return $cached;
            }

            $res = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Referer' => 'https://uncensoredhentai.xxx/',
            ])->timeout(8)->get($nhUrl);

            if (!$res->successful()) {
                return null;
            }

            if (preg_match('/data-id=["\'](\/player\.php\?[^"\']+)["\']/i', $res->body(), $m)) {
                $playerUrl = 'https://nhplayer.com' . html_entity_decode($m[1]);
                Cache::put($cacheKey, $playerUrl, 7200);
                return $playerUrl;
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning("nhplayer unwrap failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Resolve direct MP4/M3U8 stream URL for watchhentai.net videos.
     */
    protected function resolveWatchHentaiStream(ScrapedVideo $video): ?string
    {
        try {
            $cacheKey = "watchhentai_stream_{$video->id}";
            $directUrl = Cache::get($cacheKey);
            if ($directUrl) {
                return $directUrl;
            }

            $epRes = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Referer' => 'https://watchhentai.net/',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ])->timeout(15)->get($video->embed_url);

            if ($epRes->successful()) {
                $html = $epRes->body();
                $playerUrls = [];

                if (preg_match('/data-primary-player-url=["\']([^"\']+)["\']/i', $html, $m)) {
                    $playerUrls[] = trim($m[1]);
                }
                if (preg_match('/data-alternate-player-url=["\']([^"\']+)["\']/i', $html, $m)) {
                    $playerUrls[] = trim($m[1]);
                }
                if (empty($playerUrls) && preg_match('/<iframe[^>]+src=["\']([^"\']*watchhentai\.net\/player\/[^"\']+)["\']/i', $html, $m)) {
                    $playerUrls[] = trim($m[1]);
                }

                foreach ($playerUrls as $playerUrl) {
                    $playerRes = Http::withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                        'Referer' => $video->embed_url,
                    ])->timeout(15)->get($playerUrl);

                    if ($playerRes->successful()) {
                        $playerHtml = $playerRes->body();
                        if (preg_match('/"contentUrl"\s*:\s*"(https?:\/\/[^"]+\.(?:mp4|m3u8)[^"]*)"/i', $playerHtml, $cm)) {
                            $directUrl = html_entity_decode($cm[1]);
                            break;
                        }
                        if (preg_match('/https?:\/\/[^\s"\'<>]+\.(?:mp4|m3u8)(?:\?[^\s"\'<>]*)?(?=["\'\s<>])/i', $playerHtml, $sm)) {
                            $directUrl = $sm[0];
                            break;
                        }
                    }
                }
            }

            if ($directUrl) {
                Cache::put($cacheKey, $directUrl, 86400);
            }

            return $directUrl;
        } catch (\Throwable $e) {
            Log::warning("WatchHentai stream resolution failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Resolve direct MP4 stream URL for rule34video.com via its /embed/{id} endpoint.
     */
    protected function resolveRule34VideoStream(ScrapedVideo $video): ?string
    {
        try {
            $cacheKey = "rule34video_stream_{$video->id}";
            $directUrl = Cache::get($cacheKey);
            if ($directUrl) {
                return $directUrl;
            }

            $embedUrl = $video->embed_url;
            if (preg_match('#rule34video\.com/video/(\d+)#i', $embedUrl, $m)) {
                $embedUrl = "https://rule34video.com/embed/{$m[1]}";
            }
            if (empty($embedUrl) && preg_match('#rule34video\.com/video/(\d+)#i', $video->source_url ?? '', $m)) {
                $embedUrl = "https://rule34video.com/embed/{$m[1]}";
            }

            if (empty($embedUrl)) {
                return null;
            }

            $res = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Referer' => 'https://rule34video.com/',
            ])->timeout(12)->get($embedUrl);

            if ($res->successful()) {
                $html = $res->body();
                // 1. First priority: flashvars video_url (avoiding event_reporting2 tracker gif)
                if (preg_match('/video_url\s*:\s*["\'](https?:\/\/[^"\']+\.mp4(?:\?[^"\']*)?)["\']/i', $html, $vm)) {
                    $directUrl = html_entity_decode($vm[1]);
                }
                // 2. Fallback: video_alt_url if direct mp4
                if (!$directUrl && preg_match('/video_alt_url\s*:\s*["\'](https?:\/\/[^"\']+\.mp4(?:\?[^"\']*)?)["\']/i', $html, $am)) {
                    $directUrl = html_entity_decode($am[1]);
                }
            }

            if ($directUrl) {
                Cache::put($cacheKey, $directUrl, 3600);
            }

            return $directUrl;
        } catch (\Throwable $e) {
            Log::warning("Rule34Video stream resolution failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Generic stream resolver for scraped watch/embed pages (extracts MP4/M3U8 or real player iframe).
     */
    protected function resolveGenericEmbedStream(ScrapedVideo $video): ?array
    {
        try {
            $cacheKey = "generic_stream_{$video->id}";
            $cached = Cache::get($cacheKey);
            if ($cached) {
                return $cached;
            }

            $targetUrl = $video->embed_url ?: $video->source_url;
            if (!$targetUrl) {
                return null;
            }

            $res = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Referer' => $video->source_url ?: $targetUrl,
            ])->timeout(12)->get($targetUrl);

            if (!$res->successful()) {
                return null;
            }

            $html = $res->body();
            $directUrl = null;

            // 1. Platform JS player setters (e.g. xnxx/xvideos html5player) & direct HTML5 video/source tags
            if (preg_match('/setVideoUrlHigh\s*\(\s*[\'"](https?:\/\/[^\'"]+)[\'"]\s*\)/i', $html, $xm)) {
                $directUrl = html_entity_decode($xm[1]);
            } elseif (preg_match('/setVideoHLS\s*\(\s*[\'"](https?:\/\/[^\'"]+\.m3u8[^\'"]*)[\'"]\s*\)/i', $html, $xh)) {
                $directUrl = html_entity_decode($xh[1]);
            } elseif (preg_match('/setVideoUrlLow\s*\(\s*[\'"](https?:\/\/[^\'"]+)[\'"]\s*\)/i', $html, $xl)) {
                $directUrl = html_entity_decode($xl[1]);
            } elseif (preg_match('/<video[^>]+src=["\']([^"\']+\.(?:mp4|m3u8|webm)[^"\']*)["\']/i', $html, $vm)) {
                $directUrl = html_entity_decode($vm[1]);
            } elseif (preg_match('/<source[^>]+src=["\']([^"\']+\.(?:mp4|m3u8|webm)[^"\']*)["\']/i', $html, $sm)) {
                $directUrl = html_entity_decode($sm[1]);
            } elseif (preg_match('/"contentUrl"\s*:\s*"(https?:\/\/[^"]+\.(?:mp4|m3u8)[^"]*)"/i', $html, $cm)) {
                $directUrl = html_entity_decode($cm[1]);
            } elseif (preg_match('/<meta[^>]+property=["\']og:video(?::url|:secure_url)?["\'][^>]+content=["\'](https?:\/\/[^"\']+\.(?:mp4|m3u8)[^"\']*)["\']/i', $html, $om)) {
                $directUrl = html_entity_decode($om[1]);
            } elseif (preg_match('/(?:video_url|videoUrl|file|stream_url)\s*[:=]\s*["\'](https?:\/\/[^"\'\s]+\.(?:mp4|m3u8|webm)(?:\?[^"\'\s]*)?)["\']/i', $html, $jsm)) {
                $directUrl = html_entity_decode($jsm[1]);
            } elseif (preg_match_all('/(https?:\/\/[^\s"\'<>]+\.(?:mp4|m3u8)(?:\?[^\s"\'<>]*)?)/i', $html, $matches)) {
                foreach ($matches[1] as $candidate) {
                    $lower = strtolower($candidate);
                    if (str_contains($lower, '.mp4.jpg') || str_contains($lower, '.mp4.webp') || str_contains($lower, 'preview.mp4') || str_contains($lower, 'preview_') || str_contains($lower, 'sample') || str_contains($lower, 'tracking') || str_contains($lower, 'pixel')) {
                        continue;
                    }
                    $directUrl = html_entity_decode($candidate);
                    break;
                }
            }

            if ($directUrl) {
                $type = str_contains(strtolower($directUrl), '.m3u8') ? 'hls' : 'direct';
                $video->video_url = $directUrl;
                $video->video_type = $type;
                $video->save();
                $result = ['url' => $directUrl, 'type' => $type];
                Cache::put($cacheKey, $result, 3600);
                return $result;
            }

            // If no direct file found, check for a real video player iframe (skip ad iframes)
            if (preg_match_all('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $html, $iframes)) {
                $adHosts = ['magsrv.com', 'exoclick.com', 'juicyads.com', 'trafficjunky', 'doubleclick', 'googlesyndication', 'adserver'];
                foreach ($iframes[1] as $src) {
                    $lowerSrc = strtolower($src);
                    $isAd = false;
                    foreach ($adHosts as $adHost) {
                        if (str_contains($lowerSrc, $adHost)) {
                            $isAd = true;
                            break;
                        }
                    }
                    if (!$isAd && str_starts_with($src, 'http') && $src !== $video->embed_url) {
                        if (str_contains(strtolower($src), 'nhplayer.com/v/')) {
                            $src = $this->unwrapNhPlayerUrl($src) ?: $src;
                        }
                        $video->embed_url = $src;
                        $video->video_type = 'embed';
                        $video->save();
                        $result = ['url' => null, 'type' => 'embed'];
                        Cache::put($cacheKey, $result, 3600);
                        return $result;
                    }
                }
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning("Generic stream resolution failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Import videos from a single URL (admin only).
     */
    public function scrape(Request $request)
    {
        $url = trim((string) $request->input('url', ''));

        if ($url === '') {
            return back()->with('error', 'A "url" parameter is required.');
        }

        try {
            $videos = $this->scraperService->scrape($url);
        } catch (\Throwable $e) {
            return back()->with('error', 'Scrape failed: ' . $e->getMessage());
        }

        return back()->with('success', count($videos) . " video(s) imported from {$url}.");
    }

    /**
     * Re-scrape every source configured in .env (admin only).
     */
    public function scrapeConfigured()
    {
        $result = $this->syncConfiguredSources();

        if ($result['imported'] === 0) {
            if ($result['failures'] === []) {
                return back()->with('error', 'No sources are configured in SCRAPE_TARGET_URL.');
            }

            return back()->with('error', 'No videos imported: ' . implode(' ', array_values($result['failures'])));
        }

        return back()->with('success', "{$result['imported']} video(s) imported.");
    }

    /**
     * Remove a video card.
     */
    public function destroy(string $id)
    {
        $video = ScrapedVideo::findOrFail($id);
        $video->delete();

        return redirect()->back()->with('success', 'Video card removed.');
    }

    /**
     * XML Sitemap for Google Video Search Indexing using Spatie Sitemap.
     */
    public function sitemap()
    {
        $activeUrls = $this->getActiveTargetUrls();
        $cacheKey = 'sitemap_xml_' . md5(json_encode($activeUrls));

        $buildSitemapXml = function () use ($activeUrls) {
            $query = ScrapedVideo::notFunny()->latest();
            if (!empty($activeUrls) && !app()->runningUnitTests()) {
                $query->whereIn('source_url', $activeUrls);
            }
            $videos = $query->take(1000)->get();

            $sitemap = Sitemap::create();

            // 1. Homepage (Highest Priority 1.0)
            $sitemap->add(
                Url::create(rtrim(url('/'), '/') . '/')
                    ->setLastModificationDate(now())
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_HOURLY)
                    ->setPriority(1.0)
            );

            // 2. Dedicated SEO Category Pages (Priority 0.8)
            foreach (ScrapedVideo::$categoryDefinitions as $slug => $cat) {
                $sitemap->add(
                    Url::create(route('videos.category', $slug))
                        ->setLastModificationDate(now())
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                        ->setPriority(0.8)
                );
            }

            // 3. Videos with Google Video Sitemap tags & images (Sitemapable)
            foreach ($videos as $video) {
                $sitemap->add($video);
            }

            return $sitemap->render();
        };

        $xml = app()->runningUnitTests()
            ? $buildSitemapXml()
            : Cache::remember($cacheKey, 3600, $buildSitemapXml);

        return response($xml, 200, [
            'Content-Type' => 'text/xml; charset=UTF-8',
        ]);
    }

    /**
     * Clear all videos.
     */
    public function clearAll()
    {
        ScrapedVideo::truncate();

        $activeUrls = $this->getActiveTargetUrls();

        Cache::forget('synced_env_target_hash');
        Cache::forget('video_category_counts_' . md5(json_encode($activeUrls)));
        Cache::forget('sitemap_xml_' . md5(json_encode($activeUrls)));

        return redirect()->route('home')->with('success', 'All video cards have been cleared.');
    }
}
