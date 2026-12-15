<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Contracts\View\View;

/**
 * Página pública de FIXA. Las categorías y sus unidades se leen de la base de datos,
 * así el portal cambia solo cuando el administrador las edita en el panel.
 */
class PortalController
{
    public function __invoke(): View
    {
        $categorias = Categoria::query()
            ->with('unidad')
            ->where('activa', true)
            ->orderBy('id')
            ->get();

        return view('publico.portal', ['categorias' => $categorias]);
    }
}
