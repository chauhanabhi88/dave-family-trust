@php
    $yes = config('core.yes');
    $yesNo = [config('core.no') => trans('core::core.labels.no'), $yes => trans('core::core.labels.yes')];
    $label = fn (string $key) => 'donation::donor_story.labels.'.$key;
    $noAmountConsent = $fromDonation && $model->donation?->consent_show_amount !== (int) $yes;
@endphp

@if ($fromDonation)
    <div class="alert alert-info">
        {{ trans('donation::donor_story.help.from_donation') }}
        @can('admin.donation.view')
            <a class="alert-link" href="{{ route('admin.donation.view', updateUrlParams([$model->donation_id])) }}">{{ trans('donation::donor_story.help.view_donation') }}</a>
        @endcan
    </div>
@else
    <div class="alert alert-info">{{ trans('donation::donor_story.help.offline') }}</div>
@endif

{{ normalText('donor_story[donor_name]', $label('donor_name'), $errors, $model->donor_name ?? null, ['class' => 'form-control required', 'maxlength' => 150]) }}
{{ normalText('donor_story[city]', $label('city'), $errors, $model->city ?? null, ['class' => 'form-control', 'maxlength' => 100]) }}

<div class="form-group">
    <label for="story_photo">{{ trans($label('photo')) }}</label>
    <div class="d-flex align-items-start">
        {{-- The same centre crop the server makes. --}}
        <img id="story-photo-preview" src="{{ $model?->thumb_url }}" alt="" class="border rounded mr-3 {{ $model?->thumb_url ? '' : 'd-none' }}" style="width:150px;height:180px;object-fit:cover">
        <div>
            <input type="file" name="photo" id="story_photo" class="form-control-file" accept="image/jpeg,image/png,image/webp">
            <small class="form-text text-muted">{{ trans('donation::donor_story.help.photo') }}</small>
            @if ($model?->photo)
                <div class="custom-control custom-checkbox mt-2">
                    <input type="checkbox" class="custom-control-input" name="remove_photo" id="remove_photo" value="1">
                    <label class="custom-control-label" for="remove_photo">{{ trans($label('remove_photo')) }}</label>
                </div>
            @endif
            @error('photo')<label class="error d-block">{{ $message }}</label>@enderror
        </div>
    </div>
</div>

{{ normalText('donor_story[purpose]', $label('purpose'), $errors, $model->purpose ?? null, ['class' => 'form-control', 'maxlength' => 150]) }}

<div class="form-group">
    <label for="donor_story_story">{{ trans($label('story')) }}</label>
    <textarea name="donor_story[story]" id="donor_story_story" class="form-control" rows="4" maxlength="500">{{ old('donor_story.story', $model->story ?? '') }}</textarea>
    <small class="form-text text-muted"><span id="story-left"></span> {{ trans('donation::donor_story.help.characters_left') }}</small>
    @error('donor_story.story')<label class="error">{{ $message }}</label>@enderror
</div>

@if ($fromDonation)
    <div class="form-row">
        <div class="form-group col-md-6">
            <label>{{ trans($label('donation_date')) }}</label>
            <input type="text" class="form-control" value="{{ $model->donation_date?->format('d-m-Y') }}" readonly>
        </div>
        <div class="form-group col-md-6">
            <label>{{ trans($label('amount')) }}</label>
            <input type="text" class="form-control" value="{{ $model->amount !== null ? format_inr((float) $model->amount) : '' }}" readonly>
        </div>
    </div>
@else
    {{ normalText('donor_story[donation_date]', $label('donation_date'), $errors, $model?->donation_date?->format('d-m-Y'), ['class' => 'form-control jquery-datepicker', 'autocomplete' => 'off']) }}
    <div class="form-group">
        <label for="donor_story_amount">{{ trans($label('amount')) }}</label>
        <input type="number" name="donor_story[amount]" id="donor_story_amount" class="form-control" min="0" step="0.01" value="{{ old('donor_story.amount', $model->amount ?? '') }}">
        @error('donor_story.amount')<label class="error">{{ $message }}</label>@enderror
    </div>
@endif

{{ normalSelect('donor_story[show_amount]', $label('show_amount'), $errors, $yesNo, $model->show_amount ?? config('core.no'), ['class' => 'custom-select']) }}
@if ($noAmountConsent)
    <small class="form-text text-muted mb-3">{{ trans('donation::donor_story.help.show_amount_locked') }}</small>
@endif
{{ normalSelect('donor_story[is_featured]', $label('is_featured'), $errors, $yesNo, $model->is_featured ?? config('core.no'), ['class' => 'custom-select']) }}
{{ normalNumber('donor_story[sort_order]', $label('sort_order'), $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('donor_story[status]', $label('status'), $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}

@unless ($fromDonation)
    <div class="custom-control custom-checkbox mb-3">
        <input type="checkbox" class="custom-control-input required" name="donor_story[consent_confirmed]" id="consent_confirmed" value="{{ $yes }}"
               @checked(old('donor_story.consent_confirmed', $model->consent_confirmed ?? null) == $yes)>
        <label class="custom-control-label" for="consent_confirmed">{{ trans($label('consent_confirmed')) }}</label>
        @error('donor_story.consent_confirmed')<label class="error d-block">{{ $message }}</label>@enderror
    </div>
@endunless

@push('js-stack')
<script type="text/javascript">
    jQuery(function () {
        var story = jQuery('#donor_story_story');
        var count = function () { jQuery('#story-left').text(500 - story.val().length); };
        story.on('input', count);
        count();

        jQuery('#story_photo').on('change', function () {
            if (this.files && this.files[0]) {
                jQuery('#story-photo-preview').attr('src', URL.createObjectURL(this.files[0])).removeClass('d-none');
            }
        });
    });
</script>
@endpush
