@extends('theme::layouts.backend.master')

@section('title')
{{ trans("{$module}::{$entity}.titles.edit") }}
@endsection

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-6">
            <h4 class="page-title">{{ trans("{$module}::{$entity}.titles.edit") }}</h4>
        </div>
        <div class="col-sm-6 btn-right">
            <div class="float-right">
                <button class="btn btn-secondary btn-fw" onclick="setLocation('{{ route("admin.{$entity}.index", updateUrlParams()) }}')">{{ trans('core::core.buttons.cancel') }}</button>
                <button class="btn btn-primary btn-fw save" data-form-id="main_form">{{ trans('core::core.buttons.save') }}</button>
                <button class="btn btn-primary btn-fw savencontinue" data-form-id="main_form">{{ trans('core::core.buttons.savencontinue') }}</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
{{ formStart(null, 'PUT', "admin.{$entity}.update", updateUrlParams([$model->id]), ['id' => 'main_form', 'enctype' => 'multipart/form-data']) }}
{{ normalHidden('snc', 0, 'snc', ['class' => 'snc']) }}
<div class="row">
    <div class="col-12">
        <div class="card card-info card-outline">
            <div class="card-body">
                @include("{$module}::backend.{$entity}.partials.form-fields")
            </div>
        </div>
    </div>
</div>
{{ formEnd() }}
@stop

@push('js-stack')
<script type="text/javascript">
    jQuery(document).ready(function() {
        if (typeof initDatePicker === 'function') {
            initDatePicker();
        }
        jQuery('#main_form').validate();
    });
</script>
@endpush
