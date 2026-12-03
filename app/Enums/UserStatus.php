<?php

namespace App\Enums;

enum UserStatus: string
{
    case ACTIVE = 'ACTIVE';
    case LOCKED = 'LOCKED';
    case DELETED = 'DELETED';
}
