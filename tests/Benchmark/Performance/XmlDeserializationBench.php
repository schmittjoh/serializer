<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Benchmark\Performance;

use JMS\Serializer\Serializer;
use JMS\Serializer\SerializerBuilder;
use JMS\Serializer\Tests\Fixtures\ObjectWithXmlElementLookups;

class XmlDeserializationBench
{
    /**
     * @var Serializer
     */
    private $serializer;

    /**
     * @var string[]
     */
    private $documents;

    /**
     * @var int
     */
    protected $amountOfItems = 500;

    public function __construct()
    {
        $this->serializer = SerializerBuilder::create()->build();

        $complete = '<entry id="1" attribute="2"><name>foo</name><dotted.name>bar</dotted.name><dashed-name>baz</dashed-name><child id="3"/><items><item>1</item><item>2</item></items></entry>';
        $sparse = '<entry><name>foo</name><child/></entry>';
        $lists = '<entry><items><item>1</item></items><inline>2</inline><inline>3</inline></entry>';

        $this->documents = [
            'plain' => $this->createDocument($complete),
            'default namespace' => $this->createDocument($complete, ' xmlns="urn:example"'),
            'missing attributes' => $this->createDocument($sparse),
            'small lists' => $this->createDocument($lists),
            'small lists, default namespace' => $this->createDocument($lists, ' xmlns="urn:example"'),
        ];
    }

    /**
     * @ParamProviders({"provideDocuments"})
     */
    public function benchDeserialization(array $params): void
    {
        $this->serializer->deserialize($this->documents[$params['document']], ObjectWithXmlElementLookups::class, 'xml');
    }

    public function provideDocuments(): iterable
    {
        foreach (array_keys($this->documents) as $document) {
            yield $document => ['document' => $document];
        }
    }

    private function createDocument(string $item, string $xmlns = ''): string
    {
        return sprintf('<result%s>%s</result>', $xmlns, str_repeat($item, $this->amountOfItems));
    }
}
