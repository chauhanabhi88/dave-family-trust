@php
    $yes = (string) config('core.yes');
    $rupees = fn (float $amount) => preg_replace('/\.00$/', '', format_inr($amount));
    // The request turns the picker's Y-m-d into d-m-Y, so turn it back after an error.
    $date = (string) old('payment_date', $today->format('Y-m-d'));
    if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $date, $parts)) {
        $date = $parts[3].'-'.$parts[2].'-'.$parts[1];
    }
    $label = 'mb-1.5 block text-sm font-bold text-text-strong';
@endphp
<section id="donate" aria-labelledby="donate-heading" class="mx-auto w-full max-w-3xl scroll-mt-24">
    <h2 id="donate-heading" class="text-3xl text-primary">{{ trans('donation::frontend.form.heading') }}</h2>
    <p class="mt-2 text-text-muted">{{ trans('donation::frontend.form.intro') }}</p>

    <form method="POST" action="{{ route('donation.store') }}" enctype="multipart/form-data" @submit="submit($event)" class="mt-6 flex flex-col gap-5 rounded-xl border border-border bg-surface p-6" novalidate>
        @csrf

        @if ($errors->any())
            <p role="alert" class="rounded-md border border-danger/30 bg-danger-soft px-4 py-3 font-medium text-danger">{{ trans('donation::frontend.form.screenshot_again') }}</p>
        @endif
        <x-theme::frontend.form.error name="website_url" />

        <div>
            <label for="amount" class="{{ $label }}">{{ trans('donation::frontend.form.amount') }}<span class="text-danger" aria-hidden="true"> *</span></label>
            @if ($suggested)
                <div class="mb-3 flex flex-wrap gap-2" role="group" aria-label="{{ trans('donation::frontend.form.suggested') }}">
                    @foreach ($suggested as $value)
                        <button type="button" @click="setAmount({{ $value }})" :aria-pressed="amount === '{{ $value }}'"
                                :class="amount === '{{ $value }}' ? 'border-primary bg-primary text-white' : 'border-border-strong bg-surface text-text-strong hover:bg-primary-soft'"
                                class="min-h-[44px] rounded-full border px-5 font-bold">{{ $rupees($value) }}</button>
                    @endforeach
                </div>
            @endif
            <input type="number" name="amount" id="amount" x-model="amount" value="{{ old('amount') }}" min="{{ $minimum }}" max="{{ $maximum }}" step="0.01" inputmode="decimal" required
                   @if ($errors->has('amount')) aria-invalid="true" aria-describedby="amount-error" @endif
                   class="block min-h-[48px] w-full rounded-md border bg-surface px-3.5 text-base {{ $errors->has('amount') ? 'border-danger' : 'border-border-strong' }}">
            <p x-show="belowMinimum" x-cloak role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ trans('donation::frontend.form.below_minimum', ['min' => $rupees($minimum)]) }}</p>
            <x-theme::frontend.form.error name="amount" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-theme::frontend.form.input name="donor_name" :label="trans('donation::frontend.form.name')" :value="$prefill['donor_name'] ?? null" required autocomplete="name" maxlength="150" />
            <x-theme::frontend.form.input name="donor_email" type="email" :label="trans('donation::frontend.form.email')" :value="$prefill['donor_email'] ?? null" required autocomplete="email" maxlength="191" />
            <x-theme::frontend.form.input name="donor_phone" type="tel" :label="trans('donation::frontend.form.phone')" :value="$prefill['donor_phone'] ?? null" required autocomplete="tel" maxlength="15" />
            <div class="sm:col-span-2">
                <x-theme::frontend.form.textarea name="donor_address" :label="trans('donation::frontend.form.address')" :value="$prefill['donor_address'] ?? null" rows="2" autocomplete="street-address" maxlength="500" />
            </div>
        </div>

        <fieldset>
            <legend class="{{ $label }}">{{ trans('donation::frontend.form.paid_via') }}<span class="text-danger" aria-hidden="true"> *</span></legend>
            <div class="grid grid-cols-2 gap-3">
                @foreach (config('donation.payment_methods') as $key => $value)
                    <label :class="method === '{{ $value }}' ? 'border-primary bg-primary-soft' : 'border-border-strong bg-surface'"
                           class="flex min-h-[52px] cursor-pointer items-center gap-3 rounded-lg border px-4 font-bold text-text-strong">
                        <input type="radio" name="payment_method" value="{{ $value }}" x-model="method" @checked((string) old('payment_method', config('donation.payment_methods.upi')) === (string) $value)>
                        {{ trans('donation::frontend.form.'.$key) }}
                    </label>
                @endforeach
            </div>
            <x-theme::frontend.form.error name="payment_method" />
        </fieldset>

        <div>
            <label for="payment_date" class="{{ $label }}">{{ trans('donation::frontend.form.payment_date') }}<span class="text-danger" aria-hidden="true"> *</span></label>
            <input type="date" name="payment_date" id="payment_date" value="{{ $date }}" min="{{ $today->copy()->subDays($maxAgeDays)->format('Y-m-d') }}" max="{{ $today->format('Y-m-d') }}" required
                   @if ($errors->has('payment_date')) aria-invalid="true" aria-describedby="payment_date-error" @endif
                   class="block min-h-[48px] w-full rounded-md border bg-surface px-3.5 text-base {{ $errors->has('payment_date') ? 'border-danger' : 'border-border-strong' }}">
            <x-theme::frontend.form.error name="payment_date" />
        </div>

        <div>
            <label for="screenshot" class="{{ $label }}">{{ trans('donation::frontend.form.screenshot') }}<span class="text-danger" aria-hidden="true"> *</span></label>
            <input type="file" name="screenshot" id="screenshot" accept="image/jpeg,image/png,image/webp" required @change="pickScreenshot($event)" aria-describedby="screenshot-help"
                   class="block w-full rounded-md border border-dashed bg-surface-subtle p-3 text-sm text-text file:mr-4 file:rounded-md file:border-0 file:bg-primary file:px-4 file:py-2.5 file:font-bold file:text-white {{ $errors->has('screenshot') ? 'border-danger' : 'border-border-strong' }}">
            <img x-show="previewUrl" x-cloak :src="previewUrl" alt="{{ trans('donation::frontend.form.preview') }}" class="mt-3 max-h-64 rounded-lg border border-border">
            <p x-show="fileError" x-cloak x-text="fileError" role="alert" class="mt-1.5 text-sm font-medium text-danger"></p>
            <p id="screenshot-help" class="mt-1.5 text-sm text-text-subtle">{{ trans('donation::frontend.form.screenshot_help') }}</p>
            <x-theme::frontend.form.error name="screenshot" />
        </div>

        <div x-data="charCounter(@js(['max' => 500, 'text' => (string) old('donor_message', '')]))">
            <label for="donor_message" class="{{ $label }}">{{ trans('donation::frontend.form.message') }}</label>
            <textarea name="donor_message" id="donor_message" rows="3" maxlength="500" x-model="text"
                      class="block w-full rounded-md border border-border-strong bg-surface px-3.5 py-3 text-base">{{ old('donor_message') }}</textarea>
            <p class="mt-1.5 text-right text-sm text-text-subtle"><span x-text="remaining">500</span> {{ trans('donation::frontend.form.characters_left') }}</p>
            <x-theme::frontend.form.error name="donor_message" />
        </div>

        <fieldset class="rounded-lg border border-border bg-surface-subtle p-4" x-data="{ consent: @js((string) old('consent_show_name') === $yes) }">
            <legend class="sr-only">{{ trans('donation::frontend.form.consent') }}</legend>
            <label class="flex items-start gap-3 font-bold text-text-strong">
                <input type="checkbox" name="consent_show_name" value="{{ $yes }}" x-model="consent" @checked((string) old('consent_show_name') === $yes) class="mt-1 size-5">
                <span>{{ trans('donation::frontend.form.consent') }}<span class="block text-sm font-normal text-text-subtle">{{ trans('donation::frontend.form.consent_help') }}</span></span>
            </label>
            <div x-show="consent" x-cloak class="mt-4 flex flex-col gap-4">
                <x-theme::frontend.form.file name="donor_photo" :label="trans('donation::frontend.form.photo')" :help="trans('donation::frontend.form.photo_help')" accept="image/jpeg,image/png,image/webp" :max-mb="$photoMaxMb" />
                <label class="flex items-center gap-3 font-semibold text-text-strong">
                    <input type="checkbox" name="consent_show_amount" value="{{ $yes }}" @checked((string) old('consent_show_amount') === $yes) class="size-5">
                    {{ trans('donation::frontend.form.consent_amount') }}
                </label>
            </div>
        </fieldset>

        <x-theme::frontend.captcha form="donation" />
        <x-theme::frontend.honeypot />

        <button type="submit" :disabled="submitting || belowMinimum" class="inline-flex min-h-[52px] items-center justify-center rounded-lg bg-primary px-8 text-lg font-bold text-white hover:bg-primary-ink disabled:cursor-not-allowed disabled:opacity-60">{{ trans('donation::frontend.form.submit') }}</button>
        @if ($verificationNote !== '')
            <p class="text-sm text-text-subtle">{{ $verificationNote }}</p>
        @endif
    </form>
</section>
