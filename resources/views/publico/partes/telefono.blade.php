{{-- Pantallas de la app dibujadas en HTML, con sus mismos textos, colores y formas (fixa_app: core/tema.dart y
     features/reportar). Si la app cambia, se cambia aquí. Son ilustración: el paso se explica debajo. --}}
@php
    $pasoApp = ['categoria' => 1, 'foto' => 2, 'detalle' => 3][$pantalla] ?? null;
    // El ejemplo usa la primera categoría, con el nombre y la unidad que tiene en la base de datos.
    $ejemplo = $categorias->first();
    $iconoEjemplo = $ejemplo ? $iconos[$ejemplo->codigo->value] : 'bache';
@endphp
<div class="tel" aria-hidden="true">
    <div class="tel-pantalla">
        @if ($pasoApp)
            <div class="tel-cabecera">
                <p><x-fixa.icono nombre="flecha" class="atras" /><b>Nuevo reporte</b><span>{{ $pasoApp }} de 3</span></p>
                <span class="tel-barras">@for ($i = 1; $i <= 3; $i++)<i @class(['lleno' => $i <= $pasoApp])></i>@endfor</span>
            </div>
        @endif
        <div class="tel-cuerpo">
            @switch($pantalla)
                @case('categoria')
                    <p class="tel-titulo">¿Qué problema hay?</p>
                    <p class="tel-ayuda">Elige una categoría.</p>
                    @foreach ($categorias as $i => $categoria)
                        <div @class(['tel-opcion', 'elegida' => $i === 0])>
                            <i><x-fixa.icono :nombre="$iconos[$categoria->codigo->value]" /></i>
                            <p><b>{{ $categoria->nombre }}</b><small>{{ $categoria->unidad->nombre }}</small></p>
                            <span class="tel-marca"></span>
                        </div>
                    @endforeach
                    <p class="tel-otro">¿Es otro problema?</p>
                    @break
                @case('foto')
                    <p class="tel-titulo">Foto y lugar</p>
                    <div class="tel-tarjeta">
                        <p class="tel-subtitulo">Foto obligatoria</p>
                        <svg class="tel-foto" viewBox="0 0 200 87" preserveAspectRatio="xMidYMid slice">
                            <path d="M0 0h200v87H0z" fill="#a9b7b0"/><path d="M0 24h200v63H0z" fill="#5f6a68"/>
                            <path d="M0 24h200v5H0z" fill="#c8ccc2"/><path d="M12 45h34M72 45h34M132 45h34" stroke="#eef0e6" stroke-width="3.5"/>
                            <path d="M58 67c8-11 30-13 48-10s34 4 36 12-20 13-42 12-48-4-42-14Z" fill="#333c3b"/>
                            <path d="M68 69c8-7 26-7 40-5s24 3 24 8-16 7-32 6-38-3-32-9Z" fill="#1d2423"/>
                        </svg>
                        <p class="tel-botones"><span><x-fixa.icono nombre="camara" />Tomar foto</span><span><x-fixa.icono nombre="galeria" />Subir foto</span></p>
                    </div>
                    <div class="tel-tarjeta">
                        <p class="tel-subtitulo">Ubicación</p>
                        <div class="tel-mapa">
                            <svg class="tel-pin" viewBox="-1 -1 26 34"><path d="M12 32S0 20.8 0 11.9C0 5.3 5.4 0 12 0s12 5.3 12 11.9C24 20.8 12 32 12 32Z"/><path class="trazo" transform="translate(5 5) scale(.583)" d="m2 18.5 3-8.7c.5-1.5 1.2-2 2-2s1.2.5 1.5 1.4c.5 2.2 1.7 3.6 3.5 3.6s3-1.4 3.5-3.6c.3-.9.7-1.4 1.5-1.4s1.5.5 2 2l3 8.7Z"/></svg>
                        </div>
                    </div>
                    @break
                @case('detalle')
                    <p class="tel-titulo">Un último detalle</p>
                    <p class="tel-subtitulo">Descripción obligatoria</p>
                    <p class="tel-escrito">Bache profundo en el carril derecho. Los vehículos deben desviarse para pasar.</p>
                    <p class="tel-ayuda">Describe qué ocurre y cómo afecta el paso.</p>
                    <div class="tel-tarjeta">
                        <p class="tel-resumen"><x-fixa.icono :nombre="$iconoEjemplo" /><b>{{ $ejemplo?->nombre }}</b></p>
                        <p class="tel-ayuda">Av. Virgen de Cotoca</p>
                        <p class="tel-unidad">Unidad: {{ $ejemplo?->unidad->nombre }}</p>
                    </div>
                    @break
                @case('seguimiento')
                    <p class="tel-titulo">Seguimiento del reporte</p>
                    <p class="tel-resumen"><x-fixa.icono :nombre="$iconoEjemplo" /><b>{{ $ejemplo?->nombre }}</b></p>
                    <div class="tel-tarjeta tel-estado">
                        <p><small>Estado actual</small><small class="tel-unidad">Etapa 4 de 4</small></p>
                        <p class="tel-subtitulo">Cerrado</p>
                        <span class="tel-barras"><i class="lleno"></i><i class="lleno"></i><i class="lleno"></i><i class="lleno"></i></span>
                    </div>
                    <ol class="tel-tarjeta tel-etapas">
                        @foreach ($estados as $estado)
                            <li>{{ $estado }}</li>
                        @endforeach
                    </ol>
                    <p class="tel-fila"><span>Lo atiende</span><b>{{ $ejemplo?->unidad->nombre }}</b></p>
                    <div class="tel-conforme"><p>El supervisor cerró el caso con foto del trabajo. ¿Quedó bien?</p><span>Sí, quedó bien</span></div>
                    @break
            @endswitch
        </div>
        @if ($pasoApp)
            <div class="tel-accion">
                <span><x-fixa.icono :nombre="$pantalla === 'detalle' ? 'enviar' : 'flecha'" />{{ $pantalla === 'detalle' ? 'Enviar reporte' : 'Continuar' }}</span>
            </div>
        @endif
    </div>
</div>
