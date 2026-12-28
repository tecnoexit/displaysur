<?php

namespace Tests\Feature;

use App\Livewire\GestionCategorias;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GestionCategoriasTest extends TestCase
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

    public function test_el_listado_muestra_las_categorias_con_su_cantidad_de_productos(): void
    {
        $this->actingAs($this->deposito())
            ->get(route('categorias.index'))
            ->assertOk()
            ->assertSee('Categorías')
            ->assertSee('Televisores')
            ->assertSee('Micrófonos')
            ->assertSee('Nueva categoría')
            ->assertSee('Categoría')
            ->assertSee(route('productos.index'));

        Livewire::test(GestionCategorias::class)
            ->assertViewHas('totalCategorias', Categoria::count())
            ->assertViewHas('totalProductos', Producto::count())
            ->assertViewHas('categorias', fn ($categorias) => $categorias->total() === Categoria::count());
    }

    public function test_el_deposito_puede_crear_una_categoria(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionCategorias::class)
            ->call('abrirCrear')
            ->assertSet('modalAbierto', true)
            ->assertSee('Nueva categoría')
            ->set('nombre', '  Iluminación  ')
            ->set('descripcion', '  Luces y efectos para escenarios  ')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('modalAbierto', false)
            ->assertSee('Categoría creada correctamente.');

        $this->assertDatabaseHas('categorias', [
            'nombre' => 'Iluminación',
            'descripcion' => 'Luces y efectos para escenarios',
        ]);

        Livewire::test(GestionCategorias::class)
            ->set('busqueda', 'Iluminación')
            ->assertSee('Iluminación')
            ->assertSee('Luces y efectos para escenarios');
    }

    public function test_la_categoria_permite_descripcion_vacia(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionCategorias::class)
            ->call('abrirCrear')
            ->set('nombre', 'Varios')
            ->set('descripcion', '   ')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categorias', ['nombre' => 'Varios', 'descripcion' => null]);
    }

    public function test_la_creacion_valida_nombre_obligatorio_longitud_y_duplicados(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionCategorias::class)
            ->call('abrirCrear')
            ->set('nombre', '')
            ->call('guardar')
            ->assertHasErrors(['nombre' => 'required'])
            ->assertSee('El campo nombre es obligatorio.')
            ->assertSet('modalAbierto', true);

        Livewire::test(GestionCategorias::class)
            ->call('abrirCrear')
            ->set('nombre', 'Televisores')
            ->call('guardar')
            ->assertHasErrors(['nombre' => 'unique'])
            ->assertSet('modalAbierto', true);

        Livewire::test(GestionCategorias::class)
            ->call('abrirCrear')
            ->set('nombre', str_repeat('a', 81))
            ->set('descripcion', str_repeat('b', 256))
            ->call('guardar')
            ->assertHasErrors(['nombre' => 'max', 'descripcion' => 'max']);

        $this->assertSame(6, Categoria::count());
    }

    public function test_el_deposito_puede_editar_una_categoria(): void
    {
        $this->actingAs($this->deposito());
        $categoria = Categoria::where('nombre', 'Televisores')->firstOrFail();

        Livewire::test(GestionCategorias::class)
            ->call('abrirEditar', $categoria->id)
            ->assertSet('modalAbierto', true)
            ->assertSet('nombre', 'Televisores')
            ->assertSee('Editar categoría')
            ->set('nombre', '  Televisores y monitores  ')
            ->set('descripcion', 'Pantallas para eventos')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('modalAbierto', false)
            ->assertSee('Categoría actualizada correctamente.');

        $categoria->refresh();
        $this->assertSame('Televisores y monitores', $categoria->nombre);
        $this->assertSame('Pantallas para eventos', $categoria->descripcion);
    }

    public function test_al_editar_se_puede_conservar_el_mismo_nombre_pero_no_repetir_otro(): void
    {
        $this->actingAs($this->deposito());
        $categoria = Categoria::where('nombre', 'Micrófonos')->firstOrFail();

        Livewire::test(GestionCategorias::class)
            ->call('abrirEditar', $categoria->id)
            ->set('descripcion', 'Micrófonos y accesorios')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categorias', [
            'id' => $categoria->id,
            'nombre' => 'Micrófonos',
            'descripcion' => 'Micrófonos y accesorios',
        ]);

        Livewire::test(GestionCategorias::class)
            ->call('abrirEditar', $categoria->id)
            ->set('nombre', 'Televisores')
            ->call('guardar')
            ->assertHasErrors(['nombre' => 'unique'])
            ->assertSet('modalAbierto', true);
    }

    public function test_el_modal_se_puede_cerrar_sin_guardar_cambios(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionCategorias::class)
            ->call('abrirCrear')
            ->set('nombre', 'Sin guardar')
            ->call('cerrarModal')
            ->assertSet('modalAbierto', false)
            ->assertSet('nombre', '')
            ->assertSet('categoriaId', null);

        $this->assertDatabaseMissing('categorias', ['nombre' => 'Sin guardar']);
    }

    public function test_no_se_puede_eliminar_una_categoria_con_productos(): void
    {
        $this->actingAs($this->deposito());
        $categoria = Categoria::where('nombre', 'Televisores')->firstOrFail();
        $productos = $categoria->productos()->count();

        Livewire::test(GestionCategorias::class)
            ->call('pedirEliminar', $categoria->id)
            ->assertSet('eliminarId', null)
            ->assertSee('No se puede eliminar la categoría porque tiene')
            ->assertSee('productos asociados');

        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);
        $this->assertSame($productos, $categoria->productos()->count());

        Livewire::test(GestionCategorias::class)
            ->set('eliminarId', $categoria->id)
            ->call('eliminar')
            ->assertSet('eliminarId', null)
            ->assertSee('No se puede eliminar la categoría porque tiene productos asociados.');

        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);
    }

    public function test_el_deposito_puede_eliminar_una_categoria_sin_productos(): void
    {
        $this->actingAs($this->deposito());
        $categoria = Categoria::create(['nombre' => 'Categoría temporal', 'descripcion' => null]);

        Livewire::test(GestionCategorias::class)
            ->call('pedirEliminar', $categoria->id)
            ->assertSet('eliminarId', $categoria->id)
            ->assertSet('eliminarNombre', 'Categoría temporal')
            ->assertSee('¿Eliminar categoría?')
            ->call('cancelarEliminar')
            ->assertSet('eliminarId', null)
            ->assertDontSee('¿Eliminar categoría?');

        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);

        Livewire::test(GestionCategorias::class)
            ->call('pedirEliminar', $categoria->id)
            ->call('eliminar')
            ->assertSet('eliminarId', null)
            ->assertSee('Categoría eliminada correctamente.');

        $this->assertDatabaseMissing('categorias', ['id' => $categoria->id]);
    }

    public function test_la_busqueda_filtra_por_nombre_y_descripcion(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionCategorias::class)
            ->set('busqueda', 'Micrófonos')
            ->assertSee('Micrófonos')
            ->assertDontSee('Televisores')
            ->assertViewHas('categorias', fn ($categorias) => $categorias->total() === 1);

        Livewire::test(GestionCategorias::class)
            ->set('busqueda', 'escenarios')
            ->assertSee('Pantallas LED')
            ->assertDontSee('Televisores')
            ->assertViewHas('categorias', fn ($categorias) => $categorias->total() === 1);

        Livewire::test(GestionCategorias::class)
            ->set('busqueda', 'zzzz')
            ->assertSee('No encontramos categorías con esa búsqueda')
            ->assertViewHas('categorias', fn ($categorias) => $categorias->total() === 0);

        Livewire::test(GestionCategorias::class)
            ->set('busqueda', 'zzzz')
            ->call('limpiarFiltros')
            ->assertSet('busqueda', '')
            ->assertViewHas('categorias', fn ($categorias) => $categorias->total() === Categoria::count());
    }
}
