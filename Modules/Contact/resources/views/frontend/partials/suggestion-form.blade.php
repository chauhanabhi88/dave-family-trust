<div id="suggestion">
    <h2 class="text-3xl text-primary">{{ trans('contact::contact_front.titles.suggestion') }}</h2>
    <form method="POST" action="{{ route('suggestion.store') }}" class="mt-6 flex flex-col gap-4 rounded-xl border border-border bg-surface p-6" novalidate>
        @csrf
        <x-theme::frontend.form.input name="name" :label="trans('contact::contact_front.labels.name')" required autocomplete="name" maxlength="150" />
        <x-theme::frontend.form.input name="email" type="email" :label="trans('contact::contact_front.labels.email')" required autocomplete="email" maxlength="191" />
        <x-theme::frontend.form.textarea id="suggestion-content" name="content" :label="trans('contact::contact_front.labels.suggestion')" required maxlength="2000" />
        <x-theme::frontend.captcha form="suggestion" />
        <x-theme::frontend.honeypot />
        <x-theme::frontend.form.error name="website_url" />
        <button type="submit" class="self-start rounded-md bg-primary px-6 py-3 font-bold text-white hover:bg-primary-ink">{{ trans('contact::contact_front.labels.send_suggestion') }}</button>
    </form>
</div>
