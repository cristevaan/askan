<?php

namespace App\Enums;

enum ClosedByType: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case System = 'system';
}
