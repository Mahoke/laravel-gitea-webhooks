<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

use UnexpectedValueException;

/** @phpstan-type FieldTypes array{bool: bool, int: int, string: string, object: JsonObject, list: JsonList} */
readonly class Payload
{
    private const array FIELD_TYPES = [
        'bool' => 'bool',
        'int' => 'int',
        'string' => 'string',
        'object' => JsonObject::class,
        'list' => JsonList::class,
    ];

    final public function __construct(private JsonObject $fields) {}

    public static function fromJson(string $json): static
    {
        return new static(JsonObject::decode($json));
    }

    public function fields(): JsonObject
    {
        return $this->fields;
    }

    /**
     * @template T of key-of<FieldTypes>
     * @template N of bool
     *
     * @param  T  $type
     * @param  N  $nullable
     * @return (N is true ? FieldTypes[T]|null : FieldTypes[T])
     */
    protected function field(string $key, string $type, bool $nullable = false): JsonObject|JsonList|bool|int|string|null
    {
        $value = $this->fields->get($key);

        if ($value === null) {
            if ($nullable) {
                return null;
            }
        } elseif (! is_float($value)) {
            if (get_debug_type($value) === self::FIELD_TYPES[$type]) {
                return $value;
            }
        }

        throw new UnexpectedValueException("Webhook payload field {$key} must be of type {$type}.");
    }

    /** @return list<JsonObject|null>|null */
    protected function objectList(string $key): ?array
    {
        $list = $this->field($key, 'list', true);
        if ($list === null) {
            return null;
        }

        return array_map(static function (JsonObject|JsonList|bool|float|int|string|null $item) use ($key): ?JsonObject {
            if ($item instanceof JsonObject) {
                return $item;
            }

            if ($item === null) {
                return null;
            }

            throw new UnexpectedValueException("Webhook payload field {$key} must contain objects or null.");
        }, $list->items);
    }
}
