@extends('theme::layouts.backend.master')

@section('title')
{{ trans("{$module}::{$entity}.titles.head") }}
@endsection

@section('content-header')
<div class="card">
    <div class="card-body">
        <div class="page-title-header row d-none d-sm-flex">
            <div class="page-header col-sm-12 d-flex pb-4 pt-2">
                <div class="col-sm-4">
                    <h4 class="page-title">{{ trans("{$module}::{$entity}.titles.head") }}</h4>
                </div>
                <div class="col-sm-8 btn-right">
                    <div class="float-right text-nowrap">
                        @include('core::partials.grid-panel-toggles')
                        @can("admin.{$entity}.edit")
                        <button type="button" class="btn btn-secondary btn-fw" onclick="setLocation('{{ route("admin.{$entity}.sort", updateUrlParams()) }}')">{{ trans('website::website.buttons.reorder') }}</button>
                        @endcan
                        @can("admin.{$entity}.mass_delete")
                        <button type="button" class="btn btn-danger btn-fw" id="mass-delete" data-message="{{ trans('core::core.modal.mass-delete-confirmation-message') }}" data-action-target="{{ route("admin.{$entity}.mass_delete", updateUrlParams()) }}">{{ trans('core::core.buttons.delete') }}</button>
                        @endcan
                        @can("admin.{$entity}.create")
                        <button type="button" class="btn btn-primary btn-fw" onclick="setLocation('{{ route("admin.{$entity}.create", updateUrlParams()) }}')">{{ trans('core::core.buttons.create') }}</button>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
@stop

@section('content')
        <div class="row">
            <div class="col-12">
                <div id="collection">
                    @include('website::backend.layouts.grid')
                </div>
            </div>
        </div>
    </div>
</div>

@include('core::partials.delete-modal')
@stop

@push('js-stack')
<script type="text/javascript">
    jQuery(document).on('change', '.status', function() {
        $(".tooltip").remove();
        customObj.setUrl('{{ route("admin.{$entity}.update_status", updateUrlParams()) }}').setMethod("POST").setParams({
            'status': $(this).is(':checked') ? "{{ config('core.enabled') }}" : "{{ config('core.disabled') }}",
            'id': $(this).attr('data-id'),
            'active_menu_id': jQuery('#active_menu_id').val(),
            '_token': '{{ csrf_token() }}'
        }).getContent();
    });
</script>
@endpush
