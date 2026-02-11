# Shipment API — Курс по Symfony 7.4 LTS

## Обзор

Пошаговый курс по созданию REST API на **Symfony 7.4 LTS** (PHP 8.2+). Зеркалирует структуру Spring Boot курса с акцентом на особенности PHP и Symfony экосистемы.

### Стек технологий

| Компонент | Spring Boot (оригинал) | Symfony (этот курс) |
|---|---|---|
| Язык | Java 21 | PHP 8.2+ |
| Фреймворк | Spring Boot 3.5.7 | Symfony 7.4 LTS |
| Сборка/зависимости | Maven | Composer |
| ORM | Hibernate / Spring Data JPA | Doctrine ORM |
| Сериализация JSON | Jackson | Symfony Serializer |
| Валидация | Jakarta Bean Validation | Symfony Validator |
| Документация API | SpringDoc OpenAPI | NelmioApiDocBundle |
| HTTP-клиент | Java HttpClient | Symfony HttpClient |
| Тестирование | JUnit 5 + MockMvc | PHPUnit + WebTestCase |
| База данных | PostgreSQL 14 | PostgreSQL 14 |
| Контейнеризация | Docker + docker-compose | Docker + docker-compose |
| Мок внешнего API | WireMock | WireMock |

### Структура веток

```
main              → Базовый каркас проекта
lab1-start        → Инструкции для Lab 1
lab2-start        → Решение Lab 1 + инструкции для Lab 2
lab3-start        → Решение Lab 2 + инструкции для Lab 3
lab4-start        → Решение Lab 3 + инструкции для Lab 4
lab5-start        → Решение Lab 4 + инструкции для Lab 5
```

---

## `main` — Базовый каркас проекта

### Что создаем:
1. **Symfony-проект** через `symfony new shipment-api-service --webapp` (или `composer create-project symfony/skeleton`)
2. **Dockerfile** — многоэтапная сборка:
   - Этап 1: `composer install`
   - Этап 2: PHP 8.2 + Apache/nginx (или Symfony CLI dev-server для простоты)
3. **docker-compose.yml** — 3 сервиса:
   - `shipment-api-service` (приложение) — порт 8080
   - `training-database` (PostgreSQL 14) — порт 5432, БД `trainingdb`, user/password
   - `external-legacy-api` (WireMock 3.7.0) — порт 8081
4. **README.md** — пререквизиты, установка, запуск
5. **.env** — переменные окружения (DATABASE_URL и т.д.)

### Особенности PHP/Symfony (подчеркнуть в курсе):
- **Нет `main()` метода** — Symfony использует Front Controller (`public/index.php`), который обрабатывает все запросы через Kernel. В отличие от Spring Boot, где приложение запускается как самостоятельный Java-процесс
- **Composer vs Maven** — `composer.json`/`composer.lock` вместо `pom.xml`. Пакеты из Packagist, а не Maven Central
- **Symfony Flex** — плагин Composer, автоматически конфигурирует бандлы через "рецепты" (recipes). При `composer require doctrine` автоматически создаются конфиги, `.env` записи и т.д. Аналога в Spring Boot нет
- **Конфигурация**: `.env` + `config/packages/*.yaml` вместо единого `application.properties`
- **Структура каталогов**: `src/Controller/`, `src/Entity/`, `src/Repository/`, `config/`, `public/` — чёткое разделение по конвенции Symfony

### Файлы для создания:
```
shipment-api-service/
├── .env                          # DATABASE_URL, APP_ENV, APP_SECRET
├── .gitignore
├── composer.json
├── config/
│   ├── packages/
│   │   ├── doctrine.yaml         # Подключение к PostgreSQL
│   │   ├── framework.yaml
│   │   └── ...
│   ├── routes.yaml
│   └── services.yaml             # Автовайринг сервисов
├── docker-compose.yml
├── Dockerfile
├── public/
│   └── index.php                 # Front Controller
├── README.md
└── src/
    └── Kernel.php
```

---

## Lab 1 (`lab1-start`) — Базовый CRUD

### Цель:
Создать REST API с базовыми CRUD-операциями для управления доставками.

### Что создаем:

