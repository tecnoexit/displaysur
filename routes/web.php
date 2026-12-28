<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HojaDeArmadoController;
use App\Models\Categoria;
use App\Models\Movimiento;
use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/inicio');

Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [LoginController::class, 'create'])->name('login');
    Route::post('/ingresar', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/salir', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/inicio', DashboardController::class)->name('dashboard');

    Route::get('/usuarios', fn () => view('usuarios.index'))
        ->middleware('can:viewAny,'.User::class)
        ->name('usuarios.index');

    Route::get('/categorias', fn () => view('categorias.index'))
        ->middleware('can:viewAny,'.Categoria::class)
        ->name('categorias.index');

    Route::get('/productos', fn () => view('productos.index'))
        ->middleware('can:viewAny,'.Producto::class)
        ->name('productos.index');

    Route::get('/movimientos', fn () => view('movimientos.index'))
        ->middleware('can:viewAny,'.Movimiento::class)
        ->name('movimientos.index');

    Route::get('/pedidos', fn () => view('pedidos.index'))
        ->middleware('can:viewAny,'.Pedido::class)
        ->name('pedidos.index');

    Route::get('/pedidos/{pedido}/hoja-de-armado', HojaDeArmadoController::class)
        ->name('pedidos.hoja-de-armado');

    Route::get('/pedidos/{pedido}/plano', fn (Pedido $pedido) => view('planos.editor', ['pedido' => $pedido]))
        ->middleware('can:viewAny,'.PlanoEvento::class)
        ->name('pedidos.plano');

    Route::get('/planos', fn () => view('planos.index'))
        ->middleware('can:viewAny,'.PlanoEvento::class)
        ->name('planos.index');

    Route::get('/devoluciones', fn () => view('devoluciones.index'))
        ->middleware('can:devoluciones.ver')
        ->name('devoluciones.index');
});
