@extends('theme::layouts.frontend.app')

@php
    $name = $profile->customer->full_name;
    $subtitle = (string) $profile->designation;
    // The date of birth is private: only the age is ever sent to the page.
    $details = collect([
        'gender' => $profile->gender ? trans('member::member.genders.'.config('member.genders.'.$profile->gender)) : null,
        'age' => $profile->age,
        'marital_status' => $isMember && $profile->marital_status ? \Modules\Member\Models\MemberFamily::maritalStatusLabelFor($profile->marital_status) : null,
        'gotra' => $profile->gotra,
        'education' => $profile->education,
        'occupation' => $profile->occupation,
        'designation' => $profile->designation,
        'employer_name' => $profile->employer_name,
    ])->filter(fn ($value) => filled($value));
@endphp

@section('title', $name)
@section('description', $subtitle)
@if ($profile->photo_url)
    @section('seo_image', $profile->photo_url)
@endif

@section('content')
    <x-theme::frontend.page-header :title="$name" :breadcrumbs="[['Home', '/'], [trans('member::frontend.titles.members'), route('member.directory', updateUrlParams())], [$name]]" />

    <div class="container-site max-w-4xl py-10">
        <div class="mb-8 flex flex-wrap items-center gap-5">
            <x-theme::frontend.avatar :src="$profile->photo_url ?? $defaultAvatar" :name="$profile->customer->first_name.' '.$profile->customer->last_name" :size="128" />
            @if ($subtitle)
                <p class="text-lg font-semibold text-text-muted">{{ $subtitle }}</p>
            @endif
        </div>

        <x-theme::frontend.tabs :tabs="['about' => trans('member::frontend.directory.about'), 'family' => trans('member::frontend.directory.family')]">
            <x-slot:about>
                <x-theme::frontend.card>
                    @if ($profile->about_me)
                        <p class="mb-6 text-text">{!! nl2br(e($profile->about_me)) !!}</p>
                    @endif
                    @if ($details->isNotEmpty())
                        <dl class="grid gap-5 sm:grid-cols-2">
                            @foreach ($details as $field => $value)
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-[0.1em] text-text-subtle">{{ trans('member::member.labels.'.$field) }}</dt>
                                    <dd class="mt-1 font-semibold text-text-strong">{!! nl2br(e($value)) !!}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @elseif (! $profile->about_me)
                        <p class="text-text-muted">{{ trans('member::frontend.directory.no_details') }}</p>
                    @endif

                    <div class="mt-6 border-t border-border pt-6">
                        <h2 class="mb-4 text-lg font-extrabold text-primary">{{ trans('member::frontend.directory.contact') }}</h2>
                        @if (! $isMember)
                            <p class="text-text-muted">
                                <a href="{{ route('customer.login', updateUrlParams()) }}" class="font-semibold text-accent-ink hover:underline">{{ trans('member::frontend.directory.login') }}</a>
                                {{ trans('member::frontend.directory.login_to_see_contact') }}
                            </p>
                        @elseif ($contact === [])
                            <p class="text-text-muted">{{ trans('member::frontend.directory.no_contact') }}</p>
                        @else
                            <dl class="grid gap-5 sm:grid-cols-2">
                                @foreach ($contact as $field => $value)
                                    <div class="min-w-0">
                                        <dt class="text-xs font-bold uppercase tracking-[0.1em] text-text-subtle">{{ trans('member::member.labels.'.$field) }}</dt>
                                        <dd class="mt-1 break-words font-semibold text-text-strong">
                                            @if (in_array($field, ['contact_number', 'alternate_mobile', 'business_phone'], true))
                                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $value) }}" class="text-accent-ink hover:underline">{{ $value }}</a>
                                            @elseif ($field === 'email')
                                                <a href="mailto:{{ $value }}" class="text-accent-ink hover:underline">{{ $value }}</a>
                                            @else
                                                {!! nl2br(e($value)) !!}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                </x-theme::frontend.card>
            </x-slot:about>

            <x-slot:family>
                @if ($profile->family->isEmpty())
                    <x-theme::frontend.empty-state :title="trans('member::frontend.directory.no_family')" />
                @else
                    <ul role="list" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($profile->family as $relative)
                            <li class="flex">
                                <x-theme::frontend.person-card class="w-full" :photo="$relative->thumb_url" :name="$relative->name"
                                    :subtitle="collect([$relative->relationship_label, $relative->age !== null ? trans('member::frontend.directory.age', ['age' => $relative->age]) : null])->filter()->implode(' · ')" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-slot:family>
        </x-theme::frontend.tabs>

        <p class="mt-8"><a href="{{ route('member.directory', updateUrlParams()) }}" class="font-semibold text-accent-ink hover:underline">← {{ trans('member::frontend.directory.back') }}</a></p>
    </div>
@endsection
