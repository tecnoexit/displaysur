<?php

namespace App\Livewire;

use App\Enums\TipoMovimiento;
use App\Models\Movimiento;
use Livewire\Component;
use Livewire\WithPagination;

class HistorialMovimientos extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public string $filtroTipo = '';

    public string $desde = '';

    public string $hasta = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Movimiento::class);
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroTipo(): void
    {
        $this->resetPage();
    }

    public function updatingDesde(): void
    {
        $this->resetPage();
    }

    public function updatingHasta(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset('busqueda', 'filtroTipo', 'desde', 'hasta');
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', Movimiento::class);

        $texto = trim($this->busqueda);
        $tipo = TipoMovimiento::tryFrom($this->filtroTipo);
        $desde = $this->fechaValida($this->desde);
        $hasta = $this->fechaValida($this->hasta);

        $movimientos = Movimiento::query()
            ->with(['producto', 'usuario'])
            ->when($texto !== '', function ($consulta) use ($texto): void {
                $consulta->where(function ($sub) use ($texto): void {
                    $sub->where('motivo', 'like', "%{$texto}%")
                        ->orWhereHas('producto', function ($producto) use ($texto): void {
                            $producto->where('nombre', 'like', "%{$texto}%")
                                ->orWhere('codigo', 'like', "%{$texto}%");
                        })
                        ->orWhereHas('usuario', fn ($usuario) => $usuario->where('name', 'like', "%{$texto}%"));
                });
            })
            ->when($tipo !== null, fn ($consulta) => $consulta->where('tipo', $tipo))
            ->when($desde !== null, fn ($consulta) => $consulta->whereDate('created_at', '>=', $desde))
            ->when($hasta !== null, fn ($consulta) => $consulta->whereDate('created_at', '<=', $hasta))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.historial-movimientos', [
            'movimientos' => $movimientos,
            'tipos' => TipoMovimiento::cases(),
            'hayFiltros' => $texto !== '' || $this->filtroTipo !== '' || $this->desde !== '' || $this->hasta !== '',
            'totalMovimientos' => Movimiento::count(),
        ]);
    }

    private function fechaValida(string $valor): ?string
    {
        $valor = trim($valor);

        if ($valor === '') {
            return null;
        }

        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return ($fecha !== false && $fecha->format('Y-m-d') === $valor) ? $valor : null;
    }
}
