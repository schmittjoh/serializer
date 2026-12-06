<?php

declare(strict_types=1);

namespace JMS\Serializer\Exception;

abstract class NonCastableTypeException extends RuntimeException
{
    /**
     * @param mixed $value
     */
    public function __construct(string $expectedType, private $value)
    {
        parent::__construct(
            sprintf(
                'Cannot convert value of type "%s" to %s',
                gettype($this->value),
                $expectedType,
            ),
        );
    }

    /**
     * @return mixed
     */
    public function getValue()
    {
        return $this->value;
    }
}
