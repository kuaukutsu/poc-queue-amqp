## Библиотека для обработки задач через внешнюю очередь

[![PHP Version Require](http://poser.pugx.org/kuaukutsu/poc-queue-amqp/require/php)](https://packagist.org/packages/kuaukutsu/poc-queue-amqp)
[![Latest Stable Version](https://poser.pugx.org/kuaukutsu/poc-queue-amqp/v/stable)](https://packagist.org/packages/kuaukutsu/poc-queue-amqp)
[![License](http://poser.pugx.org/kuaukutsu/poc-queue-amqp/license)](https://packagist.org/packages/kuaukutsu/poc-queue-amqp)
[![Psalm Level](https://shepherd.dev/github/kuaukutsu/poc-queue-amqp/level.svg)](https://shepherd.dev/github/kuaukutsu/poc-queue-amqp)
[![Psalm Type Coverage](https://shepherd.dev/github/kuaukutsu/poc-queue-amqp/coverage.svg)](https://shepherd.dev/github/kuaukutsu/poc-queue-amqp)

Очередь: **RabbitMQ**  

Драйвер для работы: **thesis/amqp**,
pure asynchronous (fiber based) strictly typed full-featured PHP driver for AMQP 0.9.1 protocol.

Дополнительно: support for **interceptors**, 
which can be used to add functionality to the application without modifying the core code of the application.

### Installation

```shell
composer require kuaukutsu/poc-queue-amqp
```

### Usage

```php
$container = new Container();
$builder = (new Builder(new FactoryProxy($container)))
    ->withConfig(
        new Config(
            urls: ['rabbitmq:5672'],
            user: 'rabbit',
            password: 'rabbit',
        )
    );

// publisher
$publisher = $builder->buildPublisher();

// consumer
$consumer = $builder->buildConsumer();
```

Publish with confirmation

```php
// $schema instanceof QueueSchemaInterface

$publisher
    ->withConfirm()
    ->push(
        $schema,
        new QueueTask(
            target: QueueHandlerStub::class,
            arguments: [
                'id' => 21273,
                'name' => 'test handler',
            ],
        ),
    );
```

### Формат сообщений queue-core 0.7.1

Тело сообщения содержит нативную PHP-сериализацию пары `QueueTask` и `QueueContext`.
Для DTO и перечислений в аргументах задачи или атрибутах контекста укажите разрешённые классы потребителю, включая классы вложенных значений.
Декодируйте только сообщения от доверенных издателей, даже если настроен список разрешённых классов.

```php
use App\Queue\TaskPayload;

$consumer = $builder
    ->withAllowedPayloadClasses([TaskPayload::class])
    ->buildConsumer();
```

Потребитель на `queue-core` 0.7.1 читает ранее записанные сообщения в нативном формате PHP, если их поля и классы проходят новую проверку. Новый декодер отклоняет `igbinary`. Если старые издатели использовали `igbinary`, остановите публикацию в эту очередь и дайте старым потребителям обработать оставшиеся сообщения перед обновлением.

При ошибке декодирования потребитель передаёт исходное тело и исключение в `withCatch()`, если он настроен, и подтверждает доставку после успешного возврата обработчика или при его отсутствии.

Ссылки:
- https://github.com/thesis-php/amqp
- https://github.com/rabbitmq/rabbitmq-tutorials/tree/main/php-thesis
- https://spiral.dev/docs/framework-interceptors/current/en

### Tests

The unit suite runs locally after `composer install`.

```shell
vendor/bin/testo --suite=Unit --no-coverage
```

Set `TEST_AMQP_URI` to the URI of a dedicated RabbitMQ instance for the integration suite.

```shell
TEST_AMQP_URI='amqp://testo:testo@127.0.0.1:5672' \
  vendor/bin/testo --config=testo.integration.php --suite=Integration --no-coverage
```

Benchmark

```
PHPBench (1.4.1) running benchmarks...
with configuration file: /benchmark/phpbench.json
with PHP version 8.3.22, xdebug ✔, opcache ❌

\kuaukutsu\poc\queue\redis\benchmarks\PublisherBench

    benchAsWhile............................I4 - Mo167.758ms (±55.89%)
    benchAsBatch............................I4 - Mo11.905ms (±3.25%)

Subjects: 2, Assertions: 0, Failures: 0, Errors: 0
+----------------+--------------+-----+------+-----+----------+-----------+---------+
| benchmark      | subject      | set | revs | its | mem_peak | mode      | rstdev  |
+----------------+--------------+-----+------+-----+----------+-----------+---------+
| PublisherBench | benchAsWhile |     | 10   | 5   | 6.405mb  | 167.758ms | ±55.89% |
| PublisherBench | benchAsBatch |     | 10   | 5   | 6.216mb  | 11.905ms  | ±3.25%  |
+----------------+--------------+-----+------+-----+----------+-----------+---------+
```
