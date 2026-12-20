<div x-data="offlineGuard" class="contents">
    <div x-show="offline" x-cloak role="status" class="fixed bottom-4 left-1/2 z-[80] -translate-x-1/2 rounded-full bg-primary px-5 py-2.5 text-sm font-bold text-white shadow-dropdown">You are offline</div>
</div>
<div x-data="pwaUpdate" x-show="updateReady" x-cloak role="status" class="fixed inset-x-4 bottom-4 z-[80] mx-auto flex max-w-md items-center justify-between gap-4 rounded-xl bg-primary px-4 py-3 text-white shadow-dropdown">
    <span class="text-sm font-semibold">A new version is available.</span>
    <span class="flex gap-2">
        <button type="button" @click="refresh()" class="min-h-[44px] rounded-md bg-accent px-4 text-sm font-bold hover:bg-accent-ink">Refresh</button>
        <button type="button" @click="dismiss()" class="min-h-[44px] rounded-md px-3 text-sm font-semibold hover:bg-panel"><span class="sr-only">Dismiss</span>&times;</button>
    </span>
</div>
