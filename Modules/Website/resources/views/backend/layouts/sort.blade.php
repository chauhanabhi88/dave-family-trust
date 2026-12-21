@extends('theme::layouts.backend.master')

@section('title')
{{ trans("{$module}::{$entity}.titles.sort") }}
@endsection

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-6">
            <h4 class="page-title">{{ trans("{$module}::{$entity}.titles.sort") }}</h4>
        </div>
        <div class="col-sm-6 btn-right">
            <div class="float-right">
                <button class="btn btn-secondary btn-fw" onclick="setLocation('{{ route("admin.{$entity}.index", updateUrlParams()) }}')">{{ trans('core::core.buttons.cancel') }}</button>
                <button class="btn btn-primary btn-fw" id="save-order">{{ trans('core::core.buttons.save') }}</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
<div class="card card-info card-outline">
    <div class="card-body">
        @includeIf("{$module}::backend.{$entity}.partials.sort-header")
        <p class="text-muted">Drag the rows into the order they should appear on the website, then save.</p>
        <ul id="sortable-list" class="list-group">
            @forelse ($items as $item)
                <li class="list-group-item" data-id="{{ $item['id'] }}" style="cursor: move;"><i class="fas fa-grip-vertical mr-2 text-muted"></i>{{ $item['label'] }}</li>
            @empty
                <li class="list-group-item text-muted">{{ trans('core::core.messages.no_records') }}</li>
            @endforelse
        </ul>
    </div>
</div>
@stop

@push('js-stack')
<script type="text/javascript">
    jQuery(function () {
        jQuery('#sortable-list').sortable({ axis: 'y' });
        jQuery('#save-order').on('click', function () {
            var order = jQuery('#sortable-list li[data-id]').map(function () { return jQuery(this).data('id'); }).get();
            jQuery.post('{{ route("admin.{$entity}.sort.save", updateUrlParams()) }}', Object.assign({ order: order, _token: '{{ csrf_token() }}' }, @json((object) ($saveParams ?? [])))) 
                .done(function (response) { alert(response.message); })
                .fail(function (xhr) { alert((xhr.responseJSON && xhr.responseJSON.message) || 'Could not save the order.'); });
        });
    });
</script>
@endpush
