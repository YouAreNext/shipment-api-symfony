# Training Instructions

## Lab 1: Basic CRUD (Recap)

In this lab, you established the foundation of the Shipment API.

### 1.0 Setup

- **Domain**: Created `Shipment` entity with fields: `id`, `destination`, `weight`, `status`.
- **DTOs**:
    - `ShipmentSummaryDto` with fields: `id`, `destination`, `weight`
    - `ShipmentDetailDto` with fields: `id`, `destination`, `weight`, `status`
- **Mapper**: Created `ShipmentMapper` to convert between entities and DTOs.
- **Service**: Created `ShipmentService` to handle business logic.
- **Controller**: Created `ShipmentController` with `#[Route]` attributes.

### 1.1 Implementation

- **Endpoints**:
    - Implemented `GET /api/v1/shipments`
    - Implemented `GET /api/v1/shipments/{id}`
    - Implemented `POST /api/v1/shipments`
- **DTO Usage**:
    - `GET /shipments` returns `ShipmentSummaryDto`
    - `GET /shipments/{id}` returns `ShipmentDetailDto`
    - `POST /shipments` accepts and returns `ShipmentDetailDto`
- **Error Handling**:
    - Returned 404 if ID not found.

---

## Lab 2: JSON Mapping and Serialization

**Goal**: Implement automated mapping of JSON data to PHP objects (DTOs) and vice-versa using Symfony Serializer.

**Why?**

- **Integrity**: Consistent mapping ensures data integrity.
- **Contract**: DTOs define the API contract.
- **Efficiency**: Automated mapping avoids manual parsing.

## Objective

Learn to control JSON representation of your data using Symfony Serializer.

## Prerequisites

Make sure Lab 1 is complete and working:

```bash
docker compose up -d training-database
php bin/console doctrine:schema:update --force
php bin/console doctrine:fixtures:load --no-interaction
php -S localhost:8080 -t public
```

## Tasks

### 1. Rename JSON Fields — `#[SerializedName]`

Update `ShipmentDetailDto` to use custom JSON field names:

```php
use Symfony\Component\Serializer\Attribute\SerializedName;

#[SerializedName('shipment_id')]
public ?int $id,

#[SerializedName('destination_city')]
public string $destination,

#[SerializedName('weight_kg')]
public float $weight,
```

> **PHP/Symfony note:** `#[SerializedName]` is the equivalent of Jackson's `@JsonProperty`. Unlike Jackson, the Symfony Serializer separates the process into two stages: **Normalizer** (object ↔ array) and **Encoder** (array ↔ JSON/XML/CSV). This allows the same normalization rules to work across multiple output formats.

### 2. Hide Sensitive Fields — `#[Ignore]`

Add an `internalNotes` field to the DTO and hide it from JSON output:

```php
use Symfony\Component\Serializer\Attribute\Ignore;

#[Ignore]
public ?string $internalNotes = null,
```

> **PHP/Symfony note:** `#[Ignore]` replaces Jackson's `@JsonIgnore`.

### 3. Format Dates — `#[Context]`

Control date format in JSON output:

```php
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

#[Context([DateTimeNormalizer::FORMAT_KEY => 'd-m-Y'])]
public \DateTimeInterface $shippingDate,
```

> **PHP/Symfony note:** `#[Context]` is more flexible than Jackson's `@JsonFormat`. It can set any serialization context directly on the property, not just date formats.

### 4. Create ShipmentStatus Enum

Create `src/Enum/ShipmentStatus.php` as a PHP 8.1 backed enum:

```php
enum ShipmentStatus: string
{
    case PENDING = 'pending';
    case SHIPPED = 'shipped';
    case PLANNED = 'planned';
    case CONFIRMED = 'confirmed';
    case DELIVERED = 'delivered';
}
```

Update the Entity and DTOs to use `ShipmentStatus` instead of `string`.

> **PHP/Symfony note:** PHP 8.1 native enums with `BackedEnum` are automatically serialized to their string/int value by Symfony Serializer. No need for `@JsonValue`/`@JsonCreator` like in Java.

### 5. Handle Field Aliases (Bonus)

Create a custom denormalizer to accept `weight_lbs` as an alias for `weight_kg`:

```php
// src/Serializer/WeightAliasDenormalizer.php
```

> **PHP/Symfony note:** There is no direct equivalent of Jackson's `@JsonAlias`. Instead, you create a custom denormalizer — this demonstrates the extensibility of Symfony's Serializer architecture.

### 6. Update the Controller

Update `ShipmentController` to use `SerializerInterface` for JSON serialization instead of `$this->json()`:

```php
public function __construct(
    private ShipmentService $shipmentService,
    private SerializerInterface $serializer,
) {}
```

### 7. Verify

```bash
# Test renamed fields
curl http://localhost:8080/api/v1/shipments/1
# Should return: {"shipment_id": 1, "destination_city": "Paris", "weight_kg": 2.5, ...}

# Test enum serialization
curl -X POST http://localhost:8080/api/v1/shipments \
  -H "Content-Type: application/json" \
  -d '{"destination_city": "Rome", "weight_kg": 3.0, "status": "planned", "shippingDate": "01-Apr-2025"}'

# Run tests
php bin/phpunit
```
