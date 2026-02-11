<?php

namespace App\Dto;

readonly class ShipmentSummaryDto
{
    public function __construct(
        public int $id,
        public string $destination,
        public string $status,
    ) {}
}
