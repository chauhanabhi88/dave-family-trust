@if (($importantDates ?? collect())->isNotEmpty())
    <section aria-labelledby="dates-heading" class="py-14">
        <div class="container-site">
            <h2 id="dates-heading" class="text-3xl text-primary">{{ trans('website::website.public.important_dates') }}</h2>
            @if (($homeSettings['important_dates_subtitle'] ?? '') !== '')
                <p class="mt-2 text-lg text-text-muted">{{ $homeSettings['important_dates_subtitle'] }}</p>
            @endif
            <ul role="list" class="mt-8 grid gap-5 md:grid-cols-3">
                @foreach ($importantDates as $date)
                    <li class="rounded-xl border border-border bg-surface p-5">
                        <p class="inline-block rounded-full bg-accent-soft px-3 py-1 text-sm font-bold text-accent-ink" lang="gu">{{ $date->date_label }}</p>
                        <h3 class="mt-3 text-lg text-text" lang="gu">{{ $date->title }}</h3>
                        @if ($date->description)
                            <p class="mt-1 text-[15px] text-text-muted" lang="gu">{{ $date->description }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
