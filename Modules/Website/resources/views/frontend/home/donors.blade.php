@php
    $stories = $donorStories ?? collect();
    $wall = $donorWall ?? null;
@endphp
@if ($wall && Route::has('donation.index'))
    @if ($stories->isNotEmpty())
        <x-theme::frontend.story-strip :heading="$wall['heading']" label="Donor stories">
            @foreach ($stories as $story)
                @include('donation::frontend.partials.donor-card', ['story' => $story])
            @endforeach
            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    <a href="{{ route('donation.index') }}" class="inline-block rounded-md bg-accent px-6 py-3 font-bold text-white hover:bg-accent-ink">{{ trans('donation::frontend.wall.make_donation') }}</a>
                    @if ($wall['showAll'] && Route::has('donation.donors'))
                        <a href="{{ route('donation.donors') }}" class="inline-block rounded-md border border-border-strong bg-surface px-6 py-3 font-bold text-primary hover:bg-primary-soft">{{ trans('donation::frontend.wall.view_all') }}</a>
                    @endif
                </div>
            </x-slot:footer>
        </x-theme::frontend.story-strip>
    @else
        <section aria-labelledby="donors-heading" class="py-16">
            <div class="container-site text-center">
                <h2 id="donors-heading" class="text-[30px] sm:text-4xl">{{ $wall['heading'] }}</h2>
                <p class="mx-auto mt-3 max-w-2xl text-lg text-text-muted">{{ trans('donation::frontend.wall.invitation') }}</p>
                <a href="{{ route('donation.index') }}" class="mt-6 inline-block rounded-md bg-accent px-6 py-3 font-bold text-white hover:bg-accent-ink">{{ trans('donation::frontend.wall.make_donation') }}</a>
            </div>
        </section>
    @endif
@endif
