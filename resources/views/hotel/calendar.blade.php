<x-app-layout>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="h4 mb-0"><i class="bi bi-calendar3 me-2"></i>Calendrier des opérations</h2>
            <div class="small text-muted">{{ $currentMonthLabel }}</div>
        </div>


    <div class="py-4">
        <div class="container-fluid">
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="fs-4 fw-bold">{{ $stats['events_total'] }}</div>
                            <div class="small text-muted">Événements affichés</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="fs-4 fw-bold">{{ $stats['total'] }}</div>
                            <div class="small text-muted">Réservations</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="fs-4 fw-bold">{{ $stats['pannes_actives'] }}</div>
                            <div class="small text-muted">Incidents techniques</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="fs-4 fw-bold">{{ $stats['occupied_rooms'] }}/{{ $stats['occupied_rooms'] + $stats['available_rooms'] }}</div>
                            <div class="small text-muted">Occupation chambres</div>
                        </div>
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ route('hotel.calendar') }}" class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Mois</label>
                            <select name="month" class="form-select form-select-sm">
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" @selected($m === (int) $month)>
                                        {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Année</label>
                            <select name="year" class="form-select form-select-sm">
                                @for($y = now()->year - 3; $y <= now()->year + 3; $y++)
                                    <option value="{{ $y }}" @selected($y === (int) $year)>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Types d'événements</label>
                            <div class="d-flex gap-3 flex-wrap">
                                <label class="form-check-label">
                                    <input class="form-check-input me-1" type="checkbox" name="event_types[]" value="reservation" @checked($selectedTypes->contains('reservation'))>
                                    Réservations
                                </label>
                                <label class="form-check-label">
                                    <input class="form-check-input me-1" type="checkbox" name="event_types[]" value="maintenance" @checked($selectedTypes->contains('maintenance'))>
                                    Technique
                                </label>
                                <label class="form-check-label">
                                    <input class="form-check-input me-1" type="checkbox" name="event_types[]" value="linen" @checked($selectedTypes->contains('linen'))>
                                    Pressing
                                </label>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Appliquer</button>
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('hotel.calendar') }}">Reset</a>
                        </div>
                    </div>
                </div>
            </form>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('hotel.calendar', ['month' => $prevMonth->month, 'year' => $prevMonth->year, 'event_types' => $selectedTypes->all()]) }}">
                    <i class="bi bi-chevron-left"></i> Précédent
                </a>
                <h3 class="h5 mb-0">{{ $currentMonthLabel }}</h3>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('hotel.calendar', ['month' => $nextMonth->month, 'year' => $nextMonth->year, 'event_types' => $selectedTypes->all()]) }}">
                    Suivant <i class="bi bi-chevron-right"></i>
                </a>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-2 p-lg-3">
                    <div class="table-responsive calendar-table-wrapper">
                        <table class="table table-bordered align-middle mb-0 calendar-table">
                            <thead>
                                <tr>
                                    <th>Jours/Semaines</th>
                                    @foreach(['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $weekday)
                                        <th class="calendar-weekday text-center">{{ $weekday }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($weeks as $week)
                                    <tr>
                                        <td>Semaine {{ $loop->index + 1 }}</td>
                                        @foreach($week as $day)
                                            <td class="calendar-table-cell p-2 {{ !$day['in_month'] ? 'calendar-day-out bg-light-subtle text-muted' : '' }} {{ $day['is_today'] ? 'calendar-day-today' : '' }}">
                                                @php
                                                    $events = $eventsByDate[$day['date_key']] ?? [];
                                                    $visibleEvents = array_slice($events, 0, 3);
                                                    $hiddenCount = max(0, count($events) - 3);
                                                @endphp

                                                <div class="d-flex justify-content-between align-items-center mb-2">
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
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Arrivée</span>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">En séjour</span>
                        <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Départ / Incident</span>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Pressing</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
    <style>
        .calendar-weekday {
            font-size: 0.85rem;
            font-weight: 600;
            color: #6b7280;
            background: #f8fafc;
        }

        .calendar-table-wrapper {
            overflow-x: auto;
        }

        .calendar-table {
            table-layout: fixed;
            min-width: 980px;
            --bs-table-bg: #ffffff;
            --bs-table-color: #1f2937;
            --bs-table-border-color: #d1d5db;
        }

        .calendar-table-cell {
            min-height: 136px;
            height: 136px;
            vertical-align: top;
            background: #fff;
            transition: box-shadow 0.15s ease;
        }

        .calendar-table-cell:hover {
            box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.08);
        }

        .calendar-day-out {
            opacity: 0.75;
        }

        .calendar-day-today {
            box-shadow: inset 0 0 0 1px rgba(13, 110, 253, 0.35);
        }

        .calendar-event {
            border-radius: 0.35rem;
            padding: 0.2rem 0.35rem;
            font-size: 0.72rem;
            line-height: 1.2;
            overflow: hidden;
        }

        .calendar-event-label {
            display: inline-block;
            font-weight: 700;
            margin-right: 0.25rem;
        }

        .calendar-event-title {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: inline-block;
            max-width: 100%;
            vertical-align: bottom;
        }

        [data-theme="dark"] .calendar-table {
            --bs-table-bg: #101827;
            --bs-table-color: #e5e7eb;
            --bs-table-border-color: #334155;
        }

        [data-theme="dark"] .calendar-weekday,
        [data-theme="dark"] .calendar-table thead th {
            color: #cbd5e1 !important;
            background: #1e293b !important;
            border-color: #334155 !important;
        }

        [data-theme="dark"] .calendar-table tbody td {
            color: #e2e8f0;
            background: #0f172a;
            border-color: #334155;
        }

        [data-theme="dark"] .calendar-table-cell {
            background: #0f172a;
        }

        [data-theme="dark"] .calendar-table-cell .text-muted,
        [data-theme="dark"] .calendar-more {
            color: #94a3b8 !important;
        }

        [data-theme="dark"] .calendar-day-out {
            opacity: 1;
            background: #111827 !important;
        }

        [data-theme="dark"] .calendar-day-out .fw-semibold,
        [data-theme="dark"] .calendar-day-out {
            color: #94a3b8 !important;
        }

        [data-theme="dark"] .calendar-day-today {
            box-shadow: inset 0 0 0 1px rgba(96, 165, 250, 0.75);
        }

        [data-theme="dark"] .calendar-table-cell:hover {
            box-shadow: 0 0.35rem 0.95rem rgba(2, 6, 23, 0.55);
        }

        /* Contraste renforcé pour le texte des événements en mode sombre */
        [data-theme="dark"] .calendar-event {
            border-width: 1px !important;
            border-style: solid !important;
            font-weight: 600;
        }

        [data-theme="dark"] .calendar-event.bg-success-subtle {
            background-color: #12342f !important;
            border-color: #1f6d60 !important;
            color: #b6f0e6 !important;
        }

        [data-theme="dark"] .calendar-event.bg-warning-subtle {
            background-color: #3e320f !important;
            border-color: #8a6b1e !important;
            color: #fde7a1 !important;
        }

        [data-theme="dark"] .calendar-event.bg-danger-subtle {
            background-color: #3f1b23 !important;
            border-color: #8e3244 !important;
            color: #ffd2da !important;
        }

        [data-theme="dark"] .calendar-event.bg-info-subtle {
            background-color: #102f3d !important;
            border-color: #1d6f8a !important;
            color: #bdefff !important;
        }

        [data-theme="dark"] .calendar-event-label,
        [data-theme="dark"] .calendar-event-title {
            color: inherit !important;
            opacity: 1 !important;
        }

        @media (max-width: 992px) {
            .calendar-table {
                min-width: 860px;
            }

            .calendar-table-cell {
                min-height: 110px;
                height: 110px;
            }
        }

        @media (max-width: 768px) {
            .calendar-table {
                min-width: 760px;
            }

            .calendar-table-cell {
                min-height: 96px;
                height: 96px;
                padding: 0.35rem !important;
            }

            .calendar-event {
                font-size: 0.66rem;
            }
        }

        @media (max-width: 576px) {
            .calendar-weekday {
                font-size: 0.75rem;
                padding: 0.35rem;
            }
        }
    </style>
    @endpush
</x-app-layout>
