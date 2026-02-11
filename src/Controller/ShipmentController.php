<?php

namespace App\Controller;

use App\Dto\ShipmentDetailDto;
use App\Service\ShipmentService;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[OA\Tag(name: 'Shipments')]
#[Route('/api/v1/shipments')]
class ShipmentController extends AbstractController
{
    public function __construct(
        private ShipmentService $shipmentService,
        private SerializerInterface $serializer,
    ) {}

    #[OA\Response(response: 200, description: 'List of all shipments')]
    #[Route('', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $shipments = $this->shipmentService->findAll();

        $json = $this->serializer->serialize($shipments, 'json');

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[OA\Response(response: 200, description: 'Shipment details')]
    #[OA\Response(response: 404, description: 'Shipment not found')]
    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $shipment = $this->shipmentService->findById($id);

        $json = $this->serializer->serialize($shipment, 'json');

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[OA\Response(response: 201, description: 'Shipment created')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[Route('', methods: ['POST'])]
    public function create(#[MapRequestPayload] ShipmentDetailDto $dto): JsonResponse
    {
        $created = $this->shipmentService->create($dto);

        $json = $this->serializer->serialize($created, 'json');

        return new JsonResponse($json, Response::HTTP_CREATED, [], true);
    }
}
