{{ normalText('past_chairman[name]', 'management::past_chairman.labels.name', $errors, $model->name ?? null, ['class' => 'form-control required', 'maxlength' => 255]) }}
{{ normalText('past_chairman[designation]', 'management::past_chairman.labels.designation', $errors, $model->designation ?? null, ['class' => 'form-control required', 'maxlength' => 255, 'placeholder' => trans('management::past_chairman.help.designation')]) }}
{{ normalText('past_chairman[mobile]', 'management::past_chairman.labels.mobile', $errors, $model->mobile ?? null, ['class' => 'form-control', 'maxlength' => 20]) }}
@include('management::backend.partials.photo-field')
{{ normalNumber('past_chairman[sort_order]', 'management::past_chairman.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('past_chairman[status]', 'management::past_chairman.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}
