<?php

namespace App\Mapper;

use App\Dto\ShipmentDetailDto;
use App\Dto\ShipmentSummaryDto;
use App\Entity\Shipment;

class ShipmentMapper
{
    public static function toSummaryDto(Shipment $entity): ShipmentSummaryDto
    {
        return new ShipmentSummaryDto(
            id: $entity->getId(),
            destination: $entity->getDestination(),
            weight: $entity->getWeight(),
        );
    }

    public static function toDetailDto(Shipment $entity): ShipmentDetailDto
    {
        return new ShipmentDetailDto(
            id: $entity->getId(),
            destination: $entity->getDestination(),
            weight: $entity->getWeight(),
            status: $entity->getStatus(),
            shippingDate: $entity->getShippingDate()->format('Y-m-d'),
        );
    }

    public static function toEntity(ShipmentDetailDto $dto): Shipment
    {
        $entity = new Shipment();
        $entity->setDestination($dto->destination);
        $entity->setWeight($dto->weight);
        $entity->setStatus($dto->status);
        $entity->setShippingDate(new \DateTime($dto->shippingDate));

        return $entity;
    }
}
