<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Filament\Concerns\HasPublicationPanel;
use App\Filament\Resources\Properties\PropertyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProperty extends CreateRecord
{
    use HasPublicationPanel;

    protected static string $resource = PropertyResource::class;
}
