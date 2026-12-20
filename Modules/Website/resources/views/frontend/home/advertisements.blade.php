@if (($advertisements ?? collect())->isNotEmpty())
    <x-theme::frontend.story-strip :heading="($homeSettings['ads_heading'] ?? '') ?: trans('website::website.public.advertisement')" label="Advertisements">
        @foreach ($advertisements as $ad)
            <x-theme::frontend.story-card
                :image="$ad->image_url" :thumb="$ad->thumb_url" :alt="$ad->title" fit="contain"
                :eyebrow="trans('website::website.public.advertisement')" :title="$ad->title" :text="$ad->advertiser_name"
                :href="$ad->link_url" :external="(bool) $ad->link_url" />
        @endforeach
    </x-theme::frontend.story-strip>
@endif
