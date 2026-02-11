# Lab 4: External API Integration

## Objective

Learn to call external HTTP APIs and handle responses using Symfony HttpClient.

## Prerequisites

Make sure Lab 3 is complete and working. Start **both** database and external API mock:

```bash
docker compose up -d training-database external-legacy-api
php bin/console doctrine:schema:update --force
php bin/console doctrine:fixtures:load --no-interaction
php -S localhost:8080 -t public
```

## Tasks

### 1. Add LEGACY_API_URL to `.env`

```
LEGACY_API_URL=http://localhost:8081
```

### 2. Configure a Scoped HTTP Client

Add to `config/packages/framework.yaml`:

```yaml
framework:
    http_client:
        scoped_clients:
            legacy.client:
                base_uri: '%env(LEGACY_API_URL)%'
                timeout: 5
                max_duration: 5
```

> **PHP/Symfony note:** Scoped clients let you configure named HTTP clients with different base URIs and timeouts in YAML. The client is automatically injected by variable name (`$legacyClient`). In Spring Boot, you'd manually create a `WebClient`/`RestClient` bean.

### 3. Create the Legacy Client

Create `src/Client/LegacyClient.php`:

```php
class LegacyClient
{
    public function __construct(
        private HttpClientInterface $legacyClient,
    ) {}

    public function getShipmentInfo(string $trackingId): array
    {
        $response = $this->legacyClient->request('GET', '/api/legacy/shipments/' . $trackingId);
        return $response->toArray();
    }
}
```

> **PHP/Symfony note:** Key differences from Java's `HttpClient`:
> - **Lazy responses**: `$response->toArray()` does not block until called. You can fire multiple requests in parallel.
> - **Auto-exceptions**: Symfony HttpClient throws exceptions on 4xx/5xx automatically when accessing the response body. In Java, you must check the status code manually.
> - **`MockHttpClient`**: Symfony provides a built-in mock client for unit tests — no Mockito needed.

### 4. Create WireMock Mappings

Create mock responses in `mock-data/wiremock/mappings/`:

**`legacy-success.json`** — returns shipment info for any tracking ID:
```json
{
  "request": { "method": "GET", "urlPattern": "/api/legacy/shipments/.*" },
  "response": { "status": 200, "jsonBody": { "trackingId": "ABC123", "carrier": "DHL" } }
}
```

**`legacy-slow-tokyo.json`** — simulates a timeout for Tokyo shipments:
```json
{
  "request": { "method": "GET", "url": "/api/legacy/shipments/tokyo" },
  "response": { "status": 200, "fixedDelayMilliseconds": 10000 }
}
```

### 5. Integrate into ShipmentService

Call `LegacyClient` when retrieving shipment details. Handle timeouts and errors gracefully.

### 6. Write Tests with MockHttpClient

```php
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

$mockClient = new MockHttpClient([
    new MockResponse(json_encode(['trackingId' => 'ABC', 'carrier' => 'DHL'])),
]);
```

> **PHP/Symfony note:** `MockHttpClient` is built into Symfony — no need for a separate mock framework.

### 7. Verify

```bash
# Test with WireMock running
curl http://localhost:8080/api/v1/shipments/1

# Test timeout (if integrated)
curl http://localhost:8080/api/v1/shipments/tokyo-shipment

# Run tests
php bin/phpunit
```
