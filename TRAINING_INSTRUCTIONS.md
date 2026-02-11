# Lab 5: Advanced Topics

## Objective

Learn production-ready practices: Doctrine Migrations, Monolog logging, health checks, and environment-specific configuration.

## Prerequisites

Make sure Lab 4 is complete and working:

```bash
docker compose up -d training-database external-legacy-api
php bin/console doctrine:schema:update --force
php bin/console doctrine:fixtures:load --no-interaction
php -S localhost:8080 -t public
```

## Tasks

### 1. Switch to Doctrine Migrations

Stop using `doctrine:schema:update` and switch to proper migrations:

```bash
# Generate migration from current Entity diff
php bin/console doctrine:migrations:diff

# Run the migration
php bin/console doctrine:migrations:migrate
```

> **PHP/Symfony note:** `doctrine:migrations:diff` auto-generates SQL migration files from the difference between your Entity classes and the current database schema. This is more production-safe than Hibernate's `ddl-auto=update` because migrations are versioned, reviewable, and reversible.

### 2. Configure Monolog Logging

```bash
composer require symfony/monolog-bundle
```

Add logging to `LegacyClient`:

```php
public function __construct(
    private HttpClientInterface $legacyClient,
    private LoggerInterface $logger,
) {}

public function getShipmentInfo(string $trackingId): ?array
{
    $this->logger->info('Calling legacy API for tracking ID: {id}', ['id' => $trackingId]);
    // ...
}
```

Configure JSON logging for production in `config/packages/monolog.yaml`:

```yaml
when@prod:
    monolog:
        handlers:
            main:
                type: stream
                path: '%kernel.logs_dir%/%kernel.environment%.log'
                level: info
                formatter: monolog.formatter.json
```

> **PHP/Symfony note:** Monolog is the standard logging library for Symfony, equivalent to SLF4J + Logback in Java. It supports channels, handlers, and formatters.

### 3. Create a Health Check Endpoint

Create `src/Controller/HealthController.php`:

```php
#[Route('/api/health')]
class HealthController extends AbstractController
{
    #[Route('', methods: ['GET'])]
    public function health(Connection $connection, LegacyClient $legacyClient): JsonResponse
    {
        $checks = [];

        // Check database
        try {
            $connection->executeQuery('SELECT 1');
            $checks['database'] = 'UP';
        } catch (\Exception $e) {
            $checks['database'] = 'DOWN';
        }

        // Check legacy API
        $legacyInfo = $legacyClient->getShipmentInfo('health-check');
        $checks['legacyApi'] = $legacyInfo !== null ? 'UP' : 'DOWN';

        $allUp = !in_array('DOWN', $checks);

        return $this->json(
            ['status' => $allUp ? 'UP' : 'DOWN', 'checks' => $checks],
            $allUp ? 200 : 503,
        );
    }
}
```

> **PHP/Symfony note:** Unlike Spring Boot Actuator, Symfony has no built-in health check system. You create it manually or use third-party bundles. This is a good example of Symfony's "less magic, more explicit" philosophy.

### 4. Environment-Specific Configuration

Explore Symfony's `.env` hierarchy:

```
.env              -> Default values (committed)
.env.local        -> Local overrides (NOT committed)
.env.test         -> Test defaults (committed)
.env.test.local   -> Local test overrides (NOT committed)
```

Use `when@test` / `when@prod` in YAML configs:

```yaml
# config/packages/doctrine.yaml
when@test:
    doctrine:
        dbal:
            dbname_suffix: '_test'

when@prod:
    doctrine:
        orm:
            auto_generate_proxy_classes: false
```

> **PHP/Symfony note:** Symfony's `.env` hierarchy (`.env` -> `.env.local` -> `.env.{APP_ENV}` -> `.env.{APP_ENV}.local`) is more flexible than Spring Boot's `application-{profile}.properties`. The `when@` syntax in YAML is equivalent to Spring's profile-specific configuration.

### 5. Verify

```bash
# Test migrations
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate --no-interaction

# Test health endpoint
curl http://localhost:8080/api/health

# Check logs
cat var/log/dev.log | tail -20

# Run all tests
php bin/phpunit
```
