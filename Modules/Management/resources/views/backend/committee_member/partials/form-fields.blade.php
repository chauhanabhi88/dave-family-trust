{{ normalSelect('committee_member[committee_id]', 'management::committee_member.labels.committee_id', $errors, ['' => ' -- '.trans('core::core.labels.select').' -- '] + $committeeOptions, $selectedCommittee, ['class' => 'custom-select required']) }}
{{ normalText('committee_member[name]', 'management::committee_member.labels.name', $errors, $model->name ?? null, ['class' => 'form-control required', 'maxlength' => 255]) }}
{{ normalText('committee_member[role]', 'management::committee_member.labels.role', $errors, $model->role ?? 'Member', ['class' => 'form-control required', 'maxlength' => 100, 'placeholder' => trans('management::committee_member.help.role')]) }}
{{ normalText('committee_member[mobile]', 'management::committee_member.labels.mobile', $errors, $model->mobile ?? null, ['class' => 'form-control', 'maxlength' => 20]) }}
@include('management::backend.partials.photo-field')
{{ normalNumber('committee_member[sort_order]', 'management::committee_member.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('committee_member[status]', 'management::committee_member.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}
