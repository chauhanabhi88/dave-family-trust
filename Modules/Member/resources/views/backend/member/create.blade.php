@extends('theme::layouts.backend.master')

@section('title')
{{ trans('member::member.titles.create') }}
@endsection

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-6">
            <h4 class="page-title">{{ trans('member::member.titles.create') }}</h4>
        </div>
        <div class="col-sm-6 btn-right">
            <div class="float-right">
                <a class="btn btn-secondary btn-fw" href="{{ route('admin.member.index', updateUrlParams()) }}">{{ trans('core::core.buttons.cancel') }}</a>
                <button class="btn btn-primary btn-fw save" data-form-id="main_form">{{ trans('core::core.buttons.save') }}</button>
                <button class="btn btn-primary btn-fw savencontinue" data-form-id="main_form">{{ trans('core::core.buttons.savencontinue') }}</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
{{ formStart(null, 'POST', 'admin.member.store', updateUrlParams(), ['id' => 'main_form', 'enctype' => 'multipart/form-data']) }}
{{ normalHidden('snc', 0, 'snc', ['class' => 'snc']) }}
<div class="card card-info card-outline">
    <div class="card-body">
        @include('member::backend.member.partials.form')
        <hr>
        <label class="mb-0"><input type="checkbox" name="send_password_link" value="1" @checked(old('send_password_link'))> {{ trans('member::member.form.send_password_link') }}</label>
    </div>
</div>
{{ formEnd() }}
@stop

@push('js-stack')
<script type="text/javascript">
    jQuery(document).ready(function() {
        initDatePicker();
        jQuery('#main_form').validate();
    });
</script>
@endpush
