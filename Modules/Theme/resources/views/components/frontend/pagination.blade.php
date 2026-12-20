@props(['paginator'])
@if ($paginator->hasPages())
    {{ $paginator->links('theme::vendor.pagination.trust') }}
@endif
