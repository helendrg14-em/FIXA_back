@props(['url'])
{{-- APP_URL y no el host de la petición: el correo no debe apuntar a otro sitio (ver User::enlaceContrasena). --}}
@php($imagenes = rtrim((string) config('app.url'), '/').'/images')
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ $imagenes }}/correo-logo-claro.png" class="logo logo-claro" width="180" height="50" alt="FIXA">
<!--[if !mso]><!-->
<img src="{{ $imagenes }}/correo-logo-oscuro.png" class="logo-oscuro" width="180" height="50" alt="" style="display: none;">
<!--<![endif]-->
</a>
</td>
</tr>
