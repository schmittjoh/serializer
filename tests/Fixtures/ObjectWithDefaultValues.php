<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Fixtures;

use JMS\Serializer\Annotation\Type;

class ObjectWithDefaultValues
{
    public int $id;

    public bool $admin = false;

    /**
     * @var string|null
     */
    #[Type(name: 'string')]
    public $nickname;

    /**
     * @param string      $locale
     * @param string|null $nickname
     */
    public function __construct(
        int $id = 0,
        public string $role = 'user',
        #[Type(name: 'string')]
        public $locale = 'en',
        $nickname = null,
    ) {
        $this->id = $id;
        $this->nickname = $nickname;
    }
}
