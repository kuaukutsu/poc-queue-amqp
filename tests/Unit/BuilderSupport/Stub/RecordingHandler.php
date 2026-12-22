<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\Unit\BuilderSupport\Stub;

use kuaukutsu\queue\core\handler\HandlerInterface;
use kuaukutsu\queue\core\interceptor\InterceptorInterface;
use kuaukutsu\queue\core\QueueMessage;
use LogicException;
use Override;

final class RecordingHandler implements HandlerInterface
{
    /** @var list<array<array-key, InterceptorInterface|class-string<InterceptorInterface>>> */
    public array $interceptorCalls = [];

    public function __construct(private readonly ?HandlerInterface $configured = null)
    {
    }

    /** @param InterceptorInterface|class-string<InterceptorInterface> ...$interceptors */
    #[Override]
    public function withInterceptors(InterceptorInterface|string ...$interceptors): HandlerInterface
    {
        $this->interceptorCalls[] = $interceptors;

        return $this->configured ?? $this;
    }

    #[Override]
    public function handle(QueueMessage $message): void
    {
        throw new LogicException('Configuring the builder must not handle a message.');
    }
}
