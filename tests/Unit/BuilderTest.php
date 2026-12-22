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
    public function delegatesInterceptorsAndKeepsTheOriginalHandlerOnTheOriginalBuilder(): void
    {
        $configuredHandler = new RecordingHandler();
        $originalHandler = new RecordingHandler($configuredHandler);
        $builder = new Builder(new FactoryProxy(new Container()), $originalHandler);
        $first = new ArgumentsVerifyInterceptor();
        $second = new ArgumentsVerifyInterceptor();

        $configured = $builder->withInterceptors($first, $second);
        $configured->withInterceptors();
        $builder->withInterceptors($second);

        Assert::notSame($configured, $builder);
        Assert::same($originalHandler->interceptorCalls, [[$first, $second], [$second]]);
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
