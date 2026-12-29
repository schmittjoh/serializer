<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Exclusion;

use JMS\Serializer\Annotation as Serializer;
use JMS\Serializer\Context;
use JMS\Serializer\DeserializationContext;
use JMS\Serializer\Exclusion\ExclusionStrategyInterface;
use JMS\Serializer\Exclusion\GroupsExclusionStrategy;
use JMS\Serializer\Metadata\ClassMetadata;
use JMS\Serializer\Metadata\PropertyMetadata;
use JMS\Serializer\Metadata\StaticPropertyMetadata;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Compares nested groups found through the path keys cached in the context with a calculation that always walks the whole metadata stack.
 */
class NestedGroupsCacheTest extends TestCase
{
    private const NESTED_GROUPS = [
        'foo',
        'a' => ['bar', 'b' => ['foo', 'a' => ['baz']], 'a' => ['a' => ['foo']]],
        'b' => ['c' => ['bar'], 'b' => ['foo']],
    ];

    /**
     * @dataProvider getStackChanges
     */
    #[DataProvider('getStackChanges')]
    public function testGeneratedStacks(bool $changeStackDirectly)
    {
        mt_srand(1234);

        $class = new ClassMetadata(\stdClass::class);
        $properties = [];
        foreach (['a', 'b', 'c', 'd'] as $name) {
            $properties[] = $this->createProperty($name);
        }

        $groups = new GroupsExclusionStrategy(self::NESTED_GROUPS);

        for ($run = 0; $run < 300; $run++) {
            // A few properties per run, so that the same metadata is often repeated in the stack
            $runProperties = array_map(static fn () => $properties[mt_rand(0, count($properties) - 1)], range(0, mt_rand(1, 5)));
            $context = SerializationContext::create();
            $stack = $context->getMetadataStack();

            for ($step = 0; $step < 60; $step++) {
                $direct = $changeStackDirectly && mt_rand(0, 1);

                if (!$stack->isEmpty() && mt_rand(0, 99) < 45) {
                    if ($direct) {
                        $stack->pop();
                    } elseif ($stack->top() instanceof PropertyMetadata) {
                        $context->popPropertyMetadata();
                    } else {
                        $context->popClassMetadata();
                    }
                } else {
                    $metadata = mt_rand(0, 2) ? $runProperties[mt_rand(0, count($runProperties) - 1)] : $class;
                    if ($direct) {
                        $stack->push($metadata);
                    } elseif ($metadata instanceof PropertyMetadata) {
                        $context->pushPropertyMetadata($metadata);
                    } else {
                        $context->pushClassMetadata($metadata);
                    }
                }

                // Levels that nobody asked for have to be filled in later
                if (!$changeStackDirectly && 0 === mt_rand(0, 2)) {
                    continue;
                }

                self::assertSame(self::groupsFor(self::NESTED_GROUPS, $context), $groups->getGroupsFor($context));
            }
        }
    }

    public static function getStackChanges(): array
    {
        return [
            'through the context' => [false],
            'also directly on the stack' => [true],
        ];
    }

    public function testParentReplacedDirectlyOnTheStack()
    {
        $class = new ClassMetadata(\stdClass::class);
        $groups = new GroupsExclusionStrategy(['a' => ['foo'], 'b' => ['bar']]);

        $context = SerializationContext::create();
        $context->pushPropertyMetadata($this->createProperty('a'));
        $context->pushClassMetadata($class);
        self::assertSame(['foo'], $groups->getGroupsFor($context));

        $stack = $context->getMetadataStack();
        $stack->pop();
        $stack->pop();
        $stack->push($this->createProperty('b'));
        self::assertSame(['bar'], $groups->getGroupsFor($context));

        $stack->push($class);
        self::assertSame(['bar'], $groups->getGroupsFor($context));
    }

    public function testPathsWithSameConcatenatedNamesAreDistinguished()
    {
        $groups = new GroupsExclusionStrategy(['a' => ['b1:c' => ['foo']], 'a1:b' => ['c' => ['bar']]]);

        foreach ([[['a', 'b1:c'], ['foo']], [['a1:b', 'c'], ['bar']]] as [$path, $expected]) {
            $context = SerializationContext::create();
            foreach ($path as $name) {
                $context->pushPropertyMetadata($this->createProperty($name));
            }

            self::assertSame($expected, $groups->getGroupsFor($context));
        }
    }

