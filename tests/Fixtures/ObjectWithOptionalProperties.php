<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Fixtures;

use JMS\Serializer\Annotation\Type;

class ObjectWithOptionalProperties
{
    public ?int $id = null;

    public ?string $title = 'untitled';

    public string $status = 'draft';

    public string $description;

    /**
     * @Type("string")
     */
    #[Type(name: 'string')]
    public $author = 'anonymous';

    public ?int $rating = null;

    /**
     * @Type("JMS\Serializer\Tests\Fixtures\ObjectWithOptionalProperties")
     */
    #[Type(name: self::class)]
    public ?ObjectWithOptionalProperties $parent = null;

    /**
     * @Type("array<JMS\Serializer\Tests\Fixtures\ObjectWithOptionalProperties>")
     */
    #[Type(name: 'array<' . self::class . '>')]
    public array $children = [];
}
