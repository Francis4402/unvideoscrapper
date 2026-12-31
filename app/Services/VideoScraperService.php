<?php

namespace App\Services;

use App\Models\ScrapedVideo;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\DomCrawler\Crawler;

class VideoScraperService
{
    protected string $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';

    /**
     * Scrape videos from the provided URL.
     *
     * @param string $url
     * @return array<ScrapedVideo>
     */
    public function scrape(string $url): array
    {
        @ini_set('max_execution_time', 0);
        @set_time_limit(0);

        $url = trim($url);
        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . $url;
        }

        $parsedUrl = parse_url($url);
        $domain = $parsedUrl['host'] ?? 'unknown';

        // 1. Check if the URL is directly a video file
        if ($this->isDirectVideoUrl($url)) {
            $video = $this->createFromDirectLink($url, $domain);
            return [$video];
        }

        // 2. Fetch the webpage content
        try {
            $response = Http::withHeaders([
                'User-Agent' => $this->userAgent,
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
                'Referer' => $url,
            ])
            ->timeout(20)
            ->get($url);

            if (!$response->successful()) {
                throw new \Exception("Failed to fetch page. HTTP status code: " . $response->status());
            }

            $html = $response->body();
        } catch (\Exception $e) {
            Log::error("Scraper fetch error for {$url}: " . $e->getMessage());
            throw new \Exception("Unable to access website: " . $e->getMessage());
        }

        $crawler = new Crawler($html, $url);
        $foundVideos = [];
        $seenSources = [];

        // Extract global page metadata for fallback
        $pageTitle = $this->extractPageTitle($crawler, $html);
        $pagePoster = $this->extractMetaPoster($crawler);
        $pageDescription = $this->extractMetaContent($crawler, ['description', 'og:description', 'twitter:description']);

        // A. If the URL itself is a single video page, extract its main playable video FIRST
        $singleVideo = $this->extractSinglePageVideo($crawler, $html, $url, $domain, $pageTitle, $pagePoster, $pageDescription);
        if ($singleVideo) {
            $key = $singleVideo['video_url'] ?: ($singleVideo['embed_url'] ?: $singleVideo['source_url']);
            if ($key && !isset($seenSources[$key])) {
                $seenSources[$key] = true;
                $foundVideos[] = $singleVideo;
            }
        }

        // B. Platform-specific clip listings (e.g. HentaiCity, WatchHentai, Rule34Video, XNXX, etc.)
        $platformVideos = $this->extractPlatformClips($crawler, $html, $url, $domain);
        foreach ($platformVideos as $v) {
            $key = $v['embed_url'] ?: $v['video_url'];
            if ($key && !isset($seenSources[$key])) {
                $seenSources[$key] = true;
                $foundVideos[] = $v;
            }
        }

        // B2. Follow pagination pages (up to config('scraper.max_pages', 10)) for listing URLs
        $maxPages = max(1, (int) config('scraper.max_pages', 10));
        if (!$singleVideo && count($platformVideos) > 0 && $maxPages > 1) {
            $visitedPages = [$url => true];
            $currentCrawler = $crawler;
            $currentPageUrl = $url;
            for ($pageIdx = 2; $pageIdx <= $maxPages; $pageIdx++) {
                $nextUrl = $this->findNextPageUrl($currentCrawler, $currentPageUrl, $domain, $pageIdx);
                if (!$nextUrl || isset($visitedPages[$nextUrl])) {
                    break;
                }
                $visitedPages[$nextUrl] = true;
                try {
                    $nextRes = Http::withHeaders([
                        'User-Agent' => $this->userAgent,
                        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
                        'Accept-Language' => 'en-US,en;q=0.9',
                        'Referer' => $currentPageUrl,
                    ])->timeout(20)->get($nextUrl);

                    if (!$nextRes->successful()) {
                        break;
                    }
                    $nextHtml = $nextRes->body();
                    $nextCrawler = new Crawler($nextHtml, $nextUrl);
                    $nextClips = $this->extractPlatformClips($nextCrawler, $nextHtml, $url, $domain);
                    if (empty($nextClips)) {
                        break;
                    }
                    foreach ($nextClips as $v) {
                        $v['source_url'] = $url; // Keep original .env target URL for filtering
                        $key = $v['embed_url'] ?: $v['video_url'];
                        if ($key && !isset($seenSources[$key])) {
                            $seenSources[$key] = true;
                            $foundVideos[] = $v;
                        }
                    }
                    $currentCrawler = $nextCrawler;
                    $currentPageUrl = $nextUrl;
                } catch (\Throwable $e) {
                    break;
                }
            }
        }

        // C. Recursive JSON-LD Schema.org VideoObject extraction
        $jsonLdVideos = $this->extractJsonLdVideos($crawler, $url, $domain, $pageTitle, $pagePoster);
        foreach ($jsonLdVideos as $v) {
            $key = $v['video_url'] ?: $v['embed_url'];
            if ($key && !isset($seenSources[$key])) {
                $seenSources[$key] = true;
                $foundVideos[] = $v;
            }
        }

