<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\Integration;

use Amp\TimeoutCancellation;
use ArrayIterator;
use Exception;
use kuaukutsu\poc\queue\amqp\Builder;
use kuaukutsu\poc\queue\amqp\Publisher;
use kuaukutsu\queue\core\exception\QueueDeclareException;
use kuaukutsu\queue\core\exception\QueuePublishException;
use kuaukutsu\queue\core\QueueContext;
use kuaukutsu\queue\core\QueueMessage;
use kuaukutsu\queue\core\QueueTask;
use Testo\Assert;
use Testo\Assert\Api\ExpectedException;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;
use Thesis\Amqp\Channel;
use Thesis\Amqp\DeliveryMode;
use Thesis\Amqp\Exception\ChannelWasClosed;

#[Test]
#[Covers(Publisher::class)]
#[Covers(Builder::class, 'buildPublisher')]
final class PublisherTest
{
    public function publishesPersistentTaskWithItsContext(): void
    {
        $queue = new RabbitMqQueue();
        $queue->withChannel(static function (Channel $channel) use ($queue): void {
            $task = new QueueTask(RecordingTask::class, ['id' => 42]);
            $context = QueueContext::make($queue)
                ->incrAttempt(3)
                ->withTimeout(30)
                ->withExternal(['requestId' => 'publish-single']);
            $publisher = $queue->builder()->buildPublisher();

            try {
                $uuid = $publisher->push($queue, $task, $context);

                $delivery = $channel->get(
                    $queue->getRoutingKey(),
                    noAck: true,
                    cancellation: new TimeoutCancellation(5),
                );
                Assert::notNull($delivery);
                $message = QueueMessage::makeFromMessage($delivery->message->body);
                Assert::same($uuid, $task->getUuid());
                Assert::same($delivery->message->deliveryMode, DeliveryMode::Persistent);
                Assert::same($delivery->routingKey, $queue->getRoutingKey());
                Assert::same($message->task->getUuid(), $uuid);
                Assert::same($message->task->target, RecordingTask::class);
                Assert::same($message->task->arguments, ['id' => 42]);
                Assert::equals($message->context, $context);
                Assert::same($message->getIdempotencyKey(), '3.' . $uuid);
            } finally {
                $publisher->disconnect();
            }

            Assert::null(
                $channel->get($queue->getRoutingKey(), noAck: true, cancellation: new TimeoutCancellation(5)),
                'A single push must publish exactly one message.',
            );
        });
    }

    public function returnsBatchUuidsAndPublishesEachTaskInOrder(): void
    {
        $queue = new RabbitMqQueue();
        $queue->withChannel(static function (Channel $channel) use ($queue): void {
            $first = new QueueTask(RecordingTask::class, ['id' => 10]);
            $second = new QueueTask(RecordingTask::class, ['id' => 20]);
            $publisher = $queue->builder()->buildPublisher();

            try {
                $uuids = $publisher->pushBatch($queue, new ArrayIterator([$first, $second]));
            } finally {
                $publisher->disconnect();
            }

            Assert::same($uuids, [$first->getUuid(), $second->getUuid()]);
            foreach ([$first, $second] as $task) {
                $delivery = $channel->get(
                    $queue->getRoutingKey(),
                    noAck: true,
                    cancellation: new TimeoutCancellation(5),
                );
                Assert::notNull($delivery);
                $message = QueueMessage::makeFromMessage($delivery->message->body);
                Assert::same($message->task->getUuid(), $task->getUuid());
                Assert::same($message->task->target, $task->target);
                Assert::same($message->task->arguments, $task->arguments);
                Assert::same($message->context->routingKey, $queue->getRoutingKey());
                Assert::same($message->context->attempt, 1);
            }
            Assert::null($channel->get($queue->getRoutingKey(), noAck: true, cancellation: new TimeoutCancellation(5)));
        });
    }

    public function leavesIncompatibleQueueUntouchedForAnEmptyBatch(): void
    {
        $queue = new RabbitMqQueue();
        $queue->withChannel(static function (Channel $channel) use ($queue): void {
            $publisher = $queue->builder()->buildPublisher();

            try {
                $uuids = $publisher->pushBatch($queue, []);
            } finally {
                $publisher->disconnect();
            }

            Assert::same($uuids, []);
            Assert::null($channel->get($queue->getRoutingKey(), noAck: true, cancellation: new TimeoutCancellation(5)));
        }, autoDelete: true);
    }

    public function publishesNothingWhenTheSecondTaskCannotBeSerialized(): never
    {
        $queue = new RabbitMqQueue();
        $queue->withChannel(static function (Channel $channel) use ($queue): void {
            $first = new QueueTask(RecordingTask::class, ['id' => 10]);
            $second = new QueueTask(RecordingTask::class, ['id' => static fn(): int => 20]);
            $publisher = $queue->builder()->buildPublisher();

            try {
                Expect::exception(QueuePublishException::class)
                    ->fromMethod(Publisher::class, 'pushBatch')
                    ->withPrevious(
                        Exception::class,
                        static fn(ExpectedException $previous): ExpectedException => $previous->withMessage(
                            "Serialization of 'Closure' is not allowed",
                        ),
                    );

                $publisher->pushBatch($queue, [$first, $second]);
            } finally {
                $publisher->disconnect();

                Assert::null(
                    $channel->get($queue->getRoutingKey(), noAck: true, cancellation: new TimeoutCancellation(5)),
                    'A batch with an unserializable task must publish no messages.',
                );
            }
        });

        Assert::fail('Publisher returned successfully despite an unserializable task.');
    }

    public function mapsIncompatibleQueueDeclarationToQueueDeclareException(): never
    {
        $queue = new RabbitMqQueue();
        $queue->withChannel(static function () use ($queue): void {
            $task = new QueueTask(RecordingTask::class, ['id' => 42]);
            $publisher = $queue->builder()->buildPublisher();

            try {
                Expect::exception(QueueDeclareException::class)
                    ->withMessageContaining($queue->getRoutingKey())
                    ->withPrevious(
                        ChannelWasClosed::class,
                        static fn(ExpectedException $previous): ExpectedException => $previous->withCode(406),
                    );

                $publisher->push($queue, $task);
            } finally {
                $publisher->disconnect();
            }
        }, autoDelete: true);

        Assert::fail('Publisher returned successfully despite an incompatible queue declaration.');
    }
}
