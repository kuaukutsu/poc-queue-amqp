<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp;

use Closure;
use kuaukutsu\queue\core\ConsumerInterface;
use kuaukutsu\queue\core\exception\QueueConsumeException;
use kuaukutsu\queue\core\exception\QueueDeclareException;
use kuaukutsu\queue\core\handler\HandlerInterface;
use kuaukutsu\queue\core\QueueMessage;
use kuaukutsu\queue\core\SchemaInterface;
use Override;
use Thesis\Amqp\Channel;
use Thesis\Amqp\Client;
use Thesis\Amqp\DeliveryMessage;
use Throwable;

/**
 * @api
 */
final readonly class Consumer implements ConsumerInterface
{
    private Channel $channel;

    /**
     * @param list<class-string> $allowedPayloadClasses Additional payload classes and enums for trusted messages.
     */
    public function __construct(
        private Client $client,
        private HandlerInterface $handler,
        private ?Closure $catch = null,
        private array $allowedPayloadClasses = [],
    ) {
        $this->channel = $client->channel();
    }

    /**
     * @throws QueueDeclareException
     * @throws QueueConsumeException
     */
    #[Override]
    public function consume(SchemaInterface $schema): void
    {
        try {
            $this->channel->queueDeclare(
                queue: $schema->getRoutingKey(),
                durable: true,
            );
        } catch (Throwable $exception) {
            throw new QueueDeclareException($schema, $exception);
        }

        $catch = $this->catch;
        $handler = $this->handler;
        $allowedPayloadClasses = $this->allowedPayloadClasses;

        try {
            $this->channel->qos(prefetchCount: 1);
            $this->channel->consume(
                callback: static function (DeliveryMessage $delivery) use (
                    $handler,
                    $catch,
                    $allowedPayloadClasses,
                ): void {
                    try {
                        $handler->handle(
                            QueueMessage::makeFromMessage($delivery->message->body, $allowedPayloadClasses),
                        );
                    } catch (Throwable $exception) {
                        if (is_callable($catch)) {
                            $catch($delivery->message->body, $exception);
                        }

                        // DLQ
                    }

                    $delivery->ack();
                },
                queue: $schema->getRoutingKey(),
            );
        } catch (Throwable $exception) {
            throw new QueueConsumeException($schema, $exception);
        }
    }

    #[Override]
    public function disconnect(): void
    {
        $this->channel->close();
        $this->client->disconnect();
    }
}
