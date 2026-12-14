@extends('layouts.publico')

@section('titulo', 'FIXA: reporta baches, focos apagados y basura en Santa Cruz')
@section('descripcion', 'Con FIXA reportas un bache, una falla de alumbrado o un microbasural en Santa Cruz de la Sierra y sigues su avance con un código, sin crear cuenta.')

@push('cabeza')
<script>
    // Modo claro o noche antes de pintar la página, para que no parpadee.
    // Manda lo que eligió la persona con el botón; si no eligió, sigue el modo de su celular o computadora.
    (() => {
        let tema = null;
        try { tema = localStorage.getItem('fixa-tema'); } catch (e) {}
        if (tema !== 'claro' && tema !== 'oscuro') {
            tema = matchMedia('(prefers-color-scheme: dark)').matches ? 'oscuro' : 'claro';
        }
        document.documentElement.dataset.tema = tema;
    })();
</script>
@endpush

@php
    $estados = ['Recibido', 'En revisión', 'Programado', 'Cerrado'];
    $iconos = ['bache' => 'bache', 'alumbrado' => 'foco', 'residuos' => 'basura'];
    // Reportes de ejemplo para el plano de la portada: posición en % del dibujo, paso en que van y qué sigue.
    $ejemplos = [
        ['cat' => 'bache', 'x' => 69.3, 'y' => 53, 'titulo' => 'Bache en la Virgen de Cotoca', 'paso' => 2, 'nota' => 'Ya tiene cuadrilla y fecha de trabajo.'],
        ['cat' => 'alumbrado', 'x' => 64.6, 'y' => 28, 'titulo' => 'Poste sin luz, 3er anillo', 'paso' => 1, 'nota' => 'La unidad de alumbrado define su prioridad.'],
        ['cat' => 'residuos', 'x' => 31, 'y' => 49, 'titulo' => 'Basura acumulada, 2do anillo', 'paso' => 3, 'nota' => 'La foto del trabajo ya se puede ver en la app.'],
        ['cat' => 'bache', 'x' => 50.5, 'y' => 67.5, 'titulo' => 'Bache cerca de la Santos Dumont', 'paso' => 0, 'nota' => 'Llegó con foto y ubicación.'],
        ['cat' => 'residuos', 'x' => 80.5, 'y' => 27.7, 'titulo' => 'Microbasural, 5to anillo', 'paso' => 2, 'nota' => 'Ya tiene cuadrilla y fecha de trabajo.'],
        ['cat' => 'alumbrado', 'x' => 34, 'y' => 33, 'titulo' => 'Foco apagado, 4to anillo', 'paso' => 3, 'nota' => 'La foto del trabajo ya se puede ver en la app.'],
        ['cat' => 'bache', 'x' => 36, 'y' => 64.5, 'titulo' => 'Bache profundo en la Grigotá', 'paso' => 1, 'nota' => 'Obras Públicas define su prioridad.'],
    ];
@endphp

@section('contenido')
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header class="barra">
    <a href="{{ route('portal') }}" class="marca" aria-label="FIXA, inicio">
        <img class="marca-oscura" src="{{ recurso('images/fixa-logo.webp') }}" alt="" width="144" height="40">
        <img class="marca-clara" src="{{ recurso('images/fixa-logo-claro.webp') }}" alt="" width="144" height="40">
    </a>
    <button class="barra-menu" type="button" aria-expanded="false" aria-controls="barra-enlaces" aria-label="Abrir menú">
        <x-fixa.icono nombre="menu" class="abrir" />
        <x-fixa.icono nombre="cerrar" class="cerrar" />
    </button>
    <nav class="barra-enlaces" id="barra-enlaces" aria-label="Principal">
        <a class="barra-enlace" href="#como-funciona">Cómo funciona</a>
        <a class="barra-enlace" href="#reportes">Qué reportar</a>
        <a class="barra-enlace" href="#municipio">Quién lo atiende</a>
        <a class="barra-enlace" href="#otros">Otros casos</a>
        <a class="barra-enlace" href="#nosotros">Nosotros</a>
        <a class="barra-enlace" href="#contacto">Contacto</a>
        <a class="boton boton-oscuro boton-chico" href="{{ url('/admin') }}">
            <x-fixa.icono nombre="usuario" /> Iniciar sesión
        </a>
    </nav>
    <button class="tema" type="button" aria-pressed="false" aria-label="Activar modo noche" title="Activar modo noche">
        <x-fixa.icono nombre="luna" class="tema-luna" />
        <x-fixa.icono nombre="sol" class="tema-sol" />
    </button>
