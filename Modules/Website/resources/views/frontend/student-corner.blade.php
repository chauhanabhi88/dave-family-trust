@extends('theme::layouts.frontend.app')

@section('title', trans('website::website.public.student_corner_title'))
@section('description', 'Students of the parivar who achieved something.')

@section('content')
    <x-theme::frontend.page-header :title="trans('website::website.public.student_corner_title')" :breadcrumbs="[['Home', '/'], ['Student Corner']]" />

    <div class="container-site py-10">
        <div class="mb-8 flex flex-wrap items-center gap-3">
            <ul role="list" class="flex flex-wrap gap-2" aria-label="Category">
                <li><a href="{{ route('website.student_corner', array_filter(['year' => $year])) }}" @if (! $category) aria-current="true" @endif class="rounded-full border border-border-strong px-4 py-2 text-sm font-semibold aria-[current=true]:bg-primary aria-[current=true]:text-white">{{ trans('website::website.public.all') }}</a></li>
                @foreach ($categories as $id => $key)
                    <li><a href="{{ route('website.student_corner', array_filter(['category' => $id, 'year' => $year])) }}" @if ($category === $id) aria-current="true" @endif class="rounded-full border border-border-strong px-4 py-2 text-sm font-semibold aria-[current=true]:bg-primary aria-[current=true]:text-white">{{ trans('website::student_corner.categories.'.$key) }}</a></li>
                @endforeach
            </ul>
            @if (count($years))
                <form method="GET" action="{{ route('website.student_corner') }}" class="ml-auto flex items-center gap-2">
                    @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
                    <label for="year" class="text-sm font-semibold text-text-muted">{{ trans('website::website.public.year') }}</label>
                    <select id="year" name="year" onchange="this.form.submit()" class="rounded-md border border-border-strong bg-surface px-3 py-2">
                        <option value="">{{ trans('website::website.public.all') }}</option>
                        @foreach ($years as $option)
                            <option value="{{ $option }}" @selected($year === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if ($achievements->isEmpty())
            <p class="rounded-xl border border-border bg-surface p-8 text-center text-text-muted">{{ trans('website::website.public.no_achievements') }}</p>
        @else
            <ul role="list" class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($achievements as $achievement)
                    <li>
                        <article>
                            <div class="aspect-[5/6] overflow-hidden rounded-lg bg-placeholder">
                                <img src="{{ $achievement->thumb_url }}" srcset="{{ $achievement->thumb_url }} 500w, {{ $achievement->photo_url }} 1000w" sizes="(min-width: 1024px) 300px, 45vw"
                                     alt="{{ $achievement->student_name }}" width="500" height="600" loading="lazy" decoding="async" class="size-full object-cover">
                            </div>
                            <p class="mt-3 text-xs font-bold uppercase tracking-[0.08em] text-accent">{{ $achievement->category_label }}</p>
                            <h2 class="mt-1 text-lg text-text">{{ $achievement->student_name }}</h2>
                            <p class="mt-1 text-[15px] text-text-muted">{{ $achievement->achievement }}</p>
                            @if ($achievement->award)<p class="mt-1 inline-block rounded-full bg-accent-soft px-3 py-0.5 text-sm font-bold text-accent-ink">{{ $achievement->award }}</p>@endif
                            <p class="mt-1 text-sm text-text-subtle">{{ collect([$achievement->class_or_course, $achievement->institution, $achievement->achievement_date?->format('M Y')])->filter()->implode(' · ') }}</p>
                        </article>
                    </li>
                @endforeach
            </ul>
            <div class="mt-10"><x-theme::frontend.pagination :paginator="$achievements" /></div>
        @endif
    </div>
@endsection
