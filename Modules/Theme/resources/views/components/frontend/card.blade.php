@props(['padding' => 'p-6', 'subtle' => false])
<div {{ $attributes->class(['rounded-2xl border border-border', $padding, $subtle ? 'bg-surface-subtle' : 'bg-surface']) }}>
    {{ $slot }}
</div>
