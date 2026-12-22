<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\Integration;

use Thesis\Amqp\DeliveryMode;

final readonly class DeliveryOptions
{
    public function __construct(public DeliveryMode $mode)
    {
    }
}
