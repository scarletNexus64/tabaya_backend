<?php

namespace App\Filament\Resources\ProfessionalMessageResource\Pages;

use App\Filament\Resources\ProfessionalMessageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProfessionalMessages extends ListRecords
{
    protected static string $resource = ProfessionalMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Admins ne créent pas de messages, ils les reçoivent
        ];
    }
}
