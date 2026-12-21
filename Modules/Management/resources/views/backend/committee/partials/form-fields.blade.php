{{ normalText('committee[name]', 'management::committee.labels.name', $errors, $model->name ?? null, ['class' => 'form-control required', 'maxlength' => 255, 'data-slug' => 'source']) }}
{{ normalText('committee[slug]', 'management::committee.labels.slug', $errors, $model->slug ?? null, ['class' => 'form-control required', 'maxlength' => 191, 'data-slug' => 'target']) }}
<small class="form-text text-muted mb-3">{{ trans('management::committee.help.slug') }}</small>
{{ normalTextarea('committee[description]', 'management::committee.labels.description', $errors, $model->description ?? null, ['class' => 'form-control formated-textarea', 'id' => 'committee_description']) }}
{{ normalText('committee[meta_title]', 'management::committee.labels.meta_title', $errors, $model->meta_title ?? null, ['class' => 'form-control', 'maxlength' => 255]) }}
{{ normalText('committee[meta_description]', 'management::committee.labels.meta_description', $errors, $model->meta_description ?? null, ['class' => 'form-control', 'maxlength' => 255]) }}
{{ normalNumber('committee[sort_order]', 'management::committee.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('committee[status]', 'management::committee.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}

{{-- The slug follows the name only while the committee is new: changing it later breaks links. --}}
@if (! $model)
    @push('js-stack')
    <script type="text/javascript">
        jQuery(function () {
            jQuery('[data-slug="source"]').each(function () {
                jQuery(this).slug();
            });
        });
    </script>
    @endpush
@endif
