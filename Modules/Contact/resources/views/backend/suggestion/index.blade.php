@extends('theme::layouts.backend.master')

@section('title')
{{ trans("contact::suggestion.titles.suggestion_list") }}
@endsection

@section('content-header')
<div class="card">
  <div class="card-body">
    <div class="page-title-header row d-none d-sm-flex">
      <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-6">
          <h4 class="page-title">{{ trans("contact::suggestion.titles.suggestions") }}</h4>
        </div>
        <div class="col-sm-6 btn-right">
          <div class="float-right">
              @include('core::partials.grid-panel-toggles')
            @can('admin.suggestion.mark_read')
            <button type="button" class="btn btn-secondary btn-fw js-mark-read" data-read="1">{{ trans('contact::contact.labels.mark_read') }}</button>
            <button type="button" class="btn btn-secondary btn-fw js-mark-read" data-read="2">{{ trans('contact::contact.labels.mark_unread') }}</button>
            @endcan
            @can('admin.suggestion.mass_delete')
            <button type="button" class="btn btn-danger btn-fw" id="mass-delete" data-message="{{ trans('core::core.modal.mass-delete-confirmation-message') }}" data-action-target="{{ route('admin.suggestion.mass_delete', updateUrlParams()) }}">{{ trans('core::core.buttons.delete') }}</button>
            @endcan
            @can('admin.suggestion.export')
            <button type="button" class="btn btn-info btn-fw" id="export">{{ trans("contact::contact.buttons.export") }} </button>
            @endcan
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->
    @stop

    @section('content')
    <!-- /row -->
    <div class="row">
      <div class="col-12">
        <div id="collection">
          @include('contact::backend.suggestion.partials.grid')
        </div>
      </div>
    </div>
  </div>
</div>

@include('core::partials.delete-modal')

@stop

@push('js-stack')
<script type="text/javascript">
  jQuery(document).ready(function() {
    jQuery("#export").click(function() {
      $("#search_frm").attr("action", "{{ route('admin.suggestion.export',updateUrlParams()) }}");

      $("#search_frm").submit();
      $("#search_frm").attr("action", "{{ route('admin.suggestion.filters',updateUrlParams()) }}");
    });

  });
</script>
@endpush

@push('js-stack')
<script type="text/javascript">
    jQuery(function () {
        jQuery('.js-mark-read').on('click', function () {
            var ids = jQuery('.select-item:checked').map(function () { return jQuery(this).data('id'); }).get();
            if (!ids.length) { return; }
            jQuery.post('{{ route("admin.suggestion.mark_read", updateUrlParams()) }}', { ids: ids, read: jQuery(this).data('read'), _token: '{{ csrf_token() }}' })
                .done(function () { window.location.reload(); });
        });
    });
</script>
@endpush
