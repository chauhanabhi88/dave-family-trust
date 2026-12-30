@php
    $initials = collect(preg_split('/\s+/', trim($site['name'])))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $wideLogo = $site['logo'] && \Modules\Theme\Support\SiteLayoutData::logoIsWide();
    $hasGujarati = fn (string $text) => preg_match('/\p{Gujarati}/u', $text) === 1;
@endphp
<footer class="w-full bg-primary-ink text-on-dark-muted">
    <div class="container-site flex flex-wrap gap-x-14 gap-y-10 pb-12 pt-16">
        <div class="flex min-w-[260px] flex-[2_1_300px] flex-col gap-4">
            @if ($wideLogo)
                {{-- The lockup is drawn for a light background. --}}
                <span class="self-start rounded-lg bg-white p-3">
                    <img src="{{ $site['logo'] }}" alt="{{ $site['name'] }}" data-logo="wide" class="h-14 w-auto max-w-full object-contain">
                </span>
            @else
                <div class="flex items-center gap-3">
                    @if ($site['logo'])
                        <img src="{{ $site['logo'] }}" alt="" width="48" height="48" class="size-12 rounded-lg bg-white object-contain p-1">
                    @else
                        <span aria-hidden="true" class="flex size-12 items-center justify-center rounded-lg bg-white text-sm font-bold text-primary">{{ $initials }}</span>
                    @endif
                    <span class="text-[22px] font-extrabold tracking-tight text-white">{{ $site['name'] }}</span>
                </div>
            @endif
            @if ($site['follow_text'])
                <p class="max-w-xs text-[15px] leading-relaxed">{{ $site['follow_text'] }}</p>
            @endif
            @if ($site['social'])
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($site['social'] as $label => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="rounded-sm bg-panel px-4 py-2 text-sm font-semibold text-white hover:bg-panel-line">{{ $label }}<span class="sr-only"> (opens in a new tab)</span></a>
                    @endforeach
                </div>
            @endif
        </div>

        <nav aria-labelledby="f-guide" class="min-w-[140px] flex-[1_1_160px]">
            <h2 id="f-guide" class="mb-4 text-[13px] font-bold uppercase tracking-[0.1em] text-footer-heading">Guide</h2>
            <ul class="flex flex-col gap-2.5 text-[15px]">
                @foreach ($site['guide'] as $link)
                    <li><a href="{{ $link['url'] }}" class="text-white hover:underline">{{ $link['label'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        @if ($site['knowledge'])
            <nav aria-labelledby="f-know" class="min-w-[140px] flex-[1_1_160px]">
                <h2 id="f-know" class="mb-4 text-[13px] font-bold uppercase tracking-[0.1em] text-footer-heading">Knowledge</h2>
                <ul class="flex flex-col gap-2.5 text-[15px]">
                    @foreach ($site['knowledge'] as $link)
                        <li><a href="{{ $link['url'] }}" class="text-white hover:underline">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($site['address'] || $site['office_email'])
            <div class="min-w-[200px] flex-[1_1_220px]">
                <h2 class="mb-4 text-[13px] font-bold uppercase tracking-[0.1em] text-footer-heading">Trust office</h2>
                @if ($site['address'])
                    <address class="text-[15px] not-italic leading-[1.7]" @if ($hasGujarati($site['address'])) lang="gu" @endif>{!! nl2br(e($site['address'])) !!}</address>
                @endif
                @if ($site['office_email'])
                    <a href="mailto:{{ $site['office_email'] }}" class="mt-2.5 inline-block text-[15px] text-white underline">{{ $site['office_email'] }}</a>
                @endif
            </div>
        @endif
    </div>

    <div class="border-t border-panel-line">
        <div class="container-site flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-5 text-sm">
            <p>{{ $site['copyright'] }}</p>
            @if ($site['developer_credit'])
                <p>
                    @if ($site['developer_url'])
                        <a href="{{ $site['developer_url'] }}" target="_blank" rel="noopener" class="underline">{{ $site['developer_credit'] }}</a>
                    @else
                        {{ $site['developer_credit'] }}
                    @endif
                </p>
            @endif
            @if ($site['policy_links'])
                <ul class="flex flex-wrap gap-x-5 gap-y-1">
                    @foreach ($site['policy_links'] as $link)
                        <li><a href="{{ $link['url'] }}" class="hover:underline">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            @endif
            <div class="flex flex-wrap items-center gap-3">
                <div x-data="pwaInstall" x-show="canInstall" x-cloak>
                    <button type="button" @click="install()" class="rounded-full bg-panel px-3 py-1.5 font-semibold text-white hover:bg-panel-line">Install app</button>
                </div>
                @if (! is_null($site['visitors']))
                    <p class="flex items-center gap-2 rounded-full bg-panel px-3 py-1.5 text-white" x-data="visitorsOnline({ url: @js($site['visitors_url']), count: {{ (int) $site['visitors'] }} })" role="status">
                        <span aria-hidden="true" class="size-2 rounded-full bg-online"></span>
                        <span><span x-text="count">{{ (int) $site['visitors'] }}</span> <span x-text="count === 1 ? 'visitor' : 'visitors'">{{ (int) $site['visitors'] === 1 ? 'visitor' : 'visitors' }}</span> online</span>
                    </p>
                @endif
            </div>
        </div>
    </div>
</footer>