    /**
     * @dataProvider getStrategies
     */
    #[DataProvider('getStrategies')]
    public function testObjectGraph(ExclusionStrategyInterface $strategy, ExclusionStrategyInterface $reference, string $expectedJson)
    {
        $serializer = SerializerBuilder::create()->build();
        $graph = self::createGraph();
        $fullJson = $serializer->serialize($graph, 'json');

        // The second round reuses the strategy instance with another context
        for ($i = 0; $i < 2; $i++) {
            $json = $serializer->serialize($graph, 'json', SerializationContext::create()->addExclusionStrategy($strategy));
            self::assertSame($expectedJson, $json);
            self::assertSame($expectedJson, $serializer->serialize($graph, 'json', SerializationContext::create()->addExclusionStrategy($reference)));

            $object = $serializer->deserialize($fullJson, NestedGroupsNode::class, 'json', DeserializationContext::create()->addExclusionStrategy($strategy));
            $expected = $serializer->deserialize($fullJson, NestedGroupsNode::class, 'json', DeserializationContext::create()->addExclusionStrategy($reference));
            self::assertEquals($expected, $object);
            self::assertNotEquals($graph, $object);
        }
    }

    public static function getStrategies(): iterable
    {
        $groups = ['Default', 'left' => ['Default', 'left' => ['name']], 'items' => ['name', 'right' => ['Default']]];

        $reference = self::createStrategy(static fn (PropertyMetadata $property, Context $context) => !array_intersect($property->groups ?: ['Default'], array_filter(self::groupsFor($groups, $context), is_string(...))));

        $json = '{"left":{"left":{"name":"ll"},"right":{}},"right":{"left":{"left":{}}},"items":[{"name":"i1"},{"name":"i2"}]}';

        yield 'nested groups' => [new GroupsExclusionStrategy($groups), $reference, $json];

        $wrapped = new GroupsExclusionStrategy($groups);

        yield 'wrapped in a custom strategy' => [self::createStrategy($wrapped->shouldSkipProperty(...)), $reference, $json];
    }

    private static function createStrategy(\Closure $skipProperty): ExclusionStrategyInterface
    {
        return new class ($skipProperty) implements ExclusionStrategyInterface {
            public function __construct(private \Closure $skipProperty)
            {
            }

            public function shouldSkipClass(ClassMetadata $metadata, Context $context): bool
            {
                return false;
            }

            public function shouldSkipProperty(PropertyMetadata $property, Context $context): bool
            {
                return ($this->skipProperty)($property, $context);
            }
        };
    }

    private static function createGraph(): NestedGroupsNode
    {
        return new NestedGroupsNode(
            'root',
            new NestedGroupsNode('l', new NestedGroupsNode('ll', new NestedGroupsNode('lll')), new NestedGroupsNode('lr')),
            new NestedGroupsNode('r', new NestedGroupsNode('rl', new NestedGroupsNode('rll'))),
            [new NestedGroupsNode('i1', new NestedGroupsNode('i1l')), new NestedGroupsNode('i2', null, new NestedGroupsNode('i2r'))],
        );
    }

    private function createProperty(string $name): PropertyMetadata
    {
        return new StaticPropertyMetadata(\stdClass::class, $name, null);
    }

    private static function groupsFor(array $groups, Context $context): array
    {
        foreach ($context->getCurrentPath() as $index => $path) {
            if (!array_key_exists($path, $groups)) {
                return $index > 0 ? ['Default'] : (array_filter($groups, is_string(...)) ?: ['Default']);
            }

            $groups = $groups[$path];
            if (!array_filter($groups, is_string(...))) {
                $groups += ['Default'];
            }
        }

        return $groups;
    }
}

class NestedGroupsNode
{
    /**
     * @Serializer\Type("string")
     * @Serializer\Groups({"name"})
     */
    #[Serializer\Type(name: 'string')]
    #[Serializer\Groups(groups: ['name'])]
    public $name;

    /**
     * @Serializer\Type("JMS\Serializer\Tests\Exclusion\NestedGroupsNode")
     */
    #[Serializer\Type(name: self::class)]
    public $left;

    /**
     * @Serializer\Type("JMS\Serializer\Tests\Exclusion\NestedGroupsNode")
     */
    #[Serializer\Type(name: self::class)]
    public $right;

    /**
     * @Serializer\Type("array<JMS\Serializer\Tests\Exclusion\NestedGroupsNode>")
     */
    #[Serializer\Type(name: 'array<JMS\Serializer\Tests\Exclusion\NestedGroupsNode>')]
    public $items;

    public function __construct(string $name, ?self $left = null, ?self $right = null, ?array $items = null)
    {
        $this->name = $name;
        $this->left = $left;
        $this->right = $right;
        $this->items = $items;
    }
}
