@if (($bulletins ?? collect())->isNotEmpty())
    <section aria-labelledby="bulletins-heading" class="py-14">
        <div class="container-site">
            <h2 id="bulletins-heading" class="text-3xl text-primary">{{ trans('website::website.public.bulletins') }}</h2>
            <ul role="list" class="mt-6 grid gap-3 lg:grid-cols-2">
                @foreach ($bulletins as $bulletin)
                    <li>
                        <x-theme::frontend.pdf-row :title="$bulletin->title" :subtitle="$bulletin->type_label" :url="$bulletin->file_url" :size="'PDF · '.$bulletin->file_size_human" />
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
