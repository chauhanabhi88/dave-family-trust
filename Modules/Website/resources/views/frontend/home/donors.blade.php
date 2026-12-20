@php($stories = $donorStories ?? collect())
@if ($stories->isNotEmpty())
    <x-theme::frontend.story-strip heading="Our donors" label="Donor stories">
        @foreach ($stories as $story)
            <x-theme::frontend.story-card
                :image="$story->photo_url ?? null" :thumb="$story->thumb_url ?? null" :alt="$story->public_name ?? ''"
                :eyebrow="$story->purpose ?? null" :title="trim(($story->public_name ?? '').($story->city ? ' · '.$story->city : ''))" :text="$story->story ?? null" />
        @endforeach
        @if (Route::has('donation.index'))
            <x-slot:footer>
                <a href="{{ route('donation.index') }}" class="inline-block rounded-md bg-accent px-6 py-3 font-bold text-white hover:bg-accent-ink">Make a donation</a>
            </x-slot:footer>
        @endif
    </x-theme::frontend.story-strip>
@endif
