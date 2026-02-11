<?php

namespace App\Service;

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
        $shipment = ShipmentMapper::toEntity($dto);

        $this->entityManager->persist($shipment);
        $this->entityManager->flush();

        return ShipmentMapper::toDetailDto($shipment);
    }
}
