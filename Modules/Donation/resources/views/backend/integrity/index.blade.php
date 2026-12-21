@extends('theme::layouts.backend.master')

@section('title')
{{ trans('donation::integrity.title') }}
@endsection

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-8">
            <h4 class="page-title">{{ trans('donation::integrity.title') }}</h4>
        </div>
        <div class="col-sm-4 btn-right">
            <div class="float-right">
                <form method="POST" action="{{ route('admin.donation.integrity.run', updateUrlParams()) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-fw">{{ trans('donation::integrity.run') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
@include('donation::backend.partials.banner')
@php
    $colors = ['ok' => 'success', 'mismatch' => 'danger', 'unpinned' => 'warning', 'empty' => 'secondary'];
    $results = [1 => 'success', 2 => 'warning', 3 => 'danger'];
    $latest = $checks->first();
@endphp
<p class="text-muted">{{ trans('donation::integrity.note') }}</p>

@if ($latest)
    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ trans('donation::integrity.results.'.$latest->result) }}</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-bordered mb-0">
                <thead>
                    <tr>
                        @foreach (['item', 'status', 'expected', 'found'] as $column)
                            <th>{{ trans('donation::integrity.columns.'.$column) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($latest->details as $item => $detail)
                        <tr>
                            <td>{{ trans('donation::integrity.items.'.$item) }}</td>
                            <td><span class="badge badge-{{ $colors[$detail['status']] }}">{{ trans('donation::integrity.statuses.'.$detail['status']) }}</span></td>
                            <td>{{ $detail['expected'] }}</td>
                            <td>{{ $detail['found'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-body table-responsive p-0">
        <table class="table table-striped table-sm mb-0">
            <thead>
                <tr>
                    @foreach (['checked_at', 'trigger', 'result', 'items'] as $column)
                        <th>{{ trans('donation::integrity.columns.'.$column) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($checks as $check)
                    <tr>
                        <td class="text-nowrap">{{ $check->checked_at->timezone(config('donation.timezone'))->format('d M Y H:i') }}</td>
                        <td>{{ trans('donation::integrity.triggers.'.$check->trigger) }}</td>
                        <td><span class="badge badge-{{ $results[$check->result] }}">{{ trans('donation::integrity.result_short.'.$check->result) }}</span></td>
                        <td>
                            @foreach ($check->details as $item => $detail)
                                @if ($detail['status'] !== 'ok' && $detail['status'] !== 'empty')
                                    <span class="badge badge-{{ $colors[$detail['status']] }}">{{ trans('donation::integrity.items.'.$item) }} {{ $detail['found'] }}</span>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center">{{ trans('donation::integrity.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
