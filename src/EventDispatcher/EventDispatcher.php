<?php

declare(strict_types=1);

namespace JMS\Serializer\EventDispatcher;

use JMS\Serializer\Exception\InvalidArgumentException;

/**
 * Light-weight event dispatcher.
 *
 * This implementation focuses primarily on performance, and dispatching
 * events for certain classes. It is not a general purpose event dispatcher.
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 *
 * A listener entry is [callable or [service id, method], class, format, interface, priority], the priority being optional.
 *
 * @phpstan-type Listener array{0: callable|array{object|string, string}, 1: string|null, 2: string|null, 3: string|null, 4?: int}
 */
class EventDispatcher implements EventDispatcherInterface
{
    /**
     * @var array<string, list<Listener>>
     */
    private $listeners = [];

    /**
     * ClassListeners cache
     *
     * @var array<string, array<string, array<string, list<Listener>>>>
     */
    private $classListeners = [];

    public static function getDefaultMethodName(string $eventName): string
    {
        return 'on' . str_replace(['_', '.'], '', $eventName);
    }

    /**
     * Sets the listeners.
     *
     * @param array<string, list<Listener>> $listeners
     */
    public function setListeners(array $listeners): void
    {
        $this->listeners = $listeners;
        $this->classListeners = [];
    }

    /**
     * @internal Used for profiling
     *
     * @return array<string, list<Listener>>
     */
    public function getListeners(): array
    {
        return $this->listeners;
    }

    /**
     * {@inheritdoc}
     *
     * @param callable|array{object|string, string} $callable
     * @param int $priority listeners with a lower priority run first
     */
    public function addListener(string $eventName, $callable, ?string $class = null, ?string $format = null, ?string $interface = null, int $priority = 0): void
    {
        $this->listeners[$eventName][] = [$callable, $class, $format, $interface, $priority];
        unset($this->classListeners[$eventName]);
    }

    public function addSubscriber(EventSubscriberInterface $subscriber): void
    {
        foreach ($subscriber->getSubscribedEvents() as $eventData) {
            if (!isset($eventData['event'])) {
                throw new InvalidArgumentException(sprintf('Each event must have a "event" key.'));
            }

            $method = $eventData['method'] ?? self::getDefaultMethodName($eventData['event']);
            $class = $eventData['class'] ?? null;
            $format = $eventData['format'] ?? null;
            $interface = $eventData['interface'] ?? null;
            $priority = (int) ($eventData['priority'] ?? 0);
            $this->listeners[$eventData['event']][] = [[$subscriber, $method], $class, $format, $interface, $priority];
            unset($this->classListeners[$eventData['event']]);
        }
    }

    public function hasListeners(string $eventName, string $class, string $format): bool
    {
        if (!isset($this->listeners[$eventName])) {
            return false;
        }

        $this->classListeners[$eventName][$class][$format] ??= $this->initializeListeners($eventName, $class, $format);

        return !!$this->classListeners[$eventName][$class][$format];
    }

    public function dispatch(string $eventName, string $class, string $format, Event $event): void
    {
        if (!isset($this->listeners[$eventName])) {
            return;
        }

        $object = $event instanceof ObjectEvent ? $event->getObject() : null;
        $realClass = is_object($object) ? $object::class : '';
        $objectClass = $realClass !== $class ? $realClass . $class : $class;

        $this->classListeners[$eventName][$objectClass][$format] ??= $this->initializeListeners($eventName, $class, $format);

        foreach ($this->classListeners[$eventName][$objectClass][$format] as $listener) {
            if (!empty($listener[3]) && !($object instanceof $listener[3])) {
                continue;
            }

            \call_user_func($listener[0], $event, $eventName, $class, $format, $this);

            if ($event->isPropagationStopped()) {
                break;
            }
        }
    }

    /**
     * @return list<Listener> the matching listeners, ordered by priority
     */
    protected function initializeListeners(string $eventName, string $loweredClass, string $format): array
    {
        $listeners = [];
        foreach ($this->listeners[$eventName] as $listener) {
            if (null !== $listener[1] && $loweredClass !== $listener[1]) {
                continue;
            }

            if (null !== $listener[2] && $format !== $listener[2]) {
                continue;
            }

            $listeners[] = $listener;
        }

        // Lower priority runs first. The sort is stable, so equal priorities keep the registration order.
        usort($listeners, static fn (array $a, array $b): int => ($a[4] ?? 0) <=> ($b[4] ?? 0));

        return $listeners;
    }
}
