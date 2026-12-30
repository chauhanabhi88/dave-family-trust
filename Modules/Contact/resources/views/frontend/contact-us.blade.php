@extends('theme::layouts.frontend.app')

@section('title', trans('contact::contact_front.titles.contact_us'))
@section('description', filled($officeAddress)
    ? \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($officeAddress), 155)
    : trans('contact::contact_front.titles.contact_us').' — '.config('app.name'))

@section('content')
    <x-theme::frontend.page-header :title="trans('contact::contact_front.titles.contact_us')" :breadcrumbs="[['Home', '/'], [trans('contact::contact_front.titles.contact_us')]]" />

    <div class="container-site flex flex-col gap-10 py-10">
        @if ($mapUrl)
            <section aria-labelledby="map-heading" class="relative overflow-hidden rounded-2xl border border-border bg-placeholder">
                <h2 id="map-heading" class="sr-only">{{ trans('contact::contact_front.titles.find_us') }}</h2>
                <iframe src="{{ $mapUrl }}" title="{{ trans('contact::contact_front.labels.map_title') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="h-[360px] w-full border-0"></iframe>
            </section>
        @endif

        <div class="grid gap-8 lg:grid-cols-2">
            <section aria-labelledby="form-heading">
                <h2 id="form-heading" class="text-3xl text-primary">{{ trans('contact::contact_front.titles.send_message') }}</h2>
                <form method="POST" action="{{ route('contact.store') }}" class="mt-6 flex flex-col gap-4 rounded-xl border border-border bg-surface p-6" novalidate>
                    @csrf
                    <x-theme::frontend.form.input name="name" :label="trans('contact::contact_front.labels.name')" required autocomplete="name" maxlength="150" />
                    <x-theme::frontend.form.input name="email" type="email" :label="trans('contact::contact_front.labels.email')" required autocomplete="email" maxlength="191" />
                    <x-theme::frontend.form.input name="contact_number" type="tel" :label="trans('contact::contact_front.labels.phone')" autocomplete="tel" maxlength="20" />
                    <x-theme::frontend.form.textarea id="contact-message" name="content" :label="trans('contact::contact_front.labels.message')" required maxlength="2000" />
                    <x-theme::frontend.captcha form="contact" />
                    <x-theme::frontend.honeypot />
                    <x-theme::frontend.form.error name="website_url" />
                    <button type="submit" class="self-start rounded-md bg-primary px-6 py-3 font-bold text-white hover:bg-primary-ink">{{ trans('contact::contact_front.labels.send') }}</button>
                </form>
            </section>

            <div class="grid content-start gap-4 sm:grid-cols-2 lg:grid-cols-1">
                @if ($officeAddress)
                    <x-theme::frontend.card>
                        <h3 class="text-lg text-primary">{{ trans('contact::contact_front.labels.office') }}</h3>
                        <p class="mt-2 whitespace-pre-line text-text-muted" lang="gu">{{ $officeAddress }}</p>
                    </x-theme::frontend.card>
                @endif
                @if (count($phones))
                    <x-theme::frontend.card>
                        <h3 class="text-lg text-primary">{{ trans('contact::contact_front.labels.phones') }}</h3>
                        <ul role="list" class="mt-2 flex flex-col gap-1">
                            @foreach ($phones as $phone)
                                <li><a href="tel:{{ $phone['tel'] }}" class="font-semibold text-text-strong hover:text-accent">{{ $phone['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </x-theme::frontend.card>
                @endif
                @if (count($emails))
                    <x-theme::frontend.card>
                        <h3 class="text-lg text-primary">{{ trans('contact::contact_front.labels.emails') }}</h3>
                        <ul role="list" class="mt-2 flex flex-col gap-1">
                            @foreach ($emails as $email)
                                <li><a href="mailto:{{ $email }}" class="font-semibold text-text-strong hover:text-accent">{{ $email }}</a></li>
                            @endforeach
                        </ul>
                    </x-theme::frontend.card>
                @endif
            </div>
        </div>
    </div>
@endsection
