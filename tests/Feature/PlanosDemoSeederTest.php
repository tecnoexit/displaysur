<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Models\User;
use App\Services\PlanoService;
use Database\Seeders\PlanosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanosDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function pedido(int $numero): Pedido
    {
        return Pedido::where('codigo', 'PED-'.now()->year.'-'.str_pad((string) $numero, 4, '0', STR_PAD_LEFT))
            ->firstOrFail();
    }

    public function test_el_seedero_crea_el_plano_demo_del_congreso_con_todos_los_tipos(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();
        $pedido = $this->pedido(1);

        $this->assertSame(1, PlanoEvento::count());

        $plano = $pedido->plano()->with('usuario')->firstOrFail();

        $this->assertSame($admin->id, $plano->user_id);
        $this->assertSame($admin->name, $plano->usuario->name);
        $this->assertSame(22, $plano->totalElementos());
        $this->assertCount(22, $plano->elementos());

        $contenido = $plano->contenido;
        $this->assertSame(PlanoService::VERSION, $contenido['version']);
        $this->assertSame(1600, $contenido['escenario']['ancho']);
        $this->assertSame(1000, $contenido['escenario']['alto']);

        $tipos = collect($contenido['elementos'])->pluck('tipo')->unique()->sort()->values()->all();
        $esperados = collect(PlanoService::TIPOS)->sort()->values()->all();
        $this->assertSame($esperados, $tipos);

        foreach ($contenido['elementos'] as $elemento) {
            $this->assertArrayHasKey($elemento['tipo'], PlanoService::ETIQUETAS);
            $this->assertMatchesRegularExpression(PlanoService::REGEX_COLOR, $elemento['color']);
        }

        $nombres = collect($contenido['elementos'])->pluck('nombre');
        $this->assertContains('Pantalla LED principal', $nombres);
        $this->assertContains('Escenario principal', $nombres);
        $this->assertContains('Cabina de traducción', $nombres);
        $this->assertContains('Zona de acreditaciones', $nombres);
        $this->assertContains('Pasillo central', $nombres);
    }

    public function test_el_plano_demo_es_valido_para_el_servicio(): void
    {
        $plano = $this->pedido(1)->plano()->firstOrFail();
        $limpio = app(PlanoService::class)->validar($plano->contenido);

        $this->assertSame(json_encode($limpio), json_encode($plano->contenido));
    }

    public function test_el_seedero_es_idempotente_y_no_pisa_cambios_existentes(): void
    {
        $plano = $this->pedido(1)->plano()->firstOrFail();
        $actualizadoEn = $plano->updated_at->toDateTimeString();
        $contenidoOriginal = $plano->contenido;

        $this->travel(5)->minutes();

        $this->seed(PlanosDemoSeeder::class);

        $this->assertSame(1, PlanoEvento::count());
        $this->assertSame(22, $plano->fresh()->totalElementos());
        $this->assertSame($actualizadoEn, $plano->fresh()->updated_at->toDateTimeString());
        $this->assertSame(json_encode($contenidoOriginal), json_encode($plano->fresh()->contenido));
    }

    public function test_el_seedero_no_crea_planos_para_los_demas_pedidos(): void
    {
        $this->seed(PlanosDemoSeeder::class);

        $this->assertNull($this->pedido(2)->plano);
        $this->assertNull($this->pedido(3)->plano);
        $this->assertNull($this->pedido(4)->plano);
    }
}
