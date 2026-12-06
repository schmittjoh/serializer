<?php

declare(strict_types=1);

namespace JMS\Serializer\GraphNavigator\Factory;

use JMS\Serializer\Accessor\AccessorStrategyInterface;
use JMS\Serializer\Construction\ObjectConstructorInterface;
use JMS\Serializer\EventDispatcher\EventDispatcherInterface;
use JMS\Serializer\Expression\ExpressionEvaluatorInterface;
use JMS\Serializer\GraphNavigator\DeserializationGraphNavigator;
use JMS\Serializer\GraphNavigatorInterface;
use JMS\Serializer\Handler\HandlerRegistryInterface;
use Metadata\MetadataFactoryInterface;

final readonly class DeserializationGraphNavigatorFactory implements GraphNavigatorFactoryInterface
{
    public function __construct(private MetadataFactoryInterface $metadataFactory, private HandlerRegistryInterface $handlerRegistry, private ObjectConstructorInterface $objectConstructor, private AccessorStrategyInterface $accessor, private ?EventDispatcherInterface $dispatcher = null, private ?ExpressionEvaluatorInterface $expressionEvaluator = null)
    {
    }

    public function getGraphNavigator(): GraphNavigatorInterface
    {
        return new DeserializationGraphNavigator($this->metadataFactory, $this->handlerRegistry, $this->objectConstructor, $this->accessor, $this->dispatcher, $this->expressionEvaluator);
    }
}
