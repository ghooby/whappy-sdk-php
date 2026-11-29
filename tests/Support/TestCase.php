<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase as BaseTestCase;
use Whappy\Config;
use Whappy\Whappy;

abstract class TestCase extends BaseTestCase
{
    protected FakeTransport $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transport = new FakeTransport();
    }

    /** Cliente com instância configurada e retry desligado. */
    protected function whappy(?string $instanceId = 'ins_test', int $maxRetries = 0): Whappy
    {
        return new Whappy(new Config('key_test', $instanceId, maxRetries: $maxRetries), transport: $this->transport);
    }
}
