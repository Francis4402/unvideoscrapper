<?php

namespace App\Http\Controllers;

use App\Support\SafeUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;

class ImageProxyController extends Controller
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    /**
     * Proxy external video thumbnails to bypass hotlink and CORS protections.
     *
     * Only public http(s) images are fetched: internal addresses are rejected
     * and non-image responses are never relayed, so this cannot be used as an
     * SSRF gateway or an arbitrary-content mirror.
     */
    public function proxy(Request $request)
    {
        $url = (string) $request->query('url', '');

        if (!filter_var($url, FILTER_VALIDATE_URL) || !SafeUrl::isPublicHttpUrl($url)) {
            return $this->placeholder('No+Image');
        }

        try {
            $parsedUrl = parse_url($url);
            $domain = $parsedUrl['host'] ?? '';

            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Referer' => $domain ? "https://{$domain}/" : $url,
                'Accept' => 'image/avif,image/webp,image/apng,image/svg+xml,image/*,*/*;q=0.8',
            ])
            ->timeout(8)
            ->withoutRedirecting()
            ->get($url);

            if (!$response->successful()) {
                return $this->placeholder('Image+Unavailable');
            }

            $contentType = strtolower((string) ($response->header('Content-Type') ?: ''));

            if (!str_starts_with($contentType, 'image/')) {
                return $this->placeholder('Image+Unavailable');
            }

            $body = $response->body();

            if ($body === '' || strlen($body) > self::MAX_BYTES) {
                return $this->placeholder('Image+Too+Large');
            }

            return Response::make($body, 200, [
                'Content-Type' => $contentType,
                'Cache-Control' => 'public, max-age=86400',
                'Access-Control-Allow-Origin' => '*',
            ]);
        } catch (\Throwable $e) {
            return $this->placeholder('Error+Loading');
        }
    }

    protected function placeholder(string $text)
    {
        return redirect('https://placehold.co/640x360/1e293b/cbd5e1?text=' . $text);
    }
}
