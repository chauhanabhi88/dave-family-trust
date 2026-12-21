@can('admin.committee_member.index')
    <button type="button" onclick="setLocation('{{ route('admin.committee.members', updateUrlParams([$model->id])) }}');" class="btn"><span data-placement="right" data-toggle="tooltip" title="{{ trans('management::committee.labels.members') }}"><i class="fas fa-users"></i></span></button>
@endcan
