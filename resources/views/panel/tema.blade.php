{{-- Botón de modo claro / noche del panel. Usa el mismo evento que el selector de Filament,
     así la elección se guarda igual y el panel sigue al sistema hasta que el funcionario elige. --}}
<button
    type="button"
    class="fx-tema"
    x-data
    x-on:click="$dispatch('theme-changed', $store.theme === 'dark' ? 'light' : 'dark')"
    x-bind:aria-pressed="($store.theme === 'dark').toString()"
    x-bind:aria-label="$store.theme === 'dark' ? 'Activar modo claro' : 'Activar modo noche'"
    x-bind:title="$store.theme === 'dark' ? 'Activar modo claro' : 'Activar modo noche'"
    aria-label="Cambiar modo claro o noche"
>
    <x-fixa.icono nombre="luna" class="fx-tema-luna" />
    <x-fixa.icono nombre="sol" class="fx-tema-sol" />
</button>
