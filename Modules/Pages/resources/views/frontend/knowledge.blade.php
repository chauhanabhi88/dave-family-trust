@extends('theme::layouts.frontend.app')

@php
    $pageTitle = $page->meta_title ?: $page->title;
    $quickLinks = class_exists(\Modules\Website\Services\SiteMenu::class) ? app(\Modules\Website\Services\SiteMenu::class)->quickLinks() : null;
@endphp

@section('title', $pageTitle)
@section('description', $page->meta_description)
@if ($page->share_image_url)
    @section('seo_image', $page->share_image_url)
@endif

@section('content')
    <x-theme::frontend.page-header :title="$page->title" :breadcrumbs="[['Home', '/'], ['Knowledge'], [$page->title]]" />

    <div class="container-site flex flex-col gap-8 py-10 lg:flex-row">
        <article lang="gu" class="prose-trust min-w-0 flex-1 rounded-2xl border border-border bg-surface p-6 font-gujarati sm:p-8">
            {!! $page->getPageBody() !!}

            @if ($page->pdf_url)
                <p class="not-prose mt-8">
                    <a href="{{ $page->pdf_url }}" target="_blank" rel="noopener" download
                       class="inline-flex items-center gap-3 rounded-md bg-primary px-6 py-3 font-sans font-bold text-white hover:bg-primary-ink">
                        {{ $page->pdf_label ?: trans('pages::pages.labels.download_file') }}
                        <span class="text-sm font-semibold text-on-dark">PDF · {{ human_filesize((int) $page->pdf_size) }}</span>
                    </a>
                </p>
            @endif
        </article>

        <x-theme::frontend.quick-links :links="$quickLinks" :active="$page->title" />
    </div>
@endsection
