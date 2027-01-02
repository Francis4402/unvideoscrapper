@extends('layouts.app')

@section('title', $video->seo_title)
@section('meta_description', $video->seo_summary)
@section('meta_keywords', $video->seo_keywords)
@section('og_type', 'video.other')
@section('og_image', $video->thumbnail_url ?: '')
@section('canonical_url', route('videos.watch', $video->slug ?: $video->id))

@push('schema')
@php
    $parts = array_map('intval', explode(':', $video->duration ?? ''));
    $totalSeconds = count($parts) === 3 ? ($parts[0] * 3600 + $parts[1] * 60 + $parts[2]) : (count($parts) === 2 ? ($parts[0] * 60 + $parts[1]) : ($parts[0] ?? null));
    $thumb = $video->thumbnail_url;
    if ($thumb && Str::startsWith($thumb, '//')) {
        $thumb = 'https:' . $thumb;
    } elseif ($thumb && !Str::startsWith($thumb, 'http')) {
        $thumb = url($thumb);
    }
    $thumb = $thumb ?: url('/favicon.ico');
@endphp
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "VideoObject",
    "name": {!! json_encode($video->seo_title) !!},
    "description": {!! json_encode($video->seo_summary) !!},
    "keywords": {!! json_encode($video->seo_keywords) !!},
    "genre": ["Hentai", "Anime", "Animation"],
    "isFamilyFriendly": "false",
    "thumbnailUrl": [
        {!! json_encode($thumb) !!}
    ],
    "uploadDate": "{{ $video->created_at->toIso8601String() }}",
    @if($totalSeconds)
    "duration": "PT{{ $totalSeconds }}S",
    @endif
    "interactionStatistic": {
        "@type": "InteractionCounter",
        "interactionType": { "@type": "WatchAction" },
        "userInteractionCount": {{ 14200 + (abs(crc32($video->id)) % 34800) }}
    },
    "author": {
        "@type": "Organization",
        "name": "UncensoredHentaiHD",
        "url": "{{ url('/') }}"
    },
    "contentUrl": "{{ route('stream.proxy', $video->id) }}",
    "embedUrl": "{{ route('videos.embed', $video->slug ?: $video->id) }}"
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
        {
            "@type": "ListItem",
            "position": 1,
            "name": "Hentai Videos",
            "item": "{{ route('home') }}"
        },
        {
            "@type": "ListItem",
            "position": 2,
            "name": "{{ addslashes($video->display_title) }}",
            "item": "{{ route('videos.watch', $video->slug ?: $video->id) }}"
        }
    ]
}
</script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <!-- Top Navigation Breadcrumb -->
    <div class="flex items-center justify-between mb-4">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm text-zinc-400 hover:text-white transition">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            <span>Back to Videos</span>
        </a>

        @if($video->duration)
            <span class="px-2.5 py-1 rounded-md bg-zinc-800 text-zinc-300 text-xs border border-zinc-700">
                <i class="fa-regular fa-clock mr-1 text-rose-400"></i> {{ $video->duration }}
            </span>
        @endif
    </div>

    <!-- Main Player Area -->
    <div id="player-container-wrapper" class="w-full transition-all duration-300">
        <div class="relative w-full rounded-2xl overflow-hidden bg-black shadow-2xl border border-zinc-800/80 aspect-video">
            
            @if($videoType === 'embed' && empty($resolvedStreamUrl))
                <!-- Embedded Video Player - Confined strictly to this project -->
                <iframe
                    id="embed-player"
                    src="{{ $video->embed_url }}"
                    title="{{ $video->display_title }}"
                    class="w-full h-full border-0 absolute inset-0 z-10"
                    allow="accelerometer; autoplay *; clipboard-write; encrypted-media *; gyroscope; picture-in-picture; web-share; fullscreen"
                    sandbox="allow-scripts allow-same-origin allow-forms allow-presentation"
                    allowfullscreen
                ></iframe>
            @else
                <!-- Native Full-Length HTML5 / HLS Video Player -->
                <video
                    id="video-player"
                    playsinline
                    controls
                    preload="metadata"
                    poster="{{ $video->thumbnail_url ?: '' }}"
                    class="w-full h-full object-contain absolute inset-0 z-10 bg-black"
                >
                    @if($videoType !== 'hls' && !str_contains($resolvedStreamUrl ?? '', '.m3u8'))
                        <source src="{{ route('stream.proxy', $video->id) }}" type="video/mp4">
                        @if($resolvedStreamUrl)
                            <source src="{{ $resolvedStreamUrl }}" type="video/mp4">
                        @endif
                        @if($video->video_url && $video->video_url !== $resolvedStreamUrl)
                            <source src="{{ $video->video_url }}" type="video/mp4">
                        @endif
                    @endif
                    Your browser does not support HTML5 video.
                </video>

                <!-- Floating Unmute Audio Button for Main Video (Appears if browser autoplay muted audio) -->
                <div id="video-unmute-overlay" class="absolute top-4 left-4 z-20 hidden pointer-events-auto transition-all duration-300">
                    <button
                        type="button"
                        onclick="unmuteMainVideo()"
                        class="px-4 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-500 hover:to-amber-500 text-white font-bold text-xs flex items-center gap-2 shadow-2xl border border-white/20 transition hover:scale-105 active:scale-95 animate-pulse"
                    >
                        <i class="fa-solid fa-volume-high text-sm text-amber-300"></i>
                        <span>Tap to Turn Sound On 🔊</span>
                    </button>
                </div>
            @endif

            <!-- IN-STREAM VAST VIDEO AD OVERLAY -->
            <div id="instream-ad-overlay" class="absolute inset-0 z-20 hidden flex-col justify-between bg-black select-none">
                <video id="instream-ad-video" playsinline class="w-full h-full object-contain bg-black cursor-pointer"></video>
                
                <!-- Top Ad Info Bar -->
                <div class="absolute top-3 left-3 right-3 flex items-center justify-between z-30 pointer-events-none">
                    <span class="px-3 py-1.5 rounded-lg bg-black/80 backdrop-blur-md text-xs font-semibold text-white/90 border border-white/10 flex items-center gap-2 shadow-lg">
                        <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                        <span>Advertisement</span>
                        <span id="instream-ad-duration" class="text-zinc-400 font-mono text-[11px]">5s</span>
                    </span>
                    <a id="instream-ad-link" href="#" target="_blank" rel="noopener" class="pointer-events-auto px-3 py-1.5 rounded-lg bg-black/80 hover:bg-zinc-800 backdrop-blur-md text-xs font-medium text-white/90 border border-white/10 flex items-center gap-1.5 transition shadow-lg">
                        <span>Visit Advertiser</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-rose-400"></i>
                    </a>
                </div>

                <!-- Unmute Prompt Badge (if started muted) -->
                <div id="instream-ad-unmute" class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-30 hidden pointer-events-auto">
                    <button type="button" onclick="unmuteAd()" class="px-5 py-2.5 rounded-full bg-black/85 hover:bg-black backdrop-blur-md text-white font-bold text-xs flex items-center gap-2 border border-rose-500/50 shadow-2xl transition hover:scale-105 active:scale-95 animate-pulse">
                        <i class="fa-solid fa-volume-high text-rose-400"></i>
                        <span>Tap to Unmute</span>
                    </button>
                </div>

                <!-- Bottom Auto-Skip Countdown Message (Non-clickable) -->
                <div class="absolute bottom-4 right-4 z-30 flex items-center gap-3 pointer-events-none select-none">
                    <div id="instream-ad-skip" class="px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-2xl bg-black/80 backdrop-blur text-zinc-200 border border-white/15">
                        <span>Auto skip after</span>
                        <span id="instream-ad-countdown" class="text-rose-400 font-extrabold">5</span>s
                    </div>
                </div>

                <!-- Bottom Progress Bar -->
                <div class="absolute bottom-0 left-0 right-0 h-1.5 bg-white/20 z-30">
                    <div id="instream-ad-progress" class="h-full bg-gradient-to-r from-rose-500 via-pink-500 to-amber-400 w-0 transition-all duration-150"></div>
                </div>
            </div>

            <!-- CENTER COVER OVERLAY: Thumbnail Image & Centered Play Button -->
            <a
                id="player-cover"
                href="javascript:void(0)"
                role="button"
                aria-label="Play video"
                onclick="startPlayback()"
                class="absolute inset-0 z-30 flex flex-col items-center justify-center bg-black cursor-pointer group/cover transition-all duration-300 select-none"
            >
                <!-- Thumbnail Backdrop -->
                @if($video->thumbnail_url)
                    <img
                        src="{{ $video->thumbnail_url }}"
                        alt="{{ $video->display_title }}"
                        referrerpolicy="no-referrer"
                        class="absolute inset-0 w-full h-full object-cover opacity-50 group-hover/cover:scale-105 transition-transform duration-700"
                        onerror="if(!this.dataset.proxied){this.dataset.proxied='1'; this.src='{{ route('image.proxy') }}?url=' + encodeURIComponent('{{ $video->thumbnail_url }}');}"
                    >
                @endif

                <!-- Dark Vignette Gradient -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-black/60 pointer-events-none"></div>

                <!-- Big Centered Play Button -->
                <div class="relative z-10 flex flex-col items-center justify-center pointer-events-none">
                    <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-full bg-gradient-to-tr from-rose-600 to-amber-600 text-white flex items-center justify-center shadow-2xl shadow-rose-600/50 play-pulse group-hover/cover:scale-110 active:scale-95 transition-transform duration-300">
                        <i class="fa-solid fa-play text-2xl sm:text-3xl ml-1 text-white"></i>
                    </div>
                    <span class="mt-4 px-4 py-1.5 rounded-full bg-black/70 backdrop-blur border border-white/10 text-xs sm:text-sm font-semibold tracking-wider uppercase text-white/90 shadow">
                        Click to Watch Full Video
                    </span>
                </div>
            </a>

        </div>
    </div>

    <!-- Video Controls & Action Bar -->
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 p-4 rounded-xl bg-zinc-900/80 border border-zinc-800">
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                id="btn-theater"
                onclick="toggleTheaterMode()"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 flex items-center gap-1.5 transition"
            >
                <i class="fa-solid fa-expand text-rose-400"></i>
                <span id="theater-text">Theater</span>
            </button>

            <button
                type="button"
                onclick="openShareModal()"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 flex items-center gap-1.5 transition"
            >
                <i class="fa-solid fa-share-nodes text-amber-400"></i>
                <span>Share &amp; Embed</span>
            </button>

            <a
                href="{{ route('videos.random') }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gradient-to-r from-rose-600/30 to-pink-600/30 text-rose-300 border border-rose-500/40 hover:border-rose-400 hover:text-white flex items-center gap-1.5 transition shadow-sm"
                title="Watch another random video"
            >
                <i class="fa-solid fa-shuffle text-pink-400 text-xs"></i>
                <span>Next Random</span>
            </a>

            @if($video->video_url)
                <a
                    href="{{ route('stream.proxy', $video->id) }}"
                    download="{{ Str::slug($video->title) }}.mp4"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 flex items-center gap-1.5 transition"
                >
                    <i class="fa-solid fa-download text-emerald-400"></i>
                    <span>Download</span>
                </a>
            @endif
        </div>

        <div class="text-xs text-zinc-400">
            <span><i class="fa-regular fa-calendar mr-1"></i> {{ $video->created_at->format('M d, Y') }}</span>
        </div>
    </div>

    <!-- Below Player Ad Slot (728x90 / 300x250) -->
    @include('partials.ads.slot', ['slot' => 'watch_below_player', 'class' => 'mt-6'])

    <!-- Video Details & Related Grid -->
    <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Video Details -->
        <div class="lg:col-span-2 space-y-4">
            <!-- Category Badges for Onclick Search -->
            <div class="flex flex-wrap items-center gap-2">
                @foreach($video->categories as $vcat)
                    <a
                        href="{{ route('videos.category', $vcat['slug']) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-zinc-800/80 hover:bg-rose-950/60 text-zinc-300 hover:text-rose-300 border border-zinc-700/80 hover:border-rose-600/50 transition"
                    >
                        <i class="{{ $vcat['icon'] }} text-xs text-rose-400"></i>
                        <span>{{ $vcat['name'] }}</span>
                    </a>
                @endforeach
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                {{ $video->display_title }}
            </h1>

            <!-- High-CTR Streaming & Quality Specs Bar -->
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-zinc-300">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-950/40 text-emerald-400 border border-emerald-500/30">
                    <i class="fa-solid fa-circle-check text-[10px]"></i> 1080p Full HD
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-rose-950/40 text-rose-400 border border-rose-500/30">
                    <i class="fa-solid fa-eye text-[10px]"></i> Uncensored
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-amber-950/40 text-amber-400 border border-amber-500/30">
                    <i class="fa-solid fa-closed-captioning text-[10px]"></i> English Sub
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-amber-950/40 text-amber-400 border border-amber-500/30">
                    <i class="fa-solid fa-bolt text-[10px]"></i> Bufferless CDN
                </span>
                @if($video->duration)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-zinc-800 text-zinc-300 border border-zinc-700">
                    <i class="fa-regular fa-clock text-[10px]"></i> {{ $video->duration }}
                </span>
                @endif
            </div>

            <!-- Authentic SEO Narrative Description Box -->
            <div class="p-5 rounded-2xl bg-zinc-900/60 border border-zinc-800 text-zinc-300 text-sm leading-relaxed space-y-3">
                <div class="flex items-center justify-between text-xs text-zinc-400 pb-2 border-b border-zinc-800/80">
                    <span class="font-bold text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-info text-rose-400"></i> Video Story &amp; Details
                    </span>
                    <span class="text-[11px] text-emerald-400 font-semibold"><i class="fa-solid fa-shield-halved mr-1"></i> Verified Stream</span>
                </div>
                <p class="whitespace-pre-line text-zinc-300">{{ $video->seo_description }}</p>
            </div>

            <!-- High-Traffic Trending SEO Keywords & Related Topics Tag Cloud -->
            <div class="p-4 rounded-2xl bg-zinc-900/40 border border-zinc-800/80 space-y-2.5">
                <div class="text-xs font-bold text-zinc-300 flex items-center gap-2">
                    <i class="fa-solid fa-tags text-rose-400"></i>
                    <span>Related Search Topics &amp; Popular Keywords</span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    @php
                        $topicTags = [
                            'watch hentai', 'uncensored hentai', '3d hentai', 'full hentai episode',
                            'english sub anime', '1080p hd', 'rule34 video', 'hanime streaming',
                            'hentai haven', 'gangbang anime', 'cartoon porn', 'milf hentai', 'yorustream'
                        ];
                        foreach($video->categories as $c) {
                            $topicTags[] = strtolower($c['name']);
                        }
                        $topicTags = array_unique($topicTags);
                    @endphp
                    @foreach($topicTags as $tag)
                        <a
                            href="{{ route('home', ['q' => $tag]) }}"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-zinc-800/70 hover:bg-rose-950/60 text-zinc-400 hover:text-rose-300 border border-zinc-700/60 hover:border-rose-600/40 transition"
                        >
                            <span class="text-rose-500/70">#</span><span>{{ ucwords($tag) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right: Related Videos -->
        <div class="space-y-4">
            <!-- Sidebar Ad Slot (300x250) -->
            @include('partials.ads.slot', ['slot' => 'watch_sidebar'])

            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-fire text-rose-400"></i> More Videos
            </h3>

            @if($relatedVideos->count() > 0)
                <div class="space-y-3">
                    @foreach($relatedVideos as $rel)
                        <a href="{{ route('videos.watch', $rel->slug ?: $rel->id) }}" class="flex items-center gap-3 p-2 rounded-xl bg-zinc-900/60 hover:bg-zinc-800/80 border border-zinc-800 group transition">
                            <div class="relative w-28 aspect-video rounded-lg overflow-hidden bg-zinc-950 flex-shrink-0">
                                @if($rel->thumbnail_url)
                                    <img
                                        src="{{ $rel->thumbnail_url }}"
                                        alt="{{ $rel->display_title }}"
                                        referrerpolicy="no-referrer"
                                        onerror="if(!this.dataset.proxied){this.dataset.proxied='1'; this.src='{{ route('image.proxy') }}?url=' + encodeURIComponent('{{ $rel->thumbnail_url }}');} else {this.src='https://placehold.co/640x360/1e293b/cbd5e1?text=Video';}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition"
                                    >
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-zinc-950 text-zinc-600">
                                        <i class="fa-solid fa-play text-xs text-rose-500/50"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-semibold text-zinc-200 group-hover:text-rose-300 line-clamp-2 transition">
                                    {{ $rel->display_title }}
                                </h4>
                                @if($rel->duration)
                                    <span class="text-[10px] text-zinc-400 mt-1 block">
                                        {{ $rel->duration }}
                                    </span>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            <!-- Second Sidebar Ad Slot (300x250) -->
            @include('partials.ads.slot', ['slot' => 'watch_sidebar_2'])

            <a href="{{ route('home') }}" class="block w-full py-2.5 rounded-xl text-center text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 transition">
                <i class="fa-solid fa-house mr-1 text-rose-400"></i> Back to All Videos
            </a>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    const streamUrl = "{{ $resolvedStreamUrl ?: ($video->video_url ?: route('stream.proxy', $video->id)) }}";
    const proxyUrl = "{{ route('stream.proxy', $video->id) }}";
    const directUrl = "{{ $resolvedStreamUrl ?: $video->video_url }}";
    const videoType = "{{ $videoType }}";
    let hlsInstance = null;
    let mainPlyrInstance = null;
    let isHlsReady = false;
    let triedFallback = false;

    // Initialize Hls.js and Plyr early on DOMContentLoaded so player is ready before 10s ad ends
    document.addEventListener('DOMContentLoaded', function() {
        const video = document.getElementById('video-player');

        if (video && window.Plyr && !mainPlyrInstance) {
            mainPlyrInstance = new Plyr(video, {
                controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'mute', 'volume', 'settings', 'fullscreen'],
                hideControls: true,
                clickToPlay: true,
                resetOnEnd: false,
            });
        }

        if (video && (videoType === 'hls' || streamUrl.includes('.m3u8'))) {
            if (window.Hls && Hls.isSupported()) {
                hlsInstance = new Hls({
                    enableWorker: true,
                    lowLatencyMode: false,
                });
                hlsInstance.loadSource(streamUrl);
                hlsInstance.attachMedia(video);
                hlsInstance.on(Hls.Events.MANIFEST_PARSED, function() {
                    isHlsReady = true;
                    console.log('Full-length HLS stream loaded and ready.');
                });
                hlsInstance.on(Hls.Events.ERROR, function(event, data) {
                    if (data.fatal) {
                        console.warn('HLS stream fatal error:', data);
                        if (!triedFallback && directUrl && !directUrl.includes('.m3u8')) {
                            triedFallback = true;
                            hlsInstance.destroy();
                            video.src = directUrl;
                            video.load();
                            video.play().catch(function(e) { console.warn(e); });
                        }
                    }
                });
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                video.src = streamUrl;
            }
        }

        // Auto fallback if proxy stream fails or direct fails
        if (video) {
            video.addEventListener('error', function() {
                console.warn('Video playback error encountered on current source.');
                if (!triedFallback) {
                    triedFallback = true;
                    const cur = video.currentSrc || video.src || '';
                    if (cur.includes('/stream-proxy/') && directUrl && !directUrl.includes('.m3u8')) {
                        console.log('Flipping from proxy to direct URL:', directUrl);
                        video.src = directUrl;
                        video.load();
                        video.play().catch(function(e) { console.warn(e); });
                    } else if (!cur.includes('/stream-proxy/') && proxyUrl) {
                        console.log('Flipping to proxy stream:', proxyUrl);
                        video.src = proxyUrl;
                        video.load();
                        video.play().catch(function(e) { console.warn(e); });
                    }
                }
            }, true);
        }
    });

    // In-stream VAST configuration
    const instreamConfig = {
        enabled: {{ (config('ads.enabled', true) && config('ads.instream.enabled', true)) ? 'true' : 'false' }},
        vastUrl: @json(config('ads.instream.vast_url', '')),
        fallbackVideoUrl: @json(config('ads.instream.fallback_video_url', 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4')),
        fallbackSponsorUrl: @json(config('ads.instream.fallback_sponsor_url', config('ads.slots.watch_sidebar.url') ?: config('ads.onclick.url', ''))),
        duration: {{ (int) config('ads.instream.duration', 10) }},
        skipOffset: {{ (int) config('ads.instream.skip_offset', 5) }}
    };

    let adPlayed = false;
    let isSkipped = false;
    let adInterval = null;
    let userInteractedSound = false;

    function unmuteAd() {
        userInteractedSound = true;
        const adVideo = document.getElementById('instream-ad-video');
        const unmuteBtn = document.getElementById('instream-ad-unmute');
        if (adVideo) {
            adVideo.muted = false;
            adVideo.volume = 1.0;
        }
        if (unmuteBtn) {
            unmuteBtn.classList.add('hidden');
        }
    }

    function unmuteMainVideo() {
        userInteractedSound = true;
        const video = document.getElementById('video-player');
        if (video) {
            video.muted = false;
            video.volume = 1.0;
        }
        const unmuteOverlay = document.getElementById('video-unmute-overlay');
        if (unmuteOverlay) {
            unmuteOverlay.classList.add('hidden');
        }
    }

    function checkVideoMutedState() {
        const video = document.getElementById('video-player');
        const unmuteOverlay = document.getElementById('video-unmute-overlay');
        if (!video || !unmuteOverlay) return;

        if (video.muted || video.volume === 0) {
            unmuteOverlay.classList.remove('hidden');
        } else {
            unmuteOverlay.classList.add('hidden');
        }
    }

    // Global Audio Gesture Unlock: The very first click or tap anywhere on page turns sound on
    function registerGlobalAudioUnlock() {
        const unlock = function() {
            userInteractedSound = true;
            const adVideo = document.getElementById('instream-ad-video');
            const unmuteAdBtn = document.getElementById('instream-ad-unmute');
            if (adVideo && !adVideo.paused && (adVideo.muted || adVideo.volume === 0)) {
                adVideo.muted = false;
                adVideo.volume = 1.0;
                if (unmuteAdBtn) unmuteAdBtn.classList.add('hidden');
            }
            const video = document.getElementById('video-player');
            if (video && (video.muted || video.volume === 0)) {
                video.muted = false;
                video.volume = 1.0;
                checkVideoMutedState();
            }
        };
        ['click', 'touchstart', 'pointerdown', 'keydown'].forEach(evt => {
            window.addEventListener(evt, unlock, { capture: true });
        });
    }
    registerGlobalAudioUnlock();

    function playMainVideo() {
        if (adInterval) {
            clearInterval(adInterval);
            adInterval = null;
        }

        const adOverlay = document.getElementById('instream-ad-overlay');
        const adVideo = document.getElementById('instream-ad-video');
        if (adVideo) {
            adVideo.onclick = null;
            adVideo.pause();
            adVideo.removeAttribute('src');
            adVideo.load();
        }
        if (adOverlay) {
            adOverlay.classList.add('hidden');
            adOverlay.style.display = 'none';
            adOverlay.style.pointerEvents = 'none';
        }

        const cover = document.getElementById('player-cover');
        if (cover) {
            cover.onclick = null;
            cover.style.display = 'none';
            cover.style.pointerEvents = 'none';
        }

        const video = document.getElementById('video-player');
        const embedIframe = document.getElementById('embed-player');

        if (embedIframe && embedIframe.src) {
            try {
                const u = new URL(embedIframe.src);
                u.searchParams.set('autoplay', '1');
                u.searchParams.set('autostart', '1');
                if (!userInteractedSound) {
                    u.searchParams.set('mute', '1');
                }
                embedIframe.src = u.toString();
            } catch (e) {}
        }

        if (video) {
            video.controls = true;
            video.volume = 1.0;
            if (!video.src && video.querySelector('source')) {
                video.src = video.querySelector('source').src;
            }

            video.addEventListener('volumechange', checkVideoMutedState);
            video.addEventListener('play', function() {
                if (userInteractedSound && video.muted) {
                    video.muted = false;
                    video.volume = 1.0;
                }
                checkVideoMutedState();
            });

            // Start muted if browser has no user gesture yet so autoplay starts immediately
            video.muted = !userInteractedSound;
            const startAttempt = mainPlyrInstance ? mainPlyrInstance.play() : video.play();
            if (startAttempt && typeof startAttempt.then === 'function') {
                startAttempt.then(() => {
                    checkVideoMutedState();
                }).catch(function(err) {
                    console.warn('Browser autoplay policy forced muted mode, using muted autoplay:', err);
                    video.muted = true;
                    video.volume = 1.0;
                    const mutedAttempt = mainPlyrInstance ? mainPlyrInstance.play() : video.play();
                    if (mutedAttempt && typeof mutedAttempt.then === 'function') {
                        mutedAttempt.then(() => {
                            checkVideoMutedState();
                        }).catch(function(e) { console.warn('Muted play error:', e); });
                    }
                });
            }
            setTimeout(checkVideoMutedState, 350);
        }
    }

    async function parseVastTag(url, depth = 0) {
        if (depth > 4 || !url) return null;
        try {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 4000);
            const resp = await fetch(url, {
                signal: controller.signal,
                headers: { 'Accept': 'application/xml, text/xml, */*' }
            });
            clearTimeout(timeoutId);
            if (!resp.ok) return null;
            const xmlText = await resp.text();
            const doc = new DOMParser().parseFromString(xmlText, 'text/xml');

            const impressions = [];
            const clickTrackings = [];

            doc.querySelectorAll('Impression').forEach(el => {
                const u = el.textContent.trim();
                if (u) impressions.push(u);
            });
            doc.querySelectorAll('ClickTracking').forEach(el => {
                const u = el.textContent.trim();
                if (u) clickTrackings.push(u);
            });

            // Follow Wrapper if present
            const wrapperTag = doc.querySelector('VASTAdTagURI');
            if (wrapperTag && wrapperTag.textContent.trim()) {
                const sub = await parseVastTag(wrapperTag.textContent.trim(), depth + 1);
                if (sub) {
                    return {
                        ...sub,
                        impressions: [...impressions, ...(sub.impressions || [])],
                        clickTrackings: [...clickTrackings, ...(sub.clickTrackings || [])]
                    };
                }
            }

            // Find MediaFile (prefer MP4)
            const mediaList = Array.from(doc.querySelectorAll('MediaFile'));
            const selected = mediaList.find(m => (m.getAttribute('type') || '').includes('mp4')) || mediaList[0];
            if (!selected || !selected.textContent.trim()) return null;

            // Skip offset
            let skipSec = instreamConfig.skipOffset || 5;
            const linear = doc.querySelector('Linear');
            if (linear && linear.getAttribute('skipoffset')) {
                const raw = linear.getAttribute('skipoffset').trim();
                if (raw.includes(':')) {
                    const parts = raw.split(':').map(Number);
                    skipSec = (parts[0] * 3600) + (parts[1] * 60) + (parts[2] || 0);
                } else if (!raw.endsWith('%')) {
                    const parsed = parseInt(raw, 10);
                    if (!isNaN(parsed) && parsed > 0) skipSec = parsed;
                }
            }

            const clickThroughEl = doc.querySelector('ClickThrough');
            const clickThrough = clickThroughEl ? clickThroughEl.textContent.trim() : '';

            return {
                mediaUrl: selected.textContent.trim(),
                clickThrough: clickThrough,
                skipOffset: Math.max(1, skipSec),
                impressions: impressions,
                clickTrackings: clickTrackings
            };
        } catch (e) {
            console.warn('VAST parse error:', e);
            return null;
        }
    }

    function pingTrackers(urls) {
        if (!Array.isArray(urls)) return;
        urls.forEach(u => {
            if (!u) return;
            try {
                const img = new Image();
                img.src = u;
            } catch (e) {}
        });
    }

    // Start playback automatically on load or when user interacts
    async function startPlayback(event) {
        if (adPlayed) return;
        adPlayed = true;

        const cover = document.getElementById('player-cover');

        // 1. Hide cover overlay cleanly without needing user click
        if (cover) {
            cover.style.opacity = '0';
            setTimeout(() => {
                cover.style.display = 'none';
                cover.style.pointerEvents = 'none';
            }, 300);
        }

        // 2. Play In-Stream Video Ad before main video if enabled
        if (instreamConfig.enabled) {
            const adOverlay = document.getElementById('instream-ad-overlay');
            const adVideo = document.getElementById('instream-ad-video');
            const adLink = document.getElementById('instream-ad-link');
            const adSkip = document.getElementById('instream-ad-skip');
            const adCountdown = document.getElementById('instream-ad-countdown');
            const adDuration = document.getElementById('instream-ad-duration');
            const adProgress = document.getElementById('instream-ad-progress');
            const unmuteBtn = document.getElementById('instream-ad-unmute');

            if (adOverlay && adVideo) {
                adOverlay.classList.remove('hidden');
                adOverlay.style.display = 'flex';

                let adMediaUrl = null;
                let adTargetUrl = instreamConfig.fallbackSponsorUrl || '#';
                let impressions = [];
                let clickTrackings = [];

                if (instreamConfig.vastUrl) {
                    try {
                        const vastData = await parseVastTag(instreamConfig.vastUrl);
                        if (vastData && vastData.mediaUrl) {
                            adMediaUrl = vastData.mediaUrl;
                            if (vastData.clickThrough) adTargetUrl = vastData.clickThrough;
                            if (vastData.impressions) impressions = vastData.impressions;
                            if (vastData.clickTrackings) clickTrackings = vastData.clickTrackings;
                        }
                    } catch (e) {
                        console.warn('VAST fetch error, falling back to promo ad:', e);
                    }
                }

                if (!adMediaUrl) {
                    adMediaUrl = instreamConfig.fallbackVideoUrl;
                }

                if (!adMediaUrl) {
                    playMainVideo();
                    return;
                }

                // Fire Impressions
                pingTrackers(impressions);

                // Setup Ad Video Source
                adVideo.src = adMediaUrl;
                adVideo.currentTime = 0;

                // Never send users to exoclick.com / splash.php / click.php?idzone=
                if (adTargetUrl && (adTargetUrl.toLowerCase().includes('exoclick.com') || adTargetUrl.toLowerCase().includes('splash.php') || adTargetUrl.toLowerCase().includes('click.php?idzone='))) {
                    adTargetUrl = '#';
                }

                // Setup ClickThrough
                if (adLink) {
                    if (!adTargetUrl || adTargetUrl === '#') {
                        adLink.classList.add('hidden');
                    } else {
                        adLink.classList.remove('hidden');
                        adLink.href = adTargetUrl;
                        adLink.onclick = function() {
                            pingTrackers(clickTrackings);
                        };
                    }
                }
                adVideo.onclick = function() {
                    if (adTargetUrl && adTargetUrl !== '#') {
                        pingTrackers(clickTrackings);
                        window.open(adTargetUrl, '_blank');
                    }
                };

                // Setup Auto-Skip Countdown from config (5s default, no manual skip button)
                const totalAdSeconds = Math.max(1, instreamConfig.duration || 5);
                let elapsedSeconds = 0;

                function triggerSkip() {
                    if (isSkipped) return;
                    isSkipped = true;
                    if (adInterval) {
                        clearInterval(adInterval);
                        adInterval = null;
                    }
                    playMainVideo();
                }

                // Tick interval: updates countdown message and auto-closes ad at totalAdSeconds (5s)
                adInterval = setInterval(function() {
                    elapsedSeconds++;
                    const remaining = Math.max(0, totalAdSeconds - elapsedSeconds);

                    if (adProgress) {
                        adProgress.style.width = Math.min(100, (elapsedSeconds / totalAdSeconds) * 100) + '%';
                    }
                    if (adDuration) {
                        adDuration.textContent = remaining + 's';
                    }
                    if (adCountdown) {
                        adCountdown.textContent = remaining;
                    }

                    if (elapsedSeconds >= totalAdSeconds) {
                        triggerSkip();
                    }
                }, 1000);

                adVideo.ontimeupdate = function() {
                    const cur = adVideo.currentTime || 0;
                    if (cur >= totalAdSeconds) {
                        triggerSkip();
                    }
                };

                adVideo.onended = function() {
                    triggerSkip();
                };

                adVideo.onerror = function() {
                    console.warn('In-stream ad playback error, resuming main video.');
                    triggerSkip();
                };

                // Hard safety timeout: auto-skip guaranteed at totalAdSeconds + 0.5s
                setTimeout(function() {
                    if (!isSkipped) {
                        triggerSkip();
                    }
                }, (totalAdSeconds * 1000) + 500);

                // Play ad video: start muted if no user gesture yet so browser autoplay never stalls
                adVideo.playsInline = true;
                adVideo.muted = !userInteractedSound;
                adVideo.volume = 1.0;
                if (adVideo.muted && unmuteBtn) {
                    unmuteBtn.classList.remove('hidden');
                }
                const playPromise = adVideo.play();
                if (playPromise !== undefined) {
                    playPromise.catch(function(e) {
                        console.log('Ad autoplay fallback to muted:', e);
                        adVideo.muted = true;
                        adVideo.play().catch(function(err) {
                            console.warn('Ad playback error:', err);
                            triggerSkip();
                        });
                        if (unmuteBtn) {
                            unmuteBtn.classList.remove('hidden');
                        }
                    });
                }
                return;
            }
        }

        // 3. Fallback: Directly start main video playback
        playMainVideo();
    }

    // Auto-trigger video ad autoplay on landing / clicking on video card
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            startPlayback();
        }, 120);
    });

    // Theater Mode Toggle
    let isTheater = false;
    function toggleTheaterMode() {
        const wrapper = document.getElementById('player-container-wrapper');
        const theaterText = document.getElementById('theater-text');
        isTheater = !isTheater;

        if (isTheater) {
            wrapper.classList.remove('max-w-7xl');
            wrapper.classList.add('w-full', 'max-w-none');
            theaterText.textContent = 'Exit Theater';
        } else {
            wrapper.classList.remove('w-full', 'max-w-none');
            theaterText.textContent = 'Theater Mode';
        }
    }

    // Share Modal
    function openShareModal() {
        const modal = document.getElementById('share-modal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeShareModal() {
        const modal = document.getElementById('share-modal');
        if (modal) modal.classList.add('hidden');
    }

    // Share link copy
    function copyWatchLink() {
        navigator.clipboard.writeText(window.location.href).then(() => {
            const btn = document.getElementById('copy-share-btn');
            if (btn) {
                const orig = btn.innerText;
                btn.innerText = 'Copied!';
                setTimeout(() => { btn.innerText = orig; }, 2000);
            }
        });
    }

    // Embed code copy
    function copyEmbedCode() {
        const embedText = document.getElementById('embed-code-text');
        if (embedText) {
            navigator.clipboard.writeText(embedText.value).then(() => {
                const btn = document.getElementById('copy-embed-btn');
                if (btn) {
                    const orig = btn.innerText;
                    btn.innerText = 'Copied!';
                    setTimeout(() => { btn.innerText = orig; }, 2000);
                }
            });
        }
    }
</script>

<!-- Share & Embed Modal -->
<div id="share-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
    <div class="relative w-full max-w-lg bg-zinc-900 border border-zinc-800 rounded-2xl shadow-2xl overflow-hidden p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-zinc-800 pb-3">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-share-nodes text-rose-400"></i> Share &amp; Embed Video
            </h3>
            <button type="button" onclick="closeShareModal()" class="text-zinc-400 hover:text-white text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Direct Link -->
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">Direct Page Link</label>
            <div class="flex items-center gap-2">
                <input type="text" readonly value="{{ route('videos.watch', $video->slug ?: $video->id) }}" class="flex-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-zinc-300 select-all outline-none">
                <button type="button" id="copy-share-btn" onclick="copyWatchLink()" class="px-4 py-2 bg-gradient-to-r from-rose-600 to-amber-600 text-white rounded-xl text-xs font-bold shrink-0 hover:opacity-90 transition">
                    Copy
                </button>
            </div>
        </div>

        <!-- Social Share Buttons -->
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-2">Share on Social &amp; Communities</label>
            <div class="grid grid-cols-4 gap-2">
                <a href="https://t.me/share/url?url={{ urlencode(route('videos.watch', $video->slug ?: $video->id)) }}&text={{ urlencode($video->clean_title) }}" target="_blank" rel="noopener" class="p-2.5 rounded-xl bg-[#229ED9]/15 border border-[#229ED9]/30 text-[#229ED9] hover:bg-[#229ED9]/30 flex flex-col items-center gap-1 transition text-center">
                    <i class="fa-brands fa-telegram text-base"></i>
                    <span class="text-[10px] font-semibold">Telegram</span>
                </a>
                <a href="https://twitter.com/intent/tweet?text={{ urlencode($video->clean_title) }}&url={{ urlencode(route('videos.watch', $video->slug ?: $video->id)) }}" target="_blank" rel="noopener" class="p-2.5 rounded-xl bg-sky-500/15 border border-sky-500/30 text-sky-400 hover:bg-sky-500/30 flex flex-col items-center gap-1 transition text-center">
                    <i class="fa-brands fa-x-twitter text-base"></i>
                    <span class="text-[10px] font-semibold">Twitter / X</span>
                </a>
                <a href="https://reddit.com/submit?url={{ urlencode(route('videos.watch', $video->slug ?: $video->id)) }}&title={{ urlencode($video->clean_title) }}" target="_blank" rel="noopener" class="p-2.5 rounded-xl bg-[#FF4500]/15 border border-[#FF4500]/30 text-[#FF4500] hover:bg-[#FF4500]/30 flex flex-col items-center gap-1 transition text-center">
                    <i class="fa-brands fa-reddit-alien text-base"></i>
                    <span class="text-[10px] font-semibold">Reddit</span>
                </a>
                <a href="https://api.whatsapp.com/send?text={{ urlencode($video->clean_title . ' ' . route('videos.watch', $video->slug ?: $video->id)) }}" target="_blank" rel="noopener" class="p-2.5 rounded-xl bg-[#25D366]/15 border border-[#25D366]/30 text-[#25D366] hover:bg-[#25D366]/30 flex flex-col items-center gap-1 transition text-center">
                    <i class="fa-brands fa-whatsapp text-base"></i>
                    <span class="text-[10px] font-semibold">WhatsApp</span>
                </a>
            </div>
        </div>

        <!-- iFrame Embed Code -->
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">Embed on Website / Blog</label>
            <div class="flex items-center gap-2">
                <input id="embed-code-text" type="text" readonly value='&lt;iframe src="{{ route('videos.embed', $video->slug ?: $video->id) }}" width="100%" height="450" frameborder="0" allowfullscreen&gt;&lt;/iframe&gt;' class="flex-1 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-zinc-400 font-mono select-all outline-none">
                <button type="button" id="copy-embed-btn" onclick="copyEmbedCode()" class="px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 rounded-xl text-xs font-semibold shrink-0 transition">
                    Copy Code
                </button>
            </div>
        </div>
    </div>
</div>
</script>
@endpush
