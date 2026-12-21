@extends('theme::layouts.backend.master')

@section('title')
{{ trans('donation::donation.titles.head') }}
@endsection

@section('content-header')
<div class="card">
    <div class="card-body">
        <div class="page-title-header row d-none d-sm-flex">
            <div class="page-header col-sm-12 d-flex pb-4 pt-2">
                <div class="col-sm-4">
                    <h4 class="page-title">{{ trans('donation::donation.titles.head') }}</h4>
                </div>
                <div class="col-sm-8 btn-right">
                    <div class="float-right text-nowrap">
                        @include('core::partials.grid-panel-toggles')
                        @can('admin.donation.export')
                        <a class="btn btn-secondary btn-fw" href="{{ route('admin.donation.export', updateUrlParams()) }}">{{ trans('donation::donation.buttons.export_excel') }}</a>
                        <a class="btn btn-secondary btn-fw" href="{{ route('admin.donation.export', updateUrlParams()) }}?format=csv">{{ trans('donation::donation.buttons.export_csv') }}</a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
@stop

@section('content')
        @include('donation::backend.partials.banner')
        <div class="row">
            <div class="col-12">
                <div id="collection">
                    @include('donation::backend.donation.partials.grid')
                </div>
            </div>
        </div>
    </div>
</div>
@stop
