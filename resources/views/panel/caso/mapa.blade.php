{{--
    Ubicación del caso (R08). El reporte que abrió el caso va con pin y los apoyos de otros
    vecinos como puntos. Solo lectura. Leaflet se carga en la cabecera del panel (AdminPanelProvider).
--}}
@php
    $puntos = $getState() ?? [];
    $principal = collect($puntos)->firstWhere('apoyo', false) ?? ($puntos[0] ?? null);
@endphp

@if ($principal)
    <div
        wire:ignore
        x-data="{
            iniciar(puntos) {
                const mapa = L.map(this.$refs.mapa, { scrollWheelZoom: false }).setView([{{ $principal['lat'] }}, {{ $principal['lng'] }}], 17);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(mapa);
                for (const p of puntos) {
                    const marca = p.apoyo
                        ? L.circleMarker([p.lat, p.lng], { radius: 7, color: '#ffffff', weight: 2, fillColor: '#17643a', fillOpacity: 0.9 })
                        : L.marker([p.lat, p.lng]);
                    marca.bindTooltip(p.codigo + (p.apoyo ? ' · apoyo' : '')).addTo(mapa);
                }
                if (puntos.length > 1) {
                    mapa.fitBounds(puntos.map((p) => [p.lat, p.lng]), { padding: [30, 30], maxZoom: 18 });
                }
                // El mapa se dibuja dentro de una sección: hay que recalcular su tamaño al mostrarse.
                setTimeout(() => mapa.invalidateSize(), 200);
            },
        }"
        x-init="iniciar(@js($puntos))"
    >
        <div x-ref="mapa" class="fx-mapa-caso"></div>
    </div>
    <p class="fx-mapa-caso-pie">
        @if ($principal['direccion'])
            {{ $principal['direccion'] }} ·
        @endif
        <a href="https://www.openstreetmap.org/?mlat={{ $principal['lat'] }}&amp;mlon={{ $principal['lng'] }}#map=18/{{ $principal['lat'] }}/{{ $principal['lng'] }}"
           target="_blank" rel="noopener noreferrer">Abrir en OpenStreetMap</a>
        @if (count($puntos) > 1)
            · el pin es el reporte original y los puntos verdes, los apoyos de otros vecinos.
        @endif
    </p>
@else
    <p class="fx-mapa-caso-pie">Este caso no tiene una ubicación registrada.</p>
@endif
