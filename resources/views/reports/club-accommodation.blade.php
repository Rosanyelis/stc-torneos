@extends('layouts.app')
@section('title', 'Reporte de Clubs y Hospedaje')

@section('css')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}" />
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Tarjetas KPI Principales -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-muted">Total Clubs</p>
                            <h4 class="mb-0" id="kpiTotalClubs">0</h4>
                            <small class="text-muted">
                                <span class="text-success fw-medium" id="kpiWithAccommodation">0</span> con hospedaje ·
                                <span class="text-secondary fw-medium" id="kpiWithoutAccommodation">0</span> sin hospedaje
                            </small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ri-group-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-muted">Total Participantes</p>
                            <h4 class="mb-0 text-primary" id="kpiTotalParticipants">0</h4>
                            <small class="text-muted">Suma consolidada de todas las categorías</small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ri-hotel-bed-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tarjetas Desglose por Tipo de Participante -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md">
            <div class="card h-100">
                <div class="card-body py-3">
                    <p class="mb-1 text-muted small">Jugadores</p>
                    <h5 class="mb-0 text-primary" id="kpiTotalPlayers">0</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card h-100">
                <div class="card-body py-3">
                    <p class="mb-1 text-muted small">Profesores</p>
                    <h5 class="mb-0 text-success" id="kpiTotalTeachers">0</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card h-100">
                <div class="card-body py-3">
                    <p class="mb-1 text-muted small">Acompañantes</p>
                    <h5 class="mb-0 text-info" id="kpiTotalCompanions">0</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card h-100">
                <div class="card-body py-3">
                    <p class="mb-1 text-muted small">Choferes</p>
                    <h5 class="mb-0 text-warning" id="kpiTotalDrivers">0</h5>
                </div>
            </div>
        </div>
        <div class="col-12 col-md">
            <div class="card h-100">
                <div class="card-body py-3">
                    <p class="mb-1 text-muted small">Liberados</p>
                    <h5 class="mb-0 text-secondary" id="kpiTotalLiberated">0</h5>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Principal: Filtros + Tabla -->
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
            <h5 class="card-title mb-0">Reporte de Clubs por Evento, Hospedaje y Participantes</h5>
            <div class="d-flex gap-2">
                <a href="{{ route('report.clubAccommodationStatementExcel') }}"
                   id="btnExportExcel"
                   class="btn btn-success btn-sm">
                    <i class="ri-file-excel-2-line me-1"></i> Exportar Excel
                </a>
            </div>
        </div>

        <!-- Barra de filtros -->
        <div class="card-body border-bottom">
            <form id="filterClubAccommodationForm" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="event_filter" class="form-label">Evento</label>
                    <select id="event_filter" name="event_id" class="form-select select2" data-placeholder="Todos los eventos" data-allow-clear="true">
                        <option value="">Todos los eventos</option>
                        @foreach($events as $event)
                            <option value="{{ $event->id }}" @selected(request('event_id') == $event->id)>
                                {{ ($event->year && !str_contains($event->name, (string) $event->year)) ? $event->name . ' - ' . $event->year : $event->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="club_filter" class="form-label">Club(s)</label>
                    <select id="club_filter" name="club_ids[]" class="form-select select2" multiple data-placeholder="Todos los clubs">
                        @foreach($clubs as $club)
                            <option value="{{ $club->id }}">{{ $club->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="accommodation_filter" class="form-label">Hospedaje</label>
                    <select id="accommodation_filter" name="has_accommodation" class="form-select">
                        <option value="">Todos</option>
                        <option value="1">Sí (Con hospedaje)</option>
                        <option value="0">No (Sin hospedaje)</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="ri-filter-3-line me-1"></i> Filtrar
                    </button>
                    <button type="button" id="btnResetFilters" class="btn btn-outline-secondary btn-sm" title="Limpiar filtros">
                        <i class="ri-refresh-line"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabla DataTables -->
        <div class="card-datatable table-responsive">
            <table class="datatables-club-accommodation table table-hover"
                   data-ajax-url="{{ route('report.clubAccommodationStatement') }}"
                   data-excel-url="{{ route('report.clubAccommodationStatementExcel') }}"
                   data-clubs-url="{{ url('/reportes/clubs-hospedaje/clubs-por-evento') }}">
                <thead>
                    <tr>
                        <th>Evento</th>
                        <th>Club</th>
                        <th class="text-center">Hospedaje</th>
                        <th>Hotel</th>
                        <th class="text-end">Jugadores</th>
                        <th class="text-end">Profesores</th>
                        <th class="text-end">Acompañantes</th>
                        <th class="text-end">Choferes</th>
                        <th class="text-end">Liberados</th>
                        <th class="text-end">Total Participantes</th>
                    </tr>
                </thead>
                <tbody></tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <th colspan="4" class="text-end">TOTAL GENERAL:</th>
                        <th class="text-end" id="footTotalPlayers">0</th>
                        <th class="text-end" id="footTotalTeachers">0</th>
                        <th class="text-end" id="footTotalCompanions">0</th>
                        <th class="text-end" id="footTotalDrivers">0</th>
                        <th class="text-end" id="footTotalLiberated">0</th>
                        <th class="text-end" id="footTotalParticipants">0</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
    <script src="{{ asset('pagesjs/reports/club-accommodation.js?v=1.1.0') }}"></script>
@endsection
