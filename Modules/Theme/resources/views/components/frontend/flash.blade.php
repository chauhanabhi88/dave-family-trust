@php
    $flashes = collect([
        'success' => session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
        'status' => session('status'),
    ])->filter(fn ($message) => is_string($message) && $message !== '');
    $styles = [
        'success' => 'border-success/30 bg-success-soft text-success',
        'status' => 'border-success/30 bg-success-soft text-success',
        'error' => 'border-danger/30 bg-danger-soft text-danger',
        'warning' => 'border-warning/30 bg-warning-soft text-warning',
    ];
@endphp
@if ($flashes->isNotEmpty())
    <div class="container-site pt-4">
        @foreach ($flashes as $type => $message)
            <div x-data="{ shown: true }" x-show="shown" role="{{ $type === 'error' ? 'alert' : 'status' }}"
                 class="mb-3 flex items-start justify-between gap-4 rounded-md border px-4 py-3 text-[15px] font-medium {{ $styles[$type] }}">
                <p>{{ $message }}</p>
                <button type="button" @click="shown = false" class="-m-1 rounded p-1 hover:bg-black/5">
                    <span class="sr-only">Dismiss</span>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg>
                </button>
            </div>
        @endforeach
    </div>
@endif
