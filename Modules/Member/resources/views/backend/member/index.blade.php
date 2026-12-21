@extends('theme::layouts.backend.master')

@section('title')
{{ trans('member::member.titles.head') }}
@endsection

@section('content-header')
<div class="card">
    <div class="card-body">
        <div class="page-title-header row d-none d-sm-flex">
            <div class="page-header col-sm-12 d-flex pb-4 pt-2">
                <div class="col-sm-3">
                    <h4 class="page-title">{{ trans('member::member.titles.head') }}</h4>
                </div>
                <div class="col-sm-9 btn-right">
                    <div class="float-right text-nowrap">
                        @include('core::partials.grid-panel-toggles')
                        @can('admin.member.export')
                        <a class="btn btn-secondary btn-fw" href="{{ route('admin.member.export', updateUrlParams()) }}">{{ trans('member::member.buttons.export_xlsx') }}</a>
                        <a class="btn btn-secondary btn-fw" href="{{ route('admin.member.export', updateUrlParams()) }}?format=csv">{{ trans('member::member.buttons.export_csv') }}</a>
                        @endcan
                        @can('admin.member.import')
                        <a class="btn btn-secondary btn-fw" href="{{ route('admin.member.import', updateUrlParams()) }}">{{ trans('member::member.buttons.import') }}</a>
                        @endcan
                        @can('admin.member.mass_delete')
                        <button type="button" class="btn btn-danger btn-fw" id="mass-delete" data-message="{{ trans('core::core.modal.mass-delete-confirmation-message') }}" data-action-target="{{ route('admin.member.mass_delete', updateUrlParams()) }}">{{ trans('core::core.buttons.delete') }}</button>
                        @endcan
                        @can('admin.member.create')
                        <a class="btn btn-primary btn-fw" href="{{ route('admin.member.create', updateUrlParams()) }}">{{ trans('core::core.buttons.create') }}</a>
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
                    @include('member::backend.member.partials.grid')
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
        customObj.setUrl('{{ route('admin.member.update_status', updateUrlParams()) }}').setMethod("POST").setParams({
            'status': $(this).is(':checked') ? "{{ config('core.enabled') }}" : "{{ config('core.disabled') }}",
            'id': $(this).attr('data-id'),
            'active_menu_id': jQuery('#active_menu_id').val(),
            '_token': '{{ csrf_token() }}'
        }).getContent();
    });
</script>
@endpush
