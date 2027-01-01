<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="strict-origin-when-cross-origin">

    <!-- Google Search Console Verification -->
    @if(env('GOOGLE_SITE_VERIFICATION'))
    <meta name="google-site-verification" content="{{ env('GOOGLE_SITE_VERIFICATION') }}">
    @endif

    <title>@yield('title', 'UncensoredHentaiHD — Free HD Anime & Hentai Streaming Hub')</title>
    <meta name="description" content="@yield('meta_description', 'Discover UncensoredHentaiHD: stream uncensored 1080p HD hentai, gangbang, cartoon parodies, and 3D SFM animations with instant playback and zero buffering.')">
    <meta name="keywords" content="@yield('meta_keywords', 'uncensoredhentaihd, uncensored hentai, watch uncensored hentai, free uncensored hentai, uncensored hentai online, 1080p uncensored hentai, watch hentai, free hentai, hentai online, hentai streaming, best hentai sites, watch hentai online free, 3d hentai, gangbang hentai, cartoon hentai, full hentai episodes, english sub hentai, hanime tv, hentai haven, rule34 video, 1080p hentai, 4k hentai, sfm hentai, milf hentai, isekai hentai, harem hentai, time stop hentai, hypnosis hentai, pov hentai, ecchi uncensored, hentai tube, hd anime, hentai videos')">
    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    <link rel="alternate" type="application/rss+xml" title="UncensoredHentaiHD Video Feed" href="{{ route('feed') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#09090b">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">

    <!-- Open Graph / Social Sharing -->
    <meta property="og:site_name" content="UncensoredHentaiHD">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('canonical_url', url()->current())">
    <meta property="og:title" content="@yield('title', 'UncensoredHentaiHD — Free HD Anime & Hentai Streaming Hub')">
    <meta property="og:description" content="@yield('meta_description', 'Discover UncensoredHentaiHD: stream uncensored 1080p HD hentai, gangbang, cartoon parodies, and 3D SFM animations with instant playback and zero buffering.')">
    <meta property="og:image" content="@yield('og_image', asset('images/og-cover.jpg'))">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="@yield('canonical_url', url()->current())">
    <meta name="twitter:title" content="@yield('title', 'UncensoredHentaiHD — Free HD Anime & Hentai Streaming Hub')">
    <meta name="twitter:description" content="@yield('meta_description', 'Discover UncensoredHentaiHD: stream uncensored 1080p HD hentai, gangbang, cartoon parodies, and 3D SFM animations with instant playback and zero buffering.')">
    <meta name="twitter:image" content="@yield('og_image', asset('images/og-cover.jpg'))">

    <!-- Structured Data (JSON-LD) for Google Search -->
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "WebSite",
        "name": "UncensoredHentaiHD",
        "alternateName": ["Uncensored Hentai HD", "UncensoredHentaiHD", "Watch Uncensored Hentai Online", "UncensoredHentaiHD Streaming"],
        "url": "{{ url('/') }}",
        "sameAs": [
            "https://www.trustpilot.com/review/uncensoredhentaihd.com"
        ],
        "description": "Stream uncensored 1080p HD hentai, cartoon parodies, and 3D anime videos online on UncensoredHentaiHD.",
        "potentialAction": {
            "@type": "SearchAction",
            "target": "{{ url('/') }}?q={search_term_string}",
            "query-input": "required name=search_term_string"
        }
    }
    </script>
    @stack('schema')

    <!-- Preconnect & Resource Hints for Faster Paint -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.tailwindcss.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://cdn.plyr.io" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        display: ['Plus Jakarta Sans', 'Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fff1f2',
                            100: '#ffe4e6',
                            400: '#fb7185',
                            500: '#f43f5e',
                            600: '#e11d48',
                            700: '#be123c',
                        },
                        amberbrand: {
                            400: '#fbbf24',
                            500: '#f59e0b',
                        },
                        darkbg: '#09090b',
                        cardbg: '#121217',
                    }
                }
            }
        }
    </script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Plyr Player CSS -->
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />

    <style>
        html {
            scroll-behavior: smooth;
        }
        body {
            background-color: #050507;
            background-image:
                radial-gradient(ellipse 70% 40% at 50% -10%, rgba(255, 51, 102, 0.09), transparent),
                radial-gradient(ellipse 50% 30% at 85% 5%, rgba(56, 189, 248, 0.05), transparent);
            color: #f4f4f5;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        h1, h2, h3, .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
        }
        .glass-header {
            background: rgba(5, 5, 7, 0.82);
            backdrop-filter: blur(24px) saturate(180%);
            -webkit-backdrop-filter: blur(24px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .cinema-card {
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
            content-visibility: auto;
            contain-intrinsic-size: 0 270px;
        }
        .cinema-thumb {
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease, border-color 0.3s ease;
        }
        .cinema-card:hover .cinema-thumb {
            transform: translateY(-3px);
            box-shadow: 0 18px 36px -12px rgba(255, 51, 102, 0.28), 0 8px 16px -8px rgba(0, 0, 0, 0.7);
            border-color: rgba(255, 51, 102, 0.5);
        }
        .cv-auto {
            content-visibility: auto;
            contain-intrinsic-size: 0 420px;
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        .thumb-shimmer {
            background: linear-gradient(90deg, #0e0f14 25%, #171923 50%, #0e0f14 75%);
            background-size: 200% 100%;
            animation: shimmer 1.6s infinite linear;
        }
        .no-scrollbar::-webkit-scrollbar { height: 4px; width: 4px; }
        .no-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .no-scrollbar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.12); border-radius: 9999px; }
        .no-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(255, 51, 102, 0.5); }
        .play-pulse {
            animation: pulse-glow 2s infinite;
        }
        @keyframes pulse-glow {
            0% { box-shadow: 0 0 0 0 rgba(255, 51, 102, 0.7); }
            70% { box-shadow: 0 0 0 20px rgba(255, 51, 102, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 51, 102, 0); }
        }
        /* Mobile-Responsive Ad Enforcements */
        .ad-content, .ad-slot, .ad-placeholder {
            max-width: 100% !important;
        }
        .ad-content ins,
        .ad-content iframe,
        .ad-slot ins,
        .ad-slot iframe {
            max-width: 100% !important;
            margin-left: auto !important;
            margin-right: auto !important;
            display: block !important;
        }
        /* Plyr Video Player Alignment & Controls */
        :root {
            --plyr-color-main: #ff3366;
        }
        #player-container-wrapper .plyr {
            position: absolute !important;
            inset: 0 !important;
            width: 100% !important;
            height: 100% !important;
            z-index: 10 !important;
            background: #000 !important;
        }
        #player-container-wrapper .plyr__video-wrapper,
        #player-container-wrapper .plyr video {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain !important;
        }
        #player-container-wrapper .plyr__controls {
            z-index: 25 !important;
        }
    </style>
    @stack('styles')

    <!-- JuicyAds Site Verification -->
    <meta name="juicyads-site-verification" content="355b2789abaa22373eed139fdd811bd0">

    <!-- Responsive Ad Banner System (hdhentaizone-style) -->
    <style>
        .hz-ad-wrapper {
            max-width: 100% !important;
            width: 100% !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
        }
        .hz-ad-desktop { display: flex !important; justify-content: center !important; width: 100%; }
        .hz-ad-mobile { display: none !important; justify-content: center !important; width: 100%; }

        @media (max-width: 900px) {
            .hz-ad-desktop { display: none !important; }
            .hz-ad-mobile { display: flex !important; justify-content: center !important; }
        }
    </style>

    <!-- Custom Ad Network Head Scripts (Verification / Header Tag) -->
    @if(config('ads.enabled', true) && config('ads.head_script'))
        {!! config('ads.head_script') !!}
    @endif