</header>

<main id="contenido">
    <section class="portada" aria-labelledby="titulo-portada">
        <div class="portada-texto">
            <h1 id="titulo-portada"><span>Mejoramos</span> <span>Santa Cruz</span> <span class="portada-acento">entre todos</span></h1>
            <p>Un bache, un foco apagado o basura acumulada: toma una foto, marca el lugar y sigue el avance de tu reclamo con tu propio código, sin crear una cuenta.</p>
            <div class="portada-acciones">
                <a class="boton boton-principal" href="#descarga"><x-fixa.icono nombre="megafono" /> Reportar un problema</a>
                <a class="boton boton-contorno" href="#como-funciona">Ver cómo funciona</a>
            </div>
        </div>

        {{-- El plano de los anillos con reportes de ejemplo. Al tocar un pin, la ficha muestra en qué paso va. --}}
        <div class="portada-mapa" role="group" aria-label="Plano de Santa Cruz con reportes de ejemplo">
            <div class="recorte">
                <div class="lienzo">
                    @include('publico.partes.plano')
                    @foreach ($ejemplos as $i => $ej)
                        <button type="button" class="pin" data-cat="{{ $ej['cat'] }}" data-paso="{{ $ej['paso'] }}" data-titulo="{{ $ej['titulo'] }}" data-nota="{{ $ej['nota'] }}"
                            style="left: {{ $ej['x'] }}%; top: {{ $ej['y'] }}%; --i: {{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ $ej['titulo'] }}">
                            <x-fixa.icono :nombre="$iconos[$ej['cat']]" />
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="ficha" data-cat="{{ $ejemplos[0]['cat'] }}" aria-live="polite">
                <p class="ficha-titulo">{{ $ejemplos[0]['titulo'] }}</p>
                <ol class="ficha-pasos">
                    @foreach ($estados as $i => $estado)
                        <li @class(['hecho' => $i <= $ejemplos[0]['paso'], 'actual' => $i === $ejemplos[0]['paso']])><span>{{ $estado }}</span></li>
                    @endforeach
                </ol>
                <p class="ficha-nota">{{ $ejemplos[0]['nota'] }}</p>
                <p class="ficha-aviso">Reporte de ejemplo. Toca otro punto del plano.</p>
            </div>
        </div>
    </section>

    {{-- La app reporta en tres pantallas (reportar_screen.dart, «1 de 3»); la cuarta es el seguimiento, ya con el reporte enviado. --}}
    <section class="como" id="como-funciona" aria-labelledby="titulo-como">
        <div class="como-cabecera">
            <h2 id="titulo-como">Reportas en tres pasos</h2>
            <p>Los haces desde la app, sin crear una cuenta. Después sigues tu caso con un código.</p>
        </div>
        <ol class="como-pasos" tabindex="0" aria-label="Pasos para reportar y seguir un caso">
            <li>
                @include('publico.partes.telefono', ['pantalla' => 'categoria'])
                <h3>Elige qué pasa</h3>
                <p>Un bache, una falla de alumbrado o basura acumulada.</p>
            </li>
            <li>
                @include('publico.partes.telefono', ['pantalla' => 'foto'])
                <h3>Toma la foto y marca el lugar</h3>
                <p>La app usa tu ubicación y puedes mover el mapa para ajustarla.</p>
            </li>
            <li>
                @include('publico.partes.telefono', ['pantalla' => 'detalle'])
                <h3>Cuenta qué ocurre</h3>
                <p>Describe el problema en pocas palabras y envía el reporte.</p>
            </li>
            <li class="como-despues">
                @include('publico.partes.telefono', ['pantalla' => 'seguimiento'])
                <h3>Después, sigue tu caso</h3>
                <p>Con tu código y tu clave ves el avance. Al cierre tienes 15 días para pedir una revisión.</p>
            </li>
        </ol>
        {{-- Solo en tablet y celular, donde los pasos se recorren de lado. --}}
        <div class="como-mover">
            <button type="button" data-mover="-1" aria-label="Paso anterior" disabled><x-fixa.icono nombre="flecha" /></button>
            <span class="como-puntos" aria-hidden="true"><i class="actual"></i><i></i><i></i><i></i></span>
            <button type="button" data-mover="1" aria-label="Paso siguiente"><x-fixa.icono nombre="flecha" /></button>
        </div>
    </section>

    <section class="seccion franja" id="reportes" aria-labelledby="que-reportar">
        <div class="seccion-cabecera">
            <h2 id="que-reportar">Qué puedes reportar</h2>
            <p>Cada categoría llega directo a la unidad municipal que la resuelve.</p>
        </div>
        <dl class="categorias">
            <div class="categoria" data-cat="bache">
                <dt><span class="categoria-icono"><x-fixa.icono nombre="bache" /></span> <span class="categoria-nombre">Baches y deterioro vial</span></dt>
                <dd>Lo atiende la Secretaría Municipal de Obras Públicas.</dd>
            </div>
            <div class="categoria" data-cat="alumbrado">
                <dt><span class="categoria-icono"><x-fixa.icono nombre="foco" /></span> <span class="categoria-nombre">Fallas de alumbrado público</span></dt>
                <dd>Lo atiende la UOD de Alumbrado Público.</dd>
            </div>
            <div class="categoria" data-cat="residuos">
                <dt><span class="categoria-icono"><x-fixa.icono nombre="basura" /></span> <span class="categoria-nombre">Microbasurales y residuos</span></dt>
                <dd>Lo atiende EMACRUZ.</dd>
            </div>
        </dl>
    </section>

    <section class="seccion municipio" id="municipio" aria-labelledby="titulo-municipio">
        <div class="municipio-interior">
            <div class="seccion-cabecera">
                <h2 id="titulo-municipio">Quién atiende tu reporte</h2>
                <p>El equipo municipal trabaja sobre el mismo mapa, desde un panel aparte con usuario y contraseña.</p>
            </div>
            <figure class="ventana">
                <img src="{{ recurso('images/panel-mapa.webp') }}" alt="Panel de FIXA: mapa de la ciudad con los casos abiertos y los totales por categoría." width="1440" height="860" loading="lazy" decoding="async">
                <figcaption>Panel de FIXA con datos de demostración. Mapa: © colaboradores de OpenStreetMap.</figcaption>
            </figure>
            <ul class="equipo">
                <li><h3>El supervisor prioriza</h3><p>Revisa el reporte, define la prioridad según el riesgo y asigna una cuadrilla.</p></li>
                <li><h3>La cuadrilla trabaja</h3><p>Va al lugar en la fecha programada y registra el trabajo con una foto.</p></li>
                <li><h3>El supervisor aprueba</h3><p>Compara la evidencia con el reporte. Solo entonces el caso se cierra.</p></li>
            </ul>
        </div>
    </section>

    <section class="seccion franja otros" id="otros" aria-labelledby="otro-problema">
        <div class="seccion-cabecera">
            <h2 id="otro-problema">Si tu problema es otro</h2>
            <p>FIXA solo recibe las tres categorías de arriba. Para estos casos, acude a:</p>
        </div>
        <div>
            <ul class="entidades">
                <li><strong>CRE</strong> <span>Cortes de luz en tu domicilio y fallas de la red eléctrica.</span></li>
                <li><strong>ABC</strong> <span>Carreteras de la red vial fundamental.</span></li>
                <li><strong>Gobernación de Santa Cruz</strong> <span>Asuntos de competencia departamental.</span></li>
            </ul>
            <p class="aviso">
                <x-fixa.icono nombre="alerta" />
                <span>FIXA no atiende emergencias. Si hay peligro inmediato, llama al <a href="tel:800125050">800125050</a>.</span>
            </p>
        </div>
    </section>

    <section class="nosotros" id="nosotros" aria-labelledby="titulo-nosotros">
        <img class="nosotros-imagen" src="{{ recurso('images/catedral-santa-cruz.webp') }}" alt="Ilustración de la Catedral de Santa Cruz de la Sierra entre palmeras." loading="lazy" decoding="async">
        <div class="nosotros-texto">
            <h2 id="titulo-nosotros">Sobre nosotros</h2>
            <p>Somos DevCore, tres estudiantes de Univalle en Santa Cruz de la Sierra. Hicimos FIXA para que cualquier persona pueda avisar de un problema de su calle y ver cómo se resuelve, sin trámites ni cuentas.</p>
            <dl class="integrantes">
                <div><dt>Helen Darlin Rios Gutierrez</dt><dd>Scrum Master</dd></div>
                <div><dt>Kevin Fernando Illanes Rios</dt><dd>Product Owner</dd></div>
                <div><dt>Mauricio Hurtado Cortez</dt><dd>Desarrollador</dd></div>
            </dl>
        </div>
    </section>

    <section class="cierre" id="contacto" aria-labelledby="titulo-descarga">
        <div class="cierre-descarga" id="descarga">
            <h2 id="titulo-descarga">Reporta desde tu celular</h2>
            @if (filled(config('fixa.app_url')))
                <p>La app funciona en celulares Android. Descárgala, toma la foto y marca el lugar.</p>
                <a class="boton boton-claro" href="{{ config('fixa.app_url') }}">
                    <x-fixa.icono nombre="descargar" /> Descargar la app para Android
                </a>
            @else
                <p>La app para Android estará disponible pronto en esta página.</p>
                <span class="boton boton-inactivo" role="link" aria-disabled="true">
                    <x-fixa.icono nombre="celular" /> Descargar la app para Android
                </span>
            @endif
        </div>
        <div class="cierre-contacto">
            <h3>¿Tienes una duda?</h3>
            <p>Llámanos y te ayudamos con tu reporte.</p>
            <a class="boton boton-linea" href="tel:+59177683369"><x-fixa.icono nombre="celular" /> +591 77683369</a>
        </div>
    </section>
