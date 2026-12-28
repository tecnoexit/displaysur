<?php

namespace Tests\Feature;

use App\Enums\TipoMovimiento;
use App\Livewire\GestionProductos;
use App\Models\Categoria;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GestionProductosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function deposito(): User
    {
        return User::where('email', 'deposito@displaysur.com.ar')->firstOrFail();
    }

    private function producto(string $codigo): Producto
    {
        return Producto::where('codigo', $codigo)->firstOrFail();
    }

    private function estadisticasEsperadas(): array
    {
        $totales = Producto::query()
            ->selectRaw('COALESCE(SUM(stock_total), 0) as total, COALESCE(SUM(en_reparacion), 0) as en_reparacion, COALESCE(SUM(fuera_servicio), 0) as fuera_servicio')
            ->first();

        return [
            'productos' => Producto::count(),
            'categorias' => Categoria::count(),
            'total' => (int) $totales->total,
            'en_reparacion' => (int) $totales->en_reparacion,
            'fuera_servicio' => (int) $totales->fuera_servicio,
            'disponible' => (int) $totales->total - (int) $totales->en_reparacion - (int) $totales->fuera_servicio,
        ];
    }

    public function test_el_listado_muestra_productos_categorias_y_el_resumen_de_stock(): void
    {
        $this->actingAs($this->deposito())
            ->get(route('productos.index'))
            ->assertOk()
            ->assertSee('Productos')
            ->assertSee('CAB-HDMI10')
            ->assertSee('Cable HDMI 10 m')
            ->assertSee('Nuevo producto')
            ->assertSee('Stock disponible')
            ->assertSee('Disponible');

        $this->actingAs($this->deposito());

        Livewire::test(GestionProductos::class)
            ->assertViewHas('estadisticas', fn (array $estadisticas) => $estadisticas === $this->estadisticasEsperadas())
            ->assertViewHas('productos', fn ($productos) => $productos->count() === 8 && $productos->total() === Producto::count())
            ->assertViewHas('resumenes', function (array $resumenes): bool {
                $producto = $this->producto('CAB-HDMI10');

                return $resumenes[$producto->id] === [
                    'total' => 40,
                    'en_reparacion' => 2,
                    'fuera_servicio' => 3,
                    'disponible_fisico' => 35,
                    'apartado' => 0,
                    'reservado' => 0,
                    'disponible' => 35,
                ];
            });

        Livewire::test(GestionProductos::class)
            ->set('busqueda', 'TV-55-4K')
            ->assertViewHas('resumenes', function (array $resumenes): bool {
                $producto = $this->producto('TV-55-4K');

                return $resumenes[$producto->id] === [
                    'total' => 12,
                    'en_reparacion' => 1,
                    'fuera_servicio' => 0,
                    'disponible_fisico' => 11,
                    'apartado' => 0,
                    'reservado' => 0,
                    'disponible' => 11,
                ];
            });
    }

    public function test_el_deposito_puede_crear_un_producto_con_stock_inicial_y_se_registra_el_alta(): void
    {
        $deposito = $this->deposito();
        $categoria = Categoria::where('nombre', 'Televisores')->firstOrFail();
        $this->actingAs($deposito);

        Livewire::test(GestionProductos::class)
            ->call('abrirCrear')
            ->assertSet('modalAbierto', true)
            ->assertSee('Nuevo producto')
            ->set('nombre', '  Proyector láser  ')
            ->set('codigo', '  proy-4k  ')
            ->set('categoriaId', (string) $categoria->id)
            ->set('descripcion', '  Proyector para salas grandes  ')
            ->set('stockTotal', '5')
            ->set('enReparacion', '1')
            ->set('fueraServicio', '0')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('modalAbierto', false)
            ->assertSee('Producto creado correctamente.');

        $producto = $this->producto('PROY-4K');

        $this->assertSame('Proyector láser', $producto->nombre);
        $this->assertSame('Proyector para salas grandes', $producto->descripcion);
        $this->assertSame($categoria->id, $producto->categoria_id);
        $this->assertSame(5, $producto->stock_total);
        $this->assertSame(1, $producto->en_reparacion);
        $this->assertSame(0, $producto->fuera_servicio);

        $this->assertSame(1, $producto->movimientos()->count());

        $movimiento = $producto->movimientos()->firstOrFail();

        $this->assertSame(TipoMovimiento::Alta, $movimiento->tipo);
        $this->assertSame('Stock inicial', $movimiento->motivo);
        $this->assertSame($deposito->id, $movimiento->user_id);
        $this->assertSame(0, $movimiento->stock_total_anterior);
        $this->assertSame(5, $movimiento->stock_total_nuevo);
        $this->assertSame(0, $movimiento->en_reparacion_anterior);
        $this->assertSame(1, $movimiento->en_reparacion_nuevo);
        $this->assertSame(0, $movimiento->fuera_servicio_anterior);
        $this->assertSame(0, $movimiento->fuera_servicio_nuevo);

        Livewire::test(GestionProductos::class)
            ->set('busqueda', 'proyector')
            ->assertSee('Proyector láser')
            ->assertSee('PROY-4K')
            ->assertSee('Televisores');
    }

    public function test_un_producto_creado_sin_stock_no_genera_movimiento(): void
    {
        $this->actingAs($this->deposito());
        $categoria = Categoria::firstOrFail();

        Livewire::test(GestionProductos::class)
            ->call('abrirCrear')
            ->set('nombre', 'Cable de prueba')
            ->set('codigo', 'cab-test')
            ->set('categoriaId', (string) $categoria->id)
            ->set('stockTotal', '0')
            ->set('enReparacion', '0')
            ->set('fueraServicio', '0')
            ->call('guardar')
            ->assertHasNoErrors();

        $producto = $this->producto('CAB-TEST');

        $this->assertSame(0, $producto->stock_total);
        $this->assertSame(0, $producto->movimientos()->count());
    }

    public function test_la_creacion_valida_los_campos_obligatorios(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionProductos::class)
            ->call('abrirCrear')
            ->set('nombre', '')
            ->set('codigo', '')
            ->set('categoriaId', '')
            ->set('stockTotal', '')
            ->set('enReparacion', '')
            ->set('fueraServicio', '')
            ->call('guardar')
            ->assertHasErrors([
                'nombre' => 'required',
                'codigo' => 'required',
                'categoriaId' => 'required',
                'stockTotal' => 'required',
                'enReparacion' => 'required',
                'fueraServicio' => 'required',
            ])
            ->assertSet('modalAbierto', true);

        $this->assertSame(14, Producto::count());
    }

    public function test_la_creacion_valida_codigo_categoria_y_stock(): void
    {
        $this->actingAs($this->deposito());
        $categoria = Categoria::firstOrFail();

        Livewire::test(GestionProductos::class)
            ->call('abrirCrear')
            ->set('nombre', 'Producto inválido')
            ->set('codigo', 'código con espacios!')
            ->set('categoriaId', '999999')
            ->set('stockTotal', '4')
            ->set('enReparacion', '-1')
            ->set('fueraServicio', 'abc')
            ->call('guardar')
            ->assertHasErrors([
                'codigo' => 'regex',
                'categoriaId' => 'exists',
                'enReparacion' => 'min',
                'fueraServicio' => 'integer',
            ]);

        Livewire::test(GestionProductos::class)
            ->call('abrirCrear')
            ->set('nombre', 'Código repetido')
            ->set('codigo', 'tv-55-4k')
            ->set('categoriaId', (string) $categoria->id)
            ->call('guardar')
            ->assertHasErrors(['codigo' => 'unique']);

        Livewire::test(GestionProductos::class)
            ->call('abrirCrear')
            ->set('nombre', 'Stock inconsistente')
            ->set('codigo', 'STK-MAL')
            ->set('categoriaId', (string) $categoria->id)
            ->set('stockTotal', '4')
            ->set('enReparacion', '2')
            ->set('fueraServicio', '3')
            ->call('guardar')
            ->assertHasErrors(['stockTotal'])
            ->assertSee('El stock total no puede ser menor que la suma de unidades en reparación y fuera de servicio.')
            ->assertSet('modalAbierto', true);

        $this->assertDatabaseMissing('productos', ['codigo' => 'STK-MAL']);
        $this->assertSame(14, Producto::count());
    }

    public function test_el_deposito_puede_editar_un_producto_sin_alterar_su_stock(): void
    {
        $this->actingAs($this->deposito());
        $producto = $this->producto('TV-55-4K');
        $categoria = Categoria::where('nombre', 'Televisores')->firstOrFail();
        $otraCategoria = Categoria::where('nombre', 'Soportería y accesorios')->firstOrFail();

        Livewire::test(GestionProductos::class)
            ->call('abrirEditar', $producto->id)
            ->assertSet('modalAbierto', true)
            ->assertSet('nombre', 'TV LED 55" 4K')
            ->assertSet('codigo', 'TV-55-4K')
            ->assertSet('categoriaId', (string) $categoria->id)
            ->assertSet('stockTotal', '0')
            ->assertSee('Editar producto')
            ->assertSee('Stock actual: 11 disponibles')
            ->set('nombre', '  TV LED 55" 4K Pro  ')
            ->set('codigo', 'tv-55-pro')
            ->set('categoriaId', (string) $otraCategoria->id)
            ->set('descripcion', 'Nueva descripción')
            ->set('stockTotal', '999')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('modalAbierto', false)
            ->assertSee('Producto actualizado correctamente.');

        $producto->refresh();

        $this->assertSame('TV LED 55" 4K Pro', $producto->nombre);
        $this->assertSame('TV-55-PRO', $producto->codigo);
        $this->assertSame($otraCategoria->id, $producto->categoria_id);
        $this->assertSame('Nueva descripción', $producto->descripcion);
        $this->assertSame(12, $producto->stock_total);
        $this->assertSame(1, $producto->en_reparacion);
        $this->assertSame(0, $producto->fuera_servicio);
        $this->assertSame(1, $producto->movimientos()->count());
        $this->assertSame(TipoMovimiento::Alta, $producto->movimientos()->firstOrFail()->tipo);
    }

    public function test_al_editar_se_puede_conservar_el_mismo_codigo_pero_no_repetir_otro(): void
    {
        $this->actingAs($this->deposito());
        $producto = $this->producto('PAN-2X15');

        Livewire::test(GestionProductos::class)
            ->call('abrirEditar', $producto->id)
            ->set('nombre', 'Pantalla LED 2x1,5 m P3.9 Pro')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'codigo' => 'PAN-2X15',
            'nombre' => 'Pantalla LED 2x1,5 m P3.9 Pro',
        ]);

        Livewire::test(GestionProductos::class)
            ->call('abrirEditar', $producto->id)
            ->set('codigo', 'TV-75-4K')
            ->call('guardar')
            ->assertHasErrors(['codigo' => 'unique'])
            ->assertSet('modalAbierto', true);
    }

    public function test_el_deposito_puede_ajustar_el_stock_y_queda_registrado_en_movimientos(): void
    {
        $deposito = $this->deposito();
        $producto = $this->producto('TV-55-4K');
        $this->actingAs($deposito);

        Livewire::test(GestionProductos::class)
            ->call('abrirAjuste', $producto->id)
            ->assertSet('ajusteId', $producto->id)
            ->assertSet('ajusteTotal', '12')
            ->assertSet('ajusteEnReparacion', '1')
            ->assertSet('ajusteFueraServicio', '0')
            ->assertSet('ajusteMotivo', '')
            ->assertSee('Ajustar stock')
            ->assertSee('TV LED 55')
            ->set('ajusteTotal', '15')
            ->set('ajusteEnReparacion', '2')
            ->set('ajusteFueraServicio', '1')
            ->set('ajusteMotivo', '  Ingreso por compra  ')
            ->call('guardarAjuste')
            ->assertHasNoErrors()
            ->assertSet('ajusteId', null)
            ->assertSee('Stock actualizado correctamente.');

        $producto->refresh();

        $this->assertSame(15, $producto->stock_total);
        $this->assertSame(2, $producto->en_reparacion);
        $this->assertSame(1, $producto->fuera_servicio);
        $this->assertSame(2, $producto->movimientos()->count());

        $movimiento = $producto->movimientos()->orderByDesc('id')->firstOrFail();

        $this->assertSame(TipoMovimiento::Ajuste, $movimiento->tipo);
        $this->assertSame('Ingreso por compra', $movimiento->motivo);
        $this->assertSame($deposito->id, $movimiento->user_id);
        $this->assertSame(12, $movimiento->stock_total_anterior);
        $this->assertSame(15, $movimiento->stock_total_nuevo);
        $this->assertSame(1, $movimiento->en_reparacion_anterior);
        $this->assertSame(2, $movimiento->en_reparacion_nuevo);
        $this->assertSame(0, $movimiento->fuera_servicio_anterior);
        $this->assertSame(1, $movimiento->fuera_servicio_nuevo);
    }

    public function test_el_ajuste_valida_motivo_valores_negativos_inconsistencias_y_cambios(): void
    {
        $this->actingAs($this->deposito());
        $producto = $this->producto('TV-55-4K');

        Livewire::test(GestionProductos::class)
            ->call('abrirAjuste', $producto->id)
            ->set('ajusteTotal', '15')
            ->set('ajusteMotivo', '   ')
            ->call('guardarAjuste')
            ->assertHasErrors(['ajusteMotivo' => 'required'])
            ->assertSet('ajusteId', $producto->id);

        Livewire::test(GestionProductos::class)
            ->call('abrirAjuste', $producto->id)
            ->set('ajusteTotal', '-1')
            ->set('ajusteEnReparacion', 'abc')
            ->set('ajusteMotivo', 'Prueba')
            ->call('guardarAjuste')
            ->assertHasErrors([
                'ajusteTotal' => 'min',
                'ajusteEnReparacion' => 'integer',
            ]);

        Livewire::test(GestionProductos::class)
            ->call('abrirAjuste', $producto->id)
            ->set('ajusteTotal', '3')
            ->set('ajusteEnReparacion', '2')
            ->set('ajusteFueraServicio', '2')
            ->set('ajusteMotivo', 'Prueba')
            ->call('guardarAjuste')
            ->assertHasErrors(['ajusteTotal'])
            ->assertSee('El stock total no puede ser menor que la suma de unidades en reparación y fuera de servicio.');

        Livewire::test(GestionProductos::class)
            ->call('abrirAjuste', $producto->id)
            ->set('ajusteMotivo', 'Sin cambios')
            ->call('guardarAjuste')
            ->assertHasErrors(['ajusteTotal'])
            ->assertSee('No hubo cambios en el stock. Modificá al menos un valor para registrar el ajuste.');

        Livewire::test(GestionProductos::class)
            ->call('abrirAjuste', $producto->id)
            ->set('ajusteTotal', '13')
            ->set('ajusteMotivo', 'ab')
            ->call('guardarAjuste')
            ->assertHasErrors(['ajusteMotivo' => 'min']);

        $producto->refresh();

        $this->assertSame(12, $producto->stock_total);
        $this->assertSame(1, $producto->en_reparacion);
        $this->assertSame(0, $producto->fuera_servicio);
        $this->assertSame(1, $producto->movimientos()->count());
        $this->assertSame(0, Movimiento::where('tipo', TipoMovimiento::Ajuste)->count());
    }

    public function test_no_se_puede_eliminar_un_producto_con_movimientos(): void
    {
        $this->actingAs($this->deposito());
        $producto = $this->producto('TV-55-4K');

        Livewire::test(GestionProductos::class)
            ->call('pedirEliminar', $producto->id)
            ->assertSet('eliminarId', null)
            ->assertSee('No se puede eliminar el producto porque tiene movimientos registrados.');

        $this->assertDatabaseHas('productos', ['id' => $producto->id]);

        Livewire::test(GestionProductos::class)
            ->set('eliminarId', $producto->id)
            ->call('eliminar')
            ->assertSet('eliminarId', null)
            ->assertSee('No se puede eliminar el producto porque tiene movimientos registrados.');

        $this->assertDatabaseHas('productos', ['id' => $producto->id]);
    }

    public function test_el_deposito_puede_eliminar_un_producto_sin_movimientos(): void
    {
        $this->actingAs($this->deposito());
        $producto = Producto::factory()->create(['codigo' => 'TMP-001', 'nombre' => 'Producto temporal']);

        Livewire::test(GestionProductos::class)
            ->call('pedirEliminar', $producto->id)
            ->assertSet('eliminarId', $producto->id)
            ->assertSee('¿Eliminar producto?')
            ->call('cancelarEliminar')
            ->assertSet('eliminarId', null);

        $this->assertDatabaseHas('productos', ['id' => $producto->id]);

        Livewire::test(GestionProductos::class)
            ->call('pedirEliminar', $producto->id)
            ->call('eliminar')
            ->assertSet('eliminarId', null)
            ->assertSee('Producto eliminado correctamente.');

        $this->assertDatabaseMissing('productos', ['id' => $producto->id]);
    }

    public function test_la_busqueda_y_el_filtro_por_categoria_funcionan(): void
    {
        $this->actingAs($this->deposito());
        $microfonos = Categoria::where('nombre', 'Micrófonos')->firstOrFail();

        Livewire::test(GestionProductos::class)
            ->set('busqueda', 'Cable HDMI')
            ->assertSee('Cable HDMI 10 m')
            ->assertDontSee('Micrófono inalámbrico de mano')
            ->assertDontSee('TV LED 55')
            ->assertViewHas('productos', fn ($productos) => $productos->total() === 1);

        Livewire::test(GestionProductos::class)
            ->set('busqueda', 'MIC-SOLAPA')
            ->assertSee('Micrófono de solapa inalámbrico')
            ->assertDontSee('Cable HDMI 10 m')
            ->assertViewHas('productos', fn ($productos) => $productos->total() === 1);

        Livewire::test(GestionProductos::class)
            ->set('filtroCategoria', (string) $microfonos->id)
            ->assertSee('Micrófono inalámbrico de mano')
            ->assertSee('Micrófono de solapa inalámbrico')
            ->assertSee('Micrófono dinámico con pie')
            ->assertDontSee('Cable HDMI 10 m')
            ->assertViewHas('productos', fn ($productos) => $productos->total() === 3);

        Livewire::test(GestionProductos::class)
            ->set('busqueda', 'micrófono')
            ->set('filtroCategoria', (string) $microfonos->id)
            ->set('busqueda', 'micrófono')
            ->assertViewHas('productos', fn ($productos) => $productos->total() === 3)
            ->call('limpiarFiltros')
            ->assertSet('busqueda', '')
            ->assertSet('filtroCategoria', '')
            ->assertViewHas('productos', fn ($productos) => $productos->total() === Producto::count());

        Livewire::test(GestionProductos::class)
            ->set('filtroCategoria', '999999')
            ->assertViewHas('productos', fn ($productos) => $productos->total() === Producto::count());
    }

    public function test_la_busqueda_sin_resultados_muestra_el_estado_vacio(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionProductos::class)
            ->set('busqueda', 'zzzz')
            ->assertSee('No encontramos productos con esos filtros')
            ->assertViewHas('productos', fn ($productos) => $productos->total() === 0);
    }

    public function test_la_paginacion_muestra_ocho_productos_por_pagina(): void
    {
        $this->actingAs($this->deposito());
        $total = Producto::count();

        Livewire::test(GestionProductos::class)
            ->assertViewHas('productos', fn ($productos) => $productos->count() === 8 && $productos->total() === $total)
            ->call('setPage', 2)
            ->assertViewHas('productos', fn ($productos) => $productos->count() === $total - 8 && $productos->currentPage() === 2);
    }

    public function test_un_producto_sin_unidades_disponibles_se_muestra_como_sin_stock(): void
    {
        $this->actingAs($this->deposito());
        Producto::factory()->todoNoDisponible()->create([
            'nombre' => 'Equipo agotado',
            'codigo' => 'AGOTADO-1',
        ]);

        Livewire::test(GestionProductos::class)
            ->set('busqueda', 'AGOTADO-1')
            ->assertSee('Equipo agotado')
            ->assertSee('Sin stock');
    }
}
