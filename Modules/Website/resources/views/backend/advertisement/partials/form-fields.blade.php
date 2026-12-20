{{ normalText('advertisement[title]', 'website::advertisement.labels.title', $errors, $model->title ?? null, ['class' => 'form-control required', 'maxlength' => 255]) }}
<small class="form-text text-muted mb-3">{{ trans('website::advertisement.help.title') }}</small>
{{ normalText('advertisement[advertiser_name]', 'website::advertisement.labels.advertiser_name', $errors, $model->advertiser_name ?? null, ['class' => 'form-control', 'maxlength' => 150]) }}
<div class="form-group req">
    <label for="advertisement_image">{{ trans('website::advertisement.labels.image') }}@if (! $model)<span class="asterisk"> *</span>@endif</label>
    {{ normalFile('advertisement[image]', 'website::advertisement.labels.image', $errors, ['class' => 'form-control-file', 'id' => 'advertisement_image', 'accept' => 'image/jpeg,image/png,image/webp']) }}
    @error('advertisement.image')<label class="error">{{ $message }}</label>@enderror
    <small class="form-text text-muted">{{ trans('website::advertisement.help.image') }}</small>
    @if ($model && $model->thumb_url)
        <div class="mt-2" style="width:150px;aspect-ratio:5/6;background:#F9FAFB;border:1px solid #E4E7EC"><img src="{{ $model->thumb_url }}" alt="" style="width:100%;height:100%;object-fit:contain"></div>
    @endif
</div>
{{ normalText('advertisement[link_url]', 'website::advertisement.labels.link_url', $errors, $model->link_url ?? null, ['class' => 'form-control', 'maxlength' => 255]) }}
<small class="form-text text-muted mb-3">{{ trans('website::advertisement.help.link_url') }}</small>
{{ normalText('advertisement[start_date]', 'website::advertisement.labels.start_date', $errors, optional($model->start_date ?? null)->format('d-m-Y'), ['class' => 'form-control jquery-datepicker required']) }}
{{ normalText('advertisement[end_date]', 'website::advertisement.labels.end_date', $errors, optional($model->end_date ?? null)->format('d-m-Y'), ['class' => 'form-control jquery-datepicker required']) }}
<small class="form-text text-muted mb-3">{{ trans('website::advertisement.help.dates') }}</small>
{{ normalNumber('advertisement[sort_order]', 'website::advertisement.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('advertisement[status]', 'website::advertisement.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}
