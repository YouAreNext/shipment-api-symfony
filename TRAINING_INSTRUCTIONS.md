# Lab 1: Basic CRUD Operations

## Objective

Create a REST API with basic CRUD operations for managing shipments.

## Prerequisites

Make sure the database is running:

```bash
docker compose up -d training-database
composer install
```

## Tasks

### 1. Create the Shipment Entity

Create `src/Entity/Shipment.php` with the following fields:

| Field | Type | Constraints |
|-------|------|-------------|
| `id` | `int` (auto-generated) | Primary key |
| `destination` | `string(255)` | Not nullable |
| `weight` | `float` | Not nullable |
| `status` | `string(50)` | Not nullable |
| `shippingDate` | `date` | Not nullable |

Use Doctrine ORM attributes (`#[ORM\Entity]`, `#[ORM\Column]`, etc.) to map the entity to a `shipments` table.

> **PHP/Symfony note:** Unlike Java annotations (`@Entity`), PHP uses native attributes with the `#[...]` syntax (available since PHP 8.0).

### 2. Create the Repository

Create `src/Repository/ShipmentRepository.php` extending `ServiceEntityRepository`.

> **PHP/Symfony note:** Unlike Spring Data JPA's `JpaRepository<T, ID>` interface that auto-generates methods, Doctrine repositories are concrete classes. Basic methods like `find()`, `findAll()`, `findBy()` are inherited from the base class.

### 3. Create the DTOs

Create two DTOs using `readonly class` with constructor promotion:

- `src/Dto/ShipmentSummaryDto.php` — fields: `id`, `destination`, `status`
- `src/Dto/ShipmentDetailDto.php` — fields: `id`, `destination`, `weight`, `status`, `shippingDate`

> **PHP/Symfony note:** PHP 8.2 `readonly class` with constructor promotion replaces Java's Lombok `@Data`/`@Builder`. No getters/setters needed — public readonly properties are immutable by design.
>
> ```php
> readonly class ShipmentSummaryDto
> {
>     public function __construct(
>         public int $id,
>         public string $destination,
>         public string $status,
>     ) {}
> }
> ```

### 4. Create the Mapper

Create `src/Mapper/ShipmentMapper.php` with static methods:
- `toSummaryDto(Shipment $entity): ShipmentSummaryDto`
- `toDetailDto(Shipment $entity): ShipmentDetailDto`
- `toEntity(ShipmentDetailDto $dto): Shipment`

### 5. Create the Service

Create `src/Service/ShipmentService.php` with methods:
- `findAll(): array` — returns all shipments as `ShipmentSummaryDto[]`
- `findById(int $id): ShipmentDetailDto` — returns one shipment or throws `NotFoundHttpException`
- `create(ShipmentDetailDto $dto): ShipmentDetailDto` — creates and persists a new shipment

Inject `ShipmentRepository` via constructor. Symfony's autowiring will handle dependency injection automatically.

> **PHP/Symfony note:** No `@Service` annotation needed! Any class in `src/` is automatically registered as a service in Symfony's DI container.

### 6. Create the Controller

Create `src/Controller/ShipmentController.php` extending `AbstractController`:

| Method | Route | Description | Response Code |
|--------|-------|-------------|---------------|
| `GET` | `/api/v1/shipments` | List all shipments | 200 |
| `GET` | `/api/v1/shipments/{id}` | Get shipment details | 200 / 404 |
| `POST` | `/api/v1/shipments` | Create a shipment | 201 |

Use `#[Route]` attributes for routing.

> **PHP/Symfony note:** Return responses explicitly with `$this->json($data, Response::HTTP_CREATED)`. Unlike Spring Boot's implicit `@ResponseBody`, Symfony requires you to build the response object.

### 7. Create Data Fixtures

Create `src/DataFixtures/ShipmentFixtures.php` to seed initial data.

Load them with:
```bash
php bin/console doctrine:fixtures:load
```

> **PHP/Symfony note:** Doctrine Fixtures are PHP code, not SQL files like Spring Boot's `data.sql`. This allows using Faker, building complex relationships, and reusing fixture logic.

### 8. Create the Database Schema

Run:
```bash
php bin/console doctrine:schema:update --force
```

### 9. Write Tests

Create `tests/Controller/ShipmentControllerTest.php` extending `WebTestCase`:

```php
class ShipmentControllerTest extends WebTestCase
{
    public function testGetAllShipments(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/shipments');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');
    }
}
```

> **PHP/Symfony note:** `WebTestCase::createClient()` is the equivalent of Spring's `MockMvc`. It simulates HTTP requests without starting a real server.

### 10. Verify

```bash
# Create schema
php bin/console doctrine:schema:update --force

# Load fixtures
php bin/console doctrine:fixtures:load --no-interaction

# Start dev server
php -S localhost:8080 -t public

# Test endpoints
curl http://localhost:8080/api/v1/shipments
curl http://localhost:8080/api/v1/shipments/1

# Run tests
php bin/phpunit
```

## Bonus Challenges

### Handle with Care
Add a `fragile` (boolean) field to the `Shipment` entity. Run `php bin/console doctrine:schema:update --dump-sql` to see the generated SQL, then `--force` to apply. This demonstrates Doctrine's schema diff — similar to Hibernate's `ddl-auto=update`.

### Teapot Challenge
Create an endpoint that returns HTTP 418 (I'm a teapot):
```php
return new Response("I'm a teapot", Response::HTTP_I_AM_A_TEAPOT);
```
