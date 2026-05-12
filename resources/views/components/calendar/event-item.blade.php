@props([
    'event',
])

@php
    $badgeClass = match ($event['variant'] ?? 'secondary') {
        'success' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        'danger' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        'warning' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'info' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        default => 'bg-light text-dark border',
    };
@endphp

<div class="calendar-event {{ $badgeClass }}" title="{{ ($event['label'] ?? '').' - '.($event['title'] ?? '') }}">
    <span class="calendar-event-label">{{ $event['label'] ?? '' }}</span>
    <span class="calendar-event-title">{{ $event['title'] ?? '' }}</span>
</div>
