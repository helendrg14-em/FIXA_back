<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** Filas por página; con esta cantidad o menos la tabla se muestra entera, sin paginación. */
    private const FILAS_POR_PAGINA = 10;

    public function boot(): void
    {
        // Paginar solo cuando hay más registros que una página: con 2 feriados o 3 usuarios sobra.
        // Cuenta sobre la consulta ya filtrada, así la búsqueda también la quita si quedan pocos.
        // Una sola cantidad por página: así no aparece el selector «por página» y queda solo la numeración.
        Table::configureUsing(fn (Table $table) => $table
            ->paginationPageOptions([self::FILAS_POR_PAGINA])
            ->defaultPaginationPageOption(self::FILAS_POR_PAGINA)
            // En celular cada fila se vuelve una ficha: así no hay que deslizar de lado para llegar a los botones.
            ->stackedOnMobile()
            // «Filtros» con su nombre: el embudo solo no se entiende.
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->outlined()->label('Filtros'))
            ->paginated(fn (Table $table): bool => ($table->getLivewire()->getFilteredTableQuery()?->count() ?? 0) > self::FILAS_POR_PAGINA));
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('FIXA')
            // Navegación sin recargar la página: entre secciones del panel solo cambia el contenido.
            ->spa()
            // Sin ->registration(): las cuentas las crea solo el administrador (R03).
            ->login(Login::class)
            // Mismo nombre que el caso de uso «Cerrar sesión» (Filament en español dice «Salir»).
            ->userMenuItems(['logout' => fn (Action $action): Action => $action->label('Cerrar sesión')])
            // Dos versiones del logo: la clara va sobre la barra lateral verde oscura (fixa-panel.css).
            ->brandLogo(fn (): HtmlString => new HtmlString(view('panel.logo')->render()))
            ->brandLogoHeight('2.25rem')
            ->favicon(recurso('images/fixa-marca.png'))
            // Modo noche: sigue el modo del celular o la computadora, y cada funcionario puede cambiarlo en su menú.
            ->darkMode(true)
            ->font('Atkinson Hyperlegible', url: recurso('css/fixa-fuentes.css'), provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): string => view('partes.precarga-fuentes')->render())
            // Escalas armadas a partir del logo: 600 es el verde hoja, 950 el verde bosque del texto y warning el naranja de la hoja.
            ->colors([
                'primary' => [50 => '#eef8f8', 100 => '#d5ecec', 200 => '#aedada', 300 => '#79bfbf', 400 => '#3f9f9f', 500 => '#178582', 600 => '#0d6a6d', 700 => '#0b5559', 800 => '#0c474b', 900 => '#0a3a3f', 950 => '#062a30'],
                'gray' => [50 => '#f4f8f8', 100 => '#e4efef', 200 => '#cddede', 300 => '#a9c1c2', 400 => '#7d999a', 500 => '#5b7b7c', 600 => '#446163', 700 => '#354e50', 800 => '#253a3b', 900 => '#13292b', 950 => '#0a1a1a'],
                'info' => [50 => '#f0f5f9', 100 => '#dfe9f1', 200 => '#c2d4e2', 300 => '#98b6cb', 400 => '#6c93ae', 500 => '#4f7894', 600 => '#3f627c', 700 => '#355166', 800 => '#2e4455', 900 => '#293a48', 950 => '#1a2530'],
                'success' => [50 => '#effaf2', 100 => '#d8f2df', 200 => '#b3e4c2', 300 => '#81cf9c', 400 => '#4fb474', 500 => '#2e9a58', 600 => '#1f7d47', 700 => '#1b643b', 800 => '#194f31', 900 => '#15412a', 950 => '#0b2418'],
                'warning' => [50 => '#fff6eb', 100 => '#ffe9cc', 200 => '#fdd096', 300 => '#fab05a', 400 => '#f5952f', 500 => '#ec7b12', 600 => '#d0600b', 700 => '#ac470d', 800 => '#8b3912', 900 => '#723112', 950 => '#3e1606'],
            ])
            // Estilos de escritorio y, aparte, los de tablet y celular (public/movil).
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): HtmlString => new HtmlString('<link rel="stylesheet" href="'.e(recurso('css/fixa-panel.css')).'">'
                .'<link rel="stylesheet" href="'.e(recurso('movil/css/panel.css')).'">'))
            // Leaflet 1.9.4 para los mapas de «Gestionar reportes» y «Ver mapa». Se sirve desde public/js/leaflet
            // y no desde unpkg: no depende de otro sitio y Apache lo guarda en caché un año.
            // Va en la cabecera y no en cada página porque el panel navega sin recargar.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => new HtmlString(
                '<link rel="stylesheet" href="'.e(recurso('js/leaflet/leaflet.css')).'" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=">'
                .'<script src="'.e(recurso('js/leaflet/leaflet.js')).'" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="></script>'))
            // Columna de marca junto al formulario de acceso.
            // Botón visible de modo claro / noche junto al menú del usuario (el de Filament queda escondido en el menú).
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): string => view('panel.tema')->render())
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn (): string => view('panel.acceso-marca')->render(), scopes: Login::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            // Pages/Inicio.php reemplaza al Dashboard por defecto; cada perfil ve su resumen en Widgets/{Admin,Supervisor,Tecnico}.
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
