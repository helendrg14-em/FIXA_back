<?php

return [

    // Enlace de descarga de la app Android. Sin FIXA_APP_URL se usa el último APK publicado en GitHub Releases.
    'app_url' => env('FIXA_APP_URL') ?: 'https://github.com/helendrg14-em/FIXA_app/releases/latest/download/fixa.apk',

    // Calendario de Bolivia: define la gestión del código y qué día es hábil o feriado.
    'zona_horaria' => 'America/La_Paz',

    // Mapas del panel: dónde empiezan (centro de Santa Cruz de la Sierra) y de dónde salen las imágenes.
    'mapa' => [
        'latitud' => (float) env('FIXA_MAPA_LATITUD', -17.7834),
        'longitud' => (float) env('FIXA_MAPA_LONGITUD', -63.1821),
        'zoom_ciudad' => (int) env('FIXA_MAPA_ZOOM', 13),
        'tiles' => env('FIXA_MAPA_TILES', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    ],

    // Primer administrador, usado solo por AdminSeeder.
    'admin' => [
        'nombres' => env('ADMIN_NOMBRES'),
        'apellidos' => env('ADMIN_APELLIDOS'),
        'correo' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
