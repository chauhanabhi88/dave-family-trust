@extends('theme::layouts.frontend.app')

@section('title', trans('member::frontend.titles.family'))
@section('noindex', '1')

@section('content')
    @include('member::frontend.partials.account-header', ['title' => trans('member::frontend.titles.family'), 'showPendingNotice' => true])

    <div class="container-site flex max-w-4xl flex-col gap-5 py-8">
        @forelse ($family as $member)
            <x-theme::frontend.card x-data="{ editing: {{ old('_family') === $member['key'] ? 'true' : 'false' }} }">
                <div class="flex flex-wrap items-center gap-4">
                    <x-theme::frontend.avatar :src="$member['photo_url']" :name="$member['name']" :size="64" />
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg">{{ $member['name'] }}</h2>
                        <p class="text-sm text-text-muted">
                            {{ \Modules\Member\Models\MemberFamily::relationshipLabelFor($member['relationship']) }}@if ($member['age'] !== null) · {{ trans('member::frontend.directory.age', ['age' => $member['age']]) }}@endif
                        </p>
                        @php
                            $more = collect([\Modules\Member\Models\MemberFamily::maritalStatusLabelFor($member['marital_status']), $member['education'], $member['occupation']])->filter()->implode(' · ');
                        @endphp
                        @if ($more !== '')
                            <p class="text-sm text-text-muted">{{ $more }}</p>
                        @endif
                        @if ($member['pending'])
                            <x-theme::frontend.badge :tone="$member['pending'] === 'removal' ? 'danger' : 'warning'" class="mt-1">{{ trans('member::frontend.account.pending_'.$member['pending']) }}</x-theme::frontend.badge>
                        @endif
                    </div>
                    @if ($member['pending'] !== 'removal')
                        <div class="flex w-full gap-2 sm:w-auto">
                            <x-theme::frontend.button variant="outline" x-on:click="editing = ! editing" x-bind:aria-expanded="editing">{{ trans('member::frontend.account.edit') }}</x-theme::frontend.button>
                            <form method="POST" action="{{ route('member.account.family.destroy', updateUrlParams([$member['key']])) }}" x-data x-on:submit="if (! confirm(@js(trans('member::frontend.account.remove_confirm')))) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <x-theme::frontend.button type="submit" variant="ghost">{{ trans('member::frontend.account.remove') }}</x-theme::frontend.button>
                            </form>
                        </div>
                    @endif
                </div>
                @if ($member['pending'] !== 'removal')
                    <div x-show="editing" x-cloak class="mt-5 border-t border-border pt-5">
                        @include('member::frontend.account.family-form', ['member' => $member])
                    </div>
                @endif
            </x-theme::frontend.card>
        @empty
            <x-theme::frontend.empty-state :title="trans('member::frontend.account.no_family')" />
        @endforelse

        @if (count($family) < $limit)
            <x-theme::frontend.card>
                <h2 class="mb-4 text-xl">{{ trans('member::frontend.account.add_family') }}</h2>
                @include('member::frontend.account.family-form', ['member' => null])
            </x-theme::frontend.card>
        @endif

        <p><a href="{{ route('member.account.index', updateUrlParams()) }}" class="font-semibold text-accent-ink hover:underline">← {{ trans('member::frontend.titles.my_account') }}</a></p>
    </div>
@endsection
