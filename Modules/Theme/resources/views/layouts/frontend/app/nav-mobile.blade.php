@php use Modules\Theme\Support\SiteLayoutData; @endphp
<div class="lg:hidden" x-cloak x-show="open" id="mobile-nav" role="dialog" aria-modal="true" aria-label="Main menu">
    <div class="fixed inset-0 z-40 bg-primary-ink/60" @click="close()" x-show="open" x-transition.opacity></div>
    <div class="fixed inset-y-0 right-0 z-50 flex w-[min(22rem,100%)] flex-col overflow-y-auto bg-surface shadow-dropdown"
         x-show="open" x-trap.noscroll="open" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="flex items-center justify-between border-b border-border px-4 py-3">
            <span class="text-lg font-extrabold text-primary">{{ $site['name'] }}</span>
            <button type="button" @click="close()" class="inline-flex size-12 items-center justify-center rounded-lg border border-border-strong text-primary">
                <span class="sr-only">Close menu</span>
                <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
        </div>

        <nav aria-label="Main (mobile)" class="flex flex-1 flex-col gap-1 p-4 text-base font-semibold">
            <a href="{{ $site['donation_url'] }}" class="mb-2 rounded-md bg-accent px-4 py-3.5 text-center font-bold text-white hover:bg-accent-ink">Donation</a>

            @foreach ($site['menu'] as $item)
                @continue(! empty($item['cta']))
                @php
                    $active = SiteLayoutData::isActive($item['routes'] ?? []);
                    $children = $item['children'] ?? [];
                @endphp
                @if ($children)
                    <div x-data="{ expanded: {{ $active ? 'true' : 'false' }} }">
                        <button type="button" @click="expanded = !expanded" :aria-expanded="expanded.toString()"
                                class="flex w-full items-center justify-between rounded-md px-4 py-3 text-left {{ $active ? 'bg-primary-soft text-primary' : 'text-text-strong' }}">
                            {{ $item['label'] }}
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" :class="expanded && 'rotate-180'" class="transition-transform"><path d="M6 9l6 6 6-6"></path></svg>
                        </button>
                        <div x-show="expanded" x-collapse x-cloak class="ml-2 flex flex-col border-l-2 border-border pl-2">
                            {{-- A heading followed by nested links is a second-level accordion. --}}
                            @php
                                $entries = [];
                                foreach ($children as $child) {
                                    $last = count($entries) - 1;
                                    if (! empty($child['nested']) && $last >= 0 && isset($entries[$last]['heading'])) {
                                        $entries[$last]['items'][] = $child;
                                    } else {
                                        $entries[] = $child;
                                    }
                                }
                            @endphp
                            @foreach ($entries as $entry)
                                @if (! empty($entry['items']))
                                    <div x-data="{ open: {{ collect($entry['items'])->contains(fn ($link) => url($link['url']) === url()->current()) ? 'true' : 'false' }} }">
                                        <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                                                class="flex w-full items-center justify-between rounded-md px-4 py-2.5 text-left text-text hover:bg-primary-soft">
                                            {{ $entry['heading'] }}
                                            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" :class="open && 'rotate-180'" class="transition-transform"><path d="M6 9l6 6 6-6"></path></svg>
                                        </button>
                                        <div x-show="open" x-collapse x-cloak class="flex flex-col">
                                            @foreach ($entry['items'] as $link)
                                                <a href="{{ $link['url'] }}" class="rounded-md px-4 py-2.5 pl-7 font-medium text-text hover:bg-primary-soft">{{ $link['label'] }}</a>
                                            @endforeach
                                        </div>
                                    </div>
                                @elseif (isset($entry['heading']))
                                    <p class="mx-4 mb-1 mt-3 text-xs font-bold uppercase tracking-[0.08em] text-text-subtle">{{ $entry['heading'] }}</p>
                                @else
                                    <a href="{{ $entry['url'] }}" class="rounded-md px-4 py-2.5 {{ ! empty($entry['nested']) ? 'pl-7 font-medium' : '' }} text-text hover:bg-primary-soft">{{ $entry['label'] }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ $item['url'] }}" @if ($active) aria-current="page" @endif class="rounded-md px-4 py-3 {{ $active ? 'bg-primary-soft text-primary' : 'text-text-strong hover:bg-primary-soft' }}">{{ $item['label'] }}</a>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-border p-4 text-sm">
            @if ($site['member'])
                <a href="{{ $site['account_url'] }}" class="block rounded-md px-4 py-2.5 font-semibold text-text-strong hover:bg-primary-soft">My Account</a>
                <form method="POST" action="{{ $site['logout_url'] }}">
                    @csrf
                    <button type="submit" class="w-full rounded-md px-4 py-2.5 text-left font-semibold text-text-strong hover:bg-primary-soft">Log Out</button>
                </form>
            @else
                <a href="{{ $site['account_url'] }}" class="block rounded-md px-4 py-2.5 font-semibold text-text-strong hover:bg-primary-soft">My Account</a>
                <a href="{{ $site['login_url'] }}" class="block rounded-md px-4 py-2.5 font-semibold text-text-strong hover:bg-primary-soft">Log In</a>
            @endif
            <div x-data="pwaInstall" x-show="canInstall" x-cloak>
                <button type="button" @click="install()" class="w-full rounded-md px-4 py-2.5 text-left font-semibold text-accent hover:bg-accent-soft">Install app</button>
            </div>
        </div>
    </div>
</div>
