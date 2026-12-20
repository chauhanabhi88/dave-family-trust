@php
    use Illuminate\Support\Facades\Storage;

    $slideData = ($slides ?? collect())->map(function ($slide) {
        $translation = $slide->translations->first();

        return [
            'image' => $slide->image ? Storage::disk('public')->url('banner/'.$slide->image) : null,
            'thumb' => $slide->image ? Storage::disk('public')->url('banner/thumbnails/'.$slide->image) : null,
            'title' => $translation?->title,
            'content' => $translation?->content ? \Illuminate\Support\Str::limit(strip_tags($translation->content), 160) : null,
            'url' => $slide->url,
        ];
    })->filter(fn ($slide) => $slide['image'])->values();
    $welcomeTitle = $welcome->title ?? null;
    $welcomeBody = $welcome->content ?? null;
    $hasDeities = ($deities['left']['label'] ?? '') !== '' || ($deities['right']['label'] ?? '') !== '';
@endphp
<section aria-labelledby="hero-heading" class="bg-surface">
    <div class="container-site grid items-center gap-10 py-12 lg:grid-cols-2 lg:py-16">
        <div>
            @if ($hasDeities)
                <ul role="list" class="mb-5 flex flex-wrap gap-3">
                    @foreach (['left', 'right'] as $side)
                        @if (($deities[$side]['label'] ?? '') !== '')
                            <li class="flex items-center gap-2 rounded-full bg-accent-soft py-1.5 pl-1.5 pr-4 text-sm font-semibold text-accent-ink">
                                @if ($deities[$side]['image'])
                                    <img src="{{ $deities[$side]['image'] }}" alt="" width="32" height="32" class="size-8 rounded-full object-cover">
                                @endif
                                {{ $deities[$side]['label'] }}
                            </li>
                        @endif
                    @endforeach
                </ul>
            @endif
            <h1 id="hero-heading" class="text-4xl leading-tight text-primary sm:text-5xl">{{ $welcomeTitle ?: ($site['name'] ?? config('app.name')) }}</h1>
            @if ($welcomeBody)
                <div class="prose-trust mt-5 text-lg text-text-muted" lang="gu">{!! $welcomeBody !!}</div>
            @endif

            @if (($homeTrustees ?? collect())->isNotEmpty())
                <ul role="list" class="mt-6 flex flex-wrap gap-6">
                    @foreach ($homeTrustees as $trustee)
                        <li class="flex items-center gap-3">
                            <x-theme::frontend.avatar :src="$trustee->thumb_url ?? null" :name="$trustee->name" :size="56" />
                            <span><span class="block font-bold text-text">{{ $trustee->name }}</span><span class="text-sm text-text-muted">{{ $trustee->designation }}</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-8 flex flex-wrap gap-3">
                @if (Route::has('member.directory'))
                    <a href="{{ route('member.directory') }}" class="rounded-md bg-primary px-6 py-3 font-bold text-white hover:bg-primary-ink">View members</a>
                @endif
                @if (Route::has('donation.index'))
                    <a href="{{ route('donation.index') }}" class="rounded-md bg-accent px-6 py-3 font-bold text-white hover:bg-accent-ink">Make a donation</a>
                @endif
            </div>
        </div>

        @if ($slideData->isNotEmpty())
            <div x-data="slider({ count: {{ $slideData->count() }} })" @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false"
                 role="group" aria-roledescription="carousel" aria-label="Photos" class="relative overflow-hidden rounded-xl bg-placeholder">
                <div class="relative aspect-[1920/900]">
                    @foreach ($slideData as $index => $slide)
                        <figure x-show="current === {{ $index }}" @if ($index > 0) x-cloak @endif role="group" aria-roledescription="slide" aria-label="Slide {{ $index + 1 }} of {{ $slideData->count() }}" class="absolute inset-0">
                            @if ($slide['url'])<a href="{{ $slide['url'] }}" class="block size-full">@endif
                            <img src="{{ $slide['image'] }}" @if ($slide['thumb']) srcset="{{ $slide['thumb'] }} 600w, {{ $slide['image'] }} 1920w" sizes="(min-width: 1024px) 600px, 100vw" @endif
                                 alt="{{ $slide['title'] }}" width="1920" height="900" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif class="size-full object-cover">
                            @if ($slide['url'])</a>@endif
                            @if ($slide['title'] || $slide['content'])
                                <figcaption class="absolute inset-x-3 bottom-3 rounded-lg bg-primary/90 p-4 text-white sm:inset-x-5 sm:bottom-5 sm:max-w-md">
                                    @if ($slide['title'])<span class="block text-lg font-bold">{{ $slide['title'] }}</span>@endif
                                    @if ($slide['content'])<span class="mt-1 block text-sm text-on-dark">{{ $slide['content'] }}</span>@endif
                                </figcaption>
                            @endif
                        </figure>
                    @endforeach
                </div>
                @if ($slideData->count() > 1)
                    <div class="absolute right-3 top-3 flex gap-2">
                        <button type="button" @click="prev()" class="inline-flex size-10 items-center justify-center rounded-full bg-white/90 text-primary hover:bg-white"><span class="sr-only">Previous slide</span>
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"></path></svg></button>
                        <button type="button" @click="next()" class="inline-flex size-10 items-center justify-center rounded-full bg-white/90 text-primary hover:bg-white"><span class="sr-only">Next slide</span>
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"></path></svg></button>
                    </div>
                    <div class="absolute left-1/2 top-3 flex -translate-x-1/2 gap-2" role="group" aria-label="Choose a slide">
                        @foreach ($slideData as $index => $slide)
                            <button type="button" @click="goTo({{ $index }})" :aria-current="current === {{ $index }} ? 'true' : 'false'" class="size-2.5 rounded-full bg-white/60 aria-[current=true]:bg-white"><span class="sr-only">Slide {{ $index + 1 }}</span></button>
                        @endforeach
                    </div>
                    <p class="sr-only" aria-live="polite" x-text="'Slide ' + (current + 1) + ' of {{ $slideData->count() }}'"></p>
                @endif
            </div>
        @endif
    </div>
</section>