#### 1. Entity — `src/Entity/Shipment.php`
```php
#[ORM\Entity(repositoryClass: ShipmentRepository::class)]
#[ORM\Table(name: 'shipments')]
class Shipment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $destination;

    #[ORM\Column]
    private float $weight;

    #[ORM\Column(length: 50)]
    private string $status;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private \DateTimeInterface $shippingDate;

    // getters/setters
}
```

#### 2. Repository — `src/Repository/ShipmentRepository.php`
- Наследует `ServiceEntityRepository<Shipment>`
- Базовые методы `find()`, `findAll()`, `findBy()` доступны из коробки

#### 3. DTO — `src/Dto/ShipmentSummaryDto.php` и `src/Dto/ShipmentDetailDto.php`
- Используем `readonly class` (PHP 8.2) с constructor promotion
- Нет необходимости в Lombok — PHP constructor promotion делает это нативно

```php
readonly class ShipmentSummaryDto
{
    public function __construct(
        public int $id,
        public string $destination,
        public string $status,
    ) {}
}
```

#### 4. Mapper — `src/Mapper/ShipmentMapper.php`
- Статические методы `toSummaryDto()`, `toDetailDto()`, `toEntity()`

#### 5. Service — `src/Service/ShipmentService.php`
- Бизнес-логика: получение всех, получение по ID, создание
- Инъекция `ShipmentRepository` через конструктор (autowiring)

#### 6. Controller — `src/Controller/ShipmentController.php`
```php
#[Route('/api/v1/shipments')]
class ShipmentController extends AbstractController
{
    #[Route('', methods: ['GET'])]         // GET /api/v1/shipments
    #[Route('/{id}', methods: ['GET'])]    // GET /api/v1/shipments/{id}
    #[Route('', methods: ['POST'])]        // POST /api/v1/shipments
}
```

#### 7. Инициализация данных — `src/DataFixtures/ShipmentFixtures.php`
- Используем DoctrineFixturesBundle вместо `data.sql`
- Загрузка через `php bin/console doctrine:fixtures:load`

#### 8. Тесты — `tests/Controller/ShipmentControllerTest.php`
- Наследуем `WebTestCase`
- Тестируем через `static::createClient()` — аналог MockMvc

### Эндпоинты:
| Метод | URL | Описание | Код ответа |
|---|---|---|---|
| GET | /api/v1/shipments | Список всех доставок | 200 |
| GET | /api/v1/shipments/{id} | Детали доставки | 200 / 404 |
| POST | /api/v1/shipments | Создание доставки | 201 |

### Особенности PHP/Symfony (подчеркнуть в курсе):
- **PHP 8 Attributes vs Java Annotations** — `#[Route('/api')]` вместо `@GetMapping("/api")`. Синтаксис `#[...]` вместо `@`. Атрибуты — нативная фича PHP 8.0+, в Java аннотации существуют с Java 5
- **Constructor Promotion** — `public function __construct(private ShipmentService $service)` заменяет объявление поля + присваивание в конструкторе + Lombok. Это нативная фича PHP 8.0
- **readonly class** (PHP 8.2) — иммутабельные DTO без геттеров/сеттеров. Аналог Java record, но появился позже
- **Autowiring** — Symfony автоматически инжектит зависимости по типу, аналогично Spring `@Autowired`, но не требует аннотации на классе-получателе
- **Doctrine vs Hibernate**: В Doctrine нет "магического" интерфейса-репозитория как `JpaRepository<T, ID>` в Spring Data. Репозиторий — это обычный класс с явными методами. `findAll()`, `find($id)` наследуются от базового класса
- **Нет `@Service` аннотации** — в Symfony любой класс в `src/` автоматически регистрируется как сервис (autowiring). Не нужно помечать классы как `@Service` или `@Component`
- **Fixtures vs data.sql** — Doctrine Fixtures это PHP-код, а не SQL. Можно использовать Faker, создавать сложные связи. Более гибко, но требует отдельную команду для загрузки
- **Response** — явный `return $this->json($data, Response::HTTP_CREATED)` вместо неявного `@ResponseStatus`

### Бонусные задания:
- **"Handle with Care"**: Добавить поле `fragile` — показать `php bin/console doctrine:schema:update` vs `hibernate.ddl-auto=update` или миграции Doctrine
- **"Teapot Challenge"**: Эндпоинт HTTP 418

