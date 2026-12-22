<?php

declare(strict_types=1);

namespace kuaukutsu\poc\queue\amqp\tests\Integration;

use Closure;
use kuaukutsu\queue\core\QueueContext;
use kuaukutsu\queue\core\TaskInterface;
use Override;

final readonly class RecordingTask implements TaskInterface
{
    /** @param Closure(int, QueueContext): void $record */
    public function __construct(private int $id, private Closure $record)
    {
    }

    #[Override]
    public function handle(QueueContext $context): void
    {
        ($this->record)($this->id, $context);
    }
}
