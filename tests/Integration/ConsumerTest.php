<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\Integration;

use Amp\DeferredFuture;
use Amp\TimeoutCancellation;
use Closure;
use DI\Container;
use kuaukutsu\poc\queue\amqp\Builder;
use kuaukutsu\poc\queue\amqp\Consumer;
use kuaukutsu\queue\core\QueueContext;
use kuaukutsu\queue\core\QueueMessage;
use kuaukutsu\queue\core\QueueTask;
use Revolt\EventLoop;
use RuntimeException;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataSet;
use Testo\Test;
use Thesis\Amqp\Channel;
use Thesis\Amqp\Message;
use Throwable;

use function DI\value;

#[Test]
#[Covers(Consumer::class)]
#[Covers(Builder::class, 'buildConsumer')]
final class ConsumerTest
{
    #[DataSet([false], 'handler succeeds')]
    #[DataSet([true], 'handler failure reaches withCatch')]
    public function dispatchesAndAcknowledgesDeliveries(bool $handlerFails): void
    {
        $queue = new RabbitMqQueue();
        $queue->withChannel(static function (Channel $channel) use ($queue, $handlerFails): void {
            $context = QueueContext::make($queue)->withExternal(['requestId' => 'consume-task']);
            $first = QueueMessage::makeMessage(new QueueTask(RecordingTask::class, ['id' => 1]), $context);
            $next = QueueMessage::makeMessage(new QueueTask(RecordingTask::class, ['id' => 2]), $context);
            $channel->confirmSelect();
            foreach ([$first, $next] as $body) {
                $confirmation = $channel->publish(new Message($body), routingKey: $queue->getRoutingKey());
                Assert::notNull($confirmation);
                $confirmation->await(new TimeoutCancellation(5))->ensurePublished();
            }

            $failure = new RuntimeException('Task execution failed.');
            $handled = [];
            $caught = [];
            /** @var DeferredFuture<null> $dispatched */
            $dispatched = new DeferredFuture();
            $container = new Container();
            $record = static function (
                int $id,
                QueueContext $taskContext,
            ) use (
                &$handled,
                $dispatched,
                $handlerFails,
                $failure,
            ): void {
                $handled[] = [$id, $taskContext];
                if ($id === 1 && $handlerFails) {
                    throw $failure;
                }

                if ($id === 2) {
                    // Let the delivery callback queue its ack before the test disconnects the consumer.
                    EventLoop::defer(static fn() => $dispatched->complete());
                }
            };
            $container->set(Closure::class, value($record));
            $consumer = $queue->builder($container)
                ->withCatch(static function (?string $body, Throwable $error) use (&$caught): void {
                    $caught[] = [$body, $error];
                })
                ->buildConsumer();

            try {
                $consumer->consume($queue);
                // With prefetch 1, RabbitMQ sends the second delivery only after the first ack.
                $dispatched->getFuture()->await(
                    new TimeoutCancellation(5, 'RabbitMQ did not dispatch both deliveries.'),
                );
            } finally {
                $consumer->disconnect();
            }

            Assert::equals($handled, [[1, $context], [2, $context]]);
            Assert::same($caught, $handlerFails ? [[$first, $failure]] : []);
            Assert::null(
                $channel->get($queue->getRoutingKey(), noAck: true, cancellation: new TimeoutCancellation(5)),
                'A delivery remained in the queue after the consumer disconnected.',
            );
        });
    }
}
