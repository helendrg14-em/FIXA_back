<?php

namespace App\Filament\Pages;

use App\Auth\ServicioAutenticacion;
use App\Enums\EstadoCaso;
use App\Enums\TipoUsuario;
use App\Filament\Resources\Casos\CasoResource;
use App\Models\Caso;
use App\Models\Categoria;
use App\Models\Distrito;
use App\Models\Reporte;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Mapa de la ciudad con los casos reportados, como el que ve el vecino en la app, pero con el
 * enlace a cada caso. El administrador ve toda la ciudad y el supervisor, solo su unidad.
 * Lee la ubicación del primer reporte de cada caso; los apoyos están en el mismo lugar.
 */
class Mapa extends Page
{
    private const MAXIMO = 2000;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $navigationLabel = 'Ver mapa';

    protected static ?string $title = 'Mapa de reportes';

    protected static ?int $navigationSort = 2;

    protected string $view = 'panel.mapa-ciudad';

    /** abiertos, cerrados o todos. */
    public string $estado = 'abiertos';

    public ?string $categoria = null;

    public ?string $distrito = null;

    public ?string $desde = null;

    public ?string $hasta = null;

    public static function canAccess(): bool
    {
        $usuario = ServicioAutenticacion::getInstance()->usuario();

        return $usuario?->esAdministrador()
            || ($usuario?->rol === TipoUsuario::Supervisor && $usuario->unidad_id !== null);
    }

    /** Al cambiar un filtro, el mapa se vuelve a pintar sin recargar la página. */
    public function updated(): void
    {
        $this->dispatch('mapa-puntos', puntos: $this->puntos());
    }

    protected function getViewData(): array
    {
        return [
            'puntos' => $this->puntos(),
            'categorias' => Categoria::query()->orderBy('id')->get(['id', 'codigo', 'nombre']),
            'distritos' => Distrito::query()->orderBy('numero')->get(['id', 'nombre']),
            'resumen' => $this->resumen(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function puntos(): array
    {
        $delPrimerReporte = fn (string $expresion) => Reporte::query()->selectRaw($expresion)
            ->whereColumn('reportes.caso_id', 'casos.id')->orderBy('reportes.id')->limit(1);

        return $this->casos()
            ->with('categoria:id,codigo,nombre')
            ->select(['id', 'categoria_id', 'estado', 'prioridad', 'vencido'])
            ->addSelect(['lat' => $delPrimerReporte('ST_Y(ubicacion)'), 'lng' => $delPrimerReporte('ST_X(ubicacion)')])
            ->orderByDesc('id')
            ->limit(self::MAXIMO)
            ->get()
            ->filter(fn (Caso $caso): bool => $caso->lat !== null && $caso->lng !== null)
            ->map(fn (Caso $caso): array => [
                'id' => $caso->id,
                'lat' => (float) $caso->lat,
                'lng' => (float) $caso->lng,
                'categoria' => $caso->categoria?->nombre,
                'codigo' => $caso->categoria?->codigo?->value,
                'estado' => $caso->estado->getLabel(),
                'cerrado' => in_array($caso->estado->value, EstadoCaso::finales(), true),
                'prioridad' => $caso->prioridad?->getLabel(),
                'vencido' => (bool) $caso->vencido,
                'url' => CasoResource::getUrl('view', ['record' => $caso->id]),
            ])
            ->values()
            ->all();
    }

    /**
     * Totales por categoría con los mismos filtros que los pines (R16), salvo la categoría: cada tarjeta
     * muestra siempre su total, aunque el mapa esté mostrando solo una.
     *
     * @return Collection<int, object{categoria_id: int, recibidos: int, pendientes: int, cerrados: int}>
     */
    private function resumen(): Collection
    {
        $finales = EstadoCaso::finales();

        return $this->casos(conCategoria: false)->toBase()
            ->select('categoria_id')
            ->selectRaw('count(*) as recibidos')
            ->selectRaw('sum(case when estado in ('.implode(',', array_fill(0, count($finales), '?')).') then 0 else 1 end) as pendientes', $finales)
            ->selectRaw('sum(case when estado = ? then 1 else 0 end) as cerrados', [EstadoCaso::Cerrada->value])
            ->groupBy('categoria_id')
            ->get()
            ->keyBy('categoria_id');
    }

    /** @return Builder<Caso> */
    private function casos(bool $conCategoria = true): Builder
    {
        $desde = $this->fecha($this->desde);
        $hasta = $this->fecha($this->hasta);

        return Caso::query()
            ->visiblesPara(ServicioAutenticacion::getInstance()->usuario())
            ->when($this->estado === 'abiertos', fn (Builder $q) => $q->whereNotIn('estado', EstadoCaso::finales()))
            ->when($this->estado === 'cerrados', fn (Builder $q) => $q->whereIn('estado', EstadoCaso::finales()))
            ->when($conCategoria && filled($this->categoria), fn (Builder $q) => $q->where('categoria_id', (int) $this->categoria))
            ->when(filled($this->distrito), fn (Builder $q) => $q->whereHas('reportes', fn (Builder $r) => $r->where('distrito_id', (int) $this->distrito)))
            ->when($desde, fn (Builder $q) => $q->where('fecha_creacion', '>=', $desde))
            ->when($hasta, fn (Builder $q) => $q->where('fecha_creacion', '<', $hasta->addDay()));
    }

    /** El campo llega del navegador: si no es una fecha, el filtro no se aplica. */
    private function fecha(?string $valor): ?CarbonImmutable
    {
        return CarbonImmutable::hasFormat((string) $valor, 'Y-m-d') ? CarbonImmutable::parse($valor)->startOfDay() : null;
    }
}
