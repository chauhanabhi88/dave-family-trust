{{-- Included by the Customer register view when this module is installed. --}}
<div class="flex flex-col gap-8">
    @include('member::frontend.partials.profile-fields', ['required' => true])

    <x-theme::frontend.form.file name="photo" :label="trans('member::member.labels.photo')" accept="image/jpeg,image/png,image/webp" :max-mb="2" :help="trans('member::frontend.account.photo_help')" />
</div>
