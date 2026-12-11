<?php

namespace App\Exports;

use App\Models\Club;
use App\Models\Event;
use App\Services\ClubAccommodationReportService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithPreCalculateFormulas;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClubAccommodationExport implements FromArray, WithStyles, WithColumnWidths, WithTitle, ShouldAutoSize, WithStrictNullComparison, WithPreCalculateFormulas
{
    /** @var array<string, mixed> */
    protected array $filters;

    protected ClubAccommodationReportService $service;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(array $filters, ?ClubAccommodationReportService $service = null)
    {
        $this->filters = $filters;
        $this->service = $service ?? app(ClubAccommodationReportService::class);
    }

    public function array(): array
    {
        $normalized = $this->service->normalizeFilters($this->filters);
        $rows = $this->service->getRows($normalized);
        $summary = $this->service->summarizeRows($rows);

        $eventLabel = 'Todos los eventos';
        if ($normalized['event_id'] !== null) {
            $event = Event::find($normalized['event_id']);
            $eventLabel = $event
                ? $this->service->formatEventLabel($event->name, $event->year)
                : 'Evento #' . $normalized['event_id'];
        }

        $accommodationLabel = match ($normalized['has_accommodation']) {
            1 => 'Sí (Con hospedaje)',
            0 => 'No (Sin hospedaje)',
            default => 'Todos',
        };

        $clubsLabel = 'Todos';
        if (!empty($normalized['club_ids'])) {
            $clubNames = Club::whereIn('id', $normalized['club_ids'])
                ->orderBy('name', 'asc')
                ->pluck('name')
                ->toArray();
            $clubsLabel = !empty($clubNames) ? implode(', ', $clubNames) : 'Seleccionados';
        }

        // Nota: Usar [''] en filas separadoras para que Maatwebsite\Excel no omita filas vacías []
        $data = [
            ['REPORTE DE CLUBS POR EVENTO, HOSPEDAJE Y PARTICIPANTES'], // Fila 1
            [''],                                                         // Fila 2
            ['Evento:', $eventLabel],                                     // Fila 3
            ['Clubes:', $clubsLabel],                                     // Fila 4
            ['Hospedaje:', $accommodationLabel],                          // Fila 5
            ['Fecha de generación:', now()->format('d/m/Y H:i')],         // Fila 6
            [''],                                                         // Fila 7
            [                                                             // Fila 8 (Encabezado)
                'Evento',
                'Club',
                'Hospedaje',
                'Hotel',
                'Jugadores',
                'Profesores',
                'Acompañantes',
                'Choferes',
                'Liberados',
                'Total Participantes',
            ],
        ];

        $firstDataRow = count($data) + 1; // Fila 9

        foreach ($rows as $row) {
            $currentRow = count($data) + 1;
            $data[] = [
                $row['event_label'],
                $row['club_name'],
                $row['accommodation_label'],
                $row['hotel_names'],
                (int) $row['total_players'],
                (int) $row['total_teachers'],
                (int) $row['total_companions'],
                (int) $row['total_drivers'],
                (int) $row['total_liberated'],
                "=SUM(E{$currentRow}:I{$currentRow})",
            ];
        }

        $lastDataRow = count($data);
        $hasDataRows = $lastDataRow >= $firstDataRow;

        $data[] = [
            'TOTAL GENERAL',
            $summary['total_clubs'] . ' club(s)',
            '',
            '',
            $hasDataRows ? "=SUM(E{$firstDataRow}:E{$lastDataRow})" : 0,
            $hasDataRows ? "=SUM(F{$firstDataRow}:F{$lastDataRow})" : 0,
            $hasDataRows ? "=SUM(G{$firstDataRow}:G{$lastDataRow})" : 0,
            $hasDataRows ? "=SUM(H{$firstDataRow}:H{$lastDataRow})" : 0,
            $hasDataRows ? "=SUM(I{$firstDataRow}:I{$lastDataRow})" : 0,
            $hasDataRows ? "=SUM(J{$firstDataRow}:J{$lastDataRow})" : 0,
        ];

        return $data;
    }

    public function styles(Worksheet $sheet)
    {
        $lastColumn = 'J';
        $highestRow = $sheet->getHighestRow();

        // Detectar dinámicamente la fila real de encabezado y de totales en la hoja
        $headerRow = 0;
        $totalRow = 0;
        for ($row = 1; $row <= $highestRow; $row++) {
            $cellA = (string) $sheet->getCell("A{$row}")->getValue();
            if ($cellA === 'Evento') {
                $headerRow = $row;
            } elseif ($cellA === 'TOTAL GENERAL') {
                $totalRow = $row;
            }
        }

        // Título principal
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new Color('1E3A8A'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Etiquetas de metadatos (filas 3 a 6)
        $sheet->getStyle('A3:A6')->getFont()->setBold(true);

        // Encabezado de tabla (siempre sobre la fila real del encabezado)
        if ($headerRow > 0) {
            $headerRange = "A{$headerRow}:{$lastColumn}{$headerRow}";
            $sheet->getStyle($headerRange)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('1E3A8A');
            $sheet->getStyle($headerRange)->getFont()
                ->setBold(true)
                ->setColor(new Color('FFFFFF'));
            $sheet->getStyle($headerRange)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
        }

        // Cuerpo de la tabla, formatos numéricos y fila final de totales
        if ($headerRow > 0 && $totalRow > $headerRow) {
            $tableRange = "A{$headerRow}:{$lastColumn}{$totalRow}";
            $sheet->getStyle($tableRange)->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->setColor(new Color('CBD5E1'));

            $firstDataRow = $headerRow + 1;

            // Centrar columna Hospedaje (C)
            $sheet->getStyle("C{$firstDataRow}:C{$totalRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Alinear a la derecha todas las columnas numéricas (E..J)
            $sheet->getStyle("E{$firstDataRow}:J{$totalRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            // Formato numérico en categorías (E..I)
            $sheet->getStyle("E{$firstDataRow}:I{$totalRow}")
                ->getNumberFormat()->setFormatCode('#,##0');

            // Formato numérico en Total Participantes (J): muestra guion "-" cuando la suma es 0
            $sheet->getStyle("J{$firstDataRow}:J{$totalRow}")
                ->getNumberFormat()->setFormatCode('#,##0;-#,##0;"-"');
            $sheet->getStyle("J{$firstDataRow}:J{$totalRow}")
                ->getFont()->setBold(true);

            // Fila de totales al final real de los datos
            $totalRange = "A{$totalRow}:{$lastColumn}{$totalRow}";
            $sheet->getStyle($totalRange)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('DBEAFE');
            $sheet->getStyle($totalRange)->getFont()
                ->setBold(true)
                ->setColor(new Color('1E3A8A'));
        }
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 32,
            'C' => 14,
            'D' => 30,
            'E' => 14,
            'F' => 14,
            'G' => 16,
            'H' => 14,
            'I' => 14,
            'J' => 20,
        ];
    }

    public function title(): string
    {
        return 'Clubs y Hospedaje';
    }
}
