# Training Instructions

## Lab 1: Basic CRUD (Recap)

- **Setup**: Created `Shipment` entity and `ShipmentController`.
- **Implementation**: Implemented GET and POST endpoints.
- **Bonuses**: "Handle with Care" (fragile field) and "Teapot Challenge".

## Lab 2: Enums and JSON (Recap)

- **Enums**: Created `ShipmentStatus` (`PLANNED`, `CONFIRMED`, `SHIPPED`, `DELIVERED`).
- **JSON**: Used `#[SerializedName]` for field renaming and `#[Ignore]` for hiding sensitive data.
- **Bonus**: Custom denormalizer for field aliases.

---

## Lab 3: Validation and API Documentation

**Objective**: Implement constraint-based validation on the API input (DTO) to automatically reject invalid requests, and generate a live, interactive contract (Swagger UI) from your PHP code.

## Prerequisites

Make sure Lab 2 is complete and working:

```bash
docker compose up -d training-database
php bin/console doctrine:schema:update --force
php bin/console doctrine:fixtures:load --no-interaction
php -S localhost:8080 -t public
```

## Tasks

### 1. Add Validation Constraints

Update `ShipmentDetailDto` with Symfony Validator constraints:

```php
use Symfony\Component\Validator\Constraints as Assert;

readonly class ShipmentDetailDto
{
    public function __construct(
        #[SerializedName('shipment_id')]
        public ?int $id,

        #[Assert\NotBlank(message: 'Destination is required')]
        #[SerializedName('destination_city')]
        public string $destination,

        #[Assert\Positive(message: 'Weight must be positive')]
        #[SerializedName('weight_kg')]
        public float $weight,

        #[Assert\NotNull(message: 'Status is required')]
        public ShipmentStatus $status,

        // ...
    ) {}
}
```

> **PHP/Symfony note:** Symfony Validator constraints (`#[Assert\NotBlank]`) are almost identical to Jakarta Bean Validation (`@NotBlank`). Same concepts, different syntax — PHP attributes vs Java annotations.

### 2. Apply Validation in the Controller

Use `#[MapRequestPayload]` for automatic deserialization + validation:

```php
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

#[Route('', methods: ['POST'])]
public function create(#[MapRequestPayload] ShipmentDetailDto $dto): JsonResponse
{
    // dto is already deserialized and validated
    // If validation fails, Symfony automatically returns 422
}
```

> **PHP/Symfony note:** `#[MapRequestPayload]` (Symfony 6.3+) is the equivalent of `@Valid @RequestBody` in Spring. It combines deserialization and validation in one step. On failure, it throws `ValidationFailedException` instead of Spring's `MethodArgumentNotValidException`.

### 3. Create an Exception Listener

Create `src/EventListener/ExceptionListener.php` to handle errors uniformly:

```php
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        // Handle NotFoundHttpException -> 404
        // Handle ValidationFailedException -> 422
        // Handle other exceptions -> 500
    }
}
```

> **PHP/Symfony note:** Symfony uses the Kernel Event system instead of Spring's `@RestControllerAdvice`. You subscribe to `kernel.exception` events using `#[AsEventListener]`. This is more explicit — you must subscribe to the event, whereas Spring uses a declarative annotation-based approach.

### 4. Install NelmioApiDocBundle

```bash
composer require nelmio/api-doc-bundle
```

### 5. Add OpenAPI Annotations

```php
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Shipments')]
class ShipmentController
{
    #[OA\Response(response: 200, description: 'List of all shipments')]
    #[Route('', methods: ['GET'])]
    public function index(): JsonResponse { ... }

    #[OA\Response(response: 200, description: 'Shipment details')]
    #[OA\Response(response: 404, description: 'Shipment not found')]
    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse { ... }
}
```

Swagger UI will be available at `/api/doc`.

> **PHP/Symfony note:** NelmioApiDocBundle uses the `zircote/swagger-php` library for OpenAPI attributes. `#[OA\Response]` is analogous to `@ApiResponse` in SpringDoc. Swagger UI is served at `/api/doc` instead of `/swagger-ui.html`.

### 6. Verify

```bash
# Test validation - should return 422
curl -X POST http://localhost:8080/api/v1/shipments \
  -H "Content-Type: application/json" \
  -d '{"destination_city": "", "weight_kg": -5, "status": "planned"}'

# Test Swagger UI
open http://localhost:8080/api/doc

# Run tests
php bin/phpunit
```
