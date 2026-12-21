@extends('theme::layouts.backend.master')

@section('title')
{{ trans('member::member_change.titles.head') }}
@endsection

@section('content-header')
<div class="card">
    <div class="card-body">
        <div class="page-title-header row d-none d-sm-flex">
            <div class="page-header col-sm-12 d-flex pb-4 pt-2">
                <div class="col-sm-8">
                    <h4 class="page-title">
                        {{ trans('member::member_change.titles.head') }}
                        <span class="badge badge-warning ml-2">{{ trans('member::member_change.types.1') }}: {{ $pendingCounts['registration'] }}</span>
                        <span class="badge badge-info ml-1">{{ trans('member::member_change.types.2') }}: {{ $pendingCounts['update'] }}</span>
                    </h4>
                </div>
                <div class="col-sm-4 btn-right">
                    <div class="float-right text-nowrap">
                        @include('core::partials.grid-panel-toggles')
                    </div>
                </div>
            </div>
        </div>
@stop

@section('content')
        <div class="row">
            <div class="col-12">
                <div id="collection">
                    @include('member::backend.member_change.partials.grid')
                </div>
            </div>
        </div>
    </div>
</div>
@stop
