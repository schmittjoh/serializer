<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Benchmark\Performance;

use JMS\Serializer\Serializer;
use JMS\Serializer\SerializerBuilder;
use JMS\Serializer\Tests\Fixtures\ObjectWithOptionalProperties;

class JsonDeserializationBench
{
    private const TYPE = 'array<' . ObjectWithOptionalProperties::class . '>';

    /**
     * @var Serializer
     */
    private $serializer;

    /**
     * @var string
     */
    private $sparseJson;

    /**
     * @var string
     */
    private $fullJson;

    /**
     * @var int
     */
    protected $amountOfObjects = 10000;

    public function __construct()
    {
        $this->serializer = SerializerBuilder::create()->build();

        $sparse = ['id' => 1, 'title' => 'foo'];
        $full = $sparse + [
            'status' => 'published',
            'description' => 'bar',
            'author' => 'baz',
            'rating' => 5,
            'parent' => null,
            'children' => [],
        ];

        $this->sparseJson = json_encode(array_fill(0, $this->amountOfObjects, $sparse));
        $this->fullJson = json_encode(array_fill(0, $this->amountOfObjects, $full));
    }

    public function benchMostKeysMissing(): void
    {
        $this->serializer->deserialize($this->sparseJson, self::TYPE, 'json');
    }

    public function benchAllKeysPresent(): void
    {
        $this->serializer->deserialize($this->fullJson, self::TYPE, 'json');
    }
}
