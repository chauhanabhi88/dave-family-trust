<section aria-labelledby="upi-heading" class="rounded-2xl border border-border bg-surface p-6">
    <h2 id="upi-heading" class="text-2xl text-primary">{{ trans('donation::frontend.upi.heading') }}</h2>

    <div class="mt-5 flex flex-col gap-5">
        @if ($upi['qr'])
            <figure class="flex flex-col items-center gap-3 text-center">
                {{-- data-upi-qr lets the payment-details check find the image on the rendered page. --}}
                <img data-upi-qr src="{{ $upi['qr'] }}" alt="{{ trans('donation::frontend.upi.qr_alt', ['payee' => $upi['payee']]) }}" width="210" height="210" loading="eager" class="size-[210px] max-w-full rounded-lg border border-border bg-white">
                {{-- <img data-upi-qr src="{{ $upi['qr'] }}" alt="{{ trans('donation::frontend.upi.qr_alt', ['payee' => $upi['payee']]) }}" loading="eager" class="h-auto w-full max-w-[320px] rounded-lg border border-border bg-white"> --}}
                @if ($upi['payee'] !== '')
                    <figcaption class="text-lg font-bold text-primary">{{ $upi['payee'] }}</figcaption>
                @endif
            </figure>
        @endif

        <ol class="flex list-decimal flex-col gap-2 pl-5 text-text-muted">
            @foreach (trans('donation::frontend.upi.steps') as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol>

        @if ($upi['id'] !== '')
            <x-theme::frontend.copy-field :label="trans('donation::frontend.upi.id')" :value="$upi['id']" mono />
        @endif

        @if ($upi['link'])
            <a href="{{ $upi['link'] }}" data-upi-link="{{ $upi['link'] }}" :href="upiHref($el.dataset.upiLink)"
               class="inline-flex min-h-[52px] items-center justify-center rounded-lg bg-accent px-6 font-bold text-white hover:bg-accent-ink md:hidden">{{ trans('donation::frontend.upi.open_app') }}</a>
        @endif
    </div>
</section>
