<?php

namespace App\Filament\Resources\ProfessionalMessageResource\Pages;

use App\Filament\Resources\ProfessionalMessageResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewProfessionalMessage extends ViewRecord
{
    protected static string $resource = ProfessionalMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
