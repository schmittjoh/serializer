<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Annotation;

use JMS\Serializer\Annotation\AccessorOrder;
use JMS\Serializer\Annotation\AccessType;
use JMS\Serializer\Annotation\SerializerAttribute;
use JMS\Serializer\Annotation\XmlNamespace;
use JMS\Serializer\Annotation\XmlRoot;
use JMS\Serializer\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PositionalArgumentTest extends TestCase
{
    public function testAccessType(): void
    {
        self::assertSame('public_method', (new AccessType('public_method'))->type);
        self::assertSame('public_method', (new AccessType(['value' => 'public_method']))->type);
        self::assertSame('public_method', (new AccessType(type: 'public_method'))->type);
    }

    public function testAccessorOrder(): void
    {
        self::assertSame('alphabetical', (new AccessorOrder('alphabetical'))->order);
        self::assertSame('alphabetical', (new AccessorOrder(['value' => 'alphabetical']))->order);

        $order = new AccessorOrder(order: 'custom', custom: ['name', 'id']);
        self::assertSame('custom', $order->order);
        self::assertSame(['name', 'id'], $order->custom);
    }

    public function testXmlNamespace(): void
    {
        self::assertSame('http://example.com/ns', (new XmlNamespace('http://example.com/ns'))->uri);
        self::assertSame('http://example.com/ns', (new XmlNamespace(['value' => 'http://example.com/ns']))->uri);

        $namespace = new XmlNamespace(uri: 'http://example.com/ns', prefix: 'ex');
        self::assertSame('http://example.com/ns', $namespace->uri);
        self::assertSame('ex', $namespace->prefix);
    }

    public function testXmlNamespaceShorthandWithNamedPrefix(): void
    {
        $namespace = new XmlNamespace('http://example.com/ns', prefix: 'ex');

        self::assertSame('http://example.com/ns', $namespace->uri);
        self::assertSame('ex', $namespace->prefix);
    }

    /**
     * @param class-string<SerializerAttribute> $attribute
     * @param list<string> $arguments
     *
     * @dataProvider provideSecondPositionalArguments
     */
    #[DataProvider('provideSecondPositionalArguments')]
    public function testSecondPositionalArgumentIsRejected(string $attribute, array $arguments, string $hint): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf(
            'Only the first argument of attribute "%s" can be positional, further arguments must be named%s.',
            $attribute,
            $hint,
        ));

        new $attribute(...$arguments);
    }

    /**
     * @return iterable<string, array{class-string<SerializerAttribute>, list<string>, string}>
     */
    public static function provideSecondPositionalArguments(): iterable
    {
        yield 'AccessType' => [AccessType::class, ['public_method', 'property'], ''];
        yield 'AccessorOrder' => [AccessorOrder::class, ['custom', 'name'], ', e.g. "custom: [\'name\', \'id\']"'];
        yield 'XmlNamespace' => [XmlNamespace::class, ['http://example.com/ns', 'ex'], ', e.g. "prefix: \'ex\'"'];
    }

    public function testShorthandWithAttributeSyntax(): void
    {
        $class = new #[AccessType('public_method')]
        #[AccessorOrder('alphabetical')]
        #[XmlNamespace('http://example.com/ns', prefix: 'ex')]
        class {
        };

        $attributes = [];
        foreach ((new \ReflectionClass($class))->getAttributes() as $attribute) {
            $attributes[$attribute->getName()] = $attribute->newInstance();
        }

        self::assertSame('public_method', $attributes[AccessType::class]->type);
        self::assertSame('alphabetical', $attributes[AccessorOrder::class]->order);
        self::assertSame('http://example.com/ns', $attributes[XmlNamespace::class]->uri);
        self::assertSame('ex', $attributes[XmlNamespace::class]->prefix);
    }

    public function testXmlRootWithTwoPositionalArgumentsIsNotRejected(): void
    {
        $root = new XmlRoot('root', 'http://example.com/ns');

        self::assertSame('root', $root->name);
    }
}
