{{ normalText('bulletin[title]', 'website::bulletin.labels.title', $errors, $model->title ?? null, ['class' => 'form-control required', 'maxlength' => 255]) }}
{{ normalSelect('bulletin[type]', 'website::bulletin.labels.type', $errors, collect(config('website.bulletin_types'))->mapWithKeys(fn ($key, $id) => [$id => trans('website::bulletin.types.'.$key)])->all(), $model->type ?? 1, ['class' => 'custom-select required']) }}
{{ normalText('bulletin[subtitle]', 'website::bulletin.labels.subtitle', $errors, $model->subtitle ?? null, ['class' => 'form-control', 'maxlength' => 255]) }}
<div class="form-group req">
    <label for="bulletin_file">{{ trans('website::bulletin.labels.file') }}@if (! $model)<span class="asterisk"> *</span>@endif</label>
    {{ normalFile('bulletin[file]', 'website::bulletin.labels.file', $errors, ['class' => 'form-control-file', 'id' => 'bulletin_file', 'accept' => 'application/pdf']) }}
    @error('bulletin.file')<label class="error">{{ $message }}</label>@enderror
    <small class="form-text text-muted">{{ trans('website::bulletin.help.file') }} (max {{ round((int) settings('website', 'pdf_max_kb', config('website.pdf_max_kb_default')) / 1024, 1) }} MB)</small>
    @if ($model && $model->file_url)
        <small class="form-text"><a href="{{ $model->file_url }}" target="_blank" rel="noopener">{{ basename($model->file) }}</a> · {{ $model->file_size_human }}</small>
    @endif
</div>
{{ normalText('bulletin[publish_date]', 'website::bulletin.labels.publish_date', $errors, optional($model->publish_date ?? null)->format('d-m-Y'), ['class' => 'form-control jquery-datepicker required']) }}
{{ normalSelect('bulletin[show_on_home]', 'website::bulletin.labels.show_on_home', $errors, $yesNoOptions, $model->show_on_home ?? config('core.yes'), ['class' => 'custom-select required']) }}
{{ normalNumber('bulletin[sort_order]', 'website::bulletin.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('bulletin[status]', 'website::bulletin.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}
