<!-- CATEGORIES FILTER RAIL -->
<div class="mb-7">
    <div class="flex items-center gap-2 overflow-x-auto pb-2 no-scrollbar">
        <!-- All Category Pill -->
        <a
            href="{{ route('home', request('q') ? ['q' => request('q')] : []) }}"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap transition-all duration-200 border {{ empty($currentCategory) ? 'bg-white text-black border-white shadow-md' : 'bg-white/[0.04] text-zinc-300 hover:text-white hover:bg-white/[0.08] border-white/[0.07]' }}"
        >
            <span>All</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ empty($currentCategory) ? 'bg-black/15 text-black' : 'bg-white/[0.07] text-zinc-400' }}">
                {{ $totalCount }}
            </span>
        </a>

        @foreach($categories as $slug => $cat)
            @php
                $isActive = ($currentCategory === $slug);
                $count = $categoryCounts[$slug] ?? 0;
            @endphp
            <a
                href="{{ request('q') ? route('home', ['category' => $slug, 'q' => request('q')]) : route('videos.category', $slug) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold whitespace-nowrap transition-all duration-200 border {{ $isActive ? 'bg-gradient-to-r from-[#ff3366] to-amber-500 text-white border-transparent shadow-md shadow-rose-600/25' : 'bg-white/[0.04] text-zinc-300 hover:text-white hover:bg-white/[0.08] border-white/[0.07]' }}"
            >
                <i class="{{ $cat['icon'] }} text-[11px] {{ $isActive ? 'text-white' : 'text-[#ff3366]' }}"></i>
                <span>{{ $cat['name'] }}</span>
                @if($count > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $isActive ? 'bg-black/20 text-white' : 'bg-white/[0.07] text-zinc-400' }}">
                        {{ $count }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>
</div>
