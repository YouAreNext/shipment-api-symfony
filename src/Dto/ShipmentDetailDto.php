<?php

namespace App\Dto;

use App\Enum\ShipmentStatus;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

readonly class ShipmentDetailDto
{
    public function __construct(
        #[SerializedName('shipment_id')]
        public ?int $id = null,

        #[Assert\NotBlank(message: 'Destination is required')]
        #[SerializedName('destination_city')]
        public string $destination = '',

        #[Assert\Positive(message: 'Weight must be positive')]
        #[SerializedName('weight_kg')]
        public float $weight = 0,

        #[Assert\NotNull(message: 'Status is required')]
        public ShipmentStatus $status = ShipmentStatus::PLANNED,

        #[SerializedName('shipping_date')]
        #[Context([DateTimeNormalizer::FORMAT_KEY => 'd-m-Y'])]
        public ?\DateTimeInterface $shippingDate = null,

        #[Ignore]
        public ?string $internalNotes = null,
    ) {}
}