</head>
<body class="min-h-screen flex flex-col bg-[#050507] text-zinc-100 antialiased selection:bg-rose-500/30 selection:text-rose-200">

    <!-- Navigation Header -->
    <header class="glass-header sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                <div class="w-9 h-9 flex items-center justify-center group-hover:scale-105 transition-transform drop-shadow-[0_4px_12px_rgba(255,51,102,0.35)]">
                    <svg class="w-9 h-9" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="hdrUhBg" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#14151c"/>
                                <stop offset="100%" stop-color="#050507"/>
                            </linearGradient>
                            <linearGradient id="hdrUhAccent" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#ff3366"/>
                                <stop offset="100%" stop-color="#f59e0b"/>
                            </linearGradient>
                        </defs>
                        <path d="M18 4H46L60 18V46L46 60H18L4 46V18L18 4Z" fill="url(#hdrUhBg)" stroke="url(#hdrUhAccent)" stroke-width="3.2"/>
                        <path d="M19 19V34C19 41.18 24.82 47 32 47C39.18 47 45 41.18 45 34V19" stroke="url(#hdrUhAccent)" stroke-width="5.5" stroke-linecap="round"/>
                        <path d="M27.5 21.5L40 29.5L27.5 37.5V21.5Z" fill="#ffffff"/>
                        <circle cx="45" cy="14" r="2.5" fill="#fbbf24"/>
                    </svg>
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-display text-lg sm:text-xl font-extrabold tracking-tight text-white">Uncensored<span class="bg-gradient-to-r from-[#ff3366] to-amber-400 bg-clip-text text-transparent">HentaiHD</span></span>
                    <span class="hidden sm:inline-flex px-1.5 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-wider bg-white/[0.06] text-zinc-300 border border-white/10">1080P</span>
                </div>
            </a>

            <!-- Centered Pill Search Bar (Desktop) -->
            <form action="{{ route('home') }}" method="GET" class="hidden md:flex items-center flex-1 max-w-lg mx-4">
                <div class="relative w-full flex items-center rounded-full bg-white/[0.05] hover:bg-white/[0.07] border border-white/[0.08] focus-within:border-[#ff3366]/70 focus-within:bg-[#0c0d12] focus-within:ring-2 focus-within:ring-[#ff3366]/20 transition-all px-4 py-1.5">
                    <i class="fa-solid fa-magnifying-glass text-zinc-500 text-xs mr-2.5"></i>
                    <input
                        id="navbar-search-input"
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Search for videos..."
                        class="w-full bg-transparent border-0 text-xs text-zinc-100 placeholder-zinc-500 focus:ring-0 focus:outline-none"
                    >
                    @if(request('q'))
                        <a href="{{ route('home') }}" class="text-zinc-500 hover:text-white ml-1.5 text-xs" title="Clear search">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @else
                        <kbd class="hidden lg:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono text-zinc-500 bg-white/[0.05] border border-white/[0.08]">/</kbd>
                    @endif
                </div>
            </form>

            <!-- Quick Nav Actions -->
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('home') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold text-zinc-300 hover:text-white hover:bg-white/[0.06] border border-transparent hover:border-white/[0.08] transition hidden sm:flex items-center gap-1.5">
                    <i class="fa-solid fa-compass text-xs text-[#ff3366]"></i>
                    <span>Explore</span>
                </a>

                <a href="{{ route('videos.random') }}" class="px-4 py-1.5 rounded-full text-xs font-bold bg-gradient-to-r from-[#ff3366] to-amber-500 hover:opacity-90 text-white transition flex items-center gap-1.5 shadow-md shadow-rose-600/25">
                    <i class="fa-solid fa-shuffle text-[11px]"></i>
                    <span>Random</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Header Leaderboard Banner Ad (728x90 Desktop / 300x250 Mobile) -->
    @if(config('ads.enabled', true))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-3">
        @include('partials.ads.slot', ['slot' => 'header'])
    </div>
    @endif

    <!-- Alerts / Flash Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-4">
        @if (session('success'))
            <div class="flex items-center gap-3 p-4 mb-4 rounded-xl bg-emerald-950/60 border border-emerald-500/30 text-emerald-300">
                <i class="fa-solid fa-circle-check text-emerald-400 text-lg"></i>
                <div class="flex-1 text-sm">{{ session('success') }}</div>
                <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 p-4 mb-4 rounded-xl bg-rose-950/60 border border-rose-500/30 text-rose-300">
                <i class="fa-solid fa-triangle-exclamation text-rose-400 text-lg"></i>
                <div class="flex-1 text-sm">{{ session('error') }}</div>
                <button onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-200">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="p-4 mb-4 rounded-xl bg-rose-950/60 border border-rose-500/30 text-rose-300 text-sm">
                <div class="font-medium mb-1"><i class="fa-solid fa-circle-exclamation mr-1.5"></i> Notification:</div>
                <ul class="list-disc list-inside text-rose-300/90 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="border-t border-white/[0.07] bg-[#060608] py-12 mt-16 text-center text-xs text-zinc-500">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-center justify-center gap-2.5 mb-3">
                <svg class="w-7 h-7" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="ftrUhAccent" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#ff3366"/>
                            <stop offset="100%" stop-color="#f59e0b"/>
                        </linearGradient>
                    </defs>
                    <path d="M18 4H46L60 18V46L46 60H18L4 46V18L18 4Z" fill="#0d0e13" stroke="url(#ftrUhAccent)" stroke-width="3.2"/>
                    <path d="M19 19V34C19 41.18 24.82 47 32 47C39.18 47 45 41.18 45 34V19" stroke="url(#ftrUhAccent)" stroke-width="5.5" stroke-linecap="round"/>
                    <path d="M27.5 21.5L40 29.5L27.5 37.5V21.5Z" fill="#ffffff"/>
                </svg>
                <span class="font-display font-extrabold text-base text-white tracking-tight">Uncensored<span class="bg-gradient-to-r from-[#ff3366] to-amber-400 bg-clip-text text-transparent">HentaiHD</span></span>
            </div>
            <p class="text-zinc-300 font-medium">UncensoredHentaiHD &copy; {{ date('Y') }} &bull; Free HD Anime &amp; Hentai Streaming Hub</p>
            <p class="mt-1.5 text-zinc-500 max-w-xl mx-auto leading-relaxed">
                Stream curated full-length episodes in crisp 1080p HD with ultra-fast direct playback, instant seeking, and zero buffering.
            </p>
            <div class="mt-5 flex items-center justify-center gap-3">
                <a
                    href="https://www.trustpilot.com/evaluate/uncensoredhentaihd.com"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-zinc-900/90 hover:bg-zinc-800 border border-white/10 hover:border-emerald-500/50 text-zinc-200 text-xs font-semibold transition shadow-sm"
                >
                    <i class="fa-solid fa-star text-emerald-400"></i>
                    <span>Review us on <strong class="text-white">Trustpilot</strong></span>
                </a>
            </div>
        </div>
    </footer>

    <!-- Desktop Side Skyscraper Banner Ads (Left & Right Gutters - 160x600) -->
    @if(config('ads.enabled', true))
        @if(config('ads.slots.side_left.enabled', true))
        <aside id="side-banner-left" class="fixed top-24 z-30 hidden min-[1536px]:flex flex-col items-center gap-4 w-auto max-w-[180px] transition-all duration-300" style="left: max(12px, calc(50% - 640px - 190px));">
            <div class="w-full relative">
                <button type="button" onclick="document.getElementById('side-banner-left').remove()" class="absolute -top-2 -right-2 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-full w-5 h-5 flex items-center justify-center text-[10px] shadow border border-slate-700 transition z-10" title="Dismiss banner">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                @include('partials.ads.slot', ['slot' => 'side_left'])
            </div>
            @if(config('ads.slots.side_left_bottom.enabled', false))
            <div class="w-full relative">
                @include('partials.ads.slot', ['slot' => 'side_left_bottom'])
            </div>
            @endif
        </aside>
        @endif

        @if(config('ads.slots.side_right.enabled', true))
        <aside id="side-banner-right" class="fixed top-24 z-30 hidden min-[1536px]:flex flex-col items-center gap-4 w-auto max-w-[180px] transition-all duration-300" style="right: max(12px, calc(50% - 640px - 190px));">
            <div class="w-full relative">
                <button type="button" onclick="document.getElementById('side-banner-right').remove()" class="absolute -top-2 -left-2 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-full w-5 h-5 flex items-center justify-center text-[10px] shadow border border-slate-700 transition z-10" title="Dismiss banner">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                @include('partials.ads.slot', ['slot' => 'side_right'])
            </div>
            @if(config('ads.slots.side_right_bottom.enabled', false))
            <div class="w-full relative">
                @include('partials.ads.slot', ['slot' => 'side_right_bottom'])
            </div>
            @endif
        </aside>
        @endif
    @endif

    <!-- Sticky Bottom Banner Ad -->
    @include('partials.ads.sticky-footer')

    <!-- Floating Bottom-Right Video Slider Ad -->
    @include('partials.ads.video-slider')

    <!-- Scripts -->
    <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
    <script>
        // Anti-Scraping / Right-Click Media Protection
        document.addEventListener('contextmenu', function(e) {
            if (e.target.closest('video') || e.target.closest('#player-container-wrapper') || e.target.closest('.plyr')) {
                e.preventDefault();
                return false;
            }
        });
        document.addEventListener('dragstart', function(e) {
            if (e.target.tagName === 'VIDEO' || e.target.closest('video')) {
                e.preventDefault();
                return false;
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
                const target = document.getElementById('hero-search-input') || document.getElementById('navbar-search-input');
                if (target) {
                    e.preventDefault();
                    target.focus();
                }
            }
        });
    </script>

    <!-- OnClick Popunder Monetization Engine -->
    @if(config('ads.enabled', true) && config('ads.onclick.enabled', true))
    <script>
        (function() {
            const adUrl = "{{ config('ads.onclick.url', '') }}";
            const freqMinutes = {{ (int) config('ads.onclick.frequency_minutes', 3) }};

            function isAdNetworkScriptOrPanel(url) {
                if (!url) return true;
                const lower = url.toLowerCase();
                return lower.includes('exoclick.com') || lower.includes('splash.php') || lower.includes('click.php?idzone=') || lower.endsWith('.js');
            }

            window.triggerOnClickAd = function(source) {
                // Never open ExoClick script/panel URLs in new tabs (ExoClick's official popunder tag handles popunders natively)
                if (isAdNetworkScriptOrPanel(adUrl)) return;

                const now = Date.now();

                // Video play click: only trigger popunder if explicitly enabled in config
                if (source === 'video_play') {
                    return;
                }

                // General page click throttle (respects frequency or 30s min debounce)
                const lastTime = sessionStorage.getItem('uncensoredhentaihd_last_ad_pop') || localStorage.getItem('uncensoredhentaihd_last_ad_pop');
                const minInterval = Math.max(30000, freqMinutes * 60 * 1000);
                if (lastTime && (now - parseInt(lastTime, 10)) < minInterval) {
                    return;
                }

                try {
                    const win = window.open(adUrl, '_blank');
                    if (win) {
                        sessionStorage.setItem('uncensoredhentaihd_last_ad_pop', now.toString());
                        localStorage.setItem('uncensoredhentaihd_last_ad_pop', now.toString());
                        window.focus();
                    }
                } catch (e) {
                    // Suppressed by browser pop blocker
                }
            };

            // Trigger Popunder on click anywhere on document (excluding video player & dismiss buttons)
            document.addEventListener('click', function(e) {
                if (e.target.closest('#player-container-wrapper') ||
                    e.target.closest('.plyr') ||
                    e.target.closest('video') ||
                    e.target.closest('#embed-player')) {
                    return;
                }

                // Ignore clicks on ad close/dismiss buttons
                if (e.target.closest('button[title*="Dismiss"]') || 
                    e.target.closest('button[title*="Close"]') || 
                    e.target.closest('button[onclick*="dismiss"]') || 
                    e.target.closest('button[onclick*="remove"]') ||
                    e.target.closest('#sticky-footer-ad button') ||
                    e.target.closest('#video-slider-ad-container button')) {
                    return;
                }

                // If user clicked inside an existing ad slot/link, let that ad handle it
                if (e.target.closest('.ad-slot') || e.target.closest('.ad-placeholder') || e.target.closest('#video-slider-content')) {
                    return;
                }

                window.triggerOnClickAd('page_click');
            }, { capture: true });
        })();
    </script>
    @endif

    @stack('scripts')

    <!-- Popunder / On-Click Ad Script -->
    @if(config('ads.enabled', true) && config('ads.popunder.enabled', true) && config('ads.popunder.code'))
        {!! config('ads.popunder.code') !!}
    @endif
</body>
</html>