---

## Lab 2 (`lab2-start`) — JSON-маппинг и сериализация

### Цель:
Научиться управлять JSON-представлением данных через Symfony Serializer.

### Что добавляем/изменяем:

#### 1. Настройка Symfony Serializer
- Установка: `composer require symfony/serializer` (обычно уже есть в webapp)
- Конфигурация в `config/packages/framework.yaml`

#### 2. Переименование полей — `#[SerializedName]`
```php
#[SerializedName('shipment_id')]
public int $id;

#[SerializedName('destination_city')]
public string $destination;

#[SerializedName('weight_kg')]
public float $weight;
```

#### 3. Скрытие полей — `#[Ignore]`
```php
#[Ignore]
public string $internalNotes;
```

#### 4. Форматирование дат
```php
#[Context([DateTimeNormalizer::FORMAT_KEY => 'd-M-Y'])]
public \DateTimeInterface $shippingDate;
```

#### 5. Enum-сериализация — PHP 8.1 BackedEnum
```php
enum ShipmentStatus: string
{
    case PLANNED = 'planned';
    case CONFIRMED = 'confirmed';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';
}
```

#### 6. Обработка неизвестных полей
- По умолчанию Serializer игнорирует неизвестные поля при десериализации
- Для строгости — кастомный денормалайзер

#### 7. Алиасы (аналог `@JsonAlias`)
- Нет прямого аналога `@JsonAlias` — написать кастомный денормалайзер `WeightAliasDenormalizer` который преобразует `weight_lbs` → `weight_kg`

### Особенности PHP/Symfony (подчеркнуть в курсе):
- **Архитектура Serializer**: Normalizer (объект ↔ массив) + Encoder (массив ↔ JSON/XML/CSV). В Jackson всё в одном. Symfony разделяет преобразование на два этапа — это позволяет легко поддерживать разные форматы (JSON, XML, CSV) с одним набором правил
- **Нет `@JsonAlias`** — Symfony Serializer не имеет прямого аналога. Нужен кастомный денормалайзер. Это хороший момент для демонстрации расширяемости Serializer через свои нормалайзеры
- **PHP native Enums** — в отличие от Java, PHP enums появились только в 8.1. `BackedEnum` с `string`/`int` значениями автоматически сериализуется. Не нужны `@JsonValue`/`@JsonCreator`
- **Serialization Groups** — Symfony поддерживает `#[Groups(['summary', 'detail'])]` для контроля видимости полей в разных контекстах. Это мощная альтернатива множеству DTO-классов, но в курсе мы используем явные DTO для зеркалирования Spring Boot подхода
- **`#[Context]` атрибут** — позволяет задавать контекст сериализации прямо на свойстве. Аналог `@JsonFormat`, но более универсальный

### Тестирование:
- Bruno API-коллекция с 4 тестовыми запросами
- Unit-тесты сериализации/десериализации

---

## Lab 3 (`lab3-start`) — Валидация и документация API

### Цель:
Добавить валидацию входных данных и автоматическую документацию API.

### Что добавляем/изменяем:

#### 1. Валидация — Symfony Validator
```php
// src/Dto/ShipmentDetailDto.php
use Symfony\Component\Validator\Constraints as Assert;

readonly class ShipmentDetailDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Destination is required')]
        public string $destination,

        #[Assert\Positive(message: 'Weight must be positive')]
        public float $weight,

        #[Assert\NotNull(message: 'Status is required')]
        public ShipmentStatus $status,
    ) {}
}
```

#### 2. Применение валидации в контроллере
Два подхода (показать оба):
- **Подход 1**: Ручная валидация через `ValidatorInterface`
- **Подход 2**: `#[MapRequestPayload]` — автоматическая десериализация + валидация (Symfony 6.3+). Аналог `@Valid @RequestBody`

```php
#[Route('', methods: ['POST'])]
public function create(#[MapRequestPayload] ShipmentDetailDto $dto): JsonResponse
{
    // dto уже валидирован, при ошибке — автоматический 422
}
```

#### 3. Обработка ошибок — EventListener
```php
// src/EventListener/ExceptionListener.php
#[AsEventListener(event: KernelEvents::EXCEPTION)]
class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        // Обработка ValidationFailedException, NotFoundHttpException и др.
    }
}
```

