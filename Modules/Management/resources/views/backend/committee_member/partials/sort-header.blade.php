<form method="GET" action="{{ route('admin.committee_member.sort', updateUrlParams()) }}" class="form-group">
    <label for="sort_committee_id">{{ trans('management::committee_member.labels.committee_id') }}</label>
    <select name="committee_id" id="sort_committee_id" class="custom-select" onchange="this.form.submit()">
        <option value="">-- {{ trans('core::core.labels.select') }} --</option>
        @foreach ($committeeOptions as $id => $name)
            <option value="{{ $id }}" @selected($selectedCommittee === $id)>{{ $name }}</option>
        @endforeach
    </select>
    <small class="form-text text-muted">{{ trans('management::committee_member.help.sort') }}</small>
</form>
