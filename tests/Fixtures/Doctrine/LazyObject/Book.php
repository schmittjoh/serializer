<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Fixtures\Doctrine\LazyObject;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use JMS\Serializer\Annotation as Serializer;

#[ORM\Entity]
class Book
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue]
    private ?int $id = null;

    /** The serializer infers the type of this one from the value. */
    #[ORM\ManyToOne(targetEntity: Author::class)]
    private Author $author;

    /** The serializer knows the declared type of this one upfront. */
    #[ORM\ManyToOne(targetEntity: Author::class)]
    #[Serializer\Type(Author::class)]
    private Author $declaredAuthor;

    public function __construct(Author $author, Author $declaredAuthor)
    {
        $this->author = $author;
        $this->declaredAuthor = $declaredAuthor;
    }

    public function getAuthor(): Author
    {
        return $this->author;
    }

    public function getDeclaredAuthor(): Author
    {
        return $this->declaredAuthor;
    }
}
