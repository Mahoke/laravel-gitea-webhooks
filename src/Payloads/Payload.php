<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

use UnexpectedValueException;

/** @phpstan-type FieldTypes array{boolean: bool, integer: int, string: string, array: array<array-key, mixed>} */
readonly class Payload
{
    /** @param array<array-key, mixed> $data */
    public function __construct(private array $data) {}

    /** @return array<array-key, mixed> */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @template T of key-of<FieldTypes>
     * @template N of bool
     *
     * @param  T  $type
     * @param  N  $nullable
     * @return (N is true ? FieldTypes[T]|null : FieldTypes[T])
     */
    protected function field(string $key, string $type, bool $nullable = false): mixed
    {
        $value = $this->data[$key] ?? null;

        if ($value === null) {
            if ($nullable) {
                return null;
            }
        } elseif (gettype($value) === $type) {
            return $value;
        }

        throw new UnexpectedValueException("Webhook payload field {$key} must be of type {$type}.");
    }

    /** @return list<array<array-key, mixed>|null>|null */
    protected function objectList(string $key): ?array
    {
        $items = $this->field($key, 'array', true);
        if ($items === null) {
            return null;
        }

        if (! array_is_list($items)) {
            throw new UnexpectedValueException("Webhook payload field {$key} must be a list.");
        }

        return array_map(static function (mixed $item) use ($key): ?array {
            if (is_array($item)) {
                return $item;
            }

            if ($item === null) {
                return null;
            }

            throw new UnexpectedValueException("Webhook payload field {$key} must contain objects or null.");
        }, $items);
    }
}
