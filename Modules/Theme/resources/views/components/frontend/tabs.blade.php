@props(['tabs', 'initial' => null, 'label' => 'Sections'])
{{-- $tabs: ['id' => 'Label']. Panels go in named slots matching the ids: <x-slot:about>. --}}
@php $initial ??= array_key_first($tabs); @endphp
<div x-data="tabs({ initial: @js($initial) })">
    <div role="tablist" aria-label="{{ $label }}" class="mb-6 inline-flex flex-wrap gap-1 rounded-xl bg-segment p-1" @keydown.arrow-right.prevent="move($event, 1)" @keydown.arrow-left.prevent="move($event, -1)" @keydown.home="first($event)" @keydown.end="last($event)">
        @foreach ($tabs as $id => $tabLabel)
            <button type="button" role="tab" id="tab-{{ $id }}" aria-controls="panel-{{ $id }}" @click="select('{{ $id }}')" :aria-selected="isActive('{{ $id }}').toString()" :tabindex="isActive('{{ $id }}') ? 0 : -1"
                    :class="isActive('{{ $id }}') ? 'bg-surface text-primary shadow-sm' : 'text-text-muted hover:text-primary'" class="min-h-[44px] rounded-lg px-5 text-[15px] font-bold">{{ $tabLabel }}</button>
        @endforeach
    </div>
    @foreach ($tabs as $id => $tabLabel)
        <div role="tabpanel" id="panel-{{ $id }}" aria-labelledby="tab-{{ $id }}" x-show="isActive('{{ $id }}')" @if ($id !== $initial) x-cloak @endif tabindex="0">
            {{ ${$id} ?? '' }}
        </div>
    @endforeach
</div>
