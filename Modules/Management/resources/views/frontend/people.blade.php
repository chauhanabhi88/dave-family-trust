@extends('theme::layouts.frontend.app')

@section('title', $title)
@section('description', $description)

@section('content')
    <x-theme::frontend.page-header :title="$title" :breadcrumbs="[['Home', '/'], [trans('management::frontend.titles.management')], [$title]]" />

    <div class="container-site flex flex-col gap-8 py-10 lg:flex-row">
        <div class="min-w-0 flex-1">
            @if ($people->isEmpty())
                <x-theme::frontend.empty-state :title="trans('management::frontend.empty')" />
            @else
                <ul role="list" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($people as $person)
                        <li class="flex">
                            <x-theme::frontend.person-card class="w-full" :photo="$person->thumb_url" :name="$person->name" :subtitle="$person->designation" :phone="$person->mobile" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <x-theme::frontend.quick-links :links="$quickLinks" />
    </div>
@endsection
