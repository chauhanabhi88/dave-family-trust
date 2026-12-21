@can('admin.donation.verify')
    <div class="card card-outline card-success">
        <div class="card-header"><h3 class="card-title">{{ trans('donation::donation.view.verify_heading') }}</h3></div>
        <div class="card-body">
            <p>{{ trans('donation::donation.view.hint') }}</p>
            <p class="text-muted small">{{ trans('donation::donation.view.checklist') }}</p>
            <form method="POST" action="{{ $route('verify') }}" class="donation-action">
                @csrf
                <div class="form-group">
                    <label for="upi_reference">{{ $label('upi_reference') }} <span class="text-danger">*</span></label>
                    <input type="text" name="upi_reference" id="upi_reference" class="form-control {{ $errors->has('upi_reference') ? 'is-invalid' : '' }}" value="{{ old('upi_reference') }}" maxlength="40" autocomplete="off" required>
                    @error('upi_reference')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                </div>

                @can('admin.donor_story.create')
                    @if ($donation->consent_show_name === (int) config('core.yes'))
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" class="custom-control-input" name="publish_story" id="publish_story" value="1" @checked(old('publish_story'))>
                            <label class="custom-control-label" for="publish_story">{{ trans('donation::donation.view.publish_story') }}</label>
                        </div>
                        <div id="story-panel" class="border rounded p-3 mb-3" style="display:none">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="story_donor_name">{{ trans('donation::donation.view.story_name') }}</label>
                                    <input type="text" name="story[donor_name]" id="story_donor_name" class="form-control" maxlength="150" value="{{ old('story.donor_name', $donation->donor_name) }}">
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="story_city">{{ trans('donation::donation.view.story_city') }}</label>
                                    <input type="text" name="story[city]" id="story_city" class="form-control" maxlength="100" value="{{ old('story.city', $donation->donor_city) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="story_purpose">{{ trans('donation::donation.view.story_purpose') }}</label>
                                <input type="text" name="story[purpose]" id="story_purpose" class="form-control" maxlength="150" value="{{ old('story.purpose') }}">
                            </div>
                            <div class="form-group">
                                <label for="story_story">{{ trans('donation::donation.view.story_text') }}</label>
                                <textarea name="story[story]" id="story_story" class="form-control" rows="3" maxlength="500">{{ old('story.story', $donation->donor_message) }}</textarea>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" name="story[show_amount]" id="story_show_amount" value="{{ config('core.yes') }}"
                                       @disabled($donation->consent_show_amount !== (int) config('core.yes')) @checked($donation->consent_show_amount === (int) config('core.yes'))>
                                <label class="custom-control-label" for="story_show_amount">{{ trans('donation::donation.view.story_amount') }}</label>
                                @if ($donation->consent_show_amount !== (int) config('core.yes'))
                                    <small class="form-text text-muted">{{ trans('donation::donation.view.story_amount_no_consent') }}</small>
                                @endif
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" name="story[is_featured]" id="story_is_featured" value="{{ config('core.yes') }}">
                                <label class="custom-control-label" for="story_is_featured">{{ trans('donation::donation.view.story_featured') }}</label>
                            </div>
                            @if ($donation->donor_photo_path)
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" name="story[use_photo]" id="story_use_photo" value="1" checked>
                                    <label class="custom-control-label" for="story_use_photo">{{ trans('donation::donation.view.story_photo') }}</label>
                                </div>
                            @endif
                        </div>
                    @else
                        <p class="text-muted small">{{ trans('donation::donation.view.no_consent') }}</p>
                    @endif
                @endcan

                <button type="submit" class="btn btn-success">{{ trans('donation::donation.buttons.verify') }}</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ trans('donation::donation.view.correct_heading') }}</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ $route('correct') }}" class="donation-action">
                @csrf
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="correct_amount">{{ $label('amount') }}</label>
                        <input type="number" name="amount" id="correct_amount" step="0.01" min="1" class="form-control" value="{{ old('amount', $donation->amount) }}" required>
                        @error('amount', 'correct')<span class="text-danger small">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group col-md-4">
                        <label for="correct_date">{{ $label('payment_date') }}</label>
                        <input type="text" name="payment_date" id="correct_date" class="form-control jquery-datepicker" value="{{ old('payment_date', $donation->payment_date->format('d-m-Y')) }}" autocomplete="off" required>
                        @error('payment_date', 'correct')<span class="text-danger small">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group col-md-4">
                        <label for="correct_reason">{{ $label('reason') }}</label>
                        <input type="text" name="reason" id="correct_reason" class="form-control" maxlength="500" required>
                        @error('reason', 'correct')<span class="text-danger small">{{ $message }}</span>@enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-secondary">{{ trans('donation::donation.buttons.correct') }}</button>
            </form>
        </div>
    </div>

    <div class="card card-outline card-danger">
        <div class="card-header"><h3 class="card-title">{{ trans('donation::donation.view.reject_heading') }}</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ $route('reject') }}" class="donation-action">
                @csrf
                <div class="form-group">
                    <label for="reject_reason">{{ $label('reason') }}</label>
                    <input type="text" name="reason" id="reject_reason" class="form-control" maxlength="255" required>
                    @error('reason', 'reject')<span class="text-danger small">{{ $message }}</span>@enderror
                </div>
                <button type="submit" class="btn btn-danger">{{ trans('donation::donation.buttons.reject') }}</button>
            </form>
        </div>
    </div>
@endcan
