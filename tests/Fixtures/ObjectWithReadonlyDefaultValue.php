<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Fixtures;

class ObjectWithReadonlyDefaultValue
{
    public int $id;

    public function __construct(
        int $id = 0,
        public readonly string $role = 'user',
    ) {
        $this->id = $id;
    }
}
