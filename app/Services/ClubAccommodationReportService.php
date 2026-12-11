<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClubAccommodationReportService
{
    /**
     * Normaliza los filtros recibidos desde Request o parámetros directos.
     *
     * @param  array<string, mixed>  $filters
     * @return array{event_id: ?int, club_ids: array<int, int>, has_accommodation: ?int, search: ?string}
     */
    public function normalizeFilters(array $filters): array
    {
        $eventId = isset($filters['event_id']) && $filters['event_id'] !== ''
            ? (int) $filters['event_id']
            : null;

        $rawClubIds = $filters['club_ids'] ?? ($filters['club_id'] ?? []);
        if (!is_array($rawClubIds)) {
            $rawClubIds = $rawClubIds !== '' && $rawClubIds !== null ? [$rawClubIds] : [];
        }

        $clubIds = array_values(array_unique(array_filter(
            array_map(static fn ($id) => is_numeric($id) ? (int) $id : 0, $rawClubIds),
            static fn (int $id) => $id > 0
        )));

        $hasAccommodation = null;
        if (array_key_exists('has_accommodation', $filters) && $filters['has_accommodation'] !== '' && $filters['has_accommodation'] !== null) {
            if (in_array($filters['has_accommodation'], [1, '1', true, 'true', 'si', 'Sí'], true)) {
                $hasAccommodation = 1;
            } elseif (in_array($filters['has_accommodation'], [0, '0', false, 'false', 'no', 'No'], true)) {
                $hasAccommodation = 0;
            }
        }

        $search = isset($filters['search']) && is_string($filters['search']) && trim($filters['search']) !== ''
            ? trim($filters['search'])
            : null;

        return [
            'event_id' => $eventId,
            'club_ids' => $clubIds,
            'has_accommodation' => $hasAccommodation,
            'search' => $search,
        ];
    }

    /**
     * Construye la consulta agregada por (evento, club, hospedaje) sobre account_receivables.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getAggregatedQuery(array $filters): Builder
    {
        $normalized = $this->normalizeFilters($filters);
        $driver = DB::connection()->getDriverName();

        $hotelsExpression = $driver === 'sqlite'
            ? 'GROUP_CONCAT(DISTINCT s.name) as hotel_names'
            : "GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as hotel_names";

        $query = DB::table('account_receivables as ar')
            ->join('events as e', 'ar.event_id', '=', 'e.id')
            ->join('clubs as c', 'ar.club_id', '=', 'c.id')
            ->leftJoin('suppliers as s', 'ar.supplier_id', '=', 's.id')
            ->select([
                'ar.event_id',
                'e.name as event_name',
                'e.year as event_year',
                'ar.club_id',
                'c.name as club_name',
                'ar.has_accommodation',
                DB::raw($hotelsExpression),
                DB::raw('COUNT(ar.id) as accounts_count'),
                DB::raw('SUM(COALESCE(ar.players_quantity, 0)) as total_players'),
                DB::raw('SUM(COALESCE(ar.teachers_quantity, 0)) as total_teachers'),
                DB::raw('SUM(COALESCE(ar.companions_quantity, 0)) as total_companions'),
                DB::raw('SUM(COALESCE(ar.drivers_quantity, 0)) as total_drivers'),
                DB::raw('SUM(COALESCE(ar.liberated_quantity, 0)) as total_liberated'),
                DB::raw('SUM(COALESCE(ar.players_quantity, 0) + COALESCE(ar.teachers_quantity, 0) + COALESCE(ar.companions_quantity, 0) + COALESCE(ar.drivers_quantity, 0) + COALESCE(ar.liberated_quantity, 0)) as total_participants'),
            ]);

        if ($normalized['event_id'] !== null) {
            $query->where('ar.event_id', $normalized['event_id']);
        }

        if (!empty($normalized['club_ids'])) {
            $query->whereIn('ar.club_id', $normalized['club_ids']);
        }

        if ($normalized['has_accommodation'] !== null) {
            $query->where('ar.has_accommodation', $normalized['has_accommodation']);
        }

        if ($normalized['search'] !== null) {
            $searchLike = '%' . $normalized['search'] . '%';
            $query->where(function (Builder $sub) use ($searchLike) {
                $sub->where('c.name', 'like', $searchLike)
                    ->orWhere('e.name', 'like', $searchLike)
                    ->orWhere('s.name', 'like', $searchLike);
            });
        }

        return $query
            ->groupBy([
                'ar.event_id',
                'e.name',
                'e.year',
                'ar.club_id',
                'c.name',
                'ar.has_accommodation',
            ])
            ->orderBy('e.name', 'asc')
            ->orderBy('c.name', 'asc')
            ->orderByDesc('ar.has_accommodation');
    }

    /**
     * Obtiene las filas normalizadas listas para UI (DataTables) o Excel.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getRows(array $filters): Collection
    {
        return $this->getAggregatedQuery($filters)
            ->get()
            ->map(function ($row) {
                $hasAccommodation = (bool) $row->has_accommodation;
                $hotelNames = $this->formatHotelNames($row->hotel_names);
                $totalPlayers = (int) $row->total_players;
                $totalTeachers = (int) $row->total_teachers;
                $totalCompanions = (int) $row->total_companions;
                $totalDrivers = (int) $row->total_drivers;
                $totalLiberated = (int) $row->total_liberated;
                $totalParticipants = $totalPlayers + $totalTeachers + $totalCompanions + $totalDrivers + $totalLiberated;

                $eventLabel = $this->formatEventLabel($row->event_name, $row->event_year);

                return [
                    'event_id' => (int) $row->event_id,
                    'event_name' => $row->event_name,
                    'event_year' => $row->event_year,
                    'event_label' => $eventLabel,
                    'club_id' => (int) $row->club_id,
                    'club_name' => $row->club_name,
                    'has_accommodation' => $hasAccommodation,
                    'accommodation_label' => $hasAccommodation ? 'Sí' : 'No',
                    'hotel_names' => $hasAccommodation && $hotelNames !== '' ? $hotelNames : '-',
                    'accounts_count' => (int) $row->accounts_count,
                    'total_players' => $totalPlayers,
                    'total_teachers' => $totalTeachers,
                    'total_companions' => $totalCompanions,
                    'total_drivers' => $totalDrivers,
                    'total_liberated' => $totalLiberated,
                    'total_participants' => $totalParticipants,
                ];
            })
            ->values();
    }

    /**
     * Calcula los totales KPI consistentes con las filas retornadas.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    public function summarizeRows(Collection $rows): array
    {
        return [
            'total_clubs' => $rows->map(fn ($r) => $r['event_id'] . ':' . $r['club_id'])->unique()->count(),
            'clubs_with_accommodation' => $rows->where('has_accommodation', true)->count(),
            'clubs_without_accommodation' => $rows->where('has_accommodation', false)->count(),
            'total_players' => (int) $rows->sum('total_players'),
            'total_teachers' => (int) $rows->sum('total_teachers'),
            'total_companions' => (int) $rows->sum('total_companions'),
            'total_drivers' => (int) $rows->sum('total_drivers'),
            'total_liberated' => (int) $rows->sum('total_liberated'),
            'total_participants' => (int) $rows->sum('total_participants'),
        ];
    }

    /**
     * Obtiene los clubes con cuentas por cobrar registradas (opcionalmente filtrados por evento).
     *
     * @return Collection<int, object>
     */
    public function getClubsForFilter(?int $eventId = null): Collection
    {
        $query = DB::table('clubs as c')
            ->join('account_receivables as ar', 'ar.club_id', '=', 'c.id')
            ->select(['c.id', 'c.name'])
            ->distinct()
            ->orderBy('c.name', 'asc');

        if ($eventId !== null) {
            $query->where('ar.event_id', $eventId);
        }

        return $query->get();
    }

    private function formatHotelNames(?string $raw): string
    {
        if ($raw === null || trim($raw) === '') {
            return '';
        }

        $names = array_filter(array_map('trim', explode(',', $raw)), static fn ($v) => $v !== '');
        $names = array_values(array_unique($names));
        sort($names);

        return implode(', ', $names);
    }

    public function formatEventLabel(string $name, ?string $year): string
    {
        $name = trim($name);
        $year = $year !== null ? trim($year) : '';

        if ($year === '' || str_contains($name, $year)) {
            return $name;
        }

        return $name . ' - ' . $year;
    }
}
