<div class="form-group">
    <label for="{{ $entity }}_photo">{{ trans("management::{$entity}.labels.photo") }}</label>
    {{ normalFile("{$entity}[photo]", "management::{$entity}.labels.photo", $errors, ['class' => 'form-control-file', 'id' => "{$entity}_photo", 'accept' => 'image/jpeg,image/png,image/webp']) }}
    @error("{$entity}.photo")<label class="error">{{ $message }}</label>@enderror
    <small class="form-text text-muted">{{ trans('management::frontend.help.photo') }}</small>
    @if ($model && $model->thumb_url)
        <div class="mt-2 d-flex align-items-center">
            <img src="{{ $model->thumb_url }}" alt="" width="100" height="100" style="object-fit:cover">
            <label class="ml-3 mb-0"><input type="checkbox" name="{{ $entity }}[remove_photo]" value="1"> {{ trans('management::frontend.help.remove_photo') }}</label>
        </div>
    @endif
</div>