        // D. Check HTML5 <video> elements with ancestor context search
        $crawler->filter('video')->each(function (Crawler $node) use ($url, $domain, $pageTitle, $pagePoster, &$foundVideos, &$seenSources) {
            $src = $node->attr('src');
            if (!$src) {
                $node->filter('source')->each(function (Crawler $sourceNode) use (&$src) {
                    if (!$src && $sourceNode->attr('src')) {
                        $src = $sourceNode->attr('src');
                    }
                });
            }

            if ($src) {
                $cleanSrc = $this->cleanVideoUrl($this->resolveUrl($src, $url));
                if (!isset($seenSources[$cleanSrc])) {
                    $seenSources[$cleanSrc] = true;

                    $title = $node->attr('title') ?: $node->attr('aria-label');
                    $poster = $node->attr('poster') ? $this->resolveUrl($node->attr('poster'), $url) : null;
                    $duration = null;

                    // Traverse up ancestor DOM nodes to find associated <img> thumbnail, title, and duration
                    if (!$poster || !$title) {
                        try {
                            $domElement = $node->getNode(0);
                            $curr = $domElement ? $domElement->parentNode : null;
                            $depth = 0;
                            while ($curr && $curr instanceof \DOMElement && $curr->nodeName !== 'body' && $depth < 6) {
                                $parentCrawler = new Crawler($curr, $url);

                                if (!$poster) {
                                    $img = $parentCrawler->filter('img');
                                    if ($img->count()) {
                                        $rawImg = $img->attr('src') ?: $img->attr('data-src') ?: $img->attr('data-original');
                                        if ($rawImg && $this->isValidThumbnail($rawImg)) {
                                            $poster = $this->resolveUrl($rawImg, $url);
                                            if (!$title && $img->attr('alt')) {
                                                $title = trim($img->attr('alt'));
                                            }
                                        }
                                    }
                                }

                                if (!$title) {
                                    $titleNode = $parentCrawler->filter('.video-title, .title, a[title], h2, h3');
                                    if ($titleNode->count()) {
                                        $t = trim($titleNode->first()->text() ?: $titleNode->first()->attr('title'));
                                        if ($t && $t !== $pageTitle) {
                                            $title = $t;
                                        }
                                    }
                                }

                                if (!$duration) {
                                    $timeNode = $parentCrawler->filter('.time, .duration, span[class*="time"]');
                                    if ($timeNode->count()) {
                                        $duration = trim($timeNode->first()->text());
                                    }
                                }

                                if ($poster && $title && $duration) break;
                                $curr = $curr->parentNode;
                                $depth++;
                            }
                        } catch (\Exception $e) {
                            // Continue gracefully
                        }
                    }

                    $trailerId = $node->attr('id');
                    $embedUrl = null;
                    $videoType = str_contains(strtolower($cleanSrc), '.m3u8') ? 'hls' : 'direct';

                    // If this is hentaicity.com, extract the full-length progressive direct MP4
                    if (str_contains($domain, 'hentaicity.com')) {
                        $searchStr = ($cleanSrc ?? '') . ' ' . ($poster ?? '');
                        if (preg_match('#(?:videos/|hentaicity\.com/)([0-9\-]{3,})/([0-9]+)/#', $searchStr, $m)) {
                            $cleanSrc = "https://www.hentaicity.com/flv/{$m[1]}/{$m[2]}/mobile.mp4";
                            $videoType = 'direct';
                        }
                        if ($trailerId) {
                            $embedUrl = "https://www.hentaicity.com/embed/{$trailerId}";
                        }
                    }

                    $foundVideos[] = [
                        'source_url' => $url,
                        'source_domain' => $domain,
                        'title' => $title ?: $pageTitle,
                        'thumbnail_url' => $this->isValidThumbnail($poster) ? $poster : ($this->isValidThumbnail($pagePoster) ? $pagePoster : null),
                        'video_url' => $cleanSrc,
                        'embed_url' => $embedUrl,
                        'video_type' => $videoType,
                        'duration' => $duration,
                    ];
                }
            }
        });

        // E. Check Open Graph / Twitter Player Meta Tags
        $ogVideo = $this->extractOgVideos($crawler, $url, $domain, $pageTitle, $pagePoster, $pageDescription);
        if ($ogVideo) {
            $key = $ogVideo['video_url'] ?: $ogVideo['embed_url'];
            if ($key && !isset($seenSources[$key])) {
                $seenSources[$key] = true;
                $foundVideos[] = $ogVideo;
            }
        }

        // F. Check <iframe> embeds (YouTube, Vimeo, Dailymotion, custom embed players)
        $crawler->filter('iframe')->each(function (Crawler $node) use ($url, $domain, $pageTitle, $pagePoster, &$foundVideos, &$seenSources) {
            $src = $node->attr('src') ?: $node->attr('data-src');
            if (!$src) return;

            $absoluteSrc = $this->resolveUrl($src, $url);
            if ($this->isLikelyVideoIframe($absoluteSrc)) {
                if (!isset($seenSources[$absoluteSrc])) {
                    $seenSources[$absoluteSrc] = true;
                    $title = $node->attr('title') ?: $pageTitle;
                    $thumb = $this->extractIframeThumbnail($absoluteSrc) ?: $pagePoster;

                    $foundVideos[] = [
                        'source_url' => $url,
                        'source_domain' => $domain,
                        'title' => $title . ($title === $pageTitle && count($foundVideos) > 0 ? ' (Embed ' . (count($foundVideos) + 1) . ')' : ''),
                        'thumbnail_url' => $this->isValidThumbnail($thumb) ? $thumb : null,
                        'video_url' => null,
                        'embed_url' => $this->sanitizeEmbedUrl($absoluteSrc),
                        'video_type' => 'embed',
                        'duration' => null,
                    ];
                }
            }
        });

        // G. Regex search in inline scripts and HTML for video URLs (.m3u8, .mp4, .webm)
        if (empty($foundVideos)) {
            $scriptVideos = $this->extractScriptVideoUrls($html, $url, $domain, $pageTitle, $pagePoster);
            foreach ($scriptVideos as $v) {
                $key = $v['video_url'];
                if ($key && !isset($seenSources[$key])) {
                    $seenSources[$key] = true;
                    $foundVideos[] = $v;
                }
            }
        }

        // H. Look for video card links (galleries / listings on the page)
        $cardVideos = $this->extractCardListingVideos($crawler, $url, $domain);
        foreach ($cardVideos as $v) {
            $key = $v['video_url'] ?: $v['embed_url'] ?: $v['source_url'];
            if ($key && !isset($seenSources[$key])) {
                $seenSources[$key] = true;
                $foundVideos[] = $v;
            }
        }

        // I. Watch URL conversion (e.g. YouTube watch?v=...)
        if (empty($foundVideos)) {
            $embedUrl = $this->convertWatchUrlToEmbed($url);
            if ($embedUrl) {
                $thumb = $this->extractIframeThumbnail($embedUrl) ?: $pagePoster;
                $foundVideos[] = [
                    'source_url' => $url,
                    'source_domain' => $domain,
                    'title' => $pageTitle ?: 'Online Video',
                    'thumbnail_url' => $this->isValidThumbnail($thumb) ? $thumb : null,
                    'video_url' => null,
                    'embed_url' => $embedUrl,
                    'video_type' => 'embed',
                    'duration' => null,
                ];
            }
        }

