<?php

namespace App\Filament\Resources\Casos;

use App\Auth\ServicioAutenticacion;
use App\Enums\EstadoCaso;
use App\Enums\Prioridad;
use App\Enums\TipoUsuario;
use App\Filament\Pages\GestionarReportes;
use App\Filament\Resources\Casos\Pages\ListCasos;
use App\Filament\Resources\Casos\Pages\ViewCaso;
use App\Models\Caso;
use App\Models\Reporte;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Bandeja de casos (RF-05 a RF-12). El supervisor ve los de su unidad y el administrador todos.
 * La lista y el detalle se leen de la base; los cambios se hacen con AccionesCaso, por la API.
 */
class CasoResource extends Resource
{
    protected static ?string $model = Caso::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static ?string $navigationLabel = 'Gestionar casos';

    protected static ?string $modelLabel = 'caso';

    protected static ?string $pluralModelLabel = 'casos';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        $usuario = ServicioAutenticacion::getInstance()->usuario();

        return $usuario !== null && in_array($usuario->rol, [TipoUsuario::Administrador, TipoUsuario::Supervisor], true);
    }

    public static function canView(Model $record): bool
    {
        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function canCreate(): bool
    {
        return false; // los reportes nuevos se cargan con «Gestionar reportes»
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->visiblesPara(ServicioAutenticacion::getInstance()->usuario())
            ->with(['categoria', 'unidad'])
            ->withCount('reportes');
    }

    public static function getNavigationBadge(): ?string
    {
        $abiertos = static::getEloquentQuery()->whereIn('estado', [EstadoCaso::Recibida->value, EstadoCaso::PendienteValidacion->value])->count();

        return $abiertos > 0 ? (string) $abiertos : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Recibidos y pendientes de validar';
    }

    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return ServicioAutenticacion::getInstance()->esAdministrador()
            ? ListCasos::getRouteName()
            : parent::getNavigationItemActiveRoutePattern();
    }

    public static function table(Table $table): Table
    {
        $esAdmin = ServicioAutenticacion::getInstance()->esAdministrador();
        $bandejaAdmin = $esAdmin && $table->getLivewire() instanceof ListCasos;

        return $table
            // La bandeja ya cabe en el celular con tres columnas y un botón; apilada sería el triple de larga.
            ->stackedOnMobile(false)
            // Primero los vencidos y luego los que vencen antes, como la bandeja de la API.
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('vencido')->orderByRaw('fecha_objetivo is null, fecha_objetivo')->orderByDesc('id'))
            ->columns([
                // En celular quedan caso, categoría y estado; lo demás aparece desde tablet.
                // La búsqueda admite el número de caso y el código FX del reporte.
                TextColumn::make('id')->label('Caso')->prefix('#')->sortable()->weight('bold')
                    ->extraHeaderAttributes(['class' => 'fx-caso-id-columna'])
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $referencia = trim($search);
                        $numero = ltrim($referencia, '#');

                        return $query->where(fn (Builder $casos): Builder => $casos
                            ->when(ctype_digit($numero), fn (Builder $casos): Builder => $casos->orWhere('id', (int) $numero))
                            ->orWhereHas('reportes', fn (Builder $reportes): Builder => $reportes->where('codigo', 'like', '%'.mb_strtoupper($referencia).'%')));
                    })
                    ->icon(fn (Caso $record): ?Heroicon => $record->vencido ? Heroicon::ExclamationTriangle : null)
                    ->iconColor('danger')->tooltip(fn (Caso $record): ?string => $record->vencido ? 'Vencido' : null),
                TextColumn::make('categoria.nombre')->label('Categoría')->weight('medium')->wrap()
                    ->description(fn (Caso $record): ?string => $esAdmin ? $record->unidad?->sigla : null),
                TextColumn::make('estado')->badge()
                    ->extraHeaderAttributes(['class' => 'fx-caso-estado-columna'])
                    ->color(fn (EstadoCaso $state): string => self::colorEstado($state)),
                TextColumn::make('prioridad')->badge()->placeholder('Sin asignar')->visibleFrom('md')
                    ->color(fn (?Prioridad $state): string => match ($state) {
                        Prioridad::Critica => 'danger', Prioridad::Alta => 'warning', default => 'gray',
                    }),
                // Un caso junta los reportes del mismo problema: se resaltan los que tienen más de uno.
                TextColumn::make('reportes_count')->label('Reportes')->alignCenter()->sortable()->badge()
                    ->color(fn (int $state): string => $state > 1 ? 'primary' : 'gray')
                    ->hidden($esAdmin && ! $bandejaAdmin)->visibleFrom('md'),
                TextColumn::make('fecha_creacion')->label('Recibido')->since()->sortable()->hidden($esAdmin)
                    ->tooltip(fn (Caso $record): ?string => $record->fecha_creacion?->format('d/m/Y H:i'))->visibleFrom('md'),
                TextColumn::make('fecha_objetivo')->label('Vence')->date('d/m/Y')->placeholder('—')->sortable()->visibleFrom('md')
                    ->color(fn (Caso $record): ?string => $record->vencido ? 'danger' : null),
            ])
            ->filters([
                SelectFilter::make('categoria_id')->label('Categoría')->relationship('categoria', 'nombre')->native(false),
                SelectFilter::make('unidad_id')->label('Unidad')->relationship('unidad', 'sigla')->native(false)->visible($esAdmin),
                SelectFilter::make('prioridad')->options(Prioridad::class)->native(false),
                Filter::make('vencido')->label('Solo vencidos')->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('vencido', true)),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(['default' => 1, 'sm' => 2])
            ->deferFilters(false)
            ->recordUrl(fn (Caso $record): string => $bandejaAdmin
                ? GestionarReportes::urlDelCaso($record)
                : self::getUrl('view', ['record' => $record]))
            ->searchPlaceholder('Caso o código FX')
            ->recordActions($esAdmin ? [
                Action::make('verReportes')->label('Ver reportes')->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->tooltip('Ver los reportes de este caso')->extraAttributes(['class' => 'fx-caso-consultar'])
                    ->url(fn (Caso $record): string => GestionarReportes::urlDelCaso($record)),
            ] : [
                ViewAction::make()->label('Consultar caso')->icon(Heroicon::OutlinedEye)->tooltip('Consultar caso')
                    ->extraAttributes(['class' => 'fx-caso-consultar']),
            ])
            ->emptyStateIcon(Heroicon::OutlinedInboxStack)
            ->emptyStateHeading('No hay casos aquí')
            ->emptyStateDescription('Los reportes de la app aparecen apenas se envían. Prueba otra pestaña o quita los filtros.');
    }

    public static function infolist(Schema $schema): Schema
    {
        // Una franja de datos arriba y, debajo, lo que dijeron los vecinos junto al historial.
        // Los datos vacíos no se muestran: un caso nuevo no tiene que llenar la pantalla de «—».
        $vacio = fn (mixed $state): bool => blank($state);

        return $schema->columns(1)->components([
            Section::make('Resumen del caso')->compact()->icon(Heroicon::OutlinedClipboardDocumentList)
                ->extraAttributes(['class' => 'fx-caso-resumen fx-caso-seccion'])
                ->columns(['default' => 2, 'md' => 3, 'xl' => 4])
                ->schema([
                    TextEntry::make('estado')->badge()->color(fn (EstadoCaso $state): string => self::colorEstado($state)),
                    TextEntry::make('prioridad')->badge()->placeholder('Sin asignar')
                        ->color(fn (?Prioridad $state): string => match ($state) {
                            Prioridad::Critica => 'danger', Prioridad::Alta => 'warning', default => 'gray',
                        }),
                    TextEntry::make('fecha_creacion')->label('Recibido')->dateTime('d/m/Y H:i'),
                    TextEntry::make('fecha_objetivo')->label('Fecha límite')->date('d/m/Y')
                        ->placeholder('Al fijar la prioridad')
                        ->color(fn (Caso $record): ?string => $record->vencido ? 'danger' : null)
                        ->suffix(fn (Caso $record): string => $record->vencido ? ' · vencido' : ''),
                    TextEntry::make('programacion')->label('Cuadrilla programada')
                        ->state(fn (Caso $record): ?string => ($p = $record->programacionVigente()->with('cuadrilla')->first())
                            ? "{$p->cuadrilla?->nombre} · {$p->fecha_prevista->format('d/m/Y')}" : null)
                        ->hidden($vacio),
                    TextEntry::make('fecha_cierre')->label('Cerrado')->dateTime('d/m/Y H:i')->hidden($vacio),
                    TextEntry::make('requiere_verificacion_campo')->label('Sin foto')->hiddenLabel()
                        ->state('Verificar en campo: llegó sin foto')->badge()->color('warning')->icon(Heroicon::OutlinedCamera)
                        ->hidden(fn (Caso $record): bool => ! $record->requiere_verificacion_campo),
                    TextEntry::make('justificacion_prioridad')->label('Por qué esa prioridad')->columnSpanFull()->hidden($vacio),
                ]),
            // Izquierda, la información del caso; derecha, el mapa, que sigue a la vista al bajar.
            Grid::make(['default' => 1, 'lg' => 5])->schema([
                Grid::make(1)->columnSpan(['default' => 1, 'lg' => 3])->schema([
                    Section::make('Reportes asociados')
                        ->compact()->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                        ->extraAttributes(['class' => 'fx-caso-seccion'])
                        ->schema([ViewEntry::make('reportes')->hiddenLabel()->view('panel.caso.reportes')]),
                    Section::make('Trabajo de la cuadrilla')->compact()->icon(Heroicon::OutlinedWrenchScrewdriver)
                        ->extraAttributes(['class' => 'fx-caso-seccion'])
                        ->hidden(fn (Caso $record): bool => ! $record->intervenciones()->exists())
                        ->schema([ViewEntry::make('intervenciones')->hiddenLabel()->view('panel.caso.intervenciones')]),
                    Section::make('Seguimiento')->id('historial-caso')->compact()->icon(Heroicon::OutlinedClock)
                        ->extraAttributes(['class' => 'fx-caso-seccion fx-caso-seguimiento'])
                        ->schema([ViewEntry::make('eventos')->hiddenLabel()->view('panel.caso.historial')]),
                ]),
                // R08: el supervisor revisa el lugar en el mapa antes de aprobar, rechazar o derivar.
                Section::make('Ubicación')->compact()->icon(Heroicon::OutlinedMapPin)->columnSpan(['default' => 1, 'lg' => 2])
                    ->extraAttributes(['class' => 'fx-caso-seccion fx-caso-ubicacion'])
                    ->schema([ViewEntry::make('ubicacion')->hiddenLabel()->view('panel.caso.mapa')
                        ->state(fn (Caso $record): array => self::puntosDelCaso($record))]),
            ]),
        ]);
    }

    /**
     * Ubicación de cada reporte del caso para el mapa: el reporte que lo abrió y los apoyos de
     * otros vecinos. Solo coordenadas, código y dirección: sin datos de contacto (RN-07).
     *
     * @return list<array{lat: float, lng: float, codigo: string, apoyo: bool, direccion: ?string}>
     */
    public static function puntosDelCaso(Caso $caso): array
    {
        return Reporte::query()
            ->where('caso_id', $caso->id)
            ->orderBy('id')
            ->selectRaw('codigo, es_apoyo, direccion, ST_Y(ubicacion) AS lat, ST_X(ubicacion) AS lng')
            ->get()
            ->filter(fn (Reporte $r): bool => $r->lat !== null && $r->lng !== null)
            ->map(fn (Reporte $r): array => [
                'lat' => (float) $r->lat,
                'lng' => (float) $r->lng,
                'codigo' => $r->codigo,
                'apoyo' => (bool) $r->es_apoyo,
                'direccion' => $r->direccion,
            ])
            ->values()
            ->all();
    }

    public static function colorEstado(EstadoCaso $estado): string
    {
        return match ($estado) {
            EstadoCaso::Recibida, EstadoCaso::EnRevision => 'warning',
            EstadoCaso::PendienteValidacion => 'info',
            EstadoCaso::Cerrada => 'success',
            EstadoCaso::Rechazada, EstadoCaso::Duplicada, EstadoCaso::Derivada => 'gray',
            default => 'primary',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCasos::route('/'),
            'view' => ViewCaso::route('/{record}'),
            'view-reportes' => ViewCaso::route('/{record}/reporte'),
        ];
    }
}
