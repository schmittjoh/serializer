<?php

declare(strict_types=1);

namespace JMS\Serializer\Annotation;

/**
 * @Annotation
 * @Target("CLASS")
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class XmlNamespace implements SerializerAttribute
{
    use AnnotationUtilsTrait;

    /**
     * @Required
     * @var string|null
     */
    public $uri = null;

    /**
     * @var string
     */
    public $prefix = '';

    /**
     * @param array{value?: string, uri?: string, prefix?: string}|string $values
     */
    public function __construct($values = [], ?string $uri = null, string $prefix = '')
    {
        $this->assertOnlyFirstArgumentIsPositional($values, $uri, "prefix: 'ex'");
        $this->loadAnnotationParameters(get_defined_vars());
    }
}