        if (empty($foundVideos)) {
            throw new \Exception("No playable video or embed could be found on the provided page.");
        }

        // Persist to database
        $models = [];
        foreach ($foundVideos as $item) {
            $cleanTitle = Str::limit(trim($item['title'] ?? 'Scraped Video'), 200);

            // Filter out funny videos and meme clips
            $testTitle = strtolower($cleanTitle);
            $testDomain = strtolower($item['source_domain'] ?? $domain);
            if (
                str_contains($testTitle, 'funny') ||
                str_contains($testTitle, 'meme') ||
                str_contains($testTitle, 'laugh') ||
                str_contains($testTitle, 'joke') ||
                str_contains($testTitle, 'lol montage') ||
                str_contains($testDomain, 'vlipsy')
            ) {
                continue;
            }

            // Exclude taxonomy archive links that were captured without a real video stream
            if (!empty($item['embed_url']) && empty($item['video_url']) && $this->isCategoryOrNonVideoUrl($item['embed_url'], $cleanTitle)) {
                continue;
            }

            $cleanThumb = $item['thumbnail_url'] ?? null;
            if ($cleanThumb && !$this->isValidThumbnail($cleanThumb)) {
                $cleanThumb = null;
            }

            // Look for existing record by video_url or embed_url to update its thumbnail and title
            $lookup = [];
            if (!empty($item['video_url'])) {
                $lookup['video_url'] = $item['video_url'];
            } elseif (!empty($item['embed_url'])) {
                $lookup['embed_url'] = $item['embed_url'];
            } else {
                $lookup['source_url'] = $item['source_url'];
            }

            $desc = $item['description'] ?? $pageDescription;
            if ($desc && (
                str_contains($desc, 'Hentai City has free HD') ||
                str_contains($desc, 'Watch hentai online and free download')
            )) {
                $desc = null;
            }

            $model = ScrapedVideo::updateOrCreate(
                $lookup,
                [
                    'source_url' => $item['source_url'],
                    'source_domain' => $item['source_domain'] ?? $domain,
                    'title' => $cleanTitle ?: 'Scraped Video',
                    'description' => $desc,
                    'thumbnail_url' => $cleanThumb,
                    'video_url' => $item['video_url'] ?? null,
                    'embed_url' => $item['embed_url'] ?? null,
                    'video_type' => $item['video_type'] ?? 'direct',
                    'duration' => $item['duration'] ?? null,
                ]
            );
            $models[] = $model;
        }

