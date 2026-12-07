@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Dream Tuning" logo="{{ asset('images/logo.png') }}" {{ $attributes }} />
@else
    <flux:brand name="Dream Tuning" logo="{{ asset('images/logo.png') }}" {{ $attributes }} />
@endif