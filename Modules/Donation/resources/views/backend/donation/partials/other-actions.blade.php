<div class="card">
    <div class="card-body">
        @if ($donation->isVerified())
            <a href="{{ $route('receipt') }}" target="_blank" rel="noopener" class="btn btn-primary"><i class="fas fa-file-pdf mr-1"></i>{{ trans('donation::donation.buttons.view_receipt') }}</a>
            @can('admin.donation.resend_receipt')
                <form method="POST" action="{{ $route('resend_receipt') }}" class="d-inline donation-action">
                    @csrf
                    <button type="submit" class="btn btn-secondary">{{ trans('donation::donation.buttons.resend_receipt') }}</button>
                </form>
            @endcan
        @endif

        @if ($donation->story)
            @can('admin.donor_story.edit')
                <a href="{{ route('admin.donor_story.edit', updateUrlParams([$donation->story->id])) }}" class="btn btn-secondary">{{ trans('donation::donation.buttons.edit_story') }}</a>
            @endcan
        @elseif ($donation->canHaveStory())
            @can('admin.donor_story.create')
                <form method="POST" action="{{ $route('create_story') }}" class="d-inline donation-action">
                    @csrf
                    <button type="submit" class="btn btn-secondary">{{ trans('donation::donation.buttons.create_story') }}</button>
                </form>
            @endcan
        @endif

        @if ($donation->isVerified())
            @can('admin.donation.refund')
                <hr>
                <h6>{{ trans('donation::donation.view.refund_heading') }}</h6>
                <p class="text-muted small">{{ trans('donation::donation.view.refund_hint') }}</p>
                <form method="POST" action="{{ $route('refund') }}" class="donation-action">
                    @csrf
                    <div class="input-group">
                        <input type="text" name="note" class="form-control" maxlength="255" required aria-label="{{ $label('refund_note') }}" placeholder="{{ $label('refund_note') }}">
                        <div class="input-group-append"><button type="submit" class="btn btn-warning">{{ trans('donation::donation.buttons.mark_refunded') }}</button></div>
                    </div>
                    @error('note', 'refund')<span class="text-danger small">{{ $message }}</span>@enderror
                </form>
            @endcan
        @endif
    </div>
</div>
