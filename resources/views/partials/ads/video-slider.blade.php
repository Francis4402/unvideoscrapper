@if(config('ads.enabled', true) && config('ads.video_slider.enabled', true) && !empty(config('ads.video_slider.code')))
    <!-- Floating Video / Slider Ad (Strictly Bottom-Right Corner) -->
    <style>
        #video-slider-ad-container {
            position: fixed !important;
            bottom: 16px !important;
            right: 16px !important;
            left: auto !important;
            top: auto !important;
            z-index: 60 !important;
        }
    </style>

    <div id="video-slider-ad-container" class="fixed bottom-4 right-4 z-[60] max-w-[340px]">
        {!! config('ads.video_slider.code') !!}
    </div>
@endif
