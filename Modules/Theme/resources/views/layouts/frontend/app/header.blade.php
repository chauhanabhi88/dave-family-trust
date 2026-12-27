@php
    use Modules\Theme\Support\SiteLayoutData;
    $initials = collect(preg_split('/\s+/', trim($site['name'])))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $wideLogo = $site['logo'] && SiteLayoutData::logoIsWide();
@endphp
<header class="relative z-50 w-full" x-data="mobileNav" @keydown.escape.window="open && close()">
    {{-- Top bar --}}
    <div class="bg-primary text-on-dark">
        <div class="container-site flex flex-wrap items-center justify-between gap-x-6 gap-y-1.5 py-2 text-sm">
            <div class="flex flex-wrap gap-x-6 gap-y-1.5">
                @if ($site['email'])
                    <a href="mailto:{{ $site['email'] }}" class="flex items-center gap-2 hover:text-white">
                        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 7l9 6 9-6"></path></svg>
                        {{ $site['email'] }}
                    </a>
                @endif
                @foreach ($site['phones'] as $phone)
                    <a href="tel:{{ $phone['tel'] }}" class="flex items-center gap-2 hover:text-white">
                        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"></path></svg>
                        {{ $phone['label'] }}
                    </a>
                @endforeach
            </div>
            <div class="flex items-center gap-5 font-semibold text-white">
                @if ($site['member'])
                    @if ($site['member']['name'] !== '')
                        <span class="hidden font-medium text-on-dark sm:inline">Hello, {{ $site['member']['name'] }}</span>
                    @endif
                    <a href="{{ $site['account_url'] }}" class="hover:underline">My Account</a>
                    <form method="POST" action="{{ $site['logout_url'] }}" class="inline">
                        @csrf
                        <button type="submit" class="font-semibold hover:underline">Log Out</button>
                    </form>
                @else
                    <a href="{{ $site['account_url'] }}" class="hover:underline">My Account</a>
                    <a href="{{ $site['login_url'] }}" class="hover:underline">Log In</a>
                @endif
            </div>
        </div>
    </div>

    {{-- Brand row and menu --}}
    <div class="border-b border-border bg-surface">
        <div class="container-site flex items-center justify-between gap-6 py-3.5">
            <a href="{{ SiteLayoutData::route('homepage', url('/')) }}" class="flex min-w-0 items-center gap-3 rounded-lg">
                @if ($wideLogo)
                    <img src="{{ $site['logo'] }}" alt="{{ $site['name'] }}" data-logo="wide" class="h-12 w-auto max-w-full object-contain object-left sm:h-14 lg:h-12 xl:h-16">
                @else
                    @if ($site['logo'])
                        <img src="{{ $site['logo'] }}" alt="" width="56" height="56" class="size-12 shrink-0 object-contain sm:size-14">
                    @else
                        <span aria-hidden="true" class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-primary text-sm font-bold text-white sm:size-14">{{ $initials }}</span>
                    @endif
                    <span class="flex min-w-0 flex-col">
                        <span class="text-lg font-extrabold leading-tight tracking-tight text-primary sm:text-[22px]">{{ $site['name'] }}</span>
                        @if ($site['tagline'])
                            <span class="text-sm font-bold leading-tight text-accent-ink sm:text-base">{{ $site['tagline'] }}</span>
                        @endif
                    </span>
                @endif
            </a>

            @include('theme::layouts.frontend.app.nav-desktop', ['site' => $site])

            <button type="button" x-ref="opener" @click="toggle()" :aria-expanded="open.toString()" aria-controls="mobile-nav"
                    class="inline-flex size-12 items-center justify-center rounded-lg border border-border-strong text-primary lg:hidden">
                <span class="sr-only">Open menu</span>
                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
            </button>
        </div>
    </div>

    @include('theme::layouts.frontend.app.nav-mobile', ['site' => $site])
</header>
