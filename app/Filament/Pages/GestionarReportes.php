<?php

namespace App\Filament\Pages;

use App\Api\ClienteFixaApi;
use App\Auth\ServicioAutenticacion;
use App\Enums\CanalOrigen;
use App\Enums\EstadoCaso;
use App\Filament\Resources\Casos\AccionesCaso;
use App\Filament\Resources\Casos\CasoResource;
use App\Models\Caso;
use App\Models\Categoria;
use App\Models\Reporte;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class GestionarReportes extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $title = 'Gestionar reportes';

    protected static ?string $slug = 'reportes';

    protected static ?int $navigationSort = 3;

    /** Número de caso que llega desde «Gestionar casos»; vacío muestra los reportes de todos. */
    #[Url]
    public ?string $caso = null;

    public static function urlDelCaso(Caso $caso): string
    {
        return static::getUrl(['caso' => $caso->getKey()]);
    }

    public static function canAccess(): bool
    {
        return ServicioAutenticacion::getInstance()->esAdministrador();
    }

    public function getTitle(): string|Htmlable
    {
        return ($caso = $this->casoElegido()) ? "Reportes del caso #{$caso->getKey()}" : parent::getTitle();
    }

    public function getSubheading(): ?string
    {
        if ($caso = $this->casoElegido()) {
            $total = $caso->reportes()->count();

            return implode(' · ', [
                $caso->categoria?->nombre,
                $caso->estado->getLabel(),
                $total === 1 ? '1 reporte' : "{$total} reportes del mismo problema",
            ]);
        }

        return 'Registra reportes por teléfono o en ventanilla, consulta cada uno en su caso y elimina los falsos.';
    }

    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [static::getRouteName(), NuevoReporte::getRouteName(), CasoResource::getRouteBaseName().'.view-reportes'];
    }

    protected function getHeaderActions(): array
    {
        if ($caso = $this->casoElegido()) {
            return [
                Action::make('volverACasos')->label('Volver a los casos')->icon(Heroicon::OutlinedArrowLeft)->outlined()
                    ->extraAttributes(['class' => 'fx-volver'])
                    ->url(CasoResource::getUrl('index')),
                Action::make('verSeguimiento')->label('Ver seguimiento')->icon(Heroicon::OutlinedClock)
                    ->url(CasoResource::getUrl('view', ['record' => $caso])),
            ];
        }

        return [
            Action::make('nuevoReporte')->label('Registrar reporte')->icon(Heroicon::OutlinedPlus)
                ->url(NuevoReporte::getUrl()),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        // Con un caso elegido, sus datos ya están en el título y la tabla muestra qué dijo cada vecino.
        $unCaso = fn (): bool => $this->casoElegido() !== null;
        $todos = fn (): bool => $this->casoElegido() === null;

        return $table
            ->query(fn (): Builder => Reporte::query()
                ->select(['id', 'caso_id', 'codigo', 'canal_origen', 'fecha_registro', 'descripcion', 'es_apoyo'])
                ->when($this->casoElegido(), fn (Builder $query, Caso $caso): Builder => $query->where('caso_id', $caso->getKey()))
                ->with(['caso:id,categoria_id,estado', 'caso.categoria:id,nombre']))
            ->defaultSort('fecha_registro', 'desc')
            ->searchPlaceholder('Código del reporte')
            ->columns([
                TextColumn::make('codigo')->label('Código')->searchable()->weight('bold')->extraCellAttributes(['class' => 'fx-m-titulo']),
                TextColumn::make('es_apoyo')->label('Tipo')->badge()->visible($unCaso)->extraCellAttributes(['class' => 'fx-m-insignia'])
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Apoyo' : 'Abrió el caso')
                    ->color(fn (bool $state): string => $state ? 'gray' : 'primary'),
                TextColumn::make('descripcion')->label('Lo que dice el vecino')->wrap()->limit(120)->visible($unCaso)->extraCellAttributes(['class' => 'fx-m-parrafo']),
                TextColumn::make('caso_id')->label('Caso')->prefix('#')->visible($todos)->extraCellAttributes(['class' => 'fx-m-etiqueta']),
                // Ordena por el nombre de la categoría del caso (subconsulta: la tabla es de reportes).
                TextColumn::make('caso.categoria.nombre')->label('Categoría')->wrap()->visible($todos)
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy(
                        Caso::query()->join('categorias', 'categorias.id', '=', 'casos.categoria_id')
                            ->select('categorias.nombre')->whereColumn('casos.id', 'reportes.caso_id')->limit(1),
                        $direction,
                    )),
                TextColumn::make('canal_origen')->label('Canal')->visibleFrom('xl')->extraCellAttributes(['class' => 'fx-m-oculto']),
                TextColumn::make('caso.estado')->label('Estado del caso')->badge()->visible($todos)->extraCellAttributes(['class' => 'fx-m-insignia'])
                    ->color(fn (EstadoCaso $state): string => CasoResource::colorEstado($state)),
                TextColumn::make('fecha_registro')->label('Recibido')->dateTime('d/m/Y H:i')->sortable()->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('categoria')->label('Categoría')->native(false)->visible($todos)
                    ->options(fn (): array => Categoria::query()->orderBy('id')->pluck('nombre', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                        : $query->whereHas('caso', fn (Builder $caso) => $caso->where('categoria_id', (int) $data['value']))),
                SelectFilter::make('canal_origen')->label('Canal')->options(CanalOrigen::class)->native(false)->visible($todos),
            ])
            // Los filtros quedan a la vista, encima de la tabla, y no escondidos tras el ícono del embudo.
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 2])
            ->deferFilters(false)
            ->recordUrl(fn (Reporte $record): string => self::urlEnElCaso($record))
            ->recordActions([
                Action::make('verReporte')->label('Ver en el caso')->icon(Heroicon::OutlinedEye)
                    ->url(fn (Reporte $record): string => self::urlEnElCaso($record)),
                Action::make('eliminar')->label('Eliminar')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Reporte $record): string => "Eliminar el reporte {$record->codigo}")
                    ->modalDescription('Úsalo solo con reportes falsos o inapropiados. Se borra su foto y deja de verse en el panel, el mapa y la app. No se puede deshacer; el motivo queda en el historial.')
                    ->modalSubmitActionLabel('Eliminar reporte')
                    ->schema([Textarea::make('motivo')->required()->minLength(5)->maxLength(500)
                        ->placeholder('Ej.: la foto no muestra un problema de la ciudad.')])
                    ->action(fn (Reporte $record, array $data) => AccionesCaso::ejecutar(
                        fn (ClienteFixaApi $api) => $api->eliminarReporte($record->id, trim($data['motivo'])),
                        'Reporte eliminado.')),
            ])
            ->emptyStateHeading('No se encontraron reportes');
    }

    private static function urlEnElCaso(Reporte $reporte): string
    {
        return CasoResource::getUrl('view-reportes', ['record' => $reporte->caso_id]).'#reporte-'.$reporte->id;
    }

    private function casoElegido(): ?Caso
    {
        return once(fn (): ?Caso => ctype_digit((string) $this->caso)
            ? Caso::query()->with('categoria')->find((int) $this->caso)
            : null);
    }
}
