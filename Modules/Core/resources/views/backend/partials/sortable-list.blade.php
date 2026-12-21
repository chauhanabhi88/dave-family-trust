{{--
    Shared drag-and-drop ordering list.
    Params: $items (collection, not paginated), $labelField, $imageField (optional: attribute holding a ready image URL),
            $saveRoute (POST url), $backRoute (url)
--}}
@php($imageField = $imageField ?? null)
<div class="card sortable-list-card">
    <div class="card-body">
        <p class="text-muted">{{ trans('core::core.labels.reorder_hint') }}</p>
        <ul id="sortable-list" class="list-group" data-save-url="{{ $saveRoute }}">
            @foreach ($items as $item)
                <li class="list-group-item d-flex align-items-center" data-id="{{ $item->getKey() }}" style="cursor: move;">
                    <span class="mr-3">&#9776;</span>
                    @if ($imageField && $item->{$imageField})
                        <img src="{{ $item->{$imageField} }}" alt="" height="40" class="mr-3">
                    @endif
                    <span>{{ $item->{$labelField} }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">
            <button type="button" id="sortable-list-save" class="btn btn-primary">{{ trans('core::core.buttons.save_order') }}</button>
            <a href="{{ $backRoute }}" class="btn btn-secondary">{{ trans('core::core.buttons.back') }}</a>
            <span id="sortable-list-status" class="ml-3" role="status"></span>
        </div>
    </div>
</div>
@push('js-stack')
    <script>
        window.sortableListMessages = {
            saved: @json(trans('core::core.messages.reorder_saved')),
            failed: @json(trans('core::core.messages.reorder_failed'))
        };
    </script>
    <script src="{{ asset('modules/core/js/backend/sortable-list.js') }}"></script>
@endpush
