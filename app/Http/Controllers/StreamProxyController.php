<?php

namespace App\Http\Controllers;

use App\Models\ScrapedVideo;
use App\Support\SafeUrl;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamProxyController extends Controller
{
    /**
     * Proxies video stream chunks to bypass CORS & hotlinking Referer blocks.
     */
    public function proxy(Request $request, string $id)
    {
        @ini_set('max_execution_time', 0);
        @set_time_limit(0);

        $video = ScrapedVideo::findOrFail($id);

        if (!$video->video_url) {
            // Attempt on-demand stream resolution before failing
            try {
                $controller = app(VideoController::class);
                [$resolvedUrl, $type] = $controller->resolveVideoStream($video);
                if ($resolvedUrl) {
                    $video->video_url = $resolvedUrl;
                    $video->video_type = $type ?: 'direct';
                }
            } catch (\Throwable $e) {}
        }

        if (!$video->video_url) {
            abort(404, 'No direct video stream for this item.');
        }

        $targetUrl = $video->video_url;

        // Never let a stored/scraped URL turn this proxy into an SSRF gateway.
        if (!SafeUrl::isPublicHttpUrl($targetUrl)) {
            abort(404, 'Video stream host is not allowed.');
        }

        // Determine referers to attempt in order
        $referers = [];
        if (str_contains($video->source_domain ?? '', 'hentaicity.com') || str_contains($targetUrl, 'hentaicity.com')) {
            $referers[] = 'https://www.hentaicity.com/';
        } elseif (str_contains($video->source_domain ?? '', 'watchhentai.net') || str_contains($targetUrl, 'hstorage.xyz')) {
            $referers[] = 'https://watchhentai.net/';
        } elseif (str_contains($video->source_domain ?? '', 'rule34video.com') || str_contains($targetUrl, 'rule34video.com')) {
            if (!empty($video->embed_url)) {
                $referers[] = $video->embed_url;
            }
            $referers[] = 'https://rule34video.com/';
        }
        if (!empty($video->embed_url)) {
            $referers[] = $video->embed_url;
        }
        if (!empty($video->source_url)) {
            $referers[] = $video->source_url;
        }
        $targetHost = parse_url($targetUrl, PHP_URL_HOST);
        if ($targetHost) {
            $referers[] = 'https://' . $targetHost . '/';
        }
        $referers[] = null; // Try with no Referer header
        $referers = array_unique($referers);

        $caBundle = storage_path('certs/cacert.pem');

        $client = new Client([
            'verify' => is_file($caBundle) ? $caBundle : true,
            'timeout' => 30,
        ]);

        $response = null;
        foreach ($referers as $ref) {
            $headers = [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Accept' => '*/*',
            ];
            if ($ref) {
                $headers['Referer'] = $ref;
            }
            if ($request->hasHeader('Range')) {
                $headers['Range'] = $request->header('Range');
            }

            try {
                $candidate = $client->request('GET', $targetUrl, [
                    'headers' => $headers,
                    'stream' => true,
                    'http_errors' => false,
                ]);

                $code = $candidate->getStatusCode();
                $cType = strtolower($candidate->getHeaderLine('Content-Type'));

                // Reject if tracking pixel image/gif or >= 400
                if ($code < 400 && !str_contains($cType, 'image/gif')) {
                    $response = $candidate;
                    break;
                }
            } catch (\Throwable $e) {}
        }

        if (!$response || $response->getStatusCode() >= 400) {
            abort(404, 'Video stream could not be loaded.');
        }

        $statusCode = $response->getStatusCode();
        $contentType = $response->getHeaderLine('Content-Type') ?: 'video/mp4';
        $contentLength = $response->getHeaderLine('Content-Length');
        $contentRange = $response->getHeaderLine('Content-Range');
        $acceptRanges = $response->getHeaderLine('Accept-Ranges') ?: 'bytes';

        $origin = $request->header('Origin');
        $allowedOrigin = $origin && in_array(strtolower(parse_url($origin, PHP_URL_HOST) ?? ''), ['localhost', '127.0.0.1', strtolower($request->getHost()), 'uncensoredhentaihd.com', 'www.uncensoredhentaihd.com'], true)
            ? $origin
            : url('/');

        $responseHeaders = [
            'Content-Type' => $contentType,
            'Accept-Ranges' => $acceptRanges,
            'Access-Control-Allow-Origin' => $allowedOrigin,
            'Access-Control-Allow-Credentials' => 'true',
            'Cache-Control' => 'no-cache, no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($contentLength) {
            $responseHeaders['Content-Length'] = $contentLength;
        }
        if ($contentRange) {
            $responseHeaders['Content-Range'] = $contentRange;
        }

        $body = $response->getBody();

        return new StreamedResponse(function () use ($body) {
            while (!$body->eof()) {
                echo $body->read(1024 * 64);
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }
        }, $statusCode, $responseHeaders);
    }
}
