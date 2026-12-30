@php use Modules\Theme\Support\SiteLayoutData; @endphp
<nav aria-label="Main" class="hidden shrink-0 items-center gap-0.5 whitespace-nowrap text-sm font-semibold lg:flex xl:gap-1 xl:text-[15px]">
    @foreach ($site['menu'] as $item)
        {{-- The call-to-action item is the button below, so it is not repeated as a plain link. --}}
        @continue(! empty($item['cta']))
        @php
            $active = SiteLayoutData::isActive($item['routes'] ?? []);
            $children = $item['children'] ?? [];
            $itemClass = $active ? 'bg-primary-soft text-primary' : 'text-text-strong hover:bg-primary-soft';
        @endphp

        @if ($children)
            <div class="relative" x-data="dropdownNav" @mouseenter="hoverIn()" @mouseleave="hoverOut()" @keydown.escape="escape()" @focusout="focusOut($event)">
                <button type="button" x-ref="trigger" @click="toggle()" @keydown.arrow-down.prevent="arrowDown()" @keydown.arrow-up.prevent="arrowUp()"
                        :aria-expanded="open.toString()" aria-haspopup="true"
                        class="flex items-center gap-1 rounded-sm px-2 py-2.5 xl:gap-1.5 xl:px-3.5 {{ $itemClass }}" :class="open && 'bg-primary-soft text-primary'">
                    {{ $item['label'] }}
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" :class="open && 'rotate-180'" class="transition-transform"><path d="M6 9l6 6 6-6"></path></svg>
                </button>
                <div x-ref="menu" x-show="open" x-cloak x-transition.opacity.duration.100ms @keydown.arrow-down.prevent="focusItem(1)" @keydown.arrow-up.prevent="focusItem(-1)"
                     class="absolute left-0 top-[calc(100%+8px)] z-50 flex w-72 flex-col rounded-xl border border-border bg-surface p-2.5 shadow-dropdown">
                    @foreach ($children as $child)
                        @if (isset($child['heading']))
                            <p class="mx-3 mb-1 mt-2 text-xs font-bold uppercase tracking-[0.08em] text-text-subtle">{{ $child['heading'] }}</p>
                        @elseif (! empty($child['nested']))
                            <a href="{{ $child['url'] }}" @class(['flex items-center gap-2.5 rounded-sm py-2.5 pl-5 pr-3 font-medium text-text hover:bg-primary-soft', 'bg-primary-soft' => SiteLayoutData::isActive($child['routes'] ?? [])])>
                                <span aria-hidden="true" class="size-1.5 rounded-full bg-accent"></span>{{ $child['label'] }}
                            </a>
                        @else
                            <a href="{{ $child['url'] }}" @class(['rounded-sm px-3 py-2.5 font-semibold text-text hover:bg-primary-soft', 'bg-primary-soft' => SiteLayoutData::isActive($child['routes'] ?? [])])>{{ $child['label'] }}</a>
                        @endif
                    @endforeach
                </div>
            </div>
        @else
            <a href="{{ $item['url'] }}" @if ($active) aria-current="page" @endif class="rounded-sm px-2 py-2.5 xl:px-3.5 {{ $itemClass }}">{{ $item['label'] }}</a>
        @endif
    @endforeach

    @php $donationActive = SiteLayoutData::isActive(['donation.*']); @endphp
    <a href="{{ $site['donation_url'] }}" @if ($donationActive) aria-current="page" @endif
       class="ml-1 rounded-sm px-3 py-2.5 xl:ml-1.5 xl:px-[18px] font-bold text-white {{ $donationActive ? 'bg-accent-ink' : 'bg-accent hover:bg-accent-ink' }}">Donation</a>
</nav>
