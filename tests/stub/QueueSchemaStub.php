<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\stub;

use kuaukutsu\queue\core\SchemaInterface;
use Override;

enum QueueSchemaStub: string implements SchemaInterface
{
    case low = 'low';
    case high = 'high';

    #[Override]
    public function getRoutingKey(): string
    {
        return $this->name;
    }
}
