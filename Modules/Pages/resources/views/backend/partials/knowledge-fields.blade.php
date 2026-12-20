@php
    $current = ($page ?? null) instanceof \Modules\Pages\Models\Pages ? $page : null;
    $typeValue = old('page_type', $current?->page_type ?? \Modules\Pages\Models\Pages::TYPE_GENERAL);
    $pdfMaxMb = round((int) settings('website', 'pdf_max_kb', 10240) / 1024);
@endphp
<div class="row">
    <div class="col-md-6 col-sm-12">
        <div class="form-group">
            <label for="page_type">{{ trans('pages::pages.labels.page_type') }} *</label>
            <select name="page_type" id="page_type" class="form-control custom-select">
                @foreach (config('pages.page_types') as $id => $key)
                    <option value="{{ $id }}" @selected((int) $typeValue === $id)>{{ trans('pages::pages.types.'.$key) }}</option>
                @endforeach
            </select>
            <small class="form-text text-muted">{{ trans('pages::pages.help.page_type') }}</small>
            {!! $errors->first('page_type', '<label class="error">:message</label>') !!}
        </div>
    </div>
    <div class="col-md-6 col-sm-12">
        <div class="form-group">
            <label for="sort_order">{{ trans('pages::pages.labels.sort_order') }}</label>
            <input type="number" name="sort_order" id="sort_order" min="0" class="form-control" value="{{ old('sort_order', $current?->sort_order ?? 0) }}">
            {!! $errors->first('sort_order', '<label class="error">:message</label>') !!}
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md col-sm-12" id="show-in-menu-group">
        <div class="form-group">
            <label for="show_in_menu">{{ trans('pages::pages.labels.show_in_menu') }}</label>
            <select name="show_in_menu" id="show_in_menu" class="form-control custom-select">
                <option value="1" @selected((int) old('show_in_menu', $current?->show_in_menu ?? 2) === 1)>{{ trans('pages::pages.labels.yes') }}</option>
                <option value="2" @selected((int) old('show_in_menu', $current?->show_in_menu ?? 2) === 2)>{{ trans('pages::pages.labels.no') }}</option>
            </select>
        </div>
    </div>
    <div class="col-md col-sm-12">
        <div class="form-group">
            <label for="show_in_quick_links">{{ trans('pages::pages.labels.show_in_quick_links') }}</label>
            <select name="show_in_quick_links" id="show_in_quick_links" class="form-control custom-select">
                <option value="1" @selected((int) old('show_in_quick_links', $current?->show_in_quick_links ?? 2) === 1)>{{ trans('pages::pages.labels.yes') }}</option>
                <option value="2" @selected((int) old('show_in_quick_links', $current?->show_in_quick_links ?? 2) === 2)>{{ trans('pages::pages.labels.no') }}</option>
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 col-sm-12">
        <div class="form-group">
            <label for="pdf_file">{{ trans('pages::pages.labels.pdf_file') }}</label>
            <input type="file" name="pdf_file" id="pdf_file" class="form-control-file" accept=".pdf,application/pdf">
            <small class="form-text text-muted">{{ trans('pages::pages.help.pdf_file', ['size' => $pdfMaxMb]) }}</small>
            {!! $errors->first('pdf_file', '<label class="error">:message</label>') !!}
            @if ($current?->pdf_file)
                <p class="mt-2 mb-1">
                    {{ trans('pages::pages.labels.current_pdf') }}:
                    <a href="{{ $current->pdf_url }}" target="_blank" rel="noopener">{{ basename($current->pdf_file) }}</a>
                    ({{ human_filesize((int) $current->pdf_size) }})
                </p>
                <label class="mb-0"><input type="checkbox" name="remove_pdf" value="1"> {{ trans('pages::pages.labels.remove_pdf') }}</label>
            @endif
        </div>
    </div>
    <div class="col-md-6 col-sm-12">
        <div class="form-group">
            <label for="pdf_label">{{ trans('pages::pages.labels.pdf_label') }}</label>
            <input type="text" name="pdf_label" id="pdf_label" maxlength="60" class="form-control" value="{{ old('pdf_label', $current?->pdf_label) }}" placeholder="{{ trans('pages::pages.labels.pdf_label_placeholder') }}">
            {!! $errors->first('pdf_label', '<label class="error">:message</label>') !!}
        </div>
    </div>
</div>

<div class="form-group">
    <label for="share_image">{{ trans('pages::pages.labels.share_image') }}</label>
    <input type="file" name="share_image" id="share_image" class="form-control-file" accept="image/jpeg,image/png,image/webp">
    <small class="form-text text-muted">{{ trans('pages::pages.help.share_image') }}</small>
    {!! $errors->first('share_image', '<label class="error">:message</label>') !!}
    @if ($current?->share_image)
        <p class="mt-2 mb-1"><img src="{{ $current->share_image_url }}" alt="" height="80"></p>
        <label class="mb-0"><input type="checkbox" name="remove_share_image" value="1"> {{ trans('pages::pages.labels.remove_share_image') }}</label>
    @endif
</div>

<script>
    (function () {
        var type = document.getElementById('page_type');
        var group = document.getElementById('show-in-menu-group');
        function toggle() { group.style.display = type.value === '{{ \Modules\Pages\Models\Pages::TYPE_KNOWLEDGE }}' ? '' : 'none'; }
        type.addEventListener('change', toggle);
        toggle();
    })();
</script>
