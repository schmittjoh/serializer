<?php

declare(strict_types=1);

namespace JMS\Serializer\Annotation;

/**
 * Controls the order of properties in a class.
 *
 * @Annotation
 * @Target("CLASS")
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AccessorOrder implements SerializerAttribute
{
    use AnnotationUtilsTrait;

    /**
     * @Required
     * @var string|null
     */
    public $order = null;

    /**
     * @var array<string>
     */
    public $custom = [];

    /**
     * @param array{value?: string, order?: string, custom?: list<string>}|string $values
     * @param list<string> $custom
     */
    public function __construct($values = [], ?string $order = null, array $custom = [])
    {
        $this->assertOnlyFirstArgumentIsPositional($values, $order, "custom: ['name', 'id']");
        $this->loadAnnotationParameters(get_defined_vars());
    }
}