        return $models;
    }

    /**
     * Check if a URL or title indicates a category, tag, channel, or taxonomy page rather than a video.
     */
    public function isCategoryOrNonVideoUrl(string $url, string $title = ''): bool
    {
        $lowerUrl = strtolower($url);
        $lowerTitle = strtolower(trim($title));

        $nonVideoPatterns = [
            '/videos/straight/',
            '-popular.html',
            '/tags/',
            '/tag/',
            '/categories/',
            '/category/',
            '/channels/',
            '/channel/',
            '/models/',
            '/model/',
            '/pornstars/',
            '/pornstar/',
            '/search/',
            '/search?',
            '/login',
            '/register',
            '/signup',
            '/contact',
            '/terms',
            '/privacy',
            '/dmca',
            '/help',
            '/faq',
            '/about',
            '/community',
            '/forum',
            '/blog',
            '/playlists/',
            '/playlist/',
            '/members/',
            '/users/',
            '/user/',
            '/pro/',
            '/premium/',
        ];

        foreach ($nonVideoPatterns as $pattern) {
            if (str_contains($lowerUrl, $pattern)) {
                return true;
            }
        }

        $genreWords = [
            '3d', 'anal', 'babe', 'big dick', 'big tits', 'blowjob', 'cartoon', 'comics',
            'cumshot', 'fetish', 'futanari', 'gay', 'groupsex', 'hentai', 'lesbian',
            'masturbation', 'mature', 'monster', 'rough sex', 'teen', 'toys', 'voyeur',
            'overwatch', 'dead or alive', 'witcher', 'nier automata', 'final fantasy',
            'categories', 'tags', 'channels', 'popular', 'top rated', 'most viewed',
        ];

        if (in_array($lowerTitle, $genreWords, true) && !preg_match('#\.(?:mp4|webm|m3u8)#i', $url)) {
            if (!preg_match('#/video/[a-zA-Z0-9_\-]{4,}#', $lowerUrl) && !preg_match('#/\d{4,}#', $lowerUrl)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract the main video from a single video page.
     */
    protected function extractSinglePageVideo(Crawler $crawler, string $html, string $url, string $domain, string $pageTitle, ?string $pagePoster, ?string $pageDescription): ?array
    {
        // 1. hentaicity.com single video page
        if (str_contains($domain, 'hentaicity.com') && (str_contains($url, '/video/') || str_contains($url, '/click/'))) {
            $directUrl = null;
            if (preg_match('#https?://(?:www\.)?hentaicity\.com/flv/([0-9\-]+)/([0-9]+)/mobile\.mp4#i', $html, $m)) {
                $directUrl = "https://www.hentaicity.com/flv/{$m[1]}/{$m[2]}/mobile.mp4";
            } elseif (preg_match('#(?:videos/|hentaicity\.com/)([0-9\-]{3,})/([0-9]+)/#', $html, $m)) {
                $directUrl = "https://www.hentaicity.com/flv/{$m[1]}/{$m[2]}/mobile.mp4";
            }

            if ($directUrl) {
                return [
                    'source_url' => $url,
                    'source_domain' => $domain,
                    'title' => $pageTitle,
                    'description' => $pageDescription,
                    'thumbnail_url' => $pagePoster,
                    'video_url' => $directUrl,
                    'embed_url' => null,
                    'video_type' => 'direct',
                    'duration' => null,
                ];
            }
        }

        // 2. watchhentai.net single episode page
        if (str_contains($domain, 'watchhentai.net') && str_contains($url, '/videos/')) {
            $playerUrl = null;
            if (preg_match('/data-primary-player-url=["\']([^"\']+)["\']/i', $html, $m)) {
                $playerUrl = trim($m[1]);
            } elseif (preg_match('/<iframe[^>]+src=["\']([^"\']*watchhentai\.net\/player\/[^"\']+)["\']/i', $html, $m)) {
                $playerUrl = trim($m[1]);
            }

            $directUrl = null;
            if ($playerUrl) {
                try {
                    $pRes = Http::withHeaders([
                        'User-Agent' => $this->userAgent,
                        'Referer' => $url,
                    ])->timeout(8)->get($playerUrl);
                    if ($pRes->successful()) {
                        $pHtml = $pRes->body();
                        if (preg_match('/"contentUrl"\s*:\s*"(https?:\/\/[^"]+\.(?:mp4|m3u8)[^"]*)"/i', $pHtml, $cm)) {
                            $directUrl = html_entity_decode($cm[1]);
                        } elseif (preg_match('/https?:\/\/[^\s"\'<>]+\.(?:mp4|m3u8)[^\s"\'<>]*/i', $pHtml, $sm)) {
                            $directUrl = $sm[0];
                        }
                    }
                } catch (\Throwable $e) {}
            }

            return [
                'source_url' => $url,
                'source_domain' => $domain,
                'title' => $pageTitle,
                'description' => $pageDescription,
                'thumbnail_url' => $pagePoster,
                'video_url' => $directUrl,
                'embed_url' => $url,
                'video_type' => $directUrl ? (str_contains(strtolower($directUrl), '.m3u8') ? 'hls' : 'direct') : 'embed',
                'duration' => null,
            ];
        }

        // 3. rule34video.com single video page
        if (str_contains($domain, 'rule34video.com') && preg_match('#/video/(\d+)#i', $url, $rm)) {
            $videoId = $rm[1];
            $embedUrl = "https://rule34video.com/embed/{$videoId}";
            $directUrl = null;

            // Fetch embed player to extract flashvars video_url
            try {
                $eRes = Http::withHeaders([
                    'User-Agent' => $this->userAgent,
                    'Referer' => 'https://rule34video.com/',
                ])->timeout(8)->get($embedUrl);

                if ($eRes->successful()) {
                    $eHtml = $eRes->body();
                    if (preg_match('/video_url\s*:\s*["\'](https?:\/\/[^"\']+\.mp4(?:\?[^"\']*)?)["\']/i', $eHtml, $vm)) {
                        $directUrl = html_entity_decode($vm[1]);
                    }
                }
            } catch (\Throwable $e) {}

            return [
                'source_url' => $url,
                'source_domain' => $domain,
                'title' => $pageTitle,
                'description' => $pageDescription,
                'thumbnail_url' => $pagePoster,
                'video_url' => null,
                'embed_url' => $embedUrl,
                'video_type' => 'embed',
                'duration' => null,
            ];
        }

        // 4. Check for direct HTML5 <video> tag on the single page (non-trailer)
        $mainVideoNode = $crawler->filter('video')->first();
        if ($mainVideoNode->count()) {
            $vsrc = $mainVideoNode->attr('src');
            if (!$vsrc) {
                $sourceNode = $mainVideoNode->filter('source')->first();
                if ($sourceNode->count()) {
                    $vsrc = $sourceNode->attr('src');
                }
            }
            if ($vsrc && !str_contains(strtolower($vsrc), 'trailer.mp4') && !str_contains(strtolower($vsrc), 'preview_')) {
                $resolvedSrc = $this->cleanVideoUrl($this->resolveUrl($vsrc, $url));
                return [
                    'source_url' => $url,
                    'source_domain' => $domain,
                    'title' => $pageTitle,
                    'description' => $pageDescription,
                    'thumbnail_url' => $pagePoster,
                    'video_url' => $resolvedSrc,
                    'embed_url' => null,
                    'video_type' => str_contains(strtolower($resolvedSrc), '.m3u8') ? 'hls' : 'direct',
                    'duration' => null,
                ];
            }
        }

        return null;
    }

    protected function isDirectVideoUrl(string $url): bool
    {
        $path = strtolower(parse_url($url, PHP_URL_PATH) ?? '');
        return Str::endsWith($path, ['.mp4', '.webm', '.m3u8', '.ogv', '.mov']);
    }

    protected function createFromDirectLink(string $url, string $domain): ScrapedVideo
    {
        $filename = basename(parse_url($url, PHP_URL_PATH) ?? 'video');
        $title = ucwords(str_replace(['-', '_', '.'], ' ', pathinfo($filename, PATHINFO_FILENAME)));

        return ScrapedVideo::create([
            'source_url' => $url,
            'source_domain' => $domain,
            'title' => $title ?: 'Direct Video Stream',
            'thumbnail_url' => null,
            'video_url' => $url,
            'embed_url' => null,
            'video_type' => str_contains(strtolower($url), '.m3u8') ? 'hls' : 'direct',
            'duration' => null,
        ]);
    }

    /**
     * Platform-specific extractor (e.g. hentaicity, watchhentai, rule34, hanime, tube listings)
     */
    protected function extractPlatformClips(Crawler $crawler, string $html, string $url, string $domain): array
    {
        $clips = [];

        // 1. hentaicity.com listing extraction (direct 1080p/mobile progressive MP4s)
        if (str_contains($domain, 'hentaicity.com')) {
            $crawler->filter('.thumb-ratio, a.thumb-img, a[href*="/video/"]')->each(function (Crawler $node) use ($url, $domain, &$clips) {
                if (count($clips) >= 100) return;
                $link = $node->nodeName() === 'a' ? $node : $node->filter('a[href*="/video/"]')->first();
                if (!$link || !$link->count()) return;

                $href = $link->attr('href');
                if (!$href || !str_contains($href, '/video/')) return;
                $absoluteHref = $this->resolveUrl($href, $url);
                if (isset($clips[$absoluteHref]) || $this->isCategoryOrNonVideoUrl($absoluteHref)) return;

                // Find thumbnail & trailer video inside card or parent
                $parent = new Crawler($node->getNode(0)->parentNode ?? $node->getNode(0), $url);
                $img = $node->filter('img')->count() ? $node->filter('img') : $parent->filter('img');
                $poster = null;
                $title = null;
                if ($img->count()) {
                    $poster = $img->attr('src') ?: $img->attr('data-src');
                    $title = trim($img->attr('alt') ?: '');
                }

                if (!$title) {
                    $tNode = $parent->filter('.video-title, a.video-title');
                    if ($tNode->count()) {
                        $title = trim($tNode->text());
                    }
                }

                // Search for folder and video id (e.g. 0807/38331)
                $searchStr = ($poster ?? '') . ' ' . $parent->html();
                $directUrl = null;
                if (preg_match('#(?:videos/|hentaicity\.com/)([0-9\-]{3,})/([0-9]+)/#', $searchStr, $m)) {
                    $directUrl = "https://www.hentaicity.com/flv/{$m[1]}/{$m[2]}/mobile.mp4";
                }

                $duration = null;
                $timeNode = $node->filter('.time, span.time')->count() ? $node->filter('.time, span.time') : $parent->filter('.time, span.time');
                if ($timeNode->count()) {
                    $duration = trim($timeNode->text());
                }

                if ($title && ($directUrl || $absoluteHref)) {
                    $clips[$absoluteHref] = [
                        'source_url' => $url,
                        'source_domain' => $domain,
                        'title' => $title,
                        'description' => null,
                        'thumbnail_url' => $poster,
                        'video_url' => $directUrl,
                        'embed_url' => $directUrl ? null : $absoluteHref,
                        'video_type' => $directUrl ? 'direct' : 'embed',
                        'duration' => $duration,
                    ];
                }
            });
        }

        // 2. watchhentai.net episode listing detection
        if (str_contains($domain, 'watchhentai.net')) {
            $crawler->filter('.poster, .item, article')->each(function (Crawler $node) use ($url, $domain, &$clips) {
                if (count($clips) >= 100) return;
                $linkNode = $node->filter('a.ep-bd-link, a[href*="/videos/"]');
                if (!$linkNode->count()) return;

                $href = $linkNode->first()->attr('href');
                if (!$href || !str_contains($href, '/videos/')) return;
                $absoluteHref = $this->resolveUrl($href, $url);
                if (isset($clips[$absoluteHref]) || $this->isCategoryOrNonVideoUrl($absoluteHref)) return;

                $title = trim($linkNode->first()->attr('title') ?: '');
                if (!$title) {
                    $serie = $node->filter('.serie');
                    $ep = $node->filter('h3');
                    if ($serie->count() && $ep->count()) {
                        $title = trim($serie->text() . ' – ' . $ep->text());
                    } elseif ($node->filter('h2, h3, strong')->count()) {
                        $title = trim($node->filter('h2, h3, strong')->first()->text());
                    }
                }

                $img = '';
                $imgNode = $node->filter('img');
                if ($imgNode->count()) {
                    $img = $imgNode->first()->attr('data-src') ?: ($imgNode->first()->attr('src') ?: '');
                }
                if (empty($img) || str_contains($img, 'data:image')) {
                    $bd = $node->attr('data-backdrops');
                    if ($bd) {
                        $decoded = json_decode($bd, true);
                        if (!empty($decoded[0])) {
                            $img = $decoded[0];
                        }
                    }
                }

                if ($title && $absoluteHref) {
                    $clips[$absoluteHref] = [
                        'source_url' => $url,
                        'source_domain' => $domain,
                        'title' => $title,
                        'description' => null,
                        'thumbnail_url' => $img ?: null,
                        'video_url' => null,
                        'embed_url' => $absoluteHref,
                        'video_type' => 'embed',
                        'duration' => null,
                    ];
                }
            });
        }

        // 3. rule34video.com listing detection
        if (str_contains($domain, 'rule34video.com')) {
            $crawler->filter('a[href*="/video/"]')->each(function (Crawler $node) use ($url, $domain, &$clips) {
                if (count($clips) >= 100) return;
                $href = $node->attr('href');
                if (!$href || !preg_match('#/video/(\d+)#', $href, $m)) return;
                $absoluteHref = $this->resolveUrl($href, $url);
                if (isset($clips[$absoluteHref])) return;

                $videoId = $m[1];
                $embedUrl = "https://rule34video.com/embed/{$videoId}";

                $parent = new Crawler($node->getNode(0)->parentNode ?? $node->getNode(0), $url);
                $imgNode = $node->filter('img')->count() ? $node->filter('img') : $parent->filter('img');
                $img = $imgNode->count() ? ($imgNode->attr('data-src') ?: $imgNode->attr('src')) : null;

                $title = trim($node->attr('title') ?: ($imgNode->count() ? $imgNode->attr('alt') : ''));
                if (!$title) {
                    $tNode = $parent->filter('.title, a[title]');
                    if ($tNode->count()) {
                        $title = trim($tNode->text() ?: $tNode->attr('title'));
                    }
                }

                if ($title) {
                    $clips[$absoluteHref] = [
                        'source_url' => $url,
                        'source_domain' => $domain,
                        'title' => $title,
                        'description' => null,
                        'thumbnail_url' => $img ?: null,
                        'video_url' => null,
                        'embed_url' => $embedUrl,
                        'video_type' => 'embed',
                        'duration' => null,
                    ];
                }
            });
        }

        // 4. hanime.tv: hanime.tv enforces frame-ancestors: 'none' and Cloudflare Turnstile bot checks,
        // so its web pages cannot be embedded or streamed directly without taking users to external sites.
        // We skip hanime.tv to guarantee that all scraped videos strictly play inside this project.
        if (str_contains($domain, 'hanime.tv')) {
            Log::info("Skipping hanime.tv: site does not provide embeddable streams (enforces frame-ancestors 'none').");
            return [];
        }

        // 4b. xnxx.com listing extraction (if homepage has no video links, automatically fetch /todays-selection)
        if (str_contains($domain, 'xnxx.com')) {
            $xnxxCrawler = $crawler;
            $xnxxBase = $url;
            if ($xnxxCrawler->filter('a[href*="/video-"]')->count() === 0) {
                try {
                    $selRes = Http::withHeaders([
                        'User-Agent' => $this->userAgent,
                        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    ])->timeout(10)->get('https://www.xnxx.com/todays-selection');
                    if ($selRes->successful()) {
                        $xnxxBase = 'https://www.xnxx.com/todays-selection';
                        $xnxxCrawler = new Crawler($selRes->body(), $xnxxBase);
                    }
                } catch (\Throwable $e) {
                    Log::warning("xnxx.com todays-selection fetch failed: " . $e->getMessage());
                }
            }

            $xnxxCrawler->filter('.thumb-block')->each(function (Crawler $node) use ($url, $xnxxBase, $domain, &$clips) {
                if (count($clips) >= 100) return;
                $linkNode = $node->filter('a[href*="/video-"]');
                if (!$linkNode->count()) return;

                $href = $linkNode->first()->attr('href');
                if (!$href) return;
                $absoluteHref = $this->resolveUrl($href, $xnxxBase);
                if (isset($clips[$absoluteHref])) return;

                $title = '';
                $titleLink = $node->filter('.thumb-under a[title], .thumb-under p.title a, p.title a');
                if ($titleLink->count()) {
                    $title = trim($titleLink->first()->attr('title') ?: $titleLink->first()->text());
                }
                if (!$title) {
                    $title = trim($linkNode->first()->attr('title') ?: '');
                }

                $img = '';
                $imgNode = $node->filter('img');
                if ($imgNode->count()) {
                    $rawImg = $imgNode->first()->attr('data-src') ?: $imgNode->first()->attr('src') ?: '';
                    if ($rawImg && !str_contains($rawImg, 'lightbox-blank.gif')) {
                        $img = $this->resolveUrl($rawImg, $xnxxBase);
                    }
                }

                if ($title && $absoluteHref) {
                    $clips[$absoluteHref] = [
                        'source_url' => $url,
                        'source_domain' => $domain,
                        'title' => $title,
                        'description' => null,
                        'thumbnail_url' => $img ?: null,
                        'video_url' => null,
                        'embed_url' => $absoluteHref,
                        'video_type' => 'embed',
                        'duration' => null,
                    ];
                }
            });
        }

        // 5. Generic video catalog / tube listing fallback
        if (empty($clips)) {
            $crawler->filter('.thumb-block, .mozaique .thumb, .video-block, .thumb, .thumb-inside, div[id^="video_"], article, .item, .video-card, .catalog-card')->each(function (Crawler $node) use ($url, $domain, &$clips) {
                if (count($clips) >= 100) return;
                $linkNode = $node->filter('a[href*="/video/"], a[href*="/video-"], a[href*="/watch"], a[href*="/view/"], a[href*="/video_"]');
                if (!$linkNode->count()) return;

                $href = $linkNode->first()->attr('href');
                if (!$href) return;
                $absoluteHref = $this->resolveUrl($href, $url);
                if (isset($clips[$absoluteHref])) return;

                $title = trim($linkNode->first()->attr('title') ?: ($linkNode->first()->attr('aria-label') ?: ''));
                if (!$title) {
                    $titleNode = $node->filter('.title, h2, h3, h4, p.title, strong');
                    if ($titleNode->count()) {
                        $title = trim($titleNode->first()->text());
                    }
                }

                if ($this->isCategoryOrNonVideoUrl($absoluteHref, $title)) return;

                $img = '';
                $imgNode = $node->filter('img');
                if ($imgNode->count()) {
                    $rawImg = $imgNode->first()->attr('data-src') ?: ($imgNode->first()->attr('data-original') ?: ($imgNode->first()->attr('src') ?: ''));
                    if ($rawImg) {
                        $img = $this->resolveUrl($rawImg, $url);
                    }
                }

                if ($title && $absoluteHref) {
                    $clips[$absoluteHref] = [
                        'source_url' => $url,
                        'source_domain' => $domain,
                        'title' => $title,
                        'description' => null,
                        'thumbnail_url' => $img ?: null,
                        'video_url' => null,
                        'embed_url' => $absoluteHref,
                        'video_type' => 'embed',
                        'duration' => null,
                    ];
                }
            });
        }

        return array_values($clips);
    }

    /**
     * Find the next pagination page URL for listing pages.
     */
    protected function findNextPageUrl(Crawler $crawler, string $currentUrl, string $domain, int $nextPageNum): ?string
    {
        // 1. Standard rel="next" or pagination next link
        $nextSelectors = [
            'link[rel="next"]',
            'a[rel="next"]',
            '.pagination a.next',
            '.pagination li.next a',
            'a.next-page',
            'a.next',
        ];
        foreach ($nextSelectors as $sel) {
            try {
                $node = $crawler->filter($sel);
                if ($node->count()) {
                    $href = trim($node->first()->attr('href') ?: '');
                    if ($href && $href !== '#' && !str_starts_with(strtolower($href), 'javascript:')) {
                        return $this->resolveUrl($href, $currentUrl);
                    }
                }
            } catch (\Throwable $e) {}
        }

        // 2. Link explicitly matching the next page number (e.g. /page/2/, ?page=2, /2/)
        $found = null;
        try {
            $crawler->filter('.pagination a, .pager a, nav.navigation a, .wp-pagenavi a, a[href*="/page/"], a[href*="page="]')->each(function (Crawler $a) use ($currentUrl, $nextPageNum, &$found) {
                if ($found) return;
                $text = trim($a->text());
                $href = trim($a->attr('href') ?: '');
                if (!$href || $href === '#' || str_starts_with(strtolower($href), 'javascript:')) return;
                if ($text === (string) $nextPageNum || str_contains(strtolower($text), 'next')) {
                    $found = $this->resolveUrl($href, $currentUrl);
                }
            });
        } catch (\Throwable $e) {}
        if ($found) {
            return $found;
        }

        // 3. Domain-specific pagination patterns
        if (str_contains($domain, 'xnxx.com')) {
            return 'https://www.xnxx.com/todays-selection/' . ($nextPageNum - 1);
        }
        if (str_contains($domain, 'watchhentai.net')) {
            return $nextPageNum === 2
                ? 'https://watchhentai.net/videos/'
                : "https://watchhentai.net/videos/page/{$nextPageNum}/";
        }
        if (str_contains($domain, 'rule34video.com')) {
            return "https://rule34video.com/latest-updates/{$nextPageNum}/";
        }
        if (str_contains($domain, 'uncensoredhentai.xxx')) {
            return "https://uncensoredhentai.xxx/page/{$nextPageNum}/";
        }

        return null;
    }

    protected function extractPageTitle(Crawler $crawler, string $html): string
    {
        $og = $crawler->filter('meta[property="og:title"], meta[name="og:title"]');
        if ($og->count() && $og->attr('content')) {
            return trim($og->attr('content'));
        }

        $titleTag = $crawler->filter('title');
        if ($titleTag->count() && $titleTag->text()) {
            return trim($titleTag->text());
        }

        $h1Tag = $crawler->filter('h1');
        if ($h1Tag->count() && $h1Tag->text()) {
            return trim($h1Tag->text());
        }

        return 'Scraped Video';
    }

    protected function extractMetaPoster(Crawler $crawler): ?string
    {
        $poster = $this->extractMetaContent($crawler, ['og:image', 'twitter:image', 'image']);
        return $this->isValidThumbnail($poster) ? $poster : null;
    }

    protected function isValidThumbnail(?string $url): bool
    {
        if (empty($url)) return false;
        $lower = strtolower($url);

        $invalidPatterns = ['logo', 'avatar', 'pixel', 'icon', 'favicon', 'spacer.gif', 'blank.png'];
        foreach ($invalidPatterns as $pat) {
            if (str_contains($lower, $pat)) {
                return false;
            }
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    protected function extractMetaContent(Crawler $crawler, array $names): ?string
    {
        foreach ($names as $name) {
            $nodes = $crawler->filter("meta[name='{$name}'], meta[property='{$name}']");
            if ($nodes->count() && $nodes->attr('content')) {
                return trim($nodes->attr('content'));
            }
        }
        return null;
    }

    protected function extractOgVideos(Crawler $crawler, string $url, string $domain, string $pageTitle, ?string $pagePoster, ?string $description): ?array
    {
        $videoUrl = $this->extractMetaContent($crawler, ['og:video', 'og:video:url', 'og:video:secure_url', 'twitter:player:stream']);
        $embedUrl = $this->extractMetaContent($crawler, ['twitter:player']);

        if (!$videoUrl && !$embedUrl) {
            return null;
        }

        $isDirect = false;
        if ($videoUrl) {
            $isDirect = $this->isDirectVideoUrl($videoUrl);
        }

        return [
            'source_url' => $url,
            'source_domain' => $domain,
            'title' => $pageTitle,
            'description' => $description,
            'thumbnail_url' => $pagePoster,
            'video_url' => $isDirect ? $this->cleanVideoUrl($videoUrl) : null,
            'embed_url' => !$isDirect ? ($videoUrl ?: $embedUrl) : null,
            'video_type' => $isDirect ? (str_contains(strtolower($videoUrl), '.m3u8') ? 'hls' : 'direct') : 'embed',
            'duration' => null,
        ];
    }

    protected function extractJsonLdVideos(Crawler $crawler, string $url, string $domain, string $pageTitle, ?string $pagePoster): array
    {
        $videos = [];

        $crawler->filter('script[type="application/ld+json"]')->each(function (Crawler $node) use ($url, $domain, $pageTitle, $pagePoster, &$videos) {
            $jsonText = trim($node->text());
            $data = json_decode($jsonText, true);
            if (!$data) return;

            $walk = function ($item) use (&$walk, &$videos, $url, $domain, $pageTitle, $pagePoster) {
                if (!is_array($item)) return;

                $type = $item['@type'] ?? null;
                $isMatch = false;

                if (is_string($type) && strtolower($type) === 'videoobject') {
                    $isMatch = true;
                } elseif (is_array($type) && in_array('VideoObject', $type)) {
                    $isMatch = true;
                }

                if ($isMatch) {
                    $contentUrl = $item['contentUrl'] ?? null;
                    $embedUrl = $item['embedUrl'] ?? null;
                    $thumb = is_array($item['thumbnailUrl'] ?? null) ? ($item['thumbnailUrl'][0] ?? null) : ($item['thumbnailUrl'] ?? null);
                    $name = $item['name'] ?? $pageTitle;

                    if ($contentUrl || $embedUrl) {
                        $isDirect = $contentUrl && $this->isDirectVideoUrl($contentUrl);
                        $videos[] = [
                            'source_url' => $url,
                            'source_domain' => $domain,
                            'title' => $name,
                            'description' => $item['description'] ?? null,
                            'thumbnail_url' => $this->isValidThumbnail($thumb) ? $thumb : $pagePoster,
                            'video_url' => $isDirect ? $this->cleanVideoUrl($contentUrl) : null,
                            'embed_url' => !$isDirect ? ($embedUrl ?: $contentUrl) : null,
                            'video_type' => $isDirect ? (str_contains(strtolower($contentUrl), '.m3u8') ? 'hls' : 'direct') : 'embed',
                            'duration' => $this->formatDuration($item['duration'] ?? null),
                        ];
                    }
                }

                foreach ($item as $val) {
                    if (is_array($val)) {
                        $walk($val);
                    }
                }
            };

            $walk($data);
        });

        return $videos;
    }

    protected function extractScriptVideoUrls(string $html, string $url, string $domain, string $pageTitle, ?string $pagePoster): array
    {
        $videos = [];
        
        $patterns = [
            '/(?:file|source|video_url|videoUrl|stream_url|contentUrl)[\'"]?\s*[:=]\s*[\'"](https?:\/\/[^\'"\s]+\.(?:mp4|m3u8|webm)(?:\?[^\'"\s]*)?)[\'"]/i',
            '/(https?:\/\/[^\s\'"<>]+?\.(?:mp4|m3u8|webm)(?:\?[^\s\'"<>]*)?)/i'
        ];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $html, $matches)) {
                foreach ($matches[1] as $matchedUrl) {
                    $cleanUrl = $this->cleanVideoUrl($matchedUrl);
                    $lower = strtolower($cleanUrl);

                    if (str_contains($lower, 'sample') && !str_contains($url, 'sample')) continue;
                    if (str_contains($lower, 'analytics') || str_contains($lower, 'pixel')) continue;
                    if (str_contains($lower, '.jpg') || str_contains($lower, '.webp') || str_contains($lower, '.gif')) continue;

                    $isHls = str_contains($lower, '.m3u8');

                    $videos[] = [
                        'source_url' => $url,
                        'source_domain' => $domain,
                        'title' => $pageTitle,
                        'thumbnail_url' => $pagePoster,
                        'video_url' => $cleanUrl,
                        'embed_url' => null,
                        'video_type' => $isHls ? 'hls' : 'direct',
                        'duration' => null,
                    ];
                    if (count($videos) >= 4) break 2;
                }
            }
        }

        return $videos;
    }

    protected function extractCardListingVideos(Crawler $crawler, string $baseUrl, string $domain): array
    {
        $cards = [];

        $crawler->filter('a')->each(function (Crawler $node) use ($baseUrl, $domain, &$cards) {
            if (count($cards) >= 16) return;
            $href = $node->attr('href');
            if (!$href) return;

            $absoluteHref = $this->resolveUrl($href, $baseUrl);
            if ($this->isDirectVideoUrl($absoluteHref)) {
                $text = trim($node->text());
                $img = $node->filter('img');
                $thumb = $img->count() ? $this->resolveUrl($img->attr('src') ?: $img->attr('data-src') ?: '', $baseUrl) : null;

                $cards[] = [
                    'source_url' => $baseUrl,
                    'source_domain' => $domain,
                    'title' => $text ?: pathinfo(parse_url($absoluteHref, PHP_URL_PATH), PATHINFO_FILENAME),
                    'thumbnail_url' => $this->isValidThumbnail($thumb) ? $thumb : null,
                    'video_url' => $this->cleanVideoUrl($absoluteHref),
                    'embed_url' => null,
                    'video_type' => str_contains(strtolower($absoluteHref), '.m3u8') ? 'hls' : 'direct',
                    'duration' => null,
                ];
            }
        });

        return $cards;
    }

    protected function isLikelyVideoIframe(string $url): bool
    {
        $lower = strtolower($url);
        $videoKeywords = [
            'youtube.com/embed', 'player.vimeo.com', 'dailymotion.com/embed', 
            'streamtape.com', 'streamwish.to', 'doodstream.com', 'dood.',
            'mp4upload.com', 'ok.ru/videoembed', 'bilibili.com/player',
            'vlipsy.com/embed', 'rule34video.com/embed', 'watchhentai.net/player',
            'embed', 'player', 'playvideo', 'video'
        ];

        foreach ($videoKeywords as $kw) {
            if (str_contains($lower, $kw)) return true;
        }

        return false;
    }

    protected function extractIframeThumbnail(string $url): ?string
    {
        if (preg_match('#youtube(?:-nocookie)?\.com/embed/([a-zA-Z0-9_-]{11})#', $url, $m)) {
            return "https://img.youtube.com/vi/{$m[1]}/hqdefault.jpg";
        }
        return null;
    }

    protected function convertWatchUrlToEmbed(string $url): ?string
    {
        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $matches)) {
            return 'https://www.youtube-nocookie.com/embed/' . $matches[1] . '?autoplay=1';
        }

        if (preg_match('/vimeo\.com\/([0-9]+)/i', $url, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1] . '?autoplay=1';
        }

        if (preg_match('/dailymotion\.com\/video\/([a-zA-Z0-9]+)/i', $url, $matches)) {
            return 'https://www.dailymotion.com/embed/video/' . $matches[1] . '?autoplay=1';
        }

        return null;
    }

    protected function sanitizeEmbedUrl(string $url): string
    {
        if (str_contains($url, 'youtube.com/embed/')) {
            $url = str_replace('youtube.com/embed/', 'youtube-nocookie.com/embed/', $url);
        }
        return $url;
    }

    protected function cleanVideoUrl(string $url): string
    {
        $clean = html_entity_decode($url);
        $clean = str_replace('\\', '', $clean);
        return trim($clean, "'\" \t\n\r\0\x0B");
    }

    protected function formatDuration(?string $duration): ?string
    {
        if (!$duration) return null;
        if (preg_match('/^PT(?:(\d+)M)?(?:(\d+)S)?$/i', $duration, $m)) {
            $min = isset($m[1]) && $m[1] !== '' ? (int)$m[1] : 0;
            $sec = isset($m[2]) && $m[2] !== '' ? (int)$m[2] : 0;
            return sprintf('%02d:%02d', $min, $sec);
        }
        return $duration;
    }

    protected function resolveUrl(string $relativeUrl, string $baseUrl): string
    {
        $relativeUrl = trim($relativeUrl);
        if (empty($relativeUrl)) return '';

        if (preg_match('/^https?:\/\//i', $relativeUrl)) {
            return $relativeUrl;
        }

        if (str_starts_with($relativeUrl, '//')) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?? 'https';
            return $scheme . ':' . $relativeUrl;
        }

        $baseParts = parse_url($baseUrl);
        $scheme = $baseParts['scheme'] ?? 'https';
        $host = $baseParts['host'] ?? '';
        $port = isset($baseParts['port']) ? ':' . $baseParts['port'] : '';
        $baseHost = "{$scheme}://{$host}{$port}";

        if (str_starts_with($relativeUrl, '/')) {
            return $baseHost . $relativeUrl;
        }

        $path = $baseParts['path'] ?? '/';
        $dir = dirname($path);
        if ($dir === '\\' || $dir === '.') $dir = '';
        if ($dir && !str_ends_with($dir, '/')) $dir .= '/';

        return $baseHost . ($dir ? '/' . ltrim($dir, '/') : '/') . ltrim($relativeUrl, '/');
    }
}
