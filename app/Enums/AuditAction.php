<?php

namespace App\Enums;

enum AuditAction: string
{
    case CREATE = 'CREATE';
    case UPDATE = 'UPDATE';
    case DELETE = 'DELETE';
    case CREATE_BROKER = 'CREATE_BROKER';
    case LOCK_USER = 'LOCK_USER';
    case UNLOCK_USER = 'UNLOCK_USER';
    case UPDATE_PROPERTY_STATUS = 'UPDATE_PROPERTY_STATUS';
    case HIDE_PROPERTY = 'HIDE_PROPERTY';
    case UPDATE_VIEWING_STATUS = 'UPDATE_VIEWING_STATUS';
}
