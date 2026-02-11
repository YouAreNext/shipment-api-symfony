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

        // Enrich with legacy data (if available)
        $legacyInfo = $this->legacyClient->getShipmentInfo((string) $id);

        $dto = ShipmentMapper::toDetailDto($shipment);

        if ($legacyInfo !== null) {
            // Store legacy info in internalNotes for demonstration
            $dto = new ShipmentDetailDto(
                id: $dto->id,
                destination: $dto->destination,
                weight: $dto->weight,
                status: $dto->status,
                shippingDate: $dto->shippingDate,
                internalNotes: sprintf('Carrier: %s, Tracking: %s',
                    $legacyInfo['carrier'] ?? 'unknown',
                    $legacyInfo['trackingId'] ?? 'unknown',
                ),
            );
        }

        return $dto;
    }

    public function create(ShipmentDetailDto $dto): ShipmentDetailDto
    {
        $shipment = ShipmentMapper::toEntity($dto);

        $this->entityManager->persist($shipment);
        $this->entityManager->flush();

        return ShipmentMapper::toDetailDto($shipment);
    }
}
