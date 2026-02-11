# Training Instructions

## Lab 1: Basic CRUD (Recap)

- **Setup**: Created `Shipment` entity and `ShipmentController`.
- **Implementation**: Implemented GET and POST endpoints.
- **Bonuses**: "Handle with Care" (fragile field) and "Teapot Challenge".

## Lab 2: Enums and JSON (Recap)

- **Enums**: Created `ShipmentStatus` (`PENDING`, `SHIPPED`, `PLANNED`, `CONFIRMED`, `DELIVERED`).
- **JSON**: Used `#[SerializedName]` for field renaming and `#[Ignore]` for hiding sensitive data.
- **Bonus**: Custom denormalizer for field aliases.

## Lab 3: Validation (Recap)

- **Validation**: Added `#[Assert\NotBlank]`, `#[Assert\Positive]`, `#[Assert\NotNull]` to `ShipmentDetailDto`.
- **Controller**: Enabled validation with `#[MapRequestPayload]`.
- **Error Handling**: Created `ExceptionListener` to handle `ValidationFailedException`.
- **Bonus**: Custom error structure.

---

## Lab 4: External API Integration

**Objective**: Implement a PHP service that acts as a client to consume an external API, focusing on robust error handling and timeout configuration.

### Lab 4.1: Symfony HttpClient (Theory)

We will use Symfony's `HttpClient` component with scoped clients.

**Key Steps:**

1.  **Configure the Client**: Define a scoped client in `config/packages/framework.yaml`
2.  **Inject the Client**: Type-hint `HttpClientInterface` with the matching variable name
3.  **Send a Request**: `$client->request('POST', '/path', ['json' => $data])`

> **PHP/Symfony note:** Unlike Java's `HttpClient` which requires manual creation, Symfony scoped clients are configured in YAML and automatically injected by variable name. Responses are lazy — no blocking until you access the body.

### Lab 4.2: Exercise - Implementing the Client

#### Task 1: Build the Service

Create a new service to handle external calls.

1.  Create a class `LegacyClient` in your `Client` directory.
2.  Add a method `public function notifyShipment(string $destination, float $weight): string`

#### Task 2: Implement the Call

Use Symfony HttpClient to call the legacy API.

1.  Add `LEGACY_API_URL=http://localhost:8081` to `.env`
2.  Configure a scoped client in `config/packages/framework.yaml`:

```yaml
framework:
    http_client:
        scoped_clients:
            legacy.client:
                base_uri: '%env(LEGACY_API_URL)%'
                timeout: 5
                max_duration: 5
```

3.  Inject the client and make a POST request:

```php
class LegacyClient
{
    public function __construct(
        private HttpClientInterface $legacyClient,
    ) {}

    public function notifyShipment(string $destination, float $weight): string
    {
        $response = $this->legacyClient->request('POST', '/legacy/shipments', [
            'json' => [
                'destination' => $destination,
                'weight' => $weight,
            ],
        ]);

        return $response->getContent();
    }
}
```

> **PHP/Symfony note:** `$response->getContent()` automatically throws on 4xx/5xx status codes. In Java, you must check `response.statusCode()` manually.

#### Task 3: Configure Timeouts

Production systems need timeouts to avoid hanging forever.

1.  The scoped client already defines `timeout: 5` (connect) and `max_duration: 5` (total).
2.  WireMock mapping `legacy-slow-tokyo.json` simulates a 10-second delay for Tokyo shipments.

#### Task 4: Handle Remote Errors

What if the API is down or returns an error?

1.  Wrap the call in a try/catch for `TransportExceptionInterface` (timeouts, DNS errors).
2.  Catch generic `\Exception` for HTTP errors (4xx/5xx).
3.  Return a fallback message when the legacy system is unreachable.

### Lab 4.3: WireMock Mappings

Create mock responses in `mock-data/wiremock/mappings/`:

**`legacy-success.json`** — returns a success response for any POST:
```json
{
  "request": { "method": "POST", "url": "/legacy/shipments" },
  "response": { "status": 200, "jsonBody": { "legacy_id": "LEG-9999", "status": "RECEIVED", "message": "Shipment registered in Mainframe." } }
}
```

**`legacy-slow-tokyo.json`** — simulates a timeout for Tokyo shipments:
```json
{
  "priority": 1,
  "request": { "method": "POST", "url": "/legacy/shipments", "bodyPatterns": [{ "contains": "Tokyo" }] },
  "response": { "status": 200, "fixedDelayMilliseconds": 10000, "jsonBody": { "legacy_id": "LEG-TOKYO-SLOW", "status": "DELAYED" } }
}
```

### Lab 4.4: Integration

Integrate `LegacyClient` into `ShipmentService.create()` to notify the legacy system when a new shipment is created.

### Lab 4.5: Verify

```bash
# Start WireMock
docker compose up -d training-database external-legacy-api

# Create a shipment (should notify legacy)
curl -X POST http://localhost:8080/api/v1/shipments \
  -H "Content-Type: application/json" \
  -d '{"destination_city": "Lyon", "weight_kg": 10.5, "status": "planned", "shipping_date": "25-03-2025"}'

# Run tests
php bin/phpunit
```

### Bonus Exercise (Lab 4)

- **Typed Response**: Instead of returning `String`, create a DTO for the legacy response and use Symfony Serializer to deserialize the JSON response into a PHP object.
