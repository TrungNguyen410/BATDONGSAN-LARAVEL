<?php

namespace App\Enums;

enum PropertyStatus: string
{
    case AVAILABLE = 'AVAILABLE';
    case RENTED = 'RENTED';
    case SOLD = 'SOLD';
    case HIDDEN = 'HIDDEN';
}
