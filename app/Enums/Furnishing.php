<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Furnishing: string implements HasLabel
{
    case Unfurnished = 'unfurnished';
    case Semi = 'semi';
    case Full = 'full';

    public function getLabel(): string
    {
        return __('enums.furnishing.'.$this->value);
    }
}
