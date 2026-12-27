<tr>
    <td>
        <input type="hidden" name="family[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}">
        <input type="text" name="family[{{ $index }}][name]" value="{{ $row['name'] ?? '' }}" class="form-control" maxlength="150">
    </td>
    <td>
        <select name="family[{{ $index }}][relationship]" class="custom-select">
            <option value="">{{ trans('member::member.form.select') }}</option>
            @foreach (\Modules\Member\Models\MemberFamily::relationshipOptions() as $code => $label)
                <option value="{{ $code }}" @selected(($row['relationship'] ?? '') === $code)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="text" name="family[{{ $index }}][date_of_birth]" value="{{ $row['date_of_birth'] ?? '' }}" class="form-control family-date" autocomplete="off"></td>
    <td>
        <select name="family[{{ $index }}][marital_status]" class="custom-select" aria-label="{{ trans('member::member.labels.marital_status') }}">
            <option value="">{{ trans('member::member.form.select') }}</option>
            @foreach (\Modules\Member\Models\MemberFamily::maritalStatusOptions() as $key => $label)
                <option value="{{ $key }}" @selected((string) ($row['marital_status'] ?? '') === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="text" name="family[{{ $index }}][education]" value="{{ $row['education'] ?? '' }}" class="form-control" maxlength="150" aria-label="{{ trans('member::member.labels.education') }}"></td>
    <td><input type="text" name="family[{{ $index }}][occupation]" value="{{ $row['occupation'] ?? '' }}" class="form-control" maxlength="150" aria-label="{{ trans('member::member.labels.occupation') }}"></td>
    <td>
        @if (! empty($row['thumb']))
            <img src="{{ $row['thumb'] }}" alt="" width="48" height="48" style="object-fit:cover">
        @endif
        <input type="file" name="family[{{ $index }}][photo]" class="form-control-file" accept="image/jpeg,image/png,image/webp">
    </td>
    <td class="text-center"><input type="checkbox" name="family[{{ $index }}][_delete]" value="1" aria-label="{{ trans('member::member.form.remove_family') }}"></td>
</tr>
