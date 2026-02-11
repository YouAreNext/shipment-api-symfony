<?php

namespace App\Service;

use App\Client\LegacyClient;
use App\Dto\ShipmentDetailDto;
use App\Dto\ShipmentSummaryDto;
use App\Mapper\ShipmentMapper;
use App\Repository\ShipmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ShipmentService
{
    public function __construct(
        private ShipmentRepository $shipmentRepository,
        private EntityManagerInterface $entityManager,
        private LegacyClient $legacyClient,
    ) {}

    /** @return ShipmentSummaryDto[] */
    public function findAll(): array
    {
        $shipments = $this->shipmentRepository->findAll();

        return array_map(
            fn($shipment) => ShipmentMapper::toSummaryDto($shipment),
            $shipments,
        );
    }

    public function findById(int $id): ShipmentDetailDto
    {
        $shipment = $this->shipmentRepository->find($id);

        if ($shipment === null) {
            throw new NotFoundHttpException("Shipment with id $id not found");
        }

        return ShipmentMapper::toDetailDto($shipment);
    }

    public function create(ShipmentDetailDto $dto): ShipmentDetailDto
    {
        // 1. Save to Local DB (The "Modern" part)
        $shipment = ShipmentMapper::toEntity($dto);

        $this->entityManager->persist($shipment);
        $this->entityManager->flush();

        // 2. Notify Legacy (The "Integration" part)
        $legacyResponse = $this->legacyClient->notifyShipment(
            $shipment->getDestination(),
            $shipment->getWeight(),
        );

        return ShipmentMapper::toDetailDto($shipment);
    }
}
