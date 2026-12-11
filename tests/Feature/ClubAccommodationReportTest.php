<?php

namespace Tests\Feature;

use App\Exports\ClubAccommodationExport;
use App\Models\AccountReceivable;
use App\Models\CategoryEgress;
use App\Models\CategorySupplier;
use App\Models\Club;
use App\Models\Currency;
use App\Models\Event;
use App\Models\SubcategorySupplier;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClubAccommodationReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Currency $currency;
    private Event $eventA;
    private Event $eventB;
    private Club $clubAlpha;
    private Club $clubBeta;
    private Club $clubGamma;
    private Supplier $hotelOne;
    private Supplier $hotelTwo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->currency = Currency::create(['name' => 'Pesos', 'symbol' => '$']);

        $categoryEgress = CategoryEgress::create(['name' => 'Proveedores']);
        $categorySupplier = CategorySupplier::create(['name' => 'Hotel']);
        $subcategorySupplier = SubcategorySupplier::create([
            'category_supplier_id' => $categorySupplier->id,
            'name' => '3 Estrellas',
        ]);

        // Inserción directa en suppliers para compatibilidad con el esquema de migraciones en SQLite
        $hotelOneId = DB::table('suppliers')->insertGetId([
            'category_egress_id' => $categoryEgress->id,
            'category_supplier_id' => $categorySupplier->id,
            'subcategory_supplier_id' => $subcategorySupplier->id,
            'name' => 'Hotel Sol',
            'representant' => 'Juan Perez',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $hotelTwoId = DB::table('suppliers')->insertGetId([
            'category_egress_id' => $categoryEgress->id,
            'category_supplier_id' => $categorySupplier->id,
            'subcategory_supplier_id' => $subcategorySupplier->id,
            'name' => 'Hotel Mar',
            'representant' => 'Ana Gomez',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->hotelOne = Supplier::findOrFail($hotelOneId);
        $this->hotelTwo = Supplier::findOrFail($hotelTwoId);

        $this->eventA = Event::create([
            'name' => 'Copa Verano',
            'start_date' => '2026-01-10',
            'end_date' => '2026-01-20',
            'year' => '2026',
        ]);

        $this->eventB = Event::create([
            'name' => 'Copa Invierno',
            'start_date' => '2026-07-10',
            'end_date' => '2026-07-20',
            'year' => '2026',
        ]);

        $this->clubAlpha = Club::create(['name' => 'Club Alpha']);
        $this->clubBeta = Club::create(['name' => 'Club Beta']);
        $this->clubGamma = Club::create(['name' => 'Club Gamma']);

        // Club Alpha en Evento A: 2 cuentas SIN hospedaje (debe consolidar 16+41=57 jugadores, 2+1=3 profesores, 4+2=6 acompañantes, 1+0=1 chofer, 1+1=2 liberados)
        $this->createReceivable($this->eventA, $this->clubAlpha, false, $this->hotelOne, 16, 2, 4, 1, 1);
        $this->createReceivable($this->eventA, $this->clubAlpha, false, $this->hotelOne, 41, 1, 2, 0, 1);

        // Club Beta en Evento A: 1 cuenta CON hospedaje en Hotel Sol
        $this->createReceivable($this->eventA, $this->clubBeta, true, $this->hotelOne, 25, 3, 5, 2, 1);

        // Club Gamma en Evento B: 1 cuenta CON hospedaje en Hotel Mar
        $this->createReceivable($this->eventB, $this->clubGamma, true, $this->hotelTwo, 30, 4, 6, 1, 2);
    }

    private function createReceivable(
        Event $event,
        Club $club,
        bool $hasAccommodation,
        Supplier $supplier,
        int $players,
        int $teachers,
        int $companions = 0,
        int $drivers = 0,
        int $liberated = 0
    ): AccountReceivable {
        return AccountReceivable::create([
            'club_id' => $club->id,
            'event_id' => $event->id,
            'currency_id' => $this->currency->id,
            'supplier_id' => $supplier->id,
            'date' => '2026-01-05',
            'has_accommodation' => $hasAccommodation,
            'players_quantity' => $players,
            'player_price' => 100,
            'total_players' => $players * 100,
            'teachers_quantity' => $teachers,
            'teacher_price' => 50,
            'total_teachers' => $teachers * 50,
            'companions_quantity' => $companions,
            'companion_price' => 50,
            'total_companions' => $companions * 50,
            'drivers_quantity' => $drivers,
            'driver_price' => 50,
            'total_drivers' => $drivers * 50,
            'liberated_quantity' => $liberated,
            'total_people' => $players + $teachers + $companions + $drivers + $liberated,
            'total_amount' => ($players * 100) + (($teachers + $companions + $drivers) * 50),
            'status' => 'Pendiente',
        ]);
    }

    public function test_guests_cannot_access_club_accommodation_report(): void
    {
        $this->get(route('report.clubAccommodationStatement'))
            ->assertRedirect(route('login'));

        $this->get(route('report.clubAccommodationStatementExcel'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_report_and_submenu(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('report.clubAccommodationStatement'));

        $response->assertOk()
            ->assertSee('Clubs y Hospedaje')
            ->assertSee('Hotel')
            ->assertSee('Jugadores')
            ->assertSee('Profesores')
            ->assertSee('Acompañantes')
            ->assertSee('Choferes')
            ->assertSee('Liberados')
            ->assertSee('Total Participantes');
    }

    public function test_ajax_consolidates_multiple_receivables_and_filters_correctly(): void
    {
        // Filtro por Evento A (todos los hospedajes)
        $response = $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('report.clubAccommodationStatement', [
                'event_id' => $this->eventA->id,
            ]));

        $response->assertOk();

        $rows = collect($response->json('data'));
        $this->assertCount(2, $rows);

        $alphaRow = $rows->firstWhere('club_id', $this->clubAlpha->id);
        $this->assertEquals(57, $alphaRow['total_players']);
        $this->assertEquals(3, $alphaRow['total_teachers']);
        $this->assertEquals(6, $alphaRow['total_companions']);
        $this->assertEquals(1, $alphaRow['total_drivers']);
        $this->assertEquals(2, $alphaRow['total_liberated']);
        $this->assertEquals(69, $alphaRow['total_participants']);
        $this->assertFalse($alphaRow['has_accommodation']);
        $this->assertEquals('-', $alphaRow['hotel_names']);

        $betaRow = $rows->firstWhere('club_id', $this->clubBeta->id);
        $this->assertEquals(25, $betaRow['total_players']);
        $this->assertEquals(3, $betaRow['total_teachers']);
        $this->assertEquals(5, $betaRow['total_companions']);
        $this->assertEquals(2, $betaRow['total_drivers']);
        $this->assertEquals(1, $betaRow['total_liberated']);
        $this->assertEquals(36, $betaRow['total_participants']);
        $this->assertTrue($betaRow['has_accommodation']);
        $this->assertEquals('Hotel Sol', $betaRow['hotel_names']);

        $summary = $response->json('summary');
        $this->assertEquals(2, $summary['total_clubs']);
        $this->assertEquals(1, $summary['clubs_with_accommodation']);
        $this->assertEquals(1, $summary['clubs_without_accommodation']);
        $this->assertEquals(82, $summary['total_players']);
        $this->assertEquals(6, $summary['total_teachers']);
        $this->assertEquals(11, $summary['total_companions']);
        $this->assertEquals(3, $summary['total_drivers']);
        $this->assertEquals(3, $summary['total_liberated']);
        $this->assertEquals(105, $summary['total_participants']);

        // Filtro por Evento A + Con Hospedaje (1)
        $withAccResponse = $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('report.clubAccommodationStatement', [
                'event_id' => $this->eventA->id,
                'has_accommodation' => '1',
            ]));

        $withAccResponse->assertOk();
        $withAccRows = collect($withAccResponse->json('data'));
        $this->assertCount(1, $withAccRows);
        $this->assertEquals($this->clubBeta->id, $withAccRows->first()['club_id']);
        $this->assertEquals(25, $withAccResponse->json('summary.total_players'));

        // Filtro por Club específico
        $clubResponse = $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('report.clubAccommodationStatement', [
                'event_id' => $this->eventA->id,
                'club_ids' => [$this->clubAlpha->id],
            ]));

        $clubResponse->assertOk();
        $this->assertCount(1, $clubResponse->json('data'));
        $this->assertEquals(57, $clubResponse->json('summary.total_players'));
    }

    public function test_clubs_by_event_endpoint_returns_only_clubs_for_that_event(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson(route('report.clubsByEvent', ['eventId' => $this->eventA->id]));

        $response->assertOk();
        $clubIds = collect($response->json())->pluck('id')->all();

        $this->assertContains($this->clubAlpha->id, $clubIds);
        $this->assertContains($this->clubBeta->id, $clubIds);
        $this->assertNotContains($this->clubGamma->id, $clubIds);
    }

    public function test_excel_export_generates_valid_file_and_expected_totals(): void
    {
        // Verificar estructura exacta del array del export
        $export = new ClubAccommodationExport([
            'event_id' => $this->eventA->id,
            'has_accommodation' => '1',
        ]);

        $matrix = $export->array();
        $headerRow = $matrix[7];
        $dataRow = $matrix[8];
        $totalRow = $matrix[9];

        $this->assertEquals([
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
        ], $headerRow);

        $this->assertEquals('Club Beta', $dataRow[1]);
        $this->assertEquals('Sí', $dataRow[2]);
        $this->assertEquals('Hotel Sol', $dataRow[3]);
        $this->assertSame(25, $dataRow[4]);
        $this->assertSame(3, $dataRow[5]);
        $this->assertSame(5, $dataRow[6]);
        $this->assertSame(2, $dataRow[7]);
        $this->assertSame(1, $dataRow[8]);
        $this->assertSame('=SUM(E9:I9)', $dataRow[9]);

        $this->assertEquals('TOTAL GENERAL', $totalRow[0]);
        $this->assertSame('=SUM(E9:E9)', $totalRow[4]);
        $this->assertSame('=SUM(F9:F9)', $totalRow[5]);
        $this->assertSame('=SUM(G9:G9)', $totalRow[6]);
        $this->assertSame('=SUM(H9:H9)', $totalRow[7]);
        $this->assertSame('=SUM(I9:I9)', $totalRow[8]);
        $this->assertSame('=SUM(J9:J9)', $totalRow[9]);

        // Verificar descarga HTTP del archivo .xlsx
        $download = $this->actingAs($this->user)
            ->get(route('report.clubAccommodationStatementExcel', [
                'event_id' => $this->eventA->id,
                'has_accommodation' => '1',
            ]));

        $download->assertOk();
        $this->assertStringContainsString(
            'reporte-clubs-hospedaje-copa-verano-2026-',
            (string) $download->headers->get('content-disposition')
        );
    }
}
