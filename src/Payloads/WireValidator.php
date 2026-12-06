<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

use stdClass;
use UnexpectedValueException;

use function property_exists;
use function str_starts_with;
use function substr;

/** @internal */
final class WireValidator
{
    public static function check(mixed $value, string $type, string $path): void
    {
        if (str_starts_with($type, '?')) {
            if ($value !== null) {
                self::check($value, substr($type, 1), $path);
            }

            return;
        }

        if (str_starts_with($type, '[]')) {
            if (! is_array($value)) {
                throw new UnexpectedValueException("Expected a list at {$path}.");
            }

            $itemType = substr($type, 2);
            array_walk($value, static function (mixed $item, int $index) use ($itemType, $path): void {
                self::check($item, $itemType, "{$path}[{$index}]");
            });

            return;
        }

        if ($type === 'map') {
            $entries = get_object_vars(self::object($value, $path));
            array_walk($entries, static function (mixed $item, int|string $key) use ($path): void {
                self::check($item, 'string', "{$path}.{$key}");
            });

            return;
        }

        if (isset(WireShapes::FIELDS[$type])) {
            self::checkFields(self::object($value, $path), $type, $path);

            return;
        }

        if (get_debug_type($value) !== $type) {
            throw new UnexpectedValueException("Expected {$type} at {$path}.");
        }
    }

    private static function object(mixed $value, string $path): stdClass
    {
        if (! $value instanceof stdClass) {
            throw new UnexpectedValueException("Expected an object at {$path}.");
        }

        return $value;
    }

    private static function checkFields(stdClass $object, string $type, string $path): void
    {
        $fields = WireShapes::FIELDS[$type];
        array_walk($fields, static function (string $fieldType, string $field) use ($object, $path): void {
            $name = rtrim($field, '?');
            if (property_exists($object, $name)) {
                self::check($object->{$name}, $fieldType, "{$path}.{$name}");
            } elseif ($field === $name) {
                throw new UnexpectedValueException("Missing {$path}.{$name}.");
            }
        });
    }
}
