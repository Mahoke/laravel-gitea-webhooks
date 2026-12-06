<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

use stdClass;

/** @template TFields of array */
abstract readonly class ShapedPayload extends Payload
{
    /** @var TFields */
    private array $fields;

    final protected function __construct(string $signedBody, stdClass $object)
    {
        parent::__construct($signedBody, $object);

        $struct = class_basename($this);
        WireValidator::check($this->object, $struct, $struct);

        // Both contracts come from the same Go fields in WireShapes.
        /** @var TFields $fields */
        $fields = json_decode($signedBody, true, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        $this->fields = $fields;
    }

    /** @return TFields */
    final public function toArray(): array
    {
        return $this->fields;
    }
}
