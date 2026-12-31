<?php

$juicyBanner728x90 = '<ins id="1136575" data-width="728" data-height="90"></ins><script type="text/javascript" data-cfasync="false" async>(adsbyjuicy = window.adsbyjuicy || []).push({\'adzone\':1136575});</script>';
$juicyMobile300x100 = '<ins id="1136581" data-width="300" data-height="100"></ins><script type="text/javascript" data-cfasync="false" async>(adsbyjuicy = window.adsbyjuicy || []).push({\'adzone\':1136581});</script>';
$juicyMobile300x50 = '<ins id="1136582" data-width="300" data-height="50"></ins><script type="text/javascript" data-cfasync="false" async>(adsbyjuicy = window.adsbyjuicy || []).push({\'adzone\':1136582});</script>';
$juicyNative = '<ins id="1136584" data-width="632" data-height="190"></ins><script type="text/javascript" data-cfasync="false" async>(adsbyjuicy = window.adsbyjuicy || []).push({\'adzone\':1136584});</script>';

$juicyResponsive728or300x100 = '<div class="hz-ad-wrapper"><div class="hz-ad-desktop">' . $juicyBanner728x90 . '</div><div class="hz-ad-mobile">' . $juicyMobile300x100 . '</div></div>';
$juicyResponsive728or300x50 = '<div class="hz-ad-wrapper"><div class="hz-ad-desktop">' . $juicyBanner728x90 . '</div><div class="hz-ad-mobile">' . $juicyMobile300x50 . '</div></div>';

