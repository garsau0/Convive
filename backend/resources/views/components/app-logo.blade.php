@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Convive" {{ $attributes }}>
    </flux:sidebar.brand>
@else
    <flux:brand name="Convive" {{ $attributes }}>
    </flux:brand>
@endif