#### 4. API документация — NelmioApiDocBundle
```bash
composer require nelmio/api-doc-bundle
```

```php
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Shipments')]
class ShipmentController
{
    #[OA\Response(response: 200, description: 'List of shipments')]
    #[OA\Response(response: 404, description: 'Shipment not found')]
    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse { ... }
}
```

- Swagger UI доступен на `/api/doc`

### Особенности PHP/Symfony (подчеркнуть в курсе):
- **`#[MapRequestPayload]`** — появился в Symfony 6.3. Объединяет десериализацию + валидацию в один шаг. Аналог `@Valid @RequestBody` в Spring, но "моложе" и с другой механикой ошибок (выбрасывает `ValidationFailedException`, а не `MethodArgumentNotValidException`)
- **EventListener vs `@RestControllerAdvice`** — Symfony использует событийную модель ядра (Kernel Events). `kernel.exception` — аналог `@ExceptionHandler`. Symfony более явный: нужно подписаться на событие, Spring Boot — декларативный подход через аннотации
- **Symfony Validator** — практически идентичен Jakarta Bean Validation: те же концепции (`#[Assert\NotBlank]` = `@NotBlank`), но PHP атрибуты вместо Java аннотаций. Symfony также поддерживает кастомные constraint'ы через свои классы
- **NelmioApiDocBundle vs SpringDoc** — NelmioApiDocBundle использует библиотеку `zircote/swagger-php` для OpenAPI-аннотаций. Атрибуты `#[OA\Response]` аналогичны `@ApiResponse`. Swagger UI доступен по `/api/doc` вместо `/swagger-ui.html`

### Тестирование:
- Bruno-коллекция расширена до 7 тестов (включая тесты валидации)
- Тесты на ошибки валидации (400/422)

---

## Lab 4 (`lab4-start`) — Интеграция с внешним API

### Цель:
Научиться вызывать внешние HTTP API и обрабатывать ответы.

### Что добавляем/изменяем:

#### 1. Symfony HttpClient
```bash
composer require symfony/http-client
```

#### 2. Legacy-клиент — `src/Client/LegacyClient.php`
```php
class LegacyClient
{
    public function __construct(
        private HttpClientInterface $legacyClient,  // scoped client
    ) {}

    public function getShipmentInfo(string $trackingId): LegacyShipmentDto
    {
        $response = $this->legacyClient->request('GET', '/api/legacy/shipments/' . $trackingId);
        return $response->toArray(); // автоматическая десериализация
    }
}
```

#### 3. Scoped HTTP Client — `config/packages/framework.yaml`
```yaml
framework:
    http_client:
        scoped_clients:
            legacy.client:
                base_uri: '%env(LEGACY_API_URL)%'
                timeout: 5
                max_duration: 5
```

#### 4. WireMock-моки
- `mock-data/wiremock/mappings/legacy-success.json`
- `mock-data/wiremock/mappings/legacy-slow-tokyo.json` (таймаут)

#### 5. Интеграция в ShipmentService
- Вызов LegacyClient при получении деталей доставки
- Обработка ошибок (timeout, 5xx, 404)

### Особенности PHP/Symfony (подчеркнуть в курсе):
- **Scoped Clients** — Symfony позволяет конфигурировать именованные HTTP-клиенты в YAML с разными base_uri и таймаутами. Клиент автоматически инжектится по имени переменной. В Spring Boot аналог — создание бина `WebClient`/`RestClient` вручную
- **Ленивые ответы (Lazy Responses)** — `$response->toArray()` не блокирует до вызова. Это позволяет отправить несколько запросов параллельно. В Java `HttpClient` ответ тоже можно получать асинхронно, но Symfony делает это по умолчанию
- **`MockHttpClient`** — для юнит-тестов Symfony предоставляет `MockHttpClient` из коробки. Не нужен отдельный мок-фреймворк. Аналог Mockito + WireMock, но встроенный
- **Автоматическая десериализация** — `$response->toArray()` сразу парсит JSON в массив. Для маппинга в объект можно использовать Serializer. В Java нужен явный `ObjectMapper.readValue()`
- **Обработка ошибок** — Symfony HttpClient выбрасывает исключения при HTTP-ошибках (4xx, 5xx) автоматически при доступе к телу ответа. В Java нужно явно проверять статус-код

