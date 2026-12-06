<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

use JsonSerializable;

/** @phpstan-import-type JsonValue from JsonObject */
final readonly class JsonList implements JsonSerializable
{
    /** @param list<JsonValue> $items */
    public function __construct(public array $items) {}

    /** @return list<JsonValue> */
    public function jsonSerialize(): array
    {
        return $this->items;
    }
}
