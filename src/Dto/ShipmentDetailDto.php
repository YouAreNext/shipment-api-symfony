<?php

namespace App\Dto;

readonly class ShipmentDetailDto
{
    public function __construct(
        public ?int $id,
        public string $destination,
        public float $weight,
        public string $status,
        public string $shippingDate,
    ) {}
}
