<?php

namespace App\Controller;

use App\Dto\ShipmentDetailDto;
use App\Service\ShipmentService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/shipments')]
class ShipmentController extends AbstractController
{
    public function __construct(
        private ShipmentService $shipmentService,
    ) {}

    #[Route('', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $shipments = $this->shipmentService->findAll();

        return $this->json($shipments);
    }

    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $shipment = $this->shipmentService->findById($id);

        return $this->json($shipment);
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $dto = new ShipmentDetailDto(
            id: null,
            destination: $data['destination'] ?? '',
            weight: (float) ($data['weight'] ?? 0),
            status: $data['status'] ?? '',
            shippingDate: $data['shippingDate'] ?? date('Y-m-d'),
        );

        $created = $this->shipmentService->create($dto);

        return $this->json($created, Response::HTTP_CREATED);
    }
}
