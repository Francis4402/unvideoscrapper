<!-- Edge-to-Edge Modern Streaming Card -->
<article class="group cinema-card flex flex-col">
    <!-- Floating Rounded Thumbnail -->
    <a href="{{ route('videos.watch', $video->slug ?: $video->id) }}" aria-label="{{ $video->display_title }}" class="cinema-thumb relative aspect-video w-full rounded-2xl overflow-hidden bg-[#0e0f14] border border-white/[0.08] thumb-shimmer block">
        @if($video->thumbnail_url)
            <img
                src="{{ $video->thumbnail_url }}"
                alt="{{ $video->display_title }}"
                loading="lazy"
                decoding="async"
                referrerpolicy="no-referrer"
                onload="this.parentElement.classList.remove('thumb-shimmer')"
                onerror="if(!this.dataset.proxied){this.dataset.proxied='1'; this.src='{{ route('image.proxy') }}?url=' + encodeURIComponent('{{ $video->thumbnail_url }}');} else {this.src='https://placehold.co/640x360/0e0f14/e4e4e7?text=Video';}"
                class="w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-500 ease-out"
            >
        @else
            <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-zinc-900 via-rose-950/20 to-zinc-950 text-zinc-600">
                <i class="fa-solid fa-play text-3xl text-rose-500/40"></i>
            </div>
        @endif

        <!-- Bottom Gradient Scrim -->
        <div class="absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-black/80 via-black/25 to-transparent pointer-events-none"></div>

        <!-- Top-Left HD Badge -->
        <div class="absolute top-2.5 left-2.5">
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tracking-wider uppercase bg-black/70 text-white backdrop-blur-md border border-white/15">
                HD
            </span>
        </div>

        <!-- Bottom-Right Duration Pill -->
        @if($video->duration)
            <div class="absolute bottom-2 right-2.5">
                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold tracking-wide bg-black/80 text-zinc-100 backdrop-blur-md border border-white/10">
                    {{ $video->duration }}
                </span>
            </div>
        @endif

        <!-- Minimalist Frosted Play Ring -->
        <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity duration-300">
            <div class="w-12 h-12 rounded-full bg-white/20 backdrop-blur-md border border-white/35 flex items-center justify-center shadow-2xl transform scale-90 group-hover:scale-100 transition-transform duration-300">
                <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-[#ff3366] to-amber-500 text-white flex items-center justify-center shadow-lg">
                    <i class="fa-solid fa-play text-xs ml-0.5"></i>
                </div>
            </div>
        </div>
    </a>

    <!-- Airy Metadata Below Thumbnail -->
    <div class="pt-3 px-0.5 flex-1 flex flex-col justify-between">
        <h3 class="font-display font-semibold text-zinc-100 text-[14px] leading-snug line-clamp-2 group-hover:text-[#ff3366] transition-colors">
            <a href="{{ route('videos.watch', $video->slug ?: $video->id) }}">
                {{ $video->display_title }}
            </a>
        </h3>

        <div class="mt-2 flex items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach(array_slice($video->categories, 0, 2) as $cardCat)
                    <a
                        href="{{ route('videos.category', $cardCat['slug']) }}"
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-white/[0.04] hover:bg-white/[0.1] text-zinc-400 hover:text-zinc-200 border border-white/[0.06] transition"
                    >
                        <i class="{{ $cardCat['icon'] }} text-[9px] text-[#ff3366]"></i>
                        <span>{{ $cardCat['name'] }}</span>
                    </a>
                @endforeach
            </div>

            <a href="{{ route('videos.watch', $video->slug ?: $video->id) }}" class="text-[11px] font-semibold text-zinc-500 group-hover:text-amber-400 transition-colors shrink-0 flex items-center gap-1">
                <span>Watch</span>
                <i class="fa-solid fa-arrow-right text-[9px] group-hover:translate-x-0.5 transition-transform"></i>
            </a>
        </div>
    </div>
</article>
