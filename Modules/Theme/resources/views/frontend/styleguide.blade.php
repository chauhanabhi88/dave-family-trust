@extends('theme::layouts.frontend.app')

@section('title', 'Style guide')
@section('noindex', '1')

@section('content')
    <x-theme::frontend.page-header title="Style guide" :breadcrumbs="[['Home', url('/')], ['Style guide']]" />

    <div class="container-site flex flex-wrap items-start gap-8 py-12">
        <div class="min-w-0 flex-[999_1_640px] space-y-12">
            <section aria-labelledby="sg-buttons">
                <h2 id="sg-buttons" class="mb-4 text-2xl">Buttons and badges</h2>
                <div class="flex flex-wrap items-center gap-3">
                    <x-theme::frontend.button>Primary</x-theme::frontend.button>
                    <x-theme::frontend.button variant="accent">Accent</x-theme::frontend.button>
                    <x-theme::frontend.button variant="outline">Outline</x-theme::frontend.button>
                    <x-theme::frontend.button variant="ghost">Ghost</x-theme::frontend.button>
                    <x-theme::frontend.button variant="danger">Danger</x-theme::frontend.button>
                    <x-theme::frontend.badge>Accent</x-theme::frontend.badge>
                    <x-theme::frontend.badge tone="success">Success</x-theme::frontend.badge>
                    <x-theme::frontend.badge tone="danger">Danger</x-theme::frontend.badge>
                </div>
            </section>

            <section aria-labelledby="sg-people">
                <h2 id="sg-people" class="mb-4 text-2xl">People</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <x-theme::frontend.person-card name="Asha Patel" subtitle="Chairman" phone="+91 98765 43210" />
                    <x-theme::frontend.person-card name="Ravi Shah" subtitle="Trustee" />
                    <div class="flex items-center gap-4"><x-theme::frontend.avatar name="Meera Joshi" :size="64" /><x-theme::frontend.avatar name="" :size="64" /></div>
                </div>
            </section>

            <section aria-labelledby="sg-form">
                <h2 id="sg-form" class="mb-4 text-2xl">Form fields</h2>
                <form class="grid gap-5 sm:grid-cols-2" onsubmit="return false">
                    <x-theme::frontend.form.input name="sg_name" label="Name" required help="As on your ID." />
                    <x-theme::frontend.form.select name="sg_city" label="City" :options="['surat' => 'Surat', 'ahmedabad' => 'Ahmedabad']" placeholder="Choose a city" />
                    <div class="sm:col-span-2"><x-theme::frontend.form.textarea name="sg_message" label="Message" /></div>
                    <x-theme::frontend.form.file name="sg_photo" label="Photo" help="JPG or PNG, up to 5 MB." />
                    <x-theme::frontend.captcha form="contact" />
                </form>
            </section>

            <section aria-labelledby="sg-copy">
                <h2 id="sg-copy" class="mb-4 text-2xl">Copy fields and PDF rows</h2>
                <div class="space-y-3">
                    <x-theme::frontend.copy-field label="UPI ID" value="trust@upi" mono />
                    <x-theme::frontend.pdf-row title="Annual report" subtitle="2025–26" url="#" size="1.2 MB" />
                </div>
            </section>

            <section aria-labelledby="sg-tabs">
                <h2 id="sg-tabs" class="mb-4 text-2xl">Tabs</h2>
                <x-theme::frontend.tabs :tabs="['about' => 'About me', 'family' => 'My family']">
                    <x-slot:about><x-theme::frontend.card>About panel</x-theme::frontend.card></x-slot:about>
                    <x-slot:family><x-theme::frontend.card>Family panel</x-theme::frontend.card></x-slot:family>
                </x-theme::frontend.tabs>
            </section>

            <section aria-labelledby="sg-empty">
                <h2 id="sg-empty" class="mb-4 text-2xl">Empty state</h2>
                <x-theme::frontend.empty-state title="No bulletins yet" text="New bulletins will appear here." />
            </section>

            <x-theme::frontend.story-strip heading="Student Corner" intro="Celebrating our students." label="Student achievements">
                <x-theme::frontend.story-card title="Anaya Mehta" eyebrow="First prize" text="State science fair, class 9." meta="March 2026" />
                <x-theme::frontend.story-card title="Dev Parikh" eyebrow="Gold medal" text="District chess." meta="Feb 2026" />
                <x-theme::frontend.story-card title="Advertisement" eyebrow="Advertisement" href="#" :external="true" fit="contain" />
            </x-theme::frontend.story-strip>
        </div>

        <x-theme::frontend.quick-links />
    </div>
@endsection
