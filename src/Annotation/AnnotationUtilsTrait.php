<?php

declare(strict_types=1);

namespace JMS\Serializer\Annotation;

use JMS\Serializer\Exception\InvalidArgumentException;

trait AnnotationUtilsTrait
{
    /**
     * Opt-in check for attributes with a single-value shorthand: without it, a second positional
     * argument lands in the first named parameter, is overwritten by the shorthand value and lost.
     *
     * @param array<string, string|list<string>>|string|null $values
     */
    private function assertOnlyFirstArgumentIsPositional($values, ?string $firstNamedArgument, ?string $example = null): void
    {
        if (is_array($values) || null === $firstNamedArgument) {
            return;
        }

        throw new InvalidArgumentException(sprintf(
            'Only the first argument of attribute "%s" can be positional, further arguments must be named%s.',
            static::class,
            null === $example ? '' : sprintf(', e.g. "%s"', $example),
        ));
    }

    private function loadAnnotationParameters(array $vars): void
    {
        if (!array_key_exists('values', $vars)) {
            $values = [];
        } elseif (!is_array($vars['values'])) {
            $values = ['value' => $vars['values']];
        } else {
            $values = $vars['values'];
        }

        unset($vars['values']);

        if (array_key_exists('value', $values)) {
            $values[key($vars)] = $values['value'];
            unset($values['value']);
        }

        foreach ($values as $key => $value) {
            $vars[$key] = $value;
        }

        foreach ($vars as $key => $value) {
            if (!property_exists(static::class, $key)) {
                throw new InvalidArgumentException(sprintf('Unknown property "%s" on annotation "%s".', $key, static::class));
            }

            $this->{$key} = $value;
        }
    }
}
