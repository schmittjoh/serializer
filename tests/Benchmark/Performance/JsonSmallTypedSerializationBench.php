<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Benchmark\Performance;

use JMS\Serializer\Serializer;
use JMS\Serializer\SerializerBuilder;

/**
 * Many small serialize() calls with an explicit type.
 */
class JsonSmallTypedSerializationBench
{
    /**
     * @var Serializer
     */
    private $serializer;

    /**
     * @var int
     */
    private $amountOfCalls = 2000;

    public function __construct()
    {
        $this->serializer = SerializerBuilder::create()->build();
    }

    public function benchSerialization(): void
    {
        for ($i = 0; $i < $this->amountOfCalls; $i++) {
            $this->serializer->serialize(['foo' => 1], 'json', null, 'array<string, int>');
        }
    }
}
