<?php

namespace App\Dto;

use App\Enum\ShipmentStatus;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

readonly class ShipmentDetailDto
{
    public function __construct(
        #[SerializedName('shipment_id')]
        public ?int $id,

        #[SerializedName('destination_city')]
        public string $destination,

        #[SerializedName('weight_kg')]
        public float $weight,

        public ShipmentStatus $status,

        #[SerializedName('shipping_date')]
        #[Context([DateTimeNormalizer::FORMAT_KEY => 'd-m-Y'])]
        public ?\DateTimeInterface $shippingDate = null,

        #[Ignore]
        public ?string $internalNotes = null,
    ) {}
}
