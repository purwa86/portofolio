<?php

namespace App\Enums;

enum ActivityLogLevel: string
{
    case INFO = 'info';
    case WARNING = 'warning';
    case ERROR = 'error';
}