<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\Integration;

use Amp\TimeoutCancellation;
use Closure;
use DI\Container;
use InvalidArgumentException;
use kuaukutsu\poc\queue\amqp\Builder;
use kuaukutsu\poc\queue\amqp\internal\FactoryProxy;
use kuaukutsu\queue\core\SchemaInterface;
use Override;
use Testo\Core\Exception\SkipTest;
use Thesis\Amqp\Channel;
use Thesis\Amqp\Client;
use Thesis\Amqp\Config;

final readonly class RabbitMqQueue implements SchemaInterface
{
    /** @var non-empty-string */
    private string $routingKey;

    private Config $config;

    public function __construct()
    {
        $uri = getenv('TEST_AMQP_URI');
        if ($uri === false || $uri === '') {
            throw new SkipTest('Set TEST_AMQP_URI to an isolated RabbitMQ broker.');
        }

        $host = parse_url($uri, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new InvalidArgumentException('TEST_AMQP_URI must specify a RabbitMQ host.');
        }

        $this->config = Config::fromURI($uri);
        $this->routingKey = 'testo.amqp.' . bin2hex(random_bytes(16));
    }

    #[Override]
    public function getRoutingKey(): string
    {
        return $this->routingKey;
    }

    public function builder(Container $container = new Container()): Builder
    {
        return (new Builder(new FactoryProxy($container)))->withConfig($this->config);
    }

    /**
     * @param Closure(Channel): void $test
     */
    public function withChannel(Closure $test, bool $autoDelete = false): void
    {
        $client = new Client($this->config);
        try {
            $channel = $client->channel(new TimeoutCancellation(5));
            $channel->queueDeclare(queue: $this->routingKey, durable: true, autoDelete: $autoDelete);
            try {
                $test($channel);
            } finally {
                $channel->queueDelete($this->routingKey);
            }
        } finally {
            $client->disconnect(cancellation: new TimeoutCancellation(5));
        }
    }
}
