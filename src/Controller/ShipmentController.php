<?php

namespace App\Controller;

use App\Dto\ShipmentDetailDto;
use App\Service\ShipmentService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/v1/shipments')]
class ShipmentController extends AbstractController
{
    public function __construct(
        private ShipmentService $shipmentService,
        private SerializerInterface $serializer,
    ) {}

    #[Route('', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $shipments = $this->shipmentService->findAll();

        $json = $this->serializer->serialize($shipments, 'json');

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $shipment = $this->shipmentService->findById($id);

        $json = $this->serializer->serialize($shipment, 'json');

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ShipmentDetailDto::class,
            'json',
        );

        $created = $this->shipmentService->create($dto);

        $json = $this->serializer->serialize($created, 'json');

        return new JsonResponse($json, Response::HTTP_CREATED, [], true);
    }
}
