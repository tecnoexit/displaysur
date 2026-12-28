<?php

namespace App\Livewire;

use App\Models\Pedido;
use App\Models\PlanoEvento;
use Livewire\Component;
use Livewire\WithPagination;

class GestionPlanos extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public string $filtroPlano = 'todos';

    public function mount(): void
    {
        $this->authorize('viewAny', PlanoEvento::class);
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroPlano(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset('busqueda', 'filtroPlano');
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', PlanoEvento::class);

        $busqueda = trim($this->busqueda);
        $filtro = in_array($this->filtroPlano, ['todos', 'con', 'sin'], true) ? $this->filtroPlano : 'todos';

        $pedidos = Pedido::query()
            ->with('plano.usuario')
            ->withCount('items')
            ->when($busqueda !== '', function ($consulta) use ($busqueda): void {
                $consulta->where(function ($q) use ($busqueda): void {
                    $q->where('codigo', 'like', "%{$busqueda}%")
                        ->orWhere('cliente', 'like', "%{$busqueda}%")
                        ->orWhere('evento', 'like', "%{$busqueda}%")
                        ->orWhere('lugar', 'like', "%{$busqueda}%");
                });
            })
            ->when($filtro === 'con', fn ($q) => $q->whereHas('plano'))
            ->when($filtro === 'sin', fn ($q) => $q->whereDoesntHave('plano'))
            ->orderByDesc('fecha_salida')
            ->orderByDesc('codigo')
            ->paginate(8);

        $total = Pedido::count();
        $conPlano = Pedido::whereHas('plano')->count();
        $elementos = PlanoEvento::all()->sum(fn (PlanoEvento $plano) => $plano->totalElementos());

        return view('livewire.gestion-planos', [
            'pedidos' => $pedidos,
            'estadisticas' => [
                'total' => $total,
                'con_plano' => $conPlano,
                'sin_plano' => $total - $conPlano,
                'elementos' => (int) $elementos,
            ],
            'hayFiltros' => $busqueda !== '' || $filtro !== 'todos',
            'puedeEditar' => (bool) auth()->user()?->can('create', PlanoEvento::class),
        ]);
    }
}
