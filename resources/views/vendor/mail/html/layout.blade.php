<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>{{ config('app.name') }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<style>
:root { color-scheme: light dark; supported-color-schemes: light dark; }

@media only screen and (max-width: 600px) {
.inner-body, .footer { width: 100% !important; }
.content-cell { padding: 24px !important; }
}

/* El tema va en línea; aquí solo lo que cambia en modo oscuro. Gmail no lee esta regla y
   oscurece por su cuenta: por eso el logo y el botón claros también se leen sobre fondo oscuro. */
@media (prefers-color-scheme: dark) {
body, .wrapper, .body { background-color: #0b1410 !important; }
.inner-body { background-color: #14211a !important; border-color: #294235 !important; }
h1 { color: #ffffff !important; }
p, td { color: #d5ddd0 !important; }
.subcopy { border-top-color: #294235 !important; }
.subcopy p, .footer p { color: #b3c0ae !important; }
.subcopy a { color: #81cf9c !important; }
a.button { background-color: #81cf9c !important; border-color: #81cf9c !important; color: #0b2418 !important; }
.logo-claro { display: none !important; }
.logo-oscuro { display: inline-block !important; }
}
</style>
{!! $head ?? '' !!}
</head>
<body>

<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="center">
<table class="content" width="100%" cellpadding="0" cellspacing="0" role="presentation">
{!! $header ?? '' !!}

<tr>
<td class="body" width="100%" cellpadding="0" cellspacing="0" style="border: hidden !important;">
<table class="inner-body" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell">
{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
</tr>
</table>
</td>
</tr>

{!! $footer ?? '' !!}
</table>
</td>
</tr>
</table>
</body>
</html>
