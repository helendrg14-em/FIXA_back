{{-- Mapa de reportes de la ciudad (App\Filament\Pages\Mapa). Un círculo por caso, del color de su categoría. --}}
@php
    $colores = ['bache' => '#d0600b', 'alumbrado' => '#c99a06', 'residuos' => '#1f7d47'];
@endphp

<x-filament-panels::page>
    <div class="fx-mapa-filtros">
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="estado" aria-label="Estado">
                <option value="abiertos">Casos abiertos</option>
                <option value="cerrados">Cerrados, rechazados y derivados</option>
                <option value="todos">Todos</option>
            </x-filament::input.select>
        </x-filament::input.wrapper>

        {{-- La clave cambia con la categoría: si se elige desde una tarjeta, el selector se vuelve a
             dibujar con la opción correcta en vez de quedarse con la anterior. --}}
        <x-filament::input.wrapper class="fx-mapa-filtro-categoria" wire:key="filtro-categoria-{{ $categoria ?: 'todas' }}">
            <x-filament::input.select wire:model.live="categoria" aria-label="Categoría">
                <option value="" @selected(blank($categoria))>Todas las categorías</option>
                @foreach ($categorias as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $categoria === (string) $cat->id)>{{ $cat->nombre }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>

        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="distrito" aria-label="Distrito">
                <option value="">Todos los distritos</option>
                @foreach ($distritos as $fila)
                    <option value="{{ $fila->id }}">{{ $fila->nombre }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
        <x-filament::input.wrapper prefix="Desde" class="fx-mapa-filtro-fecha">
            <x-filament::input type="date" wire:model.live="desde" aria-label="Recibidos desde" />
        </x-filament::input.wrapper>
        <x-filament::input.wrapper prefix="Hasta" class="fx-mapa-filtro-fecha">
            <x-filament::input type="date" wire:model.live="hasta" aria-label="Recibidos hasta" />
        </x-filament::input.wrapper>
    </div>

    {{-- Una tarjeta por categoría: hace de leyenda (el color del pin) y de resumen (R16).
         Al tocarla se filtra esa categoría; al tocarla otra vez se vuelven a ver todas. --}}
    <ul class="fx-mapa-resumen" aria-label="Totales por categoría">
        @foreach ($categorias as $cat)
            @php
                $elegida = (string) $categoria === (string) $cat->id;
                $pendientes = (int) ($resumen[$cat->id]->pendientes ?? 0);
                $recibidos = (int) ($resumen[$cat->id]->recibidos ?? 0);
                $cerrados = (int) ($resumen[$cat->id]->cerrados ?? 0);
            @endphp
            <li>
                <button type="button" @class(['fx-mapa-cat', 'fx-mapa-cat-activa' => $elegida])
                    wire:click="$set('categoria', @js($elegida ? '' : (string) $cat->id))"
                    aria-pressed="{{ $elegida ? 'true' : 'false' }}"
                    style="--fx-cat: {{ $colores[$cat->codigo?->value] ?? '#677a64' }}">
                    <span class="fx-mapa-cat-nombre"><span class="fx-mapa-cat-punto"></span>{{ $cat->nombre }}</span>
                    <span class="fx-mapa-cat-cifra">{{ $pendientes }} <small>{{ $pendientes === 1 ? 'pendiente' : 'pendientes' }}</small></span>
                    <span class="fx-mapa-cat-detalle"><span>{{ $recibidos }} {{ $recibidos === 1 ? 'recibido' : 'recibidos' }}</span> <span>{{ $cerrados }} {{ $cerrados === 1 ? 'cerrado' : 'cerrados' }}</span></span>
                </button>
            </li>
        @endforeach
    </ul>

    <div
        class="fx-mapa-marco"
        wire:ignore
        x-data="{
            mapa: null,
            capa: null,
            total: 0,
            colores: @js($colores),
            iniciar(puntos) {
                this.mapa = L.map(this.$refs.mapa).setView([@js(config('fixa.mapa.latitud')), @js(config('fixa.mapa.longitud'))], @js(config('fixa.mapa.zoom_ciudad')));
                L.tileLayer(@js(config('fixa.mapa.tiles')), {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(this.mapa);
                this.capa = L.layerGroup().addTo(this.mapa);
                this.pintar(puntos);
                setTimeout(() => this.mapa.invalidateSize(), 200);
            },
            pintar(puntos) {
                this.capa.clearLayers();
                this.total = puntos.length;
                for (const p of puntos) {
                    L.circleMarker([p.lat, p.lng], {
                        radius: p.vencido ? 11 : 9,
                        color: p.vencido ? '#b42318' : '#ffffff',
                        weight: p.vencido ? 3 : 2,
                        fillColor: this.colores[p.codigo] ?? '#677a64',
                        fillOpacity: p.cerrado ? 0.45 : 0.9,
                    }).bindPopup(() => this.ficha(p)).addTo(this.capa);
                }
                if (puntos.length) {
                    this.mapa.fitBounds(puntos.map((p) => [p.lat, p.lng]), { padding: [40, 40], maxZoom: 16 });
                }
            },
            // Se arma con nodos y textContent, no con HTML, para no interpretar lo que venga de la base.
            ficha(p) {
                const caja = document.createElement('div');
                const linea = (texto, negrita = false) => {
                    const el = document.createElement(negrita ? 'strong' : 'div');
                    el.textContent = texto;
                    caja.append(el, document.createElement('br'));
                };
                linea('Caso #' + p.id, true);
                linea(p.categoria ?? 'Sin categoría');
                linea('Estado: ' + p.estado + (p.vencido ? ' · vencido' : ''));
                linea('Prioridad: ' + (p.prioridad ?? 'sin asignar'));
                const enlace = document.createElement('a');
                enlace.href = p.url;
                enlace.textContent = 'Abrir el caso';
                caja.append(enlace);
                return caja;
            },
        }"
        x-init="iniciar(@js($puntos))"
        x-on:mapa-puntos.window="pintar($event.detail.puntos)"
    >
        <p class="fx-mapa-total" x-text="total === 1 ? '1 caso en el mapa' : total + ' casos en el mapa'"></p>
        <div x-ref="mapa" class="fx-mapa-ciudad"></div>
    </div>
</x-filament-panels::page>
