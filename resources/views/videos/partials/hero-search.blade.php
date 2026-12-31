<!-- Minimalist Modern Search Spotlight -->
<section class="relative mb-8 pt-2 pb-4">
    <div class="max-w-3xl mx-auto text-center">
        <h1 class="font-display text-2xl sm:text-4xl font-extrabold tracking-tight text-white mb-5">
            @if($currentCategory && isset($categories[$currentCategory]))
                {{ $categories[$currentCategory]['name'] }} Videos
            @elseif(request('q'))
                Results for <span class="bg-gradient-to-r from-[#ff3366] to-amber-400 bg-clip-text text-transparent">"{{ e(request('q')) }}"</span>
            @else
                Search for <span class="bg-gradient-to-r from-[#ff3366] to-amber-400 bg-clip-text text-transparent">videos</span>
            @endif
        </h1>

        <!-- Command-Style Search Bar -->
        <form action="{{ route('home') }}" method="GET" class="relative">
            @if($currentCategory)
                <input type="hidden" name="category" value="{{ $currentCategory }}">
            @endif
            <div class="flex items-center p-1.5 rounded-2xl bg-[#0e0f14] border border-white/10 shadow-2xl shadow-black/60 focus-within:border-[#ff3366]/70 focus-within:ring-2 focus-within:ring-[#ff3366]/20 transition-all">
                <i class="fa-solid fa-magnifying-glass text-zinc-500 ml-4 mr-3 text-sm"></i>
                <input
                    id="hero-search-input"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="{{ $currentCategory && isset($categories[$currentCategory]) ? 'Search in ' . $categories[$currentCategory]['name'] . '...' : 'Search for videos by title, tag, or genre...' }}"
                    class="w-full bg-transparent border-0 text-white placeholder-zinc-500 text-sm sm:text-base focus:ring-0 focus:outline-none py-2.5"
                >
                @if(request('q') || $currentCategory)
                    <a href="{{ route('home') }}" class="p-2 text-zinc-400 hover:text-white mr-1 text-xs" title="Clear filters">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#ff3366] to-amber-500 hover:opacity-95 text-white font-semibold text-xs sm:text-sm shadow-lg shadow-rose-600/25 transition whitespace-nowrap"
                >
                    Search
                </button>
            </div>
        </form>

        <!-- Clean Quick-Filter Chips -->
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs">
            @foreach(['Uncensored' => 'uncensored', '3D' => '3d', 'Cartoon' => 'cartoon', 'Gangbang' => 'gangbang'] as $label => $slug)
                @if(isset($categories[$slug]))
                    <a href="{{ route('videos.category', $slug) }}" class="px-3 py-1 rounded-full bg-white/[0.04] hover:bg-white/[0.09] text-zinc-300 hover:text-white border border-white/[0.07] hover:border-[#ff3366]/40 transition">
                        {{ $label }}
                    </a>
                @endif
            @endforeach
            <a href="{{ route('home', ['q' => 'english sub']) }}" class="px-3 py-1 rounded-full bg-white/[0.04] hover:bg-white/[0.09] text-zinc-300 hover:text-white border border-white/[0.07] hover:border-amber-400/40 transition">
                English Sub
            </a>
            <a href="{{ route('videos.random') }}" class="px-3 py-1 rounded-full bg-[#ff3366]/10 hover:bg-[#ff3366]/20 text-rose-300 hover:text-white border border-[#ff3366]/25 transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-shuffle text-[10px]"></i> Random
            </a>
        </div>
    </div>
</section>
