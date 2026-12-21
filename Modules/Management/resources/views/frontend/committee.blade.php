@extends('theme::layouts.frontend.app')

@section('title', $committee->meta_title ?: $committee->name)
@section('description', $committee->meta_description ?: \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(html_entity_decode(strip_tags((string) $committee->description), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 155))

@section('content')
    <x-theme::frontend.page-header :title="$committee->name" :breadcrumbs="[['Home', '/'], [trans('management::frontend.titles.management')], [trans('management::frontend.titles.committee')], [$committee->name]]" />

    <div class="container-site flex flex-col gap-8 py-10 lg:flex-row">
        <div class="flex min-w-0 flex-1 flex-col gap-8">
            @if ($committee->description)
                {{-- Admin-entered HTML from the Summernote editor. --}}
                <div lang="gu" class="prose-trust rounded-2xl border border-border bg-surface p-6 font-gujarati sm:p-8">
                    {!! $committee->description !!}
                </div>
            @endif

            @if ($committee->members->isEmpty())
                <x-theme::frontend.empty-state :title="trans('management::frontend.empty')" />
            @else
                <ul role="list" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($committee->members as $member)
                        <li class="flex">
                            <x-theme::frontend.person-card class="w-full" :photo="$member->thumb_url" :name="$member->name" :subtitle="$member->role" :phone="$member->mobile" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <x-theme::frontend.quick-links :links="$quickLinks" />
    </div>
@endsection
