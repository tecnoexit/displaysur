<?php

namespace App\Http\Controllers;

use App\Enums\EstadoIncidencia;
use App\Enums\EstadoPedido;
use App\Enums\Rol;
use App\Models\Categoria;
use App\Models\Incidencia;
use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $usuario = $request->user()->load('roles');
        $hora = (int) now()->format('G');

        $saludo = match (true) {
            $hora < 12 => 'Buen día',
            $hora < 20 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        $esAdmin = $usuario->esAdministrador();

        $estadisticas = null;
        if ($esAdmin) {
            $estadisticas = [
                'total' => User::count(),
                'administradores' => User::role(Rol::Administrador->value)->count(),
                'deposito' => User::role(Rol::Deposito->value)->count(),
            ];
        }

        $totalesInventario = Producto::query()
            ->selectRaw('COALESCE(SUM(stock_total), 0) as total, COALESCE(SUM(en_reparacion), 0) as en_reparacion, COALESCE(SUM(fuera_servicio), 0) as fuera_servicio')
            ->first();

        $inventario = [
            'productos' => Producto::count(),
            'categorias' => Categoria::count(),
            'total' => (int) $totalesInventario->total,
            'en_reparacion' => (int) $totalesInventario->en_reparacion,
            'fuera_servicio' => (int) $totalesInventario->fuera_servicio,
            'disponible' => max(0, (int) $totalesInventario->total - (int) $totalesInventario->en_reparacion - (int) $totalesInventario->fuera_servicio),
        ];

        $conteosPedidos = Pedido::query()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $pedidos = [
            'total' => (int) $conteosPedidos->sum(),
            'borrador' => (int) ($conteosPedidos[EstadoPedido::Borrador->value] ?? 0),
            'confirmado' => (int) ($conteosPedidos[EstadoPedido::Confirmado->value] ?? 0),
            'preparado' => (int) ($conteosPedidos[EstadoPedido::Preparado->value] ?? 0),
            'en_evento' => (int) ($conteosPedidos[EstadoPedido::EnEvento->value] ?? 0),
        ];

        $pedidosEnEvento = Pedido::with('items')
            ->where('estado', EstadoPedido::EnEvento->value)
            ->get();

        $devoluciones = [
            'en_evento' => $pedidosEnEvento->count(),
            'pendientes' => $pedidosEnEvento->sum(fn (Pedido $pedido) => $pedido->pendienteDeDevolucion()),
            'cerrados' => (int) ($conteosPedidos[EstadoPedido::Cerrado->value] ?? 0),
            'incidencias_pendientes' => Incidencia::where('estado', EstadoIncidencia::Pendiente->value)->count(),
            'incidencias_resueltas' => Incidencia::where('estado', '!=', EstadoIncidencia::Pendiente->value)->count(),
        ];

        $planes = PlanoEvento::all();
        $conPlano = $planes->count();

        $planos = [
            'pedidos' => $pedidos['total'],
            'con_plano' => $conPlano,
            'sin_plano' => max(0, $pedidos['total'] - $conPlano),
            'elementos' => (int) $planes->sum(fn (PlanoEvento $plano) => $plano->totalElementos()),
        ];

        return view('dashboard', [
            'usuario' => $usuario,
            'esAdmin' => $esAdmin,
            'saludo' => $saludo,
            'fechaHoy' => ucfirst(now()->translatedFormat('l j \d\e F \d\e Y')),
            'estadisticas' => $estadisticas,
            'inventario' => $inventario,
            'pedidos' => $pedidos,
            'devoluciones' => $devoluciones,
            'planos' => $planos,
            'etapas' => $this->etapas(),
        ]);
    }

    /**
     * @return array<int, array{nombre: string, detalle: string, estado: string}>
     */
    private function etapas(): array
    {
        return [
            ['nombre' => 'Base y roles', 'detalle' => 'Acceso, usuarios, permisos y diseño base.', 'estado' => 'completada'],
            ['nombre' => 'Depósito', 'detalle' => 'Categorías, productos, stock y movimientos.', 'estado' => 'completada'],
            ['nombre' => 'Pedidos', 'detalle' => 'Reservas por fechas, estados y hoja de armado.', 'estado' => 'completada'],
            ['nombre' => 'Devoluciones', 'detalle' => 'Parciales, traslados directos e incidencias.', 'estado' => 'completada'],
            ['nombre' => 'Plano del evento', 'detalle' => 'Editor táctil, JSON, exportación PNG e impresión.', 'estado' => 'completada'],
        ];
    }
}
