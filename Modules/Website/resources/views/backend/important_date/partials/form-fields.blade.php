{{ normalText('important_date[date_label]', 'website::important_date.labels.date_label', $errors, $model->date_label ?? null, ['class' => 'form-control required', 'maxlength' => 100]) }}
<small class="form-text text-muted mb-3">{{ trans('website::important_date.help.date_label') }}</small>
{{ normalText('important_date[title]', 'website::important_date.labels.title', $errors, $model->title ?? null, ['class' => 'form-control required', 'maxlength' => 255]) }}
{{ normalTextarea('important_date[description]', 'website::important_date.labels.description', $errors, $model->description ?? null, ['class' => 'form-control', 'rows' => 4]) }}
{{ normalText('important_date[event_date]', 'website::important_date.labels.event_date', $errors, optional($model->event_date ?? null)->format('d-m-Y'), ['class' => 'form-control jquery-datepicker']) }}
<small class="form-text text-muted mb-3">{{ trans('website::important_date.help.event_date') }}</small>
{{ normalNumber('important_date[sort_order]', 'website::important_date.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('important_date[status]', 'website::important_date.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}
