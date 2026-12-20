@extends('theme::layouts.backend.master')

@section('title')
{{ trans("contact::suggestion.titles.view_suggestion") }} {{wordWrapper($suggestion->name, true)}}
@endsection

@section('content-header')
<div class="card">
  <div class="card-body">
    <div class="page-title-header row d-none d-sm-flex">
      <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-6">
          <h4 class="page-title">{{ trans("contact::suggestion.titles.view_suggestion") }} {{wordWrapper($suggestion->name, true)}}</h4>
        </div>
        <div class="col-sm-6 btn-right">
          <div class="float-right">
            <button type="button" class="btn btn-info" onclick="setLocation('{{ route('admin.suggestion.index',updateUrlParams()) }}')">Back</button>
          </div>
        </div>
      </div>
    </div>
    @stop

    @section('content')
    <div class="row">
      <div class="col-12">
        <div id="collection">
       
          {{ normalText("contact[name]","contact::contact.labels.name", $errors,$suggestion->name,['readonly'=>'readonly' ])}}

          {{ normalInputOfType("email","contact[email]",  "contact::contact.labels.email",  $errors,$suggestion->email, ['readonly'=>'readonly' ])}}

          {{ normalText("contact[contact_number]", "contact::contact.labels.contact_number", $errors,$suggestion->contact_number,['readonly'=>'readonly' ])}}

          {{ normalTextarea("contact[content]","contact::contact.labels.content", $errors,$suggestion->content,['readonly'=>'readonly' ])}}

          <p class="text-muted mt-3">
            {{ trans('contact::contact.labels.received_at') }}: {{ getFormatedDate($suggestion->created_at, getGridDateFormat()) }}
            @if($suggestion->ip_address) &middot; {{ trans('contact::contact.labels.ip_address') }}: {{ $suggestion->ip_address }} @endif
            @if($suggestion->read_at) &middot; {{ trans('contact::contact.labels.read_at') }}: {{ getFormatedDate($suggestion->read_at, getGridDateFormat()) }} @endif
          </p>
        </div>
      </div>
    </div>
  </div>
</div>


@stop

@push('js-stack')

@endpush