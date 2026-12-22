<?php

declare(strict_types=1);

use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\SuiteConfig;

$uri = getenv('TEST_AMQP_URI');
if ($uri === false || $uri === '') {
    throw new RuntimeException('Set TEST_AMQP_URI to an isolated RabbitMQ broker to run the Integration suite.');
}

return new ApplicationConfig(
    src: ['src'],
    suites: [
        new SuiteConfig(name: 'Integration', location: ['tests/Integration']),
    ],
);
