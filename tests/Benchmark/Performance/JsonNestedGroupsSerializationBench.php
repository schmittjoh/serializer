<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Benchmark\Performance;

use JMS\Serializer\Exclusion\GroupsExclusionStrategy;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\Serializer;
use JMS\Serializer\SerializerBuilder;

/**
 * Groups are evaluated once per property, so this uses nested objects with several properties
 */
class JsonNestedGroupsSerializationBench
{
    private const AMOUNT_OF_OBJECTS = 2000;

    private const NESTING_LEVELS = 4;

    /**
     * @var Serializer
     */
    private $serializer;

    /**
     * @var NestedGroupsBenchNode[]
     */
    private $collection = [];

    public function __construct()
    {
        $this->serializer = SerializerBuilder::create()->build();

        for ($i = 0; $i < self::AMOUNT_OF_OBJECTS; $i++) {
            $node = null;
            for ($level = 0; $level < self::NESTING_LEVELS; $level++) {
                $node = new NestedGroupsBenchNode($node);
            }

            $this->collection[] = $node;
        }
    }

    public function benchSerialization(): void
    {
        $groups = [GroupsExclusionStrategy::DEFAULT_GROUP];
        for ($level = 1; $level < self::NESTING_LEVELS; $level++) {
            $groups = [GroupsExclusionStrategy::DEFAULT_GROUP, 'child' => $groups];
        }

        $this->serializer->serialize($this->collection, 'json', SerializationContext::create()->setGroups($groups));
    }
}

class NestedGroupsBenchNode
{
    public $id = 1;

    public $name = 'foo';

    public $description = 'foo bar';

    public $price = 1.5;

    public $enabled = true;

    public $position = 2;

    public $status = 'new';

    public $child;

    public function __construct(?self $child)
    {
        $this->child = $child;
    }
}
