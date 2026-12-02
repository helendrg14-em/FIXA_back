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
use Illuminate\Database\Eloquent\Builder;

class GestionarReportes extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $title = 'Gestionar reportes';

    protected static ?string $slug = 'reportes';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return ServicioAutenticacion::getInstance()->esAdministrador();
    }

    public function getSubheading(): ?string
    {
        return 'Registra reportes por teléfono o en ventanilla, consulta cada uno en su caso y elimina los falsos.';
    }

    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [static::getRouteName(), NuevoReporte::getRouteName(), CasoResource::getRouteBaseName().'.view-reportes'];
    }

    protected function getHeaderActions(): array
    {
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
        return $table
            ->query(Reporte::query()
                ->select(['id', 'caso_id', 'codigo', 'canal_origen', 'fecha_registro'])
                ->with(['caso:id,categoria_id,estado', 'caso.categoria:id,nombre']))
            ->defaultSort('fecha_registro', 'desc')
            ->searchPlaceholder('Código del reporte')
            ->columns([
                TextColumn::make('codigo')->label('Código')->searchable()->weight('bold'),
                TextColumn::make('caso_id')->label('Caso')->prefix('#'),
                // Ordena por el nombre de la categoría del caso (subconsulta: la tabla es de reportes).
                TextColumn::make('caso.categoria.nombre')->label('Categoría')->wrap()
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy(
                        Caso::query()->join('categorias', 'categorias.id', '=', 'casos.categoria_id')
                            ->select('categorias.nombre')->whereColumn('casos.id', 'reportes.caso_id')->limit(1),
                        $direction,
                    )),
                TextColumn::make('canal_origen')->label('Canal'),
                TextColumn::make('caso.estado')->label('Estado del caso')->badge()
                    ->color(fn (EstadoCaso $state): string => CasoResource::colorEstado($state)),
                TextColumn::make('fecha_registro')->label('Recibido')->dateTime('d/m/Y H:i')->sortable()->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('categoria')->label('Categoría')->native(false)
                    ->options(fn (): array => Categoria::query()->orderBy('id')->pluck('nombre', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                        : $query->whereHas('caso', fn (Builder $caso) => $caso->where('categoria_id', (int) $data['value']))),
                SelectFilter::make('canal_origen')->label('Canal')->options(CanalOrigen::class)->native(false),
            ])
            // Los filtros quedan a la vista, encima de la tabla, y no escondidos tras el ícono del embudo.
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'sm' => 2])
            ->deferFilters(false)
            ->recordActions([
                Action::make('verReporte')->label('Ver en el caso')->icon(Heroicon::OutlinedEye)
                    ->url(fn (Reporte $record): string => CasoResource::getUrl('view-reportes', ['record' => $record->caso_id]).'#reporte-'.$record->id),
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
}
