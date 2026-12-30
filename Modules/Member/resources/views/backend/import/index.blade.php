@extends('theme::layouts.backend.master')

@section('title')
{{ trans('member::import.title') }}
@endsection

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-6">
            <h4 class="page-title">{{ trans('member::import.title') }}</h4>
        </div>
        <div class="col-sm-6 btn-right">
            <div class="float-right">
                <a class="btn btn-secondary btn-fw" href="{{ route('admin.member.index', updateUrlParams()) }}">{{ trans('core::core.buttons.back') }}</a>
                <a class="btn btn-secondary btn-fw" href="{{ route('admin.member.import.sample', updateUrlParams()) }}">{{ trans('member::import.sample') }}</a>
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
<div class="card card-info card-outline">
    <div class="card-body">
        @if ($rows === null)
            <p>{{ trans('member::import.intro') }}</p>
            <p class="text-muted">{{ trans('member::import.notes') }}</p>
            {{ formStart(null, 'POST', 'admin.member.import.preview', updateUrlParams()) }}
            <div class="form-group">
                <label for="file">{{ trans('member::import.file') }}</label>
                <input type="file" name="file" id="file" class="form-control-file" accept=".xlsx,.csv" required>
                @error('file')<label class="error">{{ $message }}</label>@enderror
            </div>
            <div class="form-group">
                <label class="d-block"><input type="checkbox" name="update_existing" value="1" @checked($updateExisting)> {{ trans('member::import.update_existing') }}</label>
            </div>
            <button type="submit" class="btn btn-primary">{{ trans('member::import.preview') }}</button>
            {{ formEnd() }}
        @else
            @php $counts = collect($rows)->countBy('status'); @endphp
            <p>
                <span class="badge badge-success">{{ trans('member::import.create') }}: {{ $counts->get('create', 0) }}</span>
                @if ($updateExisting)
                    <span class="badge badge-info">{{ trans('member::import.update') }}: {{ $counts->get('update', 0) }}</span>
                    <span class="badge badge-light">{{ trans('member::import.unchanged') }}: {{ $counts->get('unchanged', 0) }}</span>
                @endif
                <span class="badge badge-secondary">{{ trans('member::import.skip') }}: {{ $counts->get('skip', 0) }}</span>
                <span class="badge badge-danger">{{ trans('member::import.fail') }}: {{ $counts->get('fail', 0) }}</span>
            </p>
            <div class="table-responsive" style="max-height:480px">
                <table class="table table-bordered table-sm">
                    <tr>
                        <th>{{ trans('member::import.line') }}</th>
                        <th>{{ trans('member::member.labels.name') }}</th>
                        <th>{{ trans('member::member.labels.email') }}</th>
                        <th>{{ trans('member::member.labels.family') }}</th>
                        <th>{{ trans('member::import.result') }}</th>
                        <th>{{ trans('member::import.'.($updateExisting ? 'changes' : 'problem')) }}</th>
                    </tr>
                    @forelse ($rows as $row)
                        <tr class="{{ ['create' => '', 'update' => 'table-info', 'unchanged' => '', 'skip' => 'table-secondary', 'fail' => 'table-danger'][$row['status']] }}">
                            <td>{{ $row['line'] }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['email'] }}</td>
                            <td>{{ count($row['family']) }}</td>
                            <td>{{ trans('member::import.'.$row['status']) }}</td>
                            <td>
                                @foreach ($row['changes'] as $change)
                                    <div>{{ $change }}</div>
                                @endforeach
                                {{ implode(' ', $row['errors']) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">{{ trans('member::import.empty') }}</td></tr>
                    @endforelse
                </table>
            </div>
            <div class="d-flex">
                @if ($counts->get('create', 0) + $counts->get('update', 0) > 0)
                    {{ formStart(null, 'POST', 'admin.member.import.run', updateUrlParams()) }}
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="update_existing" value="{{ $updateExisting ? 1 : 0 }}">
                    <label class="d-block"><input type="checkbox" name="send_password_links" value="1"> {{ trans('member::import.send_password_links') }}</label>
                    <button type="submit" class="btn btn-primary mr-2">{{ $updateExisting
                        ? trans('member::import.confirm_with_updates', ['create' => $counts->get('create', 0), 'update' => $counts->get('update', 0)])
                        : trans('member::import.confirm', ['count' => $counts->get('create', 0)]) }}</button>
                    {{ formEnd() }}
                @endif
                <a class="btn btn-secondary" href="{{ route('admin.member.import', updateUrlParams()) }}">{{ trans('member::import.cancel') }}</a>
            </div>
        @endif
    </div>
</div>
@stop
