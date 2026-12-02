{{-- Barra y columna de marca del login del panel (render hook SIMPLE_LAYOUT_START). --}}
<header class="fx-login-cabecera">
    <a href="{{ route('portal') }}" class="fx-login-cabecera-logo">
        <img class="fx-logo-oscuro" src="{{ recurso('images/fixa-logo.webp') }}" alt="FIXA, ir al portal" width="144" height="40">
        <img class="fx-logo-claro" src="{{ recurso('images/fixa-logo-claro.webp') }}" alt="FIXA, ir al portal" width="144" height="40">
    </a>
    <div class="fx-login-acciones">
        @include('panel.tema')
        <a class="fx-login-portal" href="{{ route('portal') }}">Volver al portal</a>
    </div>
</header>

<aside class="fx-login-marca">
    <span class="fx-login-isotipo">
        <img src="{{ recurso('images/fixa-isotipo.webp') }}" alt="" width="40" height="40">
    </span>

    <div class="fx-login-texto">
        <p class="fx-login-etiqueta">Panel de funcionarios</p>
        <h2>Cada reporte de la ciudad, atendido hasta el cierre.</h2>
        <p>Panel de trabajo para el equipo municipal que recibe, prioriza y resuelve los reportes ciudadanos.</p>

        <ul class="fx-login-perfiles">
            <li><strong>Administración</strong><span>Cuentas, categorías y plazos.</span></li>
            <li><strong>Supervisión</strong><span>Prioriza y asigna los casos de su unidad.</span></li>
            <li><strong>Técnicos</strong><span>Atienden la agenda de su cuadrilla.</span></li>
        </ul>
    </div>

    <p class="fx-login-nota">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4.5 6v5.5c0 4.4 3.1 8.4 7.5 9.5 4.4-1.1 7.5-5.1 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg>
        La sesión se cierra sola tras 15 minutos sin actividad.
    </p>

    {{-- La catedral de Santa Cruz, la misma ilustración de la app, teñida de verde sobre la columna. --}}
    <img class="fx-login-catedral" src="{{ recurso('images/catedral-santa-cruz.webp') }}" alt="" width="1125" height="750" loading="lazy" decoding="async">
</aside>

{{-- La API en Render gratis se duerme: se la despierta mientras el funcionario escribe su clave. --}}
<script>
    fetch(@js(rtrim((string) config('services.fixa_api.url'), '/').'/salud'), { mode: 'no-cors', cache: 'no-store' }).catch(() => {});
</script>
