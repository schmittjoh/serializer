<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Fixtures\Doctrine\LazyObject;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A private property of a parent class is the hardest one to reach on a lazy object.
 */
#[ORM\MappedSuperclass]
abstract class AbstractAuthor
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING)]
    private string $inherited = 'inherited';
}
