@props(['site' => null])
<div x-data="pwaInstall" x-show="iosHint" x-cloak class="fixed inset-x-4 bottom-4 z-[80] mx-auto max-w-md rounded-xl border border-border bg-surface p-4 shadow-dropdown" role="note">
    <p class="text-sm text-text">To install this app on your iPhone, tap <strong>Share</strong>, then <strong>Add to Home Screen</strong>.</p>
    <button type="button" @click="dismiss()" class="mt-3 min-h-[44px] rounded-md bg-primary px-4 text-sm font-bold text-white">Got it</button>
</div>
