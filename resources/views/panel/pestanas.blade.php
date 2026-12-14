{{-- Pestañas que se recorren de lado (ListCasos). La flecha aparece solo del lado donde quedan más por ver. --}}
<div
    class="fx-pestanas"
    x-data="{
        antes: false,
        despues: false,
        barra: null,
        init() {
            this.barra = this.$el.querySelector('.fi-tabs');
            this.barra.addEventListener('scroll', () => this.medir(), { passive: true });
            new ResizeObserver(() => this.medir()).observe(this.barra);
            this.barra.querySelector('.fi-active')?.scrollIntoView({ block: 'nearest', inline: 'center' });
            this.medir();
        },
        medir() {
            this.antes = this.barra.scrollLeft > 4;
            this.despues = this.barra.scrollLeft + this.barra.clientWidth < this.barra.scrollWidth - 4;
        },
        mover(sentido) {
            const quieto = matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.barra.scrollBy({ left: sentido * this.barra.clientWidth * 0.65, behavior: quieto ? 'auto' : 'smooth' });
        },
    }"
    x-bind:class="{ 'fx-hay-antes': antes, 'fx-hay-despues': despues }"
>
    {{ $getChildSchema() }}

    <button type="button" class="fx-pestanas-flecha fx-pestanas-antes" x-on:click="mover(-1)" aria-label="Ver las etapas anteriores">
        <x-filament::icon icon="heroicon-m-chevron-left" />
    </button>
    <button type="button" class="fx-pestanas-flecha fx-pestanas-despues" x-on:click="mover(1)" aria-label="Ver más etapas">
        <x-filament::icon icon="heroicon-m-chevron-right" />
    </button>
</div>
