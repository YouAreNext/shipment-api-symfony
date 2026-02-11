<?php

namespace App\Dto;

use App\Enum\ShipmentStatus;
use Symfony\Component\Serializer\Attribute\SerializedName;

readonly class ShipmentSummaryDto
{
    public function __construct(
        #[SerializedName('shipment_id')]
        public int $id,

        #[SerializedName('destination_city')]
        public string $destination,

        public ShipmentStatus $status,
    ) {}
}
