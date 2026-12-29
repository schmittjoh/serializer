<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Deserializer;

use JMS\Serializer\EventDispatcher\EventDispatcherInterface;
use JMS\Serializer\EventDispatcher\Events;
use JMS\Serializer\EventDispatcher\PreDeserializeEvent;
use JMS\Serializer\GraphNavigatorInterface;
use JMS\Serializer\Handler\HandlerRegistryInterface;
use JMS\Serializer\Serializer;
use JMS\Serializer\SerializerBuilder;
use JMS\Serializer\Tests\Fixtures\ObjectWithXmlElementLookups;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class XmlElementLookupTest extends TestCase
{
    /**
     * @var Serializer
     */
    private $serializer;

    /**
     * @var callable
     */
    private $rawHandler;

    protected function setUp(): void
    {
        $this->rawHandler = static fn (\SimpleXMLElement $node) => (string) $node;
        $this->serializer = SerializerBuilder::create()
            ->addDefaultHandlers()
            ->configureHandlers(function (HandlerRegistryInterface $registry): void {
                $registry->registerHandler(
                    GraphNavigatorInterface::DIRECTION_DESERIALIZATION,
                    'RawXmlNode',
                    'xml',
                    fn ($visitor, $node, array $type, $context) => ($this->rawHandler)($node, $context),
                );
            })
            ->build();
    }

    /**
     * @dataProvider getLookups
     */
    #[DataProvider('getLookups')]
    public function testLookup(string $xml, array $expected): void
    {
        $object = $this->deserialize($xml);

        foreach ($expected as $property => $value) {
            self::assertSame($value, $object->$property, $property);
        }
    }

    public static function getLookups(): iterable
    {
        yield 'no namespace' => ['<r><name>foo</name></r>', ['name' => 'foo']];
        yield 'default namespace' => ['<r xmlns="urn:d"><name>foo</name></r>', ['name' => 'foo']];

        yield 'prefixed element, no default namespace' => ['<r xmlns:p="urn:p"><p:name>foo</p:name></r>', ['name' => 'default']];
        yield 'prefixed element, default namespace' => ['<r xmlns="urn:d" xmlns:p="urn:p"><p:name>foo</p:name></r>', ['name' => 'default']];
        yield 'prefixed element before the matching one' => [
            '<r xmlns="urn:d" xmlns:p="urn:p"><p:name>foo</p:name><name>bar</name></r>',
            ['name' => 'bar'],
        ];

        yield 'prefix bound to the default namespace' => [
            '<r xmlns="urn:d" xmlns:p="urn:d"><p:name>foo</p:name><name>bar</name></r>',
            ['name' => 'foo'],
        ];

        yield 'prefixed root' => ['<p:r xmlns:p="urn:p"><name>foo</name></p:r>', ['name' => 'foo']];

        yield 'element redeclaring the namespace, no default namespace' => [
            '<r><name xmlns="urn:x">foo</name></r>',
            ['name' => 'default'],
        ];

        yield 'element redeclaring the namespace before the matching one' => [
            '<r><name xmlns="urn:x">foo</name><name>bar</name></r>',
            ['name' => 'bar'],
        ];

        yield 'element redeclaring the default namespace' => [
            '<r xmlns="urn:d"><name xmlns="urn:x">foo</name></r>',
            ['name' => 'default'],
        ];

        yield 'element undeclaring the default namespace' => [
            '<r xmlns="urn:d"><name xmlns="">foo</name></r>',
            ['name' => 'default'],
        ];

        yield 'attribute in another namespace' => [
            '<r xmlns:p="urn:p"><name p:x="1">foo</name></r>',
            ['name' => 'foo'],
        ];

        yield 'repeated elements' => ['<r><name>foo</name><name>bar</name></r>', ['name' => 'foo']];
        yield 'repeated elements, default namespace' => ['<r xmlns="urn:d"><name>foo</name><name>bar</name></r>', ['name' => 'foo']];
        yield 'empty element' => ['<r><name/></r>', ['name' => '']];
        yield 'empty element, default namespace' => ['<r xmlns="urn:d"><name/></r>', ['name' => '']];
        yield 'element only present deeper' => ['<r><other><name>foo</name></other></r>', ['name' => 'default']];

        yield 'names with dot and dash' => [
            '<r><dotted.name>foo</dotted.name><dashed-name>bar</dashed-name></r>',
            ['dotted' => 'foo', 'dashed' => 'bar'],
        ];

        yield 'names with dot and dash, default namespace' => [
            '<r xmlns="urn:d"><dotted.name>foo</dotted.name><dashed-name>bar</dashed-name></r>',
            ['dotted' => 'foo', 'dashed' => 'bar'],
        ];

        yield 'path' => ['<r><a><b>foo</b></a></r>', ['path' => 'foo']];

        // Only the first step of the path is looked up in the default namespace
        yield 'path, default namespace' => ['<r xmlns="urn:d"><a><b>foo</b></a></r>', ['path' => 'default']];
        yield 'path, default namespace and undeclared last step' => ['<r xmlns="urn:d"><a><b xmlns="">foo</b></a></r>', ['path' => 'foo']];

        yield 'attributes' => [
            '<r id="1" attribute="2"><child id="3"/></r>',
            ['id' => '1', 'attribute' => '2', 'childId' => '3'],
        ];

        yield 'attributes, default namespace' => [
            '<r xmlns="urn:d" id="1" attribute="2"><child id="3"/></r>',
            ['id' => '1', 'attribute' => '2', 'childId' => '3'],
        ];

        yield 'child without attribute' => ['<r><child/></r>', ['childId' => 'default']];

        yield 'lists' => [
            '<r><items><item>1</item><item/><other/><item>2</item></items><inline>3</inline><inline>4</inline></r>',
            ['items' => ['1', '', '2'], 'inlineItems' => ['3', '4']],
        ];

        yield 'lists, default namespace' => [
            '<r xmlns="urn:d"><items><item>1</item><item/><other/><item>2</item></items><inline>3</inline><inline>4</inline></r>',
            ['items' => ['1', '', '2'], 'inlineItems' => ['3', '4']],
        ];

        yield 'list with entries in other namespaces' => [
            '<r xmlns:p="urn:p"><inline>1</inline><p:inline>2</p:inline><inline xmlns="urn:x">3</inline><inline>4</inline></r>',
            ['inlineItems' => ['1', '4']],
        ];

        yield 'list with entries in other namespaces, default namespace' => [
            '<r xmlns="urn:d" xmlns:p="urn:p" xmlns:q="urn:d"><inline>1</inline><p:inline>2</p:inline><inline xmlns="">3</inline><q:inline>4</q:inline></r>',
            ['inlineItems' => ['1', '4']],
        ];

        yield 'list path' => ['<r><group><item>1</item></group><group><item>2</item></group></r>', ['pathItems' => ['1', '2']]];
        yield 'empty list' => ['<r><items/></r>', ['items' => []]];

        $missing = [
            'name' => 'default',
            'dotted' => 'default',
            'path' => 'default',
            'id' => 'default',
            'childId' => 'default',
            'attribute' => 'default',
            'nested' => null,
            'items' => [],
            'inlineItems' => [],
            'pathItems' => [],
        ];

        yield 'everything missing' => ['<r/>', $missing];
        yield 'everything missing, default namespace' => ['<r xmlns="urn:d"/>', $missing];
    }

    public function testNestedElementRedeclaringTheDefaultNamespace(): void
    {
        // The default namespace is the one of the document root
        $object = $this->deserialize('<r xmlns="urn:d"><nested><name>foo</name><nested><name xmlns="urn:x">bar</name></nested></nested></r>');

        self::assertSame('foo', $object->nested->name);
        self::assertSame('default', $object->nested->nested->name);
        self::assertSame('default', $object->name);
    }

    public function testConsecutiveDocumentsWithDifferentNamespaces(): void
    {
        self::assertSame('1', $this->deserialize('<r xmlns="urn:a"><name>1</name></r>')->name);
        self::assertSame('2', $this->deserialize('<r xmlns="urn:b"><name>2</name></r>')->name);
        self::assertSame('3', $this->deserialize('<r><name>3</name></r>')->name);
        self::assertSame('default', $this->deserialize('<r><name xmlns="urn:b">4</name></r>')->name);
    }

    public function testHandlerNavigatingAnotherDocument(): void
    {
        $this->rawHandler = static fn (\SimpleXMLElement $node, $context) => $context->getNavigator()->accept(
            simplexml_load_string('<r xmlns="urn:other"><name>inner</name><inline>1</inline></r>'),
            ['name' => ObjectWithXmlElementLookups::class, 'params' => []],
        );

        $object = $this->deserialize('<r xmlns="urn:d"><rawItem/><raw/><rawItem/><name>outer</name></r>');

        self::assertSame('outer', $object->name);
        self::assertSame('inner', $object->raw->name);
        self::assertSame(['1'], $object->raw->inlineItems);
        self::assertSame('inner', $object->rawItems[1]->name);
    }

    /**
     * @dataProvider getRootNamespaces
     */
    #[DataProvider('getRootNamespaces')]
    public function testHandlersCanReadUnprefixedAttributesAndChildren(string $xmlns): void
    {
        $this->rawHandler = static fn (\SimpleXMLElement $node) => [(string) $node['id'], (string) $node->value, count($node)];
        $content = '<value>foo</value><value xmlns="urn:x">bar</value>';

        $object = $this->deserialize(sprintf(
            '<r%s><raw id="1">%s</raw><rawItem id="2">%s</rawItem></r>',
            $xmlns,
            $content,
            $content,
        ));

        self::assertSame(['1', 'foo', 2], $object->raw);
        self::assertSame([['2', 'foo', 2]], $object->rawItems);
    }

    public static function getRootNamespaces(): iterable
    {
        yield 'no namespace' => [''];
        yield 'default namespace' => [' xmlns="urn:d"'];
    }

    /**
     * @dataProvider getOutcomes
     */
    #[DataProvider('getOutcomes')]
    public function testMissingValuesDoNotRetainInput(bool $fail): void
    {
        $root = null;
        $serializer = SerializerBuilder::create()
            ->configureListeners(static function (EventDispatcherInterface $dispatcher) use (&$root): void {
                $dispatcher->addListener(Events::PRE_DESERIALIZE, static function (PreDeserializeEvent $event) use (&$root): void {
                    $root ??= \WeakReference::create($event->getData());
                });
            })
            ->build();

        $previous = ini_set('zend.exception_ignore_args', '0');
        gc_collect_cycles();
        gc_disable();

        try {
            $failed = false;
            try {
                // The handler-less RawXmlNode type makes the deserialization fail after the first missing values
                $serializer->deserialize($fail ? '<r><raw/></r>' : '<r/>', ObjectWithXmlElementLookups::class, 'xml');
            } catch (\ReflectionException) {
                $failed = true;
            }

            self::assertSame($fail, $failed);
            self::assertInstanceOf(\WeakReference::class, $root);
            self::assertNull($root->get());
        } finally {
            gc_enable();
            ini_set('zend.exception_ignore_args', $previous);
        }
    }

    public static function getOutcomes(): iterable
    {
        yield 'success' => [false];
        yield 'failure' => [true];
    }

    private function deserialize(string $xml): ObjectWithXmlElementLookups
    {
        return $this->serializer->deserialize($xml, ObjectWithXmlElementLookups::class, 'xml');
    }
}