return [

    /*
    |--------------------------------------------------------------------------
    | Ads Master Switch
    |--------------------------------------------------------------------------
    */
    'enabled' => env('ADS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Visual Placeholders / Working Creative Banners
    |--------------------------------------------------------------------------
    */
    'show_placeholders' => env('ADS_SHOW_PLACEHOLDERS', true),

    /*
    |--------------------------------------------------------------------------
    | In-Stream Video Ads (VAST Pre-Roll)
    |--------------------------------------------------------------------------
    */
    'instream' => [
        'enabled'              => env('ADS_INSTREAM_ENABLED', true),
        'vast_url'             => env('ADS_INSTREAM_VAST_URL', ''),
        'fallback_video_url'   => env('ADS_INSTREAM_FALLBACK_VIDEO_URL', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4'),
        'fallback_sponsor_url' => env('ADS_INSTREAM_FALLBACK_SPONSOR_URL', env('ADS_ONCLICK_URL', '')),
        'duration'             => (int) env('ADS_INSTREAM_DURATION', 5),
        'skip_offset'          => (int) env('ADS_INSTREAM_SKIP_OFFSET', 5),
        'autoplay'             => env('ADS_INSTREAM_AUTOPLAY', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | On-Click Engine
    |--------------------------------------------------------------------------
    */
    'onclick' => [
        'enabled'                => env('ADS_ONCLICK_ENABLED', true),
        'url'                    => env('ADS_ONCLICK_URL', ''),
        'frequency_minutes'      => (int) env('ADS_ONCLICK_FREQUENCY_MINUTES', 3),
        'trigger_on_play'        => env('ADS_ONCLICK_ON_PLAY', false),
        'trigger_on_first_click' => env('ADS_ONCLICK_ON_FIRST_CLICK', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Global Head Script (JuicyAds Verification & Loader)
    |--------------------------------------------------------------------------
    */
    'head_script' => env('ADS_HEAD_SCRIPT', '<meta name="juicyads-site-verification" content="bc5f291870b250b23687f74c0d147fcb"><script type="text/javascript" data-cfasync="false" async src="https://poweredby.jads.co/js/jads.js"></script>'),

    /*
    |--------------------------------------------------------------------------
    | Popunder Ads (JuicyAds PopUnders v3)
    |--------------------------------------------------------------------------
    */
    'popunder' => [
        'enabled' => env('ADS_POPUNDER_ENABLED', true),
        'code'    => env('ADS_POPUNDER_CODE', '<script type="text/javascript" src="https://js.juicyads.com/jp.php?c=4474z213y254u4r2p2f4x2c4a4&u=https%3A%2F%2Fwww.juicyads.rocks"></script>'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Floating Layer Float Ad (JuicyAds Zone 1136585 - Bottom-Right)
    |--------------------------------------------------------------------------
    */
    'video_slider' => [
        'enabled' => env('ADS_VIDEO_SLIDER_ENABLED', true),
        'zone_id' => env('ADS_VIDEO_SLIDER_ZONEID', '1136585'),
        'code'    => env('ADS_VIDEO_SLIDER_CODE', '<script type="text/javascript">juicy_adzone = \'1136585\';</script><script type="text/javascript" src="https://poweredby.jads.co/js/jfc.js" charset="utf-8"></script>'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ad Placement Slots (100% JuicyAds)
    |--------------------------------------------------------------------------
    */
    'slots' => [
        'header' => [
            'enabled' => env('ADS_HEADER_ENABLED', true),
            'size'    => '728x90 / 300x100 (JuicyAds)',
            'code'    => env('ADS_HEADER_CODE', $juicyResponsive728or300x100),
            'url'     => env('ADS_HEADER_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'side_left' => [
            'enabled' => env('ADS_SIDE_LEFT_ENABLED', true),
            'size'    => '160x600 (JuicyAds)',
            'code'    => env('ADS_SIDE_LEFT_CODE', '<ins id="1136578" data-width="160" data-height="600"></ins><script type="text/javascript" data-cfasync="false" async>(adsbyjuicy = window.adsbyjuicy || []).push({\'adzone\':1136578});</script>'),
            'url'     => env('ADS_SIDE_LEFT_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'side_left_bottom' => [
            'enabled' => env('ADS_SIDE_LEFT_BOTTOM_ENABLED', false),
            'size'    => '300x250',
            'code'    => env('ADS_SIDE_LEFT_BOTTOM_CODE', ''),
            'url'     => env('ADS_SIDE_LEFT_BOTTOM_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'side_right' => [
            'enabled' => env('ADS_SIDE_RIGHT_ENABLED', true),
            'size'    => '160x600 (JuicyAds)',
            'code'    => env('ADS_SIDE_RIGHT_CODE', '<ins id="1136579" data-width="160" data-height="600"></ins><script type="text/javascript" data-cfasync="false" async>(adsbyjuicy = window.adsbyjuicy || []).push({\'adzone\':1136579});</script>'),
            'url'     => env('ADS_SIDE_RIGHT_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'side_right_bottom' => [
            'enabled' => env('ADS_SIDE_RIGHT_BOTTOM_ENABLED', false),
            'size'    => '300x250',
            'code'    => env('ADS_SIDE_RIGHT_BOTTOM_CODE', ''),
            'url'     => env('ADS_SIDE_RIGHT_BOTTOM_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'watch_below_player' => [
            'enabled' => env('ADS_WATCH_BELOW_PLAYER_ENABLED', true),
            'size'    => '632x190 Native (JuicyAds)',
            'code'    => env('ADS_WATCH_BELOW_PLAYER_CODE', $juicyNative),
            'url'     => env('ADS_WATCH_BELOW_PLAYER_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'watch_sidebar' => [
            'enabled' => env('ADS_WATCH_SIDEBAR_ENABLED', true),
            'size'    => '300x250 (JuicyAds)',
            'code'    => env('ADS_WATCH_SIDEBAR_CODE', '<ins id="1136577" data-width="300" data-height="250"></ins><script type="text/javascript" data-cfasync="false" async>(adsbyjuicy = window.adsbyjuicy || []).push({\'adzone\':1136577});</script>'),
            'url'     => env('ADS_WATCH_SIDEBAR_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'watch_sidebar_2' => [
            'enabled' => env('ADS_WATCH_SIDEBAR_2_ENABLED', true),
            'size'    => '308x286 (JuicyAds)',
            'code'    => env('ADS_WATCH_SIDEBAR_2_CODE', '<ins id="1136587" data-width="308" data-height="286"></ins><script type="text/javascript" data-cfasync="false" async>(adsbyjuicy = window.adsbyjuicy || []).push({\'adzone\':1136587});</script>'),
            'url'     => env('ADS_WATCH_SIDEBAR_2_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'grid_feed' => [
            'enabled' => env('ADS_GRID_FEED_ENABLED', true),
            'size'    => '728x90 / 300x100 (JuicyAds)',
            'code'    => env('ADS_GRID_FEED_CODE', $juicyResponsive728or300x100),
            'url'     => env('ADS_GRID_FEED_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'grid_feed_2' => [
            'enabled' => env('ADS_GRID_FEED_2_ENABLED', true),
            'size'    => '632x190 Native (JuicyAds)',
            'code'    => env('ADS_GRID_FEED_2_CODE', $juicyNative),
            'url'     => env('ADS_GRID_FEED_2_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'footer_sticky' => [
            'enabled' => env('ADS_FOOTER_STICKY_ENABLED', true),
            'size'    => '728x90 / 300x50 (JuicyAds)',
            'code'    => env('ADS_FOOTER_STICKY_CODE', $juicyResponsive728or300x50),
            'url'     => env('ADS_FOOTER_STICKY_URL', env('ADS_ONCLICK_URL', '')),
        ],

        'home_bottom' => [
            'enabled' => env('ADS_HOME_BOTTOM_ENABLED', true),
            'size'    => '728x90 / 300x100 (JuicyAds)',
            'code'    => env('ADS_HOME_BOTTOM_CODE', $juicyResponsive728or300x100),
            'url'     => env('ADS_HOME_BOTTOM_URL', env('ADS_ONCLICK_URL', '')),
        ],
    ],

];
