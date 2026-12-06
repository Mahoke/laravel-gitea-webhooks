<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

use stdClass;
use UnexpectedValueException;

/** @phpstan-consistent-constructor */
readonly class Payload
{
    protected function __construct(public string $signedBody, protected stdClass $object) {}

    final public static function fromJson(string $json): static
    {
        $object = json_decode($json, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);

        if (! $object instanceof stdClass) {
            throw new UnexpectedValueException('Expected a webhook JSON object.');
        }

        return new static($json, $object);
    }
}
