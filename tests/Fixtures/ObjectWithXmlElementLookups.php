<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Fixtures;

use JMS\Serializer\Annotation\SerializedName;
use JMS\Serializer\Annotation\Type;
use JMS\Serializer\Annotation\XmlAttribute;
use JMS\Serializer\Annotation\XmlList;

class ObjectWithXmlElementLookups
{
    #[Type(name: 'string')]
    public $name = 'default';

    #[Type(name: 'string')]
    #[SerializedName(name: 'dotted.name')]
    public $dotted = 'default';

    #[Type(name: 'string')]
    #[SerializedName(name: 'dashed-name')]
    public $dashed = 'default';

    #[Type(name: 'string')]
    #[SerializedName(name: 'a/b')]
    public $path = 'default';

    #[Type(name: 'string')]
    #[SerializedName(name: '@id')]
    public $id = 'default';

    #[Type(name: 'string')]
    #[SerializedName(name: 'child/@id')]
    public $childId = 'default';

    #[Type(name: 'string')]
    #[XmlAttribute]
    public $attribute = 'default';

    #[Type(name: self::class)]
    public $nested = null;

    #[Type(name: 'array<string>')]
    #[XmlList(entry: 'item')]
    public $items = ['default'];

    #[Type(name: 'array<string>')]
    #[XmlList(entry: 'inline', inline: true)]
    public $inlineItems = ['default'];

    #[Type(name: 'array<string>')]
    #[XmlList(entry: 'group/item', inline: true)]
    public $pathItems = ['default'];

    #[Type(name: 'RawXmlNode')]
    public $raw = null;

    #[Type(name: 'array<RawXmlNode>')]
    #[XmlList(entry: 'rawItem', inline: true)]
    public $rawItems = [];

    #[Type(name: 'array<JMS\Serializer\Tests\Fixtures\ObjectWithXmlElementLookups>')]
    #[XmlList(entry: 'entry', inline: true)]
    public $entries = [];
}
