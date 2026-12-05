@props(['condition'])

@php
    $variant = match ($condition) {
        \App\Enums\FacilityCondition::Good => 'success',
        \App\Enums\FacilityCondition::MinorDamage => 'warning',
        default => 'error',
    };
@endphp

<x-ui.badge :variant="$variant" {{ $attributes->merge(['class' => 'whitespace-nowrap']) }}>
    {{ $condition->label() }}
</x-ui.badge>
