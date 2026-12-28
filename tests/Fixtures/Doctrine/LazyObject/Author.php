<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Fixtures\Doctrine\LazyObject;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Author extends AbstractAuthor
{
    #[ORM\Column(type: Types::STRING)]
    private string $typed = 'typed';

    /** @var string */
    #[ORM\Column(type: Types::STRING)]
    protected $untyped = 'untyped';

    #[ORM\Column(type: Types::STRING)]
    public string $visible = 'public';
}
