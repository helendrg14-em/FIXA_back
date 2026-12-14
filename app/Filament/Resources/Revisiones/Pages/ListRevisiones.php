<?php

namespace App\Filament\Resources\Revisiones\Pages;

use App\Filament\Resources\Revisiones\RevisionResource;
use Filament\Resources\Pages\ListRecords;

class ListRevisiones extends ListRecords
{
    protected static string $resource = RevisionResource::class;

    protected static ?string $title = 'Solicitudes de revisión';
}
