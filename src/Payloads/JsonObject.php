<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

use JsonSerializable;
use stdClass;
use UnexpectedValueException;

/** @phpstan-type JsonValue JsonObject|JsonList|bool|float|int|string|null */
final readonly class JsonObject implements JsonSerializable
{
    /** @param array<int|string, JsonValue> $properties */
    private function __construct(private array $properties) {}

    public static function decode(string $json): self
    {
        $object = json_decode($json, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);

        if (! $object instanceof stdClass) {
            throw new UnexpectedValueException('Expected a JSON object.');
        }

        return self::fromObject($object);
    }

    public function get(string $key): self|JsonList|bool|float|int|string|null
    {
        return $this->properties[$key] ?? null;
    }

    public function jsonSerialize(): stdClass
    {
        return (object) $this->properties;
    }

    private static function fromObject(stdClass $object): self
    {
        return new self(array_map(static fn ($value) => self::fromDecodedValue($value), get_object_vars($object)));
    }

    private static function fromDecodedValue(mixed $value): self|JsonList|bool|float|int|string|null
    {
        if ($value instanceof stdClass) {
            return self::fromObject($value);
        }

        if (is_array($value)) {
            return new JsonList(array_values(array_map(static fn ($item) => self::fromDecodedValue($item), $value)));
        }

        // JSON decoding leaves only scalar values or null after objects and arrays.
        return is_scalar($value) ? $value : null;
    }
}
