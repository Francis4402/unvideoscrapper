<!-- Main Content Leaderboard Banner -->
@include('partials.ads.slot', ['slot' => 'header', 'class' => 'mb-8'])

<!-- Header & Stats Bar -->
<div class="flex items-center justify-between pb-4 mb-6 border-b border-white/[0.06]">
    <div class="flex items-center gap-3">
        <h2 class="font-display text-lg sm:text-xl font-bold text-white flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#ff3366]"></span>
            <span>
                @if($currentCategory && isset($categories[$currentCategory]))
                    {{ $categories[$currentCategory]['name'] }} Videos
                @elseif(request('q'))
                    Search: "{{ request('q') }}"
                @else
                    Trending Now
                @endif
            </span>
        </h2>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/[0.05] text-zinc-300 border border-white/[0.08]">
            {{ $videos->total() }}
        </span>
    </div>

    @if($currentCategory || request('q'))
        <a href="{{ route('home') }}" class="text-xs font-medium text-zinc-400 hover:text-white flex items-center gap-1.5 transition">
            <i class="fa-solid fa-rotate-left text-[10px]"></i> Clear
        </a>
    @endif
</div>

<!-- Video Cards Grid -->
@if($videos->count() > 0)
    @php
        $firstBatch = $videos->take(8);
        $secondBatch = $videos->slice(8);
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 items-start">
        @foreach($firstBatch as $video)
            @include('videos.partials.video-card', ['video' => $video])
        @endforeach
    </div>

    {{-- Separated Full-Width Banner Ad Break (Completely outside card grid) --}}
    @include('partials.ads.grid-feed')

    @if($secondBatch->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 items-start">
            @foreach($secondBatch as $video)
                @include('videos.partials.video-card', ['video' => $video])
            @endforeach
        </div>

        {{-- Second In-Feed ExoClick Native 4x1 Widget Break --}}
        @include('partials.ads.slot', ['slot' => 'grid_feed_2', 'class' => 'mt-8'])
    @endif

    <!-- Pagination -->
    <div class="mt-10">
        {{ $videos->links() }}
    </div>

    <!-- Bottom Homepage Leaderboard Banner Ad -->
    @include('partials.ads.slot', ['slot' => 'home_bottom', 'class' => 'mt-10 mb-4'])

@else
    <!-- Empty State -->
    <div class="rounded-3xl border border-dashed border-white/10 bg-[#121217]/70 p-12 text-center max-w-lg mx-auto">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-rose-600/15 text-rose-400 flex items-center justify-center text-2xl border border-rose-500/25">
            <i class="fa-solid fa-film"></i>
        </div>
        <h3 class="font-display text-lg font-bold text-white mb-2">No Videos Available</h3>
        <p class="text-zinc-400 text-sm">
            Add a link to <code class="px-2 py-0.5 rounded bg-zinc-800 text-rose-300 font-mono text-xs">SCRAPE_TARGET_URL=...</code> in your <code class="text-white font-mono">.env</code> file. Videos will sync automatically when you refresh.
        </p>
    </div>
@endif