</main>

<footer class="pie">
    <div class="pie-columnas">
        <div class="pie-marca">
            <img src="{{ recurso('images/fixa-logo-claro.webp') }}" alt="FIXA" width="144" height="40" loading="lazy">
            <p>Reporta un problema de tu calle y sigue tu reclamo con un código, sin crear una cuenta.</p>
            <p class="pie-lugar"><x-fixa.icono nombre="ubicacion" /> Hecho en Santa Cruz de la Sierra</p>
        </div>

        <nav class="pie-grupo pie-explora" aria-labelledby="pie-explora">
            <h2 id="pie-explora">Explora</h2>
            <ul>
                <li><a href="#como-funciona">Cómo funciona</a></li>
                <li><a href="#reportes">Qué puedes reportar</a></li>
                <li><a href="#municipio">Quién lo atiende</a></li>
                <li><a href="#otros">Si tu problema es otro</a></li>
                <li><a href="#nosotros">Sobre nosotros</a></li>
            </ul>
        </nav>

        <nav class="pie-grupo" aria-labelledby="pie-app">
            <h2 id="pie-app">La app</h2>
            <ul>
                <li><a href="{{ filled(config('fixa.app_url')) ? config('fixa.app_url') : '#descarga' }}">Descargar para Android</a></li>
                <li><a href="{{ url('/admin') }}">Acceso de funcionarios</a></li>
            </ul>
        </nav>

        <div class="pie-grupo">
            <h2>Contacto</h2>
            <ul>
                <li><a href="tel:+59177683369">+591 77683369</a></li>
                <li>
                    <a href="https://github.com/helendrg14-em" rel="noopener" target="_blank">
                        <svg class="fx-icono pie-github" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8Z"/></svg>
                        <span>github.com/<wbr>helendrg14-em</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <div class="pie-credito">
        <p>© {{ now()->year }} FIXA · Equipo DevCore</p>
        <p>No es un canal oficial del Gobierno Autónomo Municipal.</p>
    </div>
