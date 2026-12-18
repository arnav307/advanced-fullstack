@props(['type' => 'success'])

@php
    $styles = [
        'success' => 'border-green-200 bg-green-50 text-green-800',
        'error' => 'border-red-200 bg-red-50 text-red-800',
    ];
    $alertClasses = $styles[$type] ?? $styles['success'];
@endphp

@if(session($type))
    <div class="mb-6 rounded-lg border px-4 py-3 text-sm font-medium {{ $alertClasses }}">
        {{ session($type) }}
    </div>
@endif