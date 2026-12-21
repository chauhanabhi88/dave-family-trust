@extends('theme::layouts.frontend.app')

@section('title', trans('member::frontend.titles.directory'))
@section('description', trans('member::frontend.directory.description'))

@section('content')
    <x-theme::frontend.page-header :title="trans('member::frontend.titles.members')" :breadcrumbs="[['Home', '/'], [trans('member::frontend.titles.members')]]" />

    <div class="container-site py-10">
        @if ($members->isEmpty())
            <x-theme::frontend.empty-state :title="trans('member::frontend.directory.empty')" />
        @else
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p class="text-sm font-semibold text-text-muted">{{ trans('member::frontend.directory.showing', ['from' => $members->firstItem(), 'to' => $members->lastItem(), 'total' => $members->total()]) }}</p>
                <nav aria-label="{{ trans('member::frontend.directory.sort') }}" class="inline-flex gap-1 rounded-xl bg-segment p-1">
                    @foreach (['name_asc', 'name_desc'] as $option)
                        <a href="{{ request()->fullUrlWithQuery(['sort' => $option, 'page' => null]) }}" @if ($sort === $option) aria-current="true" @endif
                           class="rounded-lg px-4 py-2 text-sm font-bold {{ $sort === $option ? 'bg-surface text-primary shadow-sm' : 'text-text-muted hover:text-primary' }}">{{ trans('member::frontend.directory.'.$option) }}</a>
                    @endforeach
                </nav>
            </div>

            <ul role="list" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($members as $member)
                    @php
                        $name = trim($member->customer->first_name.' '.$member->customer->last_name);
                        $url = route('member.profile', updateUrlParams([$member->slug]));
                    @endphp
                    <li class="flex">
                        <article class="flex w-full flex-col items-center gap-3 rounded-2xl border border-border bg-surface p-5 text-center">
                            <x-theme::frontend.avatar :src="$member->thumb_url ?? $defaultAvatar" :name="$name" :size="96" />
                            <div class="min-w-0">
                                <h2 class="text-lg leading-snug">{{ $name }}</h2>
                                <p class="text-sm text-text-muted">{{ collect([$member->designation, $member->city])->filter()->implode(' · ') }}</p>
                            </div>
                            <a href="{{ $url }}" class="mt-auto font-semibold text-accent-ink hover:underline" aria-label="{{ trans('member::frontend.directory.view') }}: {{ $name }}">{{ trans('member::frontend.directory.view') }}</a>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">
                <x-theme::frontend.pagination :paginator="$members" />
            </div>
        @endif
    </div>
@endsection
