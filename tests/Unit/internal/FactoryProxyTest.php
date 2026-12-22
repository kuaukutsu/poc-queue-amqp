<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\Unit\internal;

use DI\Container;
use DI\DependencyException;
use kuaukutsu\poc\queue\amqp\internal\FactoryProxy;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;
use Thesis\Amqp\Config;

use function DI\factory;

#[Test]
#[Covers(FactoryProxy::class)]
final class FactoryProxyTest
{
    public function resolvesTheRegisteredEntryByClassName(): void
    {
        $registered = new Config(vhost: '/jobs');
        $proxy = new FactoryProxy(new Container([Config::class => $registered]));

        $result = $proxy->make(Config::class);

        Assert::same($result, $registered);
    }

    public function forwardsNamedConstructorParameters(): void
    {
        $proxy = new FactoryProxy(new Container());

        $config = $proxy->make(Config::class, ['vhost' => '/jobs', 'heartbeat' => 0]);

        Assert::same($config->vhost, '/jobs');
        Assert::same($config->heartbeat, 0);
    }

    public function propagatesTheOriginalContainerException(): never
    {
        $failure = new DependencyException('Queue config dependency could not be resolved.');
        $container = new Container([
            Config::class => factory(static fn(): never => throw $failure),
        ]);
        $proxy = new FactoryProxy($container);

        Expect::exception($failure, same: true);

        $proxy->make(Config::class);
        Assert::fail('Expected the registered factory to fail.');
    }
}
