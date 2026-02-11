<?php

namespace App\Enum;

enum ShipmentStatus: string
{
    case PENDING = 'pending';
    case SHIPPED = 'shipped';
    case PLANNED = 'planned';
    case CONFIRMED = 'confirmed';
    case DELIVERED = 'delivered';
}
