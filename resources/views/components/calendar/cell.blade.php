@props([
    'day',
    'events' => [],
    'maxVisible' => 3,
])

@php
    $classes = 'calendar-day-cell border rounded p-2 h-100 d-flex flex-column gap-2';
    if (!$day['in_month']) {
        $classes .= ' calendar-day-out text-muted bg-light-subtle';
    }
    if ($day['is_today']) {
        $classes .= ' calendar-day-today border-primary-subtle';
    }

    $visibleEvents = array_slice($events, 0, $maxVisible);
    $hiddenCount = max(0, count($events) - $maxVisible);
@endphp

<div class="{{ $classes }}">
    <div class="d-flex justify-content-between align-items-center">
        <span class="fw-semibold">{{ $day['day'] }}</span>
        @if($day['is_today'])
            <span class="badge text-bg-primary">Aujourd'hui</span>
        @endif
    </div>

    <div class="d-flex flex-column gap-1">
        @foreach($visibleEvents as $event)
            <x-calendar.event-item :event="$event" />
        @endforeach
        @if($hiddenCount > 0)
            <div class="calendar-more small text-muted">+{{ $hiddenCount }} de plus</div>
        @endif
    </div>
</div>
