<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Fixtures;

use JMS\Serializer\Annotation\Type;

final class ObjectWithNegativeFloatPrecision
{
    /**
     * @Type("float<-2>")
     * @var float
     */
    #[Type(name: 'float<-2>')]
    public $roundedToHundreds;

    public function __construct(float $roundedToHundreds)
    {
        $this->roundedToHundreds = $roundedToHundreds;
    }
}
