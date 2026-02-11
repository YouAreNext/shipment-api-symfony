<?php

namespace App\Enum;

enum ShipmentStatus: string
{
    case PLANNED = 'planned';
    case CONFIRMED = 'confirmed';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';
}