### Тестирование:
- Bruno-коллекция расширена до 9 тестов
- Тесты на успешный ответ и таймаут
- Unit-тесты LegacyClient с MockHttpClient

---

## Lab 5 (`lab5-start`) — Продвинутые темы

### Цель:
Познакомиться с продвинутыми возможностями Symfony для production-ready API.

### Что добавляем/изменяем:

#### 1. Doctrine Migrations (вместо `ddl-auto=update`)
```bash
composer require doctrine/doctrine-migrations-bundle
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```
- Показать правильный подход к управлению схемой БД в production
- Объяснить почему `doctrine:schema:update` неприемлем для production

#### 2. Логирование с Monolog
```bash
composer require symfony/monolog-bundle
```
- Настройка каналов логирования
- Логирование HTTP-запросов к внешнему API
- Structured logging (JSON-формат)

#### 3. Health Check / Actuator (аналог Spring Boot Actuator)
- Эндпоинт `/api/health` — проверка БД и внешнего API
- Обсудить отсутствие аналога Spring Boot Actuator в Symfony

#### 4. Environment-specific конфигурация
- `.env.local`, `.env.test`, `.env.prod`
- Профили конфигурации (`when@test`, `when@prod` в YAML)
- Сравнить с `application-{profile}.properties` в Spring Boot

### Особенности PHP/Symfony (подчеркнуть в курсе):
- **Doctrine Migrations vs Hibernate DDL** — Doctrine подход к миграциям более строгий и production-ready из коробки. `doctrine:migrations:diff` автоматически генерирует SQL-миграцию из разницы между Entity и схемой БД
- **Monolog** — стандарт логирования в Symfony. Аналог SLF4J + Logback в Java. Поддерживает каналы, обработчики, форматеры
- **Нет Spring Boot Actuator** — в Symfony нет единого аналога. Health check делается вручную или через сторонние бандлы
- **Иерархия `.env` файлов** — `.env` → `.env.local` → `.env.{APP_ENV}` → `.env.{APP_ENV}.local`. Более гибкая система, чем `application-{profile}.properties`

---

## Общая последовательность действий для Claude

### Шаг 1: Создание каркаса (`main`)
1. Инициализировать git-репозиторий
2. Создать Symfony проект
3. Настроить Docker (docker-compose.yml, Dockerfile)
4. Настроить подключение к PostgreSQL
5. Написать README.md
6. Коммит + создание всех веток

### Шаг 2: Lab 1 (`lab1-start`)
1. Создать ветку от main
2. Добавить инструкции lab1 в README или отдельный файл
3. Переключиться на `lab2-start`
4. Реализовать решение Lab 1 (Entity, Repository, DTO, Mapper, Service, Controller, Fixtures, Tests)

### Шаг 3: Lab 2 (`lab2-start`)
1. Добавить инструкции lab2
2. Переключиться на `lab3-start`
3. Реализовать решение Lab 2 (Serializer настройка, атрибуты, Enum, денормалайзер)

### Шаг 4: Lab 3 (`lab3-start`)
1. Добавить инструкции lab3
2. Переключиться на `lab4-start`
3. Реализовать решение Lab 3 (Validator, ExceptionListener, NelmioApiDocBundle)

### Шаг 5: Lab 4 (`lab4-start`)
1. Добавить инструкции lab4
2. Переключиться на `lab5-start`
3. Реализовать решение Lab 4 (HttpClient, LegacyClient, WireMock)

### Шаг 6: Lab 5 (`lab5-start`)
1. Добавить инструкции lab5
2. Реализовать решение Lab 5 (Migrations, Monolog, Health Check, Env config)

## Верификация

Для каждой лабораторной:
1. `docker compose up -d training-database external-legacy-api`
2. `php bin/console doctrine:schema:update --force` (или migrations для Lab 5)
3. `php bin/console doctrine:fixtures:load` (Lab 1+)
4. `symfony server:start` или `php -S localhost:8080 -t public`
5. Проверить эндпоинты через Bruno/curl
6. `php bin/phpunit` — все тесты проходят
