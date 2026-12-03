<?php

namespace App\Enums;

enum MediaType: string
{
    case IMAGE = 'IMAGE';
    case VIDEO_LINK = 'VIDEO_LINK';
    case VIDEO_FILE = 'VIDEO_FILE';
}
