@php($hasBulletins = ($bulletins ?? collect())->isNotEmpty())
@php($hasSuggestionForm = \Illuminate\Support\Facades\Route::has('suggestion.store'))
@if ($hasBulletins || $hasSuggestionForm)
    <section aria-labelledby="bulletins-heading" class="py-14">
        <div class="container-site grid grid-cols-1 gap-8 {{ $hasBulletins && $hasSuggestionForm ? 'lg:grid-cols-2' : '' }}">
            @if ($hasBulletins)
                <div>
                    <h2 id="bulletins-heading" class="text-3xl text-primary">{{ trans('website::website.public.bulletins') }}</h2>
                    <ul role="list" class="mt-6 flex flex-col gap-3">
                        @foreach ($bulletins as $bulletin)
                            <li>
                                <x-theme::frontend.pdf-row :title="$bulletin->title" :subtitle="$bulletin->type_label" :url="$bulletin->file_url" :size="'PDF · '.$bulletin->file_size_human" />
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($hasSuggestionForm)
                @include('contact::frontend.partials.suggestion-form')
            @endif
        </div>
    </section>
@endif