</footer>
@endsection

@push('scripts')
<script>
    // Botón de modo claro / noche. Guarda la elección; sin elección, acompaña los cambios del sistema.
    (() => {
        const raiz = document.documentElement;
        const boton = document.querySelector('.tema');
        const sistema = matchMedia('(prefers-color-scheme: dark)');
        const pintar = (tema) => {
            raiz.dataset.tema = tema;
            const noche = tema === 'oscuro';
            const texto = noche ? 'Activar modo claro' : 'Activar modo noche';
            boton.setAttribute('aria-pressed', String(noche));
            boton.setAttribute('aria-label', texto);
            boton.title = texto;
        };
        const elegido = () => { try { return localStorage.getItem('fixa-tema'); } catch (e) { return null; } };
        pintar(raiz.dataset.tema === 'oscuro' ? 'oscuro' : 'claro');
        boton.addEventListener('click', () => {
            const tema = raiz.dataset.tema === 'oscuro' ? 'claro' : 'oscuro';
            try { localStorage.setItem('fixa-tema', tema); } catch (e) {}
            pintar(tema);
        });
        sistema.addEventListener('change', (e) => { if (!elegido()) pintar(e.matches ? 'oscuro' : 'claro'); });
    })();


    // La barra gana sombra al bajar, para separarse del contenido.
    (() => {
        const barra = document.querySelector('.barra');
        const marcar = () => barra.classList.toggle('barra-fija', window.scrollY > 40);
        marcar();
        window.addEventListener('scroll', marcar, { passive: true });
    })();

    // Pasos en celular: las flechas avanzan de uno en uno y los puntos marcan en cuál vas.
    (() => {
        const pista = document.querySelector('.como-pasos');
        const pasos = [...pista.children];
        const puntos = document.querySelectorAll('.como-puntos i');
        const [atras, adelante] = document.querySelectorAll('[data-mover]');
        const avance = () => pasos[1].offsetLeft - pasos[0].offsetLeft;
        const tope = () => pista.scrollWidth - pista.clientWidth;
        // Entran dos teléfonos o más a la vez, así que hay menos paradas que pasos.
        const ultima = () => Math.ceil(tope() / avance() - .1);
        const actual = () => pista.scrollLeft >= tope() - 4 ? ultima() : Math.min(Math.round(pista.scrollLeft / avance()), ultima());
        const marcar = () => {
            const n = actual();
            puntos.forEach((punto, i) => {
                punto.hidden = i > ultima();
                punto.classList.toggle('actual', i === n);
            });
            atras.disabled = n === 0;
            adelante.disabled = n === ultima();
        };
        [atras, adelante].forEach((boton) => boton.addEventListener('click', () => {
            const suave = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
            pista.scrollTo({ left: (actual() + Number(boton.dataset.mover)) * avance(), behavior: suave });
        }));
        marcar();
        pista.addEventListener('scroll', marcar, { passive: true });
        window.addEventListener('resize', marcar);
    })();

    // Plano de la portada: al tocar un pin, la ficha muestra ese reporte.
    (() => {
        const ficha = document.querySelector('.ficha');
        const pines = [...document.querySelectorAll('.pin')];
        pines.forEach((pin) => pin.addEventListener('click', () => {
            const paso = Number(pin.dataset.paso);
            pines.forEach((otro) => otro.setAttribute('aria-pressed', String(otro === pin)));
            ficha.dataset.cat = pin.dataset.cat;
            ficha.querySelector('.ficha-titulo').textContent = pin.dataset.titulo;
            ficha.querySelector('.ficha-nota').textContent = pin.dataset.nota;
            ficha.querySelectorAll('li').forEach((li, i) => {
                li.classList.toggle('hecho', i <= paso);
                li.classList.toggle('actual', i === paso);
            });
        }));
    })();
</script>
<script src="{{ recurso('movil/js/menu.js') }}" defer></script>
@endpush
