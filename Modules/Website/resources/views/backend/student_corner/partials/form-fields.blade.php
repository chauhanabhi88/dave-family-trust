{{ normalText('student_corner[student_name]', 'website::student_corner.labels.student_name', $errors, $model->student_name ?? null, ['class' => 'form-control required', 'maxlength' => 150]) }}
<div class="form-group req">
    <label for="student_corner_photo">{{ trans('website::student_corner.labels.photo') }}@if (! $model)<span class="asterisk"> *</span>@endif</label>
    {{ normalFile('student_corner[photo]', 'website::student_corner.labels.photo', $errors, ['class' => 'form-control-file', 'id' => 'student_corner_photo', 'accept' => 'image/jpeg,image/png,image/webp']) }}
    @error('student_corner.photo')<label class="error">{{ $message }}</label>@enderror
    <small class="form-text text-muted">{{ trans('website::student_corner.help.photo') }}</small>
    @if ($model && $model->thumb_url)
        <img class="mt-2" src="{{ $model->thumb_url }}" alt="" width="100" height="120" style="object-fit:cover">
    @endif
</div>
{{ normalSelect('student_corner[category]', 'website::student_corner.labels.category', $errors, collect(config('website.achievement_categories'))->mapWithKeys(fn ($key, $id) => [$id => trans('website::student_corner.categories.'.$key)])->all(), $model->category ?? 1, ['class' => 'custom-select required']) }}
{{ normalText('student_corner[achievement]', 'website::student_corner.labels.achievement', $errors, $model->achievement ?? null, ['class' => 'form-control required', 'maxlength' => 200]) }}
{{ normalText('student_corner[award]', 'website::student_corner.labels.award', $errors, $model->award ?? null, ['class' => 'form-control', 'maxlength' => 100]) }}
{{ normalText('student_corner[event_name]', 'website::student_corner.labels.event_name', $errors, $model->event_name ?? null, ['class' => 'form-control', 'maxlength' => 150]) }}
{{ normalText('student_corner[class_or_course]', 'website::student_corner.labels.class_or_course', $errors, $model->class_or_course ?? null, ['class' => 'form-control', 'maxlength' => 100]) }}
{{ normalText('student_corner[institution]', 'website::student_corner.labels.institution', $errors, $model->institution ?? null, ['class' => 'form-control', 'maxlength' => 150]) }}
{{ normalText('student_corner[parent_name]', 'website::student_corner.labels.parent_name', $errors, $model->parent_name ?? null, ['class' => 'form-control', 'maxlength' => 150]) }}
{{ normalNumber('student_corner[customer_id]', 'website::student_corner.labels.customer_id', $errors, $model->customer_id ?? null, 1, null, null, ['class' => 'form-control']) }}
{{ normalText('student_corner[city]', 'website::student_corner.labels.city', $errors, $model->city ?? null, ['class' => 'form-control', 'maxlength' => 100]) }}
{{ normalText('student_corner[achievement_date]', 'website::student_corner.labels.achievement_date', $errors, optional($model->achievement_date ?? null)->format('d-m-Y'), ['class' => 'form-control jquery-datepicker required']) }}
{{ normalTextarea('student_corner[description]', 'website::student_corner.labels.description', $errors, $model->description ?? null, ['class' => 'form-control', 'rows' => 4]) }}
{{ normalSelect('student_corner[guardian_consent]', 'website::student_corner.labels.guardian_consent_label', $errors, $yesNoOptions, $model->guardian_consent ?? config('core.no'), ['class' => 'custom-select']) }}
<small class="form-text text-muted mb-3">{{ trans('website::student_corner.help.guardian_consent') }}
    @if ($model && $model->consent_recorded_at) Recorded {{ $model->consent_recorded_at->format('d-m-Y H:i') }}. @endif</small>
{{ normalSelect('student_corner[show_on_home]', 'website::student_corner.labels.show_on_home', $errors, $yesNoOptions, $model->show_on_home ?? config('core.yes'), ['class' => 'custom-select required']) }}
{{ normalNumber('student_corner[sort_order]', 'website::student_corner.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('student_corner[status]', 'website::student_corner.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}
