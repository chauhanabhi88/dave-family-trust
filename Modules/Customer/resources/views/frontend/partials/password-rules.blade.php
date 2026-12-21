{{-- Live checklist. The surrounding Alpine scope provides `password`; the server validates again. --}}
@php
    $min = (int) settings('customer', 'min_password_length', 8) ?: 8;
    $rules = [
        ['password.length >= '.$min, trans('customer::customer.auth.rule_length', ['min' => $min])],
        ['/[a-z]/.test(password)', trans('customer::customer.auth.rule_lower')],
        ['/[A-Z]/.test(password)', trans('customer::customer.auth.rule_upper')],
        ['/[0-9]/.test(password)', trans('customer::customer.auth.rule_number')],
        ['/[^A-Za-z0-9]/.test(password)', trans('customer::customer.auth.rule_special')],
    ];
@endphp
<div class="rounded-md border border-border bg-surface-subtle px-4 py-3 text-sm text-text-muted">
    <p class="mb-1 font-bold text-text-strong">{{ trans('customer::customer.auth.rules_title') }}</p>
    <ul>
        @foreach ($rules as [$test, $text])
            <li x-bind:class="{{ $test }} ? 'text-success font-semibold' : ''">
                <span aria-hidden="true" x-text="{{ $test }} ? '✓' : '•'">•</span> {{ $text }}
            </li>
        @endforeach
    </ul>
</div>
