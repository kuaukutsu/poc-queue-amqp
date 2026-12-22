<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\Unit;

use DI\Container;
use kuaukutsu\poc\queue\amqp\Builder;
use kuaukutsu\poc\queue\amqp\internal\FactoryProxy;
use kuaukutsu\poc\queue\amqp\tests\Unit\BuilderSupport\Stub\RecordingHandler;
use kuaukutsu\queue\core\interceptor\ArgumentsVerifyInterceptor;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;
use Thesis\Amqp\Config;
use Throwable;

#[Test]
#[Covers(Builder::class)]
final class BuilderTest
{
    public function delegatesInterceptorsInOrderAndKeepsBuilderCopiesIsolated(): void
    {
        $configuredHandler = new RecordingHandler();
        $originalHandler = new RecordingHandler($configuredHandler);
        $builder = new Builder(new FactoryProxy(new Container()), $originalHandler);
        $interceptor = new ArgumentsVerifyInterceptor();
        $interceptorClass = ArgumentsVerifyInterceptor::class;

        $configured = $builder->withInterceptors($interceptor, $interceptorClass);
        $configured->withInterceptors();
        $builder->withInterceptors($interceptorClass);

        Assert::notSame($configured, $builder);
        Assert::same($originalHandler->interceptorCalls, [[$interceptor, $interceptorClass], [$interceptorClass]]);
        Assert::same($configuredHandler->interceptorCalls, [[]]);
    }

    public function withConfigReturnsANewBuilder(): void
    {
        $builder = new Builder(new FactoryProxy(new Container()));
        $config = new Config(vhost: '/jobs');

        $configured = $builder->withConfig($config);

        Assert::notSame($configured, $builder);
    }

    public function withCatchReturnsANewBuilder(): void
    {
        $builder = new Builder(new FactoryProxy(new Container()));
        $catch = static function (?string $body, Throwable $exception): void {
            throw $exception;
        };

        $configured = $builder->withCatch($catch);

        Assert::notSame($configured, $builder);
    }
}
