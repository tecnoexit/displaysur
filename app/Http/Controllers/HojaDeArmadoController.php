<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\View\View;

class HojaDeArmadoController extends Controller
{
    public function __invoke(Pedido $pedido): View
    {
        $this->authorize('imprimir', $pedido);

        $pedido->load(['items.producto.categoria', 'usuario']);

        return view('pedidos.hoja-de-armado', [
            'pedido' => $pedido,
        ]);
    }
}
