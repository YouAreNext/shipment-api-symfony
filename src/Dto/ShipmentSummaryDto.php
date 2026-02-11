<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

readonly class ShipmentSummaryDto
{
    public function __construct(
        #[SerializedName('shipment_id')]
        public int $id,

        #[SerializedName('destination_city')]
        public string $destination,

        #[SerializedName('weight_kg')]
        public float $weight,

        #[SerializedName('shipping_date')]
        #[Context([DateTimeNormalizer::FORMAT_KEY => 'd-m-Y'])]
        public ?\DateTimeInterface $shippingDate = null,
    ) {}
}
