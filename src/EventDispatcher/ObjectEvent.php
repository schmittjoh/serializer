<?php

declare(strict_types=1);

namespace JMS\Serializer\EventDispatcher;

use JMS\Serializer\Context;
use JMS\Serializer\Type\Type;

/**
 * @phpstan-import-type TypeArray from Type
 */
class ObjectEvent extends Event
{
    /**
     * @param mixed $object
     * @param TypeArray $type
     */
    public function __construct(Context $context, private $object, array $type)
    {
        parent::__construct($context, $type);
    }

    /**
     * @return mixed
     */
    public function getObject()
    {
        return $this->object;
    }
}
