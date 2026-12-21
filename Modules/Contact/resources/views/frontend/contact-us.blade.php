@extends('theme::layouts.frontend.app')

@section('title', trans('contact::contact_front.titles.contact_us'))
@section('description', filled($templeAddress)
    ? \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($templeAddress), 155)
    : trans('contact::contact_front.titles.contact_us').' — '.($templeName ?: config('app.name')))

@section('content')
    <x-theme::frontend.page-header :title="trans('contact::contact_front.titles.contact_us')" :breadcrumbs="[['Home', '/'], [trans('contact::contact_front.titles.contact_us')]]" />

    <div class="container-site flex flex-col gap-10 py-10">
        @if ($mapUrl)
            <section aria-labelledby="map-heading" class="relative overflow-hidden rounded-2xl border border-border bg-placeholder">
                <h2 id="map-heading" class="sr-only">{{ trans('contact::contact_front.titles.find_us') }}</h2>
                <iframe src="{{ $mapUrl }}" title="{{ trans('contact::contact_front.labels.map_title') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="h-[360px] w-full border-0"></iframe>
                @if ($templeName || $templeAddress)
                    <div class="absolute bottom-4 left-4 max-w-xs rounded-xl bg-surface p-4 shadow-lg">
                        @if ($templeName)<p class="font-bold text-primary" lang="gu">{{ $templeName }}</p>@endif
                        @if ($templeAddress)<p class="mt-1 whitespace-pre-line text-sm text-text-muted" lang="gu">{{ $templeAddress }}</p>@endif
                    </div>
                @endif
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
                @if ($templeAddress)
                    <x-theme::frontend.card>
                        <h3 class="text-lg text-primary">{{ trans('contact::contact_front.labels.temple') }}</h3>
                        <p class="mt-2 whitespace-pre-line text-text-muted" lang="gu">{{ $templeAddress }}</p>
                    </x-theme::frontend.card>
                @endif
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

        @if (array_filter($travel))
            <section aria-labelledby="travel-heading">
                <h2 id="travel-heading" class="text-3xl text-primary">{{ trans('contact::contact_front.titles.getting_here') }}</h2>
                <div class="mt-6 grid gap-4 md:grid-cols-3">
                    @foreach (['bus' => 'by_bus', 'train' => 'by_train', 'flight' => 'by_flight'] as $key => $label)
                        @if ($travel[$key] !== '')
                            <x-theme::frontend.card>
                                <h3 class="text-lg text-primary">{{ trans('contact::contact_front.labels.'.$label) }}</h3>
                                <p class="mt-2 whitespace-pre-line text-text-muted" lang="gu">{{ $travel[$key] }}</p>
                            </x-theme::frontend.card>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        @if ($distances->isNotEmpty())
            <section aria-labelledby="distance-heading">
                <h2 id="distance-heading" class="text-3xl text-primary">{{ $distanceHeading }}</h2>
                <div class="mt-6 overflow-x-auto rounded-xl border border-border bg-surface">
                    <table class="w-full text-left">
                        <caption class="sr-only">{{ $distanceHeading }}</caption>
                        <thead class="bg-primary-soft text-sm text-text-strong">
                            <tr>
                                <th scope="col" class="px-4 py-3">{{ trans('contact::contact_front.labels.city') }}</th>
                                <th scope="col" class="px-4 py-3 text-right">{{ trans('contact::contact_front.labels.distance') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($distances as $row)
                                <tr class="border-t border-border">
                                    <th scope="row" class="px-4 py-3 font-semibold" lang="gu">{{ $row->city }}</th>
                                    <td class="px-4 py-3 text-right">{{ $row->distance_km }} km</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
