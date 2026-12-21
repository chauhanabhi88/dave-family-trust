{{ normalText('trustee[name]', 'management::trustee.labels.name', $errors, $model->name ?? null, ['class' => 'form-control required', 'maxlength' => 255]) }}
{{ normalText('trustee[designation]', 'management::trustee.labels.designation', $errors, $model->designation ?? null, ['class' => 'form-control required', 'maxlength' => 255, 'placeholder' => trans('management::trustee.help.designation')]) }}
{{ normalText('trustee[mobile]', 'management::trustee.labels.mobile', $errors, $model->mobile ?? null, ['class' => 'form-control', 'maxlength' => 20]) }}
@include('management::backend.partials.photo-field')
{{ normalSelect('trustee[show_on_home]', 'management::trustee.labels.show_on_home', $errors, $yesNoOptions, $model->show_on_home ?? config('core.no'), ['class' => 'custom-select required']) }}
<small class="form-text text-muted mb-3">{{ trans('management::trustee.help.show_on_home') }}</small>
{{ normalNumber('trustee[sort_order]', 'management::trustee.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('trustee[status]', 'management::trustee.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}
