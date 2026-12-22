<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp;

use Closure;
use InvalidArgumentException;
use kuaukutsu\queue\core\BuilderInterface;
use kuaukutsu\queue\core\handler\FactoryInterface;
use kuaukutsu\queue\core\handler\HandlerInterface;
use kuaukutsu\queue\core\handler\Pipeline;
use kuaukutsu\queue\core\interceptor\InterceptorInterface;
use Override;
use Psr\Container\ContainerExceptionInterface;
use RuntimeException;
use Thesis\Amqp\Client;
use Thesis\Amqp\Config;

/**
 * @api
 */
final class Builder implements BuilderInterface
{
    private Config $config;

    private HandlerInterface $handler;

    private ?Closure $catch = null;

    /**
     * @var list<class-string>
     */
    private array $allowedPayloadClasses = [];

    public function __construct(
        FactoryInterface $factory,
        ?HandlerInterface $handler = null,
    ) {
        $this->config = new Config();
        $this->handler = $handler ?? new Pipeline($factory);
    }

    public function withConfig(Config $config): self
    {
        $clone = clone $this;
        $clone->config = $config;

        return $clone;
    }

    #[Override]
    public function withCatch(Closure $catch): BuilderInterface
    {
        $clone = clone $this;
        $clone->catch = $catch;

        return $clone;
    }

    /**
     * @param InterceptorInterface|class-string<InterceptorInterface> ...$interceptor
     * @throws InvalidArgumentException
     * @throws ContainerExceptionInterface
     */
    #[Override]
    public function withInterceptors(InterceptorInterface|string ...$interceptor): self
    {
        $clone = clone $this;
        $clone->handler = $this->handler->withInterceptors(...$interceptor);

        return $clone;
    }

    /**
     * @param list<class-string> $allowedPayloadClasses
     */
    #[Override]
    public function withAllowedPayloadClasses(array $allowedPayloadClasses): self
    {
        $clone = clone $this;
        $clone->allowedPayloadClasses = $allowedPayloadClasses;

        return $clone;
    }

    /**
     * @throws RuntimeException
     */
    #[Override]
    public function buildPublisher(): Publisher
    {
        return (new Publisher(new Client($this->config)))->withConfirm();
    }

    #[Override]
    public function buildConsumer(): Consumer
    {
        return new Consumer(
            new Client($this->config),
            $this->handler,
            $this->catch,
            allowedPayloadClasses: $this->allowedPayloadClasses,
        );
    }
}
