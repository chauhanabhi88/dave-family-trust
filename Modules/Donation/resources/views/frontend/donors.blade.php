@extends('theme::layouts.frontend.app')

@section('title', $heading)
@section('description', trans('donation::frontend.wall.description'))

@section('content')
    <x-theme::frontend.page-header :title="$heading" :breadcrumbs="[['Home', '/'], [$heading]]" />

    <div class="container-site py-10">
        @if ($stories->isEmpty())
            <x-theme::frontend.empty-state :title="trans('donation::frontend.wall.empty')" />
        @else
            {{-- The card is shared with the home page strip, where it has a fixed width. --}}
            <ul role="list" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 [&>li]:w-auto!">
                @foreach ($stories as $story)
                    @include('donation::frontend.partials.donor-card', ['story' => $story])
                @endforeach
            </ul>
            <div class="mt-8"><x-theme::frontend.pagination :paginator="$stories" /></div>
        @endif

        <div class="mt-10 text-center">
            <a href="{{ route('donation.index') }}" class="inline-block rounded-md bg-accent px-6 py-3 font-bold text-white hover:bg-accent-ink">{{ trans('donation::frontend.wall.make_donation') }}</a>
        </div>
    </div>
@endsection
