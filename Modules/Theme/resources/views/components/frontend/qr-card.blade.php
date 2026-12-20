@props(['image', 'payee', 'upiId' => null])
<figure class="flex flex-col items-center gap-3 rounded-2xl border border-border bg-surface p-5 text-center">
    <img src="{{ $image }}" alt="UPI QR code for {{ $payee }}" width="260" height="260" loading="eager" decoding="sync" class="size-[260px] max-w-full rounded-lg bg-white">
    <figcaption>
        <span class="block text-lg font-bold text-primary">{{ $payee }}</span>
        @if ($upiId)
            <span class="block text-sm text-text-muted">{{ $upiId }}</span>
        @endif
    </figcaption>
</figure>
