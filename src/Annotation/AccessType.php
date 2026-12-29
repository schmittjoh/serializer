<?php

declare(strict_types=1);

namespace JMS\Serializer\Annotation;

/**
 * @Annotation
 * @Target({"CLASS", "PROPERTY"})
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_PROPERTY)]
final class AccessType implements SerializerAttribute
{
    use AnnotationUtilsTrait;

    /**
     * @Required
     * @var string|null
     */
    public $type;

    /**
     * @param array{value?: string, type?: string}|string $values
     */
    public function __construct($values = [], ?string $type = null)
    {
        $this->assertOnlyFirstArgumentIsPositional($values, $type);
        $this->loadAnnotationParameters(get_defined_vars());
    }
}
