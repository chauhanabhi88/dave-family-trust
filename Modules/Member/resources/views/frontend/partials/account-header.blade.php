{{-- Page header and the permanent approval banner of every My Account page. --}}
<x-theme::frontend.page-header :title="$title" :breadcrumbs="$title === trans('member::frontend.titles.my_account') ? [['Home', '/'], [$title]] : [['Home', '/'], [trans('member::frontend.titles.my_account'), route('member.account.index', updateUrlParams())], [$title]]" />

<div class="container-site pt-6">
    <p class="rounded-md border border-border bg-primary-soft px-4 py-3 text-[15px] font-semibold text-primary">{{ trans('member::frontend.account.banner') }}</p>
    @if (! empty($pending) && ! empty($showPendingNotice))
        <p class="mt-3 rounded-md border border-warning/30 bg-warning-soft px-4 py-3 text-[15px] font-medium text-warning">{{ trans('member::frontend.account.pending_notice') }}</p>
    @endif
</div>
