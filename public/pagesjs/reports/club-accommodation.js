"use strict";

$(function () {
    const $table = $('.datatables-club-accommodation');
    if (!$table.length) {
        return;
    }

    const ajaxUrl = $table.data('ajax-url');
    const excelBaseUrl = $table.data('excel-url');
    const clubsBaseUrl = $table.data('clubs-url');

    const $eventFilter = $('#event_filter');
    const $clubFilter = $('#club_filter');
    const $accommodationFilter = $('#accommodation_filter');
    const $exportBtn = $('#btnExportExcel');
    const $form = $('#filterClubAccommodationForm');
    const $resetBtn = $('#btnResetFilters');

    const numberFormat = new Intl.NumberFormat('es-AR');

    // Inicializar Select2
    $eventFilter.select2({
        placeholder: 'Todos los eventos',
        allowClear: true,
        width: '100%'
    });

    $clubFilter.select2({
        placeholder: 'Todos los clubs',
        allowClear: true,
        width: '100%'
    });

    function getCurrentFilters() {
        return {
            event_id: $eventFilter.val() || '',
            club_ids: $clubFilter.val() || [],
            has_accommodation: $accommodationFilter.val()
        };
    }

    function updateExportLink() {
        const filters = getCurrentFilters();
        const params = new URLSearchParams();

        if (filters.event_id) {
            params.append('event_id', filters.event_id);
        }

        if (Array.isArray(filters.club_ids)) {
            filters.club_ids.forEach(function (clubId) {
                if (clubId) {
                    params.append('club_ids[]', clubId);
                }
            });
        }

        if (filters.has_accommodation !== '' && filters.has_accommodation !== null) {
            params.append('has_accommodation', filters.has_accommodation);
        }

        const queryString = params.toString();
        $exportBtn.attr('href', queryString ? `${excelBaseUrl}?${queryString}` : excelBaseUrl);
    }

    function updateSummary(summary) {
        const safe = summary || {};
        const totalClubs = safe.total_clubs || 0;
        const withAcc = safe.clubs_with_accommodation || 0;
        const withoutAcc = safe.clubs_without_accommodation || 0;
        const totalPlayers = safe.total_players || 0;
        const totalTeachers = safe.total_teachers || 0;
        const totalCompanions = safe.total_companions || 0;
        const totalDrivers = safe.total_drivers || 0;
        const totalLiberated = safe.total_liberated || 0;
        const totalParticipants = safe.total_participants || 0;

        $('#kpiTotalClubs').text(numberFormat.format(totalClubs));
        $('#kpiWithAccommodation').text(numberFormat.format(withAcc));
        $('#kpiWithoutAccommodation').text(numberFormat.format(withoutAcc));
        $('#kpiTotalPlayers').text(numberFormat.format(totalPlayers));
        $('#kpiTotalTeachers').text(numberFormat.format(totalTeachers));
        $('#kpiTotalCompanions').text(numberFormat.format(totalCompanions));
        $('#kpiTotalDrivers').text(numberFormat.format(totalDrivers));
        $('#kpiTotalLiberated').text(numberFormat.format(totalLiberated));
        $('#kpiTotalParticipants').text(numberFormat.format(totalParticipants));

        $('#footTotalPlayers').text(numberFormat.format(totalPlayers));
        $('#footTotalTeachers').text(numberFormat.format(totalTeachers));
        $('#footTotalCompanions').text(numberFormat.format(totalCompanions));
        $('#footTotalDrivers').text(numberFormat.format(totalDrivers));
        $('#footTotalLiberated').text(numberFormat.format(totalLiberated));
        $('#footTotalParticipants').text(numberFormat.format(totalParticipants));
    }

    function loadClubsForEvent(eventId) {
        const url = eventId ? `${clubsBaseUrl}/${eventId}` : clubsBaseUrl;

        return $.ajax({
            url: url,
            method: 'GET',
            dataType: 'json'
        }).done(function (clubs) {
            $clubFilter.empty();
            clubs.forEach(function (club) {
                $clubFilter.append(new Option(club.name, club.id, false, false));
            });
            $clubFilter.val(null).trigger('change.select2');
        });
    }

    const datatable = $table.DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: ajaxUrl,
            type: 'GET',
            data: function (d) {
                const filters = getCurrentFilters();
                d.event_id = filters.event_id;
                d.club_ids = filters.club_ids;
                d.has_accommodation = filters.has_accommodation;
            },
            dataSrc: function (json) {
                updateSummary(json.summary);
                return json.data || [];
            }
        },
        language: {
            url: 'https://cdn.datatables.net/plug-ins/2.0.8/i18n/es-ES.json',
            paginate: {
                next: '<i class="ri-arrow-right-s-line"></i>',
                previous: '<i class="ri-arrow-left-s-line"></i>'
            },
            lengthMenu: '_MENU_',
            search: '',
            searchPlaceholder: 'Buscar club, evento o hotel...'
        },
        pageLength: 50,
        order: [[0, 'asc'], [1, 'asc']],
        columns: [
            { data: 'event_label' },
            { data: 'club_name' },
            {
                data: 'has_accommodation',
                className: 'text-center',
                render: function (data, type, row) {
                    if (type === 'display') {
                        return data
                            ? '<span class="badge bg-label-success">Sí</span>'
                            : '<span class="badge bg-label-secondary">No</span>';
                    }
                    return row.accommodation_label;
                }
            },
            {
                data: 'hotel_names',
                render: function (data) {
                    return data || '-';
                }
            },
            {
                data: 'total_players',
                className: 'text-end fw-medium',
                render: function (data, type) {
                    return type === 'display' ? numberFormat.format(data || 0) : (data || 0);
                }
            },
            {
                data: 'total_teachers',
                className: 'text-end fw-medium',
                render: function (data, type) {
                    return type === 'display' ? numberFormat.format(data || 0) : (data || 0);
                }
            },
            {
                data: 'total_companions',
                className: 'text-end fw-medium',
                render: function (data, type) {
                    return type === 'display' ? numberFormat.format(data || 0) : (data || 0);
                }
            },
            {
                data: 'total_drivers',
                className: 'text-end fw-medium',
                render: function (data, type) {
                    return type === 'display' ? numberFormat.format(data || 0) : (data || 0);
                }
            },
            {
                data: 'total_liberated',
                className: 'text-end fw-medium',
                render: function (data, type) {
                    return type === 'display' ? numberFormat.format(data || 0) : (data || 0);
                }
            },
            {
                data: 'total_participants',
                className: 'text-end fw-bold',
                render: function (data, type) {
                    return type === 'display' ? numberFormat.format(data || 0) : (data || 0);
                }
            }
        ]
    });

    // Evento -> recargar clubes del evento y refrescar reporte
    $eventFilter.on('change', function () {
        const eventId = $(this).val();
        loadClubsForEvent(eventId).always(function () {
            updateExportLink();
            datatable.ajax.reload();
        });
    });

    // Cambio en clubes u hospedaje -> actualizar enlace Excel y recargar
    $clubFilter.on('change', function () {
        updateExportLink();
        datatable.ajax.reload();
    });

    $accommodationFilter.on('change', function () {
        updateExportLink();
        datatable.ajax.reload();
    });

    // Submit del formulario de filtros
    $form.on('submit', function (e) {
        e.preventDefault();
        updateExportLink();
        datatable.ajax.reload();
    });

    // Botón limpiar filtros
    $resetBtn.on('click', function () {
        $eventFilter.val('').trigger('change.select2');
        $accommodationFilter.val('');
        loadClubsForEvent('').always(function () {
            updateExportLink();
            datatable.ajax.reload();
        });
    });

    updateExportLink();
});
